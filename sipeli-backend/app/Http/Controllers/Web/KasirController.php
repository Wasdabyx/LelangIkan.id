<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PembayaranNelayan;
use App\Models\TransaksiPenjualan;
use App\Services\DepositService;
use App\Services\PembayaranService;
use App\Services\PortalNelayanService;
use App\Services\SettlementService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Dasbor Kasir TPI (UC-06, UC-07, UC-08): tagihan pembeli, settlement nelayan, dan saldo pembeli.
 * Semua aturan nominal, status, dan audit tetap dijalankan oleh Service yang sama dengan API.
 */
class KasirController extends Controller
{
    public function __construct(
        private PembayaranService $pembayaran,
        private SettlementService $settlement,
        private DepositService $deposit,
        private PortalNelayanService $portal,
    ) {
    }

    /**
     * Kasir hanya boleh menyentuh settlement TPI-nya sendiri. Tanpa pemeriksaan ini,
     * id pada URL dapat diganti untuk melihat/mengunduh data TPI lain.
     */
    private function pembayaranMilikTpi(int $id, Request $request): PembayaranNelayan
    {
        $pembayaran = PembayaranNelayan::findOrFail($id);
        $idTpi = $pembayaran->kedatangan?->getIdTpi();
        abort_unless($idTpi !== null && (int) $idTpi === (int) $request->user()->getIdTpi(), 403,
            'Bukti settlement ini milik TPI lain.');

        return $pembayaran;
    }

    /** GET /dasbor/kasir/tagihan */
    public function tagihan(Request $request)
    {
        return view('web.kasir.tagihan', [
            'tagihan' => $this->pembayaran->tagihanTerbuka($request->user()),
            'lunas'   => $this->pembayaran->lunasHariIni($request->user()),
            'metode'  => \App\Enums\MetodeBayar::nilai(),
        ]);
    }

    /** POST /dasbor/kasir/tagihan/{id}/bayar */
    public function bayar(Request $request, int $id)
    {
        $data = $request->validate([
            'metode'          => ['required', Rule::in(\App\Enums\MetodeBayar::nilai())],
            'nominal'         => ['required', 'numeric', 'gt:0'],
            'nomor_referensi' => ['nullable', 'string', 'max:40'],
        ], [
            'metode.required'  => 'Metode pembayaran wajib dipilih.',
            'nominal.required' => 'Nominal pembayaran wajib diisi.',
            'nominal.gt'       => 'Nominal harus lebih dari Rp0.',
        ]);

        $trx = $this->pembayaran->bayar(
            $request->user(),
            $id,
            \App\Enums\MetodeBayar::from($data['metode']),
            (float) $data['nominal'],
            $data['nomor_referensi'] ?? null,
        );

        return back()->with('sukses', 'Pembayaran tagihan ' . $trx->getKodeTransaksi() . ' tercatat (' . \App\Support\Tampilan::labelStatus($trx->getStatus()->value) . ').');
    }

    /** GET /dasbor/kasir/settlement */
    public function settlement(Request $request)
    {
        $tanggal = $request->query('tanggal');

        return view('web.kasir.settlement', [
            'tanggal'    => $tanggal,
            'kedatangan' => $this->settlement->daftarKedatangan($request->user(), $tanggal),
            'caraCair'   => SettlementService::CARA_CAIR,
        ]);
    }

    /** POST /dasbor/kasir/settlement/{idKedatangan} */
    public function hitungSettlement(Request $request, int $idKedatangan)
    {
        $data = $request->validate([
            'potongan_lain'       => ['nullable', 'numeric', 'min:0'],
            'keterangan_potongan' => ['nullable', 'string', 'max:200'],
        ], [
            'potongan_lain.min' => 'Potongan lain tidak boleh negatif.',
        ]);

        $pembayaran = $this->settlement->hitung(
            $request->user(),
            $idKedatangan,
            (float) ($data['potongan_lain'] ?? 0),
            $data['keterangan_potongan'] ?? null,
        );

        return redirect()
            ->route('kasir.settlement.rincian', $pembayaran->getIdBayarNelayan())
            ->with('sukses', 'Perhitungan settlement tersimpan dengan kode bukti ' . $pembayaran->getKodeBukti() . '.');
    }

    /** GET /dasbor/kasir/settlement/{id} */
    public function rincianSettlement(Request $request, int $id)
    {
        $pembayaran = $this->pembayaranMilikTpi($id, $request);
        $pemilik = $pembayaran->kedatangan?->kapal?->pemilik;

        return view('web.kasir.settlement-rincian', [
            'rincian'  => $this->settlement->rincianPembayaran($pembayaran),
            'caraCair' => SettlementService::CARA_CAIR,
            'pemilik'  => $pemilik,
            // Tautan yang baru terbit hanya tampil sekali (token + kode 4 digit) lewat session.
            'tautanBaru' => $request->session()->get('tautan_nelayan'),
        ]);
    }

    /** GET /dasbor/kasir/settlement/{id}/bukti.pdf  (FR-60) */
    public function buktiPdf(Request $request, int $id)
    {
        $pembayaran = $this->pembayaranMilikTpi($id, $request);

        $pdf = Pdf::loadView('pdf.bukti-nelayan', [
            'p'       => $this->settlement->rincianPembayaran($pembayaran),
            'dicetak' => now(),
        ])->setPaper('a5', 'portrait');

        return $pdf->download($pembayaran->getKodeBukti() . '.pdf');
    }

