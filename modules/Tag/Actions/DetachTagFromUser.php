<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Exceptions\UnauthenticatedException;
use Modules\Tag\Contracts\DetachTagFromUserContract;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Models\Tag;

class DetachTagFromUser implements DetachTagFromUserContract
{
    public function handle(int $tagId): void
    {
        $userId = Auth::id();

        if (! is_int($userId)) {
            throw new UnauthenticatedException();
        }

        $deleted = DB::table('tag_user')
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
