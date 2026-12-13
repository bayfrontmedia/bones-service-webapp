<?php /** @noinspection PhpPluralMixedCanBeReplacedWithArrayInspection */

namespace Bayfront\BonesService\WebApp\Events;

use Bayfront\ArrayHelpers\Arr;
use Bayfront\Bones\Abstracts\EventSubscriber;
use Bayfront\Bones\Application\Services\Events\EventSubscription;
use Bayfront\Bones\Application\Utilities\App;
use Bayfront\Bones\Interfaces\EventSubscriberInterface;
use Bayfront\BonesService\WebApp\WebAppService;
use Bayfront\Cookies\Cookie;
use Bayfront\HttpRequest\Request;
use Bayfront\HttpResponse\InvalidStatusCodeException;
use Bayfront\HttpResponse\Response;
use Bayfront\RouteIt\DispatchException;
use Bayfront\RouteIt\Router;
use Bayfront\Translation\Translate;
use JetBrains\PhpStorm\NoReturn;

class WebAppServiceEvents extends EventSubscriber implements EventSubscriberInterface
{

    protected WebAppService $webAppService;
    protected Router $router;
    protected Response $response;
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
        $this->router = $webAppService->router;
        $this->response = $webAppService->response;
        $this->translate = $translate;
        $this->config = $config;
    }

    /**
     * @inheritDoc
     * @return EventSubscription[]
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
     * @throws InvalidStatusCodeException
     */
    public function processLocale(): void
    {

        if (Arr::get($this->config, 'locale.enabled') !== true) {
            return;
        }

        $request = Request::getRequestParts();

        if (in_array($request[Request::PART_HOST], $this->getConfigArray('locale.routes.exclude.hosts'))) {
            return;
        }

        if (in_array($request[Request::PART_PATH], $this->getConfigArray('locale.routes.exclude.paths'))) {
            return;
        }

        // Resolve route after the less expensive checks

        try {
            $route = $this->router->resolve();
        } catch (DispatchException) {
            $route = [];
        }

        if (Arr::get($route, 'params.' . $this->getConfigString('locale.routes.exclude.param', 'locale_exclude'), false)) {
            return;
        }

        $valid_locales = $this->getConfigArray('locale.valid');
        $cookie_name = $this->getConfigString('locale.cookie.name', 'locale');

        $force = false;

        $query_locale = Request::getQuery($cookie_name);
        $url_locale = $this->getLocaleFromUrl();
        $cookie_locale = Cookie::get($cookie_name);

        if (is_string($query_locale) && in_array($query_locale, $valid_locales, true)) {

            $force = true; // Redirect to strip the query parameter (the redirected URL no longer contains it)

            $this->setLocaleCookie($query_locale);
            $this->translate->setLocale($query_locale);

        } else if ($url_locale) { // If exists in URL

            if ($cookie_locale !== $url_locale) {

                // No forced redirect: the URL is already correct, and redirecting to itself would loop if cookies are rejected

                $this->setLocaleCookie($url_locale);
            }

            $this->translate->setLocale($url_locale);

        } else if (is_string($cookie_locale) && in_array($cookie_locale, $valid_locales, true)) {

            $this->translate->setLocale($cookie_locale);

        } else { // Use default locale
            $this->setLocaleCookie($this->translate->getLocale());
        }

        if (Arr::get($this->config, 'locale.routes.redirect')) {
            $this->updateRouteWithLocale($this->translate->getLocale(), $force);
        }

    }

    /**
     * Get string config value, or default value if not a scalar.
     *
     * Config values may be of any type, but are passed to methods which require a specific type.
     * Validating the type here returns the default value instead of throwing a TypeError
     * when a config value is invalid, and allows static analysis to know the returned type.
     *
     * @param string $key
     * @param string $default
     * @return string
     */
    private function getConfigString(string $key, string $default): string
    {
        $value = Arr::get($this->config, $key, $default);
        return is_scalar($value) ? (string)$value : $default;
    }

    /**
     * Get integer config value, or default value if not numeric.
     *
     * Config values may be of any type, but are passed to methods which require a specific type.
     * Validating the type here returns the default value instead of throwing a TypeError
     * when a config value is invalid, and allows static analysis to know the returned type.
     *
     * @param string $key
     * @param int $default
     * @return int
     * @noinspection PhpSameParameterValueInspection
     */
    private function getConfigInt(string $key, int $default): int
    {
        $value = Arr::get($this->config, $key, $default);
        return is_numeric($value) ? (int)$value : $default;
    }

    /**
     * Get boolean config value, or default value if not a scalar.
     *
     * Config values may be of any type, but are passed to methods which require a specific type.
     * Validating the type here returns the default value instead of throwing a TypeError
     * when a config value is invalid, and allows static analysis to know the returned type.
     *
     * @param string $key
     * @param bool $default
     * @return bool
     * @noinspection PhpSameParameterValueInspection
     */
    private function getConfigBool(string $key, bool $default): bool
    {
        $value = Arr::get($this->config, $key, $default);
        return is_scalar($value) ? (bool)$value : $default;
    }

    /**
     * Get array config value, or empty array if not an array.
     *
     * Config values may be of any type, but are passed to methods which require a specific type.
     * Validating the type here returns the default value instead of throwing a TypeError
     * when a config value is invalid, and allows static analysis to know the returned type.
     *
     * @param string $key
     * @return array<mixed>
     */
    private function getConfigArray(string $key): array
    {
        $value = Arr::get($this->config, $key, []);
        return is_array($value) ? $value : [];
    }

    /**
     * Get route prefix without leading or trailing slashes.
     *
     * @return string
     */
    private function getRoutePrefix(): string
    {
        $prefix = App::getConfig('router.route_prefix', '/');
        return is_string($prefix) ? trim($prefix, '/') : '';
    }

    /**
     * Set locale cookie.
     *
     * @param string $locale
     * @return void
     */
    private function setLocaleCookie(string $locale): void
    {
        Cookie::set(
            $this->getConfigString('locale.cookie.name', 'locale'),
            $locale,
            $this->getConfigInt('locale.cookie.duration', 43200),
            $this->getConfigString('locale.cookie.path', '/'),
            $this->getConfigString('locale.cookie.domain', ''),
            $this->getConfigBool('locale.cookie.secure', true),
            $this->getConfigBool('locale.cookie.http_only', true),
            $this->getConfigString('locale.cookie.same_site', 'Lax')
        );
    }

    /**
     * Return valid locale in URL, if existing.
     *
     * @return string|null
     */
    private function getLocaleFromUrl(): ?string
    {

        $segments = explode('/', $this->getPrefixDiff(Request::getRequestParts()[Request::PART_PATH]));

        if (in_array($segments[0], $this->getConfigArray('locale.valid'), true)) { // Valid locale exists in request path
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

        $prefix = $this->getRoutePrefix();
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
     * Redirect to a path relative to the current host.
     *
     * A relative URL is used so the Host header is not trusted.
     *
     * @param array<mixed> $query (Request query parameters)
     * @param string $redirect_path
     * @return void
     * @throws InvalidStatusCodeException
     */
    #[NoReturn] private function redirectTo(array $query, string $redirect_path): void
    {

        $redirect_to = '/' . trim(str_replace('//', '/', $redirect_path), '/');

        unset($query[$this->getConfigString('locale.cookie.name', 'locale')]);

        $query_string = http_build_query($query);

        if ($query_string !== '') {
            $redirect_to .= '?' . $query_string;
        }

        $this->response->redirect($redirect_to);

    }

    /**
     * Redirect request with locale if not already existing.
     *
     * @param string $locale
     * @param bool $force
     * @return void
     * @throws InvalidStatusCodeException
     */
    private function updateRouteWithLocale(string $locale, bool $force = false): void
    {

        // Redirecting non-idempotent requests would drop the request body
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'])) {
            return;
        }

        $request = Request::getRequestParts();

        $prefix_diff = $this->getPrefixDiff($request[Request::PART_PATH]);
        $segments = explode('/', $prefix_diff);

        if (in_array($segments[0], $this->getConfigArray('locale.valid'), true)) { // Valid locale exists in request path

            if ($segments[0] != $locale || $force === true) {

                $segments[0] = $locale;

                $redirect_path = $this->getRoutePrefix() . '/' . trim(implode('/', $segments), '/');

                $this->redirectTo($request[Request::PART_QUERY], $redirect_path);

            }

            // Locale already exists in URL - no action required

        } else {

            $redirect_path = $this->getRoutePrefix() . '/' . $locale . '/' . $prefix_diff;

            $this->redirectTo($request[Request::PART_QUERY], $redirect_path);

        }

    }

}