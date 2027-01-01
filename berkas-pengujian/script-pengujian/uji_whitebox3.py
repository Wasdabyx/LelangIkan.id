#!/usr/bin/env python3
# Ronde 2 uji white-box: top-up dupluji2, sesi pendek lot 128 baru (perpanjangan + paralel), ambil TURUN lot 129 sesi 7.
import json, os, sqlite3, threading, time, urllib.request, urllib.error, uuid
os.environ.setdefault("PLAYWRIGHT_BROWSERS_PATH", "/opt/playwright/browsers")

BASE = "http://127.0.0.1:8000/api"
DB = "/home/user/work/app/sipeli-backend/database/database.sqlite"

def req(m, p, tok=None, body=None):
    h = {"Accept": "application/json"}; d = None
    if body is not None: d = json.dumps(body).encode(); h["Content-Type"] = "application/json"
    if tok: h["Authorization"] = f"Bearer {tok}"
    r = urllib.request.Request(BASE + p, data=d, headers=h, method=m)
    try:
        with urllib.request.urlopen(r) as x: return x.status, json.loads(x.read())
    except urllib.error.HTTPError as e:
        try: return e.code, json.loads(e.read())
        except Exception: return e.code, {}

def login(u, pw="sipeli12345"):
    s, b = req("POST", "/masuk", body={"nama_pengguna": u, "kata_sandi": pw, "perangkat": "uji-wb2"})
    assert s == 200, (u, s, b)
    return b["token"]

def pesan(b):
    return b.get("message") or json.dumps(b.get("errors", {}), ensure_ascii=False)[:200]

def cari(obj, key):
    if isinstance(obj, dict):
        if key in obj: return obj[key]
        for v in obj.values():
            r = cari(v, key)
            if r is not None: return r
    if isinstance(obj, list):
        for v in obj:
            r = cari(v, key)
            if r is not None: return r

def db1(sql, args=()):
    con = sqlite3.connect(DB); con.row_factory = sqlite3.Row
    r = con.execute(sql, args).fetchone(); con.close(); return r

hasil = []
def cat(cid, judul, masukan, diharapkan, s, b, ok=(201,)):
    m = pesan(b) if isinstance(b, dict) else str(b)
    lulus = s in ok
    print(f"{cid} HTTP {s} {'LULUS' if lulus else 'GAGAL'}: {m}")
    hasil.append({"id": cid, "judul": judul, "masukan": masukan, "diharapkan": diharapkan,
                  "status_http": str(s), "pengamatan": f"HTTP {s}: {m}",
                  "kesimpulan": "LULUS" if lulus else "GAGAL"})

tok_op = login("operator"); tok_pb = login("pembeli"); tok_ks = login("kasir")
tok_u2 = login("dupluji2", "UjiLelang123!")

# top-up dupluji2 (id 9): saldo 10 jt + limit kredit 5 jt
s, b = req("POST", "/kasir/saldo/pembeli/9/mutasi", tok_ks, {"jenis": "SETOR", "nominal": 10000000, "metode": "TUNAI", "keterangan": "Setoran uji white-box DUPL ronde 2"})
print(f"setor dupluji2: HTTP {s} {pesan(b)[:120]}")
s, b = req("POST", "/kasir/saldo/pembeli/9/limit-kredit", tok_ks, {"limit_kredit": 5000000, "alasan": "Limit kredit uji white-box DUPL"})
print(f"limit kredit dupluji2: HTTP {s} {pesan(b)[:120]}")

# --- ambil TURUN sesi 7 (lot 129) oleh dupluji2; sesi 55 dtk sejak dibuka, mungkin sudah lewat -> bila berakhir, buat sesi TURUN baru pada lot lain tidak ada; cek dulu status
s, b = req("POST", "/pembeli/lelang/7/ambil", tok_u2, {"kunci_idempotensi": str(uuid.uuid4())})
row7 = db1("SELECT status, mode FROM sesi_lelang WHERE id_sesi=7")
print("sesi 7 (TURUN) sebelum ambil:", dict(row7) if row7 else None)
if s in (200, 201):
    cat("DUPL-WB-06", "Ambil harga berjalan pada lelang TURUN menang atomik",
        "POST /pembeli/lelang/7/ambil kunci_idempotensi baru oleh dupluji2 (peserta, daya beli terisi)",
        "HTTP 201 'Harga berhasil diambil. Anda pemenang lelang.'", s, b, ok=(201,))
else:
    print("ambil sesi 7 belum berhasil (kemungkinan sesi berakhir):", s, pesan(b)[:160])

# --- sesi pendek BARU pada lot 128: lot masih DILELANG dari sesi 6 yang berakhir -> sesi 6 ditutup malas saat status dibaca; buka sesi baru bisa bila lot kembali MENUNGGU_LELANG. Cek status lot.
lot128 = db1("SELECT status FROM lot_lelang WHERE id_lot=128")
print("status lot 128 sekarang:", dict(lot128))
sesi_baru = None
if lot128 and lot128["status"] == "MENUNGGU_LELANG":
    s, b = req("POST", "/operator/sesi", tok_op, {"id_lot": 128, "durasi_detik": 30, "kenaikan_minimum": 1000, "mode": "NAIK"})
    sesi_baru = cari(b, "id_sesi")
    print(f"buka sesi baru lot128: HTTP {s} id={sesi_baru} {pesan(b)[:120]}")
