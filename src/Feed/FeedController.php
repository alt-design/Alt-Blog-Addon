<?php

namespace AltDesign\AltBlog\Feed;

use AltDesign\AltBlog\Support\BlogConfig;
use Illuminate\Http\Response;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;

class FeedController
{
    public function __invoke(FeedBuilder $builder): Response
    {
        abort_unless(Collection::findByHandle(BlogConfig::postsCollection()), 404);

        $site = Site::current();

        $posts = Entry::query()
            ->where('collection', BlogConfig::postsCollection())
            ->where('site', $site->handle())
            ->whereStatus('published')
            ->orderBy('date', 'desc')
            ->limit(max(1, (int) config('alt-blog.feed.limit', 20)))
            ->get();

        $xml = $builder->build(
            posts: $posts,
            title: config('alt-blog.feed.title') ?: $site->name(),
            siteUrl: $site->absoluteUrl(),
            feedUrl: url()->current(),
            description: $this->description(),
            language: $site->lang(),
        );

        return response($xml, 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=900',
            'X-Statamic-Uncacheable' => 'true',
        ]);
    }

    protected function description(): ?string
    {
        $description = trim(strip_tags((string) BlogConfig::brand(BlogConfig::SITE_DESCRIPTION)));

        return $description === '' ? null : $description;
    }
}
