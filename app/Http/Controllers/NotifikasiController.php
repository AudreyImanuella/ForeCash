<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Notifikasi milik pengguna yang login (tabel notifikasi). Hanya pemiliknya yang bisa melihat.
 * Notifikasi otomatis ditandai sudah dibaca begitu halaman ini atau panel lonceng dibuka.
 * Yang sudah dibaca tetap disimpan (tampil pudar) sebagai riwayat, lalu dihapus setelah 30 hari.
 */
class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        // ambil dulu (status "baru" masih terlihat di halaman ini), baru ditandai dibaca
        $notifikasi = $request->user()->notifikasi()->with('tips')->latest()->get();
        $request->user()->notifikasi()->where('sudah_dibaca', false)->update(['sudah_dibaca' => true]);

        return view('notifikasi.index', compact('notifikasi'));
    }

    /** Dipanggil JavaScript saat panel lonceng dibuka. */
    public function bacaSemua(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()->notifikasi()->where('sudah_dibaca', false)->update(['sudah_dibaca' => true]);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }
}
