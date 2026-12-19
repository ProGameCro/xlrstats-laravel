<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Link between an account and a player (playerstats id) on one server. */
class UserSoldier extends Model
{
    protected $table = 'user_soldiers';

    public $timestamps = false;

    protected $fillable = ['user_id', 'server_id', 'playerstats_id'];
}
