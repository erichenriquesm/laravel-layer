<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Modules\Auth\Models\User;
use Modules\Tag\Contracts\AttachTagToUserContract;
use Modules\Tag\Contracts\DetachTagFromUserContract;
use Modules\Tag\Contracts\ListUserTagsContract;
use Modules\Tag\DTOs\AttachTagDTO;
use Modules\Tag\Exceptions\TagErrorCode;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Exceptions\UserNotFoundException;
use Modules\Tag\Models\Tag;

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

it('attaches, lists, and detaches tags for a user idempotently', function () {
    // Given
    $user = makeUser('linked.user@example.com');
    $this->actingAs($user);
    $vip = Tag::create(['name' => 'vip']);
    $beta = Tag::create(['name' => 'beta']);

    // When
    $this->postJson("/users/{$user->id}/tags", ['tag_id' => $vip->id])->assertStatus(204);
    $this->postJson("/users/{$user->id}/tags", ['tag_id' => $vip->id])->assertStatus(204);
    port(AttachTagToUserContract::class)->handle($user->id, new AttachTagDTO(tagId: $beta->id));

    $listed = port(ListUserTagsContract::class)->handle($user->id);
    $listResponse = $this->getJson("/users/{$user->id}/tags");

    $this->deleteJson("/users/{$user->id}/tags/{$vip->id}")->assertStatus(204);
    $afterDetach = $this->getJson("/users/{$user->id}/tags");

    // Then
    expect($listed->count())->toBe(2);
    $listResponse->assertStatus(200)->assertJson([
        ['id' => $vip->id, 'name' => 'vip'],
        ['id' => $beta->id, 'name' => 'beta'],
    ]);
    $afterDetach->assertStatus(200)->assertExactJson([
        ['id' => $beta->id, 'name' => 'beta'],
    ]);
});

it('returns 404 when linking or listing tags for a missing user or tag', function () {
    // Given
    $user = makeUser('missing.target@example.com');
    $this->actingAs($user);
    $tag = Tag::create(['name' => 'alpha']);

    // When
    $missingUserResponse = $this->getJson('/users/999999/tags');
    $missingTagResponse = $this->postJson("/users/{$user->id}/tags", ['tag_id' => 999999]);
    $missingUserAct = fn () => port(AttachTagToUserContract::class)->handle(999999, new AttachTagDTO(tagId: $tag->id));
    $missingTagDetachAct = fn () => port(DetachTagFromUserContract::class)->handle($user->id, 999999);

    // Then
    $missingUserResponse->assertStatus(404)->assertJson([
        'code'    => TagErrorCode::UserNotFound->value,
        'message' => 'User not found',
    ]);
    $missingTagResponse->assertStatus(404)->assertJson([
        'code'    => TagErrorCode::TagNotFound->value,
        'message' => 'Tag not found',
    ]);
    expect($missingUserAct)->toThrow(UserNotFoundException::class);
    expect($missingTagDetachAct)->toThrow(TagNotFoundException::class);
});
