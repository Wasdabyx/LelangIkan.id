<?php

namespace App\Models;

use App\Enums\TipeNotifikasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Kelas entitas Notifikasi (SKPL Tabel III.16, DPPL Tabel 3.91 & Gambar 3.27).
 * Menyimpan pemberitahuan dalam aplikasi (OUTBID, MENANG, PEMBAYARAN, LOT_DIPANTAU_DIBUKA, SISTEM).
 */
class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';
    public $timestamps = false;

    protected $fillable = [
        'id_pengguna',
        'tipe',
        'judul',
        'isi',
        'status_baca',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'status_baca' => 'boolean',
            'waktu'       => 'datetime',
        ];
    }

    public function getIdNotifikasi(): int { return (int) $this->id_notifikasi; }
    public function getIdPengguna(): int { return (int) $this->id_pengguna; }
    public function getTipe(): TipeNotifikasi { return TipeNotifikasi::tryFrom((string) $this->tipe) ?? TipeNotifikasi::SISTEM; }
    public function getJudul(): string { return (string) $this->judul; }
    public function getIsi(): string { return (string) $this->isi; }
    public function isStatusBaca(): bool { return (bool) $this->status_baca; }
    public function getWaktu() { return $this->waktu; }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function tandaiTerbaca(): void
    {
        $this->status_baca = true;
        $this->save();
    }

    public function kirim(): void
    {
        if (! $this->waktu) {
            $this->waktu = now();
        }
        $this->save();
    }

    public static function cariBelumTerbaca(int $idPengguna): Collection
    {
        return static::where('id_pengguna', $idPengguna)
            ->where('status_baca', false)
            ->orderByDesc('waktu')
            ->orderByDesc('id_notifikasi')
            ->get();
    }
}
