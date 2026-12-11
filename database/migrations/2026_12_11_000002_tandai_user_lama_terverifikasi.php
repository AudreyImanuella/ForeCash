<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Akun yang sudah ada sebelum fitur konfirmasi email dianggap sudah terkonfirmasi,
// supaya akun lama (termasuk akun demo) tidak terkunci.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        // tidak dibalik
    }
};
