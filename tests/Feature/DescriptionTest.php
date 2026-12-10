<?php

use Statamic\Facades\Entry;

function descriptionTags(string $html): array
{
    preg_match('/name="description" content="([^"]*)"/', $html, $search);
    preg_match('/property="og:description" content="([^"]*)"/', $html, $og);
    preg_match('/name="twitter:description" content="([^"]*)"/', $html, $twitter);

    return [$search[1], $og[1], $twitter[1]];
}

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00');
});

it('describes a post with its standfirst, escaped once', function () {
    $this->makePost('rent', ['standfirst' => 'What changes to "rent & service charges" in April.']);

    $expected = 'What changes to &quot;rent &amp; service charges&quot; in April.';

    expect(descriptionTags($this->get('/blog/rent')->assertOk()->getContent()))
        ->toBe([$expected, $expected, $expected]);
});

it('keeps plain text whole and entities the editor typed as they are', function () {
    $this->makePost('rent', ['standfirst' => 'Rents < £100 &amp; <b>bills</b>.']);

    expect(descriptionTags($this->get('/blog/rent')->getContent())[0])
        ->toBe('Rents &lt; £100 &amp; &lt;b&gt;bills&lt;/b&gt;.');
});

it('falls back to what the site is about in Brand', function (string $url) {
    $this->setBrand(['site_description' => 'Homes, energy & neighbourhoods.']);
    $this->makeTerm('tags', 'repairs');

    $expected = 'Homes, energy &amp; neighbourhoods.';

    expect(descriptionTags($this->get($url)->assertOk()->getContent()))
        ->toBe([$expected, $expected, $expected]);
})->with([
    'page' => ['/about'],
    'tag without a description' => ['/blog/tags/repairs'],
]);

it('prefers the page\'s own summary to Brand', function () {
    $this->setBrand(['site_description' => 'What the site is about.']);
    $this->makePost('rent', ['standfirst' => 'The standfirst.']);

    expect(descriptionTags($this->get('/blog/rent')->getContent()))
        ->toBe(['The standfirst.', 'The standfirst.', 'The standfirst.']);
});

it('leaves sharing to alt-seo on a page with its own search description and no summary', function () {
    $this->setBrand(['site_description' => 'What the site is about.']);
    Entry::find('about')->set('alt_seo_meta_description', 'Written for search.')->save();

    expect(descriptionTags($this->get('/about')->getContent()))
        ->toBe(['Site default', 'Site default', 'Site default']);
});

it('keeps the descriptions an editor wrote on the Search and sharing tab', function (array $data, array $expected) {
    $this->makePost('rent', ['standfirst' => 'The standfirst.', ...$data]);

    expect(descriptionTags($this->get('/blog/rent')->getContent()))->toBe($expected);
})->with([
    'search description' => [
        ['alt_seo_meta_description' => 'Written for search.'],
        ['Site default', 'The standfirst.', 'The standfirst.'],
    ],
    'sharing description' => [
        ['alt_seo_social_description' => 'Written for sharing.'],
        ['The standfirst.', 'Site default', 'Site default'],
    ],
]);

it('describes a category with its description', function () {
    $this->makeTerm('categories', 'housing', data: ['description' => 'News about our homes.']);

    expect(descriptionTags($this->get('/blog/categories/housing')->assertOk()->getContent()))
        ->toBe(['News about our homes.', 'News about our homes.', 'News about our homes.']);
});

it('describes an author with their bio as plain text', function () {
    $this->makeAuthor('sam-writer', ['bio' => [
        $this->paragraph('Sam leads the repairs team.'),
        $this->paragraph('Read their reports', 'https://example.com/reports'),
    ]]);

    expect(descriptionTags($this->get('/authors/sam-writer')->assertOk()->getContent())[0])
        ->toBe('Sam leads the repairs team. Read their reports');
});

it('keeps a space where a bio has a line break', function () {
    $this->makeAuthor('sam-writer', ['bio' => [[
        'type' => 'paragraph',
        'content' => [
            ['type' => 'text', 'text' => 'Sam leads the repairs team.'],
            ['type' => 'hardBreak'],
            ['type' => 'text', 'text' => 'Ask them about damp.'],
        ],
    ]]]);

    expect(descriptionTags($this->get('/authors/sam-writer')->getContent())[0])
        ->toBe('Sam leads the repairs team. Ask them about damp.');
});

it('shortens a long bio at a word', function () {
    $this->makeAuthor('sam-writer', ['bio' => [$this->paragraph(str_repeat('maintenance ', 20))]]);

    $description = descriptionTags($this->get('/authors/sam-writer')->getContent())[0];

    expect($description)->toEndWith('maintenance…')
        ->and(mb_strlen($description))->toBeLessThanOrEqual(161);
});

it('leaves the site default where there is nothing to describe the page with', function (string $url) {
    $this->makePost('plain');
    $this->makeAuthor('no-bio');
    $this->makeTerm('categories', 'housing');

    expect(descriptionTags($this->get($url)->assertOk()->getContent()))
        ->toBe(['Site default', 'Site default', 'Site default']);
})->with([
    'post without a standfirst' => ['/blog/plain'],
    'author without a bio' => ['/authors/no-bio'],
    'category without a description' => ['/blog/categories/housing'],
    'page' => ['/about'],
]);
