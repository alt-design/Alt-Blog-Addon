<?php

namespace AltDesign\AltBlog;

use AltDesign\AltBlog\Authors\DefaultAuthor;
use AltDesign\AltBlog\Authors\HidePostOwner;
use AltDesign\AltBlog\Http\Middleware\IgnoreSearchTermThatIsNotText;
use AltDesign\AltBlog\Modifiers\HeadingIds;
use AltDesign\AltBlog\Seo\SeoSections;
use AltDesign\AltBlog\Sitemap\RenameSitemapTab;
use AltDesign\AltBlog\Tags\AltBlog;
use AltDesign\AltBlog\Widgets\BlogPosts;
use AltDesign\AltBlog\Widgets\BlogWelcome;
use Closure;
use Illuminate\Support\Facades\Event;
use Statamic\CP\Navigation\Nav as Navigation;
use Statamic\Events\EntryBlueprintFound;
use Statamic\Facades\Cascade;
use Statamic\Facades\CP\Nav;
use Statamic\Http\Controllers\CP\Collections\EntriesController;
use Statamic\Providers\AddonServiceProvider;
use Statamic\Statamic;

class ServiceProvider extends AddonServiceProvider
{
    public const GUIDE_NAV_ID = 'tools::editors_guide';

    protected $tags = [
        AltBlog::class,
    ];

    protected $modifiers = [
        HeadingIds::class,
    ];

    protected $widgets = [
        BlogPosts::class,
        BlogWelcome::class,
    ];

    protected $middlewareGroups = [
        'statamic.web' => [
            IgnoreSearchTermThatIsNotText::class,
        ],
    ];

    protected $listen = [
        EntryBlueprintFound::class => [
            HidePostOwner::class,
        ],
    ];

    protected $routes = [
        'web' => __DIR__ . '/../routes/web.php',
        'cp' => __DIR__ . '/../routes/cp.php',
    ];

    public function boot()
    {
        parent::boot();

        $this->app->booted(fn () => $this->afterEveryAddonHasBooted(fn () => Event::subscribe(RenameSitemapTab::class)));
    }

    public function bootAddon()
    {
        Cascade::hydrated(fn ($cascade) => app(SeoSections::class)($cascade));

        EntriesController::hook('creating-entry', function ($payload, $next) {
            return app(DefaultAuthor::class)($payload, $next);
        });

        Nav::extend(fn (Navigation $nav) => $this->addToNav($nav));
    }

    public function addToNav(Navigation $nav): void
    {
        $nav->tools(__('Editor\'s guide'))
            ->id(self::GUIDE_NAV_ID)
            ->route('alt-blog.guide')
            ->icon('content-book-open');
    }

    /**
     * Call this once the application has booted. By then every addon has queued its own boot with
     * Statamic, which runs the queue either just before or just after, depending on provider order.
     */
    protected function afterEveryAddonHasBooted(Closure $callback): void
    {
        Statamic::hasBooted() ? $callback() : Statamic::booted($callback);
    }
}
