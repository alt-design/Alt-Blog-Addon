<?php

use AltDesign\AltBlog\Foundation\Accessibility\HeadingAnchors;
use AltDesign\AltBlog\Foundation\Content\BardBlocks;

it('gives H2 to H4 an id from their text and leaves other headings alone', function () {
    $html = (new HeadingAnchors)->addIds('<h1>Title</h1><h2>Getting started</h2><h3>Step one</h3><h4>Detail</h4><h5>Small</h5>');

    expect($html)->toBe('<h1>Title</h1><h2 id="getting-started">Getting started</h2><h3 id="step-one">Step one</h3><h4 id="detail">Detail</h4><h5>Small</h5>');
});

it('makes repeated headings unique', function () {
    $html = (new HeadingAnchors)->addIds('<h2>Costs</h2><h2>Costs</h2><h3>Costs</h3>');

    expect($html)->toContain('id="costs"', 'id="costs-2"', 'id="costs-3"');
});

it('keeps an existing id and counts it when naming later headings', function () {
    $anchors = new HeadingAnchors;

    $html = $anchors->addIds('<h2 id="costs" class="x">Price</h2><h2>Costs</h2>');

    expect($html)->toBe('<h2 id="costs" class="x">Price</h2><h2 id="costs-2">Costs</h2>')
        ->and(array_column($anchors->headings(), 'id'))->toBe(['costs', 'costs-2']);
});

it('builds ids from the text only and keeps inline markup', function () {
    $anchors = new HeadingAnchors;

    $html = $anchors->addIds('<h2>Rent &amp; <em>service</em> charges</h2>');

    expect($html)->toBe('<h2 id="rent-service-charges">Rent &amp; <em>service</em> charges</h2>')
        ->and($anchors->headings())->toBe([['id' => 'rent-service-charges', 'text' => 'Rent & service charges', 'level' => 2]]);
});

it('falls back to section for headings with no usable text, still unique', function () {
    $html = (new HeadingAnchors)->addIds('<h2></h2><h2>日本語</h2>');

    expect($html)->toContain('id="section"', 'id="section-2"');
});

it('keeps very long ids to a sensible length', function () {
    $anchors = new HeadingAnchors;
    $anchors->addIds('<h2>' . str_repeat('word ', 100) . '</h2>');

    expect(strlen($anchors->headings()[0]['id']))->toBeLessThanOrEqual(80)
        ->and($anchors->headings()[0]['id'])->not->toEndWith('-');
});

it('gives the same ids across several text blocks of one field as the toc lists', function () {
    $blocks = [
        ['type' => 'text', 'text' => '<h2>Overview</h2><p>One</p>'],
        ['type' => 'image', 'alt' => 'A picture'],
        ['type' => 'text', 'text' => '<h2>Overview</h2><h3>Next steps</h3>'],
    ];

    $rendered = BardBlocks::withHeadingIds($blocks);
    $headings = BardBlocks::headings($blocks);

    expect($rendered[0]['text'])->toContain('id="overview"')
        ->and($rendered[1])->toBe($blocks[1])
        ->and($rendered[2]['text'])->toContain('id="overview-2"', 'id="next-steps"')
        ->and(array_column($headings, 'id'))->toBe(['overview', 'overview-2', 'next-steps'])
        ->and(array_column($headings, 'level'))->toBe([2, 2, 3]);
});

it('gives the same ids however often a field is rendered', function () {
    $html = '<h2>Overview</h2><h2>Overview</h2>';

    expect(BardBlocks::withHeadingIds($html))->toBe(BardBlocks::withHeadingIds($html));
});

it('lists no headings for empty or missing content', function (mixed $value) {
    expect(BardBlocks::headings($value))->toBe([]);
})->with(['null' => [null], 'empty string' => [''], 'empty list' => [[]], 'a number' => [42]]);

it('never generates an id that an editor set by hand further down the field', function () {
    $blocks = [
        ['type' => 'text', 'text' => '<h2>Overview</h2>'],
        ['type' => 'text', 'text' => '<h3 id="overview">Summary</h3>'],
    ];

    expect(array_column(BardBlocks::headings($blocks), 'id'))->toBe(['overview-2', 'overview'])
        ->and(BardBlocks::withHeadingIds('<h2>Overview</h2><h3 id="overview">Summary</h3>'))
        ->toBe('<h2 id="overview-2">Overview</h2><h3 id="overview">Summary</h3>');
});
