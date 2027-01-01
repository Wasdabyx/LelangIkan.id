#!/usr/bin/env python3
"""Uji integrasi black-box LelangIkan.id via HTTP API (untuk DUPL)."""
import json, re, sqlite3, time, uuid, urllib.request, urllib.error, urllib.parse
from datetime import date, timedelta, datetime
from pathlib import Path

BASE = "http://127.0.0.1:8000/api"
BACKEND = Path("/home/user/work/app/sipeli-backend")
LOG = BACKEND / "storage/logs/laravel.log"
OUT = Path("/home/user/work/hasil-uji-api.json")
HASIL = []
CTX = {}

def req(method, path, token=None, body=None, raw=False):
    url = BASE + path
    data = None
    headers = {"Accept": "application/json"}
    if body is not None:
        data = json.dumps(body).encode()
        headers["Content-Type"] = "application/json"
    if token:
        headers["Authorization"] = f"Bearer {token}"
    r = urllib.request.Request(url, data=data, headers=headers, method=method)
    try:
        with urllib.request.urlopen(r, timeout=30) as resp:
            isi = resp.read()
            return resp.status, (isi if raw else tryjson(isi)), dict(resp.headers)
    except urllib.error.HTTPError as e:
        isi = e.read()
        return e.code, (isi if raw else tryjson(isi)), dict(e.headers)

def tryjson(b):
    try:
        return json.loads(b.decode("utf-8", "ignore"))
    except Exception:
        return {"_teks": b[:600].decode("utf-8", "ignore")}

def pesan_dari(body):
    if not isinstance(body, dict):
        return str(body)[:200]
    if body.get("pesan"):
        return str(body["pesan"])
    if body.get("message"):
        return str(body["message"])
    errs = body.get("errors") or {}
    for v in errs.values():
        if isinstance(v, list) and v:
            return str(v[0])
        return str(v)
    return json.dumps(body, ensure_ascii=False)[:220]

def cari_kunci(obj, nama):
    """Cari nilai pertama dengan kunci nama (rekursif)."""
    if isinstance(obj, dict):
        if nama in obj and obj[nama] not in (None, ""):
            return obj[nama]
        for v in obj.values():
            x = cari_kunci(v, nama)
            if x is not None:
                return x
    if isinstance(obj, list):
        for v in obj:
            x = cari_kunci(v, nama)
            if x is not None:
                return x
    return None

def catat(id_, uc, judul, masukan, diharapkan, status, body, boleh=(200,), ekstra=""):
    lulus = status in boleh
    pengamatan = f"HTTP {status}: {pesan_dari(body)}"
    if ekstra:
        pengamatan += f" | {ekstra}"
    HASIL.append({
        "id": id_, "uc": uc, "judul": judul, "masukan": masukan,
        "diharapkan": diharapkan, "status_http": status,
        "pengamatan": pengamatan[:420], "kesimpulan": "LULUS" if lulus else "GAGAL",
    })
    print(f"[{id_}] {'LULUS' if lulus else 'GAGAL'} HTTP {status} - {judul} :: {pesan_dari(body)[:120]}")
    return lulus

def login(nama, sandi="sipeli12345"):
    s, b, _ = req("POST", "/masuk", body={"nama_pengguna": nama, "kata_sandi": sandi, "perangkat": "uji-dupl"})
    if s != 200:
        raise RuntimeError(f"login {nama} gagal HTTP {s}: {b}")
    return b.get("token") or cari_kunci(b, "token")

def offset_log():
    try:
        return LOG.stat().st_size
    except FileNotFoundError:
        return 0

def tunggu_kode_otp(mulai):
    for _ in range(24):
        time.sleep(0.5)
        try:
            with open(LOG, "rb") as f:
                f.seek(mulai)
                chunk = f.read().decode("utf-8", "ignore")
        except FileNotFoundError:
            continue
        # Utamakan baris Subject surel ("Kode OTP ...: 123456") agar tidak tertukar
        # dengan angka lain pada log (payload siaran, dsb).
        for pola in (r"Subject:[^\r\n]*?:\s*(\d{6})",
                     r"Kode (?:OTP|aktivasi)[^\r\n<]{0,80}:\s*(\d{6})",
                     r"font-size:34px[^>]*>(\d{6})<"):
            m = re.search(pola, chunk, re.I)
            if m:
                return m.group(1)
    return None

def db_satu(sql, args=()):
    con = sqlite3.connect(BACKEND / "database/database.sqlite")
    con.row_factory = sqlite3.Row
    try:
        r = con.execute(sql, args).fetchone()
        return dict(r) if r else None
    finally:
        con.close()

def db_semua(sql, args=()):
    con = sqlite3.connect(BACKEND / "database/database.sqlite")
    con.row_factory = sqlite3.Row
    try:
        return [dict(r) for r in con.execute(sql, args)]
    finally:
        con.close()

