@php use App\Support\Tampilan; @endphp
@extends('web.layout')

@section('judul', 'Kartu Nelayan (QR)')
@section('keterangan', 'Penerbitan dan pemblokiran Kartu Nelayan ber-QR untuk pendataan kedatangan kapal')

@section('isi')
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-tinta">Terbitkan kartu baru</h2>
            <p class="mt-1 text-xs text-tinta-redup">
                Satu pemilik kapal memiliki maksimal satu kartu berstatus AKTIF dengan masa berlaku 3 tahun.
            </p>
            <form method="POST" action="{{ route('admin.kartu.terbitkan') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-tinta-redup" for="id_pemilik">Pemilik Kapal</label>
                    <select id="id_pemilik" name="id_pemilik" required class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                        <option value="">-- Pilih pemilik kapal --</option>
                        @foreach ($pemilik as $pm)
                            <option value="{{ $pm->id_pemilik }}">{{ $pm->nama }} ({{ $pm->nik }})</option>
                        @endforeach
                    </select>
                </div>
                <button class="w-full rounded-md bg-laut px-3.5 py-2 text-sm font-semibold text-white hover:bg-laut-tekan">
                    Terbitkan Kartu QR
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 space-y-4">
            <form method="GET" class="flex flex-wrap items-end gap-2.5 rounded-lg border border-tinta-halus bg-white px-5 py-3.5 shadow-sm">
                <div class="flex-1">
                    <label class="block text-xs font-medium text-tinta-redup" for="cari">Cari nomor kartu atau nama pemilik</label>
                    <input id="cari" name="cari" value="{{ $cari }}" placeholder="mis. NLY-26 atau Haji"
                           class="mt-1 w-full border border-tinta-garis px-3 py-1.5 text-sm">
                </div>
                <button class="rounded-md bg-laut px-3.5 py-2 text-sm font-semibold text-white hover:bg-laut-tekan">Cari</button>
                <a href="{{ route('admin.kartu') }}" class="rounded-md border border-laut bg-white px-3.5 py-2 text-sm font-semibold text-laut hover:bg-laut-muda">Reset</a>
            </form>

            <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
                <div class="border-b border-tinta-halus px-5 py-3.5 text-sm font-semibold text-tinta">
                    Daftar Kartu Nelayan
                </div>
                @if (count($daftar) === 0)
                    <p class="px-5 py-8 text-center text-sm text-tinta-redup">Belum ada kartu nelayan.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-tinta-halus bg-laut-sorot text-left text-xs font-semibold uppercase tracking-wide text-tinta-redup">
                                <tr>
                                    <th class="px-4 py-2">Nomor Kartu</th>
                                    <th class="px-4 py-2">Pemilik</th>
                                    <th class="px-4 py-2">Masa Berlaku</th>
                                    <th class="px-4 py-2">Token QR</th>
                                    <th class="px-4 py-2">Status</th>
                                    <th class="px-4 py-2">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-tinta-halus">
                                @foreach ($daftar as $k)
                                    <tr class="align-top">
                                        <td class="px-4 py-2.5 font-mono text-xs font-semibold text-tinta">{{ $k->nomor_kartu }}</td>
                                        <td class="px-4 py-2.5">{{ $k->pemilik?->nama ?? '-' }}</td>
                                        <td class="px-4 py-2.5 text-xs text-tinta-redup">{{ $k->berlaku_sampai?->format('Y-m-d') }}</td>
                                        <td class="px-4 py-2.5 font-mono text-[11px] text-tinta-redup">
                                            <span title="{{ $k->token_qr }}">{{ substr($k->token_qr, 0, 14) }}&hellip;</span>
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <span class="px-2 py-0.5 text-xs font-semibold {{ Tampilan::warnaStatus($k->status) }}">{{ Tampilan::labelStatus($k->status) }}</span>
                                            @if ($k->alasan_blokir)
                                                <div class="mt-1 text-xs text-rose-700">{{ $k->alasan_blokir }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2.5">
                                            @if ($k->status === 'AKTIF')
                                                <form method="POST" action="{{ route('admin.kartu.blokir', $k->id_kartu) }}" class="flex flex-wrap gap-1">
                                                    @csrf
                                                    <input name="alasan" required minlength="5" maxlength="200" placeholder="Alasan blokir"
                                                           class="w-36 border border-tinta-garis px-2 py-1 text-xs">
                                                    <button class="rounded-md bg-[#B42318] px-2.5 py-1 text-xs font-semibold text-white hover:bg-rose-800">Blokir</button>
                                                </form>
                                            @elseif ($k->status === 'DIBLOKIR')
                                                <form method="POST" action="{{ route('admin.kartu.aktifkan', $k->id_kartu) }}">
                                                    @csrf
                                                    <button class="rounded-md bg-[#067647] px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Aktifkan</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
