<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Exceptions\UnauthenticatedException;
use Modules\Tag\Contracts\AttachTagToUserContract;
use Modules\Tag\DTOs\AttachTagDTO;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Models\Tag;

class AttachTagToUser implements AttachTagToUserContract
{
    public function handle(AttachTagDTO $input): void
    {
        $userId = Auth::id();

        if (! is_int($userId)) {
            throw new UnauthenticatedException();
        }

        try {
            DB::table('tag_user')->insert([
                'tag_id'  => $input->tagId,
                'user_id' => $userId,
            ]);
        } catch (UniqueConstraintViolationException) {
            return;
        } catch (QueryException $e) {
            if (! Tag::query()->whereKey($input->tagId)->exists()) {
                throw new TagNotFoundException();
            }

            throw $e;
        }
    }
}
