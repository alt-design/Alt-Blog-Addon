<?php

namespace AltDesign\AltBlog;

use AltDesign\AltBlog\Modifiers\HeadingIds;
use AltDesign\AltBlog\Seo\SeoSections;
use AltDesign\AltBlog\Tags\AltBlog;
use Statamic\Facades\Cascade;
use Statamic\Providers\AddonServiceProvider;

class ServiceProvider extends AddonServiceProvider
{
    protected $tags = [
        AltBlog::class,
    ];

    protected $modifiers = [
        HeadingIds::class,
    ];

    protected $routes = [
        'web' => __DIR__ . '/../routes/web.php',
    ];

    public function bootAddon()
    {
        Cascade::hydrated(fn ($cascade) => app(SeoSections::class)($cascade));
    }
}
