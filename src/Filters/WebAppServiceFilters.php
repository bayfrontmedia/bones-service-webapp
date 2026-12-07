<?php

namespace Bayfront\BonesService\WebApp\Filters;

use Bayfront\ArrayHelpers\Arr;
use Bayfront\Bones\Abstracts\FilterSubscriber;
use Bayfront\Bones\Application\Services\Filters\FilterSubscription;
use Bayfront\Bones\Interfaces\FilterSubscriberInterface;
use Bayfront\BonesService\WebApp\Exceptions\WebAppServiceException;
use Bayfront\BonesService\WebApp\Utilities\VeilData;
use Bayfront\BonesService\WebApp\WebAppService;
use Bayfront\Cookies\Cookie;
use Bayfront\HttpRequest\Request;
use Bayfront\Translation\AdapterException;
use Bayfront\Translation\Translate;
use Bayfront\Translation\TranslationException;

class WebAppServiceFilters extends FilterSubscriber implements FilterSubscriberInterface
{

    protected Request $request;
    protected WebAppService $webAppService;
    protected Translate $translate;
    private array $config;

    public function __construct(Request $request, WebAppService $webAppService, Translate $translate, array $config = [])
    {
        $this->request = $request;
        $this->webAppService = $webAppService;
        $this->translate = $translate;
        $this->config = $config;
    }

    /**
     * @inheritDoc
     */
    public function getSubscriptions(): array
    {

        return [
            new FilterSubscription('router.route_prefix', [$this, 'addLocaleToRoutes'], 10),
            new FilterSubscription('webapp.response.body', [$this, 'addTagRoute'], 10),
            new FilterSubscription('webapp.response.body', [$this, 'addTagSay'], 10),
            new FilterSubscription('webapp.response.data', [$this, 'setWebAppData'], 99)
        ];

    }

    /**
     * Add locale to route prefix if enabled.
     *
     * @param string $prefix
     * @return string
     */

    public function addLocaleToRoutes(string $prefix): string
    {

        if (Arr::get($this->config, 'locale.enabled') !== true) {
            return $prefix;
        }

        $cookie_name = Arr::get($this->config, 'locale.cookie.name', 'locale');

        if (!Arr::get($this->config, 'locale.routes.redirect')) {
            return $prefix;
        }

        $valid_locales = Arr::get($this->config, 'locale.valid', []);

        // A valid locale in the URL takes precedence over the cookie, which may not yet be updated
        $path = trim($this->request->getRequestPart($this->request::PART_PATH), '/');
        $trimmed_prefix = trim($prefix, '/');

        if ($trimmed_prefix !== '') {
            if ($path === $trimmed_prefix) {
                $path = '';
            } else if (str_starts_with($path, $trimmed_prefix . '/')) {
                $path = substr($path, strlen($trimmed_prefix) + 1);
            }
        }

        $first_segment = explode('/', $path)[0];

        if (in_array($first_segment, $valid_locales)) {
            return rtrim($prefix, '/') . '/' . $first_segment . '/';
        }

        if (Cookie::has($cookie_name)
            && in_array(Cookie::get($cookie_name), $valid_locales)) {

            return rtrim($prefix, '/') . '/' . Cookie::get($cookie_name) . '/';

        }

        return $prefix;

    }

    /**
     * Add support for the @route: template tag which returns the URL of any named route.
     *
     * @param string $body
     * @return string
     */

    public function addTagRoute(string $body): string
    {

        // @route

        preg_match_all("/@route:[\w.]+/", $body, $tags); // Any word character or period

        if (isset($tags[0]) && is_array($tags[0])) { // If a tag was found

            foreach ($tags[0] as $tag) {

                $use = explode(':', $tag, 2);

                if (isset($use[1])) { // If valid @route syntax

                    // Keep original string if not found

                    $body = str_replace($tag, $this->webAppService->router->getNamedRoute($use[1], $use[1]), $body);

                }
            }

        }

        return $body;

    }

    /**
     * Add support for the @say: template tag which returns the translation of a given string.
     *
     * @param string $body
     * @return string
     * @throws WebAppServiceException
     */

    public function addTagSay(string $body): string
    {

        // @say

        preg_match_all("/@say:[\w.]+/", $body, $tags); // Any word character or period

        if (isset($tags[0]) && is_array($tags[0])) { // If a tag was found

            try {

                foreach ($tags[0] as $tag) {

                    $use = explode(':', $tag, 2);

                    if (isset($use[1])) { // If valid @say syntax

                        // Keep original string if not found

                        try {
                            $body = str_replace($tag, $this->translate->get($use[1], [], $use[1]), $body);
                        } catch (AdapterException $e) {
                            throw new WebAppServiceException($e->getMessage(), $e->getCode(), $e);
                        }

                    }
                }

            } catch (TranslationException) {

                /*
                 * No translation exists for this tag.
                 * Do nothing.
                 */

            }

        }

        return $body;

    }

    /**
     * Set web app data for use in Veil templates.
     *
     * - webapp.locale.current
     * - webapp.locale.valid
     * - webapp.public (webapp.public config array)
     *
     * @param array $data
     * @return array
     */
    public function setWebAppData(array $data): array
    {
        $data = array_merge($data, [
            'webapp' => [
                'locale' => [
                    'current' => $this->translate->getLocale(),
                    'valid' => Arr::get($this->config, 'locale.valid', [])
                ],
                'public' => Arr::get($this->config, 'public', [])
            ]
        ]);

        VeilData::set($data);
        return $data;
    }

}