<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Daftar peran yang sah (mahasiswa, orangtua, admin). users.role merujuk ke peran.nama. */
class Peran extends Model
{
    protected $table = 'peran';

    protected $fillable = ['nama', 'keterangan'];

    public function users(): HasMany { return $this->hasMany(User::class, 'role', 'nama'); }
    public function tips(): HasMany { return $this->hasMany(TipsKeuangan::class, 'untuk_peran', 'nama'); }
}
