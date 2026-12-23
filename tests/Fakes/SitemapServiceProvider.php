<?php

namespace AltDesign\AltBlog\Tests\Fakes;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Statamic\Events\EntryBlueprintFound;
use Statamic\Events\TermBlueprintFound;
use Statamic\Statamic;

/**
 * Adds a tab to blueprints at the point Alt Sitemap does: from a listener registered while Statamic boots the addons.
 */
class SitemapServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Statamic::booted(fn () => Event::listen([EntryBlueprintFound::class, TermBlueprintFound::class], $this->addTab(...)));
    }

    public function addTab(EntryBlueprintFound|TermBlueprintFound $event): void
    {
        $contents = $event->blueprint->contents();

        $contents['tabs']['alt_sitemap'] = [
            'display' => 'Alt Sitemap',
            'sections' => [['fields' => [['handle' => 'sitemap_priority', 'field' => ['type' => 'float']]]]],
        ];

        $event->blueprint->setContents($contents);
    }
}
