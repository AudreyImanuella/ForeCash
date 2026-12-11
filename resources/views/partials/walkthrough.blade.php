{{-- Interactive walkthrough (tur pengenalan) di Beranda, khusus mahasiswa.
     Muncul otomatis sekali per akun per browser (localStorage), atau kapan saja lewat /beranda?tur=1.
     Tiap langkah menyorot satu elemen (spotlight) + kartu penjelasan bersama Chip.
     Elemen yang tidak terlihat (mis. menu sidebar di HP) dilewati / diganti alternatifnya. --}}
@php
    $r = fn (string $rute) => Route::has($rute) ? route($rute) : '#tidak-ada';
    $LANGKAH = [
        ['', 'Hai, aku Chip! 👋', 'Aku temani keliling ForeCash sebentar, cuma 1 menit. Siap?', 'melambai'],
        ['.fb-stats', 'Ringkasan uangmu', 'Total saldo, pengeluaran per hari, dan utang-piutang dengan teman ada di sini.', 'koin'],
        ['.fb-chips', 'Level & streak', 'Catat transaksi tiap hari untuk naik level dan jaga streak-mu tetap menyala.', 'bangga'],
        ['.fc-nav a[href="' . $r('transaksi.index') . '"], .fc-tabbar a[href="' . $r('transaksi.index') . '"]', 'Catat transaksi', 'Tambah pemasukan dan pengeluaran di sini. Bisa juga scan struk!', 'senang'],
        ['.fc-nav a[href="' . $r('utang.index') . '"], .fc-tabbar a[href="' . $r('utang.index') . '"]', 'Utang & patungan', 'Split bill bareng teman dan pantau siapa yang belum bayar.', 'senang'],
        ['.fc-nav a[href="' . $r('prediksi') . '"], [data-buka-laci]', 'Prediksi saldo', 'Chip hitung kapan uangmu habis, jadi kamu dapat peringatan sebelum terlambat.', 'cemas'],
        ['[data-lonceng]', 'Notifikasi', 'Peringatan saldo dan tagihan dari teman muncul di lonceng ini.', 'senang'],
        ['#fcBotBtn', 'Tanya Asisten', 'Bingung? Klik aku kapan saja untuk tanya soal keuanganmu.', 'senang'],
        ['', 'Selesai! 🎉', 'Kamu siap pakai ForeCash. Mulai dengan catat transaksi pertamamu, ya.', 'bangga'],
    ];
@endphp
<div class="wt" id="fcTur" hidden data-user="{{ auth()->id() }}" data-maskot="{{ asset('images/maskot') }}" data-langkah='@json($LANGKAH)'>
    <div class="wt-sorot" aria-hidden="true"></div>
    <div class="wt-kartu" role="dialog" aria-modal="true" aria-labelledby="wtJudul">
        <img class="wt-chip" alt="" width="84" height="84">
        <div class="wt-teks">
            <p class="wt-no"></p>
            <h2 class="wt-judul" id="wtJudul"></h2>
            <p class="wt-isi"></p>
        </div>
        <div class="wt-titik" aria-hidden="true"></div>
        <div class="wt-aksi">
            <button type="button" class="wt-lewati" data-wt="lewati">Lewati</button>
            <span>
                <button type="button" class="wt-btn wt-btn-2" data-wt="kembali">Kembali</button>
                <button type="button" class="wt-btn" data-wt="lanjut">Lanjut</button>
            </span>
        </div>
    </div>
</div>