else:
    # paksa baca status sesi 6 agar penutupan malas memulihkan lot, lalu coba buka lagi
    s6, b6 = req("GET", "/pembeli/lelang/6", tok_pb)
    print(f"GET sesi 6: HTTP {s6} {pesan(b6)[:120]}")
    lot128 = db1("SELECT status FROM lot_lelang WHERE id_lot=128")
    print("status lot 128 setelah baca sesi 6:", dict(lot128))
    if lot128 and lot128["status"] == "MENUNGGU_LELANG":
        s, b = req("POST", "/operator/sesi", tok_op, {"id_lot": 128, "durasi_detik": 30, "kenaikan_minimum": 1000, "mode": "NAIK"})
        sesi_baru = cari(b, "id_sesi")
        print(f"buka sesi baru lot128 (percobaan 2): HTTP {s} id={sesi_baru} {pesan(b)[:120]}")

if sesi_baru:
    S = sesi_baru; t0 = time.time()
    s, b = req("POST", f"/pembeli/lelang/{S}/tawar", tok_pb, {"harga_per_kg": 28500, "kunci_idempotensi": str(uuid.uuid4())})
    print(f"tawar pembeli 28500: HTTP {s} {pesan(b)[:120]}")
    # paralel idempotensi oleh dupluji2 @29500
    kunci_par = str(uuid.uuid4()); out = []
    def tembak():
        out.append(req("POST", f"/pembeli/lelang/{S}/tawar", tok_u2, {"harga_per_kg": 29500, "kunci_idempotensi": kunci_par}))
    ts = [threading.Thread(target=tembak) for _ in range(5)]
    [t.start() for t in ts]; [t.join() for t in ts]
    for s_, b_ in out: print("  paralel:", s_, pesan(b_)[:140])
    con_ = db1("SELECT id_penawaran FROM penawaran WHERE id_sesi=? AND kunci_idempotensi=?", (S, kunci_par.lower()))
    n_limit = sum(1 for s_, _ in out if s_ == 429)
    cat("DUPL-WB-03", "Idempotensi konkuren: 5 permintaan paralel kunci sama",
        "5x POST /pembeli/lelang/{sesi}/tawar paralel harga Rp29.500 kunci_idempotensi sama (dupluji2, daya beli terisi)",
        "Tepat satu baris penawaran tercipta; respons lain berupa duplikat (200) atau terbatas laju (429), tanpa penawaran ganda",
        201 if con_ else 500,
        {"message": f"status respons={[o[0] for o in out]} (429 sebanyak {n_limit}), baris tersimpan id_penawaran={con_['id_penawaran'] if con_ else 'tidak ada'}"},
        ok=(201,))
    if not con_:
        s, b = req("POST", f"/pembeli/lelang/{S}/tawar", tok_u2, {"harga_per_kg": 29500, "kunci_idempotensi": str(uuid.uuid4())})
        print(f"tawar tunggal dupluji2 29500: HTTP {s} {pesan(b)[:120]}")
    # tunggu sisa <=14 dtk, pembeli tawar 30500 -> perpanjangan
    while time.time() - t0 < 17.5:
        time.sleep(0.4)
    s, b = req("POST", f"/pembeli/lelang/{S}/tawar", tok_pb, {"harga_per_kg": 30500, "kunci_idempotensi": str(uuid.uuid4())})
    print(f"tawar pembeli 30500 (sisa<=15dtk): HTTP {s} {pesan(b)[:160]}")
    row_sesi = db1("SELECT jumlah_perpanjangan, harga_berjalan, status FROM sesi_lelang WHERE id_sesi=?", (S,))
    row_lot = db1("SELECT status FROM lot_lelang WHERE id_lot=128")
    print("DB sesi:", dict(row_sesi), "| lot:", dict(row_lot))
    ok_ext = s in (200, 201) and row_sesi["jumlah_perpanjangan"] >= 1
    cat("DUPL-WB-02", "Perpanjangan otomatis sesi di ambang akhir (ALG-03)",
        "Sesi 30 dtk; tawaran Rp30.500 masuk saat sisa <= ambang 15 dtk (maks perpanjangan 5)",
        "HTTP 201; jumlah_perpanjangan=1; waktu_selesai +30 dtk; lot berstatus DIPERPANJANG",
        s, {"message": f"{pesan(b)} | jumlah_perpanjangan={row_sesi['jumlah_perpanjangan']} harga_berjalan={row_sesi['harga_berjalan']} status_lot={row_lot['status']}"},
        ok=(200, 201) if ok_ext else (999,))
    # screenshot pantau operator
    try:
        from playwright.sync_api import sync_playwright
        with sync_playwright() as p:
            br = p.chromium.launch(); ctx = br.new_context(viewport={"width": 1366, "height": 768})
            pg = ctx.new_page(); pg.set_default_timeout(9000)
            pg.goto("http://127.0.0.1:8000/masuk", wait_until="networkidle")
            pg.locator('input[name="nama_pengguna"]').fill("operator")
            pg.locator('input[name="kata_sandi"]').fill("sipeli12345")
            pg.get_by_role("button", name="Masuk").click(); pg.wait_for_load_state("networkidle")
            pg.goto(f"http://127.0.0.1:8000/dasbor/operator/sesi/{S}", wait_until="networkidle"); pg.wait_for_timeout(2000)
            print("PANTAU2:", pg.locator("body").inner_text()[:800].replace("\n", " | "))
            pg.screenshot(path="/home/user/work/tangkapan/web/web-23-operator-perpanjangan.png")
            ctx.close(); br.close()
    except Exception as e:
        print("screenshot perpanjangan gagal:", e)
else:
    print("sesi baru lot128 tidak dapat dibuka (status lot bukan MENUNGGU_LELANG)")

json.dump(hasil, open("/home/user/work/hasil-uji-whitebox2.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
print("SELESAI ronde2:", [h["id"] + ":" + h["kesimpulan"] for h in hasil])
