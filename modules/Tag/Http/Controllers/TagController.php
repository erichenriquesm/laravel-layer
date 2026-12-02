<?php

declare(strict_types=1);

namespace Modules\Tag\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Modules\Tag\Contracts\CreateTagContract;
use Modules\Tag\Contracts\DeleteTagContract;
use Modules\Tag\Contracts\ListTagsContract;
use Modules\Tag\Contracts\ShowTagContract;
use Modules\Tag\Contracts\UpdateTagContract;
use Modules\Tag\DTOs\CreateTagDTO;
use Modules\Tag\DTOs\ListTagsDTO;
use Modules\Tag\DTOs\TagDTO;
use Modules\Tag\DTOs\UpdateTagDTO;
use Spatie\LaravelData\PaginatedDataCollection;

class TagController extends Controller
{
    public function __construct(
        protected readonly ListTagsContract $listTagsAction,
        protected readonly CreateTagContract $createTagAction,
        protected readonly ShowTagContract $showTagAction,
        protected readonly UpdateTagContract $updateTagAction,
        protected readonly DeleteTagContract $deleteTagAction,
    ) {}

    public function index(ListTagsDTO $input): PaginatedDataCollection
    {
        return $this->listTagsAction->handle($input);
    }

    public function store(CreateTagDTO $input): TagDTO
    {
        return $this->createTagAction->handle($input);
    }

    public function show(int $tag): TagDTO
    {
        return $this->showTagAction->handle($tag);
    }

    public function update(int $tag, UpdateTagDTO $input): TagDTO
    {
        return $this->updateTagAction->handle($tag, $input);
    }

    public function destroy(int $tag): Response
    {
        $this->deleteTagAction->handle($tag);

        return response()->noContent();
    }
}
