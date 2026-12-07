<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatusKedatangan;
use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanKedatanganRequest;
use App\Services\RegistrasiKedatanganService;
use Illuminate\Http\Request;

/**
 * UC-01 Registrasi Kedatangan Kapal dan Data Tangkapan
 */
class KedatanganController extends Controller
{
    public function __construct(private RegistrasiKedatanganService $layanan)
    {
    }

    /** GET /api/kapal?cari=... */
    public function cariKapal(Request $request)
    {
        $kataKunci = trim((string) $request->query('cari', ''));

        if (mb_strlen($kataKunci) < 3) {
            return response()->json([
                'message' => 'Ketik minimal 3 karakter untuk mencari kapal.',
                'errors'  => ['cari' => ['Ketik minimal 3 karakter untuk mencari kapal.']],
            ], 422);
        }

        return response()->json(['data' => $this->layanan->cariKapal($kataKunci)]);
    }

    /** POST /api/kapal (UC-01 Alur A1: registrasi cepat kapal baru oleh petugas pendataan) */
    public function simpanKapal(Request $request)
    {
        $data = $request->validate([
            'nama_kapal'          => ['required', 'string', 'max:100'],
            'nomor_registrasi'    => ['required', 'string', 'max:40', 'unique:kapal,nomor_registrasi'],
            'gt'                  => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'id_pemilik'          => ['nullable', 'integer', 'exists:pemilik_kapal,id_pemilik'],
            'nama_pemilik'        => ['required_without:id_pemilik', 'nullable', 'string', 'max:100'],
            'nik_pemilik'         => ['required_without:id_pemilik', 'nullable', 'digits:16', 'unique:pemilik_kapal,nik'],
            'no_telepon_pemilik'  => ['nullable', 'string', 'max:20'],
            'alamat_pemilik'      => ['nullable', 'string', 'max:200'],
            'no_rekening_pemilik' => ['nullable', 'string', 'max:30'],
            'nama_bank_pemilik'   => ['nullable', 'string', 'max:50'],
        ], [
            'nama_kapal.required'           => 'Nama kapal wajib diisi.',
            'nomor_registrasi.required'     => 'Nomor registrasi kapal wajib diisi.',
            'nomor_registrasi.unique'       => 'Nomor registrasi kapal sudah terdaftar.',
            'nama_pemilik.required_without' => 'Pilih pemilik kapal atau isi nama pemilik baru.',
            'nik_pemilik.required_without'  => 'NIK 16 digit pemilik baru wajib diisi.',
            'nik_pemilik.digits'            => 'NIK pemilik harus 16 digit angka.',
            'nik_pemilik.unique'            => 'NIK pemilik sudah terdaftar.',
        ]);

        return response()->json([
            'pesan' => 'Kapal baru berhasil didaftarkan.',
            'data'  => $this->layanan->daftarkanKapalBaru($data, $request->user()),
        ], 201);
    }

    /** GET /api/referensi/tangkapan */
    public function referensi()
    {
        return response()->json($this->layanan->ambilReferensi());
    }

    /** GET /api/kedatangan?tanggal=YYYY-MM-DD (bawaan: hari ini) */
    public function index(Request $request)
    {
        $tanggal = $request->query('tanggal', now()->toDateString());

        return response()->json([
            'tanggal' => $tanggal,
            'data'    => $this->layanan->daftarKedatangan($tanggal, $request->user()->id_tpi),
        ]);
    }

    /** POST /api/kedatangan */
    public function store(SimpanKedatanganRequest $request)
    {
        $kedatangan = $this->layanan->simpanKedatangan($request->validated(), $request->user());

        return response()->json([
            'pesan' => $kedatangan->status === 'DRAF'
                ? 'Kedatangan disimpan sebagai draf.'
                : 'Kedatangan berhasil disimpan.',
            'data'  => $this->layanan->ringkas($kedatangan),
        ], 201);
    }

    /** GET /api/kedatangan/{id}  (alur A2: buka draf untuk dilengkapi) */
    public function detail(Request $request, int $id)
    {
        $data = $this->layanan->ambilDetail($id, $request->user());
        if (! $data) {
            return response()->json(['message' => 'Kedatangan tidak ditemukan.'], 404);
        }

        return response()->json(['data' => $data]);
    }

    /** PUT /api/kedatangan/{id}  (alur A2: simpan perubahan draf, tetap DRAF atau langsung TERDAFTAR) */
    public function perbarui(SimpanKedatanganRequest $request, int $id)
    {
        $kedatangan = $this->layanan->perbaruiDraf($id, $request->validated(), $request->user());
        if (! $kedatangan) {
            return response()->json(['message' => 'Kedatangan tidak ditemukan.'], 404);
        }

        return response()->json([
            'pesan' => $kedatangan->getStatus() === StatusKedatangan::DRAF
                ? 'Perubahan draf disimpan.'
                : 'Kedatangan berhasil disimpan.',
            'data'  => $this->layanan->ringkas($kedatangan),
        ]);
    }
}
