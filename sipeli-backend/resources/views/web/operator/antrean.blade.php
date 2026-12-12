@php use App\Support\Tampilan; @endphp
@extends('web.layout')

@section('judul', 'Antrean Lelang')
@section('keterangan', 'Lot yang sudah ditimbang dan siap dilelang pada TPI Anda')

@section('isi')
    <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-tinta-halus px-5 py-3.5">
            <h2 class="text-sm font-semibold text-tinta">Lot siap lelang</h2>
        </div>

        @if (count($antrean) === 0)
            <p class="px-5 py-10 text-center text-sm text-tinta-redup">
                Belum ada lot siap lelang. Lot muncul setelah petugas timbang menyimpan penimbangan di aplikasi mobile.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-tinta-halus bg-laut-sorot text-left text-xs font-semibold uppercase tracking-wide text-tinta-redup">
                        <tr>
                            <th class="px-5 py-2.5">Kode lot</th>
                            <th class="px-5 py-2.5">Jenis / Grade</th>
                            <th class="px-5 py-2.5">Kapal</th>
                            <th class="px-5 py-2.5 text-right">Berat</th>
                            <th class="px-5 py-2.5 text-right">Harga pembukaan</th>
                            <th class="px-5 py-2.5 text-right">Nilai lot</th>
                            <th class="px-5 py-2.5 text-right">Peserta</th>
                            <th class="px-5 py-2.5">Buka sesi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-tinta-halus">
                        @foreach ($antrean as $lot)
                            <tr class="align-top hover:bg-laut-sorot/70">
                                <td class="px-5 py-3 font-medium text-tinta">{{ $lot['kode_lot'] }}</td>
                                <td class="px-5 py-3">
                                    {{ $lot['nama_jenis'] }}
                                    <span class="ml-1 rounded bg-laut-muda px-2 py-0.5 text-xs font-semibold text-laut">Grade {{ $lot['kode_grade'] }}</span>
                                </td>
                                <td class="px-5 py-3 text-tinta-redup">{{ $lot['nama_kapal'] }}</td>
                                <td class="px-5 py-3 text-right">{{ Tampilan::kg($lot['berat_aktual']) }}</td>
                                <td class="px-5 py-3 text-right">{{ Tampilan::rupiah($lot['harga_pembukaan']) }}</td>
                                <td class="px-5 py-3 text-right">{{ Tampilan::rupiah($lot['nilai_lot']) }}</td>
                                <td class="px-5 py-3 text-right">{{ $lot['jumlah_peserta'] }}</td>
                                <td class="px-5 py-3">
                                    <form method="POST" action="{{ route('operator.sesi.buka') }}" class="flex flex-wrap items-center gap-1.5">
                                        @csrf
                                        <input type="hidden" name="id_lot" value="{{ $lot['id_lot'] }}">
                                        <select name="mode" class="border border-tinta-garis px-1.5 py-1 text-xs">
                                            <option value="NAIK">Naik</option>
                                            <option value="TURUN">Turun</option>
                                        </select>
                                        <input name="durasi_detik" type="number" min="30" max="600" value="{{ $durasiBawaan }}"
                                               class="w-16 border border-tinta-garis px-1.5 py-1 text-xs" title="Durasi sesi (detik)">
                                        <input name="kenaikan_minimum" type="number" min="1" step="1" value="{{ (int) round((float) $lot['usulan_kenaikan']) }}"
                                               class="w-20 border border-tinta-garis px-1.5 py-1 text-xs" title="Kenaikan minimum per kg">
                                        <div class="w-full rounded-md border border-tinta-halus bg-tinta-latar p-2.5">
                                            <p class="mb-1 text-xs font-semibold text-tinta">
                                                Hanya untuk mode Turun (abaikan bila memilih Naik)
                                            </p>
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <label class="text-xs text-tinta-redup" for="harga-awal-{{ $lot['id_lot'] }}">Harga awal</label>
                                                <input id="harga-awal-{{ $lot['id_lot'] }}" name="harga_awal" type="number" min="1" step="1"
                                                       value="{{ (int) round((float) $lot['harga_pembukaan']) }}"
                                                       class="w-24 border border-tinta-garis px-1.5 py-1 text-xs">
                                                <label class="text-xs text-tinta-redup" for="batas-{{ $lot['id_lot'] }}">Batas bawah</label>
                                                <input id="batas-{{ $lot['id_lot'] }}" name="harga_batas_bawah" type="number" min="1" step="1"
                                                       value="{{ (int) max(100, round((float) $lot['harga_pembukaan'] * 0.5)) }}"
                                                       class="w-24 border border-tinta-garis px-1.5 py-1 text-xs">
                                                <label class="text-xs text-tinta-redup" for="langkah-{{ $lot['id_lot'] }}">Turun/langkah</label>
                                                <input id="langkah-{{ $lot['id_lot'] }}" name="penurunan_per_langkah" type="number" min="1" step="1" value="500"
                                                       class="w-20 border border-tinta-garis px-1.5 py-1 text-xs">
                                                <label class="text-xs text-tinta-redup" for="interval-{{ $lot['id_lot'] }}">Interval (dtk)</label>
                                                <input id="interval-{{ $lot['id_lot'] }}" name="interval_detik" type="number" min="1" max="600" value="5"
                                                       class="w-16 border border-tinta-garis px-1.5 py-1 text-xs">
                                            </div>
                                        </div>
                                        <button class="rounded-md bg-laut px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-laut-tekan">Buka</button>
                                    </form>
                                    <p class="mt-1 text-xs text-tinta-redup">Usulan kenaikan {{ Tampilan::rupiah($lot['usulan_kenaikan']) }}/kg</p>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (count($tidakTerjual ?? []) > 0)
            <div class="mt-6 overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-tinta-halus px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-tinta">Lot tidak terjual</h2>
                </div>
                <p class="border-b border-tinta-halus px-5 py-2 text-xs text-tinta-redup">
                    Lot yang tidak ada penawarnya bisa dilelang ulang dengan harga pembukaan baru.
                    Harga baru dicatat pada jejak audit.
                </p>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-tinta-halus bg-laut-sorot text-left text-xs font-semibold uppercase tracking-wide text-tinta-redup">
                            <tr>
                                <th class="px-5 py-2">Kode lot</th>
                                <th class="px-5 py-2">Jenis / grade</th>
                                <th class="px-5 py-2">Kapal</th>
                                <th class="px-5 py-2 text-right">Berat</th>
                                <th class="px-5 py-2 text-right">Harga terakhir</th>
                                <th class="px-5 py-2 text-right">Peserta</th>
                                <th class="px-5 py-2">Lelang ulang</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-tinta-halus">
                            @foreach ($tidakTerjual as $lot)
                                <tr>
                                    <td class="px-5 py-3 font-medium text-tinta">{{ $lot['kode_lot'] }}</td>
                                    <td class="px-5 py-3 text-tinta">
                                        {{ $lot['nama_jenis'] }}
                                        <span class="ml-1 rounded bg-laut-muda px-2 py-0.5 text-xs font-semibold text-laut">Grade {{ $lot['kode_grade'] }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-tinta-redup">{{ $lot['nama_kapal'] }}</td>
                                    <td class="px-5 py-3 text-right">{{ Tampilan::kg($lot['berat_aktual']) }}</td>
                                    <td class="px-5 py-3 text-right">{{ Tampilan::rupiah($lot['harga_pembukaan']) }}</td>
                                    <td class="px-5 py-3 text-right">{{ $lot['jumlah_peserta'] }}</td>
                                    <td class="px-5 py-3">
                                        <form method="POST" action="{{ route('operator.lot.lelang-ulang', $lot['id_lot']) }}"
                                              class="flex flex-wrap items-center gap-1.5">
                                            @csrf
                                            <input name="harga_pembukaan" type="number" min="1" step="1" required
                                                   value="{{ (int) round((float) $lot['harga_pembukaan'] * 0.9) }}"
                                                   class="w-24 border border-tinta-garis px-1.5 py-1 text-xs"
                                                   title="Harga pembukaan baru per kg"
                                                   aria-label="Harga pembukaan baru untuk {{ $lot['kode_lot'] }}">
                                            <input name="alasan" maxlength="200" placeholder="alasan (opsional)"
                                                   class="w-40 border border-tinta-garis px-1.5 py-1 text-xs"
                                                   aria-label="Alasan lelang ulang {{ $lot['kode_lot'] }}">
                                            <button class="rounded-md bg-[#B54708] px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-amber-800">
                                                Lelang ulang
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="mt-6 rounded-lg border border-tinta-halus bg-white px-5 py-3.5 shadow-sm">
            <p class="text-xs text-tinta-redup">
                Mode <strong>Turun</strong> memakai kolom tambahan pada baris lot: harga awal, harga batas bawah,
                penurunan per langkah, dan interval. Harga awal harus lebih tinggi dari batas bawah; bila tidak,
                sistem menolak dengan pesan yang jelas.
            </p>
        </div>
    </div>
@endsection
