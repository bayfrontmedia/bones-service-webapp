<?php

namespace Bayfront\BonesService\WebApp\Events;

use Bayfront\ArrayHelpers\Arr;
use Bayfront\Bones\Abstracts\EventSubscriber;
use Bayfront\Bones\Application\Services\Events\EventSubscription;
use Bayfront\Bones\Application\Utilities\App;
use Bayfront\Bones\Interfaces\EventSubscriberInterface;
use Bayfront\BonesService\WebApp\WebAppService;
use Bayfront\Cookies\Cookie;
use Bayfront\HttpRequest\Request;
use Bayfront\HttpResponse\Exceptions\HeadersSentException;
use Bayfront\HttpResponse\Exceptions\InvalidHeaderException;
use Bayfront\HttpResponse\Exceptions\InvalidStatusCodeException;
use Bayfront\HttpResponse\Exceptions\ResponseSentException;
use Bayfront\HttpResponse\Response;
use Bayfront\RouteIt\DispatchException;
use Bayfront\RouteIt\Router;
use Bayfront\Translation\Translate;
use JetBrains\PhpStorm\NoReturn;

class WebAppServiceEvents extends EventSubscriber implements EventSubscriberInterface
{

    protected Request $request;
    protected WebAppService $webAppService;
    protected Router $router;
    protected Response $response;
    protected Translate $translate;
    private array $config;

    public function __construct(Request $request, WebAppService $webAppService, Translate $translate, array $config = [])
    {
        $this->request = $request;
        $this->webAppService = $webAppService;
        $this->router = $webAppService->router;
        $this->response = $webAppService->response;
        $this->translate = $translate;
        $this->config = $config;
    }

    /**
     * @inheritDoc
     */
    public function getSubscriptions(): array
    {
        return [
            new EventSubscription('app.http', [$this, 'processLocale'], 10)
        ];
    }

    /**
     * Set locale and redirect if needed.
     *
     * @return void
     * @throws HeadersSentException
     * @throws InvalidHeaderException
     * @throws InvalidStatusCodeException
     * @throws ResponseSentException
     */
    public function processLocale(): void
    {

        if (Arr::get($this->config, 'locale.enabled') !== true) {
            return;
        }

        try {
            $route = $this->router->resolve();
        } catch (DispatchException) {
            $route = [];
        }

        if (Arr::get($route, 'params.' . Arr::get($this->config, 'locale.routes.exclude.param', 'locale_exclude'), false)) {
            return;
        }

        $request_host = $this->request->getRequestPart($this->request::PART_HOST);
        $request_path = $this->request->getRequestPart($this->request::PART_PATH);

        foreach (Arr::get($this->config, 'locale.routes.exclude.hosts', []) as $host) {
            if ($request_host == $host) {
                return;
            }
        }

        foreach (Arr::get($this->config, 'locale.routes.exclude.paths', []) as $path) {
            if ($request_path == $path) {
                return;
            }
        }

        $valid_locales = Arr::get($this->config, 'locale.valid', []);
        $cookie_name = Arr::get($this->config, 'locale.cookie.name', 'locale');

        $force = false;

        if ($this->request->hasQuery($cookie_name)
            && in_array($this->request->getQuery($cookie_name), $valid_locales)) {

            $force = true; // Redirect to strip the query parameter (the redirected URL no longer contains it)

            Cookie::set($cookie_name, $this->request->getQuery($cookie_name), Arr::get($this->config, 'locale.cookie.duration', 43200), Arr::get($this->config, 'locale.cookie.path', '/'), Arr::get($this->config, 'locale.cookie.domain', ''), Arr::get($this->config, 'locale.cookie.secure', true), Arr::get($this->config, 'locale.cookie.httponly', true), Arr::get($this->config, 'locale.cookie.samesite', 'Lax'));
            $this->translate->setLocale($this->request->getQuery($cookie_name));

        } else if ($this->getLocaleFromUrl()) { // If exists in URL

            $locale = $this->getLocaleFromUrl();

            if (Cookie::get($cookie_name) !== $locale) {

                // No forced redirect: the URL is already correct, and redirecting to itself would loop if cookies are rejected

                Cookie::set($cookie_name, $locale, Arr::get($this->config, 'locale.cookie.duration', 43200), Arr::get($this->config, 'locale.cookie.path', '/'), Arr::get($this->config, 'locale.cookie.domain', ''), Arr::get($this->config, 'locale.cookie.secure', true), Arr::get($this->config, 'locale.cookie.httponly', true), Arr::get($this->config, 'locale.cookie.samesite', 'Lax'));
            }

            $this->translate->setLocale($locale);

        } else if (Cookie::has($cookie_name)
            && in_array(Cookie::get($cookie_name), $valid_locales)) {

            $this->translate->setLocale(Cookie::get($cookie_name));

        } else { // Use default locale
            Cookie::set($cookie_name, $this->translate->getLocale(), Arr::get($this->config, 'locale.cookie.duration', 43200), Arr::get($this->config, 'locale.cookie.path', '/'), Arr::get($this->config, 'locale.cookie.domain', ''), Arr::get($this->config, 'locale.cookie.secure', true), Arr::get($this->config, 'locale.cookie.httponly', true), Arr::get($this->config, 'locale.cookie.samesite', 'Lax'));
        }

        if (Arr::get($this->config, 'locale.routes.redirect')) {
            $this->updateRouteWithLocale($this->translate->getLocale(), $force);
        }

    }

