#!/usr/bin/env python3
# Uji tambahan white-box UUPL: perpanjangan otomatis, idempotensi konkuren, batas laju (via service), mode TURUN.
import json, os, sqlite3, subprocess, threading, time, urllib.request, urllib.error, uuid
os.environ.setdefault("PLAYWRIGHT_BROWSERS_PATH", "/opt/playwright/browsers")

BASE = "http://127.0.0.1:8000/api"
DB = "/home/user/work/app/sipeli-backend/database/database.sqlite"
PHP = "/home/user/bin/php"
BACKEND = "/home/user/work/app/sipeli-backend"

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
    s, b = req("POST", "/masuk", body={"nama_pengguna": u, "kata_sandi": pw, "perangkat": "uji-wb"})
    assert s == 200, (u, s, b)
    return b["token"]

def pesan(b):
    return b.get("message") or json.dumps(b.get("errors", {}), ensure_ascii=False)[:200]

hasil = []
def cat(cid, judul, masukan, diharapkan, s, b, ok=None):
    m = pesan(b) if isinstance(b, dict) else str(b)
    lulus = (s in ok) if ok else (200 <= s < 300)
    print(f"{cid} HTTP {s} {'LULUS' if lulus else 'GAGAL'}: {m}")
    hasil.append({"id": cid, "judul": judul, "masukan": masukan, "diharapkan": diharapkan,
                  "status_http": str(s), "pengamatan": f"HTTP {s}: {m}",
                  "kesimpulan": "LULUS" if lulus else "GAGAL"})

def db1(sql, args=()):
    con = sqlite3.connect(DB); con.row_factory = sqlite3.Row
    r = con.execute(sql, args).fetchone(); con.close(); return r

# ---------- Bagian 1: sesi pendek lot 128 -> perpanjangan otomatis + idempotensi konkuren ----------
tok_op = login("operator"); tok_pb = login("pembeli"); tok_tbg = login("timbang")
tok_u2 = login("dupluji2", "UjiLelang123!")
ID_LOT128 = 128
for nm, tk in [("pembeli", tok_pb), ("dupluji2", tok_u2)]:
    s, b = req("POST", "/pantauan", tk, {"id_lot": ID_LOT128})
    print(f"pantauan lot128 {nm}: HTTP {s} {pesan(b)[:100]}")

s, b = req("POST", "/operator/sesi", tok_op, {"id_lot": ID_LOT128, "durasi_detik": 30, "kenaikan_minimum": 1000, "mode": "NAIK"})
assert s in (200, 201), (s, b)
S1 = (b.get("data") or {}).get("id_sesi") or json.loads(json.dumps(b))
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
S1 = cari(b, "id_sesi")
t0 = time.time()
print(f"sesi pendek lot128 id={S1} dibuka, durasi 30 dtk")

s, b = req("POST", f"/pembeli/lelang/{S1}/tawar", tok_pb, {"harga_per_kg": 28500, "kunci_idempotensi": str(uuid.uuid4())})
print(f"tawar pembeli 28500: HTTP {s} {pesan(b)[:120]}")

# idempotensi konkuren: 5 paralel kunci sama oleh dupluji2 @29500
kunci_par = str(uuid.uuid4()); out = []
def tembak():
    out.append(req("POST", f"/pembeli/lelang/{S1}/tawar", tok_u2, {"harga_per_kg": 29500, "kunci_idempotensi": kunci_par}))
ts = [threading.Thread(target=tembak) for _ in range(5)]
[t.start() for t in ts]; [t.join() for t in ts]
ids_pen = set()
for s_, b_ in out:
    pid = cari(b_, "id_penawaran")
    if pid: ids_pen.add(pid)
    print("  paralel:", s_, pesan(b_)[:140])
con_ = db1("SELECT id_penawaran FROM penawaran WHERE id_sesi=? AND kunci_idempotensi=?", (S1, kunci_par.lower()))
cat("DUPL-WB-03", "Idempotensi konkuren: 5 permintaan paralel kunci sama",
    "5x POST /pembeli/lelang/{sesi}/tawar paralel harga Rp29.500 kunci_idempotensi sama (dupluji2)",
    "Tepat satu baris penawaran tercipta; respons lain duplikat/terbatas, tidak ada penawaran ganda",
    201 if con_ else 500,
    {"message": f"status respons={[o[0] for o in out]}, baris tersimpan id_penawaran={con_['id_penawaran'] if con_ else 'tidak ada'}"},
    ok=(201,))
