<?php

namespace AltDesign\AltBlog\Schema;

use AltDesign\AltBlog\Foundation\Images\SocialImage;
use AltDesign\AltBlog\Foundation\Schema\Graph;
use AltDesign\AltBlog\Foundation\Schema\Nodes;
use AltDesign\AltBlog\Support\BlogConfig;
use AltDesign\AltBlog\Support\Posts;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Contracts\Taxonomies\Term as TermContract;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;

/**
 * Builds the structured data for whatever page is being rendered: a post, an author, the
 * home page, a category or tag, or any other page in a structure.
 */
class SchemaFactory
{
    public function forContent(mixed $content): Graph
    {
        $graph = new Graph;

        if ($content instanceof EntryContract) {
            return match (true) {
                $this->isHome($content) => $this->home($graph),
                Posts::isPost($content) => $this->post($graph, $content),
                Posts::isAuthor($content) => $this->author($graph, $content),
                default => $graph->add(Nodes::breadcrumbList($content->absoluteUrl() ?? '', $this->pageTrail($content))),
            };
        }

        if ($content instanceof TermContract) {
            return $graph->add(Nodes::breadcrumbList($content->absoluteUrl() ?? '', $this->termTrail($content)));
        }

        return $graph;
    }

    protected function home(Graph $graph): Graph
    {
        return $graph
            ->add(Nodes::webSite($this->homeUrl(), $this->siteName(), $this->siteDescription(), Site::current()->lang()))
            ->add($this->organization());
    }

    protected function post(Graph $graph, EntryContract $post): Graph
    {
        $url = $post->absoluteUrl();

        if (! $url) {
            return $graph;
        }

        $featured = Posts::featuredImage($post);
        $published = $post->date();
        $modified = $post->lastModified();

        if ($published && $modified && $modified->lessThan($published)) {
            $modified = $published;
        }

        $graph->add([
            '@type' => 'BlogPosting',
            '@id' => Nodes::id($url, 'article'),
            'headline' => (string) $post->value('title'),
            'description' => $this->plain($post->value(BlogConfig::STANDFIRST)),
            'url' => $url,
            'mainEntityOfPage' => $url,
            'image' => array_values(array_filter([SocialImage::url($featured), SocialImage::original($featured)])),
            'datePublished' => $published?->toIso8601String(),
            'dateModified' => ($modified ?? $published)?->toIso8601String(),
            'inLanguage' => Site::get($post->locale())?->lang(),
            'articleSection' => Posts::categories($post)->first()?->title(),
            'keywords' => Posts::tags($post)->map->title()->implode(', '),
            'author' => Posts::authors($post)->map(fn (EntryContract $author) => $this->person($author))->all(),
            'publisher' => ['@id' => Nodes::id($this->homeUrl(), 'organization')],
        ]);

        return $graph
            ->add($this->organization())
            ->add(Nodes::breadcrumbList($url, $this->postTrail($post)));
    }

    protected function author(Graph $graph, EntryContract $author): Graph
    {
        return $graph
            ->add($this->person($author))
            ->add(Nodes::breadcrumbList($author->absoluteUrl() ?? '', $this->trailTo($author)));
    }

    protected function person(EntryContract $author): array
    {
        $links = $author->get(BlogConfig::AUTHOR_LINKS);

        return Nodes::person(
            name: (string) $author->value('title'),
            url: $author->absoluteUrl(),
            extra: [
                'jobTitle' => $this->plain($author->value(BlogConfig::AUTHOR_ROLE)),
                'image' => SocialImage::original(Posts::asset($author, BlogConfig::AUTHOR_PHOTO)),
            ],
            sameAs: is_array($links) ? array_values($links) : [],
        );
    }

    protected function organization(): array
    {
        $logo = BlogConfig::brand('logo');

        return Nodes::organization($this->homeUrl(), $this->siteName(), SocialImage::original(is_iterable($logo) ? collect($logo)->first() : $logo));
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    protected function postTrail(EntryContract $post): array
    {
        $trail = $this->trailTo(null);

        if ($mount = $post->collection()->mount()) {
            $trail[] = $this->crumb($mount->value('title'), $mount->absoluteUrl());
        }

        if ($category = Posts::categories($post)->first()) {
            $trail[] = $this->crumb($category->title(), $category->absoluteUrl());
        }

        $trail[] = $this->crumb($post->value('title'), $post->absoluteUrl());

        return array_values(array_filter($trail));
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    protected function termTrail(TermContract $term): array
    {
        $trail = $this->trailTo(null);

        if ($mount = $term->collection()?->mount()) {
            $trail[] = $this->crumb($mount->value('title'), $mount->absoluteUrl());
        }

        $trail[] = $this->crumb($term->title(), $term->absoluteUrl());

        return array_values(array_filter($trail));
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    protected function pageTrail(EntryContract $page): array
    {
        $ancestors = [];
        $parent = method_exists($page, 'parent') ? $page->parent() : null;

        while ($parent && ! $this->isHome($parent) && count($ancestors) < 20) {
            array_unshift($ancestors, $this->crumb($parent->value('title'), $parent->absoluteUrl()));
            $parent = $parent->parent();
        }

        return array_values(array_filter([
            ...$this->trailTo(null),
            ...$ancestors,
            $this->crumb($page->value('title'), $page->absoluteUrl()),
        ]));
    }

    /**
     * @return list<array{name: string, url: string}|null>
     */
    protected function trailTo(?EntryContract $entry): array
    {
        $home = Entry::findByUri('/', Site::current()->handle());
        $trail = [$this->crumb($home?->value('title') ?: __('Home'), $this->homeUrl())];

        if ($entry) {
            $trail[] = $this->crumb($entry->value('title'), $entry->absoluteUrl());
        }

        return $trail;
    }

    /**
     * @return array{name: string, url: string}|null
     */
    protected function crumb(mixed $name, ?string $url): ?array
    {
        $name = $this->plain($name);

        return $name && $url ? ['name' => $name, 'url' => $url] : null;
    }

    protected function isHome(EntryContract $entry): bool
    {
        return $entry->uri() === '/';
    }

    protected function homeUrl(): string
    {
        return Site::current()->absoluteUrl();
    }

    protected function siteName(): string
    {
        return (string) Site::current()->name();
    }

    protected function siteDescription(): ?string
    {
        return $this->plain(BlogConfig::brand('site_description'));
    }

    protected function plain(mixed $value): ?string
    {
        $text = trim(strip_tags((string) $value));

        return $text === '' ? null : html_entity_decode($text, ENT_QUOTES | ENT_HTML5);
    }
}
