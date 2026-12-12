<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Pemformatan tampilan antarmuka web. Angka rupiah selalu ditulis utuh (bukan disingkat)
 * karena nominal pelelangan dipakai sebagai dasar pembayaran dan retribusi.
 */
final class Tampilan
{
    /** 1250000 -> "1.250.000" (tanpa "Rp", pemisah ribuan titik sesuai kaidah Indonesia). */
    public static function angka(mixed $nilai, int $desimal = 0): string
    {
        return number_format((float) $nilai, $desimal, ',', '.');
    }

    /** 1250000 -> "Rp1.250.000" */
    public static function rupiah(mixed $nilai): string
    {
        return 'Rp' . self::angka($nilai);
    }

    /** 1250.5 kg -> "1.250,5 kg" */
    public static function kg(mixed $nilai): string
    {
        return self::angka($nilai, 2) . ' kg';
    }

    /** "2026-11-21 09:12:03" -> "21 Nov 2026 09:12" */
    public static function waktu(?string $nilai): string
    {
        if (! $nilai) {
            return '-';
        }

        try {
            return Carbon::parse($nilai)->locale('id')->translatedFormat('d M Y H:i');
        } catch (\Throwable) {
            return $nilai;
        }
    }

    /** "2026-11-21" -> "21 November 2026" */
    public static function tanggal(?string $nilai): string
    {
        if (! $nilai) {
            return '-';
        }

        try {
            return Carbon::parse($nilai)->locale('id')->translatedFormat('d F Y');
        } catch (\Throwable) {
            return $nilai;
        }
    }

    /** 95 -> "01:35" (sisa waktu sesi lelang). */
    public static function detik(int $detik): string
    {
        $detik = max(0, $detik);

        return sprintf('%02d:%02d', intdiv($detik, 60), $detik % 60);
    }

    /** Mengubah kode enum mentah menjadi teks yang mudah dibaca. */
    public static function labelStatus(?string $status): string
    {
        if (! $status) {
            return '-';
        }

        return match (strtoupper($status)) {
            'AKTIF'                => 'Aktif',
            'NONAKTIF'             => 'Nonaktif',
            'DIBLOKIR'             => 'Diblokir',
            'KEDALUWARSA'          => 'Kedaluwarsa',
            'LUNAS'                => 'Lunas',
            'BELUM_DIBAYAR'        => 'Belum Dibayar',
            'DIBAYAR_SEBAGIAN'     => 'Dibayar Sebagian',
            'DIBATALKAN'           => 'Dibatalkan',
            'DITAHAN'              => 'Ditahan',
            'MENUNGGU_LELANG'      => 'Siap Lelang',
            'DILELANG'             => 'Sedang Dilelang',
            'DIPERPANJANG'         => 'Diperpanjang',
            'TERJUAL'              => 'Terjual',
            'TIDAK_TERJUAL'        => 'Tidak Terjual',
            'SELESAI'              => 'Selesai',
            'DITUTUP'              => 'Ditutup',
            'BERHASIL'             => 'Berhasil',
            'MENUNGGU_PERSETUJUAN' => 'Menunggu Persetujuan',
            'DISETUJUI'            => 'Disetujui',
            'DITOLAK'              => 'Ditolak',
            'NAIK'                 => 'Naik',
            'TURUN'                => 'Turun',
            default                => ucwords(strtolower(str_replace('_', ' ', $status))),
        };
    }

    /** Label metode pembayaran pembeli. */
    public static function labelMetodeBayar(?string $metode): string
    {
        if (! $metode) {
            return '-';
        }

        return match (strtoupper($metode)) {
            'SALDO'    => 'Potong Deposit (Saldo)',
            'TUNAI'    => 'Tunai',
            'QRIS'     => 'QRIS',
            'TRANSFER' => 'Transfer',
            default    => ucwords(strtolower(str_replace('_', ' ', $metode))),
        };
    }

    /** Label cara pencairan dana nelayan. */
    public static function labelCaraCair(?string $cara): string
    {
        if (! $cara) {
            return '-';
        }

        return match (strtoupper($cara)) {
            'TUNAI'             => 'Tunai',
            'TRANSFER_REKENING' => 'Transfer Rekening',
            'KARTU_NELAYAN'     => 'Kartu Nelayan',
            default             => ucwords(strtolower(str_replace('_', ' ', $cara))),
        };
    }

    /** Warna lencana status (selaras tema aplikasi mobile LelangIkan.id). */
    public static function warnaStatus(string $status): string
    {
        return match (strtoupper($status)) {
            'AKTIF', 'LUNAS', 'SELESAI', 'DIBAYAR', 'TERJUAL', 'BERHASIL', 'DISETUJUI' => 'inline-flex items-center rounded border border-emerald-200 bg-[#ECFDF3] text-[#067647]',
            'BELUM_DIBAYAR', 'MENUNGGU_PERSETUJUAN', 'DITUTUP', 'MENUNGGU_LELANG'       => 'inline-flex items-center rounded border border-amber-200 bg-[#FFFAEB] text-[#B54708]',
            'DIBAYAR_SEBAGIAN', 'DIPERPANJANG', 'DILELANG', 'TERDAFTAR'                 => 'inline-flex items-center rounded border border-[#B3D4E6] bg-laut-muda text-laut',
            'DIBATALKAN', 'TIDAK_TERJUAL', 'GAGAL', 'NONAKTIF', 'DIBLOKIR', 'DITOLAK'   => 'inline-flex items-center rounded border border-rose-200 bg-[#FEF3F2] text-[#B42318]',
            default                                                                      => 'inline-flex items-center rounded border border-slate-200 bg-[#F2F4F7] text-[#344054]',
        };
    }
}
