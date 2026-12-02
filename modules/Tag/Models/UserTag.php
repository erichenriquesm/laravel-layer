<?php

declare(strict_types=1);

namespace Modules\Tag\Models;

use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Tag\Models\Scopes\OwnedByAuthenticatedUserScope;

#[ScopedBy([OwnedByAuthenticatedUserScope::class])]
class UserTag extends Model
{
    protected $table = 'tag_user';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'tag_id',
    ];

    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class, 'tag_id');
    }
}
