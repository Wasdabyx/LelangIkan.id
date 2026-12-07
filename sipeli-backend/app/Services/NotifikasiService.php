<?php

namespace App\Services;

use App\Enums\TipeNotifikasi;
use App\Models\LotLelang;
use App\Models\Notifikasi;
use App\Models\SesiLelang;
use App\Models\TransaksiPenjualan;
use Illuminate\Support\Facades\Log;

/**
 * Kelas kendali NotifikasiService (DPPL Tabel 3.72).
 * Mencatat notifikasi dalam aplikasi ke tabel `notifikasi` untuk OUTBID (FR-22),
 * kemenangan lelang, pembukaan lot yang dipantau (FR-64), dan pembayaran.
 */
class NotifikasiService
{
    public function kirimTertinggal(int $idPengguna, int $idSesi, ?float $hargaTertinggi = null): ?Notifikasi
    {
        $sesi = SesiLelang::with('lot')->find($idSesi);
        $kodeLot = $sesi?->lot?->getKodeLot() ?? ('#' . $idSesi);
        $harga = $hargaTertinggi ?? (float) ($sesi?->getHargaBerjalan() ?? 0);
        $rp = 'Rp' . number_format($harga, 0, ',', '.');

        return $this->simpan(
            $idPengguna,
            TipeNotifikasi::OUTBID,
            "Tawaran tertinggal pada lot {$kodeLot}",
            "Tawaran Anda pada lot {$kodeLot} telah dilewati. Harga tertinggi sekarang {$rp}/kg.",
        );
    }

    public function kirimMenang(int $idPengguna, int $idTransaksi): ?Notifikasi
    {
        $trx = TransaksiPenjualan::with('lot')->find($idTransaksi);
        if (! $trx) {
            return null;
        }
        $kodeLot = $trx->lot?->getKodeLot() ?? '-';
        $total = 'Rp' . number_format((float) $trx->getTotalTagihan(), 0, ',', '.');

        return $this->simpan(
            $idPengguna,
            TipeNotifikasi::MENANG,
            "Anda memenangkan lot {$kodeLot}",
            "Tagihan {$trx->getKodeTransaksi()} sebesar {$total} telah dibuat. Segera lunasi sebelum batas waktu pembayaran.",
        );
    }

    public function kirimLotDipantauDibuka(int $idPengguna, int $idLot): ?Notifikasi
    {
        $lot = LotLelang::find($idLot);
        $kodeLot = $lot?->getKodeLot() ?? ('#' . $idLot);

        return $this->simpan(
            $idPengguna,
            TipeNotifikasi::LOT_DIPANTAU_DIBUKA,
            "Sesi lelang lot {$kodeLot} dibuka",
            "Lot {$kodeLot} pada daftar pantauan Anda baru saja mulai dilelang.",
        );
    }

    public function kirimPembayaran(int $idPengguna, string $judul, string $isi): ?Notifikasi
    {
        return $this->simpan($idPengguna, TipeNotifikasi::PEMBAYARAN, $judul, $isi);
    }

    public function tandaiTerbaca(int $idNotifikasi, ?int $idPengguna = null): void
    {
        $q = Notifikasi::whereKey($idNotifikasi);
        if ($idPengguna !== null) {
            $q->where('id_pengguna', $idPengguna);
        }
        $notif = $q->first();
        $notif?->tandaiTerbaca();
    }

    private function simpan(int $idPengguna, TipeNotifikasi $tipe, string $judul, string $isi): ?Notifikasi
    {
        try {
            $notif = new Notifikasi([
                'id_pengguna' => $idPengguna,
                'tipe'        => $tipe->value,
                'judul'       => mb_substr($judul, 0, 120),
                'isi'         => $isi,
                'status_baca' => false,
                'waktu'       => now(),
            ]);
            $notif->kirim();

            return $notif;
        } catch (\Throwable $e) {
            Log::warning('Gagal menyimpan notifikasi.', ['id_pengguna' => $idPengguna, 'galat' => $e->getMessage()]);

            return null;
        }
    }
}
