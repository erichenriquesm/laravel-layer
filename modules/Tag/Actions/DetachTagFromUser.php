<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Auth\Models\User;
use Modules\Tag\Contracts\DetachTagFromUserContract;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Exceptions\UserNotFoundException;
use Modules\Tag\Models\Tag;

class DetachTagFromUser implements DetachTagFromUserContract
{
    public function handle(int $userId, int $tagId): void
    {
        $deleted = DB::table('tag_user')
            ->where('user_id', $userId)
            ->where('tag_id', $tagId)
            ->delete();

        if ($deleted > 0) {
            return;
        }

        if (! User::query()->whereKey($userId)->exists()) {
            throw new UserNotFoundException();
        }

        if (! Tag::query()->whereKey($tagId)->exists()) {
            throw new TagNotFoundException();
        }
    }
}
