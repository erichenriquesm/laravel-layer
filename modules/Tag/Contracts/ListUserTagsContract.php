<?php

declare(strict_types=1);

namespace Modules\Tag\Contracts;

use Spatie\LaravelData\DataCollection;

interface ListUserTagsContract
{
    public function handle(int $userId): DataCollection;
}
