<?php

declare(strict_types=1);

namespace Modules\Tag\Contracts;

use Spatie\LaravelData\DataCollection;

interface ListTagsContract
{
    public function handle(): DataCollection;
}
