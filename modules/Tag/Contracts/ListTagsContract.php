<?php

declare(strict_types=1);

namespace Modules\Tag\Contracts;

use Modules\Tag\DTOs\ListTagsDTO;
use Spatie\LaravelData\PaginatedDataCollection;

interface ListTagsContract
{
    public function handle(ListTagsDTO $input): PaginatedDataCollection;
}
