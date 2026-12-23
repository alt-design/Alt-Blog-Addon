<?php

use Statamic\Facades\Collection;

it('adds no sitemap tab when Alt Sitemap is not installed', function () {
    expect(Collection::findByHandle('posts')->entryBlueprint()->contents()['tabs'])
        ->not->toBeEmpty()
        ->not->toHaveKey('alt_sitemap');
});
