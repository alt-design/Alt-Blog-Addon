<?php

use AltDesign\AltBlog\Related\RelatedPosts;
use Statamic\Facades\Entry;

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00');

    $this->makeTerm('categories', 'housing');
    $this->makeTerm('categories', 'news');
    $this->makeTerm('tags', 'repairs');
    $this->makeTerm('tags', 'rent');
    $this->makeTerm('tags', 'damp');
});

function relatedIds(string $post, int $limit = 3): array
{
    return app(RelatedPosts::class)->for(Entry::find($post), $limit)->map->id()->all();
}

it('ranks the same category first, then the most shared tags, then newest', function () {
    $this->makePost('current', ['categories' => ['housing'], 'tags' => ['repairs', 'rent']]);
    $this->makePost('same-category-old', ['categories' => ['housing']], '2026-01-01');
    $this->makePost('same-category-new', ['categories' => ['housing']], '2026-06-01');
    $this->makePost('two-tags', ['categories' => ['news'], 'tags' => ['repairs', 'rent']]);
    $this->makePost('one-tag', ['categories' => ['news'], 'tags' => ['rent']]);
    $this->makePost('unrelated', ['categories' => ['news'], 'tags' => ['damp']]);

    expect(relatedIds('current', 5))->toBe(['same-category-new', 'same-category-old', 'two-tags', 'one-tag']);
});

it('puts the editor\'s picks first in their order, then tops up automatically', function () {
    $this->makePost('current', ['categories' => ['housing'], 'related' => ['picked-b', 'picked-a']]);
    $this->makePost('picked-a', ['categories' => ['news']]);
    $this->makePost('picked-b', ['categories' => ['news']]);
    $this->makePost('automatic', ['categories' => ['housing']]);

    expect(relatedIds('current'))->toBe(['picked-b', 'picked-a', 'automatic']);
});

it('never repeats a post, never includes the post itself and never exceeds the limit', function () {
    $this->makePost('current', ['categories' => ['housing'], 'related' => ['current', 'picked', 'picked']]);
    $this->makePost('picked', ['categories' => ['housing']]);
    $this->makePost('other-1', ['categories' => ['housing']]);
    $this->makePost('other-2', ['categories' => ['housing']]);

    $ids = relatedIds('current', 2);

    expect($ids)->toHaveCount(2)
        ->and($ids[0])->toBe('picked')
        ->and($ids)->not->toContain('current');
});

it('skips drafts and scheduled posts, whether picked or automatic', function () {
    $this->makePost('current', ['categories' => ['housing'], 'related' => ['draft', 'scheduled']]);
    $this->makePost('draft', ['categories' => ['housing']], published: false);
    $this->makePost('scheduled', ['categories' => ['housing']], '2027-01-01');
    $this->makePost('live', ['categories' => ['housing']]);

    expect(relatedIds('current'))->toBe(['live']);
});

it('returns nothing for a limit of 0 or a post with no category, tags or picks', function () {
    $this->makePost('current', ['categories' => ['housing']]);
    $this->makePost('lonely');
    $this->makePost('other', ['categories' => ['housing']]);

    expect(relatedIds('current', 0))->toBe([])
        ->and(relatedIds('lonely'))->toBe([]);
});

it('uses the related count from Blog settings in the tag', function () {
    $this->setBlogSettings(['related_count' => 1]);
    $this->makePost('current', ['categories' => ['housing']]);
    $this->makePost('newer', ['categories' => ['housing']], '2026-11-20');
    $this->makePost('older', ['categories' => ['housing']], '2026-10-01');

    $html = $this->get('/blog/current')->assertOk()->getContent();

    expect($html)->toContain('<a href="/blog/newer">Newer</a>')
        ->not->toContain('/blog/older');
});
