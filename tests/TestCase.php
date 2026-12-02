<?php

namespace AltDesign\AltBlog\Tests;

use AltDesign\AltBlog\ServiceProvider;
use AltDesign\AltBlog\Tests\Concerns\BuildsBlog;
use Statamic\Testing\AddonTestCase;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;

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

        $this->buildBlog();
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
