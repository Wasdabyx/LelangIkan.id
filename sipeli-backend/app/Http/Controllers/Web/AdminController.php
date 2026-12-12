<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Konfigurasi;
use App\Models\Pengguna;
use App\Services\AuditService;
use App\Services\TerminalLelangService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Dasbor Administrator Sistem (UC-11): data master, pengguna & peran, konfigurasi, dan jejak audit.
 * Penulisan data master memakai validasi yang sama dengan MasterController API agar aturan
 * tidak berbeda antara mobile dan web.
 */
class AdminController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private TerminalLelangService $terminal,
    ) {
    }

    /** GET /dasbor/admin/master */
    public function master()
    {
        return view('web.admin.master', [
            'entitas' => [
                'jenis-ikan'      => $this->daftar('jenis_ikan', 'id_jenis', ['id_jenis', 'nama_jenis', 'nama_ilmiah', 'kategori', 'satuan', 'status']),
                'grade-mutu'      => $this->daftar('grade_mutu', 'id_grade', ['id_grade', 'kode_grade', 'deskripsi', 'faktor_harga']),
                'tarif-retribusi' => $this->daftar('tarif_retribusi', 'id_tarif', ['id_tarif', 'nama', 'persentase', 'nominal_minimum', 'berlaku_mulai', 'berlaku_sampai', 'status']),
                'kapal'           => $this->daftar('kapal', 'id_kapal', ['id_kapal', 'nama_kapal', 'nomor_registrasi', 'gt', 'id_pemilik', 'status']),
                'pemilik-kapal'   => $this->daftar('pemilik_kapal', 'id_pemilik', ['id_pemilik', 'nama', 'nik', 'no_telepon', 'alamat', 'no_rekening', 'nama_bank']),
                'tpi'             => $this->daftar('tpi', 'id_tpi', ['id_tpi', 'kode_tpi', 'nama_tpi', 'alamat', 'kabupaten', 'kapasitas_ton', 'jam_operasi']),
            ],
        ]);
    }

    /** POST /dasbor/admin/master/{entitas} */
    public function simpanMaster(Request $request, string $entitas)
    {
        $aturan = $this->aturan($entitas, null);
        $data = $request->validate($aturan, $this->pesanValidasi($entitas));

        $tabel = $this->tabel($entitas);
        if (array_key_exists('status', $data) && $data['status'] === null) {
            unset($data['status']);
        }
        if ($entitas === 'tarif-retribusi' && ! empty($data['berlaku_mulai'])) {
            $batasLama = date('Y-m-d', strtotime($data['berlaku_mulai'] . ' -1 day'));
            DB::table('tarif_retribusi')
                ->whereNull('berlaku_sampai')
                ->where('berlaku_mulai', '<', $data['berlaku_mulai'])
                ->update(['berlaku_sampai' => $batasLama]);
        }

        $id = DB::table($tabel)->insertGetId($data);

        $this->audit->catat($request->user(), 'TAMBAH_MASTER_' . strtoupper(str_replace('-', '_', $entitas)),
            str_replace('-', '_', $entitas), $id, null, $data);

        return back()->with('sukses', 'Data master berhasil ditambahkan dan tercatat pada jejak audit.');
    }

    /** POST /dasbor/admin/master/{entitas}/{id} */
    public function perbaruiMaster(Request $request, string $entitas, int $id)
    {
        $tabel = $this->tabel($entitas);
        $kunci = $this->kunci($entitas);
        $lama = DB::table($tabel)->where($kunci, $id)->first();
        abort_if(! $lama, 404, 'Data master tidak ditemukan.');

        $data = $request->validate($this->aturan($entitas, $id), $this->pesanValidasi($entitas));
        if (array_key_exists('status', $data) && $data['status'] === null) {
            unset($data['status']);
        }

        $sebelum = (array) $lama;
        DB::table($tabel)->where($kunci, $id)->update($data);

        $this->audit->catat($request->user(), 'UBAH_MASTER_' . strtoupper(str_replace('-', '_', $entitas)),
            str_replace('-', '_', $entitas), $id, $sebelum, $data);

        return back()->with('sukses', 'Perubahan data master berhasil disimpan dan tercatat pada jejak audit.');
    }

    /** GET /dasbor/admin/pengguna */
    public function pengguna(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));

        return view('web.admin.pengguna', [
            'cari' => $cari,
            'daftar' => Pengguna::with(['peran', 'tpi'])
                ->when(mb_strlen($cari) >= 3, fn ($q) => $q->where(fn ($w) => $w
                    ->where('nama_lengkap', 'like', "%{$cari}%")
                    ->orWhere('nama_pengguna', 'like', "%{$cari}%")))
                ->orderBy('id_pengguna')
                ->limit(200)
                ->get(),
    ]);
    }

    /** POST /dasbor/admin/pengguna */
    public function simpanPengguna(Request $request)
    {
        $data = $request->validate([
            'nama_lengkap'  => ['required', 'string', 'max:100'],
            'nama_pengguna' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:pengguna,nama_pengguna'],
            'surel'         => ['required', 'email', 'max:120', 'unique:pengguna,surel'],
            'nik'           => ['nullable', 'string', 'size:16', 'unique:pengguna,nik'],
            'no_hp'         => ['nullable', 'string', 'max:15', 'unique:pengguna,no_hp'],
            'kata_sandi'    => ['required', 'string', 'min:8'],
            'id_peran'      => ['required', 'integer', 'exists:peran,id_peran'],
            'id_tpi'        => ['required', 'integer', 'exists:tpi,id_tpi'],
        ], [
            'nama_pengguna.alpha_dash' => 'Nama pengguna hanya boleh huruf, angka, garis bawah, dan tanda hubung.',
            'kata_sandi.min'           => 'Kata sandi minimal 8 karakter.',
            'nik.size'                 => 'NIK harus 16 digit.',
        ]);

        $pengguna = Pengguna::create([
            'nama_lengkap'  => $data['nama_lengkap'],
            'nama_pengguna' => $data['nama_pengguna'],
            'surel'         => $data['surel'],
            'nik'           => $data['nik'] ?? null,
            'no_hp'         => $data['no_hp'] ?? null,
            'kata_sandi'    => Hash::make($data['kata_sandi']),
            'id_peran'      => $data['id_peran'],
            'id_tpi'        => $data['id_tpi'],
            'status_aktif'  => true,
        ]);

        $this->audit->catat($request->user(), 'TAMBAH_PENGGUNA', 'pengguna', $pengguna->getIdPengguna(), null,
            collect($data)->except('kata_sandi')->all());

        return back()->with('sukses', 'Pengguna ' . $pengguna->getNamaLengkap() . ' dibuat.');
    }

    /** POST /dasbor/admin/pengguna/{id}/perbarui */
    public function perbaruiPengguna(Request $request, int $id)
    {
        $pengguna = Pengguna::findOrFail($id);
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'surel'        => ['required', 'email', 'max:120', Rule::unique('pengguna', 'surel')->ignore($id, 'id_pengguna')],
            'nik'          => ['nullable', 'string', 'size:16', Rule::unique('pengguna', 'nik')->ignore($id, 'id_pengguna')],
            'no_hp'        => ['nullable', 'string', 'max:15', Rule::unique('pengguna', 'no_hp')->ignore($id, 'id_pengguna')],
            'id_peran'     => ['required', 'integer', 'exists:peran,id_peran'],
            'id_tpi'       => ['nullable', 'integer', 'exists:tpi,id_tpi'],
            'kata_sandi'   => ['nullable', 'string', 'min:8'],
        ], [
            'kata_sandi.min' => 'Kata sandi baru minimal 8 karakter.',
            'nik.size'       => 'NIK harus 16 digit.',
        ]);

        $sebelum = [
            'nama_lengkap' => $pengguna->getNamaLengkap(),
            'surel'        => $pengguna->surel,
            'nik'          => $pengguna->nik,
            'no_hp'        => $pengguna->no_hp,
            'id_peran'     => $pengguna->getIdPeran(),
            'id_tpi'       => $pengguna->getIdTpi(),
        ];

        $pengguna->nama_lengkap = $data['nama_lengkap'];
        $pengguna->surel        = $data['surel'];
        $pengguna->nik          = $data['nik'] ?? null;
        $pengguna->no_hp        = $data['no_hp'] ?? null;
        $pengguna->id_peran     = $data['id_peran'];
        $pengguna->id_tpi       = $data['id_tpi'] ?? null;
        if (! empty($data['kata_sandi'])) {
            $pengguna->kata_sandi = Hash::make($data['kata_sandi']);
            $pengguna->tokens()->delete();
        }
        $pengguna->save();

        $sesudah = [
            'nama_lengkap' => $pengguna->getNamaLengkap(),
            'surel'        => $pengguna->surel,
            'nik'          => $pengguna->nik,
            'no_hp'        => $pengguna->no_hp,
            'id_peran'     => $pengguna->getIdPeran(),
            'id_tpi'       => $pengguna->getIdTpi(),
            'sandi_diubah' => ! empty($data['kata_sandi']),
        ];

        $this->audit->catat($request->user(), 'UBAH_PENGGUNA', 'pengguna', $id, $sebelum, $sesudah);

        return back()->with('sukses', 'Data pengguna ' . $pengguna->getNamaLengkap() . ' diperbarui dan tercatat pada jejak audit.');
    }

    /** POST /dasbor/admin/pengguna/{id}/status */
    public function statusPengguna(Request $request, int $id)
    {
        $data = $request->validate(['aksi' => ['required', 'in:aktifkan,nonaktifkan']]);
        $pengguna = Pengguna::findOrFail($id);

        if ($pengguna->getIdPengguna() === $request->user()->getIdPengguna()) {
            return back()->withErrors(['aksi' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        $sebelum = ['status_aktif' => (bool) $pengguna->status_aktif];
        $pengguna->status_aktif = $data['aksi'] === 'aktifkan';
        $pengguna->save();
        if (! $pengguna->status_aktif) {
            $pengguna->tokens()->delete();
        }

        $this->audit->catat($request->user(), strtoupper($data['aksi']) . '_PENGGUNA', 'pengguna', $id,
            $sebelum, ['status_aktif' => $pengguna->status_aktif]);

        return back()->with('sukses', 'Status pengguna diperbarui. Riwayat transaksinya tetap tersimpan.');
    }

    /** GET /dasbor/admin/konfigurasi */
    public function konfigurasi()
    {
        return view('web.admin.konfigurasi', [
            'daftar'        => Konfigurasi::orderBy('kunci')->get(),
            'jarakJauhAktif' => $this->terminal->jarakJauhAktif(),
        ]);
    }

    /**
     * POST /dasbor/admin/lelang-jarak-jauh
     * FR-63 + BT-03: mematikan kanal jarak jauh tidak mengganggu lelang di tempat,
     * karena penawaran DI_TEMPAT dari dasbor operator tidak melewati saklar ini.
     */
    public function saklarJarakJauh(Request $request)
    {
        $data = $request->validate([
            'aktif' => ['required', Rule::in(['0', '1'])],
        ], [
            'aktif.required' => 'Pilih keadaan kanal jarak jauh.',
        ]);

        $sebelum = $this->terminal->jarakJauhAktif();
        $this->terminal->ubahJarakJauh($request->user(), $data['aktif'] === '1');
        $this->audit->catat($request->user(), 'UBAH_KANAL_JARAK_JAUH', 'konfigurasi', null,
            ['aktif' => $sebelum], ['aktif' => $data['aktif'] === '1']);

        $pesan = $data['aktif'] === '1'
            ? 'Kanal jarak jauh dibuka. Aplikasi mobile dapat menawar lagi.'
            : 'Kanal jarak jauh dimatikan. Lelang di tempat tetap berjalan dari dasbor operator.';

        return back()->with('sukses', $pesan);
    }

    /** POST /dasbor/admin/konfigurasi */
    public function ubahKonfigurasi(Request $request)
    {
        $data = $request->validate([
            'kunci' => ['required', 'string', 'max:60', 'exists:konfigurasi,kunci'],
            'nilai' => ['required', 'string', 'max:100'],
        ]);

        $baris = Konfigurasi::where('kunci', $data['kunci'])->firstOrFail();
        $sebelum = ['nilai' => $baris->getNilai()];
        $baris->ubahNilai($data['nilai'], $request->user()->getIdPengguna());

        $this->audit->catat($request->user(), 'UBAH_KONFIGURASI', 'konfigurasi', $baris->getIdKonfigurasi(),
            $sebelum, ['nilai' => $data['nilai']]);

        return back()->with('sukses', 'Konfigurasi ' . $data['kunci'] . ' diperbarui dan tercatat pada jejak audit.');
    }

    /** GET /dasbor/admin/audit */
    public function audit(Request $request)
    {
        $filter = $request->validate([
            'id_pengguna' => ['nullable', 'integer', 'min:1'],
            'entitas'     => ['nullable', 'string', 'max:60'],
            'aksi'        => ['nullable', 'string', 'max:60'],
            'dari'        => ['nullable', 'date_format:Y-m-d'],
            'sampai'      => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);

        return view('web.admin.audit', [
            'filter'   => $filter,
            'pengguna' => DB::table('pengguna')->orderBy('nama_lengkap')->get(['id_pengguna', 'nama_lengkap', 'nama_pengguna']),
            'baris'    => $this->audit->cari(array_filter($filter), 200),
        ]);
    }

    /** GET /dasbor/admin/audit/csv (FR-55: ekspor jejak audit ke CSV dari dasbor web) */
    public function auditCsv(Request $request)
    {
        $filter = $request->validate([
            'id_pengguna' => ['nullable', 'integer', 'min:1'],
            'entitas'     => ['nullable', 'string', 'max:60'],
            'aksi'        => ['nullable', 'string', 'max:60'],
            'dari'        => ['nullable', 'date_format:Y-m-d'],
            'sampai'      => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);

        $isi = $this->audit->eksporCsv(array_filter($filter));

        return response($isi, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="audit-' . now()->format('Ymd-His') . '.csv"',
        ]);
    }

    /** GET /dasbor/admin/kartu-nelayan (FR-66: pengelolaan kartu nelayan ber-QR) */
    public function kartuNelayan(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $daftar = \App\Models\KartuNelayan::with('pemilik')
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where('nomor_kartu', 'like', "%{$cari}%")
                    ->orWhereHas('pemilik', fn ($p) => $p->where('nama', 'like', "%{$cari}%"));
            })
            ->orderByDesc('id_kartu')
            ->limit(100)
            ->get();

        return view('web.admin.kartu-nelayan', [
            'cari'    => $cari,
            'daftar'  => $daftar,
            'pemilik' => \App\Models\PemilikKapal::orderBy('nama')->get(),
        ]);
    }

    /** POST /dasbor/admin/kartu-nelayan */
    public function terbitkanKartuNelayan(Request $request)
    {
        $data = $request->validate([
            'id_pemilik' => ['required', 'integer', 'exists:pemilik_kapal,id_pemilik'],
        ], [
            'id_pemilik.required' => 'Pemilik kapal wajib dipilih.',
        ]);

        $pemilik = \App\Models\PemilikKapal::findOrFail($data['id_pemilik']);
        $aktif = \App\Models\KartuNelayan::where('id_pemilik', $pemilik->getIdPemilik())
            ->where('status', \App\Models\KartuNelayan::AKTIF)
            ->first();
        if ($aktif) {
            return back()->withErrors([
                'id_pemilik' => 'Pemilik ini masih memiliki kartu aktif (' . $aktif->getNomorKartu() . ').',
            ]);
        }

        $kartu = \App\Models\KartuNelayan::terbitkan($pemilik);
        $this->audit->catat($request->user(), 'TERBITKAN_KARTU_NELAYAN', 'kartu_nelayan', $kartu->getIdKartu(), null, [
            'id_pemilik'  => $pemilik->getIdPemilik(),
            'nomor_kartu' => $kartu->getNomorKartu(),
        ]);

        return back()->with(
            'sukses',
            "Kartu {$kartu->getNomorKartu()} diterbitkan untuk {$pemilik->getNama()}. Token QR: {$kartu->getTokenQr()}",
        );
    }

    /** POST /dasbor/admin/kartu-nelayan/{id}/blokir */
    public function blokirKartuNelayan(Request $request, int $id)
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:200'],
        ], [
            'alasan.required' => 'Alasan pemblokiran wajib diisi.',
            'alasan.min'      => 'Alasan pemblokiran minimal 5 karakter.',
        ]);

        $kartu = \App\Models\KartuNelayan::findOrFail($id);
        $kartu->blokir($data['alasan']);
        $this->audit->catat($request->user(), 'BLOKIR_KARTU_NELAYAN', 'kartu_nelayan', $kartu->getIdKartu(),
            ['status' => \App\Models\KartuNelayan::AKTIF],
            ['status' => $kartu->getStatus(), 'alasan' => $data['alasan']]);

        return back()->with('sukses', "Kartu {$kartu->getNomorKartu()} diblokir.");
    }

    /** POST /dasbor/admin/kartu-nelayan/{id}/aktifkan */
    public function aktifkanKartuNelayan(Request $request, int $id)
    {
        $kartu = \App\Models\KartuNelayan::findOrFail($id);
        if (! $kartu->berlaku_sampai->isFuture()) {
            return back()->withErrors(['id_kartu' => 'Masa berlaku kartu sudah lewat. Terbitkan kartu baru.']);
        }
        $kartu->aktifkan();
        $this->audit->catat($request->user(), 'AKTIFKAN_KARTU_NELAYAN', 'kartu_nelayan', $kartu->getIdKartu(),
            ['status' => \App\Models\KartuNelayan::DIBLOKIR],
            ['status' => $kartu->getStatus()]);

        return back()->with('sukses', "Kartu {$kartu->getNomorKartu()} diaktifkan kembali.");
    }

    // ---------------- internal ----------------

    /** @return array<int, array<string, mixed>> */
    private function daftar(string $tabel, string $kunci, array $kolom): array
    {
        return DB::table($tabel)->orderBy($kunci)->limit(200)
            ->get($kolom)->map(fn ($r) => (array) $r)->all();
    }

    private function tabel(string $entitas): string
    {
        return match ($entitas) {
            'jenis-ikan'      => 'jenis_ikan',
            'grade-mutu'      => 'grade_mutu',
            'tarif-retribusi' => 'tarif_retribusi',
            'kapal'           => 'kapal',
            'pemilik-kapal'   => 'pemilik_kapal',
            'tpi'             => 'tpi',
            default           => abort(404, 'Entitas master tidak dikenal.'),
        };
    }

    private function kunci(string $entitas): string
    {
        return match ($entitas) {
            'jenis-ikan'      => 'id_jenis',
            'grade-mutu'      => 'id_grade',
            'tarif-retribusi' => 'id_tarif',
            'kapal'           => 'id_kapal',
            'pemilik-kapal'   => 'id_pemilik',
            'tpi'             => 'id_tpi',
            default           => 'id',
        };
    }

    private function aturan(string $entitas, ?int $id = null): array
    {
        $tabel = $this->tabel($entitas);
        $kunci = $this->kunci($entitas);
        $unik = fn (string $kolom) => Rule::unique($tabel, $kolom)->ignore($id, $kunci);

        return match ($entitas) {
            'jenis-ikan' => [
                'nama_jenis'  => ['required', 'string', 'max:80', $unik('nama_jenis')],
                'nama_ilmiah' => ['nullable', 'string', 'max:120'],
                'kategori'    => ['required', 'string', Rule::in(['PELAGIS_BESAR', 'PELAGIS_KECIL', 'DEMERSAL', 'KRUSTASEA', 'MOLUSKA', 'LAINNYA'])],
                'satuan'      => ['required', 'string', Rule::in(['KG', 'EKOR'])],
                'status'      => ['nullable', 'boolean'],
            ],
            'grade-mutu' => [
                'kode_grade'   => ['required', 'string', 'max:2', $unik('kode_grade')],
                'deskripsi'    => ['nullable', 'string', 'max:150'],
                'faktor_harga' => ['required', 'numeric', 'min:0.1', 'max:5'],
            ],
            'tarif-retribusi' => [
                'nama'            => ['required', 'string', 'max:80'],
                'persentase'      => ['required', 'numeric', 'min:0', 'max:100'],
                'nominal_minimum' => ['required', 'numeric', 'min:0'],
                'berlaku_mulai'   => ['required', 'date_format:Y-m-d'],
                'berlaku_sampai'  => ['nullable', 'date_format:Y-m-d', 'after_or_equal:berlaku_mulai'],
                'status'          => ['nullable', 'boolean'],
            ],
            'kapal' => [
                'nama_kapal'       => ['required', 'string', 'max:80'],
                'nomor_registrasi' => ['required', 'string', 'max:40', $unik('nomor_registrasi')],
                'gt'               => ['nullable', 'numeric', 'min:0'],
                'id_pemilik'       => ['required', 'integer', 'exists:pemilik_kapal,id_pemilik'],
                'status'           => ['nullable', Rule::in(['AKTIF', 'NONAKTIF'])],
            ],
            'pemilik-kapal' => [
                'nama'        => ['required', 'string', 'max:100'],
                'nik'         => ['required', 'string', 'size:16', $unik('nik')],
                'no_telepon'  => ['nullable', 'string', 'max:20'],
                'alamat'      => ['nullable', 'string', 'max:200'],
                'no_rekening' => ['nullable', 'string', 'max:30'],
                'nama_bank'   => ['nullable', 'string', 'max:50'],
            ],
            'tpi' => [
                'kode_tpi'      => ['required', 'string', 'max:10', $unik('kode_tpi')],
                'nama_tpi'      => ['required', 'string', 'max:100'],
                'alamat'        => ['nullable', 'string', 'max:200'],
                'kabupaten'     => ['nullable', 'string', 'max:80'],
                'kapasitas_ton' => ['nullable', 'numeric', 'min:0'],
                'jam_operasi'   => ['nullable', 'string', 'max:40'],
            ],
            default => [],
        };
    }

    private function pesanValidasi(string $entitas): array
    {
        return $entitas === 'pemilik-kapal'
            ? ['nik.size' => 'NIK pemilik kapal harus 16 digit.']
            : [];
    }
}
