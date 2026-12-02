<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Modules\Tag\Contracts\AttachTagToUserContract;
use Modules\Tag\DTOs\AttachTagDTO;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Models\Tag;
use Modules\Tag\Support\UserTagAuthorization;

class AttachTagToUser implements AttachTagToUserContract
{
    public function __construct(
        private readonly UserTagAuthorization $authorization,
    ) {}

    public function handle(int $userId, AttachTagDTO $input): void
    {
        $this->authorization->ensureOwner($userId);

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