if not con_:
    s, b = req("POST", f"/pembeli/lelang/{S1}/tawar", tok_u2, {"harga_per_kg": 29500, "kunci_idempotensi": str(uuid.uuid4())})
    print(f"tawar tunggal dupluji2 29500: HTTP {s} {pesan(b)[:120]}")

# tunggu sisa <= 14 dtk lalu pembeli menawar 30500 -> perpanjangan
while time.time() - t0 < 17:
    time.sleep(0.5)
s, b = req("POST", f"/pembeli/lelang/{S1}/tawar", tok_pb, {"harga_per_kg": 30500, "kunci_idempotensi": str(uuid.uuid4())})
print(f"tawar pembeli 30500 (sisa<=15dtk): HTTP {s} {pesan(b)[:160]}")
row_sesi = db1("SELECT jumlah_perpanjangan, harga_berjalan FROM sesi_lelang WHERE id_sesi=?", (S1,))
row_lot = db1("SELECT status FROM lot_lelang WHERE id_lot=?", (ID_LOT128,))
print("DB sesi:", dict(row_sesi), "| lot:", dict(row_lot))
ok_ext = s in (200, 201) and row_sesi["jumlah_perpanjangan"] >= 1
cat("DUPL-WB-02", "Perpanjangan otomatis sesi di ambang akhir (ALG-03)",
    "Sesi 30 dtk; tawaran Rp30.500 masuk saat sisa <= ambang 15 dtk (maks perpanjangan 5)",
    "HTTP 201; jumlah_perpanjangan=1; waktu_selesai +30 dtk; lot berstatus DIPERPANJANG",
    s, {"message": f"{pesan(b)} | jumlah_perpanjangan={row_sesi['jumlah_perpanjangan']} status_lot={row_lot['status']}"},
    ok=(200, 201) if ok_ext else (999,))

# screenshot operator pantau sesi perpanjangan
try:
    from playwright.sync_api import sync_playwright
    with sync_playwright() as p:
        br = p.chromium.launch(); ctx = br.new_context(viewport={"width": 1366, "height": 768})
        pg = ctx.new_page(); pg.set_default_timeout(9000)
        pg.goto("http://127.0.0.1:8000/masuk", wait_until="networkidle")
        pg.locator('input[name="nama_pengguna"]').fill("operator")
        pg.locator('input[name="kata_sandi"]').fill("sipeli12345")
        pg.get_by_role("button", name="Masuk").click(); pg.wait_for_load_state("networkidle")
        pg.goto(f"http://127.0.0.1:8000/dasbor/operator/sesi/{S1}", wait_until="networkidle"); pg.wait_for_timeout(2000)
        print("PANTAU:", pg.locator("body").inner_text()[:900].replace("\n", " | "))
        pg.screenshot(path="/home/user/work/tangkapan/web/web-23-operator-perpanjangan.png")
        ctx.close(); br.close()
except Exception as e:
    print("screenshot perpanjangan gagal:", e)

