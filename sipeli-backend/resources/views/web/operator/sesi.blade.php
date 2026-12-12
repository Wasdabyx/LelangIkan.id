@php use App\Support\Tampilan; @endphp
@extends('web.layout')

@section('judul', 'Sesi Lelang')
@section('keterangan', 'Sesi aktif hari ini pada TPI Anda')

@section('isi')
    <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
        <div class="border-b border-tinta-halus px-5 py-3.5">
            <h2 class="text-sm font-semibold text-tinta">Sesi aktif dan sesi hari ini</h2>
        </div>
        @if (count($sesi['data']) === 0)
            <p class="px-5 py-10 text-center text-sm text-tinta-redup">Belum ada sesi lelang hari ini.</p>
        @else
            <div class="divide-y divide-tinta-halus">
                @foreach ($sesi['data'] as $s)
                    <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-tinta">{{ $s['lot']['kode_lot'] }}</span>
                                <span class="px-2 py-0.5 text-xs font-semibold {{ Tampilan::warnaStatus($s['status']) }}">{{ Tampilan::labelStatus($s['status']) }}</span>
                                <span class="text-xs text-tinta-redup">mulai {{ Tampilan::waktu($s['waktu_mulai']) }}</span>
                            </div>
                            <div class="text-xs text-tinta-redup">
                                {{ $s['lot']['nama_jenis'] }} grade {{ $s['lot']['kode_grade'] }} &middot;
                                {{ Tampilan::kg($s['lot']['berat_aktual']) }} &middot; {{ $s['lot']['nama_kapal'] }}
                            </div>
                        </div>
                        <div class="flex items-center gap-5 text-right">
                            <div>
                                <div class="text-xs text-tinta-redup">Harga berjalan</div>
                                <div class="font-semibold text-tinta">{{ Tampilan::rupiah($s['harga_tertinggi']) }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-tinta-redup">Penawaran</div>
                                <div class="font-semibold text-tinta">{{ $s['jumlah_penawaran'] }}</div>
                            </div>
                            <a href="{{ route('operator.sesi.pantau', $s['id_sesi']) }}"
                               class="rounded-md border border-laut bg-white px-3 py-1.5 text-xs font-semibold text-laut hover:bg-laut-muda">
                                Pantau
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($sesi['meta']['total_halaman'] > 1)
                <div class="flex items-center justify-between border-t border-tinta-halus px-5 py-3.5 text-xs text-tinta-redup">
                    <span>{{ $sesi['meta']['total'] }} sesi &middot; halaman {{ $sesi['meta']['halaman'] }} dari {{ $sesi['meta']['total_halaman'] }}</span>
                    <span class="flex gap-2">
                        @if ($sesi['meta']['halaman'] > 1)
                            <a href="{{ request()->fullUrlWithQuery(['halaman' => $sesi['meta']['halaman'] - 1]) }}"
                               class="rounded-md border border-laut bg-white px-3 py-1.5 font-semibold text-laut hover:bg-laut-muda">Sebelumnya</a>
                        @endif
                        @if ($sesi['meta']['halaman'] < min($sesi['meta']['total_halaman'], $sesi['meta']['maks_halaman']))
                            <a href="{{ request()->fullUrlWithQuery(['halaman' => $sesi['meta']['halaman'] + 1]) }}"
                               class="rounded-md border border-laut bg-white px-3 py-1.5 font-semibold text-laut hover:bg-laut-muda">Berikutnya</a>
                        @endif
                    </span>
                </div>
            @endif
        @endif
    </div>
@endsection
