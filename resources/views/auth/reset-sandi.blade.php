{{-- Buat kata sandi baru dari link di email. --}}
@extends('layouts.auth')

@section('judul', 'Kata Sandi Baru')
@section('judul_auth', 'Kata sandi baru')
@section('sub_auth', 'Buat kata sandi baru untuk akunmu, minimal 8 karakter.')

@section('isi')
<form method="POST" action="{{ route('password.update') }}" class="ax-form" novalidate>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    @if ($errors->any())
        <p class="ax-pesan is-error" role="alert">{{ $errors->first() }}</p>
    @endif
    <div>
        <label for="email" class="fx-label">Email</label>
        <input id="email" type="email" name="email" required value="{{ old('email', $email) }}" autocomplete="email" class="fx-input">
    </div>
    <div>
        <label for="password" class="fx-label">Kata sandi baru</label>
        <x-input-sandi id="password" name="password" required minlength="8" class="fx-input" autocomplete="new-password" />
    </div>
    <div>
        <label for="password_confirmation" class="fx-label">Ulangi kata sandi</label>
        <x-input-sandi id="password_confirmation" name="password_confirmation" required minlength="8" class="fx-input" autocomplete="new-password" />
    </div>
    <button type="submit" class="fb-btn fb-btn-dark fx-submit">Simpan kata sandi</button>
</form>
<p class="ax-kembali"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
