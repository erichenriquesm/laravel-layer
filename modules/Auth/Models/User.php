<?php

namespace Modules\Auth\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Passport\HasApiTokens;
use Modules\Tag\Models\Tag;

class User extends Authenticatable implements AuthenticatableContract
{
    use HasFactory, HasApiTokens;

    protected $fillable = [
        'name',
        'email',
        'password'
    ];

    protected $hidden = [
        'password'
    ];

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'tag_user', 'user_id', 'tag_id');
    }

    # Laravel guesses factories only for App\Models\*; outside it the name must be explicit.
    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}
