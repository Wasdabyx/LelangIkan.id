@php use App\Support\Tampilan; @endphp
@extends('web.layout')

@section('judul', 'Data Master')
@section('keterangan', 'Jenis ikan, grade mutu, tarif retribusi, kapal, pemilik kapal, dan TPI')

@section('isi')
    @php
        $labelEntitas = [
            'jenis-ikan'      => 'Jenis Ikan',
            'grade-mutu'      => 'Grade Mutu',
            'tarif-retribusi' => 'Tarif Retribusi',
            'kapal'           => 'Kapal',
            'pemilik-kapal'   => 'Pemilik Kapal',
            'tpi'             => 'TPI',
        ];

        $kunciUtama = [
            'jenis-ikan'      => 'id_jenis',
            'grade-mutu'      => 'id_grade',
            'tarif-retribusi' => 'id_tarif',
            'kapal'           => 'id_kapal',
            'pemilik-kapal'   => 'id_pemilik',
            'tpi'             => 'id_tpi',
        ];

        $skemaField = [
            'jenis-ikan' => [
                ['nama_jenis', 'Nama jenis', 'text', true, null],
                ['nama_ilmiah', 'Nama ilmiah', 'text', false, null],
                ['kategori', 'Kategori', 'select', true, [
                    'PELAGIS_BESAR' => 'Pelagis Besar',
                    'PELAGIS_KECIL' => 'Pelagis Kecil',
                    'DEMERSAL'      => 'Demersal',
                    'KRUSTASEA'     => 'Krustasea',
                    'MOLUSKA'       => 'Moluska',
                    'LAINNYA'       => 'Lainnya',
                ]],
                ['satuan', 'Satuan', 'select', true, ['KG' => 'Kilogram (KG)', 'EKOR' => 'Ekor']],
                ['status', 'Status', 'select', true, ['1' => 'Aktif', '0' => 'Nonaktif']],
            ],
            'grade-mutu' => [
                ['kode_grade', 'Kode grade', 'text', true, null],
                ['deskripsi', 'Deskripsi', 'text', false, null],
                ['faktor_harga', 'Faktor harga', 'number_dec', true, null],
            ],
            'tarif-retribusi' => [
                ['nama', 'Nama tarif', 'text', true, null],
                ['persentase', 'Persentase (%)', 'number_dec', true, null],
                ['nominal_minimum', 'Nominal minimum (Rp)', 'number_int', true, null],
                ['berlaku_mulai', 'Berlaku mulai', 'date', true, null],
                ['berlaku_sampai', 'Berlaku sampai', 'date', false, null],
                ['status', 'Status', 'select', true, ['1' => 'Aktif', '0' => 'Nonaktif']],
            ],
            'kapal' => [
                ['nama_kapal', 'Nama kapal', 'text', true, null],
                ['nomor_registrasi', 'No. registrasi', 'text', true, null],
                ['gt', 'Bobot (GT)', 'number_dec', false, null],
                ['id_pemilik', 'ID pemilik', 'number_int', true, null],
                ['status', 'Status', 'select', true, ['AKTIF' => 'Aktif', 'NONAKTIF' => 'Nonaktif']],
            ],
            'pemilik-kapal' => [
                ['nama', 'Nama pemilik', 'text', true, null],
                ['nik', 'NIK (16 digit)', 'text', true, null],
                ['no_telepon', 'No. telepon', 'text', false, null],
                ['alamat', 'Alamat', 'text', false, null],
                ['no_rekening', 'No. rekening', 'text', false, null],
                ['nama_bank', 'Nama bank', 'text', false, null],
            ],
            'tpi' => [
                ['kode_tpi', 'Kode TPI', 'text', true, null],
                ['nama_tpi', 'Nama TPI', 'text', true, null],
                ['alamat', 'Alamat', 'text', false, null],
                ['kabupaten', 'Kabupaten/Kota', 'text', false, null],
                ['kapasitas_ton', 'Kapasitas (ton)', 'number_dec', false, null],
                ['jam_operasi', 'Jam operasi', 'text', false, null],
            ],
        ];
    @endphp

    <div class="space-y-5">
        @foreach ($entitas as $kunci => $baris)
            @php
                $pk = $kunciUtama[$kunci] ?? 'id';
                $fields = $skemaField[$kunci] ?? [];
            @endphp
            <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-tinta-halus px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-tinta">{{ $labelEntitas[$kunci] ?? $kunci }}</h2>
                </div>

                @if (count($baris) === 0)
                    <p class="px-5 py-4 text-sm text-tinta-redup">Belum ada data.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-tinta-halus bg-laut-sorot text-left text-xs font-semibold uppercase tracking-wide text-tinta-redup">
                                <tr>
                                    <th class="px-4 py-2">ID</th>
                                    @foreach ($fields as [$kolom, $label])
                                        <th class="px-4 py-2">{{ $label }}</th>
                                    @endforeach
                                    <th class="px-4 py-2">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-tinta-halus">
                                @foreach ($baris as $r)
                                    @php
                                        $idBaris = $r[$pk];
                                        $idPanelEdit = 'ubah-' . $kunci . '-' . $idBaris;
                                    @endphp
                                    <tr class="hover:bg-laut-sorot/70">
                                        <td class="px-4 py-2 font-mono text-xs text-tinta-redup">#{{ $idBaris }}</td>
                                        @foreach ($fields as [$kolom, $label, $tipe, $wajib, $opsi])
                                            @php $nilai = $r[$kolom] ?? null; @endphp
                                            <td class="px-4 py-2 text-tinta">
                                                @if ($kolom === 'status')
                                                    @php
                                                        $aktif = in_array((string) $nilai, ['1', 'AKTIF'], true);
                                                    @endphp
                                                    <span class="border px-2 py-0.5 text-xs font-semibold {{ $aktif ? 'rounded border-emerald-200 bg-[#ECFDF3] text-[#067647]' : 'rounded border-rose-200 bg-[#FEF3F2] text-[#B42318]' }}">
                                                        {{ $aktif ? 'Aktif' : 'Nonaktif' }}
                                                    </span>
                                                @elseif ($opsi && isset($opsi[(string) $nilai]))
                                                    {{ $opsi[(string) $nilai] }}
                                                @elseif (in_array($tipe, ['number_dec', 'number_int'], true) && $nilai !== null && is_numeric($nilai) && ! in_array($kolom, ['id_pemilik'], true))
                                                    {{ Tampilan::angka($nilai, str_contains((string) $nilai, '.') ? 2 : 0) }}
                                                @else
                                                    {{ $nilai !== null && $nilai !== '' ? $nilai : '-' }}
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="px-4 py-2">
                                            <button type="button"
                                                    onclick="const el = document.getElementById('{{ $idPanelEdit }}'); el.hidden = !el.hidden;"
                                                    class="rounded-md border border-laut bg-white px-2.5 py-1 text-xs font-semibold text-laut hover:bg-laut-muda">
                                                Ubah
                                            </button>
                                        </td>
                                    </tr>
                                    <tr id="{{ $idPanelEdit }}" hidden class="bg-laut-sorot">
                                        <td colspan="{{ count($fields) + 2 }}" class="border-t border-slate-300 px-5 py-3">
                                            <form method="POST" action="{{ route('admin.master.perbarui', [$kunci, $idBaris]) }}" class="flex flex-wrap items-end gap-2">
                                                @csrf
                                                @foreach ($fields as [$kolom, $label, $tipe, $wajib, $opsi])
                                                    @php $nilaiLama = $r[$kolom] ?? ''; @endphp
                                                    <div>
                                                        <label class="block text-xs font-medium text-tinta">{{ $label }}</label>
                                                        @if ($tipe === 'select')
                                                            <select name="{{ $kolom }}" class="mt-1 border border-tinta-garis bg-white px-2 py-1 text-xs">
                                                                @foreach ($opsi as $val => $teks)
                                                                    <option value="{{ $val }}" @selected((string) $nilaiLama === (string) $val)>{{ $teks }}</option>
                                                                @endforeach
                                                            </select>
                                                        @elseif ($tipe === 'date')
                                                            <input type="date" name="{{ $kolom }}" value="{{ $nilaiLama }}" @if ($wajib) required @endif
                                                                   class="mt-1 border border-tinta-garis bg-white px-2 py-1 text-xs">
                                                        @elseif ($tipe === 'number_dec')
                                                            <input type="number" step="0.01" name="{{ $kolom }}" value="{{ $nilaiLama }}" @if ($wajib) required @endif
                                                                   class="mt-1 w-32 border border-tinta-garis bg-white px-2 py-1 text-xs">
                                                        @elseif ($tipe === 'number_int')
                                                            <input type="number" step="1" name="{{ $kolom }}" value="{{ $nilaiLama }}" @if ($wajib) required @endif
                                                                   class="mt-1 w-32 border border-tinta-garis bg-white px-2 py-1 text-xs">
                                                        @else
                                                            <input type="text" name="{{ $kolom }}" value="{{ $nilaiLama }}" @if ($wajib) required @endif
                                                                   class="mt-1 w-40 border border-tinta-garis bg-white px-2 py-1 text-xs">
                                                        @endif
                                                    </div>
                                                @endforeach
                                                <button class="rounded-md bg-laut px-3 py-1.5 text-xs font-semibold text-white hover:bg-laut-tekan">Simpan perubahan</button>
                                                <button type="button"
                                                        onclick="document.getElementById('{{ $idPanelEdit }}').hidden = true;"
                                                        class="rounded-md border border-tinta-garis bg-white px-3 py-1.5 text-xs font-semibold text-tinta-redup hover:bg-tinta-latar">Batal</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <details class="border-t border-tinta-halus px-5 py-3.5 text-sm">
                    <summary class="cursor-pointer text-xs font-semibold text-tinta">+ Tambah data {{ $labelEntitas[$kunci] ?? $kunci }}</summary>
                    <form method="POST" action="{{ route('admin.master.simpan', $kunci) }}" class="mt-3 flex flex-wrap items-end gap-2">
                        @csrf
                        @foreach ($fields as [$kolom, $label, $tipe, $wajib, $opsi])
                            <div>
                                <label class="block text-xs font-medium text-tinta">{{ $label }}</label>
                                @if ($tipe === 'select')
                                    <select name="{{ $kolom }}" class="mt-1 border border-tinta-garis bg-white px-2 py-1 text-xs">
                                        @foreach ($opsi as $val => $teks)
                                            <option value="{{ $val }}">{{ $teks }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($tipe === 'date')
                                    <input type="date" name="{{ $kolom }}" @if ($wajib) required @endif
                                           class="mt-1 border border-tinta-garis bg-white px-2 py-1 text-xs">
                                @elseif ($tipe === 'number_dec')
                                    <input type="number" step="0.01" name="{{ $kolom }}" @if ($wajib) required @endif
                                           class="mt-1 w-32 border border-tinta-garis bg-white px-2 py-1 text-xs">
                                @elseif ($tipe === 'number_int')
                                    <input type="number" step="1" name="{{ $kolom }}" @if ($wajib) required @endif
                                           class="mt-1 w-32 border border-tinta-garis bg-white px-2 py-1 text-xs">
                                @else
                                    <input type="text" name="{{ $kolom }}" @if ($wajib) required @endif
                                           class="mt-1 w-40 border border-tinta-garis bg-white px-2 py-1 text-xs">
                                @endif
                            </div>
                        @endforeach
                        <button class="rounded-md bg-laut px-3 py-1.5 text-xs font-semibold text-white hover:bg-laut-tekan">Simpan</button>
                    </form>
                    <p class="mt-2 text-xs text-tinta-redup">
                        Data yang sudah dipakai transaksi tidak dihapus agar riwayat tetap utuh; gunakan status Nonaktif bila tidak lagi digunakan. Setiap penambahan dan perubahan dicatat pada jejak audit.
                    </p>
                </details>
            </div>
        @endforeach
    </div>
@endsection
