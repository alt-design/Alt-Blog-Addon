<?php

use Statamic\Facades\Term;

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00');
    $this->makeTerm('tags', 'repairs');
    $this->makeTerm('categories', 'housing');
});

function robotsOn(string $html): string
{
    preg_match('/name="robots" content="([^"]+)"/', $html, $match);

    return $match[1];
}

it('keeps a tag page out of search results until it has enough published posts', function (int $published, string $robots) {
    $this->setBlogSettings(['tag_index_threshold' => 3]);

    foreach (range(1, $published) as $number) {
        $this->makePost("post-{$number}", ['tags' => ['repairs']]);
    }

    expect(robotsOn($this->get('/blog/tags/repairs')->assertOk()->getContent()))->toBe($robots);
})->with([
    'one under' => [2, 'noindex, follow'],
    'exactly enough' => [3, 'index, follow'],
]);

it('does not count drafts or scheduled posts', function () {
    $this->setBlogSettings(['tag_index_threshold' => 2]);
    $this->makePost('live', ['tags' => ['repairs']]);
    $this->makePost('draft', ['tags' => ['repairs']], published: false);
    $this->makePost('scheduled', ['tags' => ['repairs']], '2027-01-01');

    expect(robotsOn($this->get('/blog/tags/repairs')->getContent()))->toBe('noindex, follow');
});

it('uses 3 when Blog settings has no threshold', function () {
    $this->makePost('post-1', ['tags' => ['repairs']]);
    $this->makePost('post-2', ['tags' => ['repairs']]);

    expect(robotsOn($this->get('/blog/tags/repairs')->getContent()))->toBe('noindex, follow');
});

it('never hides a tag page when the threshold is 0', function () {
    $this->setBlogSettings(['tag_index_threshold' => 0]);
    $this->makePost('live', ['tags' => ['repairs']]);

    expect(robotsOn($this->get('/blog/tags/repairs')->getContent()))->toBe('index, follow');
});

it('keeps an editor\'s nofollow on a thin tag page', function () {
    Term::find('tags::repairs')->set('alt_seo_nofollow', true)->save();
    $this->makePost('live', ['tags' => ['repairs']]);

    expect(robotsOn($this->get('/blog/tags/repairs')->getContent()))->toBe('noindex, nofollow');
});

it('leaves categories alone', function () {
    $this->makePost('live', ['categories' => ['housing']]);

    expect(robotsOn($this->get('/blog/categories/housing')->assertOk()->getContent()))->toBe('index, follow');
});
