<?php

use AltDesign\AltBlog\Foundation\Schema\Graph;
use AltDesign\AltBlog\Foundation\Schema\Nodes;
use Symfony\Component\Finder\Finder;

it('keeps the Foundation namespace free of anything specific to the blog', function () {
    $files = Finder::create()->files()->in(__DIR__ . '/../../src/Foundation')->name('*.php');

    foreach ($files as $file) {
        expect(strtolower($file->getContents()))
            ->not->toContain('posts', 'authors', 'standfirst', 'featured_image', 'blog', 'blogconfig');
    }
});

it('drops empty values from nodes, at any depth', function () {
    $node = Graph::withoutEmptyValues([
        '@type' => 'Thing',
        'name' => 'Kept',
        'empty' => '',
        'missing' => null,
        'nested' => ['a' => null, 'b' => ''],
        'list' => ['x', '', null, 'y'],
    ]);

    expect($node)->toBe(['@type' => 'Thing', 'name' => 'Kept', 'list' => ['x', 'y']]);
});

it('only renders a script when there is something to say', function () {
    expect((new Graph)->toScript())->toBe('')
        ->and((new Graph)->add(['@type' => 'Thing'])->isEmpty())->toBeTrue();
});

it('needs at least two steps for a breadcrumb trail', function () {
    expect(Nodes::breadcrumbList('https://example.com/a', [['name' => 'Home', 'url' => 'https://example.com']]))->toBeNull();
});

it('only accepts web addresses as sameAs links', function () {
    $person = Nodes::person('Sam', sameAs: ['https://ok.example', 'ftp://no.example', 'not a url', '', 'javascript:alert(1)']);

    expect($person['sameAs'])->toBe(['https://ok.example']);
});

it('still writes the script when a value holds a broken character', function () {
    $script = (new Graph)->add(['@type' => 'Thing', 'name' => "Bad byte \xB1 here"])->toScript();

    expect($script)->toStartWith('<script type="application/ld+json">')
        ->toContain('Bad byte');
});
