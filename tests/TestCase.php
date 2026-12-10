<?php

namespace AltDesign\AltBlog\Tests;

use AltDesign\AltBlog\ServiceProvider;
use AltDesign\AltBlog\Tests\Concerns\BuildsBlog;
use Statamic\Testing\AddonTestCase;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;
use Statamic\View\Cascade;

abstract class TestCase extends AddonTestCase
{
    use BuildsBlog;
    use PreventsSavingStacheItemsToDisk {
        preventSavingStacheItemsToDisk as private preventSavingStacheItemsToFixtures;
    }

    protected string $addonServiceProvider = ServiceProvider::class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->giveTheCascadeEachTestRequest();
        $this->buildBlog();
    }

    /**
     * Statamic builds the cascade while booting, so in tests it would keep the boot request
     * and templates would see an empty query string. On a real server the boot request is the visitor's.
     */
    private function giveTheCascadeEachTestRequest(): void
    {
        $this->app->rebinding('request', fn ($app, $request) => $app[Cascade::class]->withRequest($request));
    }

    protected function preventSavingStacheItemsToDisk(): void
    {
        $this->fakeStacheDirectory = __DIR__ . '/__fixtures__/dev-null';

        $this->preventSavingStacheItemsToFixtures();
    }

    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('app.url', 'https://example.com');
        $app['config']->set('statamic.sites.sites.default.url', '/');
        $app['config']->set('statamic.editions.pro', true);
        $app['config']->set('view.paths', [__DIR__ . '/__fixtures__/views']);

        $app['config']->set('filesystems.disks.assets', [
            'driver' => 'local',
            'root' => __DIR__ . '/__fixtures__/assets',
            'url' => '/assets',
        ]);
    }
}
