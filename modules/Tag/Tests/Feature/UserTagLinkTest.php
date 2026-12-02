<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Modules\Auth\Exceptions\UnauthenticatedException;
use Modules\Auth\Models\User;
use Modules\Tag\Contracts\AttachTagToUserContract;
use Modules\Tag\Contracts\DetachTagFromUserContract;
use Modules\Tag\Contracts\ListUserTagsContract;
use Modules\Tag\DTOs\AttachTagDTO;
use Modules\Tag\DTOs\ListTagsDTO;
use Modules\Tag\Exceptions\TagErrorCode;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Models\Tag;

function makeUser(string $email): User
{
    return User::create([
        'name'     => 'User Fixture',
        'email'    => $email,
        'password' => Hash::make('secret123'),
    ]);
}

it('requires authentication on /me/tags endpoints', function () {
    // Given
    $tag = Tag::create(['name' => 'vip']);

    // When / Then
    $this->getJson('/me/tags')->assertStatus(401);
    $this->postJson('/me/tags', ['tag_id' => $tag->id])->assertStatus(401);
    $this->deleteJson("/me/tags/{$tag->id}")->assertStatus(401);
});

it('attaches, lists paginated, and detaches tags for the authenticated user only', function () {
    // Given
    $alice = makeUser('alice.tags@example.com');
    $bob = makeUser('bob.tags@example.com');
    $vip = Tag::create(['name' => 'vip']);
    $beta = Tag::create(['name' => 'beta']);
    $bobOnly = Tag::create(['name' => 'bob-only']);

    $this->actingAs($bob);
    $this->postJson('/me/tags', ['tag_id' => $bobOnly->id])->assertStatus(204);

    // When
    $this->actingAs($alice);
    $this->postJson('/me/tags', ['tag_id' => $vip->id])->assertStatus(204);
    $this->postJson('/me/tags', ['tag_id' => $vip->id])->assertStatus(204);
    port(AttachTagToUserContract::class)->handle(new AttachTagDTO(tagId: $beta->id));

    $listed = port(ListUserTagsContract::class)->handle(new ListTagsDTO(perPage: 1));
    $pageTwoResponse = $this->getJson('/me/tags?per_page=1&page=2');

    $this->deleteJson("/me/tags/{$vip->id}")->assertStatus(204);
    $afterDetach = $this->getJson('/me/tags');

    // Then
    expect($listed->items())->toHaveCount(1);
    $pageTwoResponse->assertStatus(200)
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('data.0.id', $beta->id)
        ->assertJsonPath('data.0.name', 'beta');
    $afterDetach->assertStatus(200)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $beta->id);

    // Bob's tags remain untouched
    $this->actingAs($bob);
    $this->getJson('/me/tags')
        ->assertStatus(200)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $bobOnly->id);
});

it('returns 404 when attaching or detaching a missing tag, and throws when unauthenticated', function () {
    // Given
    $unauthAct = fn () => port(AttachTagToUserContract::class)->handle(new AttachTagDTO(tagId: 1));
    expect($unauthAct)->toThrow(UnauthenticatedException::class);

    $user = makeUser('missing.tag@example.com');
    $this->actingAs($user);

    // When
    $missingAttachResponse = $this->postJson('/me/tags', ['tag_id' => 999999]);
    $missingDetachAct = fn () => port(DetachTagFromUserContract::class)->handle(999999);

    // Then
    $missingAttachResponse->assertStatus(404)->assertJson([
        'code'    => TagErrorCode::TagNotFound->value,
        'message' => 'Tag not found',
    ]);
    expect($missingDetachAct)->toThrow(TagNotFoundException::class);
});
