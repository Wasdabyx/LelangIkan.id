@php use App\Support\Tampilan; @endphp
@extends('web.layout')

@section('judul', 'Kartu Nelayan (QR)')
@section('keterangan', 'Penerbitan dan pemblokiran Kartu Nelayan ber-QR untuk pendataan kedatangan kapal (UC-11 FR-66)')

@section('isi')
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-500 bg-white p-5">
            <h2 class="text-sm font-semibold text-slate-900">Terbitkan kartu baru</h2>
            <p class="mt-1 text-xs text-slate-600">
                Satu pemilik kapal memiliki maksimal satu kartu berstatus AKTIF dengan masa berlaku 3 tahun.
            </p>
            <form method="POST" action="{{ route('admin.kartu.terbitkan') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600" for="id_pemilik">Pemilik Kapal</label>
                    <select id="id_pemilik" name="id_pemilik" required class="mt-1 w-full rounded-lg border border-slate-500 px-3 py-2 text-sm">
                        <option value="">-- Pilih pemilik kapal --</option>
                        @foreach ($pemilik as $pm)
                            <option value="{{ $pm->id_pemilik }}">{{ $pm->nama }} ({{ $pm->nik }})</option>
                        @endforeach
                    </select>
                </div>
                <button class="w-full rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Terbitkan Kartu QR
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 space-y-4">
            <form method="GET" class="flex flex-wrap items-end gap-2 rounded-xl border border-slate-500 bg-white px-5 py-3">
                <div class="flex-1">
                    <label class="block text-xs font-medium text-slate-600" for="cari">Cari nomor kartu atau nama pemilik</label>
                    <input id="cari" name="cari" value="{{ $cari }}" placeholder="mis. NLY-26 atau Haji"
                           class="mt-1 w-full rounded-lg border border-slate-500 px-3 py-1.5 text-sm">
                </div>
                <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Cari</button>
                <a href="{{ route('admin.kartu') }}" class="rounded-lg border border-slate-500 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Reset</a>
            </form>

            <div class="rounded-xl border border-slate-500 bg-white">
                <div class="border-b border-slate-500 px-5 py-3 text-sm font-semibold text-slate-900">
                    Daftar Kartu Nelayan ({{ count($daftar) }})
                </div>
                @if (count($daftar) === 0)
                    <p class="px-5 py-8 text-center text-sm text-slate-600">Belum ada kartu nelayan.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th class="px-4 py-2">Nomor Kartu</th>
                                    <th class="px-4 py-2">Pemilik</th>
                                    <th class="px-4 py-2">Masa Berlaku</th>
                                    <th class="px-4 py-2">Token QR</th>
                                    <th class="px-4 py-2">Status</th>
                                    <th class="px-4 py-2">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($daftar as $k)
                                    <tr class="align-top">
                                        <td class="px-4 py-2.5 font-mono text-xs font-semibold text-slate-900">{{ $k->nomor_kartu }}</td>
                                        <td class="px-4 py-2.5">{{ $k->pemilik?->nama ?? '-' }}</td>
                                        <td class="px-4 py-2.5 text-xs text-slate-600">{{ $k->berlaku_sampai?->format('Y-m-d') }}</td>
                                        <td class="px-4 py-2.5 font-mono text-[11px] text-slate-600">
                                            <span title="{{ $k->token_qr }}">{{ substr($k->token_qr, 0, 14) }}&hellip;</span>
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ Tampilan::warnaStatus($k->status) }}">{{ $k->status }}</span>
                                            @if ($k->alasan_blokir)
                                                <div class="mt-1 text-xs text-rose-700">{{ $k->alasan_blokir }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2.5">
                                            @if ($k->status === 'AKTIF')
                                                <form method="POST" action="{{ route('admin.kartu.blokir', $k->id_kartu) }}" class="flex flex-wrap gap-1">
                                                    @csrf
                                                    <input name="alasan" required minlength="5" maxlength="200" placeholder="Alasan blokir"
                                                           class="w-36 rounded border border-slate-500 px-2 py-1 text-xs">
                                                    <button class="rounded bg-rose-600 px-2 py-1 text-xs font-semibold text-white hover:bg-rose-700">Blokir</button>
                                                </form>
                                            @elseif ($k->status === 'DIBLOKIR')
                                                <form method="POST" action="{{ route('admin.kartu.aktifkan', $k->id_kartu) }}">
                                                    @csrf
                                                    <button class="rounded bg-emerald-700 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-800">Aktifkan</button>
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
