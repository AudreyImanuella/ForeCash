{{-- Semua notifikasi pengguna (tabel notifikasi), 30 hari terakhir.
     Yang baru diberi latar oranye; yang sudah dibaca tampil pudar. Membuka halaman ini = semua ditandai dibaca. --}}
@extends('layouts.app')
@use('App\Support\Format')
@use('App\Models\Notifikasi')

@section('judul', 'Notifikasi')
@section('judul_halaman', 'Notifikasi')

@section('isi')
    <section class="fb-card" aria-label="Notifikasi">
        <div class="fb-head">
            <h3>Peringatan untukmu</h3>
        </div>
        <p class="text-xs text-slate-500" style="margin: -6px 0 12px">Notifikasi disimpan selama {{ Notifikasi::RETENSI_HARI }} hari.</p>
        @forelse ($notifikasi as $n)
            @php([$label, $ikon, $rute] = Notifikasi::JENIS[$n->jenis])
            <div class="fb-tx fc-notif-baris {{ $n->sudah_dibaca ? 'is-dibaca' : 'is-baru' }}">
                <span class="fb-tx-ic"><x-ikon :nama="$ikon" :size="18" /></span>
                <div class="min-w-0" style="flex: 1">
                    <p class="font-bold text-sm">{{ $n->pesan }}</p>
                    @if ($n->tips)
                        <p class="text-xs mt-1">{{ $n->tips->isi }}</p>
                    @endif
                    <p class="text-[11px] mt-1">{{ $label }} · {{ Format::tgl($n->created_at->timezone(Format::ZONA)) }}
                        @if (! $n->sudah_dibaca) · <b>baru</b>@endif
                        @if ($rute) · <a href="{{ route($rute) }}" class="fb-link">Buka</a>@endif
                    </p>
                </div>
            </div>
        @empty
            <x-kosong judul="Belum ada notifikasi">Peringatan saldo, anggaran, utang, dan tips baru akan muncul di sini.</x-kosong>
        @endforelse
    </section>
@endsection
