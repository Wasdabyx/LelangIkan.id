@php
    /** Menu web sesuai peran: operator lelang, kasir, pimpinan/dinas, administrator. */
    $p = auth()->user();
    $menu = [];
    if ($p) {
        if ($p->periksaKewenangan([\App\Enums\KodePeran::OPERATOR_LELANG])) {
            $menu[] = ['operator.antrean', 'Antrean Lelang', 'operator.antrean', 'ikan'];
            $menu[] = ['operator.sesi', 'Sesi Lelang', 'operator.sesi', 'jam'];
        }
        if ($p->periksaKewenangan([\App\Enums\KodePeran::KASIR])) {
            $menu[] = ['kasir.tagihan', 'Tagihan Pembeli', 'kasir.tagihan', 'tagihan'];
            $menu[] = ['kasir.settlement', 'Settlement Nelayan', 'kasir.settlement', 'kapal'];
            $menu[] = ['kasir.saldo', 'Saldo Pembeli', 'kasir.saldo', 'dompet'];
        }
        if ($p->periksaKewenangan([\App\Enums\KodePeran::PIMPINAN])) {
            $menu[] = ['pimpinan.ringkasan', 'Ringkasan Harian', 'pimpinan.ringkasan', 'grafik'];
            $menu[] = ['pimpinan.laporan', 'Laporan & Analitik', 'pimpinan.laporan', 'laporan'];
            $menu[] = ['pimpinan.penyesuaian', 'Persetujuan Saldo', 'pimpinan.penyesuaian', 'centang'];
        }
        if ($p->periksaKewenangan([\App\Enums\KodePeran::ADMINISTRATOR])) {
            $menu[] = ['admin.master', 'Data Master', 'admin.master', 'master'];
            $menu[] = ['admin.kartu', 'Kartu Nelayan', 'admin.kartu', 'qr'];
            $menu[] = ['admin.pengguna', 'Pengguna & Peran', 'admin.pengguna', 'pengguna'];
            $menu[] = ['admin.konfigurasi', 'Konfigurasi', 'admin.konfigurasi', 'atur'];
            $menu[] = ['admin.audit', 'Jejak Audit', 'admin.audit', 'audit'];
        }
        $menu[] = ['web.papan', 'Papan Lelang', 'web.papan', 'layar'];
    }

    $ikonPath = [
        'ikan'     => 'M2.5 12c2.5-4 6-6 9.5-6c3 0 5.5 1.5 7.2 3.5L22 7v10l-2.8-2.5C17.5 16.5 15 18 12 18c-3.5 0-7-2-9.5-6z M7.5 11.2v.1',
        'jam'      => 'M12 3a9 9 0 1 1 0 18a9 9 0 1 1 0-18z M12 7v5l3.5 2',
        'tagihan'  => 'M5 3h14v18l-3-2l-2 2l-2-2l-2 2l-2-2l-3 2z M8 8h8 M8 12h8 M8 16h5',
        'kapal'    => 'M3 15h18l-2.6 5H5.6z M6 15v-4h9l3 4 M9 11V7h4v4 M11 7V4',
        'dompet'   => 'M3 7h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z M3 7l12-3v3 M16 13.5h2',
        'grafik'   => 'M4 19h16 M7 16V10 M12 16V6 M17 16v-4',
        'laporan'  => 'M6 3h9l4 4v14H6z M14 3v5h5 M9 12h7 M9 16h7',
        'centang'  => 'M5 12.5l4.5 4.5L19 7.5',
        'master'   => 'M4 6h16v4H4z M4 14h16v4H4z M7 8h.01 M7 16h.01',
        'qr'       => 'M4 4h6v6H4z M14 4h6v6h-6z M4 14h6v6H4z M14 14h2v2h-2z M18 14h2 M14 18h2v2 M18 18h2v2h-2z',
        'pengguna' => 'M12 4a4 4 0 1 1 0 8a4 4 0 1 1 0-8z M4 21c0-4 3.6-6 8-6s8 2 8 6',
        'atur'     => 'M4 7h9 M17 7h3 M14 5v4 M4 17h4 M12 17h8 M9 15v4',
        'audit'    => 'M11 4a7 7 0 1 1 0 14a7 7 0 1 1 0-14z M16.2 16.2L21 21',
        'layar'    => 'M3 5h18v11H3z M8 20h8 M12 16v4',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <title>@yield('judul', 'Dasbor') &middot; LelangIkan.id</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-tinta-latar text-tinta antialiased">
@if (! $p)
    <main class="min-h-screen">
        @yield('isi')
    </main>
@else
    <div class="flex min-h-screen">
        <aside class="hidden w-64 shrink-0 flex-col bg-laut text-white lg:flex">
            <div class="flex items-center gap-3 border-b border-white/15 px-5 py-4">
                <img src="{{ asset('logo-putih.png') }}" alt="Logo LelangIkan.id" class="h-9 w-9 shrink-0 object-contain">
                <div class="min-w-0">
                    <div class="text-lg font-bold leading-tight tracking-tight text-white">
                        LelangIkan<span class="text-laut-terang">.id</span>
                    </div>
                    <div class="text-xs text-[#D9E8F0]">Dasbor Petugas TPI</div>
                </div>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-4 text-sm">
                @foreach ($menu as [$rute, $label, $cocok, $ikon])
                    @php $aktif = request()->routeIs($cocok . '*'); @endphp
                    <a href="{{ route($rute) }}"
                       class="flex items-center gap-2.5 rounded-md px-3 py-2.5 transition {{ $aktif ? 'bg-white font-semibold text-laut shadow-sm' : 'text-[#D9E8F0] hover:bg-laut-tekan hover:text-white' }}">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="{{ $ikonPath[$ikon] ?? $ikonPath['ikan'] }}"></path>
                        </svg>
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-white/15 px-5 py-3.5 text-xs text-[#D9E8F0]">
                Sistem Informasi Pelelangan Ikan<br>
                <span class="text-white/80">{{ $p->tpi?->getNamaTpi() ?? 'Pusat Dinas Perikanan' }}</span>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex flex-wrap items-center justify-between gap-4 border-b border-tinta-halus bg-white px-5 py-3 shadow-sm sm:px-6">
                <div>
                    <h1 class="text-base font-bold text-tinta">@yield('judul', 'Dasbor')</h1>
                    <div class="text-xs text-tinta-redup">@yield('keterangan', '')</div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-laut-muda text-laut">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 4a4 4 0 1 1 0 8a4 4 0 1 1 0-8z M4 21c0-4 3.6-6 8-6s8 2 8 6"></path>
                            </svg>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-semibold leading-tight text-tinta">{{ $p->getNamaLengkap() }}</div>
                            <div class="text-xs text-tinta-redup">{{ $p->peran?->nama_peran }} - {{ $p->tpi?->getNamaTpi() ?? 'Pusat' }}</div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('web.keluar') }}">
                        @csrf
                        <button class="inline-flex items-center gap-1.5 rounded-md border border-laut bg-white px-3 py-1.5 text-xs font-semibold text-laut hover:bg-laut-muda">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10 4H5v16h5 M15 8l4 4l-4 4 M19 12H9"></path>
                            </svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <div class="flex items-center justify-between bg-laut px-4 py-2.5 text-white lg:hidden">
                <div class="flex items-center gap-2">
                    <img src="{{ asset('logo-putih.png') }}" alt="Logo" class="h-6 w-6 object-contain">
                    <span class="text-sm font-bold">LelangIkan<span class="text-laut-terang">.id</span></span>
                </div>
                <span class="text-xs text-[#D9E8F0]">{{ $p->peran?->nama_peran }}</span>
            </div>

            <nav class="flex gap-1.5 overflow-x-auto border-b border-tinta-halus bg-white px-4 py-2 text-xs lg:hidden">
                @foreach ($menu as [$rute, $label, $cocok])
                    <a href="{{ route($rute) }}"
                       class="whitespace-nowrap rounded-md px-3 py-1.5 font-medium {{ request()->routeIs($cocok . '*') ? 'bg-laut text-white' : 'bg-tinta-latar text-tinta-redup hover:text-tinta' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <main class="min-w-0 flex-1 space-y-5 px-4 py-6 sm:px-6">
                @if (session('sukses'))
                    <div class="flex items-start gap-2.5 rounded-md border border-emerald-200 border-l-4 border-l-[#067647] bg-[#ECFDF3] px-4 py-3 text-sm font-medium text-[#067647]">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12.5l4.5 4.5L19 7.5"></path>
                        </svg>
                        <span>{{ session('sukses') }}</span>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="flex items-start gap-2.5 rounded-md border border-rose-200 border-l-4 border-l-[#B42318] bg-[#FEF3F2] px-4 py-3 text-sm text-[#B42318]">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3.5L22 20.5H2z M12 10v5 M12 17.6v.1"></path>
                        </svg>
                        <div>
                            <div class="font-semibold">Periksa kembali isian berikut:</div>
                            <ul class="mt-1 list-inside list-disc">
                                @foreach ($errors->all() as $pesan)
                                    <li>{{ $pesan }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                @yield('isi')
            </main>
        </div>
    </div>
@endif
</body>
</html>
