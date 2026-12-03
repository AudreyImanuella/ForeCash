<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SplitBill extends Model
{
    protected $table = 'split_bill';

    protected $fillable = ['pembuat_id', 'judul', 'total_tagihan', 'biaya_tambahan', 'diskon', 'metode_bagi', 'termasuk_pembuat', 'tanggal_tagihan', 'jatuh_tempo'];

    protected function casts(): array
    {
        return ['total_tagihan' => 'decimal:2', 'biaya_tambahan' => 'decimal:2', 'diskon' => 'decimal:2', 'termasuk_pembuat' => 'boolean', 'tanggal_tagihan' => 'date', 'jatuh_tempo' => 'date'];
    }

    public function pembuat(): BelongsTo { return $this->belongsTo(User::class, 'pembuat_id'); }
    public function peserta(): HasMany { return $this->hasMany(PesertaSplit::class); }
    public function items(): HasMany { return $this->hasMany(ItemSplit::class); }
}
