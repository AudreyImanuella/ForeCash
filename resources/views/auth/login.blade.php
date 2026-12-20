{{-- Login & Registrasi dalam satu halaman — desain baru (Nov 2026).
     Kedua form selalu ada; tab menukar form di tempat (animasi geser, tanpa memuat ulang halaman)
     dan mengganti alamat jadi /login atau /daftar. Tanpa JavaScript, tab tetap berfungsi sebagai link biasa.
     Layar pembukaan "Meet Chip." muncul sekali per sesi browser (tidak muncul kalau ada pesan/error).
     $mode = 'masuk' (route login) atau 'daftar' (route daftar). --}}
@extends('layouts.auth')

@php
    $TEKS = [
        'masuk' => ['Welcome back!', 'Masuk dulu, yuk cek uangmu.', 'Login'],
        'daftar' => ['Hi, new friend!', 'Bikin akun dulu, gratis kok.', 'Registrasi'],
    ];
@endphp

@section('judul', $TEKS[$mode][2])
@section('judul_auth', $TEKS[$mode][0])
@section('sub_auth', $TEKS[$mode][1])

@if ($mode === 'masuk' && ! $errors->any() && ! session('sukses') && ! old('email'))
    @section('pembukaan')
        <section class="ax-intro" id="axIntro" aria-label="Pembukaan" hidden>
            <span class="ax-logo"><x-logo width="46" height="46" /><span class="fb-d">ForeCash</span></span>
            <p class="ax-intro-tanya">Uang saku suka habis duluan sebelum kiriman datang? Same.</p>
            <h1 class="ax-intro-judul fb-d">Meet<br>Chip.</h1>
            <p class="ax-intro-sub">Your little money buddy. Chip bantu hitung sampai kapan uangmu cukup, and kasih heads-up sebelum terlambat.</p>
            <button type="button" class="fb-btn fb-btn-dark ax-intro-btn" id="axMulai">Let's go</button>
            <div class="ax-intro-bukit" aria-hidden="true"></div>
            <x-tupai pose="melambai-animasi" alt="Chip, maskot ForeCash, melambai" class="ax-intro-chip" loading="eager" />
        </section>
        <script>
            // tampil sekali per sesi; langsung (tanpa menunggu halaman selesai) supaya form tidak sempat berkedip
            (function () {
                var intro = document.getElementById('axIntro');
                var sudah = false;
                try { sudah = sessionStorage.getItem('fcIntro') === '1'; } catch (e) {}
                if (sudah) { intro.remove(); return; }
                intro.hidden = false;
                document.documentElement.classList.add('ax-kunci');
                document.getElementById('axMulai').addEventListener('click', function () {
                    try { sessionStorage.setItem('fcIntro', '1'); } catch (e) {}
                    intro.classList.add('is-pergi');
                    document.documentElement.classList.remove('ax-kunci');
                    setTimeout(function () { intro.remove(); document.getElementById('email')?.focus(); }, 650);
                });
            })();
        </script>
    @endsection
@endif

