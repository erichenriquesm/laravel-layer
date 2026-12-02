<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Modules\Tag\Contracts\UpdateTagContract;
use Modules\Tag\DTOs\TagDTO;
use Modules\Tag\DTOs\UpdateTagDTO;
use Modules\Tag\Exceptions\TagAlreadyExistsException;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Models\Tag;

class UpdateTag implements UpdateTagContract
{
    public function handle(int $tagId, UpdateTagDTO $input): TagDTO
    {
        $tag = Tag::query()->select(['id', 'name'])->find($tagId) ?? throw new TagNotFoundException();

        try {
            $tag->update([
                'name' => $input->name,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new TagAlreadyExistsException();
        }

        return TagDTO::fromModel($tag);
    }
}
