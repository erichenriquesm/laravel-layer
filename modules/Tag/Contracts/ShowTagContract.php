<?php

declare(strict_types=1);

namespace Modules\Tag\Contracts;

use Modules\Tag\DTOs\TagDTO;

interface ShowTagContract
{
    public function handle(int $tagId): TagDTO;
}
