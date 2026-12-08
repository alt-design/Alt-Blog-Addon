<?php

namespace AltDesign\AltBlog\Tests\Concerns;

use Statamic\Contracts\Assets\Asset as AssetContract;
use Statamic\Contracts\Auth\User as UserContract;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Contracts\Taxonomies\Term as TermContract;
use Statamic\Facades\Asset;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Role;
use Statamic\Facades\Taxonomy;
use Statamic\Facades\Term;
use Statamic\Facades\User;

/**
 * A small blog shaped like the starter kit, built in memory from the kit's own blueprints.
 */
trait BuildsBlog
{
    protected function buildBlog(): void
    {
        Blueprint::setDirectory(__DIR__ . '/../__fixtures__/blueprints');

        AssetContainer::make('assets')->disk('assets')->save();

        Taxonomy::make('categories')->title('Categories')->termTemplate('categories/show')->save();
        Taxonomy::make('tags')->title('Tags')->termTemplate('tags/show')->save();

        $pages = Collection::make('pages')
            ->routes('{parent_uri}/{slug}')
            ->structureContents(['root' => true])
            ->template('default')
            ->layout('layout');
        $pages->save();

        Entry::make()->collection('pages')->id('home')->slug('home')->data(['title' => 'Home'])->save();
        Entry::make()->collection('pages')->id('blog')->slug('blog')->data(['title' => 'Blog'])->save();
        Entry::make()->collection('pages')->id('about')->slug('about')->data(['title' => 'About us'])->save();
        Entry::make()->collection('pages')->id('team')->slug('team')->data(['title' => 'Our team'])->save();

        $pages->structure()->in('default')->tree([
            ['entry' => 'home'],
            ['entry' => 'blog'],
            ['entry' => 'about', 'children' => [['entry' => 'team']]],
        ])->save();

        Collection::make('posts')
            ->dated(true)
            ->futureDateBehavior('private')
            ->pastDateBehavior('public')
            ->routes('{mount}/{slug}')
            ->mount('blog')
            ->taxonomies(['categories', 'tags'])
            ->template('posts/show')
            ->layout('layout')
            ->save();

        Collection::make('authors')
            ->routes('authors/{slug}')
            ->template('authors/show')
            ->layout('layout')
            ->save();

        GlobalSet::make('blog_settings')->title('Blog settings')->save();
        GlobalSet::make('brand')->title('Brand')->save();
    }

    protected function makePost(string $slug, array $data = [], string $date = '2026-11-01', bool $published = true): EntryContract
    {
        $entry = Entry::make()
            ->collection('posts')
            ->id($slug)
            ->slug($slug)
            ->date($date)
            ->published($published)
            ->data(['title' => ucfirst(str_replace('-', ' ', $slug)), ...$data]);

        $entry->save();

        return $entry;
    }

    protected function makeAuthor(string $slug, array $data = []): EntryContract
    {
        $entry = Entry::make()
            ->collection('authors')
            ->id($slug)
            ->slug($slug)
            ->data(['title' => ucwords(str_replace('-', ' ', $slug)), ...$data]);

        $entry->save();

        return $entry;
    }

    protected function makeTerm(string $taxonomy, string $slug, ?string $title = null, array $data = []): TermContract
    {
        $term = Term::make($slug)->taxonomy($taxonomy)->dataForLocale('default', ['title' => $title ?? ucfirst($slug), ...$data]);

        $term->save();

        return $term;
    }

    protected function makeAsset(string $path = 'photo.jpg', ?string $focus = null, array $data = []): AssetContract
    {
        $asset = Asset::make()->container('assets')->path($path);

        foreach (array_filter([...$data, 'focus' => $focus]) as $key => $value) {
            $asset->set($key, $value);
        }

        $asset->save();

        return $asset;
    }

    protected function setBlogSettings(array $data): void
    {
        GlobalSet::findByHandle('blog_settings')->in('default')->data($data)->save();
    }

    protected function setBrand(array $data): void
    {
        GlobalSet::findByHandle('brand')->in('default')->data($data)->save();
    }

    protected function actingAsUser(string $id = 'editor', bool $super = true, array $permissions = []): UserContract
    {
        $user = User::make()->id($id)->email("{$id}@example.com")->set('name', 'Sam Writer');

        if ($super) {
            $user->makeSuper();
        } else {
            Role::make("{$id}-role")->permissions($permissions)->save();
            $user->assignRole("{$id}-role");
        }

        $this->actingAs($user);

        return $user;
    }

    protected function heading(int $level, string $text): array
    {
        return ['type' => 'heading', 'attrs' => ['level' => $level], 'content' => [['type' => 'text', 'text' => $text]]];
    }

    protected function paragraph(string $text, ?string $href = null): array
    {
        $node = ['type' => 'text', 'text' => $text];

        if ($href) {
            $node['marks'] = [['type' => 'link', 'attrs' => ['href' => $href]]];
        }

        return ['type' => 'paragraph', 'content' => [$node]];
    }

    protected function set(array $values): array
    {
        static $count = 0;
        $count++;

        return ['type' => 'set', 'attrs' => ['id' => "set-{$count}", 'values' => $values]];
    }
}
