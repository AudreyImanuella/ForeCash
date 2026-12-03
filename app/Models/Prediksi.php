<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Hasil prediksi harian (satu baris per pengguna per hari). */
class Prediksi extends Model
{
    protected $table = 'prediksi';

    protected $fillable = ['user_id', 'tanggal', 'saldo_saat_ini', 'rata_pengeluaran_harian', 'sisa_hari', 'tanggal_habis', 'status', 'tingkat_keyakinan'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'tanggal_habis' => 'date', 'saldo_saat_ini' => 'decimal:2', 'rata_pengeluaran_harian' => 'decimal:2'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function skenario(): HasMany { return $this->hasMany(SkenarioPrediksi::class); }
}
