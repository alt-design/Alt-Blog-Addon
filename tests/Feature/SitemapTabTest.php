<?php

namespace AltDesign\AltBlog\Tests\Feature;

use AltDesign\AltBlog\ServiceProvider;
use AltDesign\AltBlog\Tests\Fakes\SitemapServiceProvider;
use AltDesign\AltBlog\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Statamic\Facades\Collection;
use Statamic\Facades\Taxonomy;
use Statamic\Fields\Blueprint;

/**
 * Boots the providers in the order an installed site does, by package name: Alt Blog, Alt Sitemap, then Statamic.
 */
class SitemapTabTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        $others = array_diff(parent::getPackageProviders($app), [ServiceProvider::class]);

        return [ServiceProvider::class, SitemapServiceProvider::class, ...$others];
    }

    /**
     * @return array<string, array{0: callable(): Blueprint}>
     */
    public static function blueprints(): array
    {
        return [
            'entry' => [fn () => Collection::findByHandle('posts')->entryBlueprint()],
            'term' => [fn () => Taxonomy::findByHandle('categories')->termBlueprint()],
        ];
    }

    #[DataProvider('blueprints')]
    public function test_it_renames_the_sitemap_tab_and_keeps_its_fields(callable $blueprint): void
    {
        $blueprint = $blueprint();

        $this->assertSame('Sitemap', $blueprint->contents()['tabs']['alt_sitemap']['display'] ?? null);
        $this->assertTrue($blueprint->hasField('sitemap_priority'));
    }
}
