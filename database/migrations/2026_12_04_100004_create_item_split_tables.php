<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Split bill per item (seperti GoFood/GrabFood): tiap item dicentang siapa saja yang ikut makan.
 * - item_split          : daftar item dalam satu split bill
 * - item_split_peserta  : tabel penghubung many-to-many item <-> peserta_split
 * - split_bill          : tambah biaya_tambahan (ongkir/pajak) & diskon, metode_bagi jadi rata / per_item
 */
return new class extends Migration
{
    public function up(): void
    {
        // "manual" (belum pernah dipakai aplikasi) diganti "per_item"
        Schema::table('split_bill', function (Blueprint $table) {
            $table->decimal('biaya_tambahan', 14, 2)->default(0)->after('total_tagihan');
            $table->decimal('diskon', 14, 2)->default(0)->after('biaya_tambahan');
            $table->enum('metode_bagi', ['rata', 'manual', 'per_item'])->default('rata')->change();
        });
        DB::table('split_bill')->where('metode_bagi', 'manual')->update(['metode_bagi' => 'per_item']);
        Schema::table('split_bill', fn (Blueprint $table) => $table->enum('metode_bagi', ['rata', 'per_item'])->default('rata')->change());

        Schema::create('item_split', function (Blueprint $table) {
            $table->id();
            $table->foreignId('split_bill_id')->constrained('split_bill')->cascadeOnDelete();
            $table->string('nama_item', 100);
            $table->decimal('harga', 14, 2);
            $table->unsignedSmallInteger('jumlah')->default(1);
            $table->timestamps();
        });

        Schema::create('item_split_peserta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_split_id')->constrained('item_split')->cascadeOnDelete();
            $table->foreignId('peserta_split_id')->constrained('peserta_split')->cascadeOnDelete();
            $table->unique(['item_split_id', 'peserta_split_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_split_peserta');
        Schema::dropIfExists('item_split');
        // split bill per item yang sudah ada dikembalikan jadi "manual" (nominal tiap orang berbeda)
        Schema::table('split_bill', fn (Blueprint $table) => $table->enum('metode_bagi', ['rata', 'manual', 'per_item'])->default('rata')->change());
        DB::table('split_bill')->where('metode_bagi', 'per_item')->update(['metode_bagi' => 'manual']);
        Schema::table('split_bill', function (Blueprint $table) {
            $table->enum('metode_bagi', ['rata', 'manual'])->default('rata')->change();
            $table->dropColumn(['biaya_tambahan', 'diskon']);
        });
    }
};
