<?php

namespace AltDesign\AltBlog\Related;

use AltDesign\AltBlog\Support\BlogConfig;
use AltDesign\AltBlog\Support\Posts;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Entry;

/**
 * The editor's own picks first, in their order, then posts in the same category, then posts
 * sharing the most tags, newest first.
 */
class RelatedPosts
{
    protected const CATEGORY_SCORE = 100;

    protected const TAG_SCORE = 10;

    /**
     * @return Collection<int, EntryContract>
     */
    public function for(EntryContract $post, int $limit): Collection
    {
        if ($limit < 1) {
            return collect();
        }

        $picked = Posts::publishedEntries(Arr::wrap($post->get(BlogConfig::RELATED)), $post->locale())
            ->filter(fn (EntryContract $entry) => Posts::isPost($entry) && $entry->id() !== $post->id())
            ->take($limit);

        if ($picked->count() >= $limit) {
            return $picked->values();
        }

        $exclude = $picked->map->id()->push($post->id())->all();

        return $picked
            ->concat($this->automatic($post, $exclude)->take($limit - $picked->count()))
            ->values();
    }

    /**
     * @param  list<string>  $exclude
     * @return Collection<int, EntryContract>
     */
    protected function automatic(EntryContract $post, array $exclude): Collection
    {
        $categories = $this->termIds($post, BlogConfig::CATEGORIES, BlogConfig::categoriesTaxonomy());
        $tags = $this->termIds($post, BlogConfig::TAGS, BlogConfig::tagsTaxonomy());

        if ($categories === [] && $tags === []) {
            return collect();
        }

        return Entry::query()
            ->where('collection', BlogConfig::postsCollection())
            ->where('site', $post->locale())
            ->whereStatus('published')
            ->whereNotIn('id', $exclude)
            ->whereTaxonomyIn([...$categories, ...$tags])
            ->get()
            ->map(fn (EntryContract $candidate) => [
                'entry' => $candidate,
                'score' => $this->score($candidate, $categories, $tags),
                'date' => $candidate->date()?->getTimestamp() ?? 0,
            ])
            ->sort(fn (array $a, array $b) => [$b['score'], $b['date'], $a['entry']->id()] <=> [$a['score'], $a['date'], $b['entry']->id()])
            ->pluck('entry')
            ->values();
    }

    /**
     * @param  list<string>  $categories
     * @param  list<string>  $tags
     */
    protected function score(EntryContract $candidate, array $categories, array $tags): int
    {
        $candidateCategories = $this->termIds($candidate, BlogConfig::CATEGORIES, BlogConfig::categoriesTaxonomy());
        $candidateTags = $this->termIds($candidate, BlogConfig::TAGS, BlogConfig::tagsTaxonomy());

        $sharesCategory = array_intersect($categories, $candidateCategories) !== [];

        return ($sharesCategory ? self::CATEGORY_SCORE : 0)
            + count(array_intersect($tags, $candidateTags)) * self::TAG_SCORE;
    }

    /**
     * @return list<string>
     */
    protected function termIds(EntryContract $entry, string $field, string $taxonomy): array
    {
        return collect(Arr::wrap($entry->get($field)))
            ->filter(fn ($slug) => is_string($slug) && $slug !== '')
            ->map(fn (string $slug) => str_contains($slug, '::') ? $slug : "{$taxonomy}::{$slug}")
            ->unique()
            ->values()
            ->all();
    }
}
