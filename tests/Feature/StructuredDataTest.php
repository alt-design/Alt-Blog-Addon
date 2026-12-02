<?php

use Statamic\Facades\Entry;
use Statamic\Facades\Term;

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00');
    $this->makeTerm('categories', 'housing', 'Housing');
    $this->makeTerm('tags', 'repairs', 'Repairs');
    $this->makeTerm('tags', 'rent', 'Rent');
});

function schemaGraph(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    expect($matches[1])->toHaveCount(1);

    $json = json_decode($matches[1][0], true, flags: JSON_THROW_ON_ERROR);

    expect($json['@context'])->toBe('https://schema.org');

    return collect($json['@graph'])->keyBy('@type')->all();
}

it('describes a post as a BlogPosting with its author, publisher and breadcrumbs', function () {
    $this->makeAsset('photo.jpg', '50-50-1');
    $this->makeAuthor('sam-writer', [
        'role' => 'Housing officer',
        'links' => ['website' => 'https://sam.example', 'linkedin' => '', 'x' => 'not a url'],
    ]);
    $this->makePost('fixing-damp', [
        'standfirst' => 'How we deal with damp.',
        'featured_image' => 'photo.jpg',
        'authors' => ['sam-writer'],
        'categories' => ['housing'],
        'tags' => ['repairs', 'rent'],
    ], '2026-11-10');

    $graph = schemaGraph($this->get('/blog/fixing-damp')->assertOk()->getContent());
    $post = $graph['BlogPosting'];

    expect($post['headline'])->toBe('Fixing damp')
        ->and($post['description'])->toBe('How we deal with damp.')
        ->and($post['datePublished'])->toBe('2026-11-10T00:00:00+00:00')
        ->and($post['articleSection'])->toBe('Housing')
        ->and($post['keywords'])->toBe('Repairs, Rent')
        ->and($post['image'][0])->toContain('w=1200', 'h=630')
        ->and($post['author'][0])->toMatchArray([
            '@type' => 'Person',
            'name' => 'Sam Writer',
            'jobTitle' => 'Housing officer',
            'sameAs' => ['https://sam.example'],
        ])
        ->and($post['author'][0]['url'])->toEndWith('/authors/sam-writer')
        ->and($post['publisher']['@id'])->toEndWith('/#organization')
        ->and($graph['Organization']['name'])->toBe('Laravel')
        ->and(array_column($graph['BreadcrumbList']['itemListElement'], 'name'))->toBe(['Home', 'Blog', 'Housing', 'Fixing damp']);
});

it('leaves out what a post does not have rather than writing empty values', function () {
    $this->makePost('bare');

    $post = schemaGraph($this->get('/blog/bare')->getContent())['BlogPosting'];

    expect($post)->not->toHaveKeys(['image', 'author', 'description', 'keywords', 'articleSection'])
        ->and(json_encode($post))->not->toContain('null')->not->toContain('""');
});

it('cannot be broken out of by what editors type', function () {
    $this->makePost('nasty', ['title' => 'Close </script><script>alert(1)</script> & ' . "\u{2028}"]);

    $html = $this->get('/blog/nasty')->getContent();

    expect(substr_count(strstr($html, '</head>', true), '<script'))->toBe(1)
        ->and(schemaGraph($html)['BlogPosting']['headline'])->toBe('Close </script><script>alert(1)</script> & ' . "\u{2028}");
});

it('describes an author page as a Person', function () {
    $this->makeAuthor('sam-writer', ['role' => 'Guest writer']);

    $graph = schemaGraph($this->get('/authors/sam-writer')->assertOk()->getContent());

    expect($graph['Person'])->toMatchArray(['name' => 'Sam Writer', 'jobTitle' => 'Guest writer'])
        ->and(array_column($graph['BreadcrumbList']['itemListElement'], 'name'))->toBe(['Home', 'Sam Writer']);
});

it('describes the home page as the WebSite and the Organization', function () {
    $this->setBrand(['site_description' => 'News from the team.']);

    $graph = schemaGraph($this->get('/')->assertOk()->getContent());

    expect($graph)->toHaveKeys(['WebSite', 'Organization'])
        ->not->toHaveKey('BreadcrumbList')
        ->and($graph['WebSite']['description'])->toBe('News from the team.');
});

it('gives other pages breadcrumbs through their parents', function () {
    $graph = schemaGraph($this->get('/about/team')->assertOk()->getContent());

    expect(array_column($graph['BreadcrumbList']['itemListElement'], 'name'))->toBe(['Home', 'About us', 'Our team']);
});

it('gives category and tag pages breadcrumbs through the blog', function () {
    $this->makePost('post', ['categories' => ['housing'], 'tags' => ['repairs']]);

    $graph = schemaGraph($this->get('/blog/tags/repairs')->assertOk()->getContent());

    expect(array_column($graph['BreadcrumbList']['itemListElement'], 'name'))->toBe(['Home', 'Blog', 'Repairs']);
});

it('can be turned off by a template', function () {
    file_put_contents(__DIR__ . '/../__fixtures__/views/no-schema.antlers.html', '{{ section:alt_blog_schema }}off{{ /section:alt_blog_schema }}<h1>{{ title }}</h1>');
    Entry::find('about')->set('template', 'no-schema')->save();

    try {
        $this->get('/about')->assertOk()->assertDontSee('application/ld+json', false);
    } finally {
        unlink(__DIR__ . '/../__fixtures__/views/no-schema.antlers.html');
    }
});

it('does not change the shared category when working out its blog address', function () {
    $this->makePost('post', ['categories' => ['housing']]);

    $this->get('/blog/post')->assertOk();

    expect(Term::find('categories::housing')->collection())->toBeNull();
});
