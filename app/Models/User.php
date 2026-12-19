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

    protected $guarded = ['id'];

    /** The users table has no remember_token column. */
    protected $rememberTokenName = '';

    public const GROUP_SUPER_ADMIN = 1;

    public const GROUP_ADMIN = 2;

    public const GROUP_USER = 3;

    public function isSuperAdmin(): bool
    {
        return (int) $this->group_id === self::GROUP_SUPER_ADMIN;
    }

    /** Super Admins and Admins can open the dashboard (Admins only the player tools). */
    public function isStaff(): bool
    {
        return in_array((int) $this->group_id, [self::GROUP_SUPER_ADMIN, self::GROUP_ADMIN], true);
    }

    /** Token the player types in game (!xlrid TOKEN) to link the player to this account. */
    public function playerToken(): string
    {
        return substr(md5((string) $this->email), 0, 8);
    }

    public function soldiers()
    {
        return $this->hasMany(UserSoldier::class);
    }

    public function details(): array
    {
        return \Illuminate\Support\Facades\DB::table('user_details')->where('user_id', $this->id)
            ->pluck('value', 'field')->mapWithKeys(fn ($v, $k) => [preg_replace('/^User\./', '', $k) => $v])->all();
    }

    public function groupName(): string
    {
        return (string) (\Illuminate\Support\Facades\DB::table('groups')->where('id', $this->group_id)->value('name') ?? '');
    }

    protected function casts(): array
    {
        return ['active' => 'boolean', 'email_verified' => 'boolean', 'is_admin' => 'boolean'];
    }
}
