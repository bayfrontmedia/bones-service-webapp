<?php

namespace Bayfront\BonesService\WebApp\Tests;

use Bayfront\BonesService\WebApp\Filters\WebAppServiceFilters;
use Bayfront\BonesService\WebApp\Utilities\VeilData;
use Bayfront\BonesService\WebApp\WebAppService;
use Bayfront\RouteIt\Router;
use Bayfront\Translation\Adapters\DefinedArray;
use Bayfront\Translation\Translate;
use PHPUnit\Framework\TestCase;

class WebAppServiceFiltersTest extends TestCase
{

    /** @var array<mixed> */
    private array $server;

    /** @var array<mixed> */
    private array $cookie;

    private Translate $translate;

    protected function setUp(): void
    {

        $this->server = $_SERVER;
        $this->cookie = $_COOKIE;

        $_SERVER['HTTP_HOST'] = 'example.com';
        $_SERVER['REQUEST_URI'] = '/';
        $_SERVER['REQUEST_METHOD'] = 'GET';

        $this->translate = new Translate(new DefinedArray([
            'en' => [
                'home' => [
                    'title' => 'Title',
                    'title_long' => 'Long title',
                    'list' => [
                        'one',
                        'two'
                    ]
                ]
            ]
        ]), 'en');

    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_COOKIE = $this->cookie;
    }

    /**
     * @param array<mixed> $config
     * @return WebAppServiceFilters
     */
    private function getFilters(array $config = []): WebAppServiceFilters
    {

        $router = new Router([]);
        $router->setHost('example.com');
        $router->addNamedRoute('/', 'home');
        $router->addNamedRoute('/about', 'home.about');

        $webAppService = $this->createMock(WebAppService::class);
        $webAppService->router = $router;

        return new WebAppServiceFilters($webAppService, $this->translate, $config);

    }

    public function testGetSubscriptions(): void
    {
        $this->assertCount(4, $this->getFilters()->getSubscriptions());
    }

    public function testAddTagRoute(): void
    {
        $this->assertSame('http://example.com/about http://example.com', $this->getFilters()->addTagRoute('@route:home.about @route:home'));
    }

    public function testAddTagRouteWithOverlappingNames(): void
    {
        $this->assertSame('http://example.com http://example.com/about', $this->getFilters()->addTagRoute('@route:home @route:home.about'));
    }

    public function testAddTagRouteWithTrailingPeriod(): void
    {
        $this->assertSame('Go to http://example.com/about.', $this->getFilters()->addTagRoute('Go to @route:home.about.'));
    }

    public function testAddTagRouteNotFound(): void
    {
        $this->assertSame('missing', $this->getFilters()->addTagRoute('@route:missing'));
    }

    public function testAddTagSay(): void
    {
        $this->assertSame('Title', $this->getFilters()->addTagSay('@say:home.title'));
    }

    public function testAddTagSayWithOverlappingKeys(): void
    {
        $this->assertSame('Title Long title', $this->getFilters()->addTagSay('@say:home.title @say:home.title_long'));
    }

    public function testAddTagSayWithTrailingPeriod(): void
    {
        $this->assertSame('Title.', $this->getFilters()->addTagSay('@say:home.title.'));
    }

    public function testAddTagSayNotFound(): void
    {
        $this->assertSame('home.missing', $this->getFilters()->addTagSay('@say:home.missing'));
    }

    public function testAddTagSayNonStringTranslation(): void
    {
        $this->assertSame('home.list', $this->getFilters()->addTagSay('@say:home.list'));
    }

    public function testAddTagSayIgnoresEmailAddress(): void
    {
        $this->assertSame('name@example.com', $this->getFilters()->addTagSay('name@example.com'));
    }

    public function testSetWebAppData(): void
    {

        $data = $this->getFilters([
            'locale' => [
                'valid' => ['en', 'es']
            ],
            'public' => [
                'name' => 'App'
            ]
        ])->setWebAppData(['key' => 'value']);

        $this->assertSame([
            'key' => 'value',
            'webapp' => [
                'locale' => [
                    'current' => 'en',
                    'valid' => ['en', 'es']
                ],
                'public' => [
                    'name' => 'App'
                ]
            ]
        ], $data);

        $this->assertSame('App', VeilData::get('webapp.public.name'));

    }

    /**
     * @return array<mixed>
     */
    private function getLocaleConfig(): array
    {
        return [
            'locale' => [
                'enabled' => true,
                'valid' => ['en', 'es'],
                'routes' => [
                    'redirect' => true
                ]
            ]
        ];
    }

    public function testAddLocaleToRoutesWhenDisabled(): void
    {
        $this->assertSame('/', $this->getFilters()->addLocaleToRoutes('/'));
    }

    public function testAddLocaleToRoutesFromUrl(): void
    {

        $_SERVER['REQUEST_URI'] = '/prefix/es/page';
        $_COOKIE['locale'] = 'en';

        $this->assertSame('/prefix/es/', $this->getFilters($this->getLocaleConfig())->addLocaleToRoutes('/prefix/'));

    }

    public function testAddLocaleToRoutesFromCookie(): void
    {

        $_SERVER['REQUEST_URI'] = '/page';
        $_COOKIE['locale'] = 'es';

        $this->assertSame('/es/', $this->getFilters($this->getLocaleConfig())->addLocaleToRoutes('/'));

    }

    public function testAddLocaleToRoutesWithInvalidLocale(): void
    {

        $_SERVER['REQUEST_URI'] = '/fr/page';
        $_COOKIE['locale'] = 'fr';

        $this->assertSame('/', $this->getFilters($this->getLocaleConfig())->addLocaleToRoutes('/'));

    }

}
