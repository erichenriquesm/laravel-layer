<?php

declare(strict_types=1);

namespace Modules\Tag\Contracts;

interface DeleteTagContract
{
    public function handle(int $tagId): void;
}
