# LelangIkan.id

LelangIkan.id adalah sistem informasi pelelangan ikan untuk Tempat Pelelangan Ikan (TPI) yang berfungsi sebagai titik layanan (Point of Sale) dengan kemampuan lelang harga secara real-time.

Proyek ini dibuat untuk Tugas Besar mata kuliah Implementasi dan Pengujian Perangkat Lunak (IMPAL), Program Studi S1 Informatika, Fakultas Informatika, Universitas Telkom.

**Kelompok:** Muhammad Afin Alfiansyah, Muhammad Hunafa Anwar, Farrel Tampubolon, Gabriello Piberta Pinem

## Dokumen

| Dokumen | Isi |
|---|---|
| [SKPL-LelangIkan.id.pdf](SKPL-LelangIkan.id.pdf) | Spesifikasi Kebutuhan Perangkat Lunak (77 hlm): kebutuhan fungsional, use case, aktor |
| [DPPL-LelangIkan.id.pdf](DPPL-LelangIkan.id.pdf) | Deskripsi Perancangan Perangkat Lunak (109 hlm): class diagram, ERD, rancangan antarmuka, algoritma |
| [UserManual-LelangIkan.id.pdf](UserManual-LelangIkan.id.pdf) | Panduan Pengguna (34 hlm): pemakaian aplikasi mobile dan dasbor web per peran |
| [DUPL-LelangIkan.id.pdf](DUPL-LelangIkan.id.pdf) | Dokumen Uji Perangkat Lunak (44 hlm): rencana pengujian, 14 basis path white-box, dan hasil uji (108 butir diterima, 0 ditolak) |

Repositori ini memuat **versi PDF** keempat dokumen. Sumber diagramnya ada di
[`diagrams/`](diagrams).

## Aplikasi mobile

Aplikasi mobile memuat layar untuk **petugas pendataan, petugas timbang, dan pembeli**. Setelah
masuk, pengguna diarahkan otomatis ke layar sesuai perannya.

| No | Tampilan | Use case | Pengguna | Ringkasan |
|---|---|---|---|---|
| 1 | Login (FormMasukUI) | Autentikasi | Semua peran | Masuk dengan nama pengguna dan kata sandi, token Sanctum, batas 5 kali percobaan gagal per 60 detik |
| 2 | Form Kedatangan & Tangkapan | UC-01 | Petugas Pendataan | Mencari kapal, mencatat data pelayaran dan perkiraan tangkapan per jenis ikan dan grade, simpan sebagai draf atau langsung terdaftar, menghasilkan nomor kedatangan beserta QR |
| 3 | Form Penimbangan & Label Lot | UC-02 | Petugas Timbang | Memilih kedatangan (pindai QR, ketik nomor, atau dari daftar), menimbang per keranjang, memeriksa selisih terhadap estimasi, menetapkan harga pembukaan, membuat lot lelang, dan mencetak label A6 berisi QR |
| 4 | Ruang Lelang | UC-04 | Pembeli | Penawaran jarak jauh mode NAIK dan TURUN secara real-time (Laravel Reverb); setiap penawaran diperiksa terhadap harga minimum, batas 10x, dan daya beli |
| 5 | Pesanan, Tagihan, dan Pengambilan | UC-04 | Pembeli | Daftar pesanan dan tagihan, pelunasan dari saldo atau kasir, dan penjadwalan pengambilan |

**Timbangan (FR-07).** Petugas timbang memilih sumber berat pada layar *Ganti sumber timbangan*:

| Sumber | Perangkat | Cara | Label di layar |
|---|---|---|---|
| Bluetooth (BLE) | ponsel/tablet dengan Expo dev build | Pindai, pilih timbangan, data dibaca dari notifikasi karakteristik (format teks ASCII, mis. `ST,GS,+ 30.55kg`) | Timbangan Bluetooth |
| Kabel USB/Serial | Chrome/Edge di laptop (Web Serial, 9600 8N1) | Pilih Port, bacaan dibaca per baris | Timbangan kabel (USB/Serial) |
| Simulasi | semua perangkat | tanpa perangkat keras | Timbangan **Simulasi** (titik status kuning) |

