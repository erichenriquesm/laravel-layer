<?php

declare(strict_types=1);

namespace Modules\Tag\Contracts;

use Modules\Tag\DTOs\AttachTagDTO;

interface AttachTagToUserContract
{
    public function handle(int $userId, AttachTagDTO $input): void;
}
