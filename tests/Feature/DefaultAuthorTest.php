<?php

use Statamic\Facades\Collection;

beforeEach(function () {
    $this->withoutVite();
    Collection::make('notes')->routes('notes/{slug}')->save();
});

function createScreenValues(string $collection, array $query = []): array
{
    $response = test()
        ->withHeaders(['X-Inertia' => 'true'])
        ->get(cp_route('collections.entries.create', [$collection, 'default']) . ($query ? '?' . http_build_query($query) : ''))
        ->assertOk();

    return $response->json('props.values');
}

it('fills a new post\'s author from the signed-in user\'s linked author entry', function () {
    $this->actingAsUser('editor');
    $this->makeAuthor('someone-else', ['user' => 'another-user']);
    $this->makeAuthor('sam-writer', ['user' => 'editor']);

    expect(createScreenValues('posts')['authors'])->toBe(['sam-writer']);
});

it('matches a linked user stored as a list as well as a single id', function () {
    $this->actingAsUser('editor');
    $this->makeAuthor('sam-writer', ['user' => ['editor']]);

    expect(createScreenValues('posts')['authors'])->toBe(['sam-writer']);
});

it('leaves Author empty for a user with no linked author entry', function () {
    $this->actingAsUser('editor');
    $this->makeAuthor('sam-writer', ['user' => 'someone-else']);

    expect(createScreenValues('posts')['authors'] ?? [])->toBe([]);
});

it('keeps an author passed in with the create link', function () {
    $this->actingAsUser('editor');
    $this->makeAuthor('sam-writer', ['user' => 'editor']);
    $this->makeAuthor('guest');

    expect(createScreenValues('posts', ['values' => ['authors' => ['guest']]])['authors'])->toBe(['guest']);
});

it('ignores unpublished author entries', function () {
    $this->actingAsUser('editor');
    $this->makeAuthor('sam-writer', ['user' => 'editor'])->published(false)->save();

    expect(createScreenValues('posts')['authors'] ?? [])->toBe([]);
});

it('leaves other collections alone and their create screens working', function () {
    $this->actingAsUser('editor');
    $this->makeAuthor('sam-writer', ['user' => 'editor']);

    expect(createScreenValues('notes'))->not->toHaveKey('authors');
});

it('never changes an existing post', function () {
    $this->actingAsUser('editor');
    $this->makeAuthor('sam-writer', ['user' => 'editor']);
    $post = $this->makePost('existing');

    $this->withHeaders(['X-Inertia' => 'true'])
        ->get($post->editUrl())
        ->assertOk();

    expect($post->fresh()->get('authors'))->toBeNull();
});
