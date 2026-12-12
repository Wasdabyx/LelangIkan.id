@php use App\Support\Tampilan; @endphp
@extends('web.layout')

@section('judul', 'Persetujuan Penyesuaian Saldo')
@section('keterangan', 'Mutasi penyesuaian kasir yang menunggu keputusan pimpinan')

@section('isi')
    <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-tinta-halus px-5 py-3.5">
            <h2 class="text-sm font-semibold text-tinta">Menunggu persetujuan</h2>
        </div>

        @if (count($daftar) === 0)
            <p class="px-5 py-10 text-center text-sm text-tinta-redup">Tidak ada penyesuaian saldo yang menunggu.</p>
        @else
            <div class="divide-y divide-tinta-halus">
                @foreach ($daftar as $m)
                    <div class="px-5 py-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="font-medium text-tinta">{{ $m['nama_pembeli'] }}</div>
                                <div class="text-xs text-tinta-redup">
                                    Diajukan {{ $m['nama_kasir'] }} &middot; {{ Tampilan::waktu($m['waktu']) }}
                                </div>
                                <div class="mt-1 text-sm text-tinta">
                                    {{ $m['arah'] === 'KREDIT' ? 'Tambah' : 'Kurangi' }} saldo
                                    <strong>{{ Tampilan::rupiah($m['nominal']) }}</strong>
                                    - {{ $m['keterangan'] }}
                                </div>
                                <div class="text-xs text-tinta-redup">Saldo sekarang {{ Tampilan::rupiah($m['saldo_sekarang']) }}</div>
                            </div>
                            <form method="POST" action="{{ route('pimpinan.penyesuaian.putuskan', $m['id_mutasi']) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <div>
                                    <label class="block text-xs text-tinta-redup">Catatan</label>
                                    <input name="catatan" maxlength="200" placeholder="opsional"
                                           class="mt-1 w-44 border border-tinta-garis px-2 py-1 text-xs">
                                </div>
                                <button name="keputusan" value="SETUJU"
                                        class="rounded-md bg-[#067647] px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Setujui</button>
                                <button name="keputusan" value="TOLAK"
                                        class="rounded-md bg-[#B42318] px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-800">Tolak</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <p class="text-xs text-tinta-redup">
        Keputusan pimpinan dicatat pada jejak audit bersama nominal, arah, dan alasan pengajuan kasir.
    </p>
@endsection
