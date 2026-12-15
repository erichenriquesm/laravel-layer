<?php

namespace Modules\Auth\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    protected $fillable = ['identity_key', 'issuer', 'subject', 'name', 'email'];

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}
