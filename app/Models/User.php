<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Accounts from the existing XLRstats `users` table (bcrypt passwords, compatible with Laravel).
 * Login and registration come in a later phase.
 */
class User extends Authenticatable
{
    protected $table = 'users';

    public const CREATED_AT = 'created';

    public const UPDATED_AT = 'modified';

    protected $hidden = ['password', 'password_token', 'email_token'];

    protected $fillable = [];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'email_verified' => 'boolean', 'is_admin' => 'boolean'];
    }
}
