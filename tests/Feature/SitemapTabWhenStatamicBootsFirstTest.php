<?php

namespace AltDesign\AltBlog\Tests\Feature;

use AltDesign\AltBlog\ServiceProvider;
use AltDesign\AltBlog\Tests\Fakes\SitemapServiceProvider;

class SitemapTabWhenStatamicBootsFirstTest extends SitemapTabTest
{
    protected function getPackageProviders($app): array
    {
        $others = array_diff(parent::getPackageProviders($app), [ServiceProvider::class, SitemapServiceProvider::class]);

        return [...$others, ServiceProvider::class, SitemapServiceProvider::class];
    }
}
