<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Konfirmasi email setelah daftar (fitur MustVerifyEmail bawaan Laravel).
 * Selama belum dikonfirmasi, user hanya bisa membuka halaman ini dan keluar.
 */
class VerifikasiController extends Controller
{
    public function tampil(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect($request->user()->halamanAwal());
        }

        return view('auth.verifikasi');
    }

    /** Link dari email (signed URL). */
    public function konfirmasi(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->intended($request->user()->halamanAwal())->with('sukses', 'Email berhasil dikonfirmasi. Selamat datang di ForeCash!');
    }

    public function kirimUlang(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect($request->user()->halamanAwal());
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            report($e);
            return back()->withErrors(['email' => 'Email konfirmasi gagal dikirim. Coba lagi beberapa saat lagi.']);
        }

        return back()->with('sukses', 'Link konfirmasi baru sudah dikirim. Cek kotak masuk atau folder spam.');
    }
}