Berat dianggap **stabil** bila tidak berubah selama 1,5 detik (aturan yang sama untuk ketiga
sumber). Input manual tetap tersedia dan wajib disertai alasan. Nama perangkat yang dipakai
tersimpan pada kolom `lot_lelang.perangkat_timbang`, sehingga label lot tidak pernah menyebut
"simulasi" sebagai timbangan sungguhan.

## Antarmuka web (operator, kasir, pimpinan, administrator)

Selain aplikasi mobile, sistem memiliki **antarmuka web** pada backend Laravel. Pembagian platform
mengikuti SKPL v1.1 Bagian I.B: petugas pendataan, petugas timbang, dan pembeli memakai aplikasi
mobile; operator lelang, kasir, pimpinan/dinas, dan administrator sistem memakai web; nelayan
dilayani **portal baca-saja** melalui `GET /api/nelayan/rekap` dan `GET /api/nelayan/bukti/{id}.pdf`
dengan token khusus dan kode verifikasi 4 digit; ruang pelelangan memakai papan lelang layar besar.

**Tautan portal nelayan bersifat sekali pakai (FR-59).** Tautan membawa token dan kode verifikasi
4 digit serta berlaku maksimal 72 jam. Saat dibuka pertama kali dengan kode yang benar, tautan
ditandai terpakai (`dipakai_pada`) dan nelayan memperoleh **sesi baca-saja 30 menit** yang juga
dipakai untuk mengunduh bukti PDF tanpa mengirim token lagi. Pembukaan kedua ditolak dengan pesan
"Tautan sudah dipakai", dan unduhan memakai token lama juga ditolak. Kode yang salah **tidak**
menghanguskan tautan, jadi nelayan boleh salah ketik. Fitur ini tidak menambah tabel: penanda
pemakaian dan sesi disimpan sebagai kolom pada `tautan_akses_nelayan`, sehingga struktur tetap
27 tabel sesuai ERD fisik DPPL.

**Penawaran di tempat dan saklar lelang jarak jauh (FR-63, BT-03).** Operator dapat mencatat
tawaran pembeli yang mengangkat tangan langsung di ruang lelangan: buka *Pantau Sesi* →
panel **Catat tawaran di tempat**, pilih pembeli, isi harga per kg. Baris penawaran tersimpan
dengan kanal `DI_TEMPAT`; aturan harga minimum, daya beli, dan perpanjangan dijalankan
`LelangService` yang sama dengan aplikasi mobile. Administrator dapat mematikan kanal jarak jauh
di *Konfigurasi* → **Kanal lelang jarak jauh**; saat dimatikan, aplikasi mobile menolak tawaran
dengan pesan yang menyebut sebabnya, sedangkan lelang di tempat tetap berjalan (perubahan
tercatat pada jejak audit sebagai `UBAH_KANAL_JARAK_JAUH`).

| Halaman | Use case | Pengguna |
|---|---|---|
| Antrean lot, buka sesi, pemantauan sesi 1 detik, tutup sesi | UC-03, UC-05 | Operator Lelang |
| Tagihan pembeli & pelunasan, settlement nelayan & pencairan, saldo pembeli | UC-06, UC-07, UC-08 | Kasir TPI |
| Ringkasan harian, laporan & analitik (+CSV dan PDF), persetujuan penyesuaian saldo | UC-10, UC-12 | Pimpinan |
| Data master, pengguna & peran, konfigurasi, jejak audit | UC-11 | Administrator |
| Papan lelang baca-saja (tanpa masuk) | FR-41, FR-43 | Ruang pelelangan |

Rincian halaman dan rancangan teknisnya ada di
[`sipeli-backend/WEB-ANTARMUKA.md`](sipeli-backend/WEB-ANTARMUKA.md).

## Foto lot dan foto contoh jenis ikan

Setiap lot dapat memiliki foto agar Operator Lelang dan Pembeli bisa melihat kondisi ikan.

