<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Modules\Tag\Contracts\ShowTagContract;
use Modules\Tag\DTOs\TagDTO;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Models\Tag;

class ShowTag implements ShowTagContract
{
    public function handle(int $tagId): TagDTO
    {
        $tag = Tag::query()->select(['id', 'name'])->find($tagId) ?? throw new TagNotFoundException();

        return TagDTO::fromModel($tag);
    }
}
