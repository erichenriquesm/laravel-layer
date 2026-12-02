<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Modules\Tag\Contracts\DetachTagFromUserContract;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Models\Tag;
use Modules\Tag\Models\UserTag;

class DetachTagFromUser implements DetachTagFromUserContract
{
    public function handle(int $userId, int $tagId): void
    {
        $deleted = UserTag::query()
            ->where('user_id', $userId)
            ->where('tag_id', $tagId)
            ->delete();

        if ($deleted > 0) {
            return;
        }

        if (! Tag::query()->whereKey($tagId)->exists()) {
            throw new TagNotFoundException();
        }
    }
}
