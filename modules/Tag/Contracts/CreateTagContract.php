<?php

declare(strict_types=1);

namespace Modules\Tag\Contracts;

use Modules\Tag\DTOs\CreateTagDTO;
use Modules\Tag\DTOs\TagDTO;

interface CreateTagContract
{
    public function handle(CreateTagDTO $input): TagDTO;
}
