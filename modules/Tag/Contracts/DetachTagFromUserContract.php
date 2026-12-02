<?php

declare(strict_types=1);

namespace Modules\Tag\Contracts;

interface DetachTagFromUserContract
{
    public function handle(int $userId, int $tagId): void;
}
