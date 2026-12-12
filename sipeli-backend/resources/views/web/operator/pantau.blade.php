@php use App\Support\Tampilan; @endphp
@extends('web.layout')

@section('judul', 'Pemantauan Sesi Lelang')
@section('keterangan', 'Diperbarui otomatis setiap detik selama sesi berjalan')

@section('isi')
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-5">
            <div class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-semibold text-tinta" id="kode-lot">{{ $awal['lot']['kode_lot'] }}</h2>
                            <span id="lencana-status" class="px-2 py-0.5 text-xs font-semibold {{ Tampilan::warnaStatus($awal['status']) }}">{{ Tampilan::labelStatus($awal['status']) }}</span>
                            <span class="rounded border border-slate-200 bg-[#F2F4F7] px-2 py-0.5 text-xs font-semibold text-[#344054]" id="lencana-mode">{{ Tampilan::labelStatus($awal['mode']) }}</span>
                        </div>
                        <p class="mt-1 text-sm text-tinta-redup" id="ringkas-lot">
                            {{ $awal['lot']['nama_jenis'] }} grade {{ $awal['lot']['kode_grade'] }} &middot; {{ Tampilan::kg($awal['lot']['berat_aktual']) }} &middot; {{ $awal['lot']['nama_kapal'] }}
                        </p>
                    </div>
                    <div class="text-right">
                        <div class="text-xs uppercase tracking-wide text-tinta-redup">Sisa waktu</div>
                        <div class="font-mono text-3xl font-bold tabular-nums text-tinta" id="sisa-waktu">{{ Tampilan::detik($awal['sisa_detik']) }}</div>
                    </div>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-3">
                    <div class="rounded-md border border-tinta-halus bg-tinta-latar p-3.5">
                        <div class="text-xs text-tinta-redup">Harga berjalan / tertinggi</div>
                        <div class="text-xl font-bold text-tinta" id="harga-berjalan">{{ Tampilan::rupiah($awal['harga_tertinggi'] > 0 ? $awal['harga_tertinggi'] : $awal['harga_pembukaan']) }}</div>
                        <div class="text-xs text-tinta-redup" id="harga-minimum">Minimum berikutnya {{ Tampilan::rupiah($awal['harga_minimum_berikut']) }}</div>
                    </div>
                    <div class="rounded-md border border-tinta-halus bg-tinta-latar p-3.5">
                        <div class="text-xs text-tinta-redup">Harga pembukaan</div>
                        <div class="text-lg font-semibold text-tinta">{{ Tampilan::rupiah($awal['harga_pembukaan']) }}</div>
                        <div class="text-xs text-tinta-redup">Kenaikan minimum {{ Tampilan::rupiah($awal['kenaikan_minimum']) }}</div>
                    </div>
                    <div class="rounded-md border border-tinta-halus bg-tinta-latar p-3.5">
                        <div class="text-xs text-tinta-redup">Penawar / penawaran</div>
                        <div class="text-lg font-semibold text-tinta"><span id="jumlah-penawar">{{ $awal['jumlah_penawar'] }}</span> / <span id="jumlah-penawaran">{{ $awal['jumlah_penawaran'] }}</span></div>
                        <div class="text-xs text-tinta-redup">Peserta terdaftar: {{ $awal['jumlah_peserta'] }}</div>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-tinta-halus bg-tinta-latar px-3 py-2 text-xs text-tinta">
                    <span>Penawar tertinggi: <strong id="penawar-tertinggi">{{ $awal['penawar_tertinggi'] ?? 'belum ada' }}</strong></span>
                    <span>Perpanjangan: <span id="perpanjangan">{{ $awal['jumlah_perpanjangan'] }}</span>/{{ $awal['maks_perpanjangan'] }}</span>
                    <span>Mulai: {{ Tampilan::waktu($awal['waktu_mulai']) }}</span>
                </div>
            </div>

            <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
                <div class="border-b border-tinta-halus px-5 py-3.5 text-sm font-semibold text-tinta">Sepuluh penawaran terakhir</div>
                <table class="w-full text-sm">
                    <thead class="border-b border-tinta-halus bg-laut-sorot text-left text-xs font-semibold uppercase tracking-wide text-tinta-redup">
                        <tr><th class="px-5 py-2">Waktu</th><th class="px-5 py-2">Penawar</th><th class="px-5 py-2 text-right">Harga/kg</th><th class="px-5 py-2">Kanal</th><th class="px-5 py-2">Status</th></tr>
                    </thead>
                    <tbody id="riwayat" class="divide-y divide-tinta-halus">
                        @forelse ($awal['riwayat'] as $r)
                            <tr>
                                <td class="px-5 py-2 font-mono text-xs text-tinta-redup">{{ $r['waktu'] }}</td>
                                <td class="px-5 py-2">{{ $r['penawar'] }}</td>
                                <td class="px-5 py-2 text-right font-medium">{{ Tampilan::rupiah($r['harga_per_kg']) }}</td>
                                <td class="px-5 py-2 text-xs">
                                    @if ($r['kanal'] === 'DI_TEMPAT')
                                        <span class="rounded bg-[#FFFAEB] px-2 py-0.5 font-semibold text-[#B54708]">Di tempat</span>
                                    @else
                                        <span class="rounded bg-laut-muda px-2 py-0.5 font-medium text-laut">Aplikasi</span>
                                    @endif
                                </td>
                                <td class="px-5 py-2 text-xs">
                                    {{ $r['tertinggi'] ? 'Tertinggi' : 'Tersalip' }}
                                    @if (! empty($r['perlu_tinjauan']))
                                        <span class="ml-1 rounded bg-[#FEF3F2] px-2 py-0.5 font-semibold text-[#B42318]" title="Lonjakan harga di atas batas kewajaran historis">Perlu Tinjauan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr id="riwayat-kosong"><td colspan="5" class="px-5 py-6 text-center text-sm text-tinta-redup">Belum ada penawaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-5">
            {{-- FR-63: penawaran DI_TEMPAT. Pembeli mengangkat tangan di ruang lelang,
                 operator mencatat tawarannya di sini. Aturan harga dan daya beli tetap
                 dijalankan LelangService yang sama dengan aplikasi mobile. --}}
            <div class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm" id="kotak-di-tempat"
                 @if ($awal['status'] !== 'AKTIF') hidden @endif>
                <h3 class="text-sm font-semibold text-tinta">Catat tawaran di tempat</h3>
                <p class="mt-1 text-xs text-tinta-redup">
                    Untuk pembeli yang menawar langsung di ruang pelelangan.
                    Kanal jarak jauh saat ini
                    <span class="font-semibold {{ $jarakJauhAktif ? 'text-emerald-700' : 'text-rose-700' }}">
                        {{ $jarakJauhAktif ? 'dibuka' : 'dimatikan' }}
                    </span>.
                </p>
                @if (count($peserta) === 0)
                    <p class="mt-3 rounded-md border border-amber-200 bg-[#FFFAEB] px-3 py-2 text-xs text-[#B54708]">
                        Belum ada pembeli yang memesan lot ini, jadi belum ada yang bisa ditawarkan.
                    </p>
                @else
                    <form method="POST" action="{{ route('operator.sesi.tawaran', $idSesi) }}" class="mt-3 space-y-2">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-tinta-redup" for="id_pembeli">Pembeli</label>
                            <select id="id_pembeli" name="id_pembeli" required
                                    class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                                @foreach ($peserta as $p)
                                    <option value="{{ $p['id_pembeli'] }}">
                                        {{ $p['nama_lengkap'] }} ({{ $p['nama_pengguna'] }}){{ $p['tertinggi'] ? ' - TERTINGGI' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-tinta-redup" for="harga_per_kg">Harga per kg (Rp)</label>
                            <input id="harga_per_kg" name="harga_per_kg" type="number" min="100" step="1" required
                                   value="{{ (int) ceil($awal['harga_minimum_berikut']) }}"
                                   class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                            <p class="mt-1 text-xs text-tinta-redup">
                                Minimum sekarang {{ \App\Support\Tampilan::rupiah($awal['harga_minimum_berikut']) }}/kg
                                &middot; nilai tawaran = harga &times; {{ \App\Support\Tampilan::kg($awal['lot']['berat_aktual']) }}
                            </p>
                        </div>
                        <button class="w-full rounded-md bg-laut px-3.5 py-2 text-sm font-semibold text-white hover:bg-laut-tekan">
                            Catat tawaran
                        </button>
                    </form>
                @endif
            </div>

            <div class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm" id="kotak-tutup" @if ($awal['status'] !== 'AKTIF') hidden @endif>
                <h3 class="text-sm font-semibold text-tinta">Tutup sesi lebih awal</h3>
                <p class="mt-1 text-xs text-tinta-redup">Penutupan manual menetapkan pemenang saat itu juga dan tercatat pada jejak audit.</p>
                <form method="POST" action="{{ route('operator.sesi.tutup', $idSesi) }}" class="mt-3 space-y-2"
                      onsubmit="return confirm('Tutup sesi ini sekarang dan tetapkan pemenang?')">
                    @csrf
                    <input name="alasan" required minlength="5" maxlength="255" placeholder="Alasan penutupan (min. 5 karakter)"
                           class="w-full border border-tinta-garis px-3 py-2 text-sm">
                    <button class="w-full rounded-md bg-[#B42318] px-3.5 py-2 text-sm font-semibold text-white hover:bg-rose-800">Tutup sesi</button>
                </form>
            </div>

            <div class="rounded-lg border border-tinta-halus bg-white p-5 text-sm shadow-sm" id="kotak-hasil" @if ($awal['status'] === 'AKTIF') hidden @endif>
                <h3 class="text-sm font-semibold text-tinta">Hasil lelang</h3>
                <dl class="mt-2 space-y-1 text-xs text-tinta-redup">
                    <div class="flex justify-between"><dt>Terjual</dt><dd id="hasil-terjual">-</dd></div>
                    <div class="flex justify-between"><dt>Pemenang</dt><dd id="hasil-pemenang">-</dd></div>
                    <div class="flex justify-between"><dt>Harga akhir/kg</dt><dd id="hasil-harga">-</dd></div>
                    <div class="flex justify-between"><dt>Total tagihan</dt><dd id="hasil-tagihan">-</dd></div>
                    <div class="flex justify-between"><dt>Batas bayar</dt><dd id="hasil-batas">-</dd></div>
                </dl>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const url = @json(route('operator.sesi.keadaan', $idSesi));
            const rupiah = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
            const detik = (n) => {
                n = Math.max(0, Number(n || 0));
                return String(Math.floor(n / 60)).padStart(2, '0') + ':' + String(n % 60).padStart(2, '0');
            };
            const el = (id) => document.getElementById(id);
            const labelStatus = (s) => ({
                AKTIF: 'Aktif', DITUTUP: 'Ditutup', SELESAI: 'Selesai', DIBATALKAN: 'Dibatalkan',
                NAIK: 'Naik', TURUN: 'Turun'
            }[String(s || '').toUpperCase()] || s);
            const hargaTampil = (d) => (Number(d.harga_tertinggi) > 0 ? d.harga_tertinggi : d.harga_pembukaan);

            function terap(data) {
                el('lencana-status').textContent = labelStatus(data.status);
                el('lencana-mode').textContent = labelStatus(data.mode);
                el('sisa-waktu').textContent = detik(data.sisa_detik);
                el('harga-berjalan').textContent = rupiah(hargaTampil(data));
                // Sesi yang sudah ditutup tidak menampilkan formulir penutupan lagi.
                el('kotak-tutup').hidden = data.status !== 'AKTIF';
                const panelDiTempat = el('kotak-di-tempat');
                if (panelDiTempat) panelDiTempat.hidden = data.status !== 'AKTIF';
                el('kotak-hasil').hidden = data.status === 'AKTIF';
                el('harga-minimum').textContent = 'Minimum berikutnya ' + rupiah(data.harga_minimum_berikut);
                el('jumlah-penawar').textContent = data.jumlah_penawar;
                el('jumlah-penawaran').textContent = data.jumlah_penawaran;
                el('penawar-tertinggi').textContent = data.penawar_tertinggi || 'belum ada';
                el('perpanjangan').textContent = data.jumlah_perpanjangan;
                el('kode-lot').textContent = data.lot.kode_lot;
                el('ringkas-lot').textContent = data.lot.nama_jenis + ' grade ' + data.lot.kode_grade
                    + ' · ' + Number(data.lot.berat_aktual).toLocaleString('id-ID') + ' kg · ' + data.lot.nama_kapal;

                const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
                const badan = el('riwayat');
                badan.innerHTML = data.riwayat.length
                    ? data.riwayat.map((r) => '<tr>'
                        + '<td class="px-5 py-2 font-mono text-xs text-tinta-redup">' + esc(r.waktu) + '</td>'
                        + '<td class="px-5 py-2">' + esc(r.penawar) + '</td>'
                        + '<td class="px-5 py-2 text-right font-medium">' + rupiah(r.harga_per_kg) + '</td>'
                        + '<td class="px-5 py-2 text-xs">' + (r.kanal === 'DI_TEMPAT'
                            ? '<span class="rounded bg-[#FFFAEB] px-2 py-0.5 font-semibold text-[#B54708]">Di tempat</span>'
                            : '<span class="rounded bg-laut-muda px-2 py-0.5 font-medium text-laut">Aplikasi</span>') + '</td>'
                        + '<td class="px-5 py-2 text-xs">' + (r.tertinggi ? 'Tertinggi' : 'Tersalip')
                        + (r.perlu_tinjauan ? ' <span class="ml-1 rounded bg-[#FEF3F2] px-2 py-0.5 font-semibold text-[#B42318]">Perlu Tinjauan</span>' : '')
                        + '</td>'
                        + '</tr>').join('')
                    : '<tr><td colspan="5" class="px-5 py-6 text-center text-sm text-tinta-redup">Belum ada penawaran.</td></tr>';

                if (data.hasil) {
                    el('kotak-hasil').hidden = false;
                    el('hasil-terjual').textContent = data.hasil.terjual ? 'Ya' : 'Tidak';
                    el('hasil-pemenang').textContent = data.hasil.pemenang || '-';
                    el('hasil-harga').textContent = data.hasil.harga_akhir_per_kg ? rupiah(data.hasil.harga_akhir_per_kg) : '-';
                    el('hasil-tagihan').textContent = data.hasil.total_tagihan ? rupiah(data.hasil.total_tagihan) : '-';
                    el('hasil-batas').textContent = data.hasil.batas_bayar || '-';
                }
            }

            let jeda = null;
            async function tarik() {
                try {
                    const r = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                    if (!r.ok) { return; }
                    const j = await r.json();
                    terap(j.data);
                    // Sesi yang sudah ditutup tidak perlu dipantau lagi.
                    if (j.data.status !== 'AKTIF' && jeda) { clearInterval(jeda); jeda = null; }
                } catch (e) { /* jaringan putus: percobaan berikutnya tetap berjalan */ }
            }
            jeda = setInterval(tarik, 1000);
        })();
    </script>
@endsection
