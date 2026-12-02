<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Modules\Auth\Models\User;
use Modules\Tag\Contracts\ListUserTagsContract;
use Modules\Tag\DTOs\TagDTO;
use Modules\Tag\Exceptions\UserNotFoundException;
use Modules\Tag\Models\Tag;
use Spatie\LaravelData\DataCollection;

class ListUserTags implements ListUserTagsContract
{
    public function handle(int $userId): DataCollection
    {
        if (! User::query()->whereKey($userId)->exists()) {
            throw new UserNotFoundException();
        }

        $tags = Tag::query()
            ->select(['tags.id', 'tags.name'])
            ->join('tag_user', 'tag_user.tag_id', '=', 'tags.id')
            ->where('tag_user.user_id', $userId)
            ->orderBy('tags.id')
            ->get();

        return TagDTO::collect($tags, DataCollection::class);
    }
}
