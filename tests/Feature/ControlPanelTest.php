<?php

use AltDesign\AltBlog\ServiceProvider;
use AltDesign\AltBlog\Widgets\BlogPosts;
use AltDesign\AltBlog\Widgets\BlogWelcome;
use Statamic\CP\Navigation\Nav as Navigation;
use Statamic\Facades\CP\Nav;
use Statamic\Widgets\Loader;

beforeEach(function () {
    $this->travelTo('2026-12-01 12:00');
});

function widgetHtml(string $type, array $config = []): string
{
    return (string) app(Loader::class)->load($type, ['type' => $type, ...$config])->html();
}

it('registers the widgets under the handles the kit\'s dashboard config uses', function () {
    expect(BlogWelcome::handle())->toBe('blog_welcome')
        ->and(BlogPosts::handle())->toBe('blog_posts');
});

it('lists drafts, scheduled and published posts in their own widgets', function () {
    $this->actingAsUser();
    $this->makePost('a-draft', [], '2026-11-01', published: false);
    $this->makePost('a-scheduled-post', [], '2027-01-10');
    $this->makePost('a-published-post', [], '2026-11-20');

    expect(widgetHtml('blog_posts', ['status' => 'draft']))
        ->toContain('title="Drafts"', 'A draft')->not->toContain('A scheduled post', 'A published post')
        ->and(widgetHtml('blog_posts', ['status' => 'scheduled']))
        ->toContain('title="Scheduled"', 'A scheduled post')->not->toContain('A draft', 'A published post')
        ->and(widgetHtml('blog_posts', ['status' => 'published']))
        ->toContain('title="Recently published"', 'A published post')->not->toContain('A draft', 'A scheduled post');
});

it('shows a plain empty state and respects the limit', function () {
    $this->actingAsUser();

    expect(widgetHtml('blog_posts', ['status' => 'draft']))->toContain('No drafts.');

    foreach (range(1, 4) as $day) {
        $this->makePost("post-{$day}", [], "2026-11-0{$day}");
    }

    expect(substr_count(widgetHtml('blog_posts', ['status' => 'published', 'limit' => 2]), '<li'))->toBe(2);
});

it('escapes post titles', function () {
    $this->actingAsUser();
    $this->makePost('nasty', ['title' => '<script>alert(1)</script>']);

    expect(widgetHtml('blog_posts'))->not->toContain('<script>alert(1)</script>')
        ->toContain('&lt;script&gt;');
});

it('shows nothing to people who cannot view posts, or for an unknown status', function () {
    $this->actingAsUser('viewer', super: false, permissions: ['access cp']);
    $this->makePost('secret');

    expect(widgetHtml('blog_posts'))->toBe('');

    $this->actingAsUser();

    expect(widgetHtml('blog_posts', ['status' => 'archived']))->toBe('');
});

it('welcomes the editor and offers Write a post only to those who can', function () {
    $this->actingAsUser();

    expect(widgetHtml('blog_welcome'))
        ->toContain('Welcome, Sam', 'text="Write a post"', '/cp/collections/posts/entries/create', '/cp/blog/guide');

    $this->actingAsUser('viewer', super: false, permissions: ['access cp']);

    expect(widgetHtml('blog_welcome'))->not->toContain('/cp/collections/posts/entries/create')
        ->toContain('/cp/blog/guide');
});

it('serves the editor\'s guide to anyone who can use the control panel', function () {
    $this->actingAsUser('viewer', super: false, permissions: ['access cp']);

    $html = $this->get(cp_route('alt-blog.guide'))->assertOk()->getContent();

    expect($html)->toContain('Editor&#039;s guide', 'Publishing and scheduling')
        ->not->toContain('Need a hand?')
        ->not->toContain('Alt Design', 'alt-design');
});

it('sends signed-out visitors to the login page', function () {
    $this->get(cp_route('alt-blog.guide'))->assertRedirect();
});

it('shows the help links only once they are configured, and only web or email links', function () {
    config([
        'alt-blog.guide.help_url' => 'https://help.example.com',
        'alt-blog.guide.support_url' => 'javascript:alert(1)',
    ]);
    $this->actingAsUser();

    expect($this->get(cp_route('alt-blog.guide'))->getContent())
        ->toContain('Need a hand?', 'https://help.example.com')
        ->not->toContain('javascript:');
});

it('adds the guide to the Tools section with the id the kit\'s nav preferences move', function () {
    $this->actingAsUser();
    Nav::swap(new Navigation);

    app()->getProvider(ServiceProvider::class)->addToNav(Nav::getFacadeRoot());

    $item = collect(Nav::build(false))->flatMap(fn ($section) => $section['items'])
        ->first(fn ($item) => $item->id() === ServiceProvider::GUIDE_NAV_ID);

    expect($item)->not->toBeNull()
        ->and($item->display())->toBe('Editor\'s guide')
        ->and($item->url())->toEndWith('/cp/blog/guide');
});

it('lists the most recently edited drafts first', function () {
    $this->actingAsUser();
    $this->makePost('edited-long-ago', ['updated_at' => now()->subDays(10)->timestamp], published: false);
    $this->makePost('edited-today', ['updated_at' => now()->timestamp], published: false);
    $this->makePost('edited-last-week', ['updated_at' => now()->subWeek()->timestamp], published: false);

    $html = widgetHtml('blog_posts', ['status' => 'draft']);

    expect(strpos($html, 'Edited today'))->toBeLessThan(strpos($html, 'Edited last week'))
        ->and(strpos($html, 'Edited last week'))->toBeLessThan(strpos($html, 'Edited long ago'));
});
