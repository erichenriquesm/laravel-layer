<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Illuminate\Support\Facades\Auth;
use Modules\Auth\Exceptions\UnauthenticatedException;
use Modules\Tag\Contracts\ListUserTagsContract;
use Modules\Tag\DTOs\ListTagsDTO;
use Modules\Tag\DTOs\TagDTO;
use Modules\Tag\Models\Tag;
use Spatie\LaravelData\PaginatedDataCollection;

class ListUserTags implements ListUserTagsContract
{
    public function handle(ListTagsDTO $input): PaginatedDataCollection
    {
        $userId = Auth::id();

        if (! is_int($userId)) {
            throw new UnauthenticatedException();
        }

        $tags = Tag::query()
            ->select(['tags.id', 'tags.name'])
            ->join('tag_user', 'tag_user.tag_id', '=', 'tags.id')
            ->where('tag_user.user_id', $userId)
            ->orderBy('tags.id')
            ->paginate($input->perPage);

        return TagDTO::collect($tags, PaginatedDataCollection::class);
    }
}
