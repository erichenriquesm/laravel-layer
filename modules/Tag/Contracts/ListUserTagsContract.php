<?php

declare(strict_types=1);

namespace Modules\Tag\Contracts;

use Modules\Tag\DTOs\ListTagsDTO;
use Spatie\LaravelData\PaginatedDataCollection;

interface ListUserTagsContract
{
    public function handle(int $userId, ListTagsDTO $input): PaginatedDataCollection;
}
