<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Modules\Tag\Contracts\ListTagsContract;
use Modules\Tag\DTOs\TagDTO;
use Modules\Tag\Models\Tag;
use Spatie\LaravelData\DataCollection;

class ListTags implements ListTagsContract
{
    public function handle(): DataCollection
    {
        $tags = Tag::query()->select(['id', 'name'])->orderBy('id')->get();

        return TagDTO::collect($tags, DataCollection::class);
    }
}
