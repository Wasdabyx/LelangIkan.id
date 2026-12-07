<?php

namespace App\Enums;

/**
 * Enumerasi TipeNotifikasi (DPPL Tabel 3.92 & Gambar 3.27).
 */
enum TipeNotifikasi: string
{
    case OUTBID = 'OUTBID';
    case MENANG = 'MENANG';
    case PEMBAYARAN = 'PEMBAYARAN';
    case LOT_DIPANTAU_DIBUKA = 'LOT_DIPANTAU_DIBUKA';
    case SISTEM = 'SISTEM';
}
