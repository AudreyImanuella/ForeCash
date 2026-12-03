<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Preferensi notifikasi per pengguna (1:1 dengan users). Tidak mengubah hasil prediksi. */
class PengaturanPengguna extends Model
{
    protected $table = 'pengaturan_pengguna';

    protected $fillable = ['user_id', 'saldo_minimum', 'interval_pengingat_utang', 'notifikasi_aktif'];

    protected $attributes = ['saldo_minimum' => 0, 'interval_pengingat_utang' => 3, 'notifikasi_aktif' => true];

    protected function casts(): array
    {
        return ['saldo_minimum' => 'decimal:2', 'notifikasi_aktif' => 'boolean'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
