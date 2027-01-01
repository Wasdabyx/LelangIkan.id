<?php

namespace Tests\Unit;

use App\Enums\KanalPenawaran;
use App\Enums\KodePeran;
use App\Enums\MetodeBayar;
use App\Enums\StatusLot;
use App\Models\DaftarPantauan;
use App\Models\GradeMutu;
use App\Models\JenisIkan;
use App\Models\Kapal;
use App\Models\KedatanganKapal;
use App\Models\Konfigurasi;
use App\Models\LotLelang;
use App\Models\PemilikKapal;
use App\Models\Pengguna;
use App\Models\SaldoPembeli;
use App\Models\TarifRetribusi;
use App\Models\TautanAksesNelayan;
use App\Models\Tpi;
use App\Services\DepositService;
use App\Services\LelangService;
use App\Services\LotService;
use App\Services\PembayaranService;
use App\Services\PortalNelayanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AlgoritmaLelangDanPortalTest extends TestCase
{
    use RefreshDatabase;

    private Tpi $tpi;
    private Pengguna $operator;
    private Pengguna $pembeli1;
    private Pengguna $pembeli2;
    private JenisIkan $jenis;
    private GradeMutu $grade;
    private PemilikKapal $pemilik;
    private Kapal $kapal;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            [1, 'Petugas Pendataan'],
            [2, 'Petugas Timbang'],
            [3, 'Operator Lelang'],
            [4, 'Pembeli'],
            [5, 'Kasir TPI'],
            [6, 'Pimpinan'],
            [7, 'Administrator Sistem'],
            [8, 'Nelayan'],
        ] as [$id, $nama]) {
            DB::table('peran')->updateOrInsert(
                ['id_peran' => $id],
                ['nama_peran' => $nama, 'deskripsi' => $nama],
            );
        }

        $this->tpi = Tpi::create([
            'kode_tpi' => 'PLR', 'nama_tpi' => 'TPI Palabuhanratu',
            'alamat' => 'Sukabumi', 'kabupaten' => 'Sukabumi',
        ]);
        Konfigurasi::updateOrCreate(['kunci' => 'id_tpi_aktif'], ['nilai' => (string) $this->tpi->id_tpi, 'waktu_ubah' => now()]);
        Konfigurasi::updateOrCreate(['kunci' => 'kode_tpi'], ['nilai' => 'PLR', 'waktu_ubah' => now()]);
        Konfigurasi::updateOrCreate(['kunci' => 'lelang_jarak_jauh_aktif'], ['nilai' => '1', 'waktu_ubah' => now()]);

        TarifRetribusi::create([
            'nama' => 'Retribusi Standar', 'persentase' => 3.0, 'nominal_minimum' => 0,
            'berlaku_mulai' => now()->subYear()->toDateString(), 'status' => true,
        ]);

        $this->operator = Pengguna::create([
            'nama_pengguna' => 'op1', 'nama_lengkap' => 'Operator Satu', 'surel' => 'op1@test.local',
            'kata_sandi' => 'rahasia123', 'id_peran' => KodePeran::OPERATOR_LELANG->value,
            'id_tpi' => $this->tpi->id_tpi, 'status_aktif' => 1, 'surel_terverifikasi_pada' => now(),
        ]);
        $this->pembeli1 = Pengguna::create([
            'nama_pengguna' => 'pb1', 'nama_lengkap' => 'Pembeli Satu', 'surel' => 'pb1@test.local',
            'kata_sandi' => 'rahasia123', 'id_peran' => KodePeran::PEMBELI->value,
            'id_tpi' => $this->tpi->id_tpi, 'status_aktif' => 1, 'surel_terverifikasi_pada' => now(),
        ]);
        $this->pembeli2 = Pengguna::create([
            'nama_pengguna' => 'pb2', 'nama_lengkap' => 'Pembeli Dua', 'surel' => 'pb2@test.local',
            'kata_sandi' => 'rahasia123', 'id_peran' => KodePeran::PEMBELI->value,
            'id_tpi' => $this->tpi->id_tpi, 'status_aktif' => 1, 'surel_terverifikasi_pada' => now(),
        ]);

        SaldoPembeli::create(['id_pembeli' => $this->pembeli1->id_pengguna, 'saldo' => 5_000_000, 'limit_kredit' => 0, 'status' => 'AKTIF']);
        SaldoPembeli::create(['id_pembeli' => $this->pembeli2->id_pengguna, 'saldo' => 10_000_000, 'limit_kredit' => 0, 'status' => 'AKTIF']);

        $this->jenis = JenisIkan::create(['nama_jenis' => 'Cakalang', 'kategori' => 'PELAGIS_BESAR', 'satuan' => 'KG', 'status' => true]);
        $this->grade = GradeMutu::create(['kode_grade' => 'A', 'deskripsi' => 'Mutu Utama', 'faktor_harga' => 1.0]);
        $this->pemilik = PemilikKapal::create(['nama' => 'H. Usman', 'nik' => '3202010101800001', 'no_telepon' => '081234567890']);
        $this->kapal = Kapal::create(['nama_kapal' => 'KM Sinar', 'nomor_registrasi' => 'PLR-001', 'gt' => 15, 'id_pemilik' => $this->pemilik->id_pemilik, 'status' => 'AKTIF']);
    }

    private function buatLotSiap(float $beratKg = 100.0, float $hargaPembukaan = 20_000.0): LotLelang
    {
        $kedatangan = new KedatanganKapal();
        $kedatangan->setIdTpi($this->tpi->id_tpi);
        $kedatangan->setIdPetugas($this->operator->id_pengguna);
        $kedatangan->setIdKapal($this->kapal->id_kapal);
        $kedatangan->setTanggal(now()->toDateString());
        $kedatangan->setJam('06:00');
        $kedatangan->setNamaKapten('Kapten Budi');
        $kedatangan->setJumlahAbk(8);
        $kedatangan->setNomorSurat('SPB/PLR/' . random_int(1000, 9999));
        $kedatangan->simpan();
        $tangkapan = $kedatangan->tambahBarisTangkapan($this->jenis->id_jenis, $this->grade->id_grade, $beratKg, 4);
        $kedatangan->hitungTotalEstimasi();
        $kedatangan->simpan();
        $kedatangan->daftarkan();

        $lot = LotLelang::create([
            'kode_lot' => 'PLR-' . now()->format('ymd') . '-' . random_int(1000, 9999),
            'id_tangkapan' => $tangkapan->id_tangkapan,
            'id_petugas_timbang' => $this->operator->id_pengguna,
            'berat_aktual' => $beratKg,
            'harga_pembukaan' => $hargaPembukaan,
            'status' => StatusLot::MENUNGGU_LELANG->value,
            'waktu_timbang' => now(),
        ]);

        DaftarPantauan::create(['kode_pemesanan' => 'PNT-' . random_int(10000, 99999), 'id_pembeli' => $this->pembeli1->id_pengguna, 'id_lot' => $lot->id_lot, 'notifikasi_aktif' => true]);
        DaftarPantauan::create(['kode_pemesanan' => 'PNT-' . random_int(10000, 99999), 'id_pembeli' => $this->pembeli2->id_pengguna, 'id_lot' => $lot->id_lot, 'notifikasi_aktif' => true]);

        return $lot;
    }

    public function test_daya_beli_dikurangi_tagihan_terbuka_dan_rekomendasi_median_7_hari(): void
    {
        $lelang = app(LelangService::class);
        $lot1 = $this->buatLotSiap(100, 30_000);
        $sesi1 = $lelang->buka($this->operator, $lot1->id_lot, 60, 1_000, 'NAIK');

        [$penawaran, $duplikat] = $lelang->ajukanTawaran(
            $this->pembeli1, $sesi1->id_sesi, 40_000, (string) Str::uuid(), '127.0.0.1', KanalPenawaran::DI_TEMPAT,
        );
        $this->assertFalse($duplikat);
        $this->assertEquals(40_000, (float) $penawaran->getHargaPerKg());

        $lelang->tutupManual($this->operator, $sesi1->id_sesi, 'Pengujian penutupan');

        $this->assertEquals(998_000.0, SaldoPembeli::dayaBeli($this->pembeli1->id_pengguna));

        foreach ([38_000, 42_000] as $hargaSesi) {
            $lotTambahan = $this->buatLotSiap(50, 30_000);
            $sesiTambahan = $lelang->buka($this->operator, $lotTambahan->id_lot, 60, 1_000, 'NAIK');
            $lelang->ajukanTawaran(
                $this->pembeli2, $sesiTambahan->id_sesi, $hargaSesi, (string) Str::uuid(), '127.0.0.1', KanalPenawaran::DI_TEMPAT,
            );
            $lelang->tutupManual($this->operator, $sesiTambahan->id_sesi, 'Pengujian median');
        }

        $rekomendasi = app(LotService::class)->usulanHarga($this->jenis->id_jenis, $this->grade->id_grade);
        $this->assertEquals('MEDIAN_7_HARI', $rekomendasi['metode']);
        $this->assertEquals(40_000.0, $rekomendasi['harga']);
    }

    public function test_portal_nelayan_sekali_pakai_sesi_dan_blokir_tiga_kali_gagal(): void
    {
        $portal = app(PortalNelayanService::class);
        $terbit = $portal->terbitkanTautan($this->pemilik, $this->operator, 24);

        for ($i = 1; $i <= 3; $i++) {
            try {
                $portal->buka($terbit['token'], $terbit['kode_verifikasi'] === '0000' ? '9999' : '0000');
                $this->fail('Seharusnya gagal karena kode salah.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('kode_verifikasi', $e->errors());
            }
        }

        $tautan = TautanAksesNelayan::cariDariToken($terbit['token']);
        $this->assertTrue($tautan->sudahDiblokir());

        $terbit2 = $portal->terbitkanTautan($this->pemilik, $this->operator, 24);
        $aktif = $portal->buka($terbit2['token'], $terbit2['kode_verifikasi']);
        $this->assertNotEmpty($aktif->sesi_token);
        $this->assertEquals($aktif->id_tautan, $portal->bukaSesi($aktif->sesi_token)->id_tautan);

        $this->expectException(ValidationException::class);
        $portal->buka($terbit2['token'], $terbit2['kode_verifikasi']);
    }

    public function test_pembeli_tanpa_saldo_dapat_menawar_dengan_limit_kredit_lalu_bayar_tunai(): void
    {
        $kasir = Pengguna::create([
            'nama_pengguna' => 'ksr1', 'nama_lengkap' => 'Kasir Satu', 'surel' => 'ksr1@test.local',
            'kata_sandi' => 'rahasia123', 'id_peran' => KodePeran::KASIR->value,
            'id_tpi' => $this->tpi->id_tpi, 'status_aktif' => 1, 'surel_terverifikasi_pada' => now(),
        ]);
        $pembeliTunai = Pengguna::create([
            'nama_pengguna' => 'pbtunai', 'nama_lengkap' => 'Pembeli Tunai', 'surel' => 'pbtunai@test.local',
            'kata_sandi' => 'rahasia123', 'id_peran' => KodePeran::PEMBELI->value,
            'id_tpi' => $this->tpi->id_tpi, 'status_aktif' => 1, 'surel_terverifikasi_pada' => now(),
        ]);
        SaldoPembeli::create(['id_pembeli' => $pembeliTunai->id_pengguna, 'saldo' => 0, 'limit_kredit' => 0, 'status' => 'AKTIF']);

        $rincian = app(DepositService::class)->aturLimitKredit(
            $kasir, $pembeliTunai->id_pengguna, 3_000_000, 'Verifikasi KTP bakul bayar tunai',
        );
        $this->assertEquals(0.0, $rincian['saldo']);
        $this->assertEquals(3_000_000.0, $rincian['daya_beli_efektif']);

        $lot = $this->buatLotSiap(50, 20_000);
        DaftarPantauan::create(['kode_pemesanan' => 'PNT-99999', 'id_pembeli' => $pembeliTunai->id_pengguna, 'id_lot' => $lot->id_lot, 'notifikasi_aktif' => true]);

        $lelang = app(LelangService::class);
        $sesi = $lelang->buka($this->operator, $lot->id_lot, 60, 1_000, 'NAIK');

        [$penawaran] = $lelang->ajukanTawaran(
            $pembeliTunai, $sesi->id_sesi, 25_000, (string) Str::uuid(), '127.0.0.1', KanalPenawaran::DI_TEMPAT,
        );
        $this->assertEquals(25_000.0, (float) $penawaran->getHargaPerKg());

        $sesiTutup = $lelang->tutupManual($this->operator, $sesi->id_sesi, 'Selesai');
        $trx = $sesiTutup->transaksi;

        app(PembayaranService::class)->bayar(
            $kasir, $trx->id_transaksi, MetodeBayar::TUNAI, (float) $trx->getTotalTagihan(), null,
        );
        $this->assertEquals(3_000_000.0, SaldoPembeli::dayaBeli($pembeliTunai->id_pengguna));
    }

    public function test_penawaran_gagal_bila_di_bawah_harga_minimum_atau_di_atas_10x_pembukaan(): void
    {
        $lelang = app(LelangService::class);
        $lot = $this->buatLotSiap(50, 20_000);
        $sesi = $lelang->buka($this->operator, $lot->id_lot, 60, 1_000, 'NAIK');

        try {
            $lelang->ajukanTawaran(
                $this->pembeli1, $sesi->id_sesi, 19_000, (string) Str::uuid(), '127.0.0.1', KanalPenawaran::DI_TEMPAT,
            );
            $this->fail('Seharusnya ditolak karena harga di bawah harga pembukaan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('harga_per_kg', $e->errors());
        }

        try {
            $lelang->ajukanTawaran(
                $this->pembeli1, $sesi->id_sesi, 250_000, (string) Str::uuid(), '127.0.0.1', KanalPenawaran::DI_TEMPAT,
            );
            $this->fail('Seharusnya ditolak karena harga > 10x harga pembukaan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('harga_per_kg', $e->errors());
        }
    }

    public function test_penawaran_gagal_bila_daya_beli_kurang_atau_sudah_penawar_tertinggi(): void
    {
        $lelang = app(LelangService::class);
        $lot = $this->buatLotSiap(200, 20_000);
        $sesi = $lelang->buka($this->operator, $lot->id_lot, 60, 1_000, 'NAIK');

        try {
            // 200 kg x Rp30.000 = Rp6.000.000 > saldo pembeli1 (Rp5.000.000)
            $lelang->ajukanTawaran(
                $this->pembeli1, $sesi->id_sesi, 30_000, (string) Str::uuid(), '127.0.0.1', KanalPenawaran::DI_TEMPAT,
            );
            $this->fail('Seharusnya ditolak karena daya beli tidak cukup.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('harga_per_kg', $e->errors());
        }

        // Tawaran valid: 200 kg x Rp22.000 = Rp4.400.000 <= Rp5.000.000
        $kunci = (string) Str::uuid();
        [$pertama, $dup1] = $lelang->ajukanTawaran(
            $this->pembeli1, $sesi->id_sesi, 22_000, $kunci, '127.0.0.1', KanalPenawaran::DI_TEMPAT,
        );
        $this->assertFalse($dup1);

        // Idempotensi: kunci yang sama mengembalikan baris yang sama dengan penanda duplikat = true
        [$kedua, $dup2] = $lelang->ajukanTawaran(
            $this->pembeli1, $sesi->id_sesi, 22_000, $kunci, '127.0.0.1', KanalPenawaran::DI_TEMPAT,
        );
        $this->assertTrue($dup2);
        $this->assertEquals($pertama->id_penawaran, $kedua->id_penawaran);

        // Penawar tertinggi mencoba menawar lagi dengan kunci baru -> ditolak
        $this->expectException(ValidationException::class);
        $lelang->ajukanTawaran(
            $this->pembeli1, $sesi->id_sesi, 24_000, (string) Str::uuid(), '127.0.0.1', KanalPenawaran::DI_TEMPAT,
        );
    }

    public function test_usulan_harga_fallback_harga_terakhir_dan_kosong(): void
    {
        $jenisBaru = JenisIkan::create(['nama_jenis' => 'Tenggiri', 'kategori' => 'PELAGIS_BESAR', 'satuan' => 'KG', 'status' => true]);
        $lotSvc = app(LotService::class);

        // Cabang kosong (belum ada riwayat sama sekali)
        $kosong = $lotSvc->usulanHarga($jenisBaru->id_jenis, $this->grade->id_grade);
        $this->assertNull($kosong['harga']);
        $this->assertNull($kosong['metode']);

        // Cabang fallback HARGA_TERAKHIR (< 3 transaksi terjual, tetapi ada lot sebelumnya)
        $this->buatLotSiap(40, 27_300);
        $fallback = $lotSvc->usulanHarga($this->jenis->id_jenis, $this->grade->id_grade);
        $this->assertEquals('HARGA_TERAKHIR', $fallback['metode']);
        $this->assertEquals(27_500.0, $fallback['harga']); // dibulatkan ke atas kelipatan Rp500
    }
}