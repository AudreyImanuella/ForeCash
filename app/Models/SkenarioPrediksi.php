<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkenarioPrediksi extends Model
{
    protected $table = 'skenario_prediksi';

    protected $fillable = ['prediksi_id', 'jenis_skenario', 'pengeluaran_harian', 'sisa_hari', 'tanggal_habis', 'rekomendasi'];

    protected function casts(): array
    {
        return ['pengeluaran_harian' => 'decimal:2', 'tanggal_habis' => 'date'];
    }

    public function prediksi(): BelongsTo { return $this->belongsTo(Prediksi::class); }
}