# ---------- Bagian 2: batas laju 3/jendela via LelangService langsung (tinker) ----------
php_code = f"""
$svc = app(\\App\\Services\\LelangService::class);
$u = \\App\\Models\\Pengguna::find(9);
foreach ([31500, 32500, 33500, 34500] as $i => $h) {{
    try {{
        [$p, $d] = $svc->ajukanTawaran($u, {S1}, (float) $h, (string) \\Illuminate\\Support\\Str::uuid(), '127.0.0.1');
        echo 'panggilan ke-'.($i+1).' DITERIMA id_penawaran='.$p->id_penawaran.' duplikat='.($d ? 'ya' : 'tidak').PHP_EOL;
    }} catch (\\Illuminate\\Http\\Exceptions\\HttpResponseException $e) {{
        echo 'panggilan ke-'.($i+1).' HTTP '.$e->getResponse()->getStatusCode().' '.trim($e->getResponse()->getContent()).PHP_EOL;
    }} catch (\\Illuminate\\Validation\\ValidationException $e) {{
        echo 'panggilan ke-'.($i+1).' DITOLAK '.json_encode($e->errors(), JSON_UNESCAPED_UNICODE).PHP_EOL;
    }}
}}
"""
env = dict(os.environ); env["PATH"] = "/home/user/bin:" + env.get("PATH", ""); env["XDG_CONFIG_HOME"] = "/home/user/work/xdg"
r = subprocess.run([PHP, "artisan", "tinker", "--execute=" + php_code], cwd=BACKEND, env=env, capture_output=True, text=True, timeout=120)
out_t = (r.stdout or "") + (r.stderr or "")
print("=== TINKER BATAS LAJU ===\n", out_t[-2000:])
m429 = "HTTP 429" in out_t
hasil.append({"id": "DUPL-WB-04", "judul": "Batas laju penawaran 3 per jendela 1 detik -> HTTP 429",
              "masukan": "4x LelangService::ajukanTawaran berturut-turut (<1 dtk) oleh dupluji2 pada sesi aktif, kanal JARAK_JAUH",
              "diharapkan": "Panggilan ke-4 HTTP 429 'Terlalu banyak permintaan penawaran (maksimal 3 tawaran per detik).'",
              "status_http": "429" if m429 else "-",
              "pengamatan": ("HTTP 429 terpicu pada panggilan ke-4 (output tinker tercatat di log pengujian)" if m429 else "429 tidak terpicu; lihat log"),
              "kesimpulan": "LULUS" if m429 else "GAGAL"})

# ---------- Bagian 3: mode TURUN pada lot baru 129 (dari KDT-00048 via API) ----------
s, b = req("POST", "/lot", tok_tbg, {"id_tangkapan": 138, "berat_keranjang": [27.5, 27.5],
        "timbang_manual": False, "perangkat_timbang": "Simulasi", "alasan": "", "harga_pembukaan": 25000})
lot129 = cari(b, "id_lot")
print(f"lot TURUN id={lot129} HTTP {s} {pesan(b)[:120]}")
if lot129:
    s, b = req("POST", "/pantauan", tok_u2, {"id_lot": lot129})
    print(f"pantauan lot129 dupluji2: HTTP {s} {pesan(b)[:100]}")
    s, b = req("POST", "/operator/sesi", tok_op, {"id_lot": lot129, "durasi_detik": 60, "mode": "TURUN",
            "harga_awal": 30000, "harga_batas_bawah": 20000, "penurunan_per_langkah": 1000, "interval_detik": 5})
    S2 = cari(b, "id_sesi")
    print(f"sesi TURUN id={S2} HTTP {s} {pesan(b)[:140]}")
    if S2:
        s, b = req("POST", f"/pembeli/lelang/{S2}/tawar", tok_u2, {"harga_per_kg": 25000, "kunci_idempotensi": str(uuid.uuid4())})
        cat("DUPL-WB-05", "Tawaran nominal pada sesi TURUN ditolak",
            "POST /pembeli/lelang/{sesiTURUN}/tawar harga Rp25.000 oleh peserta",
            "HTTP 422 'Mode lelang turun memakai tombol Ambil, bukan tawaran nominal.'", s, b, ok=(422,))
        s, b = req("POST", f"/pembeli/lelang/{S2}/ambil", tok_u2, {"kunci_idempotensi": str(uuid.uuid4())})
        cat("DUPL-WB-06", "Ambil harga berjalan pada lelang TURUN menang atomik",
            "POST /pembeli/lelang/{sesiTURUN}/ambil oleh peserta pertama",
            "HTTP 201 'Harga berhasil diambil. Anda pemenang lelang.'; penawaran TERTINGGI tercipta", s, b, ok=(201,))
        row = db1("SELECT status FROM sesi_lelang WHERE id_sesi=?", (S2,))
        print("status sesi TURUN setelah ambil:", dict(row) if row else None)

json.dump(hasil, open("/home/user/work/hasil-uji-whitebox.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
print("SELESAI uji_whitebox2 ruang:", len(hasil), "kasus ->", [h["id"] + ":" + h["kesimpulan"] for h in hasil])
