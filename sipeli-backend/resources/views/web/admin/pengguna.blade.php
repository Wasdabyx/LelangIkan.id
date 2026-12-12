@php use App\Support\Tampilan; @endphp
@extends('web.layout')

@section('judul', 'Pengguna & Peran')
@section('keterangan', 'Akun petugas, peran, penugasan TPI, penyuntingan, serta aktivasi dan penonaktifan')

@section('isi')
    @php
        $daftarTpi = \App\Models\Tpi::orderBy('id_tpi')->get();
    @endphp

    <form method="GET" class="flex flex-wrap items-end gap-2.5 rounded-lg border border-tinta-halus bg-white px-5 py-3.5 shadow-sm">
        <div class="min-w-64 flex-1">
            <label class="block text-xs font-medium text-tinta-redup" for="cari">Cari nama atau nama pengguna (min. 3 karakter)</label>
            <input id="cari" name="cari" value="{{ $cari }}" class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
        </div>
        <button class="rounded-md bg-laut px-3.5 py-2 text-sm font-semibold text-white hover:bg-laut-tekan">Cari</button>
    </form>

    <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
        <div class="border-b border-tinta-halus px-5 py-3.5 text-sm font-semibold text-tinta">Daftar pengguna</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-tinta-halus bg-laut-sorot text-left text-xs font-semibold uppercase tracking-wide text-tinta-redup">
                    <tr>
                        <th class="px-4 py-2">Nama</th>
                        <th class="px-4 py-2">Nama pengguna</th>
                        <th class="px-4 py-2">Surel</th>
                        <th class="px-4 py-2">Peran</th>
                        <th class="px-4 py-2">TPI</th>
                        <th class="px-4 py-2">Status</th>
                        <th class="px-4 py-2">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-tinta-halus">
                    @foreach ($daftar as $p)
                        @php $idEdit = 'ubah-pengguna-' . $p->getIdPengguna(); @endphp
                        <tr class="hover:bg-laut-sorot/70">
                            <td class="px-4 py-2 font-medium text-tinta">{{ $p->getNamaLengkap() }}</td>
                            <td class="px-4 py-2 text-tinta-redup">{{ $p->nama_pengguna }}</td>
                            <td class="px-4 py-2 text-tinta-redup">{{ $p->surel }}</td>
                            <td class="px-4 py-2">{{ $p->peran?->nama_peran }}</td>
                            <td class="px-4 py-2 text-tinta-redup">{{ $p->tpi?->getNamaTpi() ?? '-' }}</td>
                            <td class="px-4 py-2">
                                <span class="border px-2 py-0.5 text-xs font-semibold {{ $p->status_aktif ? 'rounded border-emerald-200 bg-[#ECFDF3] text-[#067647]' : 'rounded border-rose-200 bg-[#FEF3F2] text-[#B42318]' }}">
                                    {{ $p->status_aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button"
                                            onclick="const el = document.getElementById('{{ $idEdit }}'); el.hidden = !el.hidden;"
                                            class="rounded-md border border-laut bg-white px-2.5 py-1 text-xs font-semibold text-laut hover:bg-laut-muda">
                                        Ubah
                                    </button>
                                    <form method="POST" action="{{ route('admin.pengguna.status', $p->getIdPengguna()) }}">
                                        @csrf
                                        @if ($p->status_aktif)
                                            <button name="aksi" value="nonaktifkan"
                                                    class="rounded-md border border-[#B42318] bg-white px-2.5 py-1 text-xs font-semibold text-[#B42318] hover:bg-[#FEF3F2]">Nonaktifkan</button>
                                        @else
                                            <button name="aksi" value="aktifkan"
                                                    class="rounded-md border border-[#067647] bg-white px-2.5 py-1 text-xs font-semibold text-[#067647] hover:bg-[#ECFDF3]">Aktifkan</button>
                                        @endif
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr id="{{ $idEdit }}" hidden class="bg-laut-sorot">
                            <td colspan="7" class="border-t border-slate-300 px-5 py-3">
                                <form method="POST" action="{{ route('admin.pengguna.perbarui', $p->getIdPengguna()) }}" class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-medium text-tinta">Nama lengkap</label>
                                        <input name="nama_lengkap" value="{{ $p->getNamaLengkap() }}" required
                                               class="mt-1 w-full border border-tinta-garis bg-white px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-tinta">Surel</label>
                                        <input name="surel" type="email" value="{{ $p->surel }}" required
                                               class="mt-1 w-full border border-tinta-garis bg-white px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-tinta">NIK (16 digit, opsional)</label>
                                        <input name="nik" value="{{ $p->nik }}" maxlength="16"
                                               class="mt-1 w-full border border-tinta-garis bg-white px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-tinta">No. HP (opsional)</label>
                                        <input name="no_hp" value="{{ $p->no_hp }}" maxlength="15"
                                               class="mt-1 w-full border border-tinta-garis bg-white px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-tinta">Peran</label>
                                        <select name="id_peran" class="mt-1 w-full border border-tinta-garis bg-white px-2.5 py-1.5 text-xs">
                                            @foreach (\App\Enums\KodePeran::cases() as $kode)
                                                <option value="{{ $kode->value }}" @selected((int) $p->getIdPeran() === $kode->value)>{{ $kode->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-tinta">Penugasan TPI</label>
                                        <select name="id_tpi" class="mt-1 w-full border border-tinta-garis bg-white px-2.5 py-1.5 text-xs">
                                            <option value="">Pusat (tanpa TPI khusus)</option>
                                            @foreach ($daftarTpi as $tpi)
                                                <option value="{{ $tpi->id_tpi }}" @selected((int) $p->getIdTpi() === (int) $tpi->id_tpi)>{{ $tpi->getNamaTpi() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-tinta">Kata sandi baru (kosongkan bila tetap)</label>
                                        <input name="kata_sandi" type="password" placeholder="Min. 8 karakter"
                                               class="mt-1 w-full border border-tinta-garis bg-white px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div class="flex items-end gap-2">
                                        <button class="rounded-md bg-laut px-3 py-1.5 text-xs font-semibold text-white hover:bg-laut-tekan">Simpan perubahan</button>
                                        <button type="button"
                                                onclick="document.getElementById('{{ $idEdit }}').hidden = true;"
                                                class="rounded-md border border-tinta-garis bg-white px-3 py-1.5 text-xs font-semibold text-tinta-redup hover:bg-tinta-latar">Batal</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="border-t border-tinta-halus px-5 py-3.5 text-xs text-tinta-redup">
            Penonaktifan tidak menghapus data: seluruh transaksi historis tetap utuh dan token perangkat dicabut. Setiap perubahan peran, penugasan TPI, atau data akun tercatat pada jejak audit.
        </p>
    </div>

    <div class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-tinta">Buat pengguna baru</h2>
        <form method="POST" action="{{ route('admin.pengguna.simpan') }}" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            @foreach ([
                ['nama_lengkap', 'Nama lengkap', 'text', true],
                ['nama_pengguna', 'Nama pengguna', 'text', true],
                ['surel', 'Surel', 'email', true],
                ['nik', 'NIK (16 digit, opsional)', 'text', false],
                ['no_hp', 'No. HP (opsional)', 'text', false],
                ['kata_sandi', 'Kata sandi (min. 8)', 'password', true],
            ] as [$nama, $label, $tipe, $wajib])
                <div>
                    <label class="block text-xs font-medium text-tinta-redup" for="{{ $nama }}">{{ $label }}</label>
                    <input id="{{ $nama }}" name="{{ $nama }}" type="{{ $tipe }}" @if ($wajib) required @endif
                           class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                </div>
            @endforeach
            <div>
                <label class="block text-xs font-medium text-tinta-redup" for="id_peran">Peran</label>
                <select id="id_peran" name="id_peran" class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                    @foreach (\App\Enums\KodePeran::cases() as $kode)
                        <option value="{{ $kode->value }}">{{ $kode->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-tinta-redup" for="id_tpi">TPI</label>
                <select id="id_tpi" name="id_tpi" class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                    @foreach ($daftarTpi as $tpi)
                        <option value="{{ $tpi->id_tpi }}">{{ $tpi->getNamaTpi() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <button class="rounded-md bg-laut px-4 py-2 text-sm font-semibold text-white hover:bg-laut-tekan">Buat pengguna</button>
            </div>
        </form>
    </div>
@endsection
