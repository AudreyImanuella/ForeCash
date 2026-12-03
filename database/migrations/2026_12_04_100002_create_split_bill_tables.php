<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel dari rancangan ERD sebelum UTS: SPLIT_BILL dan PESERTA_SPLIT.
 * Satu split bill punya banyak peserta; tiap peserta punya catatan utang/piutang di tabel debts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('split_bill', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembuat_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul', 150);
            $table->decimal('total_tagihan', 14, 2);
            $table->enum('metode_bagi', ['rata', 'manual'])->default('rata');
            $table->boolean('termasuk_pembuat')->default(false);
            $table->date('tanggal_tagihan');
            $table->date('jatuh_tempo')->nullable();
            $table->timestamps();
        });

        Schema::create('peserta_split', function (Blueprint $table) {
            $table->id();
            $table->foreignId('split_bill_id')->constrained('split_bill')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nama_peserta', 100);
            $table->decimal('nominal_bagian', 14, 2);
            $table->enum('status_bayar', ['belum', 'lunas'])->default('belum');
            $table->timestamps();
        });

        Schema::table('debts', function (Blueprint $table) {
            $table->foreignId('peserta_split_id')->nullable()->after('pasangan_id')->constrained('peserta_split')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('debts', fn (Blueprint $table) => $table->dropConstrainedForeignId('peserta_split_id'));
        Schema::dropIfExists('peserta_split');
        Schema::dropIfExists('split_bill');
    }
};
