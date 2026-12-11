<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * Masuk / daftar dengan akun Google (Laravel Socialite, OAuth 2.0).
 * - Email sudah terdaftar  -> akun lama disambungkan ke Google (kolom google_id), lalu masuk.
 * - Email belum terdaftar  -> akun mahasiswa baru dibuat otomatis + wallet "Utama".
 * Kunci GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET / GOOGLE_REDIRECT_URI ada di .env (tidak di-commit).
 */
class GoogleController extends Controller
{
    /** Arahkan ke halaman pilih akun Google. */
    public function arahkan(): RedirectResponse
    {
        if (! config('services.google.client_id')) {
            return redirect()->route('login')->withErrors(['email' => 'Login dengan Google belum diaktifkan.']);
        }

        return Socialite::driver('google')->redirect();
    }

    /** Google mengembalikan user ke sini setelah memilih akun. */
    public function kembali(Request $request): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            return redirect()->route('login')->withErrors(['email' => 'Login dengan Google gagal atau dibatalkan. Coba lagi.']);
        }

        $email = Str::lower((string) $google->getEmail());
        if ($email === '') {
            return redirect()->route('login')->withErrors(['email' => 'Akun Google ini tidak punya email.']);
        }

        $user = User::where('google_id', $google->getId())->first()
            ?? User::where('email', $email)->first();

        if ($user) {
            // akun lama: sambungkan ke Google sekali saja
            if (! $user->google_id) {
                $user->forceFill(['google_id' => $google->getId()])->save();
            }
            // email dari Google sudah pasti milik user ini -> otomatis terkonfirmasi
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }
        } else {
            // akun baru: mahasiswa + wallet pertama (sama dengan daftar biasa)
            $user = DB::transaction(function () use ($google, $email) {
                $user = User::create([
                    'name' => Str::limit($google->getName() ?: Str::before($email, '@'), 100, ''),
                    'email' => $email,
                    'password' => Str::random(40),   // tidak dipakai; bisa diatur lewat "Lupa kata sandi"
                    'role' => 'mahasiswa',
                    'avatar' => 'a1',
                    'kode_teman' => User::buatKodeTeman(),
                    'kode_hubung' => Str::upper(Str::random(8)),
                ]);
                $user->forceFill(['google_id' => $google->getId(), 'email_verified_at' => now()])->save();
                $user->wallets()->create(['nama' => 'Utama', 'tipe' => 'tunai', 'saldo_awal' => 0]);

                return $user;
            });
        }

        Auth::login($user, true);   // login Google otomatis "remember me"
        $request->session()->regenerate();

        return redirect()->intended($user->halamanAwal())
            ->with('sukses', $user->wasRecentlyCreated ? 'Akun berhasil dibuat dengan Google. Selamat datang di ForeCash!' : null);
    }
}
