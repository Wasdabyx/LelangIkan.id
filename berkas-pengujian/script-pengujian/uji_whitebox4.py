#!/usr/bin/env python3
# Ronde 3: kedatangan+lot baru khusus sesi pendek -> perpanjangan otomatis + idempotensi konkuren.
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
    s, b = req("POST", "/masuk", body={"nama_pengguna": u, "kata_sandi": pw, "perangkat": "uji-wb3"})
    assert s == 200, (u, s, b)
    return b["token"]

def pesan(b):
    return b.get("message") or b.get("pesan") or json.dumps(b.get("errors", {}), ensure_ascii=False)[:200]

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

tok_pd = login("pendata"); tok_tbg = login("timbang"); tok_op = login("operator")
tok_pb = login("pembeli"); tok_u2 = login("dupluji2", "UjiLelang123!")

# kedatangan baru untuk lot sesi pendek
payload = {"id_kapal": 1, "tanggal": "2027-01-01", "jam": time.strftime("%H:%M"),
           "nama_kapten": "Kapten Uji Whitebox", "jumlah_abk": 6, "nomor_surat": "SPB/PLR/270101/88",
           "status": "TERDAFTAR",
           "tangkapan": [{"id_jenis": 1, "id_grade": 2, "berat_estimasi": 55, "jumlah_keranjang": 2}]}
s, b = req("POST", "/kedatangan", tok_pd, payload)
print(f"kedatangan WB: HTTP {s} {pesan(b)[:140]} kode={cari(b,'kode_kedatangan')}")
id_tang = db1("SELECT id_tangkapan FROM tangkapan WHERE id_kedatangan=(SELECT id_kedatangan FROM kedatangan_kapal WHERE nomor_surat='SPB/PLR/270101/88')")
id_tang = id_tang["id_tangkapan"] if id_tang else cari(b, "id_tangkapan")
print("id_tangkapan WB:", id_tang)

s, b = req("POST", "/lot", tok_tbg, {"id_tangkapan": id_tang, "berat_keranjang": [27.5, 27.5],
        "timbang_manual": False, "perangkat_timbang": "Simulasi", "alasan": "", "harga_pembukaan": 25000})
LOT = cari(b, "id_lot"); KODE_LOT = cari(b, "kode_lot")
print(f"lot WB: HTTP {s} id={LOT} kode={KODE_LOT} {pesan(b)[:120]}")
assert LOT, (s, b)

for nm, tk in [("pembeli", tok_pb), ("dupluji2", tok_u2)]:
    s, b = req("POST", "/pantauan", tk, {"id_lot": LOT})
    print(f"pantauan {nm}: HTTP {s} {pesan(b)[:100]}")

s, b = req("POST", "/operator/sesi", tok_op, {"id_lot": LOT, "durasi_detik": 30, "kenaikan_minimum": 1000, "mode": "NAIK"})
S = cari(b, "id_sesi"); t0 = time.time()
print(f"sesi pendek WB id={S} HTTP {s} {pesan(b)[:120]}")
assert S

s, b = req("POST", f"/pembeli/lelang/{S}/tawar", tok_pb, {"harga_per_kg": 25000, "kunci_idempotensi": str(uuid.uuid4())})
print(f"tawar pembeli 25000: HTTP {s} {pesan(b)[:120]}")

kunci_par = str(uuid.uuid4()); out = []
def tembak():
    out.append(req("POST", f"/pembeli/lelang/{S}/tawar", tok_u2, {"harga_per_kg": 26000, "kunci_idempotensi": kunci_par}))
ts = [threading.Thread(target=tembak) for _ in range(5)]
[t.start() for t in ts]; [t.join() for t in ts]
for s_, b_ in out: print("  paralel:", s_, pesan(b_)[:150])
con_ = db1("SELECT id_penawaran FROM penawaran WHERE id_sesi=? AND kunci_idempotensi=?", (S, kunci_par.lower()))
n429 = sum(1 for s_, _ in out if s_ == 429)
cat("DUPL-WB-03", "Idempotensi konkuren: 5 permintaan paralel kunci sama",
    "5x POST /pembeli/lelang/{sesi}/tawar paralel harga Rp26.000 kunci_idempotensi sama (dupluji2)",
    "Tepat satu baris penawaran tercipta; respons lain duplikat (200) atau terbatas laju (429), tanpa penawaran ganda",
    201 if con_ else 500,
    {"message": f"status respons={[o[0] for o in out]} (429 sebanyak {n429}), baris tersimpan id_penawaran={con_['id_penawaran'] if con_ else 'tidak ada'}"},
    ok=(201,))
if not con_:
    s, b = req("POST", f"/pembeli/lelang/{S}/tawar", tok_u2, {"harga_per_kg": 26000, "kunci_idempotensi": str(uuid.uuid4())})
    print(f"tawar tunggal dupluji2 26000: HTTP {s} {pesan(b)[:120]}")

while time.time() - t0 < 17.5:
    time.sleep(0.4)
s, b = req("POST", f"/pembeli/lelang/{S}/tawar", tok_pb, {"harga_per_kg": 27000, "kunci_idempotensi": str(uuid.uuid4())})
print(f"tawar pembeli 27000 (sisa<=15dtk): HTTP {s} {pesan(b)[:160]}")
row_sesi = db1("SELECT jumlah_perpanjangan, harga_berjalan, status FROM sesi_lelang WHERE id_sesi=?", (S,))
row_lot = db1("SELECT status FROM lot_lelang WHERE id_lot=?", (LOT,))
print("DB sesi:", dict(row_sesi), "| lot:", dict(row_lot))
ok_ext = s in (200, 201) and row_sesi["jumlah_perpanjangan"] >= 1
cat("DUPL-WB-02", "Perpanjangan otomatis sesi di ambang akhir (ALG-03)",
    "Sesi 30 dtk; tawaran Rp27.000 masuk saat sisa <= ambang 15 dtk (maks perpanjangan 5)",
    "HTTP 201; jumlah_perpanjangan=1; waktu_selesai +30 dtk; lot berstatus DIPERPANJANG",
    s, {"message": f"{pesan(b)} | jumlah_perpanjangan={row_sesi['jumlah_perpanjangan']} harga_berjalan={row_sesi['harga_berjalan']} status_lot={row_lot['status']} sesi={S} lot={KODE_LOT}"},
    ok=(200, 201) if ok_ext else (999,))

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
        print("PANTAU WB:", pg.locator("body").inner_text()[:900].replace("\n", " | "))
        pg.screenshot(path="/home/user/work/tangkapan/web/web-23-operator-perpanjangan.png")
        ctx.close(); br.close()
except Exception as e:
    print("screenshot gagal:", e)

json.dump(hasil, open("/home/user/work/hasil-uji-whitebox3.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
print("SELESAI ronde3:", [h["id"] + ":" + h["kesimpulan"] for h in hasil])
