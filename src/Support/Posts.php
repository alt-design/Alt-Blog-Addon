<?php

namespace AltDesign\AltBlog\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Statamic\Contracts\Assets\Asset;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Contracts\Taxonomies\Term as TermContract;
use Statamic\Facades\Asset as AssetFacade;
use Statamic\Facades\Collection as CollectionFacade;
use Statamic\Facades\Entry;
use Statamic\Facades\Term;
use Statamic\Taxonomies\LocalizedTerm;

/**
 * Reads the blog's own fields from posts and authors, from their stored values rather than
 * the augmented ones, so every caller sees the same thing whatever the field config says.
 */
class Posts
{
    public static function isPost(mixed $content): bool
    {
        return $content instanceof EntryContract
            && $content->collectionHandle() === BlogConfig::postsCollection();
    }

    public static function isAuthor(mixed $content): bool
    {
        return $content instanceof EntryContract
            && $content->collectionHandle() === BlogConfig::authorsCollection();
    }

    /**
     * @return Collection<int, EntryContract>
     */
    public static function authors(EntryContract $post): Collection
    {
        return self::publishedEntries(Arr::wrap($post->get(BlogConfig::AUTHORS)), $post->locale())
            ->filter(fn (EntryContract $entry) => self::isAuthor($entry))
            ->values();
    }

    /**
     * @return Collection<int, TermContract>
     */
    public static function categories(EntryContract $post): Collection
    {
        return self::terms($post, BlogConfig::CATEGORIES, BlogConfig::categoriesTaxonomy());
    }

    /**
     * @return Collection<int, TermContract>
     */
    public static function tags(EntryContract $post): Collection
    {
        return self::terms($post, BlogConfig::TAGS, BlogConfig::tagsTaxonomy());
    }

    public static function featuredImage(EntryContract $post): ?Asset
    {
        return self::asset($post, BlogConfig::FEATURED_IMAGE);
    }

    public static function asset(mixed $item, string $field): ?Asset
    {
        $value = Arr::first(Arr::wrap($item->get($field)));

        if (! is_string($value) || $value === '') {
            return null;
        }

        $container = $item->blueprint()?->field($field)?->get('container');

        if ($container && ! str_contains($value, '::')) {
            $value = "{$container}::{$value}";
        }

        return AssetFacade::find($value);
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<int, EntryContract>
     */
    public static function publishedEntries(array $ids, ?string $site = null): Collection
    {
        return collect($ids)
            ->filter(fn ($id) => is_string($id) && $id !== '')
            ->unique()
            ->map(function (string $id) use ($site) {
                $entry = Entry::find($id);

                if ($entry && $site && $entry->locale() !== $site) {
                    $entry = $entry->in($site);
                }

                return $entry;
            })
            ->filter(fn ($entry) => $entry instanceof EntryContract && $entry->status() === 'published')
            ->values();
    }

    /**
     * @return Collection<int, TermContract>
     */
    protected static function terms(EntryContract $post, string $field, string $taxonomy): Collection
    {
        $collection = CollectionFacade::findByHandle(BlogConfig::postsCollection());

        return collect(Arr::wrap($post->get($field)))
            ->filter(fn ($slug) => is_string($slug) && $slug !== '')
            ->map(fn (string $slug) => Term::find(str_contains($slug, '::') ? $slug : "{$taxonomy}::{$slug}"))
            ->filter()
            ->map(function ($term) use ($post, $collection) {
                $base = $term instanceof LocalizedTerm ? $term->term() : $term;
                $term = (clone $base)->in($post->locale());

                return $collection ? $term->collection($collection) : $term;
            })
            ->values();
    }
}
