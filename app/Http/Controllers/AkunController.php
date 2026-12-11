<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Support\Format;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Halaman Akun: profil, kata sandi, kode hubung orang tua (port dari app/(app)/akun versi Next.js). */
class AkunController extends Controller
{
    public const AVATAR = ['a1' => 'Koko', 'a2' => 'Rara', 'a3' => 'Bima', 'a4' => 'Lili', 'a5' => 'Dodo', 'a6' => 'Nana'];

    public const FAQ = [
        ['Bagaimana ForeCash menghitung tanggal saldo habis?', 'Total saldo dibagi burn rate, yaitu rata-rata pengeluaran harian dalam 14 hari terakhir. Hasilnya dibandingkan dengan jadwal pemasukan berikutnya, jadi kamu tahu apakah uangmu cukup sampai kiriman datang.'],
        ['Apakah ForeCash terhubung ke rekening bank atau e-wallet?', 'Tidak. Transaksi dicatat sendiri, manual atau lewat foto struk, jadi ForeCash tidak pernah meminta data rekeningmu.'],
        ['Seberapa akurat scan struk?', 'Hasil scan bisa meleset kalau foto buram atau struk terlipat. Karena itu nominal dan tanggalnya selalu ditampilkan dulu dan bisa kamu koreksi sebelum disimpan.'],
        ['Apakah wallet wajib diisi?', 'Tidak. Semua transaksi otomatis masuk ke wallet "Utama". Tambah wallet lain hanya jika ingin memisahkan tunai, bank, dan e-wallet.'],
        ['Kenapa isi e-wallet dari rekening tidak dicatat sebagai pengeluaran?', 'Gunakan jenis "Transfer". Uang hanya berpindah tempat, jadi tidak mengubah total saldo maupun burn rate.'],
        ['Bagaimana cara split bill dengan teman?', 'Tambahkan teman lewat kode teman atau link undangan, lalu buat split bill di menu Utang & Patungan. Tagihan bisa dibagi rata atau per item dari foto struk, dan teman langsung dapat notifikasi.'],
        ['Apa yang bisa dilihat orang tua?', 'Status peringatan, total saldo, burn rate, transaksi terakhir, dan laporan bulanan. Orang tua hanya bisa melihat setelah kamu membagikan kode hubung, dan tidak dapat menambah atau mengubah data.'],
        ['Kenapa ada badge yang tingkatnya turun?', 'Badge total seperti Pencatat atau Penabung tidak pernah turun. Badge kebiasaan seperti Hari Hemat, Patuh Anggaran, dan Nabung Rutin dihitung dari periode terbaru, jadi bisa turun kalau kebiasaannya berhenti.'],
        ['Saya daftar dengan Google. Bagaimana cara masuk pakai email?', 'Gunakan "Lupa kata sandi" di halaman masuk dengan email Google-mu untuk membuat kata sandi. Setelah itu kamu bisa masuk dengan Google maupun email.'],
        ['Email konfirmasi tidak masuk, bagaimana?', 'Cek folder spam atau promosi, lalu tekan "Kirim ulang link konfirmasi". Link berlaku 60 menit.'],
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $ortu = $user->isMahasiswa()
            ? $user->orangtua()->orderBy('name')->get(['users.id', 'users.name', 'users.email'])
            : collect();

        $pengaturan = $user->isMahasiswa() ? $user->pengaturanAktif() : null;

        return view('akun.index', compact('user', 'ortu', 'pengaturan'));
    }

    public function profil(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validateWithBag('profil', [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'avatar' => ['required', Rule::in(array_keys(self::AVATAR))],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'avatar.in' => 'Avatar tidak dikenal.',
        ]);

        $user->update(['name' => trim($data['name']), 'email' => Str::lower($data['email']), 'avatar' => $data['avatar']]);

        return back()->with('sukses', 'Profil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('sandi', [
            'lama' => ['required', 'current_password'],
            'baru' => ['required', 'string', 'min:8', 'different:lama'],
        ], [
            'lama.required' => 'Masukkan kata sandi lama.',
            'lama.current_password' => 'Kata sandi lama salah.',
            'baru.required' => 'Masukkan kata sandi baru.',
            'baru.min' => 'Kata sandi baru minimal 8 karakter.',
            'baru.different' => 'Kata sandi baru harus berbeda dari yang lama.',
        ]);

        // di-hash otomatis lewat cast 'hashed' di model User
        $request->user()->update(['password' => $data['baru']]);

        return back()->with('sukses', 'Kata sandi diganti.');
    }

    /** Preferensi notifikasi (tabel pengaturan_pengguna). Prediksi dan status tetap dihitung otomatis. */
    public function pengaturan(Request $request): RedirectResponse
    {
        $request->merge(['saldo_minimum' => Format::bacaNominal($request->input('saldo_minimum')) ?: 0]);
        $data = $request->validateWithBag('pengaturan', [
            'saldo_minimum' => ['numeric', 'min:0', 'max:999999999999'],
            'interval_pengingat_utang' => ['required', 'integer', 'min:0', 'max:30'],
        ], [
            'interval_pengingat_utang.*' => 'Isi pengingat utang 0–30 hari.',
            'saldo_minimum.*' => 'Saldo darurat tidak valid.',
        ]);

        $request->user()->pengaturanAktif()->update($data + ['notifikasi_aktif' => $request->boolean('notifikasi_aktif')]);

        return back()->with('sukses', 'Pengaturan notifikasi disimpan.');
    }

    /** Buat kode hubung baru; kode lama tidak berlaku lagi. */
    public function kodeBaru(Request $request): RedirectResponse
    {
        do {
            $kode = Str::upper(Str::random(8));
        } while (User::where('kode_hubung', $kode)->exists());

        $request->user()->update(['kode_hubung' => $kode]);

        return back()->with('sukses', 'Kode hubung baru dibuat. Kode lama tidak berlaku lagi.');
    }

    /** Cabut akses satu orang tua. */
    public function cabut(Request $request, User $orangtua): RedirectResponse
    {
        $request->user()->orangtua()->detach($orangtua->id);

        return back()->with('sukses', 'Akses orang tua dicabut.');
    }
}
