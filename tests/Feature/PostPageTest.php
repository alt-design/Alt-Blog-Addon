<?php

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00');
});

it('renders a post through the kit-shaped templates', function () {
    $this->makePost('first-post', ['standfirst' => 'Short summary.']);

    $this->get('/blog/first-post')
        ->assertOk()
        ->assertSee('<h1>First post</h1>', false);
});

it('gives body headings ids that match the table of contents, across text blocks and sets', function () {
    $this->makeAsset();
    $this->makePost('guide', ['content' => [
        $this->heading(2, 'Overview'),
        $this->paragraph('One'),
        $this->set(['type' => 'pull_quote', 'quote' => 'Hello']),
        $this->heading(2, 'Overview'),
        $this->heading(3, 'Next steps'),
    ]]);

    $html = $this->get('/blog/guide')->assertOk()->getContent();

    expect($html)
        ->toContain('<h2 id="overview">Overview</h2>')
        ->toContain('<h2 id="overview-2">Overview</h2>')
        ->toContain('<h3 id="next-steps">Next steps</h3>')
        ->toContain('<a href="#overview" data-level="2" data-count="1">Overview</a>')
        ->toContain('<a href="#overview-2" data-level="2" data-count="2">Overview</a>')
        ->toContain('<a href="#next-steps" data-level="3" data-count="3">Next steps</a>')
        ->toContain('<div class="set-pull_quote"></div>');
});

it('shows no_results in the table of contents when the post has no headings', function () {
    $this->makePost('plain', ['content' => [$this->paragraph('Just text')]]);

    $this->get('/blog/plain')->assertOk()->assertSee('<span>No headings</span>', false);
});

it('hands the cropped featured image to alt-seo for link previews', function () {
    $this->makeAsset('photo.jpg', '30-70-1');
    $this->makePost('pictured', ['featured_image' => 'photo.jpg']);

    $html = $this->get('/blog/pictured')->assertOk()->getContent();

    preg_match('/property="og:image" content="([^"]+)"/', $html, $og);
    preg_match('/name="twitter:image" content="([^"]+)"/', $html, $twitter);

    expect($og[1])
        ->toMatch('#^https?://[^/]+/img/#')
        ->toContain('w=1200', 'h=630', 'fit=crop-30-70-1')
        ->and($twitter[1])->toBe($og[1]);
});

it('leaves alt-seo alone when the post has no featured image or its own social image', function (array $data) {
    $this->makeAsset();
    $this->makePost('no-override', $data);

    $this->get('/blog/no-override')
        ->assertOk()
        ->assertSee('property="og:image" content="https://example.com/default.jpg"', false);
})->with([
    'no featured image' => [[]],
    'own social image' => [['featured_image' => 'photo.jpg', 'alt_seo_social_image' => 'photo.jpg']],
    'missing asset' => [['featured_image' => 'gone.jpg']],
]);
