<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel dari rancangan ERD sebelum UTS: PREDIKSI, SKENARIO_PREDIKSI, NOTIFIKASI, ditambah TIPS_KEUANGAN.
 * - prediksi: hasil prediksi harian (satu baris per pengguna per hari).
 * - skenario_prediksi: 3 skenario (hemat, normal, boros) untuk tiap prediksi.
 * - tips_keuangan: tips umum dari admin untuk satu peran (pengganti SARAN_KAMPUS).
 *   Sengaja tanpa kolom pengguna tujuan: admin tidak bisa mengirim tips ke orang tertentu.
 * - notifikasi: peringatan otomatis untuk pengguna, merujuk ke sumbernya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prediksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('tanggal');
            $table->decimal('saldo_saat_ini', 14, 2);
            $table->decimal('rata_pengeluaran_harian', 14, 2);
            $table->integer('sisa_hari')->nullable();
            $table->date('tanggal_habis')->nullable();
            $table->enum('status', ['aman', 'waspada', 'kritis']);
            $table->unsignedTinyInteger('tingkat_keyakinan');
            $table->timestamps();
            $table->unique(['user_id', 'tanggal']);
        });

        Schema::create('skenario_prediksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prediksi_id')->constrained('prediksi')->cascadeOnDelete();
            $table->enum('jenis_skenario', ['hemat', 'normal', 'boros']);
            $table->decimal('pengeluaran_harian', 14, 2);
            $table->integer('sisa_hari')->nullable();
            $table->date('tanggal_habis')->nullable();
            $table->string('rekomendasi', 255);
            $table->timestamps();
            $table->unique(['prediksi_id', 'jenis_skenario']);
        });

        Schema::create('tips_keuangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('untuk_peran', 20);
            $table->string('judul', 150);
            $table->text('isi');
            $table->timestamps();
            $table->foreign('untuk_peran')->references('nama')->on('peran')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('jenis', ['prediksi', 'anggaran', 'utang', 'tips']);
            $table->string('pesan', 255);
            $table->foreignId('prediksi_id')->nullable()->constrained('prediksi')->nullOnDelete();
            $table->foreignId('anggaran_id')->nullable()->constrained('anggaran')->nullOnDelete();
            $table->foreignId('debt_id')->nullable()->constrained('debts')->nullOnDelete();
            $table->foreignId('tips_id')->nullable()->constrained('tips_keuangan')->nullOnDelete();
            $table->boolean('sudah_dibaca')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'sudah_dibaca']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('tips_keuangan');
        Schema::dropIfExists('skenario_prediksi');
        Schema::dropIfExists('prediksi');
    }
};
