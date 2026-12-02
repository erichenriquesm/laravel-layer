<?php

declare(strict_types=1);

namespace Modules\Tag\DTOs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class UpdateTagDTO extends Data
{
    public function __construct(
        #[Required, StringType, Max(255)]
        public readonly string $name,
    ) {}
}