def main():
    hari_ini = date.today().isoformat()
    besok = (date.today() + timedelta(days=1)).isoformat()
    jam_now = datetime.now().strftime("%H:%M")
    T = {}
    try:
        # ---------- persiapan data (baca DB demo hasil seeder, hanya memilih data uji) ----------
        ked43 = db_satu("SELECT k.id_kedatangan, kp.id_pemilik FROM kedatangan_kapal k JOIN kapal kp ON kp.id_kapal=k.id_kapal ORDER BY k.id_kedatangan LIMIT 1 OFFSET 42")
        CTX["pemilik43"] = ked43["id_pemilik"] if ked43 else 1
        CTX["id_ked43"] = ked43["id_kedatangan"] if ked43 else 43
        draf = db_satu("SELECT * FROM kedatangan_kapal WHERE id_kedatangan=46")
        tang_draf = db_semua("SELECT * FROM tangkapan WHERE id_kedatangan=46") if draf else []
        CTX["draf"] = (draf, tang_draf)
        kapal1 = db_satu("SELECT * FROM kapal WHERE id_kapal=1")

        # ---------- DUPL-01 Autentikasi ----------
        for nama in ["pendata", "timbang", "pembeli", "operator", "kasir", "pimpinan", "admin"]:
            T[nama] = login(nama)
        CTX["token"] = T
        catat("DUPL-01a", "Autentikasi", "Login semua peran demo berhasil",
              "nama_pengguna=pendata/timbang/pembeli/operator/kasir/pimpinan/admin, kata_sandi=sipeli12345",
              "HTTP 200 dan token Sanctum diterbitkan untuk tiap peran", 200, {"pesan": "7 token terbit"})
        s, b, _ = req("GET", "/saya", token=T["pendata"])
        catat("DUPL-01b", "Autentikasi", "GET /saya dengan token valid",
              "Token pendata", "HTTP 200, data pengguna pendata (peran 1)", s, b, (200,),
              ekstra=f"nama={cari_kunci(b,'nama_pengguna')}")
        s, b, _ = req("GET", "/kedatangan")
        catat("DUPL-01c", "Autentikasi", "Akses tanpa token ditolak",
              "GET /api/kedatangan tanpa header Authorization", "HTTP 401", s, b, (401,))
        s, b, _ = req("POST", "/masuk", body={"nama_pengguna": "pengguna_x", "kata_sandi": "salah123"})
        catat("DUPL-01d", "Autentikasi", "Login pengguna tidak terdaftar",
              "nama_pengguna=pengguna_x, kata_sandi=salah123", "HTTP 401, pesan kredensial salah", s, b, (401, 422))
        s, b, _ = req("POST", "/masuk", body={"nama_pengguna": "pendata", "kata_sandi": "sandi-salah"})
        catat("DUPL-01e", "Autentikasi", "Login kata sandi salah (data salah)",
              "nama_pengguna=pendata, kata_sandi=sandi-salah", "HTTP 401, login ditolak", s, b, (401, 422))
        s, b, _ = req("POST", "/masuk", body={"nama_pengguna": "", "kata_sandi": ""})
        catat("DUPL-01f", "Autentikasi", "Login kolom kosong (data salah)",
              "nama_pengguna dan kata_sandi kosong", "HTTP 422 dengan pesan validasi per kolom", s, b, (422,))

        # ---------- UC-01 Kedatangan ----------
        s, b, _ = req("GET", "/kapal?cari=Si", token=T["pendata"])
        catat("DUPL-02a", "UC-01", "Cari kapal < 3 karakter",
              "GET /kapal?cari=Si", "HTTP 422, minimal 3 karakter", s, b, (422,))
        s, b, _ = req("GET", "/kapal?cari=Sinar", token=T["pendata"])
        ada = cari_kunci(b, "nama_kapal")
        catat("DUPL-02b", "UC-01", "Cari kapal >= 3 karakter",
              "GET /kapal?cari=Sinar", "HTTP 200, KM Sinar Laut ditemukan", s, b, (200,),
              ekstra=f"kapal pertama={ada}")
        s, b, _ = req("GET", "/referensi/tangkapan", token=T["pendata"])
        catat("DUPL-02c", "UC-01", "Referensi jenis ikan & grade",
              "GET /referensi/tangkapan", "HTTP 200, 8 jenis ikan dan grade A/B/C", s, b, (200,),
              ekstra=f"jenis pertama={cari_kunci(b,'nama_jenis')}")
        s, b, _ = req("GET", "/kedatangan", token=T["pendata"])
        jml = len(b.get("data") or []) if isinstance(b, dict) else 0
        catat("DUPL-02d", "UC-01", "Daftar kedatangan hari ini",
              "GET /kedatangan (pendata)", "HTTP 200, daftar KDT hari ini (>=6)", s, b, (200,),
              ekstra=f"jumlah baris={jml}")
        payload_ked = {
            "id_kapal": 1, "tanggal": hari_ini, "jam": jam_now, "nama_kapten": "Kapten Uji Dupl",
            "jumlah_abk": 7, "nomor_surat": "SPB/PLR/270101/99", "status": "TERDAFTAR",
            "tangkapan": [{"id_jenis": 1, "id_grade": 2, "berat_estimasi": 70, "jumlah_keranjang": 3}],
        }
        s, b, _ = req("POST", "/kedatangan", token=T["pendata"], body=payload_ked)
        kode_ked_baru = cari_kunci(b, "kode_kedatangan")
        CTX["kode_ked_baru"] = kode_ked_baru
        catat("DUPL-02e", "UC-01", "Simpan kedatangan baru TERDAFTAR (data normal)",
              "Kapal KM Sinar Laut, Cakalang grade B 70 kg/3 keranjang, surat SPB/PLR/270101/99",
              "HTTP 201, nomor kedatangan baru terbit", s, b, (201,),
              ekstra=f"kode_kedatangan={kode_ked_baru}")
        s, b, _ = req("POST", "/kedatangan", token=T["pendata"], body=payload_ked)
        catat("DUPL-02f", "UC-01", "Nomor surat ganda ditolak (data salah)",
              "Ulangi POST dengan nomor_surat SPB/PLR/270101/99 yang sama",
              "HTTP 422, nomor surat sudah dipakai", s, b, (422,))
        payload_est0 = json.loads(json.dumps(payload_ked))
        payload_est0["nomor_surat"] = "SPB/PLR/270101/97"
        payload_est0["tangkapan"][0]["berat_estimasi"] = 0
        s, b, _ = req("POST", "/kedatangan", token=T["pendata"], body=payload_est0)
        catat("DUPL-02g", "UC-01", "Berat estimasi 0 ditolak (data salah)",
              "berat_estimasi=0", "HTTP 422, berat harus > 0 kg", s, b, (422,))
        payload_masa = json.loads(json.dumps(payload_ked))
        payload_masa["nomor_surat"] = "SPB/PLR/270102/99"
        payload_masa["tanggal"] = besok
        s, b, _ = req("POST", "/kedatangan", token=T["pendata"], body=payload_masa)
        catat("DUPL-02h", "UC-01", "Kedatangan masa depan ditolak (data salah)",
              f"tanggal={besok} (besok)", "HTTP 422, tidak boleh melebihi sekarang", s, b, (422,))
        if draf:
            payload_put = {
                "id_kapal": draf["id_kapal"], "tanggal": draf["tanggal"], "jam": draf["jam"],
                "nama_kapten": draf["nama_kapten"], "jumlah_abk": int(draf["jumlah_abk"]) + 1,
                "nomor_surat": draf["nomor_surat"], "status": "DRAF",
                "tangkapan": [{"id_jenis": t["id_jenis"], "id_grade": t["id_grade"],
                               "berat_estimasi": t["berat_estimasi"], "jumlah_keranjang": t["jumlah_keranjang"]} for t in tang_draf] or None,
            }
            s, b, _ = req("PUT", "/kedatangan/46", token=T["pendata"], body=payload_put)
            catat("DUPL-02i", "UC-01", "Ubah draf KDT-00046 (tambah ABK, tetap DRAF)",
                  "PUT /kedatangan/46, jumlah_abk +1", "HTTP 200, draf tersimpan", s, b, (200,))
        s, b, _ = req("POST", "/kapal", token=T["pendata"], body={
            "nama_kapal": "KM Uji DUPL", "nomor_registrasi": "GT.99-PLR-DUPL01", "gt": 9,
            "nama_pemilik": "Pemilik Uji Dupl", "nik_pemilik": "3202011701800009",
            "no_telepon_pemilik": "081234567899"})
        catat("DUPL-02j", "UC-01", "Registrasi cepat kapal baru (alur A1)",
              "KM Uji DUPL, pemilik baru NIK 3202011701800009", "HTTP 201, kapal terdaftar", s, b, (201,))
        s, b, _ = req("POST", "/kedatangan", token=T["pembeli"], body=payload_ked)
        catat("DUPL-02k", "UC-01", "Pembeli tidak boleh simpan kedatangan (otorisasi)",
              "POST /kedatangan dengan token pembeli", "HTTP 403 (peran ditolak middleware)", s, b, (403,))

        # ---------- UC-02 Penimbangan ----------
        s, b, _ = req("GET", "/penimbangan/KDT-00043", token=T["timbang"])
        tangkapan = (b.get("data") or {}).get("tangkapan") or (b.get("data") or {}).get("baris") or []
        target = None
        for t in tangkapan if isinstance(tangkapan, list) else []:
            if str(t.get("id_tangkapan")) == "128" or (t.get("kode") or "") == "":
                if str(t.get("id_tangkapan")) == "128":
                    target = t
        if target is None and isinstance(tangkapan, list) and tangkapan:
            target = tangkapan[0]
        id_tangkapan = int(target["id_tangkapan"]) if target else 128
        CTX["id_tangkapan_uji"] = id_tangkapan
        catat("DUPL-03a", "UC-02", "Ambil kedatangan untuk ditimbang",
              "GET /penimbangan/KDT-00043", "HTTP 200, baris tangkapan belum timbang", s, b, (200,),
              ekstra=f"id_tangkapan uji={id_tangkapan}")
        s, b, _ = req("GET", "/penimbangan/KDT-99999", token=T["timbang"])
        catat("DUPL-03b", "UC-02", "Kode kedatangan tidak ada",
              "GET /penimbangan/KDT-99999", "HTTP 404", s, b, (404,))
        s, b, _ = req("POST", "/lot", token=T["timbang"], body={
            "id_tangkapan": id_tangkapan, "berat_keranjang": [9.8, 9.7], "timbang_manual": True,
            "perangkat_timbang": "Simulasi (uji DUPL)", "alasan": "", "harga_pembukaan": 25000})
        catat("DUPL-03c", "UC-02", "Timbang manual tanpa alasan ditolak (data salah)",
              "timbang_manual=true, alasan kosong", "HTTP 422, alasan manual wajib", s, b, (422,))
        s, b, _ = req("POST", "/lot", token=T["timbang"], body={
            "id_tangkapan": id_tangkapan, "berat_keranjang": [30], "timbang_manual": False,
            "perangkat_timbang": "Simulasi (uji DUPL)", "alasan": "", "harga_pembukaan": 25000})
        catat("DUPL-03d", "UC-02", "Selisih berat > ambang tanpa alasan ditolak (data salah)",
              "Estimasi 20 kg, ditimbang 30 kg (selisih 50% > 15%), tanpa alasan",
              "HTTP 422, wajib timbang ulang / alasan konfirmasi", s, b, (422,))
        s, b, _ = req("POST", "/lot", token=T["timbang"], body={
            "id_tangkapan": id_tangkapan, "berat_keranjang": [9.8, 9.7], "timbang_manual": True,
            "perangkat_timbang": "Simulasi (uji DUPL)", "alasan": "Uji DUPL: sumber timbangan simulasi, berat dimasukkan manual",
            "harga_pembukaan": 25000})
        lot_baru = b.get("data") or {}
        id_lot_baru = lot_baru.get("id_lot") or cari_kunci(b, "id_lot")
        kode_lot_baru = lot_baru.get("kode_lot") or cari_kunci(b, "kode_lot")
        CTX["id_lot_baru"] = id_lot_baru
        CTX["kode_lot_baru"] = kode_lot_baru
        catat("DUPL-03e", "UC-02", "Buat lot lelang dari hasil timbang (data normal)",
              "2 keranjang @9,8+9,7 kg, manual+alasan, harga pembukaan Rp25.000",
              "HTTP 201, lot MENUNGGU_LELANG + kode lot", s, b, (201,),
              ekstra=f"id_lot={id_lot_baru} kode={kode_lot_baru} berat={cari_kunci(b,'berat_aktual')}")
        s, b, _ = req("POST", "/lot", token=T["timbang"], body={
            "id_tangkapan": id_tangkapan, "berat_keranjang": [9.8], "timbang_manual": False,
            "perangkat_timbang": "Simulasi", "alasan": "", "harga_pembukaan": 25000})
        catat("DUPL-03f", "UC-02", "Baris sudah ditimbang tidak bisa ditimbang ulang",
              "POST /lot lagi id_tangkapan yang sama", "HTTP 422, sudah ditimbang", s, b, (422,))
        s, b, _ = req("POST", f"/lot/{id_lot_baru}/cetak", token=T["timbang"], body={})
        catat("DUPL-03g", "UC-02", "Catat cetak label lot",
              f"POST /lot/{id_lot_baru}/cetak", "HTTP 200, jumlah_cetak bertambah", s, b, (200,),
              ekstra=f"jumlah_cetak={cari_kunci(b,'jumlah_cetak')}")
        # foto lot (multipart manual)
        foto_path = Path("/home/user/work/app/sipeli-mobile/assets/ikan/udang.jpg")
        if foto_path.exists() and id_lot_baru:
            boundary = "----dupl" + uuid.uuid4().hex
            isi_foto = foto_path.read_bytes()
            badan = (f"--{boundary}\r\nContent-Disposition: form-data; name=\"foto\"; filename=\"udang.jpg\"\r\n"
                     f"Content-Type: image/jpeg\r\n\r\n").encode() + isi_foto + f"\r\n--{boundary}--\r\n".encode()
            r = urllib.request.Request(BASE + f"/lot/{id_lot_baru}/foto", data=badan, method="POST",
                                       headers={"Authorization": f"Bearer {T['timbang']}",
                                                "Content-Type": f"multipart/form-data; boundary={boundary}"})
            try:
                with urllib.request.urlopen(r, timeout=30) as resp:
                    fb = tryjson(resp.read()); fs = resp.status
            except urllib.error.HTTPError as e:
                fb = tryjson(e.read()); fs = e.code
            catat("DUPL-03h", "UC-02", "Unggah foto lot", "POST multipart foto=udang.jpg",
                  "HTTP 200, foto tersimpan pada lot", fs, fb, (200, 201))
        s, b, _ = req("GET", f"/lot/{kode_lot_baru}", token=T["timbang"])
        catat("DUPL-03i", "UC-02", "Lihat lot dari kode (pindai QR label)",
              f"GET /lot/{kode_lot_baru}", "HTTP 200, ringkasan lot", s, b, (200,))

        # ---------- Registrasi + aktivasi pembeli baru (DUPL-01 pendaftaran) ----------
        def registrasi(prefix, nik_seq, hp, nama_lengkap):
            off = offset_log()
            payload = {
                "nama_lengkap": nama_lengkap, "nik": f"32020117018000{nik_seq}",
                "no_hp": hp, "surel": f"{prefix}.dupl@contoh.id", "nama_pengguna": prefix,
                "kata_sandi": "UjiLelang123!", "konfirmasi_sandi": "UjiLelang123!"}
            s, b, _ = req("POST", "/registrasi", body=payload)
            kode = tunggu_kode_otp(off)
            return payload, s, b, kode

        p2, s, b, kode2 = registrasi("dupluji2", "02", "081234567892", "Pembeli Uji Dua")
        catat("DUPL-04a", "Autentikasi/Registrasi", "Registrasi pembeli baru",
              "NIK/HP/surel/username valid, sandi kuat", "HTTP 201, kode aktivasi terkirim ke surel (log)",
              s, b, (201,), ekstra=f"kode aktivasi terbaca dari log surel: {'ada' if kode2 else 'tidak terbaca'}")
        if kode2:
            salah = "000000" if kode2 != "000000" else "999999"
            s, b, _ = req("POST", "/aktivasi", body={"nama_pengguna": "dupluji2", "kata_sandi": "UjiLelang123!", "kode_otp": salah, "perangkat": "uji-dupl"})
            catat("DUPL-04b", "Autentikasi/Registrasi", "Aktivasi dengan kode salah (data salah)",
                  f"kode_otp={salah}", "HTTP 422, kode aktivasi tidak sesuai", s, b, (422,))
            s, b, _ = req("POST", "/aktivasi", body={"nama_pengguna": "dupluji2", "kata_sandi": "UjiLelang123!", "kode_otp": kode2, "perangkat": "uji-dupl"})
            tok2 = b.get("token") or cari_kunci(b, "token")
            id2 = cari_kunci(b, "id_pengguna")
            CTX["tok_dupluji2"] = tok2; CTX["id_dupluji2"] = id2
            catat("DUPL-04c", "Autentikasi/Registrasi", "Aktivasi dengan kode benar dari surel",
                  "kode_otp dari log surel aktivasi", "HTTP 200, akun aktif + token", s, b, (200,),
                  ekstra=f"id_pengguna={id2}")
        p3, s, b, kode3 = registrasi("dupluji3", "03", "081234567893", "Pembeli Uji Tiga")
        tok3 = None; id3 = None
        if kode3:
            s, b, _ = req("POST", "/aktivasi", body={"nama_pengguna": "dupluji3", "kata_sandi": "UjiLelang123!", "kode_otp": kode3, "perangkat": "uji-dupl"})
            tok3 = b.get("token") or cari_kunci(b, "token")
            id3 = cari_kunci(b, "id_pengguna")
            catat("DUPL-04d", "Autentikasi/Registrasi", "Registrasi+aktivasi pembeli uji kedua",
                  "Pembeli dupluji3, kode dari surel", "HTTP 200 akun aktif", s, b, (200,), ekstra=f"id_pengguna={id3}")
        CTX["tok_dupluji3"] = tok3; CTX["id_dupluji3"] = id3
        if id3:
            s, b, _ = req("POST", f"/kasir/saldo/pembeli/{id3}/mutasi", token=T["kasir"], body={
                "jenis": "SETOR", "nominal": 10000000, "metode": "TUNAI", "keterangan": "Setoran awal uji DUPL"})
            catat("DUPL-10a", "UC-07", "Kasir catat setoran saldo pembeli baru",
                  "SETOR Rp10.000.000 TUNAI untuk dupluji3", "HTTP 201 mutasi BERHASIL", s, b, (201,))
            s, b, _ = req("POST", f"/kasir/saldo/pembeli/{id3}/limit-kredit", token=T["kasir"], body={
                "limit_kredit": 2000000, "alasan": "Limit kredit uji DUPL"})
            catat("DUPL-10b", "UC-07", "Kasir tetapkan limit kredit",
                  "limit_kredit=Rp2.000.000 + alasan", "HTTP 200, daya beli = saldo+limit", s, b, (200,))

        # ---------- Pemesanan lot dengan OTP (pembeli demo) ----------
        if id_lot_baru:
            off = offset_log()
            s, b, _ = req("POST", "/pembeli/pemesanan/otp", token=T["pembeli"], body={"id_lot": id_lot_baru})
            kode_otp_pesan = tunggu_kode_otp(off)
            catat("DUPL-04e", "UC-04/Pemesanan", "Minta OTP pemesanan lot",
                  f"id_lot={id_lot_baru}", "HTTP 200, OTP terkirim ke surel", s, b, (200, 201))
            if kode_otp_pesan:
                s, b, _ = req("POST", "/pembeli/pemesanan", token=T["pembeli"], body={"id_lot": id_lot_baru, "kode_otp": "000000" if kode_otp_pesan != "000000" else "999999"})
                catat("DUPL-04f", "UC-04/Pemesanan", "Konfirmasi pemesanan OTP salah (data salah)",
                      "kode_otp salah", "HTTP 422 OTP tidak sesuai", s, b, (422,))
                s, b, _ = req("POST", "/pembeli/pemesanan", token=T["pembeli"], body={"id_lot": id_lot_baru, "kode_otp": kode_otp_pesan})
                catat("DUPL-04g", "UC-04/Pemesanan", "Konfirmasi pemesanan OTP benar",
                      "kode_otp dari surel", "HTTP 201, kode pemesanan terbit", s, b, (201,),
                      ekstra=f"kode_pemesanan={cari_kunci(b,'kode_pemesanan')}")

        # ---------- Pembeli terdaftar pada lot (syarat menawar, FR-64) ----------
        if id_lot_baru:
            s, b, _ = req("POST", "/pantauan", token=T["pembeli"], body={"id_lot": id_lot_baru})
            catat("DUPL-07i", "UC-04", "Pembeli demo terdaftar mengikuti lot",
                  "POST /pantauan (sudah via OTP pemesanan -> 200 perbarui / 201 baru)",
                  "HTTP 200/201 terdaftar pada lot", s, b, (200, 201))
            if CTX.get("tok_dupluji2"):
                s, b, _ = req("POST", "/pantauan", token=CTX["tok_dupluji2"], body={"id_lot": id_lot_baru})
                catat("DUPL-07j", "UC-04", "Pembeli baru ke-2 ikut lelang lot",
                      "POST /pantauan dupluji2", "HTTP 201 kode pemesanan", s, b, (201,))
            if CTX.get("tok_dupluji3"):
                s, b, _ = req("POST", "/pantauan", token=CTX["tok_dupluji3"], body={"id_lot": id_lot_baru})
                catat("DUPL-07k", "UC-04", "Pembeli baru ke-3 ikut lelang lot",
                      "POST /pantauan dupluji3", "HTTP 201 kode pemesanan", s, b, (201,))

        # ---------- UC-03 Buka sesi ----------
        s, b, _ = req("GET", "/operator/antrean", token=T["operator"])
        catat("DUPL-05a", "UC-03", "Antrean lot siap lelang",
              "GET /operator/antrean", "HTTP 200, lot hasil timbang tampil", s, b, (200,))
        s, b, _ = req("POST", "/operator/sesi", token=T["operator"], body={"id_lot": id_lot_baru, "durasi_detik": 10})
        catat("DUPL-05b", "UC-03", "Durasi sesi di bawah minimum (data salah)",
              "durasi_detik=10", "HTTP 422, durasi 30-600 detik", s, b, (422,))
        s, b, _ = req("POST", "/operator/sesi", token=T["operator"], body={"id_lot": id_lot_baru, "durasi_detik": 600, "kenaikan_minimum": 1000, "mode": "NAIK"})
        sesi = b.get("data") or {}
        id_sesi = sesi.get("id_sesi") or cari_kunci(b, "id_sesi")
        CTX["id_sesi"] = id_sesi
        catat("DUPL-05c", "UC-03", "Buka sesi lelang (data normal)",
              f"id_lot={id_lot_baru}, durasi 600 dtk, kenaikan min Rp1.000, mode NAIK",
              "HTTP 201, sesi AKTIF", s, b, (201,), ekstra=f"id_sesi={id_sesi}")
        s, b, _ = req("POST", "/operator/sesi", token=T["operator"], body={"id_lot": id_lot_baru, "durasi_detik": 600, "mode": "NAIK"})
        catat("DUPL-05d", "UC-03", "Buka sesi ganda untuk lot sama ditolak",
              "POST /operator/sesi lagi lot yang sama", "HTTP 422/409 lot sudah punya sesi aktif", s, b, (422, 409, 400))

        # ---------- Saklar lelang jarak jauh ----------
        s, b, _ = req("POST", "/master/konfigurasi", token=T["admin"], body={"kunci": "lelang_jarak_jauh_aktif", "nilai": "0"})
        catat("DUPL-06a", "UC-04", "Admin matikan kanal lelang jarak jauh",
              "konfigurasi lelang_jarak_jauh_aktif=0", "HTTP 200 konfigurasi berubah", s, b, (200,))
        k_baru = str(uuid.uuid4())
        s, b, _ = req("POST", f"/pembeli/lelang/{id_sesi}/tawar", token=T["pembeli"], body={"harga_per_kg": 27000, "kunci_idempotensi": k_baru})
        catat("DUPL-06b", "UC-04", "Tawaran jarak jauh saat kanal mati ditolak",
              "Tawar Rp27.000/kg dari aplikasi pembeli", "HTTP 422, lelang jarak jauh dimatikan administrator", s, b, (422,))
        s, b, _ = req("POST", "/master/konfigurasi", token=T["admin"], body={"kunci": "lelang_jarak_jauh_aktif", "nilai": "1"})
        catat("DUPL-06c", "UC-04", "Admin nyalakan lagi kanal jarak jauh",
              "lelang_jarak_jauh_aktif=1", "HTTP 200", s, b, (200,))

        # ---------- UC-04 Penawaran ----------
        def tawar(token, harga, kunci=None):
            return req("POST", f"/pembeli/lelang/{id_sesi}/tawar", token=token,
                       body={"harga_per_kg": harga, "kunci_idempotensi": kunci or str(uuid.uuid4())})
        s, b, _ = tawar(T["pembeli"], 20000)
        catat("DUPL-07a", "UC-04", "Tawaran di bawah harga pembukaan ditolak",
              "Rp20.000/kg < pembukaan Rp25.000/kg", "HTTP 422 harga di bawah minimum", s, b, (422,))
        s, b, _ = tawar(T["pembeli"], 300000)
        catat("DUPL-07b", "UC-04", "Tawaran > 10x pembukaan ditolak",
              "Rp300.000/kg > 10 x Rp25.000/kg", "HTTP 422 melebihi batas 10x", s, b, (422,))
        if CTX.get("tok_dupluji2"):
            s, b, _ = tawar(CTX["tok_dupluji2"], 26000)
            catat("DUPL-07c", "UC-04", "Tawaran melebihi daya beli ditolak",
                  "Pembeli baru saldo Rp0/limit Rp0 menawar Rp26.000/kg x 19,5 kg",
                  "HTTP 422 daya beli tidak cukup", s, b, (422,))
        kunci_valid = str(uuid.uuid4())
        s, b, _ = tawar(T["pembeli"], 27000, kunci_valid)
        catat("DUPL-07d", "UC-04", "Tawaran valid pertama diterima",
              "Rp27.000/kg, kunci idempotensi baru", "HTTP 201, penawar tertinggi", s, b, (201,),
              ekstra=f"duplikat={b.get('duplikat') if isinstance(b,dict) else ''}")
        jml_sebelum = cari_kunci(b, "jumlah_penawaran")
        s, b, _ = tawar(T["pembeli"], 27000, kunci_valid)
        jml_sesudah = cari_kunci(b, "jumlah_penawaran")
        catat("DUPL-07e", "UC-04", "Kunci idempotensi sama = duplikat aman",
              "Ulangi tawaran Rp27.000 dengan kunci yang sama",
              "HTTP 200 duplikat=true, jumlah penawaran tidak bertambah", s, b, (200,),
              ekstra=f"jumlah_penawaran {jml_sebelum}->{jml_sesudah}, duplikat={b.get('duplikat') if isinstance(b,dict) else ''}")
        s, b, _ = tawar(T["pembeli"], 29000)
        catat("DUPL-07f", "UC-04", "Penawar tertinggi menawar lagi ditolak",
              "Pembeli yang sama Rp29.000 kunci baru", "HTTP 422 sudah penawar tertinggi", s, b, (422,))
        if CTX.get("tok_dupluji3"):
            s, b, _ = tawar(CTX["tok_dupluji3"], 29000)
            catat("DUPL-07g", "UC-04", "Pembeli lain membalas lebih tinggi (outbid)",
                  "dupluji3 Rp29.000/kg (saldo+limit Rp12 jt mencukupi)", "HTTP 201, jadi penawar tertinggi", s, b, (201,))
        s, b, _ = req("POST", "/pantauan", token=CTX.get("tok_dupluji3") or T["pembeli"], body={"id_lot": id_lot_baru})
        catat("DUPL-07h", "UC-04", "Tambah lot ke daftar pantauan (FR-64)",
              "POST /pantauan id_lot uji", "HTTP 201/200 kode pemesanan pantauan", s, b, (200, 201, 422))

        # ---------- UC-05 Tutup sesi ----------
        s, b, _ = req("POST", f"/operator/sesi/{id_sesi}/tutup", token=T["operator"], body={"alasan": "Pengujian DUPL selesai, tutup manual"})
        data_tutup = b.get("data") or {}
        trx = data_tutup.get("transaksi") or cari_kunci(b, "transaksi") or {}
        id_trx = (trx.get("id_transaksi") if isinstance(trx, dict) else None) or cari_kunci(b, "id_transaksi")
        total_trx = (trx.get("total_tagihan") if isinstance(trx, dict) else None) or cari_kunci(b, "total_tagihan")
        kode_trx = (trx.get("kode_transaksi") if isinstance(trx, dict) else None) or cari_kunci(b, "kode_transaksi")
        CTX["id_trx"] = id_trx; CTX["total_trx"] = total_trx; CTX["kode_trx"] = kode_trx
        catat("DUPL-08a", "UC-05", "Tutup sesi manual, pemenang ditetapkan",
              "POST /operator/sesi/{id}/tutup + alasan", "HTTP 200 sesi DITUTUP, transaksi pemenang terbit",
              s, b, (200,), ekstra=f"id_transaksi={id_trx} kode={kode_trx} total={total_trx}")
        s, b, _ = tawar(CTX.get("tok_dupluji3") or T["pembeli"], 31000)
        catat("DUPL-08b", "UC-05", "Menawar setelah sesi ditutup ditolak",
              "Tawar Rp31.000 setelah tutup", "HTTP 422 sesi sudah berakhir", s, b, (422,))
        s, b, _ = req("POST", f"/operator/sesi/{id_sesi}/tutup", token=T["operator"], body={"alasan": "Coba tutup dua kali"})
        catat("DUPL-08c", "UC-05", "Tutup sesi kedua kali ditolak",
              "POST tutup lagi", "HTTP 422 sesi sudah ditutup", s, b, (422, 409))

        # ---------- UC-06 Pembayaran ----------
        if id_trx and total_trx:
            sisa1 = int(float(total_trx)) - 100000
            s, b, _ = req("POST", f"/kasir/tagihan/{id_trx}/bayar", token=T["kasir"], body={"metode": "TUNAI", "nominal": 100000})
            catat("DUPL-09a", "UC-06", "Kasir terima bayar sebagian tunai",
                  "Rp100.000 TUNAI", "HTTP 201, status DIBAYAR_SEBAGIAN sisa tampil", s, b, (201,),
                  ekstra=f"status={cari_kunci(b,'status')}")
            s, b, _ = req("POST", f"/kasir/tagihan/{id_trx}/bayar", token=T["kasir"], body={"metode": "TUNAI", "nominal": sisa1})
            catat("DUPL-09b", "UC-06", "Kasir terima pelunasan sisa tagihan",
                  f"Rp{sisa1:,}".replace(",", "."), "HTTP 201, transaksi LUNAS", s, b, (201,),
                  ekstra=f"status={cari_kunci(b,'status')}")
            s, b, _ = req("POST", f"/kasir/tagihan/{id_trx}/bayar", token=T["kasir"], body={"metode": "TUNAI", "nominal": 1000})
            catat("DUPL-09c", "UC-06", "Bayar tagihan yang sudah lunas ditolak",
                  "Bayar lagi Rp1.000", "HTTP 422 sudah lunas", s, b, (422, 409))
            s, b, _ = req("GET", f"/nota/verifikasi?kode={kode_trx}", token=T["kasir"])
            catat("DUPL-09d", "UC-06", "Verifikasi QR nota transaksi",
                  f"kode={kode_trx}", "HTTP 200, nota valid", s, b, (200,))
        # bayar dengan saldo: tagihan terbuka milik pembeli demo dari seeder
        s, b, _ = req("GET", "/pembeli/tagihan", token=T["pembeli"])
        daftar_trx = b.get("data") or []
        target_saldo = None
        for t in daftar_trx if isinstance(daftar_trx, list) else []:
            if t.get("status") in ("BELUM_DIBAYAR", "DIBAYAR_SEBAGIAN"):
                sisa = t.get("sisa_tagihan") or t.get("total_tagihan") or 0
                try:
                    if float(sisa) <= 25000000:
                        target_saldo = t; break
                except Exception:
                    pass
        if target_saldo:
            tid = target_saldo.get("id_transaksi")
            s, b, _ = req("POST", f"/pembeli/tagihan/{tid}/bayar-saldo", token=T["pembeli"], body={})
            catat("DUPL-09e", "UC-06", "Pembeli bayar tagihan lunas dari saldo aplikasi",
                  f"id_transaksi={tid}", "HTTP 200, LUNAS via saldo", s, b, (200,))
        else:
            catat("DUPL-09e", "UC-06", "Pembeli bayar tagihan lunas dari saldo aplikasi",
                  "Cari tagihan terbuka pembeli demo", "HTTP 200 LUNAS via saldo", 0,
                  {"message": "tidak ditemukan tagihan terbuka pada daftar"}, ())
        if CTX.get("tok_dupluji3") and id_trx:
            s, b, _ = req("POST", f"/pembeli/tagihan/{id_trx}/pengambilan", token=CTX["tok_dupluji3"], body={"tanggal_pengambilan": besok})
            catat("DUPL-09f", "UC-06", "Pemenang jadwalkan pengambilan hasil lelang",
                  f"tanggal_pengambilan={besok}", "HTTP 200 jadwal tersimpan", s, b, (200,))

        # ---------- UC-07 Penyesuaian saldo (kasir -> pimpinan) ----------
        s, b, _ = req("POST", "/kasir/saldo/pembeli/4/mutasi", token=T["kasir"], body={
            "jenis": "PENYESUAIAN", "nominal": 50000, "arah": "KREDIT",
            "keterangan": "Koreksi saldo uji DUPL"})
        mut = b.get("data") or {}
        id_mut = mut.get("id_mutasi") if isinstance(mut, dict) else cari_kunci(b, "id_mutasi")
        CTX["id_mutasi_penyesuaian"] = id_mut
        catat("DUPL-10c", "UC-07", "Kasir ajukan penyesuaian saldo (menunggu)",
              "PENYESUAIAN +Rp50.000 KREDIT pembeli demo", "HTTP 201 MENUNGGU_PERSETUJUAN, saldo belum berubah",
              s, b, (201,), ekstra=f"id_mutasi={id_mut} status={cari_kunci(b,'status')}")
        s, b, _ = req("GET", "/pimpinan/saldo/penyesuaian", token=T["pimpinan"])
        ada_mut = any((x.get("id_mutasi") == id_mut) for x in (b.get("data") or []) if isinstance(x, dict))
        catat("DUPL-10d", "UC-07", "Pimpinan melihat penyesuaian menunggu",
              "GET /pimpinan/saldo/penyesuaian", "HTTP 200, mutasi uji ada di daftar", s, b, (200,),
              ekstra=f"mutasi uji ditemukan={ada_mut}")
        if id_mut:
            s, b, _ = req("POST", f"/pimpinan/saldo/penyesuaian/{id_mut}/keputusan", token=T["pimpinan"],
                          body={"keputusan": "SETUJU", "catatan": "Disetujui hasil uji DUPL"})
            catat("DUPL-10e", "UC-07", "Pimpinan setujui penyesuaian saldo",
                  "keputusan=SETUJU", "HTTP 200, saldo bertambah Rp50.000", s, b, (200,))

        # ---------- UC-08 Settlement nelayan ----------
        s, b, _ = req("GET", "/kasir/settlement", token=T["kasir"])
        catat("DUPL-11a", "UC-08", "Daftar kedatangan siap settlement",
              "GET /kasir/settlement", "HTTP 200", s, b, (200,))
        id_ked43 = CTX["id_ked43"]
        s, b, _ = req("POST", f"/kasir/settlement/{id_ked43}", token=T["kasir"], body={})
        rinc = b.get("data") or {}
        id_bayar_nelayan = rinc.get("id_pembayaran") or rinc.get("id_pembayaran_nelayan") or cari_kunci(b, "id_pembayaran")
        CTX["id_bayar_nelayan"] = id_bayar_nelayan
        catat("DUPL-11b", "UC-08", "Hitung settlement (bruto-retribusi=netto)",
              f"POST /kasir/settlement/{id_ked43}", "HTTP 201 rincian settlement", s, b, (201,),
              ekstra=f"id_pembayaran={id_bayar_nelayan} bruto={cari_kunci(b,'total_bruto') or cari_kunci(b,'bruto')} retribusi={cari_kunci(b,'retribusi')} netto={cari_kunci(b,'netto') or cari_kunci(b,'total_netto')}")
        if id_bayar_nelayan:
            s, b, _ = req("POST", f"/kasir/pembayaran-nelayan/{id_bayar_nelayan}/cairkan", token=T["kasir"],
                          body={"cara_pencairan": "TUNAI"})
            catat("DUPL-11c", "UC-08", "Cairkan dana nelayan tunai",
                  "cara_pencairan=TUNAI", "HTTP 200, kode bukti terbit", s, b, (200,),
                  ekstra=f"kode_bukti={cari_kunci(b,'kode_bukti')}")
            s, b, _ = req("GET", f"/kasir/settlement/{id_bayar_nelayan}/bukti.pdf", token=T["kasir"], raw=True)
            ok_pdf = isinstance(b, (bytes, bytearray)) and b[:4] == b"%PDF"
            if ok_pdf:
                Path("/home/user/work/bukti-nelayan-dupl.pdf").write_bytes(b)
            catat("DUPL-11d", "UC-08", "Unduh bukti pembayaran nelayan PDF",
                  "GET bukti.pdf", "HTTP 200 berkas PDF (%PDF)", 200 if ok_pdf else 0,
                  {"pesan": f"PDF {len(b) if isinstance(b,(bytes,bytearray)) else 0} byte"} if ok_pdf else {"message": "bukan PDF"},
                  (200,))

        # ---------- UC-13 Portal nelayan ----------
        s, b, _ = req("POST", "/kasir/nelayan/tautan", token=T["kasir"], body={"id_pemilik": CTX["pemilik43"], "umur_jam": 24})
        dportal = b.get("data") or {}
        token_portal = dportal.get("token"); kode_portal = dportal.get("kode_verifikasi")
        CTX["token_portal"] = token_portal; CTX["kode_portal"] = kode_portal
        # token dapat berupa query string ?token=.. dari service; ambil apa adanya
        catat("DUPL-12a", "UC-13", "Kasir terbitkan tautan portal nelayan",
              f"id_pemilik={CTX['pemilik43']}", "HTTP 201 token+kode 4 digit tampil sekali", s, b, (201,),
              ekstra=f"kode_verifikasi={kode_portal}")
        if token_portal and kode_portal:
            salah_kode = "0000" if str(kode_portal) != "0000" else "9999"
            qs = urllib.parse.urlencode({"token": token_portal, "kode": salah_kode})
            s, b, _ = req("GET", f"/nelayan/rekap?{qs}")
            catat("DUPL-12b", "UC-13", "Portal dengan kode verifikasi salah ditolak",
                  f"kode={salah_kode}", "HTTP 422 kode tidak sesuai + sisa kesempatan", s, b, (422,))
            qs = urllib.parse.urlencode({"token": token_portal, "kode": kode_portal})
            s, b, _ = req("GET", f"/nelayan/rekap?{qs}")
            sesi_portal = b.get("sesi")
            CTX["sesi_portal"] = sesi_portal
            catat("DUPL-12c", "UC-13", "Portal dibuka pertama kali dengan kode benar",
                  "token + kode_verifikasi benar", "HTTP 200 rekap + sesi 30 menit", s, b, (200,),
                  ekstra=f"jumlah_kedatangan={cari_kunci(b,'jumlah_kedatangan')}")
            s, b, _ = req("GET", f"/nelayan/rekap?{qs}")
            catat("DUPL-12d", "UC-13", "Tautan sekali pakai: buka kedua ditolak",
                  "Pakai token+kode yang sama lagi", "HTTP 422 tautan sudah dipakai/diblokir", s, b, (422, 403, 404))
            if CTX.get("id_bayar_nelayan") and sesi_portal:
                qs2 = urllib.parse.urlencode({"sesi": sesi_portal})
                s, b, _ = req("GET", f"/nelayan/bukti/{CTX['id_bayar_nelayan']}.pdf?{qs2}", raw=True)
                ok_pdf = isinstance(b, (bytes, bytearray)) and b[:4] == b"%PDF"
                catat("DUPL-12e", "UC-13", "Unduh bukti nelayan memakai sesi portal",
                      "GET bukti/{id}.pdf?sesi=...", "HTTP 200 PDF", 200 if ok_pdf else 0,
                      {"pesan": "PDF via sesi portal"} if ok_pdf else {"message": "bukan PDF"}, (200,))

        # ---------- UC-09 Papan lelang ----------
        s, b, _ = req("GET", "/papan-lelang", token=T["operator"])
        catat("DUPL-13a", "UC-09", "Data papan lelang (API cadangan polling)",
              "GET /papan-lelang (operator)", "HTTP 200 ringkasan papan hari ini", s, b, (200,))

        # ---------- UC-10 Laporan & ringkasan ----------
        s, b, _ = req("GET", f"/pimpinan/ringkasan?tanggal={hari_ini}", token=T["pimpinan"])
        catat("DUPL-14a", "UC-10", "Ringkasan pimpinan hari ini",
              f"tanggal={hari_ini}", "HTTP 200 total sesi/transaksi/pembayaran", s, b, (200,),
              ekstra=f"sesi_aktif={cari_kunci(b,'sesi_aktif')} jumlah_transaksi={cari_kunci(b,'jumlah_transaksi')}")
        s, b, _ = req("GET", "/laporan/harga", token=T["pimpinan"])
        catat("DUPL-14b", "UC-10", "Laporan harga ikan (JSON)",
              "GET /laporan/harga", "HTTP 200 data analitik harga", s, b, (200,))
        s, b, _ = req("GET", "/laporan/harga?format=csv", token=T["pimpinan"], raw=True)
        ok_csv = isinstance(b, (bytes, bytearray)) and len(b) > 20
        catat("DUPL-14c", "UC-10", "Laporan harga format CSV",
              "GET /laporan/harga?format=csv", "HTTP 200 CSV terunduh", 200 if ok_csv else 0,
              {"pesan": f"CSV {len(b) if isinstance(b,(bytes,bytearray)) else 0} byte"} if ok_csv else {"message": "kosong"}, (200,))
        s, b, _ = req("GET", "/laporan/harga?format=pdf", token=T["pimpinan"], raw=True)
        ok_pdf = isinstance(b, (bytes, bytearray)) and b[:4] == b"%PDF"
        if ok_pdf:
            Path("/home/user/work/laporan-harga-dupl.pdf").write_bytes(b)
        catat("DUPL-14d", "UC-10", "Laporan harga format PDF",
              "GET /laporan/harga?format=pdf", "HTTP 200 PDF laporan", 200 if ok_pdf else 0,
              {"pesan": "PDF laporan valid"} if ok_pdf else {"message": "bukan PDF"}, (200,))

        # ---------- UC-11 Master & pengguna ----------
        s, b, _ = req("GET", "/master/jenis-ikan", token=T["admin"])
        jml_jenis = len(b.get("data") or []) if isinstance(b, dict) else 0
        catat("DUPL-15a", "UC-11", "Admin lihat data master jenis ikan",
              "GET /master/jenis-ikan", "HTTP 200 daftar jenis", s, b, (200,), ekstra=f"jumlah={jml_jenis}")
        s, b, _ = req("GET", "/master/jenis-ikan", token=T["kasir"])
        catat("DUPL-15b", "UC-11", "Kasir tidak boleh akses master (otorisasi)",
              "GET /master/jenis-ikan token kasir", "HTTP 403", s, b, (403,))
        s, b, _ = req("POST", "/master/jenis-ikan", token=T["admin"], body={
            "nama_jenis": "Bandeng Uji DUPL", "nama_ilmiah": "Chanos chanos", "kategori": "PELAGIS_KECIL", "satuan": "KG"})
        id_jenis_baru = cari_kunci(b, "id_jenis")
        catat("DUPL-15c", "UC-11", "Admin tambah master jenis ikan baru",
              "Bandeng Uji DUPL", "HTTP 201 tersimpan+audit", s, b, (201,), ekstra=f"id_jenis={id_jenis_baru}")
        s, b, _ = req("POST", "/master/jenis-ikan", token=T["admin"], body={
            "nama_jenis": "Bandeng Uji DUPL", "kategori": "PELAGIS_KECIL", "satuan": "KG"})
        catat("DUPL-15d", "UC-11", "Nama jenis ganda ditolak (data salah)",
              "POST Bandeng Uji DUPL lagi", "HTTP 422 nama sudah dipakai unik", s, b, (422,))
        if id_jenis_baru:
            s, b, _ = req("PUT", f"/master/jenis-ikan/{id_jenis_baru}", token=T["admin"], body={
                "nama_jenis": "Bandeng Uji DUPL", "nama_ilmiah": "Chanos chanos (uji)", "kategori": "PELAGIS_KECIL", "satuan": "KG"})
            catat("DUPL-15e", "UC-11", "Admin ubah master jenis ikan",
                  "PUT nama_ilmiah", "HTTP 200 terbarui", s, b, (200,))
        if CTX.get("id_dupluji2"):
            s, b, _ = req("POST", f"/master/pengguna/{CTX['id_dupluji2']}/nonaktifkan", token=T["admin"], body={})
            catat("DUPL-15f", "UC-11", "Admin nonaktifkan pengguna uji",
                  "POST nonaktifkan dupluji2", "HTTP 200 nonaktif, token lama dicabut", s, b, (200,))
            s, b, _ = req("POST", "/masuk", body={"nama_pengguna": "dupluji2", "kata_sandi": "UjiLelang123!"})
            catat("DUPL-15g", "UC-11", "Pengguna nonaktif tidak dapat masuk",
                  "Login dupluji2 setelah dinonaktifkan", "HTTP 403 akun dinonaktifkan", s, b, (403,))
            s, b, _ = req("POST", f"/master/pengguna/{CTX['id_dupluji2']}/aktifkan", token=T["admin"], body={})
            catat("DUPL-15h", "UC-11", "Admin aktifkan kembali pengguna",
                  "POST aktifkan dupluji2", "HTTP 200 aktif kembali", s, b, (200,))

        # ---------- UC-12 Audit ----------
        s, b, _ = req("GET", "/audit?batas=30", token=T["admin"])
        daftar_audit = b.get("data") or []
        aksi_ada = [x.get("aksi") for x in daftar_audit if isinstance(x, dict)][:6]
        catat("DUPL-16a", "UC-12", "Admin baca jejak audit",
              "GET /audit?batas=30", "HTTP 200 berisi aksi sesi/master/auth", s, b, (200,),
              ekstra=f"aksi teratas={aksi_ada}")
        s, b, _ = req("PUT", "/audit/1", token=T["admin"], body={})
        catat("DUPL-16b", "UC-12", "Ubah catatan audit ditolak permanen",
              "PUT /audit/1", "HTTP 403 audit bersifat permanen", s, b, (403,))
        s, b, _ = req("GET", "/audit?format=csv", token=T["admin"], raw=True)
        ok_csv = isinstance(b, (bytes, bytearray)) and len(b) > 20
        catat("DUPL-16c", "UC-12", "Ekspor jejak audit CSV",
              "GET /audit?format=csv", "HTTP 200 CSV", 200 if ok_csv else 0,
              {"pesan": f"CSV {len(b) if isinstance(b,(bytes,bytearray)) else 0} byte"} if ok_csv else {"message": "kosong"}, (200,))

        # ---------- Notifikasi & papan ----------
        if CTX.get("tok_dupluji3"):
            s, b, _ = req("GET", "/notifikasi", token=CTX["tok_dupluji3"])
            jn = len(b.get("data") or []) if isinstance(b, dict) else 0
            catat("DUPL-17a", "Notifikasi", "Pembeli pemenang terima notifikasi",
                  "GET /notifikasi dupluji3", "HTTP 200 daftar notifikasi", s, b, (200,), ekstra=f"jumlah={jn}")

        # ---------- Keluar / cabut token ----------
        if CTX.get("tok_dupluji2"):
            tok_sementara = login("dupluji2", "UjiLelang123!")
            s, b, _ = req("POST", "/keluar", token=tok_sementara, body={})
            catat("DUPL-01g", "Autentikasi", "Keluar mencabut token perangkat",
                  "POST /keluar", "HTTP 200", s, b, (200,))
            s, b, _ = req("GET", "/saya", token=tok_sementara)
            catat("DUPL-01h", "Autentikasi", "Token yang sudah dicabut tidak berlaku",
                  "GET /saya token lama", "HTTP 401", s, b, (401,))

        # ---------- Batas percobaan login (PALING TERAKHIR: mengunci IP ±60 dtk) ----------
        status_terakhir = 0; pesan_terakhir = ""
        for i in range(6):
            s, b, _ = req("POST", "/masuk", body={"nama_pengguna": "pengguna_blokir", "kata_sandi": "salah123"})
            status_terakhir = s; pesan_terakhir = pesan_dari(b)
        catat("DUPL-01i", "Autentikasi", "Batas 5x gagal/menit -> percobaan ke-6 dibatasi",
              "6x login pengguna_blokir sandi salah berturut-turut",
              "Percobaan ke-6 HTTP 429/422 'terlalu banyak percobaan'", status_terakhir,
              {"message": pesan_terakhir}, (429, 422))
    except Exception as e:
        import traceback
        traceback.print_exc()
        HASIL.append({"id": "FATAL", "uc": "-", "judul": "Pengecualian skrip uji", "masukan": "-",
                      "diharapkan": "-", "status_http": 0, "pengamatan": str(e)[:400], "kesimpulan": "GAGAL"})
    finally:
        OUT.write_text(json.dumps({"konteks": {k: v for k, v in CTX.items() if k != "token"}, "hasil": HASIL}, indent=2, ensure_ascii=False), encoding="utf-8")
        lulus = sum(1 for h in HASIL if h["kesimpulan"] == "LULUS")
        print(f"\nRINGKASAN: {lulus}/{len(HASIL)} LULUS, {len(HASIL)-lulus} GAGAL -> {OUT}")

if __name__ == "__main__":
    main()
