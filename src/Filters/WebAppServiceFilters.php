<?php /** @noinspection PhpPluralMixedCanBeReplacedWithArrayInspection */

namespace Bayfront\BonesService\WebApp\Filters;

use Bayfront\ArrayHelpers\Arr;
use Bayfront\Bones\Abstracts\FilterSubscriber;
use Bayfront\Bones\Application\Services\Filters\FilterSubscription;
use Bayfront\Bones\Interfaces\FilterSubscriberInterface;
use Bayfront\BonesService\WebApp\Utilities\VeilData;
use Bayfront\BonesService\WebApp\WebAppService;
use Bayfront\Cookies\Cookie;
use Bayfront\HttpRequest\Request;
use Bayfront\Translation\Translate;
use Bayfront\Translation\TranslationException;

class WebAppServiceFilters extends FilterSubscriber implements FilterSubscriberInterface
{

    protected WebAppService $webAppService;
    protected Translate $translate;
    /** @var array<mixed> */
    private array $config;

    /**
     * @param WebAppService $webAppService
     * @param Translate $translate
     * @param array<mixed> $config
     */
    public function __construct(WebAppService $webAppService, Translate $translate, array $config = [])
    {
        $this->webAppService = $webAppService;
        $this->translate = $translate;
        $this->config = $config;
    }

    /**
     * @inheritDoc
     * @return FilterSubscription[]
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

        if (!Arr::get($this->config, 'locale.routes.redirect')) {
            return $prefix;
        }

        $valid_locales = Arr::get($this->config, 'locale.valid', []);

        if (!is_array($valid_locales)) {
            return $prefix;
        }

        // A valid locale in the URL takes precedence over the cookie, which may not yet be updated
        $path = trim(Request::getRequestParts()[Request::PART_PATH], '/');
        $trimmed_prefix = trim($prefix, '/');

        if ($trimmed_prefix !== '') {
            if ($path === $trimmed_prefix) {
                $path = '';
            } else if (str_starts_with($path, $trimmed_prefix . '/')) {
                $path = substr($path, strlen($trimmed_prefix) + 1);
            }
        }

        $first_segment = explode('/', $path)[0];

        if (in_array($first_segment, $valid_locales, true)) {
            return rtrim($prefix, '/') . '/' . $first_segment . '/';
        }

        $cookie_name = Arr::get($this->config, 'locale.cookie.name', 'locale');
        $cookie_locale = Cookie::get(is_scalar($cookie_name) ? (string)$cookie_name : 'locale');

        if (is_string($cookie_locale) && in_array($cookie_locale, $valid_locales, true)) {
            return rtrim($prefix, '/') . '/' . $cookie_locale . '/';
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

        // Any word character, with periods only between them

        $result = preg_replace_callback('/@route:(\w+(?:\.\w+)*)/', function (array $tag): string {

            // Keep original string if not found

            return $this->webAppService->router->getNamedRoute($tag[1], $tag[1]);

        }, $body);

        return $result ?? $body;

    }

    /**
     * Add support for the @say: template tag which returns the translation of a given string.
     *
     * @param string $body
     * @return string
     */

    public function addTagSay(string $body): string
    {

        // Any word character, with periods only between them

        $result = preg_replace_callback('/@say:(\w+(?:\.\w+)*)/', function (array $tag): string {

            try {

                // Keep original string if not found

                $translation = $this->translate->get($tag[1], [], $tag[1]);

            } catch (TranslationException) {

                // Unable to read translation: keep the tag unchanged

                return $tag[0];

            }

            return is_string($translation) ? $translation : $tag[1];

        }, $body);

        return $result ?? $body;

    }

    /**
     * Set web app data for use in Veil templates.
     *
     * - webapp.locale.current
     * - webapp.locale.valid
     * - webapp.public (webapp.public config array)
     *
     * @param array<mixed> $data
     * @return array<mixed>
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