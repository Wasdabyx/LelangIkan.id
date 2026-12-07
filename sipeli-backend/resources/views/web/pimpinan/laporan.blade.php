@php use App\Support\Tampilan; @endphp
@extends('web.layout')

@section('judul', 'Laporan & Analitik')
@section('keterangan', 'Periode ' . Tampilan::tanggal($dari) . ' sampai ' . Tampilan::tanggal($sampai))

@section('isi')
    <form method="GET" class="flex flex-wrap items-end gap-2 rounded-xl border border-slate-500 bg-white px-5 py-3">
        <div>
            <label class="block text-xs font-medium text-slate-600" for="dari">Dari</label>
            <input id="dari" type="date" name="dari" value="{{ $dari }}" class="mt-1 rounded-lg border border-slate-500 px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600" for="sampai">Sampai</label>
            <input id="sampai" type="date" name="sampai" value="{{ $sampai }}" class="mt-1 rounded-lg border border-slate-500 px-3 py-1.5 text-sm">
        </div>
        <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Terapkan</button>
        <a class="rounded-lg border border-slate-500 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"
           href="{{ route('pimpinan.laporan.csv', ['jenis' => 'harga', 'dari' => $dari, 'sampai' => $sampai]) }}">Unduh CSV harga</a>
        <a class="rounded-lg border border-slate-500 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"
           href="{{ route('pimpinan.laporan.csv', ['jenis' => 'retribusi', 'dari' => $dari, 'sampai' => $sampai]) }}">Unduh CSV retribusi</a>
        <a class="rounded-lg border border-slate-500 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"
           href="{{ route('pimpinan.laporan.pdf', ['jenis' => 'harga', 'dari' => $dari, 'sampai' => $sampai]) }}">Unduh PDF harga</a>
        <a class="rounded-lg border border-slate-500 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"
           href="{{ route('pimpinan.laporan.pdf', ['jenis' => 'retribusi', 'dari' => $dari, 'sampai' => $sampai]) }}">Unduh PDF retribusi</a>
    </form>

    @php
        $tren = $laporan['tren_harga'];
        $kinerja = $laporan['kinerja_lelang'];
        $retribusi = $laporan['retribusi'];
        $harga = $laporan['harga_dan_volume'];
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-500 bg-white p-4">
            <div class="text-xs uppercase tracking-wide text-slate-600">Harga rata-rata</div>
            <div class="mt-1 text-xl font-bold text-slate-900">{{ Tampilan::rupiah($tren['harga_rata_rata']) }}/kg</div>
            <div class="text-xs {{ $tren['arah'] === 'NAIK' ? 'text-emerald-700' : ($tren['arah'] === 'TURUN' ? 'text-rose-700' : 'text-slate-600') }}">
                {{ $tren['perubahan_persen'] === null ? 'belum ada pembanding' : $tren['arah'] }}
                @if ($tren['perubahan_persen'] !== null)
                    ({{ $tren['perubahan_persen'] > 0 ? '+' : '' }}{{ $tren['perubahan_persen'] }}% vs periode sebelumnya)
                @endif
            </div>
        </div>
        <div class="rounded-xl border border-slate-500 bg-white p-4">
            <div class="text-xs uppercase tracking-wide text-slate-600">Volume terjual</div>
            <div class="mt-1 text-xl font-bold text-slate-900">{{ Tampilan::kg($harga['total']['volume_kg']) }}</div>
            <div class="text-xs text-slate-600">Nilai {{ Tampilan::rupiah($harga['total']['nilai']) }}</div>
        </div>
        <div class="rounded-xl border border-slate-500 bg-white p-4">
            <div class="text-xs uppercase tracking-wide text-slate-600">Total retribusi</div>
            <div class="mt-1 text-xl font-bold text-slate-900">{{ Tampilan::rupiah($retribusi['total_retribusi']) }}</div>
            <div class="text-xs text-slate-600">Pendapatan TPI pada periode ini</div>
        </div>
        <div class="rounded-xl border border-slate-500 bg-white p-4">
            <div class="text-xs uppercase tracking-wide text-slate-600">Keberhasilan lelang</div>
            <div class="mt-1 text-xl font-bold text-slate-900">{{ $kinerja['tingkat_keberhasilan_persen'] }}%</div>
            <div class="text-xs text-slate-600">{{ $kinerja['sesi_terjual'] }} dari {{ $kinerja['jumlah_sesi'] }} sesi terjual</div>
        </div>
    </div>

    <div class="rounded-xl border border-slate-500 bg-white">
        <div class="border-b border-slate-500 px-5 py-3 text-sm font-semibold text-slate-900">Harga dan volume per jenis &amp; grade</div>
        @if (count($harga['baris']) === 0)
            <p class="px-5 py-8 text-center text-sm text-slate-600">Belum ada transaksi pada periode ini.</p>
        @else
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-600">
                    <tr>
                        <th class="px-4 py-2">Jenis</th><th class="px-4 py-2">Grade</th>
                        <th class="px-4 py-2 text-right">Transaksi</th><th class="px-4 py-2 text-right">Volume</th>
                        <th class="px-4 py-2 text-right">Nilai</th><th class="px-4 py-2 text-right">Rata-rata/kg</th>
                        <th class="px-4 py-2 text-right">Terendah</th><th class="px-4 py-2 text-right">Tertinggi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($harga['baris'] as $b)
                        <tr>
                            <td class="px-4 py-2 font-medium">{{ $b['nama_jenis'] }}</td>
                            <td class="px-4 py-2">{{ $b['kode_grade'] }}</td>
                            <td class="px-4 py-2 text-right">{{ $b['jumlah_transaksi'] }}</td>
                            <td class="px-4 py-2 text-right">{{ Tampilan::kg($b['volume_kg']) }}</td>
                            <td class="px-4 py-2 text-right">{{ Tampilan::rupiah($b['nilai']) }}</td>
                            <td class="px-4 py-2 text-right font-medium">{{ Tampilan::rupiah($b['harga_rata_rata']) }}</td>
                            <td class="px-4 py-2 text-right text-slate-600">{{ Tampilan::rupiah($b['harga_terendah']) }}</td>
                            <td class="px-4 py-2 text-right text-slate-600">{{ Tampilan::rupiah($b['harga_tertinggi']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-500 bg-white">
            <div class="border-b border-slate-500 px-5 py-3 text-sm font-semibold text-slate-900">Rekap retribusi harian</div>
            @if (count($retribusi['harian']) === 0)
                <p class="px-5 py-8 text-center text-sm text-slate-600">Belum ada retribusi pada periode ini.</p>
            @else
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-600">
                        <tr><th class="px-4 py-2">Tanggal</th><th class="px-4 py-2 text-right">Transaksi</th>
                            <th class="px-4 py-2 text-right">Nilai</th><th class="px-4 py-2 text-right">Retribusi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($retribusi['harian'] as $r)
                            <tr>
                                <td class="px-4 py-2">{{ Tampilan::tanggal($r['tanggal']) }}</td>
                                <td class="px-4 py-2 text-right">{{ $r['jumlah_transaksi'] }}</td>
                                <td class="px-4 py-2 text-right">{{ Tampilan::rupiah($r['nilai_transaksi']) }}</td>
                                <td class="px-4 py-2 text-right font-medium">{{ Tampilan::rupiah($r['retribusi']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="space-y-5">
            <div class="rounded-xl border border-slate-500 bg-white p-5">
                <h3 class="text-sm font-semibold text-slate-900">Kinerja lelang</h3>
                <dl class="mt-3 space-y-2 text-sm">
                    @foreach ([
                        'Jumlah sesi' => $kinerja['jumlah_sesi'],
                        'Sesi terjual' => $kinerja['sesi_terjual'],
                        'Sesi tidak terjual' => $kinerja['sesi_tidak_terjual'],
                        'Sesi diperpanjang (anti-sniping)' => $kinerja['sesi_diperpanjang'],
                        'Kedatangan disettlement' => $kinerja['kedatangan_disettlement'],
                        'Kedatangan lunas' => $kinerja['kedatangan_lunas'],
                    ] as $label => $nilai)
                        <div class="flex items-center justify-between border-b border-slate-500 pb-1">
                            <dt class="text-slate-600">{{ $label }}</dt>
                            <dd class="font-semibold text-slate-900">{{ $nilai }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="rounded-xl border border-slate-500 bg-white">
                <div class="border-b border-slate-500 px-5 py-3 text-sm font-semibold text-slate-900">Tren harga harian</div>
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-600">
                        <tr><th class="px-4 py-2">Tanggal</th><th class="px-4 py-2 text-right">Transaksi</th>
                            <th class="px-4 py-2 text-right">Volume</th><th class="px-4 py-2 text-right">Rata-rata/kg</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse (array_slice($tren['harian'], -10) as $t)
                            <tr>
                                <td class="px-4 py-2">{{ Tampilan::tanggal($t['tanggal']) }}</td>
                                <td class="px-4 py-2 text-right">{{ $t['jumlah_transaksi'] }}</td>
                                <td class="px-4 py-2 text-right">{{ Tampilan::kg($t['volume_kg']) }}</td>
                                <td class="px-4 py-2 text-right font-medium">{{ Tampilan::rupiah($t['harga_rata_rata']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-sm text-slate-600">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <p class="border-t border-slate-500 px-5 py-2 text-xs text-slate-600">Menampilkan 10 hari terakhir dari periode.</p>
            </div>
        </div>
    </div>

    @php $cerdas = $laporan['analitik_cerdas'] ?? []; @endphp
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-500 bg-white p-5">
            <h3 class="text-sm font-semibold text-slate-900">Jam Puncak Kedatangan Kapal (FC-04)</h3>
            <p class="mt-1 text-xs text-slate-600">Distribusi kedatangan kapal 30 hari terakhir</p>
            @if (! empty($cerdas['distribusi_jam']))
                <ul class="mt-3 space-y-1.5 text-sm">
                    @foreach ($cerdas['distribusi_jam'] as $dj)
                        <li class="flex justify-between border-b border-slate-100 pb-1">
                            <span class="font-mono text-xs text-slate-700">{{ $dj['jam'] }}</span>
                            <span class="font-semibold text-slate-900">{{ $dj['jumlah_kedatangan'] }} kapal</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-3 text-xs text-slate-600">Belum ada data kedatangan.</p>
            @endif
        </div>

        <div class="rounded-xl border border-slate-500 bg-white p-5">
            <h3 class="text-sm font-semibold text-slate-900">Peringatan Tren Harga Turun (FC-04)</h3>
            <p class="mt-1 text-xs text-slate-600">Penurunan rata-rata &gt;10% selama 3 hari berturut-turut</p>
            @if (! empty($cerdas['peringatan_harga_turun']))
                <ul class="mt-3 space-y-2 text-xs">
                    @foreach ($cerdas['peringatan_harga_turun'] as $ph)
                        <li class="rounded-lg bg-rose-50 p-2.5 text-rose-900">
                            <strong>{{ $ph['nama_jenis'] }}</strong> turun <strong>{{ $ph['turun_persen'] }}%</strong>
                            ({{ Tampilan::rupiah($ph['harga_awal']) }} &rarr; {{ Tampilan::rupiah($ph['harga_akhir']) }}/kg)
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-3 text-xs text-emerald-700">Harga seluruh jenis ikan stabil (tidak ada penurunan beruntun &gt;10%).</p>
            @endif
        </div>

        <div class="rounded-xl border border-slate-500 bg-white p-5">
            <h3 class="text-sm font-semibold text-slate-900">Pembeli Berisiko Tinggi (FC-05)</h3>
            <p class="mt-1 text-xs text-slate-600">&ge; 2 tagihan lewat batas / dibatalkan dalam 30 hari</p>
            @if (! empty($cerdas['pembeli_berisiko']))
                <ul class="mt-3 space-y-1.5 text-xs">
                    @foreach ($cerdas['pembeli_berisiko'] as $pb)
                        <li class="flex justify-between rounded bg-amber-50 px-2.5 py-1.5 text-amber-900">
                            <span>{{ $pb['nama_lengkap'] }} ({{ $pb['nama_pengguna'] }})</span>
                            <span class="font-semibold">{{ $pb['jumlah_kasus'] }} kasus</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-3 text-xs text-emerald-700">Tidak ada pembeli berisiko tinggi pada 30 hari terakhir.</p>
            @endif
        </div>
    </div>

    {{-- FR-32: Pengawasan Tagihan Terbuka & Pembatalan Transaksi oleh Pimpinan --}}
    <div class="rounded-xl border border-slate-500 bg-white">
        <div class="flex items-center justify-between border-b border-slate-500 px-5 py-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Pengawasan &amp; Pembatalan Tagihan Terbuka (FR-32 &amp; FC-05)</h3>
                <p class="text-xs text-slate-600">Pimpinan berwenang membatalkan transaksi bermasalah dengan alasan wajib tercatat pada audit.</p>
            </div>
            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">{{ count($tagihanTerbuka ?? []) }}</span>
        </div>
        @if (empty($tagihanTerbuka))
            <p class="px-5 py-6 text-center text-sm text-slate-600">Tidak ada tagihan terbuka saat ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-4 py-2">Kode</th>
                            <th class="px-4 py-2">Lot</th>
                            <th class="px-4 py-2">Pembeli</th>
                            <th class="px-4 py-2 text-right">Sisa Tagihan</th>
                            <th class="px-4 py-2">Batas Bayar</th>
                            <th class="px-4 py-2">Pembatalan Supervisor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tagihanTerbuka as $tt)
                            <tr>
                                <td class="px-4 py-2 font-medium">{{ $tt['kode_transaksi'] }}</td>
                                <td class="px-4 py-2 text-xs">{{ $tt['kode_lot'] }} &middot; {{ $tt['nama_jenis'] }}</td>
                                <td class="px-4 py-2">{{ $tt['nama_pembeli'] }}</td>
                                <td class="px-4 py-2 text-right font-semibold text-rose-700">{{ Tampilan::rupiah($tt['sisa_tagihan']) }}</td>
                                <td class="px-4 py-2 text-xs text-slate-600">{{ $tt['batas_bayar'] ?? '-' }}</td>
                                <td class="px-4 py-2">
                                    <form method="POST" action="{{ route('pimpinan.tagihan.batalkan', $tt['id_transaksi']) }}"
                                          class="flex flex-wrap items-center gap-1.5"
                                          onsubmit="return confirm('Batalkan transaksi {{ $tt['kode_transaksi'] }} dan kembalikan lot ke TIDAK_TERJUAL?')">
                                        @csrf
                                        <input name="alasan" required minlength="5" maxlength="200" placeholder="Alasan pembatalan (min. 5 karakter)"
                                               class="w-56 rounded-md border border-slate-500 px-2 py-1 text-xs">
                                        <button class="rounded-md bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-rose-700">Batalkan</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
