<?php

declare(strict_types=1);

use Modules\Tag\DTOs\AttachTagDTO;
use Modules\Tag\DTOs\CreateTagDTO;
use Modules\Tag\DTOs\ListTagsDTO;
use Modules\Tag\DTOs\TagDTO;
use Modules\Tag\DTOs\UpdateTagDTO;
use Modules\Tag\Models\Tag;

it('builds TagDTO from a Tag model', function () {
    // Given
    $tag = new Tag(['name' => 'vip']);
    $tag->id = 7;

    // When
    $dto = TagDTO::fromModel($tag);

    // Then
    expect($dto->id)->toBe(7);
    expect($dto->name)->toBe('vip');
});

it('declares required string validation on CreateTagDTO and UpdateTagDTO', function () {
    // Given / When
    $createRules = CreateTagDTO::getValidationRules([]);
    $updateRules = UpdateTagDTO::getValidationRules([]);

    // Then
    expect($createRules['name'])->toContain('required', 'string', 'max:255');
    expect($updateRules['name'])->toContain('required', 'string', 'max:255');
});

it('hydrates AttachTagDTO from the snake_case tag_id field', function () {
    // Given
    $payload = ['tag_id' => 42];

    // When
    $dto = AttachTagDTO::from($payload);

    // Then
    expect($dto->tagId)->toBe(42);
});

it('defaults ListTagsDTO perPage to 15 and validates bounds', function () {
    // Given / When
    $defaultDto = ListTagsDTO::from([]);
    $rules = ListTagsDTO::getValidationRules(['per_page' => 10]);

    // Then
    expect($defaultDto->perPage)->toBe(15);
    expect($rules['per_page'])->toContain('integer', 'min:1', 'max:100');
});
