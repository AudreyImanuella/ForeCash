{{-- Halaman admin (baru di versi Laravel, memakai gaya kartu yang sama dengan halaman lain). --}}
@extends('layouts.app')
@use('App\Support\Format')

@section('judul', 'Admin')
@section('judul_halaman', 'Kelola Pengguna')

@section('isi')
    <section class="fc-stats" aria-label="Ringkasan">
        @foreach ([['mahasiswa', 'Mahasiswa', 'orange', 'users'], ['orangtua', 'Orang tua', 'purple', 'eye'], ['admin', 'Admin', 'blue', 'shield']] as [$peran, $label, $warna, $ikon])
            <div class="hs-card fc-stat">
                <span class="fc-tile fc-tile-{{ $warna }}"><x-ikon :nama="$ikon" :size="20" /></span>
                <div class="min-w-0"><p class="fc-stat-label">{{ $label }}</p><p class="fc-stat-value">{{ $jumlahPeran[$peran] ?? 0 }}</p></div>
            </div>
        @endforeach
        <div class="hs-card fc-stat">
            <span class="fc-tile fc-tile-green"><x-ikon nama="receipt" :size="20" /></span>
            <div class="min-w-0"><p class="fc-stat-label">Total transaksi</p><p class="fc-stat-value">{{ number_format($jumlahTransaksi, 0, ',', '.') }}</p></div>
        </div>
    </section>

    <section class="hs-card p-5" aria-label="Daftar pengguna">
        <div class="fc-section-title" style="margin-bottom: 4px"><h3 style="font-size: 19px">Pengguna</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[560px] text-left text-sm">
                <thead class="text-xs text-slate-500">
                    <tr><th class="py-2 pr-4">Nama</th><th class="py-2 pr-4">Email</th><th class="py-2 pr-4">Peran</th><th class="py-2">Terdaftar</th></tr>
                </thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr class="border-t">
                            <td class="py-2.5 pr-4">
                                <span class="flex items-center gap-2 font-bold">
                                    <span class="fc-chip-av"><x-avatar :id="$u->avatar" :size="28" /></span> {{ $u->name }}
                                </span>
                            </td>
                            <td class="py-2.5 pr-4 text-slate-500">{{ $u->emailSamaran() }}</td>
                            <td class="py-2.5 pr-4"><span class="fc-chip">{{ ['mahasiswa' => 'Mahasiswa', 'orangtua' => 'Orang tua', 'admin' => 'Admin'][$u->role] ?? $u->role }}</span></td>
                            <td class="py-2.5 text-slate-500">{{ Format::tgl($u->created_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="hs-card p-5" aria-label="Peran">
            <div class="fc-section-title" style="margin-bottom: 4px"><h3 style="font-size: 19px">Peran</h3></div>
            @foreach ($daftarPeran as $p)
                <p class="text-sm py-1.5 border-t"><b>{{ $p->nama }}</b> · <span class="text-slate-500">{{ $p->keterangan }}</span>
                    <span class="fc-chip" style="float: right">{{ $jumlahPeran[$p->nama] ?? 0 }}</span></p>
            @endforeach
            <p class="text-[11px] text-slate-500 mt-3">Admin hanya melihat data akun dan angka total. Saldo, transaksi, dan utang pengguna tidak bisa dibuka dari sini.</p>
        </section>

        <section class="hs-card p-5 space-y-3" aria-label="Tips keuangan">
            <div class="fc-section-title" style="margin-bottom: 4px"><h3 style="font-size: 19px">Tulis tips keuangan</h3></div>
            <form method="POST" action="{{ route('admin.tips') }}" class="space-y-2">
                @csrf
                @if ($errors->tips->any())<p class="fc-flash is-error" role="alert">{{ $errors->tips->first() }}</p>@endif
                <select name="untuk_peran" required class="w-full px-3 py-2 text-xs border">
                    <option value="">Untuk siapa?</option>
                    <option value="mahasiswa" @selected(old('untuk_peran') === 'mahasiswa')>Semua mahasiswa</option>
                    <option value="orangtua" @selected(old('untuk_peran') === 'orangtua')>Semua orang tua</option>
                </select>
                <input name="judul" required maxlength="150" placeholder="Judul tips" value="{{ old('judul') }}" class="w-full px-3 py-2 text-xs border">
                <textarea name="isi" required maxlength="2000" rows="3" placeholder="Isi tips (umum, tidak menyebut pengguna tertentu)" class="w-full px-3 py-2 text-xs border">{{ old('isi') }}</textarea>
                <button type="submit" class="hs-btn bg-hsBlue text-white w-full py-2 text-xs">Kirim tips</button>
            </form>
            @foreach ($tips as $t)
                <p class="text-xs py-1.5 border-t"><b>{{ $t->judul }}</b> · untuk {{ $t->untuk_peran === 'orangtua' ? 'orang tua' : 'mahasiswa' }} · <span class="text-slate-500">{{ Format::tgl($t->created_at->timezone(Format::ZONA)) }}</span></p>
            @endforeach
        </section>
    </div>
@endsection
