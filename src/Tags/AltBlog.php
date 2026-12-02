<?php

namespace AltDesign\AltBlog\Tags;

use AltDesign\AltBlog\Foundation\Content\BardBlocks;
use AltDesign\AltBlog\Related\RelatedPosts;
use AltDesign\AltBlog\Schema\SchemaFactory;
use AltDesign\AltBlog\Support\BlogConfig;
use AltDesign\AltBlog\Support\Posts;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;
use Statamic\Fields\Value;
use Statamic\Tags\Concerns\OutputsItems;
use Statamic\Tags\Tags;
use Statamic\View\Cascade;

class AltBlog extends Tags
{
    use OutputsItems;

    public const SCHEMA_OFF_SECTION = 'alt_blog_schema';

    /**
     * The page's structured data as one JSON-LD script. {{ alt_blog:schema }}
     */
    public function schema(): string
    {
        $cascade = app(Cascade::class);

        if (trim((string) $cascade->sections()->get(self::SCHEMA_OFF_SECTION)) === 'off') {
            return '';
        }

        return app(SchemaFactory::class)->forContent($cascade->content())->toScript();
    }

    /**
     * Posts related to the current one. {{ alt_blog:related }}...{{ /alt_blog:related }}
     */
    public function related(): mixed
    {
        $post = $this->currentPost();
        $limit = $this->params->int('limit', BlogConfig::integerSetting('related_count', 3));

        $related = $post ? app(RelatedPosts::class)->for($post, $limit) : collect();

        if ($related->isEmpty() && ! $this->params->get('as')) {
            return $this->parseNoResults();
        }

        return $this->output($related);
    }

    /**
     * The H2 to H4 headings of a Bard field, with the ids heading_ids gives them.
     * {{ alt_blog:toc :content="content" }}...{{ /alt_blog:toc }}
     */
    public function toc(): mixed
    {
        $value = $this->params->has('content')
            ? $this->params->get('content')
            : $this->context->get(BlogConfig::CONTENT);

        $headings = collect(BardBlocks::headings($value));

        if ($headings->isEmpty() && ! $this->params->get('as')) {
            return $this->parseNoResults();
        }

        return $this->output($headings);
    }

    /**
     * The feed discovery link for the page head. {{ alt_blog:feed }}
     */
    public function feed(): string
    {
        if (! config('alt-blog.feed.path') || ! app('router')->has('alt-blog.feed')) {
            return '';
        }

        $title = config('alt-blog.feed.title') ?: Site::current()->name();

        return sprintf(
            '<link rel="alternate" type="application/rss+xml" title="%s" href="%s">',
            e($title),
            e(route('alt-blog.feed')),
        );
    }

    protected function currentPost(): ?EntryContract
    {
        $entry = $this->params->get('entry') ?? $this->context->get('id');

        if ($entry instanceof Value) {
            $entry = $entry->value();
        }

        if (is_string($entry)) {
            $entry = Entry::find($entry);
        }

        return Posts::isPost($entry) ? $entry : null;
    }
}
