<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tips keuangan umum dari admin untuk semua pengguna dengan satu peran (tidak ditujukan ke orang tertentu). */
class TipsKeuangan extends Model
{
    protected $table = 'tips_keuangan';

    protected $fillable = ['admin_id', 'untuk_peran', 'judul', 'isi'];

    public function admin(): BelongsTo { return $this->belongsTo(User::class, 'admin_id'); }
    public function peran(): BelongsTo { return $this->belongsTo(Peran::class, 'untuk_peran', 'nama'); }

    /** Tips terbaru untuk peran tertentu. */
    public static function terbaruUntuk(string $peran): ?self
    {
        return self::where('untuk_peran', $peran)->latest()->first();
    }
}