@section('isi')
<div class="ax-auth" data-auth data-mode="{{ $mode }}"
     data-teks='@json($TEKS)' data-url-masuk="{{ route('login') }}" data-url-daftar="{{ route('daftar') }}">
    {{-- tab Login / Registrasi (indikator gelap bergeser) --}}
    <div class="ax-tab" role="tablist">
        <a href="{{ route('login') }}" role="tab" data-tab="masuk" aria-selected="{{ $mode === 'masuk' ? 'true' : 'false' }}">Login</a>
        <a href="{{ route('daftar') }}" role="tab" data-tab="daftar" aria-selected="{{ $mode === 'daftar' ? 'true' : 'false' }}">Registrasi</a>
    </div>

    @if ($errors->any())
        <p class="ax-pesan is-error" role="alert" data-pesan="{{ $mode }}">{{ $errors->first() }}</p>
    @endif
    @if (session('sukses'))
        <p class="ax-pesan" role="status" data-pesan="{{ $mode }}">{{ session('sukses') }}</p>
    @endif

    {{-- ===== Login ===== --}}
    <form method="POST" action="{{ route('login') }}" class="ax-form ax-pane" data-pane="masuk" novalidate>
        @csrf
        <div>
            <label for="email" class="fx-label">Email</label>
            <input id="email" name="email" type="email" value="{{ $mode === 'masuk' ? old('email') : '' }}" required placeholder="nama@email.com" autocomplete="email" class="fx-input">
        </div>
        <div>
            <label for="password" class="fx-label">Kata sandi</label>
            <x-input-sandi id="password" name="password" required class="fx-input" autocomplete="current-password" />
        </div>
        <div class="ax-baris">
            <label class="ax-ingat"><input type="checkbox" name="ingat" value="1"> Remember me</label>
            <a href="{{ route('password.request') }}" class="ax-lupa">Lupa kata sandi?</a>
        </div>
        <button type="submit" class="fb-btn fb-btn-dark fx-submit">Masuk</button>
        <div class="ax-atau"><span>atau</span></div>
        <a href="{{ route('google.masuk') }}" class="ax-google">
            <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
            Masuk dengan Google
        </a>
    </form>

    {{-- ===== Registrasi ===== --}}
    <form method="POST" action="{{ route('daftar') }}" class="ax-form ax-pane" data-pane="daftar" novalidate>
        @csrf
        <div>
            <label for="role" class="fx-label">Daftar sebagai</label>
            <select id="role" name="role" class="fx-input">
                <option value="mahasiswa" @selected(old('role') !== 'orangtua')>Mahasiswa</option>
                <option value="orangtua" @selected(old('role') === 'orangtua')>Orang Tua / Wali</option>
            </select>
        </div>
        <div>
            <label for="name" class="fx-label">Nama lengkap</label>
            <input id="name" name="name" value="{{ old('name') }}" maxlength="100" placeholder="Nama lengkap" required autocomplete="name" class="fx-input">
        </div>
        <fieldset>
            <legend class="fx-label">Pilih avatar</legend>
            <div class="ax-avatar">
                @foreach (['a1' => 'Koko', 'a2' => 'Rara', 'a3' => 'Bima', 'a4' => 'Lili', 'a5' => 'Dodo', 'a6' => 'Nana'] as $id => $nama)
                    <label>
                        <input type="radio" name="avatar" value="{{ $id }}" class="sr-only" @checked(old('avatar', 'a1') === $id)>
                        <span class="ax-avatar-img"><x-avatar :id="$id" :size="44" /></span>
                        <span class="ax-avatar-nama">{{ $nama }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div>
            <label for="d-email" class="fx-label">Email</label>
            <input id="d-email" name="email" type="email" value="{{ $mode === 'daftar' ? old('email') : '' }}" required placeholder="nama@email.com" autocomplete="email" class="fx-input">
        </div>
        <div>
            <label for="d-password" class="fx-label">Kata sandi <span class="fx-label-opt">(min. 8 karakter)</span></label>
            <x-input-sandi id="d-password" name="password" required minlength="8" class="fx-input" autocomplete="new-password" />
        </div>
        <button type="submit" class="fb-btn fb-btn-dark fx-submit">Buat akun</button>
        <div class="ax-atau"><span>atau</span></div>
        <a href="{{ route('google.masuk') }}" class="ax-google">
            <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
            Daftar dengan Google
        </a>
        <p class="fx-meta" style="text-align:center">Daftar dengan Google otomatis membuat akun <b>Mahasiswa</b>.</p>
    </form>
</div>

<script>
    // tukar Login <-> Registrasi di tempat: tanpa memuat ulang, posisi scroll tetap, alamat ikut berganti
    (function () {
        var box = document.querySelector('[data-auth]');
        var teks = JSON.parse(box.dataset.teks);
        var judul = document.querySelector('[data-auth-judul]');
        var sub = document.querySelector('[data-auth-sub]');
        function pindah(mode, simpan) {
            if (box.dataset.mode === mode) return;
            box.dataset.arah = mode === 'daftar' ? 'kanan' : 'kiri';
            box.dataset.mode = mode;
            box.querySelectorAll('[data-tab]').forEach(function (t) { t.setAttribute('aria-selected', t.dataset.tab === mode ? 'true' : 'false'); });
            box.querySelectorAll('[data-pesan]').forEach(function (p) { p.hidden = p.dataset.pesan !== mode; });
            judul.textContent = teks[mode][0];
            sub.textContent = teks[mode][1];
            // animasi pop judul + Chip ganti pose (tanpa gerak)
            [judul, sub].forEach(function (el) { el.classList.remove('ax-ganti'); void el.offsetWidth; el.classList.add('ax-ganti'); });
            var chip = document.querySelector('[data-auth-chip]');
            if (chip) {
chip.src = chip.src.replace(
    /(melambai-animasi|melambai-anim|melambai|senang)\.webp/,
    mode === 'daftar' ? 'senang.webp' : 'melambai-animasi.webp'
);            }
            document.title = document.title.replace(/^(Login|Registrasi)/, teks[mode][2]);
            if (simpan) history.pushState({ mode: mode }, '', mode === 'daftar' ? box.dataset.urlDaftar : box.dataset.urlMasuk);
        }
        box.querySelectorAll('[data-tab]').forEach(function (t) {
            t.addEventListener('click', function (e) { e.preventDefault(); pindah(t.dataset.tab, true); });
        });
        // cegah klik ganda: tombol dikunci setelah form dikirim (klik kedua dulu bikin "email sudah terdaftar")
        document.querySelectorAll('form.ax-pane, .ax-pane form, form.ax-form').forEach(function (f) {
            f.addEventListener('submit', function (e) {
                var b = f.querySelector('button[type="submit"]');
                if (f.dataset.terkirim) { e.preventDefault(); return; }
                f.dataset.terkirim = '1';
                if (b) { setTimeout(function () { b.disabled = true; b.textContent = 'Memproses...'; }, 0); }
            });
        });
        window.addEventListener('popstate', function () {
            pindah(location.pathname.replace(/\/$/, '').endsWith('/daftar') ? 'daftar' : 'masuk', false);
        });
    })();
</script>
@endsection
