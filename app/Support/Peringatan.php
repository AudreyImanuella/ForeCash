<?php

namespace App\Support;

use App\Models\Notifikasi;
use App\Models\Prediksi;
use App\Models\TipsKeuangan;
use App\Models\User;
use App\Services\Forecast;
use Carbon\Carbon;

/**
 * Menyimpan hasil prediksi ke database (tabel prediksi + skenario_prediksi)
 * dan membuat notifikasi peringatan (tabel notifikasi).
 * Notifikasi dibuat otomatis oleh sistem dari data pengguna itu sendiri dan hanya terlihat oleh pengguna itu.
 */
class Peringatan
{
    /** Pengali pengeluaran harian untuk tiap skenario. */
    public const SKENARIO = ['hemat' => 0.8, 'normal' => 1.0, 'boros' => 1.2];

    /** Simpan prediksi hari ini (satu baris per hari, diperbarui kalau sudah ada) beserta 3 skenarionya. */
    public static function simpanPrediksi(User $user, array $f): Prediksi
    {
        $hari = Format::hariIni();
        $saldoBebas = max(0, $f['saldo'] - $f['rencanaDulu']);

        $prediksi = Prediksi::updateOrCreate(
            ['user_id' => $user->id, 'tanggal' => $hari],
            [
                'saldo_saat_ini' => $f['saldo'],
                'rata_pengeluaran_harian' => round($f['burn'], 2),
                'sisa_hari' => $f['runway'],
                'tanggal_habis' => $f['habis'],
                'status' => $f['status'],
                // makin banyak hari data pengeluaran (maks. 14), makin yakin
                'tingkat_keyakinan' => (int) round($f['hari'] / Forecast::HARI_BURN_MAKS * 100),
            ],
        );

        foreach (self::SKENARIO as $jenis => $kali) {
            $per = round($f['burn'] * $kali, 2);
            $sisa = $per > 0 ? (int) floor($saldoBebas / $per) : null;
            $habis = $sisa !== null ? Forecast::tambahHari($hari, $sisa) : null;

            $prediksi->skenario()->updateOrCreate(['jenis_skenario' => $jenis], [
                'pengeluaran_harian' => $per,
                'sisa_hari' => $sisa,
                'tanggal_habis' => $habis,
                'rekomendasi' => self::rekomendasi($jenis, $per, $habis),
            ]);
        }

        return $prediksi->load('skenario');
    }

    private static function rekomendasi(string $jenis, float $per, ?string $habis): string
    {
        if ($per <= 0) {
            return 'Belum ada pengeluaran yang cukup untuk dihitung.';
        }
        $tgl = Format::tgl($habis);

        return match ($jenis) {
            'hemat' => 'Kalau jajan dikurangi 20% (' . Format::rupiah($per) . '/hari), saldo cukup sampai ' . $tgl . '.',
            'normal' => 'Dengan pola sekarang (' . Format::rupiah($per) . '/hari), saldo habis ' . $tgl . '.',
            default => 'Kalau pengeluaran naik 20% (' . Format::rupiah($per) . '/hari), saldo habis ' . $tgl . '.',
        };
    }

    /** Buat notifikasi baru (tidak dobel di hari yang sama) sesuai pengaturan pengguna. */
    public static function periksa(User $user, Prediksi $p): void
    {
        // notifikasi lebih dari 30 hari dihapus supaya tidak menumpuk
        $user->notifikasi()->where('created_at', '<', now()->subDays(Notifikasi::RETENSI_HARI))->delete();

        $atur = $user->pengaturanAktif();
        if (! $atur->notifikasi_aktif) {
            return;
        }
        $hari = Format::hariIni();

        // 1. prediksi: status otomatis Waspada/Kritis, atau saldo di bawah saldo darurat pilihan pengguna
        $alasan = match (true) {
            $p->status === 'kritis' => 'Status keuanganmu Kritis.',
            $p->status === 'waspada' => 'Status keuanganmu Waspada.',
            (float) $atur->saldo_minimum > 0 && (float) $p->saldo_saat_ini < (float) $atur->saldo_minimum => 'Saldo di bawah saldo daruratmu ' . Format::rupiah($atur->saldo_minimum) . '.',
            default => null,
        };
        if ($alasan) {
            self::kirim($user, 'prediksi', $alasan . ' Cek halaman Prediksi.', ['prediksi_id' => $p->id], $hari);
        }

        // 2. anggaran: pengeluaran kategori bulan ini melewati batas
        $awalBulan = Carbon::parse($hari)->startOfMonth()->toDateString();
        $terpakai = $user->transactions()->where('jenis', 'pengeluaran')->whereBetween('tanggal', [$awalBulan, $hari])
            ->selectRaw('category_id, SUM(nominal) AS total')->groupBy('category_id')->pluck('total', 'category_id');
        foreach ($user->anggaran()->with('category')->get() as $a) {
            if ((float) ($terpakai[$a->category_id] ?? 0) > (float) $a->batas) {
                self::kirim($user, 'anggaran', 'Pengeluaran ' . ($a->category?->nama ?? 'kategori') . ' bulan ini sudah melewati anggaran ' . Format::rupiah($a->batas) . '.',
                    ['anggaran_id' => $a->id], $awalBulan);
            }
        }

        // 3. utang: jatuh tempo dalam beberapa hari ke depan (atau sudah lewat)
        $batasTempo = Forecast::tambahHari($hari, $atur->interval_pengingat_utang);
        $utang = $user->debts()->where('arah', 'utang')->where('status', 'belum')
            ->whereNotNull('jatuh_tempo')->where('jatuh_tempo', '<=', $batasTempo)->get();
        foreach ($utang as $d) {
            self::kirim($user, 'utang', 'Utang ke ' . $d->nama_teman . ' ' . Format::rupiah($d->nominal) . ' jatuh tempo ' . Format::tgl($d->jatuh_tempo) . '.',
                ['debt_id' => $d->id], $hari);
        }

        // 4. tips keuangan baru dari admin untuk peran pengguna ini (sekali per tips)
        $tips = TipsKeuangan::where('untuk_peran', $user->role)
            ->where('created_at', '>=', max($user->created_at, now()->subDays(Notifikasi::RETENSI_HARI)))
            ->whereNotIn('id', $user->notifikasi()->whereNotNull('tips_id')->select('tips_id'))
            ->get();
        foreach ($tips as $t) {
            self::kirim($user, 'tips', 'Tips baru: ' . $t->judul, ['tips_id' => $t->id], null);
        }
    }

    /** $sejak: tanggal mulai pengecekan dobel (null = cukup sekali selamanya). */
    private static function kirim(User $user, string $jenis, string $pesan, array $rujukan, ?string $sejak): void
    {
        $sudah = $user->notifikasi()->where('jenis', $jenis)->where($rujukan)
            // created_at disimpan dalam UTC, jadi awal hari WIB diubah ke UTC dulu
            ->when($sejak, fn ($q) => $q->where('created_at', '>=', Carbon::parse($sejak, Format::ZONA)->utc()))->exists();
        if (! $sudah) {
            $user->notifikasi()->create(['jenis' => $jenis, 'pesan' => mb_substr($pesan, 0, 255)] + $rujukan);
        }
    }
}
