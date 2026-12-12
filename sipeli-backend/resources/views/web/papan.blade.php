@php use App\Support\Tampilan; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <title>Papan Lelang &middot; LelangIkan.id</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-laut-gelap text-white antialiased">
<div class="mx-auto max-w-7xl px-6 py-6">
    <header class="flex flex-wrap items-center justify-between gap-4 border-b border-white/15 pb-4">
        <div class="flex items-center gap-3.5">
            <img src="{{ asset('logo-putih.png') }}" alt="Logo LelangIkan.id" class="h-11 w-11 object-contain">
            <div>
                <div class="text-2xl font-bold tracking-tight">
                    PAPAN LELANG <span class="text-laut-terang">TPI</span>
                </div>
                <div class="text-sm text-[#D9E8F0]" id="nama-tpi">{{ $awal['nama_tpi'] ?? 'TPI' }}</div>
            </div>
        </div>
        <div class="flex items-center gap-6 text-right">
            <div class="rounded-lg bg-laut px-4 py-2 ring-1 ring-white/15">
                <div class="text-[11px] font-medium uppercase tracking-wider text-[#D9E8F0]">Jam Server</div>
                <div class="font-mono text-2xl font-bold tabular-nums" id="jam-server">{{ substr($awal['waktu_server'], 11, 8) }}</div>
            </div>
            <div class="rounded-lg bg-laut px-4 py-2 ring-1 ring-white/15">
                <div class="text-[11px] font-medium uppercase tracking-wider text-[#D9E8F0]">Sesi Aktif</div>
                <div class="font-mono text-2xl font-bold tabular-nums text-laut-terang" id="jumlah-sesi">{{ count($awal['sesi_aktif']) }}</div>
            </div>
        </div>
    </header>

    <main id="papan" class="mt-6 grid gap-5 lg:grid-cols-2">
        @forelse ($awal['sesi_aktif'] as $s)
            <div class="rounded-xl bg-laut p-6 shadow-md ring-1 ring-white/15">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="font-mono text-sm text-laut-terang">{{ $s['kode_lot'] }}</div>
                        <div class="text-2xl font-bold">{{ $s['nama_jenis'] }} &middot; Grade {{ $s['kode_grade'] }}</div>
                        <div class="text-sm text-[#D9E8F0]">{{ $s['nama_kapal'] }} &middot; {{ Tampilan::kg($s['berat_estimasi']) }}</div>
                    </div>
                    <div class="rounded-md bg-laut-tekan px-3 py-1 text-xs font-semibold uppercase tracking-wider text-amber-300 ring-1 ring-white/15">{{ Tampilan::labelStatus($s['mode']) }}</div>
                </div>
                <div class="mt-5 flex items-end justify-between gap-4 border-t border-white/15 pt-4">
                    <div>
                        <div class="text-xs uppercase tracking-wider text-[#D9E8F0]">Harga / kg</div>
                        <div class="font-mono text-5xl font-extrabold tabular-nums text-emerald-300">{{ Tampilan::angka($s['harga_tertinggi']) }}</div>
                        <div class="mt-1 text-sm text-[#D9E8F0]">
                            Pembukaan {{ Tampilan::rupiah($s['harga_pembukaan']) }} &middot;
                            {{ $s['jumlah_penawaran'] }} penawaran
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs uppercase tracking-wider text-[#D9E8F0]">Sisa waktu</div>
                        <div class="font-mono text-5xl font-extrabold tabular-nums {{ $s['sisa_detik'] <= 15 ? 'text-rose-400' : 'text-white' }}">{{ Tampilan::detik($s['sisa_detik']) }}</div>
                        @if ($s['inisial_penawar'])
                            <div class="mt-1 text-sm text-[#D9E8F0]">Penawar: <span class="font-bold text-amber-300">{{ $s['inisial_penawar'] }}</span></div>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-xl bg-laut p-12 text-center text-lg text-[#D9E8F0] ring-1 ring-white/15">
                Belum ada sesi lelang yang berjalan saat ini.
            </div>
        @endforelse
    </main>

    <footer class="mt-8 grid gap-4 rounded-xl bg-laut p-5 text-sm text-white ring-1 ring-white/15 sm:grid-cols-4">
        <div>
            <div class="text-xs uppercase tracking-wider text-[#D9E8F0]">Lot hari ini</div>
            <div class="mt-0.5 text-2xl font-bold" id="r-lot">{{ $awal['ringkasan']['jumlah_lot'] }}</div>
        </div>
        <div class="sm:border-l sm:border-white/15 sm:pl-4">
            <div class="text-xs uppercase tracking-wider text-[#D9E8F0]">Transaksi</div>
            <div class="mt-0.5 text-2xl font-bold" id="r-transaksi">{{ $awal['ringkasan']['jumlah_transaksi'] }}</div>
        </div>
        <div class="sm:border-l sm:border-white/15 sm:pl-4">
            <div class="text-xs uppercase tracking-wider text-[#D9E8F0]">Volume terjual</div>
            <div class="mt-0.5 text-2xl font-bold" id="r-volume">{{ Tampilan::kg($awal['ringkasan']['volume_terjual_kg']) }}</div>
        </div>
        <div class="sm:border-l sm:border-white/15 sm:pl-4">
            <div class="text-xs uppercase tracking-wider text-[#D9E8F0]">Nilai transaksi</div>
            <div class="mt-0.5 text-2xl font-bold text-emerald-300" id="r-nilai">{{ Tampilan::rupiah($awal['ringkasan']['nilai_transaksi']) }}</div>
        </div>
    </footer>
</div>

<script>
    (function () {
        const url = @json(route('papan.keadaan'));
        const rupiah = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
        const angka = (n) => Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
        const detik = (n) => {
            n = Math.max(0, Number(n || 0));
            return String(Math.floor(n / 60)).padStart(2, '0') + ':' + String(n % 60).padStart(2, '0');
        };
        const kotak = document.getElementById('papan');
        const labelMode = (m) => ({ NAIK: 'Naik', TURUN: 'Turun' }[String(m || '').toUpperCase()] || m);
        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        function kartu(s) {
            return '<div class="rounded-xl bg-laut p-6 shadow-md ring-1 ring-white/15">'
                + '<div class="flex items-start justify-between gap-3"><div>'
                + '<div class="font-mono text-sm text-laut-terang">' + esc(s.kode_lot) + '</div>'
                + '<div class="text-2xl font-bold">' + esc(s.nama_jenis || '-') + ' · Grade ' + esc(s.kode_grade || '-') + '</div>'
                + '<div class="text-sm text-[#D9E8F0]">' + esc(s.nama_kapal || '-') + ' · ' + angka(s.berat_estimasi) + ' kg</div>'
                + '</div><div class="rounded-md bg-laut-tekan px-3 py-1 text-xs font-semibold uppercase tracking-wider text-amber-300 ring-1 ring-white/15">' + esc(labelMode(s.mode)) + '</div></div>'
                + '<div class="mt-5 flex items-end justify-between gap-4 border-t border-white/15 pt-4"><div>'
                + '<div class="text-xs uppercase tracking-wider text-[#D9E8F0]">Harga / kg</div>'
                + '<div class="font-mono text-5xl font-extrabold tabular-nums text-emerald-300">' + angka(s.harga_tertinggi) + '</div>'
                + '<div class="mt-1 text-sm text-[#D9E8F0]">Pembukaan ' + rupiah(s.harga_pembukaan) + ' · ' + Number(s.jumlah_penawaran || 0) + ' penawaran</div>'
                + '</div><div class="text-right">'
                + '<div class="text-xs uppercase tracking-wider text-[#D9E8F0]">Sisa waktu</div>'
                + '<div class="font-mono text-5xl font-extrabold tabular-nums ' + (s.sisa_detik <= 15 ? 'text-rose-400' : 'text-white') + '">' + detik(s.sisa_detik) + '</div>'
                + (s.inisial_penawar ? '<div class="mt-1 text-sm text-[#D9E8F0]">Penawar: <span class="font-bold text-amber-300">' + esc(s.inisial_penawar) + '</span></div>' : '')
                + '</div></div></div>';
        }

        async function tarik() {
            try {
                const r = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (!r.ok) { return; }
                const j = await r.json();
                document.getElementById('jam-server').textContent = (j.waktu_server || '').substring(11, 19);
                document.getElementById('jumlah-sesi').textContent = j.sesi_aktif.length;
                document.getElementById('nama-tpi').textContent = j.nama_tpi || 'TPI';
                kotak.innerHTML = j.sesi_aktif.length
                    ? j.sesi_aktif.map(kartu).join('')
                    : '<div class="col-span-full rounded-xl bg-laut p-12 text-center text-lg text-[#D9E8F0] ring-1 ring-white/15">Belum ada sesi lelang yang berjalan saat ini.</div>';

                const g = j.ringkasan || {};
                document.getElementById('r-lot').textContent = g.jumlah_lot ?? 0;
                document.getElementById('r-transaksi').textContent = g.jumlah_transaksi ?? 0;
                document.getElementById('r-volume').textContent = angka(g.volume_terjual_kg) + ' kg';
                document.getElementById('r-nilai').textContent = rupiah(g.nilai_transaksi);
            } catch (e) { /* kanal putus: papan tetap menampilkan angka terakhir */ }
        }
        setInterval(tarik, 1000);
    })();
</script>
</body>
</html>
