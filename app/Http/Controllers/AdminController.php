<?php

namespace App\Http\Controllers;

use App\Models\Peran;
use App\Models\TipsKeuangan;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Halaman admin (tim pengelola ForeCash).
 * Admin hanya melihat data akun dan angka agregat; tidak ada akses ke saldo, transaksi, utang, atau prediksi pengguna.
 */
class AdminController extends Controller
{
    public function index(): View
    {
        $jumlahPeran = User::selectRaw('role, COUNT(*) AS jumlah')->groupBy('role')->pluck('jumlah', 'role');
        $jumlahTransaksi = Transaction::count();
        $users = User::orderByDesc('created_at')->paginate(15);
        $daftarPeran = Peran::orderBy('id')->get();
        $tips = TipsKeuangan::with('admin')->latest()->limit(10)->get();

        return view('admin.index', compact('jumlahPeran', 'jumlahTransaksi', 'users', 'daftarPeran', 'tips'));
    }

    /** Tulis tips keuangan untuk semua pengguna dengan satu peran (tabel tips_keuangan). */
    public function tips(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('tips', [
            'untuk_peran' => ['required', Rule::in(['mahasiswa', 'orangtua'])],
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:2000'],
        ], [
            'untuk_peran.*' => 'Pilih tips ini untuk mahasiswa atau orang tua.',
            'judul.required' => 'Judul tips wajib diisi.',
            'isi.required' => 'Isi tips wajib diisi.',
        ]);
        $request->user()->tipsDitulis()->create($data);

        return back()->with('sukses', 'Tips dikirim ke semua ' . ($data['untuk_peran'] === 'orangtua' ? 'orang tua' : 'mahasiswa') . '.');
    }
}
