@php use App\Support\Tampilan; @endphp
@extends('web.layout')

@section('judul', 'Saldo Pembeli')
@section('keterangan', 'Deposit, penarikan, limit kredit, dan penyesuaian saldo pembeli')

@section('isi')
    <form method="GET" action="{{ route('kasir.saldo') }}" class="flex flex-wrap items-end gap-2.5 rounded-lg border border-tinta-halus bg-white px-5 py-3.5 shadow-sm">
        <div class="flex-1 min-w-64">
            <label class="block text-xs font-medium text-tinta-redup" for="cari">Cari pembeli (nama, nama pengguna, NIK, atau no. HP - min. 3 karakter)</label>
            <input id="cari" name="cari" value="{{ $kataKunci }}" minlength="3"
                   class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
        </div>
        <button class="rounded-md bg-laut px-3.5 py-2 text-sm font-semibold text-white hover:bg-laut-tekan">Cari</button>
    </form>

    @if ($hasil !== null)
        <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
            <div class="border-b border-tinta-halus px-5 py-3.5 text-sm font-semibold text-tinta">Hasil pencarian</div>
            @if (count($hasil) === 0)
                <p class="px-5 py-6 text-center text-sm text-tinta-redup">Pembeli tidak ditemukan pada TPI Anda.</p>
            @else
                <ul class="divide-y divide-tinta-halus">
                    @foreach ($hasil as $p)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                            <div>
                                <div class="font-medium text-tinta">{{ $p['nama_lengkap'] }}
                                    <span class="ml-1 text-xs text-tinta-redup">({{ $p['nama_pengguna'] }})</span>
                                    @unless ($p['status_aktif'])
                                        <span class="ml-1 rounded bg-[#FEF3F2] px-2 py-0.5 text-xs font-semibold text-[#B42318]">NONAKTIF</span>
                                    @endunless
                                </div>
                                <div class="text-xs text-tinta-redup">NIK {{ $p['nik_tersamar'] }} &middot; HP {{ $p['no_hp_tersamar'] }}</div>
                            </div>
                            <a href="{{ route('kasir.saldo', ['pembeli' => $p['id_pembeli'], 'cari' => $kataKunci]) }}"
                               class="rounded-md border border-laut bg-white px-3 py-1.5 text-xs font-semibold text-laut hover:bg-laut-muda">Buka saldo</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    @if ($rincian)
        <div class="grid gap-5 lg:grid-cols-3">
            <div class="lg:col-span-2 space-y-5">
                <div class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-tinta">{{ $rincian['pembeli']['nama_lengkap'] }}</h2>
                    <p class="text-xs text-tinta-redup">{{ $rincian['pembeli']['nama_pengguna'] }} &middot; NIK {{ $rincian['pembeli']['nik_tersamar'] }}</p>
                    <dl class="mt-4 grid gap-3 sm:grid-cols-4">
                        <div class="rounded-md border border-tinta-halus bg-tinta-latar p-3.5">
                            <dt class="text-xs text-tinta-redup">Saldo</dt>
                            <dd class="text-lg font-semibold text-tinta">{{ Tampilan::rupiah($rincian['saldo']) }}</dd>
                        </div>
                        <div class="rounded-md border border-tinta-halus bg-tinta-latar p-3.5">
                            <dt class="text-xs text-tinta-redup">Limit kredit</dt>
                            <dd class="text-lg font-semibold text-tinta">{{ Tampilan::rupiah($rincian['limit_kredit']) }}</dd>
                        </div>
                        <div class="rounded-md border border-tinta-halus bg-tinta-latar p-3.5">
                            <dt class="text-xs text-tinta-redup">Tagihan terbuka</dt>
                            <dd class="text-lg font-semibold text-rose-700">{{ Tampilan::rupiah($rincian['tagihan_terbuka']) }}</dd>
                        </div>
                        <div class="rounded-md border border-emerald-200 bg-[#ECFDF3] p-3.5">
                            <dt class="text-xs text-emerald-800">Daya beli efektif</dt>
                            <dd class="text-lg font-bold text-emerald-900">{{ Tampilan::rupiah($rincian['daya_beli_efektif']) }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="overflow-hidden rounded-lg border border-tinta-halus bg-white shadow-sm">
                    <div class="border-b border-tinta-halus px-5 py-3.5 text-sm font-semibold text-tinta">Sepuluh mutasi terakhir</div>
                    @if (count($rincian['mutasi']) === 0)
                        <p class="px-5 py-6 text-center text-sm text-tinta-redup">Belum ada mutasi saldo.</p>
                    @else
                        <table class="w-full text-sm">
                            <thead class="border-b border-tinta-halus bg-laut-sorot text-left text-xs font-semibold uppercase tracking-wide text-tinta-redup">
                                <tr><th class="px-4 py-2">Waktu</th><th class="px-4 py-2">Jenis</th><th class="px-4 py-2">Arah</th>
                                    <th class="px-4 py-2 text-right">Nominal</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Keterangan</th></tr>
                            </thead>
                            <tbody class="divide-y divide-tinta-halus">
                                @foreach ($rincian['mutasi'] as $m)
                                    <tr>
                                        <td class="px-4 py-2 text-xs text-tinta-redup">{{ Tampilan::waktu($m['waktu'] ?? null) }}</td>
                                        <td class="px-4 py-2">{{ Tampilan::labelStatus($m['jenis'] ?? null) }}</td>
                                        <td class="px-4 py-2">{{ ($m['arah'] ?? '') === 'KREDIT' ? 'Tambah (+)' : 'Kurang (-)' }}</td>
                                        <td class="px-4 py-2 text-right font-medium">{{ Tampilan::rupiah($m['nominal'] ?? 0) }}</td>
                                        <td class="px-4 py-2">
                                            <span class="px-2 py-0.5 text-xs font-semibold {{ Tampilan::warnaStatus($m['status'] ?? '') }}">{{ Tampilan::labelStatus($m['status'] ?? '') }}</span>
                                        </td>
                                        <td class="px-4 py-2 text-xs text-tinta-redup">{{ $m['keterangan'] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>

            <div class="space-y-5">
                <div class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-tinta">Atur Limit Kredit (Bayar Tunai Pasca-Lelang)</h3>
                    <p class="mt-1 text-xs text-tinta-redup">
                        Memberi plafon daya beli agar pembeli bersaldo Rp0 tetap bisa menawar di lelang lalu melunasi tagihan secara <strong>TUNAI</strong> di loket kasir.
                    </p>
                    <form method="POST" action="{{ route('kasir.saldo.limit-kredit', $rincian['pembeli']['id_pembeli']) }}" class="mt-3 space-y-3">
                        @csrf
                        <input type="hidden" name="cari" value="{{ $kataKunci }}">
                        <div>
                            <label class="block text-xs font-medium text-tinta-redup" for="limit_kredit">Limit kredit (Rp)</label>
                            <input id="limit_kredit" name="limit_kredit" type="number" min="0" step="1" required
                                   value="{{ (int) round((float) $rincian['limit_kredit']) }}"
                                   class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-tinta-redup" for="alasan_limit">Alasan / dasar verifikasi</label>
                            <input id="alasan_limit" name="alasan" required minlength="5" maxlength="200"
                                   placeholder="mis. Verifikasi KTP bakul tetap / bayar tunai"
                                   class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                        </div>
                        <button class="w-full bg-emerald-700 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                            Simpan limit kredit
                        </button>
                    </form>
                </div>

                <div class="rounded-lg border border-tinta-halus bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-tinta">Mutasi saldo baru</h3>
                    <p class="mt-1 text-xs text-tinta-redup">Penyesuaian wajib beralasan (min. 5 karakter) dan menunggu persetujuan pimpinan.</p>
                    <form method="POST" action="{{ route('kasir.saldo.mutasi', $rincian['pembeli']['id_pembeli']) }}" class="mt-3 space-y-3">
                        @csrf
                        <input type="hidden" name="cari" value="{{ $kataKunci }}">
                        <div>
                            <label class="block text-xs font-medium text-tinta-redup" for="jenis">Jenis</label>
                            <select id="jenis" name="jenis" class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                                <option value="SETOR">Setor (tambah saldo)</option>
                                <option value="PENARIKAN">Penarikan (kurangi saldo)</option>
                                <option value="PENYESUAIAN">Penyesuaian (perlu persetujuan)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-tinta-redup" for="nominal">Nominal (Rp)</label>
                            <input id="nominal" name="nominal" type="number" min="1" step="1" required
                                   class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                        </div>
                        <div id="kotak-metode">
                            <label class="block text-xs font-medium text-tinta-redup" for="metode">Metode (setor/penarikan)</label>
                            <select id="metode" name="metode" class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                                <option value="TUNAI">Tunai</option>
                                <option value="TRANSFER">Transfer</option>
                                <option value="QRIS">QRIS</option>
                            </select>
                        </div>
                        <div id="kotak-arah" hidden>
                            <label class="block text-xs font-medium text-tinta-redup" for="arah">Arah penyesuaian</label>
                            <select id="arah" name="arah" class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                                <option value="KREDIT">Tambah saldo (+)</option>
                                <option value="DEBIT">Kurangi saldo (-)</option>
                            </select>
                        </div>
                        <div id="kotak-referensi">
                            <label class="block text-xs font-medium text-tinta-redup" for="referensi">Nomor referensi</label>
                            <input id="referensi" name="referensi" maxlength="60"
                                   class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-tinta-redup" for="keterangan" id="label-keterangan">Keterangan (opsional)</label>
                            <input id="keterangan" name="keterangan" maxlength="200"
                                   class="mt-1 w-full border border-tinta-garis px-3 py-2 text-sm">
                        </div>
                        <button class="w-full rounded-md bg-laut px-3.5 py-2 text-sm font-semibold text-white hover:bg-laut-tekan">Simpan mutasi</button>
                    </form>
                    <script>
                        (function () {
                            const pilihJenis = document.getElementById('jenis');
                            const kotakMetode = document.getElementById('kotak-metode');
                            const kotakArah = document.getElementById('kotak-arah');
                            const kotakRef = document.getElementById('kotak-referensi');
                            const labelKet = document.getElementById('label-keterangan');
                            const inputKet = document.getElementById('keterangan');
                            if (!pilihJenis) return;
                            function sesuaikan() {
                                const isPenyesuaian = pilihJenis.value === 'PENYESUAIAN';
                                kotakMetode.hidden = isPenyesuaian;
                                kotakRef.hidden = isPenyesuaian;
                                kotakArah.hidden = !isPenyesuaian;
                                inputKet.required = isPenyesuaian;
                                labelKet.textContent = isPenyesuaian ? 'Alasan penyesuaian (wajib, min. 5 karakter)' : 'Keterangan (opsional)';
                            }
                            pilihJenis.addEventListener('change', sesuaikan);
                            sesuaikan();
                        })();
                    </script>
                </div>
            </div>
        </div>
    @endif
@endsection
