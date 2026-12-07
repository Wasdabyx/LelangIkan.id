<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FC-03 / ALG-07 (SKPL Bagian III.A.5) & NFR-13:
 * - `penawaran.perlu_tinjauan` menandai tawaran pencilan di atas Q3 + 1.5 * IQR 7 hari terakhir
 *   tanpa menolak penawaran.
 * - `tautan_akses_nelayan.percobaan_gagal` dan `diblokir_pada` memblokir tautan setelah
 *   3 salah ketik kode verifikasi 4 digit.
 *
 * Tidak menambah tabel baru sehingga skema tetap 27 tabel sesuai ERD DPPL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penawaran', function (Blueprint $table) {
            $table->boolean('perlu_tinjauan')->default(false)->after('kanal');
        });

        Schema::table('tautan_akses_nelayan', function (Blueprint $table) {
            $table->unsignedTinyInteger('percobaan_gagal')->default(0)->after('jumlah_akses');
            $table->dateTime('diblokir_pada')->nullable()->after('percobaan_gagal');
        });
    }

    public function down(): void
    {
        Schema::table('tautan_akses_nelayan', function (Blueprint $table) {
            $table->dropColumn(['percobaan_gagal', 'diblokir_pada']);
        });

        Schema::table('penawaran', function (Blueprint $table) {
            $table->dropColumn('perlu_tinjauan');
        });
    }
};
