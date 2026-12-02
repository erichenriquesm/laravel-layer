<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Modules\Tag\Contracts\DeleteTagContract;
use Modules\Tag\Exceptions\TagNotFoundException;
use Modules\Tag\Models\Tag;

class DeleteTag implements DeleteTagContract
{
    public function handle(int $tagId): void
    {
        $deleted = Tag::query()->whereKey($tagId)->delete();

        if ($deleted === 0) {
            throw new TagNotFoundException();
        }
    }
}
