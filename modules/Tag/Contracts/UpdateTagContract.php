<?php

declare(strict_types=1);

namespace Modules\Tag\Contracts;

use Modules\Tag\DTOs\TagDTO;
use Modules\Tag\DTOs\UpdateTagDTO;

interface UpdateTagContract
{
    public function handle(int $tagId, UpdateTagDTO $input): TagDTO;
}
