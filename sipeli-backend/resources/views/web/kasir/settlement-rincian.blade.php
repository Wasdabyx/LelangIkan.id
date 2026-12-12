@php use App\Support\Tampilan; @endphp
@extends('web.layout')

@section('judul', 'Bukti Settlement')
@section('keterangan', 'Kode bukti ' . $rincian['kode_bukti'])

@section('isi')
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-5">
            <div class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-tinta">Pembayaran hasil lelang</h2>
                        <p class="text-sm text-tinta-redup">
                            {{ $rincian['nomor_kedatangan'] }} &middot; {{ $rincian['nama_kapal'] }} &middot; {{ $rincian['nama_pemilik'] }}
                        </p>
                        <p class="text-xs text-tinta-redup">Rekening {{ $rincian['no_rekening'] ?? '-' }} &middot; dicatat oleh {{ $rincian['nama_kasir'] ?? '-' }}</p>
                    </div>
                    <div class="text-right">
                        <span class="px-2.5 py-0.5 text-xs font-semibold {{ Tampilan::warnaStatus($rincian['status']) }}">{{ Tampilan::labelStatus($rincian['status']) }}</span>
                        <div class="mt-2">
                            <a href="{{ route('kasir.settlement.bukti', $rincian['id_bayar_nelayan']) }}"
                               class="inline-block rounded-md bg-laut px-3 py-1.5 text-xs font-semibold text-white hover:bg-laut-tekan">
                                Unduh bukti PDF
                            </a>
                        </div>
                    </div>
                </div>

                <dl class="mt-5 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-md border border-tinta-halus bg-tinta-latar p-3.5">
                        <dt class="text-xs text-tinta-redup">Total bruto</dt>
                        <dd class="text-lg font-semibold text-tinta">{{ Tampilan::rupiah($rincian['total_bruto']) }}</dd>
                    </div>
                    <div class="rounded-md border border-tinta-halus bg-tinta-latar p-3.5">
                        <dt class="text-xs text-tinta-redup">Potongan retribusi</dt>
                        <dd class="text-lg font-semibold text-rose-700">&minus;{{ Tampilan::rupiah($rincian['potongan_retribusi']) }}</dd>
                    </div>
                    <div class="rounded-md border border-tinta-halus bg-tinta-latar p-3.5">
                        <dt class="text-xs text-tinta-redup">Potongan lain</dt>
                        <dd class="text-lg font-semibold text-rose-700">&minus;{{ Tampilan::rupiah($rincian['potongan_lain']) }}</dd>
                        @if ($rincian['keterangan_potongan'])
                            <dd class="text-xs text-tinta-redup">{{ $rincian['keterangan_potongan'] }}</dd>
                        @endif
                    </div>
                </dl>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-md border border-emerald-200 bg-[#ECFDF3] px-4 py-3">
                    <div>
                        <div class="text-xs text-emerald-800">Total netto kepada nelayan</div>
                        <div class="text-2xl font-bold text-emerald-900">{{ Tampilan::rupiah($rincian['total_netto']) }}</div>
                    </div>
                    <div class="text-right text-sm">
                        <div class="text-emerald-800">Sudah dicairkan {{ Tampilan::rupiah($rincian['total_dibayar']) }}</div>
                        <div class="font-semibold text-emerald-900">Sisa {{ Tampilan::rupiah($rincian['sisa']) }}</div>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
                <div class="border-b border-tinta-halus px-5 py-3.5 text-sm font-semibold text-tinta">Lot yang diperhitungkan</div>
                <table class="w-full text-sm">
                    <thead class="border-b border-tinta-halus bg-laut-sorot text-left text-xs font-semibold uppercase tracking-wide text-tinta-redup">
                        <tr>
                            <th class="px-4 py-2">Kode lot</th><th class="px-4 py-2 text-right">Berat</th>
                            <th class="px-4 py-2 text-right">Harga/kg</th><th class="px-4 py-2 text-right">Subtotal</th>
                            <th class="px-4 py-2 text-right">Retribusi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-tinta-halus">
                        @foreach ($rincian['rincian_lot'] as $lot)
                            <tr>
                                <td class="px-4 py-2 font-medium">{{ $lot['kode_lot'] }}</td>
                                <td class="px-4 py-2 text-right">{{ Tampilan::kg($lot['berat_final']) }}</td>
                                <td class="px-4 py-2 text-right">{{ Tampilan::rupiah($lot['harga_akhir_per_kg']) }}</td>
                                <td class="px-4 py-2 text-right">{{ Tampilan::rupiah($lot['subtotal']) }}</td>
                                <td class="px-4 py-2 text-right text-rose-700">{{ Tampilan::rupiah($lot['nilai_retribusi']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
                <div class="border-b border-tinta-halus px-5 py-3.5 text-sm font-semibold text-tinta">Riwayat pencairan</div>
                @if (count($rincian['pencairan']) === 0)
                    <p class="px-5 py-6 text-center text-sm text-tinta-redup">Belum ada pencairan.</p>
                @else
                    <table class="w-full text-sm">
                        <thead class="border-b border-tinta-halus bg-laut-sorot text-left text-xs font-semibold uppercase tracking-wide text-tinta-redup">
                            <tr><th class="px-4 py-2">Waktu</th><th class="px-4 py-2">Cara</th><th class="px-4 py-2 text-right">Nominal</th><th class="px-4 py-2">Referensi</th><th class="px-4 py-2">Kasir</th></tr>
                        </thead>
                        <tbody class="divide-y divide-tinta-halus">
                            @foreach ($rincian['pencairan'] as $p)
                                <tr>
                                    <td class="px-4 py-2 text-xs text-tinta-redup">{{ $p['waktu'] }}</td>
                                    <td class="px-4 py-2">{{ Tampilan::labelCaraCair($p['cara_pencairan']) }}</td>
                                    <td class="px-4 py-2 text-right font-medium">{{ Tampilan::rupiah($p['nominal']) }}</td>
                                    <td class="px-4 py-2 text-tinta-redup">{{ $p['nomor_referensi'] ?? '-' }}</td>
                                    <td class="px-4 py-2 text-tinta-redup">{{ $p['nama_kasir'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <div class="space-y-5">
            @if ((float) $rincian['sisa'] > 0)
                <div class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-tinta">Cairkan dana</h3>
                    <form method="POST" action="{{ route('kasir.settlement.cairkan', $rincian['id_bayar_nelayan']) }}" class="mt-3 space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-tinta-redup" for="cara">Cara pencairan</label>
                            <select id="cara" name="cara_pencairan" class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                                @foreach ($caraCair as $cara)
                                    <option value="{{ $cara }}">{{ Tampilan::labelCaraCair($cara) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-tinta-redup" for="nominal">Nominal (kosongkan = sisa)</label>
                            <input id="nominal" name="nominal" type="number" min="0.01" step="0.01" placeholder="{{ rtrim(rtrim(number_format((float) $rincian['sisa'], 2, '.', ''), '0'), '.') }}"
                                   class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-tinta-redup" for="ref">Nomor referensi bank/kartu</label>
                            <input id="ref" name="nomor_referensi" maxlength="40"
                                   class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                        </div>
                        <button class="w-full rounded-md bg-[#067647] px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Cairkan</button>
                    </form>
                    <p class="mt-2 text-xs text-tinta-redup">
                        Pencairan tunai, transfer, dan kartu nelayan dicatat lengkap pada riwayat pencairan.
                    </p>
                </div>
            @else
                <div class="rounded-lg border border-emerald-200 bg-[#ECFDF3] p-5 text-sm text-[#067647]">
                    Seluruh dana sudah dicairkan. Bukti {{ $rincian['kode_bukti'] }} dapat diunduh lewat tombol
                    <span class="font-semibold">Unduh bukti PDF</span> di atas.
                </div>
            @endif

            {{-- FR-59: tautan portal nelayan. Token dan kode 4 digit hanya tampil sekali di sini. --}}
            <div class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-tinta">Portal nelayan</h3>
                <p class="mt-1 text-xs text-tinta-redup">
                    Terbitkan tautan baca-saja supaya {{ $pemilik?->getNama() ?? 'pemilik kapal' }} dapat melihat rekap hasil
                    lelang dan mengunduh bukti pembayaran dari HP. Token dan kode verifikasi hanya ditampilkan sekali.
                </p>

                @if ($tautanBaru)
                    <div class="mt-3 rounded-md border border-amber-200 bg-[#FFFAEB] p-3 text-xs text-[#B54708]">
                        <div class="font-semibold">Tautan untuk {{ $tautanBaru['nama_pemilik'] }} (berlaku {{ $tautanBaru['umur_jam'] }} jam)</div>
                        <div class="mt-2 grid gap-2">
                            <div>
                                <div class="text-tinta">Token</div>
                                <div class="select-all break-all bg-white px-2 py-1 font-mono">{{ $tautanBaru['token'] }}</div>
                            </div>
                            <div>
                                <div class="text-tinta">Kode verifikasi (sampaikan terpisah)</div>
                                <div class="select-all bg-white px-2 py-1 font-mono text-base tracking-[0.4em]">{{ $tautanBaru['kode_verifikasi'] }}</div>
                            </div>
                            <div>
                                <div class="text-tinta">Alamat portal</div>
                                <div class="select-all break-all bg-white px-2 py-1 font-mono">{{ route('web.portal') }}</div>
                            </div>
                            <div class="text-tinta-redup">Kedaluwarsa {{ $tautanBaru['kedaluwarsa'] }}. Bila hilang, terbitkan tautan baru.</div>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('kasir.settlement.tautan', $rincian['id_bayar_nelayan']) }}" class="mt-3 flex flex-wrap items-end gap-2">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-tinta-redup" for="umur_jam">Masa berlaku</label>
                        <select id="umur_jam" name="umur_jam" class="mt-1 border border-tinta-garis px-3 py-2 text-sm">
                            <option value="6">6 jam</option>
                            <option value="24" selected>24 jam</option>
                            <option value="72">72 jam</option>
                        </select>
                    </div>
                    <button class="rounded-md border border-laut bg-white px-3.5 py-2 text-sm font-semibold text-laut hover:bg-laut-muda">
                        Terbitkan tautan portal
                    </button>
                </form>
                <p class="mt-2 text-xs text-tinta-redup">
                    Nelayan membuka <span class="font-mono">{{ route('web.portal') }}</span>, lalu memasukkan token dan kode tersebut.
                </p>
            </div>

            <a href="{{ route('kasir.settlement') }}" class="block rounded-md border border-laut bg-white px-4 py-2.5 text-center text-sm font-semibold text-laut hover:bg-laut-muda">
                &larr; Kembali ke daftar settlement
            </a>
        </div>
    </div>
@endsection