- **Foto lot (opsional).** Petugas Timbang memotret ikan dari layar Label Lot dengan tombol **Ambil Foto**. Di HP tombol ini membuka kamera belakang. Di Chrome tombol ini membuka webcam, dan tersedia juga tombol **Pilih File**. Foto hanya dapat diambil atau diganti sebelum lot dilelang (status DRAFT_HARGA atau MENUNGGU_LELANG). Berkas foto disimpan di `sipeli-backend/storage/app/private/foto-lot/` dengan nama acak dan dicatat di tabel `foto_lot` (kelas FotoLot, relasi lot_lelang 1 --- 0..* foto_lot). Foto ditampilkan melalui `GET /api/foto-lot/{nama}`.
- **Foto contoh jenis ikan.** Lot yang belum difoto menampilkan foto contoh sesuai jenis ikannya, dengan tanda "Contoh" agar tidak dikira foto lot asli. Foto contoh tersimpan di `sipeli-mobile/assets/ikan/`.
- **Lokasi tampil:**
  - Petugas Timbang: daftar baris kedatangan dan Label Lot.
  - Operator Lelang (antarmuka web): Antrean Lelang dan pemantauan sesi.
  - Pembeli: daftar lot, tab Pesanan, tab Lelang, dan Ruang Lelang.
- Ketuk foto untuk melihatnya dalam ukuran besar.

### Sumber foto contoh

