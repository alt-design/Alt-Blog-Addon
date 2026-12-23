<?php

namespace AltDesign\AltBlog\Sitemap;

use Illuminate\Events\Dispatcher;
use Statamic\Events\EntryBlueprintFound;
use Statamic\Events\TermBlueprintFound;

/**
 * Gives the tab Alt Sitemap adds to entry and term blueprints a plain name.
 *
 * It has to be subscribed after Alt Sitemap's own listener, so it lives outside the
 * Listeners and Subscribers folders, which Statamic registers as each addon boots.
 */
class RenameSitemapTab
{
    public const TAB = 'alt_sitemap';

    public const DISPLAY = 'Sitemap';

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(EntryBlueprintFound::class, [self::class, 'rename']);
        $events->listen(TermBlueprintFound::class, [self::class, 'rename']);
    }

    public function rename(EntryBlueprintFound|TermBlueprintFound $event): void
    {
        $contents = $event->blueprint->contents();

        if (! isset($contents['tabs'][self::TAB])) {
            return;
        }

        $contents['tabs'][self::TAB]['display'] = self::DISPLAY;

        $event->blueprint->setContents($contents);
    }
}
