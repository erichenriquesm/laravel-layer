<?php

declare(strict_types=1);

namespace Modules\Tag\Actions;

use Modules\Tag\Contracts\ListTagsContract;
use Modules\Tag\DTOs\ListTagsDTO;
use Modules\Tag\DTOs\TagDTO;
use Modules\Tag\Models\Tag;
use Spatie\LaravelData\PaginatedDataCollection;

class ListTags implements ListTagsContract
{
    public function handle(ListTagsDTO $input): PaginatedDataCollection
    {
        $tags = Tag::query()
            ->select(['id', 'name'])
            ->orderBy('id')
            ->paginate($input->perPage);

        return TagDTO::collect($tags, PaginatedDataCollection::class);
    }
}
