<?php

use AltDesign\AltBlog\Authors\HidePostOwner;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Entry;

const WRITER_PERMISSIONS = [
    'access cp',
    'view posts entries',
    'edit posts entries',
    'create posts entries',
];

function ownerFieldOn(string $url): array
{
    $tabs = test()
        ->withHeaders(['X-Inertia' => 'true'])
        ->get($url)
        ->assertOk()
        ->json('props.blueprint.tabs');

    return collect($tabs)
        ->flatMap(fn (array $tab) => $tab['sections'])
        ->flatMap(fn (array $section) => $section['fields'])
        ->firstWhere('handle', 'author');
}

function setOwnerFieldVisibility(string $visibility): void
{
    $blueprint = Blueprint::find('collections/posts/post');

    Blueprint::partialMock()
        ->shouldReceive('in')
        ->with('collections/posts')
        ->andReturn(collect(['post' => $blueprint->ensureFieldHasConfig('author', ['visibility' => $visibility])]));
}

beforeEach(fn () => $this->withoutVite());

it('hides the owner from a writer on a new post', function () {
    $this->actingAsUser('writer', super: false, permissions: WRITER_PERMISSIONS);

    $field = ownerFieldOn(cp_route('collections.entries.create', ['posts', 'default']));

    expect($field['visibility'])->toBe('read_only')
        ->and($field['if'] ?? null)->toBe(HidePostOwner::NEVER)
        ->and($field['always_save'])->toBeTrue();
});

it('hides the owner from a writer on their own post and on someone else\'s', function (string $owner) {
    $this->actingAsUser('writer', super: false, permissions: WRITER_PERMISSIONS);
    $post = $this->makePost('existing', ['author' => $owner]);

    expect(ownerFieldOn($post->editUrl())['if'] ?? null)->toBe(HidePostOwner::NEVER);
})->with(['writer', 'someone-else']);

it('leaves the owner showing when the site\'s blueprint shows it', function () {
    setOwnerFieldVisibility('visible');
    $this->actingAsUser('writer', super: false, permissions: WRITER_PERMISSIONS);

    expect(ownerFieldOn(cp_route('collections.entries.create', ['posts', 'default'])))->not->toHaveKey('if');
});

it('still makes the writer the owner of a post they create', function () {
    $this->actingAsUser('writer', super: false, permissions: WRITER_PERMISSIONS);
    $this->makeTerm('categories', 'news');

    $this->postJson(cp_route('collections.entries.store', ['posts', 'default']), [
        '_blueprint' => 'post',
        'title' => 'My post',
        'slug' => 'my-post',
        'date' => '2026-11-01T00:00:00.000Z',
        'categories' => ['categories::news'],
        'author' => ['someone-else'],
    ])->assertSuccessful();

    expect(Entry::query()->where('slug', 'my-post')->first()->get('author'))->toBe('writer');
});
