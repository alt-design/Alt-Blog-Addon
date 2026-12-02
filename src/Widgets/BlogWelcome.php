<?php

namespace AltDesign\AltBlog\Widgets;

use AltDesign\AltBlog\Support\BlogConfig;
use Illuminate\Support\Str;
use Statamic\Facades\Site;
use Statamic\Facades\User;
use Statamic\Widgets\Widget;

/**
 * The dashboard's welcome panel: three first steps, a Write a post button and a link to the
 * editor's guide. In config/statamic/cp.php: ['type' => 'blog_welcome', 'width' => 100].
 */
class BlogWelcome extends Widget
{
    public function html()
    {
        $user = User::current();
        $collection = BlogConfig::postsCollection();

        return view('alt-blog::widgets.welcome', [
            'firstName' => Str::before((string) $user?->get('name'), ' '),
            'siteName' => Site::selected()->name(),
            'createUrl' => $user?->can("create {$collection} entries")
                ? cp_route('collections.entries.create', [$collection, Site::selected()->handle()])
                : null,
            'guideUrl' => cp_route('alt-blog.guide'),
        ]);
    }
}
