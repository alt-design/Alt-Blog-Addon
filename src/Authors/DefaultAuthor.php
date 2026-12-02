<?php

namespace AltDesign\AltBlog\Authors;

use AltDesign\AltBlog\Support\BlogConfig;
use Closure;
use Illuminate\Support\Arr;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Entry;
use Statamic\Facades\User;
use Statamic\Hooks\Payload;

/**
 * Fills a new post's Author with the author entry linked to the signed-in user. Runs as the
 * control panel's creating-entry hook, which only fires when the create form is built, so
 * existing posts are never touched.
 */
class DefaultAuthor
{
    public function __invoke(Payload $payload, Closure $next): mixed
    {
        $entry = $payload->entry;
        $values = $payload->values ?? [];

        if ($this->shouldFill($entry, $values) && ($author = $this->authorFor((string) User::current()?->id(), $entry->locale()))) {
            $payload->values = [...$values, BlogConfig::AUTHORS => [$author->id()]];
        }

        return $next($payload);
    }

    public function authorFor(?string $userId, ?string $site = null): ?EntryContract
    {
        if (! $userId) {
            return null;
        }

        $query = Entry::query()->where('collection', BlogConfig::authorsCollection());

        if ($site) {
            $query->where('site', $site);
        }

        return $query
            ->orderBy('title')
            ->get()
            ->first(fn (EntryContract $author) => $author->published()
                && in_array($userId, array_map('strval', Arr::wrap($author->get(BlogConfig::AUTHOR_USER))), true));
    }

    protected function shouldFill(mixed $entry, array $values): bool
    {
        return $entry instanceof EntryContract
            && $entry->collectionHandle() === BlogConfig::postsCollection()
            && empty($values[BlogConfig::AUTHORS]);
    }
}
