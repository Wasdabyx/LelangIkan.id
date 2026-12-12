@php use App\Support\Tampilan; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <title>Portal Nelayan &middot; LelangIkan.id</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-tinta-latar text-tinta antialiased">
<header class="bg-laut text-white shadow-sm">
    <div class="mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
        <div class="flex items-center gap-3">
            <img src="{{ asset('logo-putih.png') }}" alt="Logo LelangIkan.id" class="h-9 w-9 object-contain">
            <div>
                <div class="text-lg font-bold leading-tight">
                    LelangIkan<span class="text-laut-terang">.id</span>
                </div>
                <div class="text-xs text-[#D9E8F0]">Portal Nelayan - rekap hasil lelang &amp; status pembayaran</div>
            </div>
        </div>
        <a href="{{ route('web.masuk') }}" class="rounded-md border border-white/60 px-3 py-1.5 text-xs font-semibold text-white hover:bg-laut-tekan">
            Masuk Petugas
        </a>
    </div>
</header>

<div class="mx-auto max-w-3xl px-4 py-6 sm:px-6">
    @if (session('sukses'))
        <div class="mb-4 rounded-md border border-emerald-200 border-l-4 border-l-[#067647] bg-[#ECFDF3] px-4 py-3 text-sm font-medium text-[#067647]">
            {{ session('sukses') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-md border border-rose-200 border-l-4 border-l-[#B42318] bg-[#FEF3F2] px-4 py-3 text-sm text-[#B42318]">
            <div class="font-semibold">Portal belum dapat dibuka:</div>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('web.portal.buka') }}" class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm">
        @csrf
        @if (! empty($sesi))
            <input type="hidden" name="sesi" value="{{ $sesi }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 class="text-base font-bold text-tinta">Saring rentang tanggal</h1>
                    <p class="mt-0.5 text-xs text-tinta-redup">
                        Sesi baca-saja aktif{{ ! empty($sesiKedaluwarsa) ? ' hingga pukul ' . $sesiKedaluwarsa : '' }} (30 menit sejak tautan dibuka).
                    </p>
                </div>
                <a href="{{ route('web.portal') }}" class="text-xs font-semibold text-laut hover:underline">Pakai tautan baru</a>
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <label class="block text-xs font-medium text-tinta">
                    Dari
                    <input type="date" name="dari" value="{{ $dari }}" class="mt-1 w-full rounded-md border border-tinta-garis px-2.5 py-2 text-xs">
                </label>
                <label class="block text-xs font-medium text-tinta">
                    Sampai
                    <input type="date" name="sampai" value="{{ $sampai }}" class="mt-1 w-full rounded-md border border-tinta-garis px-2.5 py-2 text-xs">
                </label>
                <div class="flex items-end">
                    <button class="w-full rounded-md bg-laut px-4 py-2 text-sm font-semibold text-white hover:bg-laut-tekan">
                        Perbarui periode
                    </button>
                </div>
            </div>
        @else
            <h1 class="text-base font-bold text-tinta">Buka rekap hasil lelang</h1>
            <p class="mt-1 text-xs text-tinta-redup">
                Masukkan token dari tautan yang diberikan kasir TPI, lalu 4 digit kode verifikasi yang disampaikan terpisah.
            </p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <label class="block text-xs font-medium text-tinta sm:col-span-2">
                    Token akses
                    <input name="token" value="{{ $token }}" required
                           class="mt-1 w-full rounded-md border border-tinta-garis px-3 py-2 font-mono text-xs">
                </label>
                <label class="block text-xs font-medium text-tinta">
                    Kode verifikasi (4 digit)
                    <input name="kode" value="{{ $kode }}" required inputmode="numeric" maxlength="4" pattern="[0-9]{4}"
                           class="mt-1 w-full rounded-md border border-tinta-garis px-3 py-2 text-sm tracking-[0.4em]">
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="block text-xs font-medium text-tinta">
                        Dari
                        <input type="date" name="dari" value="{{ $dari }}" class="mt-1 w-full rounded-md border border-tinta-garis px-2.5 py-2 text-xs">
                    </label>
                    <label class="block text-xs font-medium text-tinta">
                        Sampai
                        <input type="date" name="sampai" value="{{ $sampai }}" class="mt-1 w-full rounded-md border border-tinta-garis px-2.5 py-2 text-xs">
                    </label>
                </div>
            </div>
            <button class="mt-4 w-full rounded-md bg-laut px-5 py-2.5 text-sm font-semibold text-white hover:bg-laut-tekan sm:w-auto">
                Buka rekap
            </button>
            <p class="mt-3 text-xs text-tinta-redup">
                Kosongkan tanggal untuk melihat 30 hari terakhir. Portal ini hanya menampilkan data; tidak ada yang bisa diubah dari sini.
            </p>
        @endif
    </form>

    @if ($rekap)
        <div class="mt-5 rounded-lg border border-tinta-halus bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-tinta-redup">Pemilik kapal</div>
                    <div class="text-lg font-bold text-tinta">{{ $rekap['pemilik']['nama'] }}</div>
                    <div class="text-xs text-tinta-redup">Rekening {{ $rekap['pemilik']['no_rekening'] ?? '-' }}</div>
                </div>
                <div class="text-right text-xs text-tinta-redup">
                    Periode<br>
                    <span class="font-semibold text-tinta">{{ Tampilan::tanggal($rekap['periode']['dari']) }} - {{ Tampilan::tanggal($rekap['periode']['sampai']) }}</span>
                </div>
            </div>

            <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-md border border-tinta-halus bg-tinta-latar p-3.5">
                    <dt class="text-xs text-tinta-redup">Nilai jual (bruto)</dt>
                    <dd class="mt-0.5 text-lg font-bold text-tinta">{{ Tampilan::rupiah($rekap['ringkasan']['total_bruto']) }}</dd>
                </div>
                <div class="rounded-md border border-emerald-200 bg-[#ECFDF3] p-3.5">
                    <dt class="text-xs text-[#067647]">Hak bersih nelayan</dt>
                    <dd class="mt-0.5 text-lg font-bold text-[#067647]">{{ Tampilan::rupiah($rekap['ringkasan']['total_netto']) }}</dd>
                </div>
                <div class="rounded-md border border-tinta-halus bg-tinta-latar p-3.5">
                    <dt class="text-xs text-tinta-redup">Sudah dibayarkan</dt>
                    <dd class="mt-0.5 text-lg font-bold text-tinta">{{ Tampilan::rupiah($rekap['ringkasan']['total_dibayar']) }}</dd>
                    <dd class="text-xs font-medium text-[#B42318]">Belum dibayar {{ Tampilan::rupiah($rekap['ringkasan']['belum_dibayar']) }}</dd>
                </div>
            </dl>
            <p class="mt-3 text-xs text-tinta-redup">{{ $rekap['ringkasan']['catatan'] }}</p>
        </div>

        <div class="mt-5 space-y-3">
            @forelse ($rekap['kedatangan'] as $k)
                <div class="rounded-lg border border-tinta-halus bg-white p-4 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="text-sm font-bold text-tinta">{{ $k['nomor_kedatangan'] }} &middot; {{ $k['nama_kapal'] }}</div>
                            <div class="text-xs text-tinta-redup">{{ Tampilan::tanggal($k['tanggal']) }} &middot; {{ $k['jumlah_lot'] }} lot terjual</div>
                        </div>
                        <span class="px-2.5 py-0.5 text-xs font-semibold {{ Tampilan::warnaStatus($k['status_bayar']) }}">{{ Tampilan::labelStatus($k['status_bayar']) }}</span>
                    </div>

                    <dl class="mt-3 grid grid-cols-2 gap-2 rounded-md bg-tinta-latar p-3 text-xs sm:grid-cols-4">
                        <div><dt class="text-tinta-redup">Bruto</dt><dd class="font-semibold text-tinta">{{ Tampilan::rupiah($k['total_bruto']) }}</dd></div>
                        <div><dt class="text-tinta-redup">Retribusi</dt><dd class="font-semibold text-[#B42318]">&minus;{{ Tampilan::rupiah($k['potongan_retribusi']) }}</dd></div>
                        <div><dt class="text-tinta-redup">Potongan lain</dt><dd class="font-semibold text-[#B42318]">&minus;{{ Tampilan::rupiah($k['potongan_lain']) }}</dd></div>
                        <div><dt class="text-tinta-redup">Netto</dt><dd class="font-bold text-[#067647]">{{ Tampilan::rupiah($k['total_netto']) }}</dd></div>
                    </dl>
                    <div class="mt-2 text-xs text-tinta-redup">
                        Dibayar {{ Tampilan::rupiah($k['total_dibayar']) }} &middot; sisa {{ Tampilan::rupiah($k['sisa']) }}
                        @if ($k['tanggal_bayar'])
                            &middot; dicairkan {{ $k['tanggal_bayar'] }} ({{ Tampilan::labelCaraCair($k['cara_pencairan'] ?? null) }})
                        @endif
                        @if ($k['keterangan_potongan'])
                            <br>Keterangan potongan: {{ $k['keterangan_potongan'] }}
                        @endif
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @if ($k['id_bayar_nelayan'])
                            <a href="{{ url('/api/nelayan/bukti/' . $k['id_bayar_nelayan'] . '.pdf?' . http_build_query(! empty($sesi) ? ['sesi' => $sesi] : ['token' => $token, 'kode' => $kode])) }}"
                               class="rounded-md bg-[#067647] px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">
                                Unduh bukti PDF ({{ $k['kode_bukti'] }})
                            </a>
                        @else
                            <span class="text-xs text-tinta-redup">Belum ada bukti pembayaran: settlement belum dihitung kasir.</span>
                        @endif
                        @if (count($k['rincian_lot']))
                            <details class="w-full">
                                <summary class="cursor-pointer text-xs font-semibold text-laut">Rincian {{ count($k['rincian_lot']) }} lot</summary>
                                <table class="mt-2 w-full text-xs">
                                    <thead class="border-b border-tinta-halus bg-laut-sorot text-left text-tinta-redup">
                                        <tr>
                                            <th class="px-2 py-1.5">Lot</th><th class="px-2 py-1.5">Ikan</th>
                                            <th class="px-2 py-1.5 text-right">Berat</th><th class="px-2 py-1.5 text-right">Harga/kg</th>
                                            <th class="px-2 py-1.5 text-right">Subtotal</th><th class="px-2 py-1.5">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-tinta-halus">
                                        @foreach ($k['rincian_lot'] as $l)
                                            <tr>
                                                <td class="px-2 py-1.5 font-mono">{{ $l['kode_lot'] }}</td>
                                                <td class="px-2 py-1.5">{{ $l['nama_jenis'] }} {{ $l['kode_grade'] }}</td>
                                                <td class="px-2 py-1.5 text-right">{{ Tampilan::angka($l['berat_final'], 2) }} kg</td>
                                                <td class="px-2 py-1.5 text-right">{{ Tampilan::rupiah($l['harga_akhir_per_kg']) }}</td>
                                                <td class="px-2 py-1.5 text-right">{{ Tampilan::rupiah($l['subtotal']) }}</td>
                                                <td class="px-2 py-1.5">{{ Tampilan::labelStatus($l['status_transaksi']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </details>
                        @endif
                    </div>
                </div>
            @empty
                <div class="rounded-lg border border-tinta-halus bg-white px-4 py-6 text-center text-sm text-tinta-redup shadow-sm">
                    Belum ada kedatangan kapal Anda pada periode ini.
                </div>
            @endforelse
        </div>
    @endif

    <footer class="mt-8 border-t border-tinta-halus pt-4 text-xs text-tinta-redup">
        Portal Rekap Nelayan LelangIkan.id. Butuh bantuan? Hubungi kasir TPI tempat kapal Anda mendarat.
    </footer>
</div>
</body>
</html>
