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
use Modules\Tag\Exceptions\ForbiddenTagAccessException;
use Modules\Tag\Exceptions\TagErrorCode;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Models\Scopes\OwnedByAuthenticatedUserScope;
use Modules\Tag\Models\Tag;
use Modules\Tag\Models\UserTag;

function makeUser(string $email): User
{
    return User::create([
        'name'     => 'User Fixture',
        'email'    => $email,
        'password' => Hash::make('secret123'),
    ]);
}

it('requires authentication on user tag endpoints', function () {
    // Given
    $user = makeUser('unauth.user.tags@example.com');
    $tag = Tag::create(['name' => 'vip']);

    // When / Then
    $this->getJson("/users/{$user->id}/tags")->assertStatus(401);
    $this->postJson("/users/{$user->id}/tags", ['tag_id' => $tag->id])->assertStatus(401);
    $this->deleteJson("/users/{$user->id}/tags/{$tag->id}")->assertStatus(401);
});

it('scopes user tag reads and deletes to the authenticated user and forbids attaching for others', function () {
    // Given
    $alice = makeUser('alice.scoped@example.com');
    $bob = makeUser('bob.scoped@example.com');
    $tag = Tag::create(['name' => 'vip']);

    $this->actingAs($bob);
    $this->postJson("/users/{$bob->id}/tags", ['tag_id' => $tag->id])->assertStatus(204);

    // When
    $this->actingAs($alice);
    $listOtherResponse = $this->getJson("/users/{$bob->id}/tags");
    $detachOtherResponse = $this->deleteJson("/users/{$bob->id}/tags/{$tag->id}");
    $attachOtherResponse = $this->postJson("/users/{$bob->id}/tags", ['tag_id' => $tag->id]);
    $attachActionAct = fn () => port(AttachTagToUserContract::class)->handle($bob->id, new AttachTagDTO(tagId: $tag->id));

    // Then
    $listOtherResponse->assertStatus(200)->assertJsonPath('meta.total', 0)->assertJsonCount(0, 'data');
    $detachOtherResponse->assertStatus(204);
    $attachOtherResponse->assertStatus(403)->assertJson([
        'code'    => TagErrorCode::Forbidden->value,
        'message' => 'Forbidden',
    ]);
    expect($attachActionAct)->toThrow(ForbiddenTagAccessException::class);

    // Bob's tag is still intact when queried without the global scope
    expect(
        UserTag::withoutGlobalScope(OwnedByAuthenticatedUserScope::class)
            ->where('user_id', $bob->id)
            ->where('tag_id', $tag->id)
            ->exists()
    )->toBeTrue();
});

it('attaches, lists paginated, and detaches tags for the authenticated user', function () {
    // Given
    $alice = makeUser('alice.tags@example.com');
    $vip = Tag::create(['name' => 'vip']);
    $beta = Tag::create(['name' => 'beta']);
    $this->actingAs($alice);

    // When
    $this->postJson("/users/{$alice->id}/tags", ['tag_id' => $vip->id])->assertStatus(204);
    $this->postJson("/users/{$alice->id}/tags", ['tag_id' => $vip->id])->assertStatus(204);
    port(AttachTagToUserContract::class)->handle($alice->id, new AttachTagDTO(tagId: $beta->id));

    $listed = port(ListUserTagsContract::class)->handle($alice->id, new ListTagsDTO(perPage: 1));
    $pageTwoResponse = $this->getJson("/users/{$alice->id}/tags?per_page=1&page=2");

    $this->deleteJson("/users/{$alice->id}/tags/{$vip->id}")->assertStatus(204);
    $afterDetach = $this->getJson("/users/{$alice->id}/tags");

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
});

it('returns 404 when attaching or detaching a missing tag, and throws when unauthenticated', function () {
    // Given
    $unauthAct = fn () => port(AttachTagToUserContract::class)->handle(1, new AttachTagDTO(tagId: 1));
    expect($unauthAct)->toThrow(UnauthenticatedException::class);

    $user = makeUser('missing.tag@example.com');
    $this->actingAs($user);

    // When
    $missingAttachResponse = $this->postJson("/users/{$user->id}/tags", ['tag_id' => 999999]);
    $missingDetachAct = fn () => port(DetachTagFromUserContract::class)->handle($user->id, 999999);

    // Then
    $missingAttachResponse->assertStatus(404)->assertJson([
        'code'    => TagErrorCode::TagNotFound->value,
        'message' => 'Tag not found',
    ]);
    expect($missingDetachAct)->toThrow(TagNotFoundException::class);
});
