<?php

declare(strict_types=1);

namespace Modules\Tag\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Tag\Actions\AttachTagToUser;
use Modules\Tag\Actions\CreateTag;
use Modules\Tag\Actions\DeleteTag;
use Modules\Tag\Actions\DetachTagFromUser;
use Modules\Tag\Actions\ListTags;
use Modules\Tag\Actions\ListUserTags;
use Modules\Tag\Actions\ShowTag;
use Modules\Tag\Actions\UpdateTag;
use Modules\Tag\Contracts\AttachTagToUserContract;
use Modules\Tag\Contracts\CreateTagContract;
use Modules\Tag\Contracts\DeleteTagContract;
use Modules\Tag\Contracts\DetachTagFromUserContract;
use Modules\Tag\Contracts\ListTagsContract;
use Modules\Tag\Contracts\ListUserTagsContract;
use Modules\Tag\Contracts\ShowTagContract;
use Modules\Tag\Contracts\UpdateTagContract;

class TagModuleServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ListTagsContract::class          => ListTags::class,
        CreateTagContract::class         => CreateTag::class,
        ShowTagContract::class           => ShowTag::class,
        UpdateTagContract::class         => UpdateTag::class,
        DeleteTagContract::class         => DeleteTag::class,
        ListUserTagsContract::class      => ListUserTags::class,
        AttachTagToUserContract::class   => AttachTagToUser::class,
        DetachTagFromUserContract::class => DetachTagFromUser::class,
    ];

    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            Route::middleware('api')->group(__DIR__.'/../Routes/tag.php');
        }
    }
}
