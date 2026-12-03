<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PesertaSplit extends Model
{
    protected $table = 'peserta_split';

    protected $fillable = ['split_bill_id', 'user_id', 'nama_peserta', 'nominal_bagian', 'status_bayar'];

    protected function casts(): array
    {
        return ['nominal_bagian' => 'decimal:2'];
    }

    public function splitBill(): BelongsTo { return $this->belongsTo(SplitBill::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function debts(): HasMany { return $this->hasMany(Debt::class); }

    /** Item yang dimakan peserta ini (split bill per item). */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(ItemSplit::class, 'item_split_peserta', 'peserta_split_id', 'item_split_id');
    }
}
