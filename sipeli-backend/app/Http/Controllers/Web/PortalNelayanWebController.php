<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\PortalNelayanService;
use Illuminate\Http\Request;

/**
 * UC-13 / FR-56..FR-60: portal nelayan versi web (baca-saja, tanpa masuk).
 * Pembukaan pertama memakai token + 4 digit kode verifikasi dan menerbitkan sesi portal 30 menit
 * (`sesi_token`) agar penyaringan tanggal dan unduhan PDF bukti tetap bekerja setelah tautan
 * sekali pakai ditandai terpakai.
 */
class PortalNelayanWebController extends Controller
{
    public function __construct(private PortalNelayanService $layanan)
    {
    }

    /** GET /portal-nelayan : formulir token + kode atau lanjutan sesi portal 30 menit */
    public function formulir(Request $request)
    {
        $sesi = trim((string) $request->query('sesi', ''));
        if ($sesi !== '') {
            $data = $request->validate([
                'dari'   => ['nullable', 'date'],
                'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            ], [
                'sampai.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal daripada tanggal awal.',
            ]);

            $tautan = $this->layanan->bukaSesi($sesi);
            $rekap = $this->layanan->rekap($tautan->pemilik, $data['dari'] ?? null, $data['sampai'] ?? null);

            return view('web.portal-nelayan', [
                'rekap'           => $rekap,
                'sesi'            => $tautan->sesi_token,
                'sesiKedaluwarsa' => $tautan->sesi_kedaluwarsa?->format('H:i'),
                'token'           => '',
                'kode'            => '',
                'dari'            => $data['dari'] ?? $rekap['periode']['dari'],
                'sampai'          => $data['sampai'] ?? $rekap['periode']['sampai'],
            ]);
        }

        return view('web.portal-nelayan', [
            'rekap'           => null,
            'sesi'            => null,
            'sesiKedaluwarsa' => null,
            'token'           => (string) $request->query('token', ''),
            'kode'            => '',
            'dari'            => '',
            'sampai'          => '',
        ]);
    }

    /** POST /portal-nelayan : buka rekap (pertama kali dengan token+kode, atau perbarui rentang dengan sesi) */
    public function tampil(Request $request)
    {
        $sesi = trim((string) $request->input('sesi', ''));
        if ($sesi !== '') {
            $data = $request->validate([
                'dari'   => ['nullable', 'date'],
                'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            ], [
                'sampai.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal daripada tanggal awal.',
            ]);

            $tautan = $this->layanan->bukaSesi($sesi);
        } else {
            $data = $request->validate([
                'token'  => ['required', 'string'],
                'kode'   => ['required', 'string', 'size:4'],
                'dari'   => ['nullable', 'date'],
                'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            ], [
                'token.required'        => 'Token akses wajib diisi (ada pada tautan dari kasir).',
                'kode.required'         => 'Kode verifikasi 4 digit wajib diisi.',
                'kode.size'             => 'Kode verifikasi terdiri atas 4 digit.',
                'sampai.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal daripada tanggal awal.',
            ]);

            $tautan = $this->layanan->buka($data['token'], $data['kode']);
        }

        $rekap = $this->layanan->rekap($tautan->pemilik, $data['dari'] ?? null, $data['sampai'] ?? null);

        return view('web.portal-nelayan', [
            'rekap'           => $rekap,
            'sesi'            => $tautan->sesi_token,
            'sesiKedaluwarsa' => $tautan->sesi_kedaluwarsa?->format('H:i'),
            'token'           => '',
            'kode'            => '',
            'dari'            => $data['dari'] ?? $rekap['periode']['dari'],
            'sampai'          => $data['sampai'] ?? $rekap['periode']['sampai'],
        ]);
    }
}
