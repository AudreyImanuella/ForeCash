<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Satu item dalam split bill per item (tabel item_split). */
class ItemSplit extends Model
{
    protected $table = 'item_split';

    protected $fillable = ['split_bill_id', 'nama_item', 'harga', 'jumlah'];

    protected function casts(): array
    {
        return ['harga' => 'decimal:2', 'jumlah' => 'integer'];
    }

    public function splitBill(): BelongsTo { return $this->belongsTo(SplitBill::class); }

    /** Siapa saja yang ikut makan item ini (tabel penghubung item_split_peserta). */
    public function peserta(): BelongsToMany
    {
        return $this->belongsToMany(PesertaSplit::class, 'item_split_peserta', 'item_split_id', 'peserta_split_id');
    }
}
