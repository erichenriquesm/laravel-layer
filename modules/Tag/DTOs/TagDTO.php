<?php

declare(strict_types=1);

namespace Modules\Tag\DTOs;

use Modules\Tag\Models\Tag;
use Spatie\LaravelData\Data;

final class TagDTO extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
    ) {}

    public static function fromModel(Tag $tag): self
    {
        return new self(
            id: $tag->id,
            name: $tag->name,
        );
    }
}
