<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaldoPembeli extends Model
{
    protected $table = 'saldo_pembeli';
    protected $primaryKey = 'id_saldo';
    public $timestamps = false;
    protected $fillable = ['id_pembeli', 'saldo', 'limit_kredit', 'status'];

    protected function casts(): array
    {
        return ['saldo' => 'decimal:2', 'limit_kredit' => 'decimal:2'];
    }

    public function getIdSaldo(): int { return (int) $this->id_saldo; }
    public function getIdPembeli(): int { return (int) $this->id_pembeli; }
    public function getSaldo(): string { return (string) $this->saldo; }
    public function getLimitKredit(): string { return (string) $this->limit_kredit; }
    public function getStatus(): string { return (string) $this->status; }

    /**
     * DPPL Class Diagram SaldoPembeli::setLimitKredit(limit, olehAdmin):
     * memperbarui plafon kredit pembeli agar dapat menawar di lelang lalu melunasi secara tunai di kasir,
     * serta mencatat perubahan ke audit_log.
     */
    public function setLimitKredit(float $limit, ?Pengguna $olehPetugas = null, ?string $alasan = null): void
    {
        $lama = (float) $this->limit_kredit;
        $this->limit_kredit = number_format(max(0.0, $limit), 2, '.', '');
        $this->save();

        app(\App\Services\AuditService::class)->catat(
            $olehPetugas,
            'UBAH_LIMIT_KREDIT',
            'saldo_pembeli',
            $this->getIdSaldo(),
            ['id_pembeli' => $this->getIdPembeli(), 'limit_kredit' => $lama],
            ['id_pembeli' => $this->getIdPembeli(), 'limit_kredit' => (float) $this->limit_kredit, 'alasan' => $alasan],
        );
    }

    public function hitungDayaBeli(float $tagihanTerbuka): float
    {
        if ($this->status !== 'AKTIF') {
            return 0.0;
        }

        return max(0.0, round((float) $this->saldo + (float) $this->limit_kredit - $tagihanTerbuka, 2));
    }

    public function pembeli()
    {
        return $this->belongsTo(Pengguna::class, 'id_pembeli', 'id_pengguna');
    }

    public function mutasi()
    {
        return $this->hasMany(MutasiSaldo::class, 'id_saldo', 'id_saldo')->orderByDesc('waktu');
    }

    /**
     * QRY-03 & DPPL Tabel 3.64: daya beli efektif = max(0, saldo + limit kredit - sisa tagihan terbuka).
     * Mengembalikan 0 bila pembeli belum punya baris saldo atau saldonya sedang diblokir.
     */
    public static function dayaBeli(int $idPembeli): float
    {
        $saldo = static::where('id_pembeli', $idPembeli)->first();
        if (! $saldo || $saldo->status !== 'AKTIF') {
            return 0.0;
        }

        $tagihanTerbuka = TransaksiPenjualan::where('id_pembeli', $idPembeli)
            ->whereIn('status', ['BELUM_DIBAYAR', 'DIBAYAR_SEBAGIAN'])
            ->get()
            ->sum(fn (TransaksiPenjualan $transaksi) => $transaksi->sisaTagihan());

        return max(0.0, round((float) $saldo->saldo + (float) $saldo->limit_kredit - (float) $tagihanTerbuka, 2));
    }
}
