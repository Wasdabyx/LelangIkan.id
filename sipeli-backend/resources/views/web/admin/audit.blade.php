@php use App\Support\Tampilan; @endphp
@extends('web.layout')

@section('judul', 'Jejak Audit')
@section('keterangan', 'Pencatatan aksi pengguna beserta data dan waktu perubahan')

@section('isi')
    <form method="GET" class="flex flex-wrap items-end gap-2.5 rounded-lg border border-tinta-halus bg-white px-5 py-3.5 shadow-sm">
        <div>
            <label class="block text-xs font-medium text-tinta-redup" for="id_pengguna">Pengguna</label>
            <select id="id_pengguna" name="id_pengguna" class="mt-1 w-44 border border-tinta-garis px-2.5 py-1.5 text-sm">
                <option value="">Semua pengguna</option>
                @foreach ($pengguna ?? [] as $u)
                    <option value="{{ $u->id_pengguna }}" @selected((int) ($filter['id_pengguna'] ?? 0) === (int) $u->id_pengguna)>
                        {{ $u->nama_lengkap }} ({{ $u->nama_pengguna }})
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-tinta-redup" for="entitas">Entitas</label>
            <input id="entitas" name="entitas" value="{{ $filter['entitas'] ?? '' }}" placeholder="mis. transaksi_penjualan"
                   class="mt-1 w-44 border border-tinta-garis px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-tinta-redup" for="aksi">Aksi</label>
            <input id="aksi" name="aksi" value="{{ $filter['aksi'] ?? '' }}" placeholder="mis. masuk_web"
                   class="mt-1 w-40 border border-tinta-garis px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-tinta-redup" for="dari">Dari</label>
            <input id="dari" type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" class="mt-1 border border-tinta-garis px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-tinta-redup" for="sampai">Sampai</label>
            <input id="sampai" type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" class="mt-1 border border-tinta-garis px-3 py-1.5 text-sm">
        </div>
        <button class="rounded-md bg-laut px-3.5 py-2 text-sm font-semibold text-white hover:bg-laut-tekan">Saring</button>
        <a href="{{ route('admin.audit.csv', array_filter($filter ?? [])) }}"
           class="rounded-md border border-laut bg-white px-3.5 py-2 text-sm font-semibold text-laut hover:bg-laut-muda">Ekspor CSV</a>
        <a href="{{ route('admin.audit') }}" class="rounded-md border border-laut bg-white px-3.5 py-2 text-sm font-semibold text-laut hover:bg-laut-muda">Reset</a>
    </form>

    <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
        <div class="border-b border-tinta-halus px-5 py-3.5 text-sm font-semibold text-tinta">Catatan audit</div>
        @if (count($baris) === 0)
            <p class="px-5 py-10 text-center text-sm text-tinta-redup">Tidak ada catatan yang sesuai saringan.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-tinta-halus bg-laut-sorot text-left text-xs font-semibold uppercase tracking-wide text-tinta-redup">
                        <tr>
                            <th class="px-4 py-2">Waktu</th><th class="px-4 py-2">Pengguna</th><th class="px-4 py-2">Aksi</th>
                            <th class="px-4 py-2">Entitas</th><th class="px-4 py-2">ID</th><th class="px-4 py-2">Perubahan</th><th class="px-4 py-2">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-tinta-halus">
                        @foreach ($baris as $b)
                            <tr class="align-top hover:bg-laut-sorot/70">
                                <td class="whitespace-nowrap px-4 py-2 text-xs text-tinta-redup">{{ Tampilan::waktu($b['waktu']) }}</td>
                                <td class="px-4 py-2">
                                    <div class="font-medium text-tinta">{{ $b['pengguna'] }}</div>
                                    <div class="text-xs text-tinta-redup">{{ $b['nama_pengguna'] ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-2 font-mono text-xs">{{ $b['aksi'] }}</td>
                                <td class="px-4 py-2 text-tinta-redup">{{ $b['entitas'] }}</td>
                                <td class="px-4 py-2 text-tinta-redup">{{ $b['id_entitas'] ?? '-' }}</td>
                                <td class="px-4 py-2 text-xs text-tinta-redup">
                                    @if ($b['data_sesudah'])
                                        <code class="break-all">{{ json_encode($b['data_sesudah'], JSON_UNESCAPED_UNICODE) }}</code>
                                    @elseif ($b['data_sebelum'])
                                        <span class="text-tinta-redup">sebelum: </span><code class="break-all">{{ json_encode($b['data_sebelum'], JSON_UNESCAPED_UNICODE) }}</code>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-xs text-tinta-redup">{{ $b['alamat_ip'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
