<?php

declare(strict_types=1);

namespace Modules\Tag\DTOs;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;

final class AttachTagDTO extends Data
{
    public function __construct(
        #[MapInputName('tag_id')]
        #[Required, IntegerType]
        public readonly int $tagId,
    ) {}
}
