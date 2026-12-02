<?php

declare(strict_types=1);

namespace Modules\Tag\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Modules\Tag\Contracts\AttachTagToUserContract;
use Modules\Tag\Contracts\DetachTagFromUserContract;
use Modules\Tag\Contracts\ListUserTagsContract;
use Modules\Tag\DTOs\AttachTagDTO;
use Spatie\LaravelData\DataCollection;

class UserTagController extends Controller
{
    public function __construct(
        protected readonly ListUserTagsContract $listUserTagsAction,
        protected readonly AttachTagToUserContract $attachTagToUserAction,
        protected readonly DetachTagFromUserContract $detachTagFromUserAction,
    ) {}

    public function index(int $user): DataCollection
    {
        return $this->listUserTagsAction->handle($user);
    }

    public function store(int $user, AttachTagDTO $input): Response
    {
        $this->attachTagToUserAction->handle($user, $input);

        return response()->noContent();
    }

    public function destroy(int $user, int $tag): Response
    {
        $this->detachTagFromUserAction->handle($user, $tag);

        return response()->noContent();
    }
}
