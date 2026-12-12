@extends('web.layout')

@section('judul', 'Masuk')
@section('keterangan', 'Operator lelang, kasir, pimpinan/dinas, dan administrator')

@section('isi')
    <div class="flex min-h-screen flex-col items-center justify-center bg-laut px-4 py-10">
        <div class="mb-6 flex flex-col items-center text-center">
            <img src="{{ asset('logo-putih.png') }}" alt="Logo LelangIkan.id" class="mb-3 h-20 w-20 object-contain">
            <h1 class="text-3xl font-bold tracking-tight text-white">
                LelangIkan<span class="text-laut-terang">.id</span>
            </h1>
            <p class="mt-1 text-sm text-[#D9E8F0]">Sistem Informasi Pelelangan Ikan</p>
        </div>

        <div class="w-full max-w-md rounded-lg border border-[#E4EBF1] bg-white p-6 shadow-lg sm:p-7">
            <h2 class="text-lg font-bold text-tinta">Masuk ke Dasbor TPI</h2>
            <p class="mt-1 text-xs text-tinta-redup">
                Operator lelang, kasir, pimpinan/dinas, dan administrator sistem. Petugas lapangan dan pembeli masuk melalui aplikasi mobile.
            </p>

            @if (session('sukses'))
                <div class="mt-4 rounded-md border border-emerald-200 border-l-4 border-l-[#067647] bg-[#ECFDF3] px-3.5 py-2.5 text-xs font-medium text-[#067647]">
                    {{ session('sukses') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-4 rounded-md border border-rose-200 border-l-4 border-l-[#B42318] bg-[#FEF3F2] px-3.5 py-2.5 text-xs font-medium text-[#B42318]">
                    @foreach ($errors->all() as $pesan)
                        <div>{{ $pesan }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('web.masuk') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="nama_pengguna" class="block text-sm font-medium text-tinta">Nama Pengguna</label>
                    <input id="nama_pengguna" name="nama_pengguna" value="{{ old('nama_pengguna') }}" autofocus
                           autocomplete="username" required maxlength="50" placeholder="contoh: kasir"
                           class="mt-1.5 w-full rounded-md border border-tinta-garis px-3.5 py-2.5 text-sm text-tinta placeholder-tinta-redup/70">
                </div>
                <div>
                    <label for="kata_sandi" class="block text-sm font-medium text-tinta">Kata Sandi</label>
                    <div class="relative mt-1.5">
                        <input id="kata_sandi" name="kata_sandi" type="password" required autocomplete="current-password"
                               placeholder="Masukkan kata sandi"
                               class="w-full rounded-md border border-tinta-garis py-2.5 pl-3.5 pr-24 text-sm text-tinta placeholder-tinta-redup/70">
                        <button type="button"
                                onclick="const i = document.getElementById('kata_sandi'); const show = i.type === 'password'; i.type = show ? 'text' : 'password'; this.textContent = show ? 'Sembunyikan' : 'Lihat';"
                                class="absolute inset-y-0 right-2 my-auto px-2 text-xs font-semibold text-laut hover:text-laut-tekan">
                            Lihat
                        </button>
                    </div>
                </div>
                <input type="hidden" name="perangkat" value="antarmuka-web">
                <button class="w-full rounded-md bg-laut px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-laut-tekan">
                    Masuk
                </button>
            </form>

            <div class="mt-5 flex items-center justify-center gap-4 border-t border-tinta-halus pt-4 text-xs font-medium text-tinta-redup">
                <a class="text-laut hover:underline" href="{{ route('web.papan') }}">Papan Lelang Umum</a>
                <span>&middot;</span>
                <a class="text-laut hover:underline" href="{{ route('web.portal') }}">Portal Nelayan</a>
            </div>
        </div>
    </div>
@endsection
