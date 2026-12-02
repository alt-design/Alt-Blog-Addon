<?php

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00');
    $this->makeTerm('categories', 'housing', 'Housing');
});

function feedDocument(string $xml): DOMDocument
{
    $document = new DOMDocument;

    expect($document->loadXML($xml, LIBXML_NONET))->toBeTrue();

    return $document;
}

function feedItems(string $xml): array
{
    $items = [];

    foreach (feedDocument($xml)->getElementsByTagName('item') as $item) {
        $items[] = [
            'title' => $item->getElementsByTagName('title')->item(0)?->textContent,
            'link' => $item->getElementsByTagName('link')->item(0)?->textContent,
            'description' => $item->getElementsByTagName('description')->item(0)?->textContent,
            'content' => $item->getElementsByTagNameNS('http://purl.org/rss/1.0/modules/content/', 'encoded')->item(0)?->textContent,
            'creator' => $item->getElementsByTagNameNS('http://purl.org/dc/elements/1.1/', 'creator')->item(0)?->textContent,
            'category' => $item->getElementsByTagName('category')->item(0)?->textContent,
            'pubDate' => $item->getElementsByTagName('pubDate')->item(0)?->textContent,
        ];
    }

    return $items;
}

it('serves the latest published posts as RSS, newest first', function () {
    $this->makePost('older', [], '2026-10-01');
    $this->makePost('newer', [], '2026-11-20');
    $this->makePost('draft', [], '2026-11-25', published: false);
    $this->makePost('scheduled', [], '2027-01-01');

    $response = $this->get('/feed')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
        ->assertHeader('X-Statamic-Uncacheable', 'true');

    expect(array_column(feedItems($response->getContent()), 'title'))->toBe(['Newer', 'Older'])
        ->and(feedItems($response->getContent())[0]['pubDate'])->toBe('Fri, 20 Nov 2026 00:00:00 +0000');
});

it('describes each post with its standfirst, author and category', function () {
    $this->makeAuthor('sam-writer');
    $this->makePost('post', [
        'standfirst' => 'What it is about.',
        'authors' => ['sam-writer'],
        'categories' => ['housing'],
    ]);

    $item = feedItems($this->get('/feed')->getContent())[0];

    expect($item['description'])->toBe('What it is about.')
        ->and($item['creator'])->toBe('Sam Writer')
        ->and($item['category'])->toBe('Housing')
        ->and($item['link'])->toEndWith('/blog/post');
});

it('stays valid XML whatever the post contains', function () {
    $this->makePost('tricky', [
        'title' => 'Rent & <service> charges ]]> "quoted" ' . "\u{0007}" . ' 🏠 مرحبا',
        'standfirst' => 'Tom & Jerry <b>bold</b>',
        'content' => [$this->paragraph('Ends a CDATA ]]> early & <b>still</b> fine')],
    ]);

    $item = feedItems($this->get('/feed')->getContent())[0];

    expect($item['title'])->toBe('Rent & <service> charges ]]> "quoted"  🏠 مرحبا')
        ->and($item['content'])->toContain('Ends a CDATA ]]&gt; early');
});

it('includes text and images in the post body, with full web addresses, and leaves out other sets', function () {
    $this->makeAsset('photo.jpg', null, ['alt' => 'Featured description']);
    $this->makePost('linked', ['content' => [
        $this->paragraph('A link', '/about'),
        $this->set(['type' => 'image', 'image' => 'photo.jpg', 'alt' => 'A new kitchen', 'caption' => 'After the work']),
        $this->set(['type' => 'image', 'image' => 'photo.jpg', 'decorative' => true, 'alt' => 'ignored']),
        $this->set(['type' => 'pull_quote', 'quote' => 'Pull quote text']),
        $this->set(['type' => 'button', 'label' => 'Button text', 'link' => '/about']),
    ]]);

    $content = feedItems($this->get('/feed')->getContent())[0]['content'];

    expect($content)
        ->toMatch('#href="https?://[^"/]+/about"#')
        ->toMatch('#<img src="https?://[^"/]+/assets/photo.jpg" alt="A new kitchen"><figcaption>After the work</figcaption>#')
        ->toContain('alt=""')
        ->not->toContain('ignored')
        ->not->toContain('Pull quote text')
        ->not->toContain('Button text')
        ->not->toContain('href="/');
});

it('starts the post body with the featured image, described by its alt text', function () {
    $this->makeAsset('photo.jpg', null, ['alt' => 'Featured description']);
    $this->makePost('pictured', ['featured_image' => 'photo.jpg', 'content' => [$this->paragraph('Body')]]);

    $content = feedItems($this->get('/feed')->getContent())[0]['content'];

    expect($content)->toStartWith('<figure><img src=')
        ->toContain('alt="Featured description"');
});

it('is an empty but valid feed when there are no posts', function () {
    $document = feedDocument($this->get('/feed')->assertOk()->getContent());

    expect($document->getElementsByTagName('item'))->toHaveCount(0)
        ->and($document->getElementsByTagName('channel'))->toHaveCount(1);
});

it('respects the configured limit', function () {
    config(['alt-blog.feed.limit' => 2]);

    foreach (range(1, 4) as $day) {
        $this->makePost("post-{$day}", [], "2026-11-0{$day}");
    }

    expect(feedItems($this->get('/feed')->getContent()))->toHaveCount(2);
});

it('links the feed from the page head', function () {
    $this->makePost('post');

    $this->get('/blog/post')->assertSee('<link rel="alternate" type="application/rss+xml" title="Laravel" href="http://localhost/feed">', false);
});
