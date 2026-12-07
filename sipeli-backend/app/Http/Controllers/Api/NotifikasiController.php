<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;

/**
 * Pengendali pemberitahuan dalam aplikasi (FR-22, FR-26, FR-64).
 */
class NotifikasiController extends Controller
{
    public function __construct(private NotifikasiService $layanan)
    {
    }

    /** GET /api/notifikasi?belum_terbaca=1 */
    public function daftar(Request $request)
    {
        $idPengguna = $request->user()->getIdPengguna();
        $hanyaBelum = filter_var($request->query('belum_terbaca', false), FILTER_VALIDATE_BOOLEAN);

        $daftar = $hanyaBelum
            ? Notifikasi::cariBelumTerbaca($idPengguna)
            : Notifikasi::where('id_pengguna', $idPengguna)
                ->orderByDesc('waktu')
                ->orderByDesc('id_notifikasi')
                ->limit(50)
                ->get();

        return response()->json([
            'belum_terbaca' => Notifikasi::where('id_pengguna', $idPengguna)->where('status_baca', false)->count(),
            'data'          => $daftar->map(fn (Notifikasi $n) => [
                'id_notifikasi' => $n->getIdNotifikasi(),
                'tipe'          => $n->getTipe()->value,
                'judul'         => $n->getJudul(),
                'isi'           => $n->getIsi(),
                'status_baca'   => $n->isStatusBaca(),
                'waktu'         => $n->getWaktu()?->format('Y-m-d H:i:s'),
            ])->values()->all(),
        ]);
    }

    /** POST /api/notifikasi/{id}/baca */
    public function baca(Request $request, int $id)
    {
        $this->layanan->tandaiTerbaca($id, $request->user()->getIdPengguna());

        return response()->json(['pesan' => 'Notifikasi ditandai terbaca.']);
    }

    /** POST /api/notifikasi/baca-semua */
    public function bacaSemua(Request $request)
    {
        Notifikasi::where('id_pengguna', $request->user()->getIdPengguna())
            ->where('status_baca', false)
            ->update(['status_baca' => true]);

        return response()->json(['pesan' => 'Semua notifikasi ditandai terbaca.']);
    }
}
