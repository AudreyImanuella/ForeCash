<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel dari rancangan ERD sebelum UTS: PERAN dan PENGATURAN_PENGGUNA.
 * - peran: daftar peran yang sah; users.role sekarang foreign key ke peran.nama.
 * - pengaturan_pengguna: preferensi notifikasi per pengguna (relasi 1:1 dengan users).
 *   Prediksi dan status tetap dihitung otomatis; pengguna hanya mengatur kapan diingatkan.
 * KAMPUS dan SARAN_KAMPUS dari rancangan tidak dibuat karena di luar fokus aplikasi keuangan pribadi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 20)->unique();
            $table->string('keterangan', 100)->nullable();
            $table->timestamps();
        });

        DB::table('peran')->insert([
            ['nama' => 'mahasiswa', 'keterangan' => 'Mencatat dan memantau keuangan sendiri', 'created_at' => now(), 'updated_at' => now()],
            ['nama' => 'orangtua', 'keterangan' => 'Memantau keuangan anak (hanya lihat)', 'created_at' => now(), 'updated_at' => now()],
            ['nama' => 'admin', 'keterangan' => 'Tim pengelola ForeCash: memantau penggunaan dan menulis tips keuangan', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('role')->references('nama')->on('peran')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('pengaturan_pengguna', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('saldo_minimum', 14, 2)->default(0);
            $table->unsignedTinyInteger('interval_pengingat_utang')->default(3);
            $table->boolean('notifikasi_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_pengguna');
        Schema::table('users', fn (Blueprint $table) => $table->dropForeign(['role']));
        Schema::dropIfExists('peran');
    }
};
