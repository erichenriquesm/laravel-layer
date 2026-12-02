<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Modules\Tag\Contracts\CreateTagContract;
use Modules\Tag\DTOs\CreateTagDTO;
use Modules\Tag\DTOs\TagDTO;
use Modules\Tag\Exceptions\TagAlreadyExistsException;
use Modules\Tag\Models\Tag;

class CreateTag implements CreateTagContract
{
    public function handle(CreateTagDTO $input): TagDTO
    {
        try {
            $tag = Tag::query()->create([
                'name' => $input->name,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new TagAlreadyExistsException();
        }

        return TagDTO::fromModel($tag);
    }
}
