#!/usr/bin/env python3
# Bukti end-to-end Laravel Reverb: browser mobile tersambung WS, event PENAWARAN_BARU diterima.
import os, subprocess, time
os.environ.setdefault("PLAYWRIGHT_BROWSERS_PATH", "/opt/playwright/browsers")
from playwright.sync_api import sync_playwright

frames = []
def body(pg):
    try: return pg.locator("body").inner_text(timeout=8000)
    except Exception: return "<err>"

hasil = {"terhubung_ws": False, "event_diterima": False, "frame_contoh": []}
with sync_playwright() as p:
    b = p.chromium.launch()
    ctx = b.new_context(viewport={"width": 390, "height": 844}, is_mobile=True, has_touch=True, device_scale_factor=2)
    pg = ctx.new_page(); pg.set_default_timeout(15000)
    def on_ws(ws):
        hasil["terhubung_ws"] = True
        print("WS terbuka:", ws.url[:120])
        ws.on("framereceived", lambda f: (frames.append(f["payload"] if isinstance(f, dict) else str(f)),
                                          print("FRAME:", str(f)[:220])))
    pg.on("websocket", on_ws)
    pg.goto("http://localhost:8081", wait_until="domcontentloaded", timeout=120000)
    pg.wait_for_timeout(5000)
    ins = pg.locator("input"); ins.nth(0).fill("pembeli"); ins.nth(1).fill("sipeli12345")
    pg.get_by_text("Masuk", exact=True).last.click(); pg.wait_for_timeout(5000)
    pg.get_by_text("Lelang", exact=True).click(); pg.wait_for_timeout(3500)
    pg.get_by_text("Masuk Ruang Lelang", exact=False).first.click(); pg.wait_for_timeout(6000)
    print("=== RUANG LELANG ===")
    print(body(pg)[:900])
    # siarkan event uji dari server (tanpa menulis DB): kanal privat tpi.1
    env = dict(os.environ); env["PATH"] = "/home/user/bin:" + env.get("PATH", ""); env["XDG_CONFIG_HOME"] = "/home/user/work/xdg"
    code = ("event(new \\App\\Events\\PeristiwaLelang(1, \\App\\Events\\PeristiwaLelang::PENAWARAN_BARU, "
            "['id_sesi' => 1, 'harga_tertinggi' => 28500, 'pesan_uji' => 'DUPL-Reverb'], null)); echo 'event disiarkan';")
    r = subprocess.run(["/home/user/bin/php", "artisan", "tinker", "--execute=" + code],
                       cwd="/home/user/work/app/sipeli-backend", env=env, capture_output=True, text=True, timeout=120)
    print("tinker:", (r.stdout or "")[-300:], (r.stderr or "")[-200:])
    t0 = time.time()
    while time.time() - t0 < 10:
        if any("PENAWARAN_BARU" in f for f in frames):
            hasil["event_diterima"] = True
            break
        pg.wait_for_timeout(700)
    hasil["frame_contoh"] = [f[:300] for f in frames if "PENAWARAN" in f or "connection_established" in f][:4]
    print("HASIL:", hasil)
    ctx.close(); b.close()

import json
json.dump(hasil, open("/home/user/work/hasil-uji-reverb.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
print("SELESAI uji_reverb:", "LULUS" if (hasil["terhubung_ws"] and hasil["event_diterima"]) else "BELUM LULUS")
