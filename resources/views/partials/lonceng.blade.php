{{-- Lonceng notifikasi di kanan atas (khusus mahasiswa).
     Badge merah = jumlah notifikasi yang belum dibaca (kolom notifikasi.sudah_dibaca = false).
     Klik lonceng: panel berisi 5 notifikasi terbaru, lalu semuanya otomatis ditandai dibaca. --}}
@php
    $notifBelum = $user->notifikasi()->where('sudah_dibaca', false)->count();
    $notifLima = $user->notifikasi()->latest()->limit(5)->get();
@endphp
<div class="fc-lonceng" data-lonceng>
    <button type="button" class="fc-lonceng-btn" data-lonceng-btn aria-expanded="false" aria-haspopup="true"
            data-url-baca="{{ route('notifikasi.baca') }}"
            aria-label="Notifikasi{{ $notifBelum ? ", {$notifBelum} belum dibaca" : '' }}">
        <x-ikon nama="bell" :size="20" :tebal="2.4" />
        @if ($notifBelum)
            <span class="fc-lonceng-badge" data-lonceng-badge>{{ $notifBelum > 9 ? '9+' : $notifBelum }}</span>
        @endif
    </button>

    <div class="fc-lonceng-panel" data-lonceng-panel hidden>
        <p class="fc-lonceng-judul">Notifikasi</p>
        @forelse ($notifLima as $n)
            @php([$label, $ikon, $rute] = \App\Models\Notifikasi::JENIS[$n->jenis])
            <a href="{{ $rute ? route($rute) : route('notifikasi') }}" class="fc-notif {{ $n->sudah_dibaca ? 'is-dibaca' : 'is-baru' }}">
                <span class="fc-notif-ic"><x-ikon :nama="$ikon" :size="16" /></span>
                <span class="min-w-0">
                    <span class="fc-notif-pesan">{{ $n->pesan }}</span>
                    <span class="fc-notif-waktu">{{ $label }} · {{ \App\Support\Format::tgl($n->created_at->timezone(\App\Support\Format::ZONA)) }}</span>
                </span>
            </a>
        @empty
            <p class="fc-notif-kosong">Belum ada notifikasi.</p>
        @endforelse
        <a href="{{ route('notifikasi') }}" class="fc-lonceng-semua">Lihat semua</a>
    </div>
</div>
