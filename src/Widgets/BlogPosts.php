<?php

namespace AltDesign\AltBlog\Widgets;

use AltDesign\AltBlog\Support\BlogConfig;
use Statamic\Facades\Entry;
use Statamic\Facades\User;
use Statamic\Widgets\Widget;

/**
 * Drafts, scheduled posts or recently published posts on the dashboard.
 * In config/statamic/cp.php: ['type' => 'blog_posts', 'status' => 'draft'].
 */
class BlogPosts extends Widget
{
    protected const STATUSES = [
        'draft' => [
            'title' => 'Drafts',
            'icon' => 'edit-pen',
            'empty' => 'No drafts. Posts you save without publishing appear here.',
            'sort' => 'last_modified',
            'direction' => 'desc',
        ],
        'scheduled' => [
            'title' => 'Scheduled',
            'icon' => 'calendar',
            'empty' => 'Nothing scheduled. Set a future publish date to schedule a post.',
            'sort' => 'date',
            'direction' => 'asc',
        ],
        'published' => [
            'title' => 'Recently published',
            'icon' => 'checkmark',
            'empty' => 'Nothing published yet.',
            'sort' => 'date',
            'direction' => 'desc',
        ],
    ];

    public function html()
    {
        $collection = BlogConfig::postsCollection();
        $status = $this->config('status', 'published');
        $settings = self::STATUSES[$status] ?? null;

        if (! $settings || ! User::current()?->can("view {$collection} entries")) {
            return '';
        }

        $posts = Entry::query()
            ->where('collection', $collection)
            ->whereStatus($status)
            ->orderBy($settings['sort'], $settings['direction'])
            ->limit(max(1, (int) $this->config('limit', 5)))
            ->get();

        return view('alt-blog::widgets.posts', [
            'title' => __($this->config('title', $settings['title'])),
            'icon' => $settings['icon'],
            'empty' => __($settings['empty']),
            'posts' => $posts,
        ]);
    }
}
