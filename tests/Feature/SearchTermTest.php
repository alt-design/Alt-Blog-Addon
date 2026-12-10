<?php

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00');

    $this->makePost('first-post');
});

it('keeps a search term sent as text', function () {
    $this->get('/blog/first-post?q=heat+<pumps>')
        ->assertOk()
        ->assertSee('<input name="q" value="heat &lt;pumps&gt;">', false);
});

it('treats a search term sent as a list as no search term', function (string $query) {
    $this->get("/blog/first-post?{$query}")
        ->assertOk()
        ->assertSee('<input name="q" value="">', false);
})->with([
    'list' => 'q[]=a',
    'keyed list' => 'q[a]=b',
]);
