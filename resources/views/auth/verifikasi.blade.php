{{-- Halaman tunggu konfirmasi email (setelah daftar). --}}
@extends('layouts.auth')

@section('judul', 'Konfirmasi Email')
@section('judul_auth', 'Cek emailmu!')
@section('sub_auth', 'Chip sudah kirim link konfirmasi ke '.auth()->user()->email.'. Klik link itu untuk mulai pakai ForeCash.')

@section('isi')
@if (session('sukses'))
    <p class="ax-pesan" role="status">{{ session('sukses') }}</p>
@endif
@if ($errors->any())
    <p class="ax-pesan is-error" role="alert">{{ $errors->first() }}</p>
@endif
<p class="fx-meta">Belum masuk? Cek folder spam, atau kirim ulang linknya. Link berlaku 60 menit.</p>
<form method="POST" action="{{ route('verification.send') }}" class="ax-form">
    @csrf
    <button type="submit" class="fb-btn fb-btn-dark fx-submit">Kirim ulang link konfirmasi</button>
</form>
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <p class="ax-kembali"><button type="submit" style="background:none;border:0;font:inherit;font-weight:700;text-decoration:underline;cursor:pointer;color:inherit">Salah email? Keluar dan daftar ulang</button></p>
</form>
@endsection
