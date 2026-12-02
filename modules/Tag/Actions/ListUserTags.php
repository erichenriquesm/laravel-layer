<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Modules\Tag\Contracts\ListUserTagsContract;
use Modules\Tag\DTOs\ListTagsDTO;
use Modules\Tag\DTOs\TagDTO;
use Modules\Tag\Models\UserTag;
use Spatie\LaravelData\PaginatedDataCollection;

class ListUserTags implements ListUserTagsContract
{
    public function handle(int $userId, ListTagsDTO $input): PaginatedDataCollection
    {
        $tags = UserTag::query()
            ->select(['tags.id', 'tags.name'])
            ->join('tags', 'tags.id', '=', 'tag_user.tag_id')
            ->where('tag_user.user_id', $userId)
            ->orderBy('tags.id')
            ->paginate($input->perPage);

        return TagDTO::collect($tags, PaginatedDataCollection::class);
    }
}