    /** POST /dasbor/kasir/settlement/{id}/tautan  (FR-59) */
    public function terbitkanTautanNelayan(Request $request, int $id)
    {
        $pembayaran = $this->pembayaranMilikTpi($id, $request);
        $pemilik = $pembayaran->kedatangan?->kapal?->pemilik;

        if (! $pemilik) {
            return back()->withErrors(['id_pemilik' => 'Kapal pada kedatangan ini belum memiliki data pemilik, tautan portal tidak dapat diterbitkan.']);
        }

        $data = $request->validate([
            'umur_jam' => ['nullable', 'integer', 'min:1', 'max:72'],
        ], [
            'umur_jam.min' => 'Masa berlaku tautan minimal 1 jam.',
            'umur_jam.max' => 'Masa berlaku tautan paling lama 72 jam.',
        ]);

        $hasil = $this->portal->terbitkanTautan($pemilik, $request->user(), $data['umur_jam'] ?? null);

        return redirect()
            ->route('kasir.settlement.rincian', $id)
            ->with('tautan_nelayan', $hasil)
            ->with('sukses', 'Tautan portal nelayan untuk ' . $hasil['nama_pemilik'] . ' diterbitkan. Sampaikan kode verifikasi secara terpisah.');
    }

    /** POST /dasbor/kasir/settlement/{id}/cairkan */
    public function cairkan(Request $request, int $id)
    {
        $data = $request->validate([
            'cara_pencairan'  => ['required', Rule::in(SettlementService::CARA_CAIR)],
            'nominal'         => ['nullable', 'numeric', 'gt:0'],
            'nomor_referensi' => ['nullable', 'string', 'max:40'],
        ], [
            'cara_pencairan.required' => 'Cara pencairan wajib dipilih.',
        ]);

        $pembayaran = $this->settlement->cairkan(
            $request->user(),
            $id,
            $data['cara_pencairan'],
            isset($data['nominal']) ? (float) $data['nominal'] : null,
            $data['nomor_referensi'] ?? null,
        );

        return redirect()
            ->route('kasir.settlement.rincian', $id)
            ->with('sukses', 'Pencairan tercatat. Kode bukti ' . $pembayaran->getKodeBukti() . ' siap dicetak.');
    }

    /** GET /dasbor/kasir/saldo */
    public function saldo(Request $request)
    {
        $kataKunci = trim((string) $request->query('cari', ''));
        $hasil = null;
        $rincian = null;

        if ($kataKunci !== '') {
            $request->validate(['cari' => ['min:3']], ['cari.min' => 'Kata kunci pencarian minimal 3 karakter.']);
            $hasil = $this->deposit->cariPembeli($request->user(), $kataKunci);
        }
        if ($idPembeli = (int) $request->query('pembeli', 0)) {
            $rincian = $this->deposit->rincian($request->user(), $idPembeli);
        }

        return view('web.kasir.saldo', [
            'kataKunci' => $kataKunci,
            'hasil'     => $hasil,
            'rincian'   => $rincian,
        ]);
    }

    /** POST /dasbor/kasir/saldo/{id}/mutasi */
    public function mutasi(Request $request, int $id)
    {
        $data = $request->validate([
            'jenis'      => ['required', Rule::in(['SETOR', 'PENARIKAN', 'PENYESUAIAN'])],
            'nominal'    => ['required', 'numeric', 'gt:0'],
            'metode'     => ['nullable', Rule::in(['TUNAI', 'TRANSFER', 'QRIS'])],
            'arah'       => ['nullable', Rule::in(['KREDIT', 'DEBIT'])],
            'referensi'  => ['nullable', 'string', 'max:60'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ], [
            'nominal.gt'       => 'Nominal harus lebih dari Rp0.',
            'jenis.required'   => 'Jenis mutasi wajib dipilih.',
        ]);

        $mutasi = $this->deposit->buatMutasi(
            $request->user(),
            $id,
            $data['jenis'],
            (float) $data['nominal'],
            $data['metode'] ?? null,
            $data['arah'] ?? null,
            $data['referensi'] ?? null,
            $data['keterangan'] ?? null,
        );

        $pesan = $mutasi->status === 'MENUNGGU_PERSETUJUAN'
            ? 'Pengajuan penyesuaian saldo berhasil dicatat dan sedang menunggu persetujuan pimpinan.'
            : 'Mutasi saldo berhasil dicatat dan saldo pembeli telah diperbarui.';

        return redirect()
            ->route('kasir.saldo', ['pembeli' => $id, 'cari' => $request->input('cari', '')])
            ->with('sukses', $pesan);
    }

    /** POST /dasbor/kasir/saldo/{id}/limit-kredit (plafon bayar tunai pasca-lelang) */
    public function aturLimitKredit(Request $request, int $id)
    {
        $data = $request->validate([
            'limit_kredit' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'alasan'       => ['required', 'string', 'min:5', 'max:200'],
        ], [
            'limit_kredit.required' => 'Limit kredit wajib diisi.',
            'limit_kredit.min'      => 'Limit kredit tidak boleh kurang dari Rp0.',
            'alasan.required'       => 'Alasan penetapan limit kredit wajib diisi.',
            'alasan.min'            => 'Alasan minimal 5 karakter.',
        ]);

        $rincian = $this->deposit->aturLimitKredit($request->user(), $id, (float) $data['limit_kredit'], $data['alasan']);

        return redirect()
            ->route('kasir.saldo', ['pembeli' => $id, 'cari' => $request->input('cari', '')])
            ->with('sukses', 'Limit kredit diperbarui menjadi ' . \App\Support\Tampilan::rupiah($rincian['limit_kredit'])
                . '. Daya beli efektif sekarang ' . \App\Support\Tampilan::rupiah($rincian['daya_beli_efektif']) . '.');
    }
}