    /**
     * Return valid locale in URL, if existing.
     *
     * @return string|null
     */
    private function getLocaleFromUrl(): ?string
    {

        $prefix_diff = $this->getPrefixDiff($this->request->getRequestPart($this->request::PART_PATH));
        $segments = explode('/', $prefix_diff);

        if (in_array($segments[0], Arr::get($this->config, 'locale.valid', []))) { // Valid locale exists in request path
            return $segments[0];
        }

        return null;

    }

    /**
     * Get difference between request path and route prefix.
     *
     * @param string $path
     * @return string
     */
    private function getPrefixDiff(string $path): string
    {

        $prefix = trim((string)App::getConfig('router.route_prefix', '/'), '/');
        $path = trim($path, '/');

        if ($prefix == '') {
            return $path;
        }

        if ($path === $prefix) {
            return '';
        }

        if (str_starts_with($path, $prefix . '/')) { // Only remove the leading prefix
            return trim(substr($path, strlen($prefix)), '/');
        }

        return $path;

    }

    /**
     * Redirect.
     *
     * @param array $request_arr
     * @param string $redirect_path
     * @return void
     * @throws InvalidStatusCodeException
     * @throws HeadersSentException
     * @throws InvalidHeaderException
     * @throws ResponseSentException
     */
    #[NoReturn] private function redirectTo(array $request_arr, string $redirect_path): void
    {

        $redirect_to = $request_arr[$this->request::PART_PROTOCOL] . str_replace('//', '/', $request_arr[$this->request::PART_HOST] . '/' . rtrim($redirect_path, '/'));

        if (!empty($request_arr[$this->request::PART_QUERY])) {
            unset($request_arr[$this->request::PART_QUERY][Arr::get($this->config, 'locale.cookie.name', 'locale')]);

            $query = http_build_query($request_arr[$this->request::PART_QUERY]);

            if ($query == '') {
                $redirect_to .= '';
            } else {
                $redirect_to .= '?' . http_build_query($request_arr[$this->request::PART_QUERY]);
            }

        }

        $this->response->redirect($redirect_to);

    }

    /**
     * Redirect request with locale if not already existing.
     *
     * @param string $locale
     * @param bool $force
     * @return void
     * @throws HeadersSentException
     * @throws InvalidHeaderException
     * @throws InvalidStatusCodeException
     * @throws ResponseSentException
     */
    private function updateRouteWithLocale(string $locale, bool $force = false): void
    {

        // Redirecting non-idempotent requests would drop the request body
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'])) {
            return;
        }

        $request_arr = $this->request->getRequestParts();

        $prefix_diff = $this->getPrefixDiff($request_arr[$this->request::PART_PATH]);
        $segments = explode('/', $prefix_diff);

        if (in_array($segments[0], Arr::get($this->config, 'locale.valid', []))) { // Valid locale exists in request path

            if ($segments[0] != $locale || $force === true) {

                $segments[0] = $locale;

                $redirect_path = trim(App::getConfig('router.route_prefix'), '/') . '/' . trim(implode('/', $segments), '/');

                $this->redirectTo($request_arr, $redirect_path);

            }

            // Locale already exists in URL - no action required

        } else {

            $redirect_path = trim(App::getConfig('router.route_prefix'), '/') . '/' . $locale . '/' . $prefix_diff;

            $this->redirectTo($request_arr, $redirect_path);

        }

    }

}