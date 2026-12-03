<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Debt;
use App\Models\User;
use App\Services\Gemini;
use App\Support\Format;
use App\Support\Saldo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Utang & Patungan (port dari app/(app)/utang versi Next.js).
 * Fungsi database Supabase (kirim_tagihan, sinkron_lunas, tambah_teman, ...) dipindah ke method di sini.
 */
class UtangController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $belum = $user->debts()->where('status', 'belum')
            ->orderByRaw('jatuh_tempo IS NULL')->orderBy('jatuh_tempo')->orderByDesc('created_at')
            ->get();
        $riwayat = $user->debts()->where('status', 'lunas')->orderByDesc('updated_at')->limit(10)->get();
        $pelunasan = $user->debts()->where('perlu_dicatat', true)->get();
        $wallets = $user->wallets()->orderBy('id')->get(['id', 'nama']);
        $teman = $user->teman()->orderBy('name')->get(['users.id', 'users.name', 'users.avatar']);

        return view('utang.index', compact('user', 'belum', 'riwayat', 'pelunasan', 'wallets', 'teman'));
    }

    /** Catat satu utang/piutang. Kalau dipilih teman ForeCash, tagihannya dikirim ke akun teman. */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['nominal' => Format::bacaNominal($request->input('nominal'))]);
        $data = $request->validateWithBag('catat', [
            'teman_fc' => ['nullable', 'integer'],
            'nama_teman' => ['nullable', 'required_without:teman_fc', 'string', 'max:100'],
            'keterangan' => ['required', 'string', 'max:150'],
            'nominal' => ['numeric', 'gt:0', 'max:999999999999'],
            'arah' => ['required', Rule::in(['piutang', 'utang'])],
            'jatuh_tempo' => ['nullable', 'date_format:Y-m-d'],
        ], $this->pesan());

        if (! empty($data['teman_fc'])) {
            if ($data['arah'] !== 'piutang') {
                return back()->withInput()->withErrors(['arah' => 'Untuk teman ForeCash, catat "dia utang ke saya". Utangmu ke dia dicatat oleh temanmu.'], 'catat');
            }
            $dia = $this->temanSaya($user, (int) $data['teman_fc']);
            if (! $dia) {
                return back()->withInput()->withErrors(['teman_fc' => 'Kalian belum berteman di ForeCash.'], 'catat');
            }
            $this->kirimTagihan($user, $dia, $data['keterangan'], (float) $data['nominal'], $data['jatuh_tempo'] ?? null);

            return back()->with('sukses', 'Tagihan terkirim ke akun ' . $dia->name . '.');
        }

        $user->debts()->create([
            'nama_teman' => trim($data['nama_teman']),
            'keterangan' => trim($data['keterangan']),
            'nominal' => $data['nominal'],
            'arah' => $data['arah'],
            'jatuh_tempo' => $data['jatuh_tempo'] ?? null,
        ]);

        return back()->with('sukses', 'Catatan disimpan.');
    }

    /** Split bill: bagi total rata. Teman ForeCash dikirimi tagihan, teman lain dicatat sebagai piutang biasa. */
    public function split(Request $request): RedirectResponse
    {
        $user = $request->user();
        $perItem = $request->input('metode') === 'per_item';
        $request->merge([
            'total' => $perItem ? 1 : Format::bacaNominal($request->input('total')),
            'biaya' => Format::bacaNominal($request->input('biaya')) ?: 0,
            'diskon' => Format::bacaNominal($request->input('diskon')) ?: 0,
            // mode "bagi rata" mengabaikan daftar item
            'items' => collect($perItem ? $request->input('items', []) : [])->filter(fn ($i) => is_array($i) && trim($i['nama'] ?? '') !== '')
                ->map(fn ($i) => ['harga' => Format::bacaNominal($i['harga'] ?? '')] + $i)->values()->all(),
        ]);
        $data = $request->validateWithBag('split', [
            'metode' => ['nullable', Rule::in(['rata', 'per_item'])],
            'judul' => ['nullable', 'string', 'max:150'],
            'total' => ['numeric', 'gt:0', 'max:999999999999'],
            'teman' => ['nullable', 'string', 'max:1000'],
            'teman_fc' => ['nullable', 'array'],
            'teman_fc.*' => ['integer'],
            'termasuk_saya' => ['nullable'],
            'jatuh_tempo' => ['nullable', 'date_format:Y-m-d'],
            'biaya' => ['numeric', 'min:0', 'max:999999999999'],
            'diskon' => ['numeric', 'min:0', 'max:999999999999'],
            'items' => [Rule::requiredIf($perItem), 'array', 'max:50'],
            'items.*.nama' => ['required', 'string', 'max:100'],
            'items.*.harga' => ['numeric', 'gt:0', 'max:999999999999'],
            'items.*.jumlah' => ['nullable', 'integer', 'min:1', 'max:99'],
            'items.*.orang' => ['required', 'array', 'min:1'],
            'items.*.orang.*' => ['string', 'max:110'],
        ], [
            'total.gt' => 'Isi total tagihan.',
            'items.required' => 'Tambahkan minimal satu item.',
            'items.*.harga.gt' => 'Isi harga setiap item.',
            'items.*.harga.numeric' => 'Isi harga setiap item.',
            'items.*.orang.required' => 'Centang siapa yang makan di setiap item.',
        ] + $this->pesan());

        $judul = trim($data['judul'] ?? '') ?: 'Split bill';
        $namaLain = array_values(array_unique(self::daftarTeman($data['teman'] ?? '')));
        $temanFc = collect($data['teman_fc'] ?? [])->unique()
            ->map(fn ($id) => $this->temanSaya($user, (int) $id))->filter()->values();
        $jumlah = count($namaLain) + $temanFc->count();
        if ($jumlah === 0) {
            return back()->withInput()->withErrors(['teman' => 'Pilih minimal satu teman.'], 'split');
        }
        $tempo = $data['jatuh_tempo'] ?? null;

        // daftar orang: kunci "saya", "fc:<id user>", "nm:<nama>"
        $orang = ['saya' => ['nama' => $user->name, 'user' => $user]];
        foreach ($temanFc as $dia) {
            $orang['fc:' . $dia->id] = ['nama' => $dia->name, 'user' => $dia];
        }
        foreach ($namaLain as $nama) {
            $orang['nm:' . $nama] = ['nama' => $nama, 'user' => null];
        }

        if ($perItem) {
            $hasil = self::hitungPerItem($data['items'], array_keys($orang), (float) $data['biaya'], (float) $data['diskon']);
            if (is_string($hasil)) {
                return back()->withInput()->withErrors(['items' => $hasil], 'split');
            }
            foreach (array_keys($orang) as $k) {
                if ($k !== 'saya' && ! isset($hasil['bagian'][$k])) {
                    return back()->withInput()->withErrors(['items' => $orang[$k]['nama'] . ' belum dicentang di item mana pun.'], 'split');
                }
            }
            $total = $hasil['total'];
            $bagian = $hasil['bagian'];
        } else {
            $total = (float) $data['total'];
            $per = self::bagianSplit($total, $jumlah, $request->boolean('termasuk_saya'));
            $bagian = array_fill_keys(array_diff(array_keys($orang), ['saya']), $per);
        }

        DB::transaction(function () use ($user, $orang, $bagian, $judul, $total, $tempo, $data, $perItem, $request) {
            // satu split bill (tabel split_bill), tiap orang jadi peserta (tabel peserta_split)
            $bill = $user->splitBill()->create([
                'judul' => $judul, 'total_tagihan' => $total,
                'biaya_tambahan' => $perItem ? $data['biaya'] : 0, 'diskon' => $perItem ? $data['diskon'] : 0,
                'metode_bagi' => $perItem ? 'per_item' : 'rata',
                'termasuk_pembuat' => $perItem ? isset($bagian['saya']) : $request->boolean('termasuk_saya'),
                'tanggal_tagihan' => Format::hariIni(), 'jatuh_tempo' => $tempo,
            ]);

            $pesertaId = [];
            foreach ($bagian as $kunci => $nominal) {
                $o = $orang[$kunci];
                $peserta = $bill->peserta()->create([
                    'user_id' => $o['user']?->id, 'nama_peserta' => mb_substr($o['nama'], 0, 100), 'nominal_bagian' => $nominal,
                    // bagian pembuat sendiri tidak ditagih, langsung dianggap lunas
                    'status_bayar' => $kunci === 'saya' ? 'lunas' : 'belum',
                ]);
                $pesertaId[$kunci] = $peserta->id;
            }

            // item & siapa yang makan (tabel item_split + item_split_peserta)
            $makan = [];
            foreach ($perItem ? $data['items'] : [] as $i) {
                $item = $bill->items()->create(['nama_item' => trim($i['nama']), 'harga' => $i['harga'], 'jumlah' => (int) ($i['jumlah'] ?? 1) ?: 1]);
                $kunciItem = array_values(array_unique($i['orang']));
                $item->peserta()->attach(array_map(fn ($k) => $pesertaId[$k], $kunciItem));
                foreach ($kunciItem as $k) {
                    $makan[$k][] = trim($i['nama']);
                }
            }

            foreach ($bagian as $kunci => $nominal) {
                if ($kunci === 'saya') {
                    continue;
                }
                $ket = $perItem ? $judul . ' (' . implode(', ', $makan[$kunci]) . ')' : $judul;
                if ($orang[$kunci]['user']) {
                    $this->kirimTagihan($user, $orang[$kunci]['user'], 'Split bill: ' . $ket, $nominal, $tempo, $pesertaId[$kunci]);
                } else {
                    $user->debts()->create([
                        'nama_teman' => $orang[$kunci]['nama'], 'keterangan' => mb_substr($ket, 0, 150), 'nominal' => $nominal,
                        'arah' => 'piutang', 'jatuh_tempo' => $tempo, 'peserta_split_id' => $pesertaId[$kunci],
                    ]);
                }
            }
        });

        $fc = $temanFc->count();
        $kirim = $fc ? " {$fc} tagihan terkirim ke akun teman ForeCash." : '';
        $ringkas = $perItem
            ? collect($bagian)->except('saya')->map(fn ($n, $k) => \Illuminate\Support\Str::before($orang[$k]['nama'], ' ') . ' ' . Format::rupiah($n))->implode(', ')
            : Format::rupiah(reset($bagian)) . ' per orang';

        return back()->with('sukses', "Split bill dibuat: {$ringkas}. {$jumlah} piutang tercatat.{$kirim}");
    }

    /**
     * Scan struk untuk split bill per item: foto dibaca Gemini jadi daftar item.
     * Hasil hanya MENGISI form; pengguna mencentang siapa yang makan lalu menekan "Bagi tagihan".
     * Kalau AI tidak bisa dipakai, browser memakai cadangan tesseract.js (struk-parser.js).
     */
    public function scanStruk(Request $request): JsonResponse
    {
        $request->validate(['foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096']);
        if (! Gemini::aktif()) {
            return response()->json(['ok' => false, 'alasan' => 'ai-nonaktif']);
        }

        $instruksi = 'Ini foto struk/nota makanan atau belanja di Indonesia. Baca dan balas HANYA JSON dengan kunci: '
            . '"toko" (nama toko singkat; null kalau tidak ada), '
            . '"items" (array setiap barang/menu yang dibeli, masing-masing {"nama": nama item singkat, "jumlah": banyaknya (angka bulat), "harga": harga SATUAN dalam rupiah tanpa titik}), '
            . '"biaya" (jumlah pajak/PB1/PPN/service/ongkir/biaya layanan dalam rupiah; 0 kalau tidak ada), '
            . '"diskon" (jumlah semua diskon/potongan/promo sebagai angka positif; 0 kalau tidak ada), '
            . '"total" (GRAND TOTAL yang dibayar, bukan uang tunai atau kembalian). '
            . 'Jangan masukkan baris subtotal, pajak, diskon, tunai, atau kembalian ke dalam items. '
            . 'Kalau gambar bukan struk, balas {"items": []}.';

        $file = $request->file('foto');
        $jawab = Gemini::bacaGambar($instruksi, $file->getMimeType() ?: 'image/jpeg', base64_encode((string) file_get_contents($file->getRealPath())), 1500);
        $data = $jawab ? json_decode(preg_replace('/^```(?:json)?|```$/m', '', $jawab), true) : null;
        if (! is_array($data)) {
            return response()->json(['ok' => false, 'alasan' => 'ai-gagal']);
        }

        // rapikan & batasi hasil AI sebelum dipakai mengisi form
        $angka = fn ($v, $maks = 99999999) => is_numeric($v) && $v >= 0 && $v <= $maks ? round((float) $v) : 0;
        $items = collect(is_array($data['items'] ?? null) ? $data['items'] : [])
            ->filter(fn ($i) => is_array($i) && is_string($i['nama'] ?? null) && trim($i['nama']) !== '')
            ->map(fn ($i) => [
                'nama' => mb_substr(trim($i['nama']), 0, 100),
                'jumlah' => max(1, min(99, (int) ($i['jumlah'] ?? 1))),
                'harga' => $angka($i['harga'] ?? null),
            ])
            ->filter(fn ($i) => $i['harga'] > 0)->take(50)->values();

        return response()->json([
            'ok' => $items->isNotEmpty(),
            'alasan' => $items->isEmpty() ? 'item-tidak-terbaca' : null,
            'sumber' => 'ai',
            'toko' => is_string($data['toko'] ?? null) ? mb_substr(trim($data['toko']), 0, 80) : null,
            'items' => $items,
            'biaya' => $angka($data['biaya'] ?? 0),
            'diskon' => $angka($data['diskon'] ?? 0),
            'total' => $angka($data['total'] ?? 0) ?: null,
        ]);
    }

    /**
     * Hitung bagian tiap orang untuk split bill per item (seperti GoFood/GrabFood):
     * 1. harga item x jumlah dibagi rata ke semua orang yang dicentang di item itu;
     * 2. ongkir/pajak dikurangi diskon dibagi sesuai porsi belanja tiap orang.
     * Hasil: ['total' => total tagihan, 'bagian' => [kunci orang => nominal]] atau pesan error.
     */
    public static function hitungPerItem(array $items, array $kunciSah, float $biaya, float $diskon): array|string
    {
        $sub = [];
        foreach ($items as $i) {
            $siapa = array_values(array_unique($i['orang'] ?? []));
            if (array_diff($siapa, $kunciSah)) {
                return 'Ada orang di item yang tidak ada di daftar peserta. Muat ulang halaman lalu coba lagi.';
            }
            $harga = (float) $i['harga'] * max(1, (int) ($i['jumlah'] ?? 1));
            foreach ($siapa as $k) {
                $sub[$k] = ($sub[$k] ?? 0) + $harga / count($siapa);
            }
        }
        $totalItem = array_sum($sub);
        if ($totalItem <= 0) {
            return 'Tambahkan minimal satu item.';
        }
        if ($diskon > $totalItem + $biaya) {
            return 'Diskon lebih besar dari total belanja.';
        }
        $tambahan = $biaya - $diskon;
        $bagian = array_map(fn ($s) => round($s + $tambahan * $s / $totalItem), $sub);

        return ['total' => round($totalItem + $tambahan), 'bagian' => $bagian];
    }

    /**
     * Tandai lunas, lalu otomatis dicatat sebagai transaksi:
     * pelunasan piutang = uang masuk (pemasukan), pelunasan utang = uang keluar (pengeluaran).
     */
    public function lunas(Request $request, Debt $utang): RedirectResponse
    {
        $user = $request->user();
        $this->pastikanMilik($request, $utang);

        $error = DB::transaction(function () use ($request, $user, $utang) {
            // kunci baris supaya klik dua kali tidak mencatat transaksi dua kali
            $d = Debt::whereKey($utang->id)->lockForUpdate()->first();
            if (! $d || $d->status !== 'belum') {
                return 'Catatan tidak ditemukan atau sudah lunas.';
            }
            if ($pesan = $this->catatTransaksi($user, $d, (int) $request->input('wallet_id'))) {
                return $pesan;
            }
            $d->update(['status' => 'lunas']);

            // tagihan dengan teman ForeCash: catatan di akun teman ikut lunas, teman diminta mencatat transaksinya
            if ($d->pasangan_id) {
                Debt::whereKey($d->pasangan_id)
                    ->where('pasangan_id', $d->id)->where('user_id', $d->teman_id)->where('status', 'belum')
                    ->update(['status' => 'lunas', 'perlu_dicatat' => true]);
            }

            return null;
        });

        return $error
            ? back()->with('error', $error)
            : back()->with('sukses', 'Ditandai lunas dan dicatat sebagai ' . ($utang->arah === 'piutang' ? 'pemasukan' : 'pengeluaran') . '.');
    }

    /** Teman menandai lunas: catat transaksinya ke wallet saya, atau abaikan. */
    public function catatPelunasan(Request $request, Debt $utang): RedirectResponse
    {
        $user = $request->user();
        $this->pastikanMilik($request, $utang);

        $error = DB::transaction(function () use ($request, $user, $utang) {
            $d = Debt::whereKey($utang->id)->lockForUpdate()->first();
            if (! $d || ! $d->perlu_dicatat) {
                return 'Catatan tidak ditemukan.';
            }
            if (! $request->boolean('abaikan') && ($pesan = $this->catatTransaksi($user, $d, (int) $request->input('wallet_id')))) {
                return $pesan;
            }
            $d->update(['perlu_dicatat' => false]);

            return null;
        });

        if ($error) {
            return back()->with('error', $error);
        }

        return back()->with('sukses', $request->boolean('abaikan')
            ? 'Oke, tidak dicatat sebagai transaksi.'
            : 'Dicatat sebagai ' . ($utang->arah === 'piutang' ? 'pemasukan' : 'pengeluaran') . '.');
    }

    public function destroy(Request $request, Debt $utang): RedirectResponse
    {
        $this->pastikanMilik($request, $utang);
        $utang->delete();

        return back()->with('sukses', 'Catatan dihapus.');
    }

    // ---------- Teman ForeCash ----------

    public function tambahTeman(Request $request): RedirectResponse
    {
        $user = $request->user();
        $kode = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $request->input('kode')));
        if (strlen($kode) !== 6) {
            return back()->withErrors(['kode' => 'Kode teman terdiri dari 6 huruf/angka.'], 'teman');
        }

        $dia = User::where('kode_teman', $kode)->where('role', 'mahasiswa')->first();
        if (! $dia) {
            return back()->withErrors(['kode' => 'Kode teman tidak ditemukan.'], 'teman');
        }
        if ($dia->id === $user->id) {
            return back()->withErrors(['kode' => 'Itu kode temanmu sendiri.'], 'teman');
        }

        // pertemanan disimpan dua arah
        $user->teman()->syncWithoutDetaching([$dia->id]);
        $dia->teman()->syncWithoutDetaching([$user->id]);

        $pesan = 'Sekarang kamu berteman dengan ' . $dia->name . '.';

        // dari halaman undangan: kembali ke Utang & Patungan, bukan ke halaman undangan lagi
        return $request->boolean('dari_undangan')
            ? redirect()->route('utang.index')->with('sukses', $pesan)
            : back()->with('sukses', $pesan);
    }

    /** Halaman konfirmasi dari link undangan /teman/tambah/{kode} (dibuka lewat QR atau link yang dibagikan). */
    public function undangan(Request $request, string $kode): View
    {
        $user = $request->user();
        $kode = preg_replace('/[^A-Z0-9]/', '', strtoupper($kode));
        $dia = strlen($kode) === 6 ? User::where('kode_teman', $kode)->where('role', 'mahasiswa')->first() : null;

        $status = match (true) {
            ! $dia => 'tidak-ada',
            $dia->id === $user->id => 'diri-sendiri',
            $user->teman()->where('users.id', $dia->id)->exists() => 'sudah',
            default => 'baru',
        };

        return view('utang.undangan', compact('dia', 'kode', 'status'));
    }

    public function hapusTeman(Request $request, User $teman): RedirectResponse
    {
        $user = $request->user();
        $user->teman()->detach($teman->id);
        $teman->teman()->detach($user->id);

        return back()->with('sukses', 'Pertemanan diputus. Catatan utang yang sudah ada tetap tersimpan.');
    }

    // ---------- logika kecil (port dari lib/utang.ts) ----------

    /** "Budi, Siti , ,Bima" -> ['Budi', 'Siti', 'Bima'] */
    public static function daftarTeman(string $teks): array
    {
        return array_values(array_map(
            fn ($s) => mb_substr($s, 0, 100),
            array_filter(array_map('trim', explode(',', $teks)), fn ($s) => $s !== '')
        ));
    }

    /** Bagian per orang = round(total / jumlah orang). */
    public static function bagianSplit(float $total, int $jumlahTeman, bool $sayaIkut): float
    {
        $orang = $jumlahTeman + ($sayaIkut ? 1 : 0);

        return $orang > 0 ? round($total / $orang) : 0;
    }

    /** Link WhatsApp berisi pesan pengingat. Penerimanya dipilih sendiri di aplikasi WhatsApp. */
    public static function linkPengingatWA(string $nama, string $keterangan, float $nominal): string
    {
        $pesan = "Halo {$nama}, sekadar mengingatkan untuk {$keterangan} sebesar " . Format::rupiah($nominal) . '. Terima kasih!';

        return 'https://wa.me/?text=' . rawurlencode($pesan);
    }

    // ---------- pembantu ----------

    /** Piutang di akun saya + utang di akun teman, saling terhubung lewat pasangan_id. */
    private function kirimTagihan(User $saya, User $dia, string $keterangan, float $nominal, ?string $tempo, ?int $pesertaId = null): void
    {
        DB::transaction(function () use ($saya, $dia, $keterangan, $nominal, $tempo, $pesertaId) {
            $ket = mb_substr(trim($keterangan), 0, 150);
            $punyaSaya = $saya->debts()->create([
                'nama_teman' => $dia->name, 'keterangan' => $ket, 'nominal' => $nominal,
                'arah' => 'piutang', 'jatuh_tempo' => $tempo, 'teman_id' => $dia->id, 'peserta_split_id' => $pesertaId,
            ]);
            $punyaDia = $dia->debts()->create([
                'nama_teman' => $saya->name, 'keterangan' => $ket, 'nominal' => $nominal,
                'arah' => 'utang', 'jatuh_tempo' => $tempo, 'teman_id' => $saya->id, 'pasangan_id' => $punyaSaya->id,
                'peserta_split_id' => $pesertaId,
            ]);
            $punyaSaya->update(['pasangan_id' => $punyaDia->id]);
        });
    }

    /** Catat pelunasan sebagai transaksi di wallet terpilih. Mengembalikan pesan error atau null. */
    private function catatTransaksi(User $user, Debt $d, int $walletId): ?string
    {
        if (! $user->wallets()->whereKey($walletId)->exists()) {
            return 'Pilih wallet untuk pelunasan.';
        }
        $jenis = $d->arah === 'piutang' ? 'pemasukan' : 'pengeluaran';
        $tx = ['jenis' => $jenis, 'nominal' => (float) $d->nominal, 'wallet_id' => $walletId, 'wallet_tujuan_id' => null];

        $user->wallets()->lockForUpdate()->get();
        if ($pesan = Saldo::cek($user, $tx)) {
            return $pesan;
        }

        $kategori = Category::whereNull('user_id')->where('nama', 'Pelunasan Utang/Piutang')->where('jenis', $jenis)->value('id');
        $user->transactions()->create($tx + [
            'category_id' => $kategori,
            'keterangan' => mb_substr("Pelunasan: {$d->nama_teman} - {$d->keterangan}", 0, 150),
            'tanggal' => Format::hariIni(),
        ]);

        return null;
    }

    private function temanSaya(User $user, int $id): ?User
    {
        return $user->teman()->where('users.id', $id)->first();
    }

    private function pastikanMilik(Request $request, Debt $utang): void
    {
        abort_unless((int) $utang->user_id === (int) $request->user()->id, 404);
    }

    private function pesan(): array
    {
        return [
            'nama_teman.required_without' => 'Nama teman wajib diisi.',
            'keterangan.required' => 'Keterangan wajib diisi.',
            'nominal.gt' => 'Nominal harus lebih dari 0.',
            'nominal.max' => 'Nominal terlalu besar.',
            'total.max' => 'Total terlalu besar.',
            'jatuh_tempo.date_format' => 'Tanggal jatuh tempo tidak valid.',
        ];
    }
}
