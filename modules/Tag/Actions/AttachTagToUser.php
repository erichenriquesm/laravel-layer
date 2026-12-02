<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Models\User;
use Modules\Tag\Contracts\AttachTagToUserContract;
use Modules\Tag\DTOs\AttachTagDTO;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Exceptions\UserNotFoundException;
use Modules\Tag\Models\Tag;

class AttachTagToUser implements AttachTagToUserContract
{
    public function handle(int $userId, AttachTagDTO $input): void
    {
        try {
            DB::table('tag_user')->insert([
                'tag_id'  => $input->tagId,
                'user_id' => $userId,
            ]);
        } catch (UniqueConstraintViolationException) {
            return;
        } catch (QueryException $e) {
            if (! User::query()->whereKey($userId)->exists()) {
                throw new UserNotFoundException();
            }

            if (! Tag::query()->whereKey($input->tagId)->exists()) {
                throw new TagNotFoundException();
            }

            throw $e;
        }
    }
}