Semua foto contoh berasal dari [Wikimedia Commons](https://commons.wikimedia.org). Foto telah diperkecil dan diberi latar buram menjadi 480 x 320 piksel. Hasil ubahan tersebut berlisensi sama dengan foto aslinya.

| Berkas | Jenis ikan | Pembuat | Lisensi | Sumber |
|---|---|---|---|---|
| `cakalang.jpg` | Cakalang (Katsuwonus pelamis) | Sahat Ratmuangkhwang | [CC BY 3.0](https://creativecommons.org/licenses/by/3.0/) | [Katsuwonus pelamis Thailand.jpg](https://commons.wikimedia.org/wiki/File:Katsuwonus_pelamis_Thailand.jpg) |
| `tongkol.jpg` | Tongkol (Euthynnus affinis) | Mohammad Moazzam Khan | [CC BY 3.0](https://creativecommons.org/licenses/by/3.0/) | [Euthynnus affinis.jpg](https://commons.wikimedia.org/wiki/File:Euthynnus_affinis.jpg) |
| `tuna.jpg` | Tuna Sirip Kuning (Thunnus albacares) | Hugues Evano (IFREMER) | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) | [Thon albacore (Thunnus albacares) (Ifremer 00764-87616).jpg](https://commons.wikimedia.org/wiki/File:Thon_albacore_%28Thunnus_albacares%29_%28Ifremer_00764-87616%29.jpg) |
| `kembung.jpg` | Kembung (Rastrelliger kanagurta) | Sahat Ratmuangkhwang | [CC BY 3.0](https://creativecommons.org/licenses/by/3.0/) | [Rastrelliger kanagurta Thailand.jpg](https://commons.wikimedia.org/wiki/File:Rastrelliger_kanagurta_Thailand.jpg) |
| `layur.jpg` | Layur (Trichiurus lepturus) | D. Ross Robertson | Domain publik | [Trichiurus lepturus SI.jpg](https://commons.wikimedia.org/wiki/File:Trichiurus_lepturus_SI.jpg) |
| `kakap.jpg` | Kakap Merah (Lutjanus malabaricus) | U.S. Food and Drug Administration | Domain publik | [Lutjanus malabaricus (FDA 164).jpg](https://commons.wikimedia.org/wiki/File:Lutjanus_malabaricus_%28FDA_164%29.jpg) |
| `udang.jpg` | Udang Jerbung (Penaeus merguiensis) | RubyGoes | [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/) | [Penaeus merguiensis.jpg](https://commons.wikimedia.org/wiki/File:Penaeus_merguiensis.jpg) |
| `cumi.jpg` | Cumi-cumi (contoh: Loligo vulgaris) | Hans Hillewaert | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) | [Loligo vulgaris.jpg](https://commons.wikimedia.org/wiki/File:Loligo_vulgaris.jpg) |

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend (API) | PHP 8.2+, Laravel 11, Laravel Sanctum |
| Database | MySQL 8 atau MariaDB 10.6+ (mis. XAMPP atau Laragon); basis data pengujian `sipeli_test` |
| Real-time | Laravel Reverb (WebSocket, port 8080) untuk peristiwa penawaran; polling 1 detik menjadi cadangan bila kanal terputus |
| Aplikasi mobile | React Native dengan Expo SDK 57, dijalankan lewat Expo Go (Android 9 ke atas) atau versi web di port 8081 |
| Pustaka mobile | expo-camera (pindai QR), expo-print dan expo-sharing (cetak dan bagikan label), expo-secure-store (penyimpanan token), qrcode, react-native-svg |

## Struktur repositori

```
LelangIkan.id/
├── diagrams/                       sumber diagram drawio (use case, ERD, diagram kelas)
├── SKPL-LelangIkan.id.pdf          Spesifikasi Kebutuhan Perangkat Lunak (77 hlm)
├── DPPL-LelangIkan.id.pdf          Deskripsi Perancangan Perangkat Lunak (109 hlm)
├── UserManual-LelangIkan.id.pdf    Panduan Pengguna (34 hlm)
├── DUPL-LelangIkan.id.pdf            Dokumen Uji Perangkat Lunak (44 hlm)
├── skrip/                          skrip cadangkan dan pulihkan basis data (cadangkan.sh, pulihkan.sh)
├── berkas-pengujian/                 berkas pengujian: panduan, konfigurasi PHPUnit, test unit, dan script uji
├── sipeli-backend/                 API Laravel
│   ├── app/Enums/                  status dan kode peran
│   ├── app/Http/Controllers/Api/   AutentikasiController, KedatanganController, PenimbanganController
│   ├── app/Http/Controllers/Web/   dasbor web: Operator, Kasir, Pimpinan, Admin, Papan, Autentikasi
│   ├── app/Http/Middleware/        CekPeran (API), WebCekPeran (halaman web)
│   ├── app/Http/Requests/          validasi isian
│   ├── app/Models/                 entitas sesuai class diagram DPPL
│   ├── app/Services/               logika use case (dipakai bersama API dan antarmuka web)
│   ├── app/Support/                pemformatan rupiah, tanggal, dan lencana status
│   ├── database/migrations/        struktur tabel sesuai ERD DPPL
│   ├── database/seeders/           satu seeder: data awal + data demo
│   ├── tests/Unit/                 AlgoritmaLelangDanPortalTest (pengujian unit PHPUnit)
│   ├── resources/views/web/        halaman Blade antarmuka web (layout, operator, kasir, pimpinan, admin)
│   ├── routes/api.php              daftar alamat API
│   └── routes/web.php              antarmuka web: masuk, dasbor per peran, papan lelang
└── sipeli-mobile/                  aplikasi Expo
    ├── App.js                      pemulihan sesi dan pemilihan layar sesuai peran
    └── src/
        ├── config.js               alamat server (IP laptop)
        ├── api.js                  penghubung ke API
        ├── components/             komponen bersama (kolom, tombol, QR, pilih waktu)
        ├── antrean.js              antrean lokal saat jaringan putus (NFR-09)
        ├── realtime.js             langganan peristiwa Laravel Reverb
        ├── polling.js              pengambilan berkala saat kanal real-time putus
        └── screens/
            ├── LoginScreen.js      masuk, registrasi, aktivasi surel
            ├── kedatangan/         UC-01 (petugas pendataan)
            ├── penimbangan/        UC-02 (petugas timbang)
            └── pembeli/            UC-04: lelang, pesanan, tagihan, pengambilan
```

## Cara menjalankan

### Prasyarat

- PHP 8.2 atau lebih baru dan Composer
- MySQL 8 atau MariaDB 10.6+ (XAMPP atau Laragon boleh dipakai)
- Node.js 18 atau lebih baru
- Aplikasi Expo Go di HP Android
- Laptop dan HP tersambung ke jaringan Wi-Fi yang sama

### 1. Backend

1. Nyalakan MySQL/MariaDB, lalu buat dua database kosong: `sipeli` untuk aplikasi dan `sipeli_test` untuk pengujian PHPUnit (lewat phpMyAdmin atau klien MySQL lain).
2. Jalankan perintah berikut di folder `sipeli-backend`:

   ```
   composer install
   copy .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve --host=0.0.0.0 --port=8000
   ```

   Pada terminal kedua, jalankan server WebSocket Reverb (port 8080) agar penawaran tampil real-time di aplikasi pembeli dan dasbor operator:

   ```
   php artisan reverb:start --host=0.0.0.0 --port=8080
   ```

   Bila server Reverb berhenti, aplikasi mobile dan dasbor web tetap mutakhir lewat polling 1 detik.

   Bila memakai Git Bash, ganti `copy` dengan `cp`. Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` di `.env` bila berbeda dari bawaan XAMPP (`root` tanpa kata sandi); kunci `REVERB_*` pada `.env.example` sudah mengarah ke port 8080. Seeder dapat dijalankan ulang dengan `php artisan db:seed` dan tidak menghapus data. Jangan gunakan `migrate:fresh` kecuali memang ingin menghapus seluruh isi database.

3. Buka `http://127.0.0.1:8000/up` di browser. Halaman "Application up" menandakan server berjalan.

### Antarmuka web

Antarmuka web memakai aset Tailwind yang dibangun dengan Vite, sehingga perlu satu kali build:

```
cd sipeli-backend
npm install
npm run build
```

Setelah server backend berjalan, buka `http://127.0.0.1:8000`. Halaman masuk tersedia untuk peran
operator lelang, kasir, pimpinan, dan administrator; papan lelang dapat dibuka tanpa masuk pada
`http://127.0.0.1:8000/papan-lelang`. Petugas pendataan, petugas timbang, pembeli, dan nelayan
tetap memakai aplikasi mobile.

### Menjalankan pengujian backend

Pengujian unit memakai PHPUnit dengan berkas `tests/Unit/AlgoritmaLelangDanPortalTest.php`
dan konfigurasi `phpunit.xml`. Konfigurasi tersebut memakai basis data MySQL `sipeli_test`
dengan trait `RefreshDatabase`, jadi cukup buat database kosong `sipeli_test`, lalu dari
folder `sipeli-backend` jalankan:

```bash
php vendor/bin/phpunit tests/Unit/AlgoritmaLelangDanPortalTest.php
```

Hasil yang diharapkan: `OK (6 tests, 27 assertions)`. Keenam pengujian mencakup daya beli
(saldo dan limit kredit dikurangi tagihan terbuka), portal nelayan dengan sesi sekali pakai,
penawaran di bawah harga minimum atau di atas 10x harga pembukaan, penawaran saat daya beli
kurang atau penawar sudah menjadi penawar tertinggi, dan usulan harga.

Selain pengujian unit, aplikasi yang hidup juga sudah diuji dengan Dokumen Uji Perangkat
Lunak (DUPL): 94 kasus integrasi API, 8 kasus white-box tambahan pada method inti lelang,
dan 14 basis path white-box, semuanya lulus (108 butir diterima, 0 ditolak). Rincian kasus
dan hasil pengujian ada pada [DUPL-LelangIkan.id.pdf](DUPL-LelangIkan.id.pdf).

Berkas-berkas yang dipakai menjalankan pengujian disertakan pada folder
[`berkas-pengujian/`](berkas-pengujian): `PANDUAN-PENGUJIAN.txt` berisi cara menjalankan
pengujian dari nol (termasuk instalasi bagi yang belum memasang aplikasi), `phpunit.xml`
dan `tests/` untuk pengujian unit, `router.php` sebagai pendukung server, serta folder
`script-pengujian/` berisi script uji integrasi API, white-box, dan Reverb.

### 2. Aplikasi mobile

1. Jalankan `npm install` di folder `sipeli-mobile`.
2. Salin `.env.example` menjadi `.env`, lalu isi `EXPO_PUBLIC_API_URL` dengan alamat backend yang dapat dijangkau perangkat. Untuk ponsel fisik, gunakan alamat jaringan laptop Anda; jangan commit file `.env`.
3. Jalankan `npx expo start --clear`, lalu pindai QR yang muncul dengan aplikasi Expo Go. Untuk membuka versi web di laptop (port 8081), gunakan `npx expo start --web --host localhost --clear`.

Pastikan ponsel dan laptop berada di jaringan yang sama, backend dijalankan pada port 8000, dan Windows Firewall mengizinkan `php.exe` pada jaringan Private.

## Akun demo

Kata sandi semua akun: `sipeli12345`

| Nama pengguna | Peran | Platform | Tampilan setelah login |
|---|---|---|---|
| `pendata` | Petugas Pendataan | mobile | Form Kedatangan & Tangkapan |
| `timbang` | Petugas Timbang | mobile | Form Penimbangan & Label Lot |
| `pembeli` | Pembeli | mobile | Pemesanan lot, lelang real-time, tagihan, dan pengambilan |
| `operator` | Operator Lelang | **web** | Antrean lot, buka sesi, pantau sesi, tutup sesi |
| `kasir` | Kasir TPI | **web** | Tagihan & pelunasan, settlement nelayan, saldo pembeli |
| `pimpinan` | Pimpinan | **web** | Ringkasan harian, laporan & analitik, persetujuan saldo |
| `admin` | Administrator | **web** | Data master, pengguna & peran, konfigurasi, jejak audit |
| `nelayan` | Nelayan | portal | Portal baca-saja melalui tautan sekali pakai: rekap hasil lelang dan bukti settlement |

Aplikasi mobile hanya memuat layar untuk peran **pendata, timbang, dan pembeli** (UC-01, UC-02,
UC-04). Akun `operator`, `kasir`, atau `pimpinan` **ditolak saat masuk** di aplikasi mobile:
aplikasi langsung mencabut token yang baru diterbitkan, tidak menyimpan sesi, dan menampilkan
pesan bahwa peran tersebut dilayani dasbor web. Sesi lama milik peran web yang masih tersimpan di
perangkat juga dibuang saat aplikasi dibuka.

Yang **tidak** berubah: rute API tetap lengkap sesuai **SKPL Tabel IV.6**, termasuk `/api/operator`,
`/api/kasir`, dan `/api/pimpinan`. Penolakan hanya pada lapisan tampilan aplikasi mobile, sehingga
pengujian wewenang per peran (`uji_rute_resmi.py`) dan integrasi lain tetap berjalan.

`php artisan migrate --seed` menjalankan **satu seeder** (`DatabaseSeeder`) yang mengisi data
awal (peran A1–A8, TPI, delapan akun contoh, konfigurasi, tarif retribusi, jenis ikan, grade
mutu, pemilik kapal, kapal) sekaligus data demo: riwayat lot 30 hari, enam kedatangan hari
ini, dan skenario lelang hari ini yaitu satu sesi aktif (600 detik), dua sesi terjual (satu tagihan
lunas dan satu dibayar sebagian), serta satu sesi tidak terjual.

Untuk mengulang dari nol sebelum pengujian manual:

```bash
php artisan migrate:fresh --seed
```

`php artisan db:seed` (tanpa `fresh`) juga aman: seeder bersifat idempoten dan tidak
menggandakan data.

| Nomor | Status | Kegunaan saat demo |
|---|---|---|
| KDT-00041, KDT-00042 | DITIMBANG | Contoh kedatangan yang semua barisnya sudah menjadi lot |
| KDT-00043 sampai KDT-00045 | TERDAFTAR | Siap ditimbang oleh Petugas Timbang |
| KDT-00046 | DRAF | Contoh draf yang dapat dilengkapi oleh Petugas Pendataan |

## Pembayaran dan pengambilan hasil lelang

Setiap penawaran diperiksa terhadap **daya beli** pembeli, yaitu saldo ditambah limit kredit
(FR-21). Tawaran yang melebihi daya beli ditolak dengan pesan yang menyebutkan batas tersebut.
Pembeli mengonfirmasi setiap tawaran sebelum dikirim; bila menang, tagihan harus dilunasi
maksimal 2 jam setelah sesi ditutup. Tagihan tanpa pembayaran yang melewati batas waktu dibatalkan dan lot kembali berstatus tidak terjual. Pembeli dapat melunasi dari saldo aplikasi atau membayar melalui Kasir TPI dengan tunai, transfer, atau QRIS (simulasi). Setelah lunas, pembeli memilih pengambilan hari ini atau besok.

## Ringkasan Pimpinan

Pimpinan dapat melihat ringkasan sesi aktif dan ditutup, sesi yang menghasilkan penjualan atau tidak terjual (termasuk transaksi yang dibatalkan), nilai penjualan, pembayaran yang diterima, serta jumlah dan sisa tagihan belum lunas. Ringkasan dibatasi ke TPI pengguna yang masuk dan dapat difilter berdasarkan tanggal. Tanggal sesi memakai waktu mulai/penutupan, transaksi memakai waktu transaksi, dan pembayaran memakai waktu bayar.

## Daftar API

Semua alamat berawalan `/api`; totalnya **92 rute** dari **146 rute** aplikasi (54 rute antarmuka web). Tabel di bawah
memuat rute yang dipakai langsung oleh aplikasi mobile. Rute untuk antarmuka web (operator,
kasir, pimpinan, administrator) dan portal nelayan dapat dilihat lengkap dengan
`php artisan route:list --path=api`; ringkasan resminya ada pada **SKPL Tabel IV.6**.

Selain `/masuk`, `/aktivasi`, `/foto-lot/{nama}`, dan `/nelayan/*`, setiap permintaan wajib
menyertakan header `Authorization: Bearer <token>`.

| Metode | Alamat | Peran | Fungsi |
|---|---|---|---|
| POST | `/masuk` | Semua | Login, menghasilkan token |
| GET | `/saya` | Semua | Data pengguna yang sedang login |
| POST | `/keluar` | Semua | Logout, menghapus token perangkat ini |
| GET | `/kapal?cari=` | Petugas Pendataan, Petugas Timbang | Mencari kapal (minimal 3 huruf) |
| GET | `/referensi/tangkapan` | Petugas Pendataan, Petugas Timbang | Daftar jenis ikan dan grade mutu |
| GET | `/kedatangan` | Petugas Pendataan, Petugas Timbang | Daftar kedatangan hari ini |
| POST | `/kedatangan` | Petugas Pendataan | Menyimpan kedatangan baru (UC-01) |
| GET | `/kedatangan/{id}` | Petugas Pendataan | Detail kedatangan (untuk melengkapi draf) |
| PUT | `/kedatangan/{id}` | Petugas Pendataan | Memperbarui draf kedatangan |
| GET | `/penimbangan/{kode}` | Petugas Timbang | Data kedatangan untuk ditimbang, beserta usulan harga |
| POST | `/lot` | Petugas Timbang | Menyimpan hasil timbang dan membuat lot lelang (UC-02) |
| GET | `/lot/{kode}` | Petugas Pendataan, Petugas Timbang, Operator Lelang | Data lot (dipakai untuk cetak ulang label) |
| POST | `/lot/{id}/cetak` | Petugas Timbang | Mencatat pencetakan label |
| POST | `/lot/{id}/foto` | Petugas Timbang | Mengunggah atau mengganti foto lot (JPG/PNG/WEBP, maks. 5 MB, sebelum lot dilelang) |
| GET | `/foto-lot/{nama}` | Tanpa token | Menampilkan foto lot (nama berkas acak) |
| POST | `/pembeli/tagihan/{id}/bayar-saldo` | Pembeli | Melunasi sisa tagihan dari saldo aplikasi |
| POST | `/pembeli/tagihan/{id}/pengambilan` | Pembeli | Menjadwalkan pengambilan hari ini atau besok setelah lunas |
| GET | `/pembeli/saldo` | Pembeli | Saldo, limit kredit, daya beli efektif, tagihan terbuka, dan riwayat mutasi milik sendiri (FR-33) |
| GET | `/pimpinan/ringkasan?tanggal=YYYY-MM-DD` | Pimpinan | Ringkasan operasional dan keuangan untuk tanggal tertentu (tanggal opsional, default hari ini) |
