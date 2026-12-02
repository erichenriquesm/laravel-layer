<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Modules\Auth\Models\User;
use Modules\Tag\Contracts\CreateTagContract;
use Modules\Tag\Contracts\DeleteTagContract;
use Modules\Tag\Contracts\ListTagsContract;
use Modules\Tag\Contracts\ShowTagContract;
use Modules\Tag\Contracts\UpdateTagContract;
use Modules\Tag\DTOs\CreateTagDTO;
use Modules\Tag\DTOs\ListTagsDTO;
use Modules\Tag\DTOs\UpdateTagDTO;
use Modules\Tag\Exceptions\TagAlreadyExistsException;
use Modules\Tag\Exceptions\TagErrorCode;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Models\Tag;

function actingUser(): User
{
    return User::create([
        'name'     => 'Tag Tester',
        'email'    => 'tag.tester@example.com',
        'password' => Hash::make('secret123'),
    ]);
}

it('requires authentication on every tag endpoint', function () {
    // Given
    $tag = Tag::create(['name' => 'beta']);

    // When / Then
    $this->getJson('/tags')->assertStatus(401);
    $this->postJson('/tags', ['name' => 'alpha'])->assertStatus(401);
    $this->getJson("/tags/{$tag->id}")->assertStatus(401);
    $this->putJson("/tags/{$tag->id}", ['name' => 'gamma'])->assertStatus(401);
    $this->deleteJson("/tags/{$tag->id}")->assertStatus(401);
});

it('creates a tag through the action and route', function () {
    // Given
    $this->actingAs(actingUser());

    // When
    $dto = port(CreateTagContract::class)->handle(new CreateTagDTO(name: 'vip'));
    $response = $this->postJson('/tags', ['name' => 'early-access']);

    // Then
    expect($dto->name)->toBe('vip');
    $response->assertStatus(201)->assertJson(['name' => 'early-access']);
    expect(Tag::where('name', 'vip')->exists())->toBeTrue();
    expect(Tag::where('name', 'early-access')->exists())->toBeTrue();
});

it('throws TagAlreadyExistsException when creating a duplicate tag through the action', function () {
    // Given
    Tag::create(['name' => 'vip']);

    // When
    $act = fn () => port(CreateTagContract::class)->handle(new CreateTagDTO(name: 'vip'));

    // Then
    expect($act)->toThrow(TagAlreadyExistsException::class);
});

it('lists tags paginated and ordered by id', function () {
    // Given
    $this->actingAs(actingUser());
    $first = Tag::create(['name' => 'alpha']);
    $second = Tag::create(['name' => 'beta']);
    $third = Tag::create(['name' => 'gamma']);

    // When
    $paginated = port(ListTagsContract::class)->handle(new ListTagsDTO(perPage: 2));
    $response = $this->getJson('/tags?per_page=2&page=2');

    // Then
    expect($paginated->items())->toHaveCount(2);
    $response->assertStatus(200)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.total', 3)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $third->id)
        ->assertJsonPath('data.0.name', 'gamma');
    expect($first->id)->toBeLessThan($second->id);
});

it('shows a tag or responds 404 with TagNotFound error code', function () {
    // Given
    $this->actingAs(actingUser());
    $tag = Tag::create(['name' => 'staff']);

    // When
    $found = port(ShowTagContract::class)->handle($tag->id);
    $okResponse = $this->getJson("/tags/{$tag->id}");
    $missingResponse = $this->getJson('/tags/999999');

    // Then
    expect($found->name)->toBe('staff');
    $okResponse->assertStatus(200)->assertJson(['id' => $tag->id, 'name' => 'staff']);
    $missingResponse->assertStatus(404)->assertJson([
        'code'    => TagErrorCode::TagNotFound->value,
        'message' => 'Tag not found',
    ]);
});

it('updates a tag and rejects duplicate names with 409', function () {
    // Given
    $this->actingAs(actingUser());
    $first = Tag::create(['name' => 'old-name']);
    $second = Tag::create(['name' => 'taken-name']);

    // When
    $sameName = port(UpdateTagContract::class)->handle($first->id, new UpdateTagDTO(name: 'old-name'));
    $renamedResponse = $this->putJson("/tags/{$first->id}", ['name' => 'new-name']);
    $conflictResponse = $this->putJson("/tags/{$first->id}", ['name' => $second->name]);

    // Then
    expect($sameName->name)->toBe('old-name');
    $renamedResponse->assertStatus(200)->assertJson(['id' => $first->id, 'name' => 'new-name']);
    $conflictResponse->assertStatus(409)->assertJson([
        'code'    => TagErrorCode::TagAlreadyExists->value,
        'message' => 'Tag already exists',
    ]);
});

it('deletes a tag and throws TagNotFoundException when missing', function () {
    // Given
    $this->actingAs(actingUser());
    $tag = Tag::create(['name' => 'obsolete']);

    // When
    $response = $this->deleteJson("/tags/{$tag->id}");
    $missingAct = fn () => port(DeleteTagContract::class)->handle($tag->id);

    // Then
    $response->assertStatus(204);
    expect(Tag::find($tag->id))->toBeNull();
    expect($missingAct)->toThrow(TagNotFoundException::class);
});
