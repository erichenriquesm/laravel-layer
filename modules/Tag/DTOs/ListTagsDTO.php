<?php

declare(strict_types=1);

namespace Modules\Tag\DTOs;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class ListTagsDTO extends Data
{
    public function __construct(
        #[MapInputName('per_page')]
        #[IntegerType, Min(1), Max(100)]
        public readonly int $perPage = 15,
    ) {}
}
