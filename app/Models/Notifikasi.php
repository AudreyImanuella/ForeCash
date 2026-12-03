<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    /** Notifikasi lebih tua dari ini dihapus otomatis supaya tidak menumpuk. */
    public const RETENSI_HARI = 30;

    /** jenis => [label, ikon, route tujuan] */
    public const JENIS = [
        'prediksi' => ['Prediksi', 'cloud-sun', 'prediksi'],
        'anggaran' => ['Anggaran', 'chart-pie', 'rencana.index'],
        'utang' => ['Utang', 'users', 'utang.index'],
        'tips' => ['Tips', 'bell', null],
    ];

    protected $fillable = ['user_id', 'jenis', 'pesan', 'prediksi_id', 'anggaran_id', 'debt_id', 'tips_id', 'sudah_dibaca'];

    protected function casts(): array
    {
        return ['sudah_dibaca' => 'boolean'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function prediksi(): BelongsTo { return $this->belongsTo(Prediksi::class); }
    public function anggaran(): BelongsTo { return $this->belongsTo(Anggaran::class); }
    public function debt(): BelongsTo { return $this->belongsTo(Debt::class); }
    public function tips(): BelongsTo { return $this->belongsTo(TipsKeuangan::class, 'tips_id'); }
}
