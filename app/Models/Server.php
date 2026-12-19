<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A game server: its B3 database lives in the fields db*.
 *
 * @property int $id
 * @property bool $active
 * @property string $gamename
 * @property string $servername
 * @property string|null $servername_a real name read from the game server (with color codes)
 */
class Server extends Model
{
    protected $table = 'servers';

    public $timestamps = false;

    protected $hidden = ['dbhost', 'dbuser', 'dbpass', 'dbname'];

    protected $casts = ['active' => 'boolean'];

    /** Display name without the game color codes. */
    public function displayName(): string
    {
        $name = trim((string) $this->servername_a) !== '' ? $this->servername_a : $this->servername;

        return \App\Support\Xlr::stripColors((string) $name);
    }
}
