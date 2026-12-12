@extends('web.layout')

@section('judul', 'Konfigurasi Sistem')
@section('keterangan', 'Parameter lelang dan TPI yang dapat diubah administrator')

@section('isi')
    {{-- FR-63 + BT-03: lelang jarak jauh bersifat opsional dan dapat dimatikan administrator.
         Mematikan kanal ini TIDAK menghentikan lelang di tempat (penawaran DI_TEMPAT). --}}
    <div class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-tinta">Kanal lelang jarak jauh</h2>
                <p class="mt-1 text-xs text-tinta-redup">
                    Menentukan apakah aplikasi mobile boleh mengirim tawaran. Bila dimatikan,
                    pembeli hanya dapat menawar di tempat melalui operator lelang.
                </p>
            </div>
            <span class="border px-2.5 py-1 text-xs font-semibold {{ $jarakJauhAktif ? 'rounded border-emerald-200 bg-[#ECFDF3] text-[#067647]' : 'rounded border-rose-200 bg-[#FEF3F2] text-[#B42318]' }}">
                {{ $jarakJauhAktif ? 'Dibuka' : 'Dimatikan' }}
            </span>
        </div>
        <form method="POST" action="{{ route('admin.jarak-jauh') }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-tinta-redup" for="aktif">Keadaan kanal</label>
                <select id="aktif" name="aktif" class="mt-1 border border-tinta-garis px-3 py-2 text-sm">
                    <option value="1" @selected($jarakJauhAktif)>Dibuka (aplikasi mobile boleh menawar)</option>
                    <option value="0" @selected(! $jarakJauhAktif)>Dimatikan (hanya lelang di tempat)</option>
                </select>
            </div>
            <button class="rounded-md bg-laut px-3.5 py-2 text-sm font-semibold text-white hover:bg-laut-tekan">Simpan</button>
        </form>
        <p class="mt-2 text-xs text-tinta-redup">
            Setiap perubahan keadaan kanal tercatat otomatis pada jejak audit.
        </p>
    </div>

    <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
        <div class="border-b border-tinta-halus px-5 py-3.5 text-sm font-semibold text-tinta">Parameter aktif</div>
        <div class="divide-y divide-tinta-halus">
            @foreach ($daftar as $k)
                <form method="POST" action="{{ route('admin.konfigurasi.simpan') }}" class="flex flex-wrap items-end gap-3 px-5 py-3">
                    @csrf
                    <input type="hidden" name="kunci" value="{{ $k->getKunci() }}">
                    <div class="min-w-48 flex-1">
                        <div class="text-sm font-medium text-tinta">{{ $k->getKunci() }}</div>
                        <div class="text-xs text-tinta-redup">{{ $k->deskripsi }}</div>
                    </div>
                    <div>
                        <label class="block text-xs text-tinta-redup" for="nilai-{{ $k->getKunci() }}">Nilai</label>
                        <input id="nilai-{{ $k->getKunci() }}" name="nilai" value="{{ $k->getNilai() }}" maxlength="100"
                               class="mt-1 w-40 border border-tinta-garis px-2 py-1 text-sm">
                    </div>
                    <button class="rounded-md bg-laut px-3 py-1.5 text-xs font-semibold text-white hover:bg-laut-tekan">Simpan</button>
                </form>
            @endforeach
        </div>
        <p class="border-t border-tinta-halus px-5 py-3.5 text-xs text-tinta-redup">
            Perubahan konfigurasi tercatat pada jejak audit beserta nilai sebelum dan sesudahnya.
            <code>ambang_selisih_berat</code> dipakai penimbangan untuk menandai lot yang perlu verifikasi,
            sedangkan <code>durasi_lelang_bawaan</code> menjadi nilai awal durasi sesi pada dasbor operator.
        </p>
    </div>
@endsection