<style>
    .wt { position: fixed; inset: 0; z-index: 200; }
    .wt[hidden] { display: none; }
    .wt-sorot { position: fixed; border-radius: 18px; pointer-events: none;
        box-shadow: 0 0 0 4px #FFEF5A, 0 0 0 9999px rgba(30, 33, 50, .62);
        transition: all .45s cubic-bezier(.3, 1.2, .4, 1); }
    .wt-sorot.is-tengah { left: 50% !important; top: 50% !important; width: 0 !important; height: 0 !important; box-shadow: 0 0 0 9999px rgba(30, 33, 50, .62); }
    .wt-kartu { position: fixed; width: min(340px, calc(100vw - 24px)); background: #fff; color: #2B2F42; border-radius: 22px;
        padding: 18px 18px 14px; box-shadow: 0 18px 40px rgba(0, 0, 0, .25); transition: left .45s cubic-bezier(.3, 1.2, .4, 1), top .45s cubic-bezier(.3, 1.2, .4, 1); }
    .wt-kartu.is-ganti .wt-teks, .wt-kartu.is-ganti .wt-chip { animation: wtPop .4s cubic-bezier(.3, 1.4, .5, 1); }
    .wt-chip { position: absolute; top: -58px; right: 12px; width: 84px; height: 84px; object-fit: contain; filter: drop-shadow(0 6px 8px rgba(0,0,0,.15)); }
    .wt-no { margin: 0; font-size: 12px; font-weight: 700; color: #9A8F7A; letter-spacing: .04em; text-transform: uppercase; }
    .wt-judul { margin: 4px 0 6px; font-size: 20px; font-weight: 800; padding-right: 70px; }
    .wt-isi { margin: 0; font-size: 15px; line-height: 1.5; }
    .wt-titik { display: flex; gap: 6px; margin: 14px 0 12px; }
    .wt-titik i { width: 8px; height: 8px; border-radius: 99px; background: #E8E1D3; transition: all .3s; }
    .wt-titik i.is-aktif { width: 22px; background: #2B2F42; }
    .wt-aksi { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
    .wt-lewati { background: none; border: 0; color: #9A8F7A; font-weight: 700; cursor: pointer; padding: 8px 4px; }
    .wt-btn { border: 0; border-radius: 12px; padding: 10px 16px; font-weight: 700; background: #2B2F42; color: #fff; cursor: pointer; }
    .wt-btn-2 { background: #F4EEE4; color: #2B2F42; }
    .wt-btn:focus-visible, .wt-lewati:focus-visible { outline: 3px solid #FFC83D; outline-offset: 2px; }
    @keyframes wtPop { from { opacity: 0; transform: translateY(8px) scale(.96); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) { .wt-sorot, .wt-kartu { transition: none; } .wt-kartu.is-ganti * { animation: none !important; } }
</style>

<script>
(function () {
    var tur = document.getElementById('fcTur');
    if (!tur) return;
    var KUNCI = 'fcTur-' + tur.dataset.user;
    var paksa = new URLSearchParams(location.search).get('tur') === '1';
    var sudah = false;
    try { sudah = localStorage.getItem(KUNCI) === 'selesai'; } catch (e) {}
    if (sudah && !paksa) { tur.remove(); return; }

    var LANGKAH = JSON.parse(tur.dataset.langkah);
    var sorot = tur.querySelector('.wt-sorot'), kartu = tur.querySelector('.wt-kartu');
    var chip = tur.querySelector('.wt-chip'), titik = tur.querySelector('.wt-titik');
    var btnLanjut = tur.querySelector('[data-wt="lanjut"]'), btnKembali = tur.querySelector('[data-wt="kembali"]');
    var i = 0, target = null;

    function terlihat(el) { var r = el.getBoundingClientRect(); return r.width > 0 && r.height > 0 && getComputedStyle(el).visibility !== 'hidden'; }
    function cari(sel) {
        if (!sel) return null;
        var semua = document.querySelectorAll(sel);
        for (var k = 0; k < semua.length; k++) if (terlihat(semua[k])) return semua[k];
        return undefined; // ada selector tapi tidak ketemu -> lewati
    }
    LANGKAH = LANGKAH.filter(function (l) { return cari(l[0]) !== undefined; });
    LANGKAH.forEach(function () { titik.appendChild(document.createElement('i')); });

    function atur() {
        var M = 10, w = kartu.offsetWidth, h = kartu.offsetHeight, vw = innerWidth, vh = innerHeight, x, y;
        if (!target) {
            sorot.classList.add('is-tengah');
            x = (vw - w) / 2; y = (vh - h) / 2 + 30;
        } else {
            sorot.classList.remove('is-tengah');
            var r = target.getBoundingClientRect(), p = 8;
            sorot.style.left = (r.left - p) + 'px'; sorot.style.top = (r.top - p) + 'px';
            sorot.style.width = (r.width + p * 2) + 'px'; sorot.style.height = (r.height + p * 2) + 'px';
            // kartu: di bawah target, kalau tidak muat di atas, kalau tidak muat di samping
            if (r.bottom + 70 + h < vh) { y = r.bottom + 70; x = r.left + r.width / 2 - w / 2; }
            else if (r.top - h - 24 > 60) { y = r.top - h - 24; x = r.left + r.width / 2 - w / 2; }
            else { y = Math.max(70, Math.min(r.top, vh - h - M)); x = r.right + 24 + w < vw ? r.right + 24 : r.left - w - 24; }
        }
        kartu.style.left = Math.max(M, Math.min(x, vw - w - M)) + 'px';
        kartu.style.top = Math.max(70, Math.min(y, vh - h - M)) + 'px';
    }

    function tampil(n) {
        i = n;
        var l = LANGKAH[i];
        target = cari(l[0]) || null;
        if (target) target.scrollIntoView({ block: 'center', behavior: 'smooth' });
        chip.src = tur.dataset.maskot + '/' + l[3] + '.webp';
        tur.querySelector('.wt-no').textContent = 'Langkah ' + (i + 1) + ' dari ' + LANGKAH.length;
        tur.querySelector('.wt-judul').textContent = l[1];
        tur.querySelector('.wt-isi').textContent = l[2];
        titik.querySelectorAll('i').forEach(function (t, k) { t.classList.toggle('is-aktif', k === i); });
        btnKembali.hidden = i === 0;
        btnLanjut.textContent = i === 0 ? 'Mulai tur' : (i === LANGKAH.length - 1 ? 'Siap!' : 'Lanjut');
        tur.querySelector('[data-wt="lewati"]').style.visibility = i === LANGKAH.length - 1 ? 'hidden' : 'visible';
        kartu.classList.remove('is-ganti'); void kartu.offsetWidth; kartu.classList.add('is-ganti');
        atur(); setTimeout(atur, 400); // posisi ulang setelah scroll halus selesai
        btnLanjut.focus();
    }

    function selesai() {
        try { localStorage.setItem(KUNCI, 'selesai'); } catch (e) {}
        tur.remove();
        removeEventListener('resize', atur); removeEventListener('scroll', atur, true);
        if (paksa) history.replaceState(null, '', location.pathname);
    }

    btnLanjut.addEventListener('click', function () { i < LANGKAH.length - 1 ? tampil(i + 1) : selesai(); });
    btnKembali.addEventListener('click', function () { if (i > 0) tampil(i - 1); });
    tur.querySelector('[data-wt="lewati"]').addEventListener('click', selesai);
    document.addEventListener('keydown', function (e) {
        if (!document.body.contains(tur)) return;
        if (e.key === 'Escape') selesai();
        if (e.key === 'ArrowRight') btnLanjut.click();
        if (e.key === 'ArrowLeft') btnKembali.click();
    });
    addEventListener('resize', atur); addEventListener('scroll', atur, true);

    // mulai setelah halaman (dan splash/animasi) selesai dimuat
    function mulai() { tur.hidden = false; tampil(0); }
    document.readyState === 'complete' ? setTimeout(mulai, 500) : addEventListener('load', function () { setTimeout(mulai, 500); });
})();
</script>
