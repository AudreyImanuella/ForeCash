php -v{{-- Akun (port dari app/(app)/akun/page.tsx + components/FormAkun.tsx versi Next.js).
     Bisa dibuka semua peran; bagian kode hubung hanya untuk mahasiswa. --}}
@extends('layouts.app')
@use('App\Http\Controllers\AkunController')

@section('judul', 'Akun')
@section('judul_halaman', 'Akun')

@section('isi')
    <div><p class="text-xs text-slate-500">Kelola profil, kata sandi, dan akses orang tua.</p></div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="space-y-6">
            <form method="POST" action="{{ route('akun.profil') }}" class="hs-card p-6 space-y-3">
                @csrf
                @method('PUT')
                <h4 class="text-sm font-black border-b pb-2">Profil</h4>
                @if ($errors->profil->any())
                    <p class="fc-flash is-error" role="alert">{{ $errors->profil->first() }}</p>
                @endif
                <div>
                    <label for="an" class="text-xs font-bold">Nama</label>
                    <input id="an" name="name" value="{{ old('name', $user->name) }}" required maxlength="100" class="w-full px-3 py-2 text-xs border">
                </div>
                <div>
                    <label for="ae" class="text-xs font-bold">Email</label>
                    <input id="ae" type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3 py-2 text-xs border">
                </div>
                <div>
                    <p class="text-xs font-bold mb-1">Avatar</p>
                    <div class="grid grid-cols-6 gap-2">
                        @foreach (AkunController::AVATAR as $id => $nama)
                            <label class="cursor-pointer text-center">
                                <input type="radio" name="avatar" value="{{ $id }}" class="sr-only peer" @checked(old('avatar', $user->avatar) === $id)>
                                <span class="block rounded-2xl border-2 p-1.5 transition-all border-transparent bg-slate-50 peer-checked:border-hsOrange peer-checked:bg-orange-50! peer-focus-visible:outline-3 peer-focus-visible:outline-hsBlue">
                                    <x-avatar :id="$id" :size="44" />
                                </span>
                                <span class="text-[10px] font-bold text-slate-500">{{ $nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <p class="text-[11px] text-slate-500">Peran: <b>{{ ['mahasiswa' => 'Mahasiswa', 'orangtua' => 'Orang Tua', 'admin' => 'Admin'][$user->role] ?? $user->role }}</b></p>
                <button type="submit" class="hs-btn bg-hsBlue text-white w-full py-2 text-xs">Simpan Profil</button>
            </form>

            <form method="POST" action="{{ route('akun.password') }}" class="hs-card p-6 space-y-3">
                @csrf
                @method('PUT')
                <h4 class="text-sm font-black border-b pb-2">Ganti Kata Sandi</h4>
                @if ($errors->sandi->any())
                    <p class="fc-flash is-error" role="alert">{{ $errors->sandi->first() }}</p>
                @endif
                <div>
                    <label for="lama" class="text-xs font-bold">Kata sandi lama</label>
                    <x-input-sandi id="lama" name="lama" required autocomplete="current-password" />
                </div>
                <div>
                    <label for="baru" class="text-xs font-bold">Kata sandi baru <span class="font-normal text-slate-400">(min. 8 karakter)</span></label>
                    <x-input-sandi id="baru" name="baru" required minlength="8" autocomplete="new-password" />
                </div>
                <button type="submit" class="hs-btn bg-slate-800 text-white w-full py-2 text-xs">Ganti</button>
            </form>

            @if ($pengaturan)
                <form method="POST" action="{{ route('akun.pengaturan') }}" class="hs-card p-6 space-y-3">
                    @csrf
                    @method('PUT')
                    <h4 class="text-sm font-black border-b pb-2">Pengaturan Notifikasi</h4>
                    <p class="text-[11px] text-slate-500">Prediksi dan status Aman/Waspada/Kritis dihitung otomatis. Di sini kamu hanya mengatur kapan diingatkan.</p>
                    @if ($errors->pengaturan->any())
                        <p class="fc-flash is-error" role="alert">{{ $errors->pengaturan->first() }}</p>
                    @endif
                    <label class="flex items-center gap-2 text-xs font-bold">
                        <input type="checkbox" name="notifikasi_aktif" value="1" @checked(old('notifikasi_aktif', $pengaturan->notifikasi_aktif))> Kirim notifikasi peringatan
                    </label>
                    <div>
                        <label for="ps" class="text-xs font-bold">Saldo darurat <span class="font-normal text-slate-400">(opsional, 0 = tidak dipakai)</span></label>
                        <input id="ps" name="saldo_minimum" inputmode="numeric" value="{{ old('saldo_minimum', (int) $pengaturan->saldo_minimum) }}" class="w-full px-3 py-2 text-xs border">
                    </div>
                    <div>
                        <label for="pu" class="text-xs font-bold">Ingatkan utang H-berapa sebelum jatuh tempo</label>
                        <input id="pu" type="number" name="interval_pengingat_utang" min="0" max="30" value="{{ old('interval_pengingat_utang', $pengaturan->interval_pengingat_utang) }}" class="w-full px-3 py-2 text-xs border">
                    </div>
                    <button type="submit" class="hs-btn bg-hsBlue text-white w-full py-2 text-xs">Simpan</button>
                </form>
            @endif

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="hs-btn bg-hsRed text-white w-full py-2.5 text-xs"><x-ikon nama="log-out" :size="14" /> Keluar Akun</button>
            </form>
        </div>

        <div class="lg:col-span-2 space-y-6">
            @if ($user->isMahasiswa())
                <div class="hs-card p-6 space-y-3">
                    <h4 class="text-sm font-black border-b pb-2"><x-ikon nama="link" :size="15" class="inline -mt-0.5 text-hsPurple" /> Hubungkan dengan Orang Tua</h4>
                    <p class="text-xs text-slate-600">Bagikan kode ini ke orang tua. Setelah memasukkan kode di akunnya, orang tua dapat melihat ringkasan keuanganmu tanpa bisa mengubah data.</p>
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-2xl font-black tracking-[.3em] bg-purple-50 text-hsPurple px-4 py-2 rounded-2xl">{{ $user->kode_hubung ?? '-' }}</span>
                        <form method="POST" action="{{ route('akun.kode') }}" data-konfirmasi="Buat kode baru? Kode lama tidak berlaku lagi.">
                            @csrf
                            <button type="submit" class="hs-btn bg-slate-200 px-3 py-2 text-xs">Buat kode baru</button>
                        </form>
                    </div>
                    @forelse ($ortu as $o)
                        <form method="POST" action="{{ route('akun.cabut', $o) }}" class="flex justify-between items-center gap-2 bg-slate-50 rounded-2xl px-4 py-2"
                              data-konfirmasi="Cabut akses {{ $o->name }}?">
                            @csrf
                            @method('DELETE')
                            <span class="text-xs min-w-0"><b>{{ $o->name }}</b> · {{ $o->email }}</span>
                            <button type="submit" class="text-xs font-bold text-hsRed shrink-0">Cabut akses</button>
                        </form>
                    @empty
                        <p class="text-[11px] text-slate-500">Belum ada orang tua yang terhubung.</p>
                    @endforelse
                </div>
            @endif

            <div class="hs-card p-6 space-y-3 text-xs">
                <h4 class="text-sm font-black border-b pb-2">Bantuan &amp; FAQ</h4>
                {{-- FAQ model akordeon: klik pertanyaan untuk membuka jawabannya --}}
                @foreach (AkunController::FAQ as $no => [$tanya, $jawab])
                    <details class="faq-item" @if ($no === 0) open @endif>
                        <summary>{{ $tanya }}</summary>
                        <p>{{ $jawab }}</p>
                    </details>
                @endforeach
                <style>
                    .faq-item { background: #FFF6D6; border-radius: 16px; padding: 0; overflow: hidden; }
                    .faq-item summary { list-style: none; cursor: pointer; padding: 14px 44px 14px 16px; font-weight: 700; font-size: 14px; position: relative; }
                    .faq-item summary::-webkit-details-marker { display: none; }
                    .faq-item summary::after { content: "+"; position: absolute; right: 16px; top: 50%; transform: translateY(-50%); font-size: 20px; font-weight: 700; transition: transform .2s; }
                    .faq-item[open] summary::after { transform: translateY(-50%) rotate(45deg); }
                    .faq-item summary:hover { background: #FCEFC0; }
                    .faq-item summary:focus-visible { outline: 3px solid #F7BF45; outline-offset: -3px; }
                    .faq-item p { margin: 0; padding: 0 16px 14px; font-size: 14px; line-height: 1.55; color: #4A4D5E; }
                </style>
            </div>
        </div>
    </div>
@endsection
