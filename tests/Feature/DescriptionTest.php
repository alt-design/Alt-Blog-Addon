<?php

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
