{{-- Minta link reset kata sandi. Link dikirim ke email; token disimpan di tabel password_reset_tokens. --}}
@extends('layouts.auth')

@section('judul', 'Lupa Kata Sandi')
@section('judul_auth', 'Lupa kata sandi?')
@section('sub_auth', 'Tenang. Masukkan email akunmu, Chip kirim link untuk membuat kata sandi baru.')

@section('isi')
@if (session('sukses'))
    <p class="ax-pesan" role="status">{{ session('sukses') }}</p>
@else
    <form method="POST" action="{{ route('password.email') }}" class="ax-form" novalidate>
        @csrf
        @if ($errors->any())
            <p class="ax-pesan is-error" role="alert">{{ $errors->first() }}</p>
        @endif
        <div>
            <label for="email" class="fx-label">Email</label>
            <input id="email" type="email" name="email" required value="{{ old('email') }}" placeholder="nama@email.com"
                   autocomplete="email" class="fx-input">
        </div>
        <button type="submit" class="fb-btn fb-btn-dark fx-submit">Kirim link reset</button>
    </form>
@endif
<p class="ax-kembali"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
