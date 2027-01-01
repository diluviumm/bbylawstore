"""Uji E2E katalog instan Bbylaa Store (Opsi B: live-search + kategori tanpa reload).

Menjalankan browser langsung ke origin staging (bypass Cloudflare/Access):
  BASE_URL=http://bbylawstore-staging.naygars.site
  ORIGIN_IP=100.108.225.101   (dilu via tailnet)

Pemakaian: python3 tests/e2e-katalog.py
"""
import http.client
import os
import re
import sys

from playwright.sync_api import sync_playwright

BASE = os.environ.get("BASE_URL", "http://bbylawstore-staging.naygars.site")
IP = os.environ.get("ORIGIN_IP", "100.108.225.101")
PORT = int(os.environ.get("ORIGIN_PORT", "80"))
HOST = BASE.split("//", 1)[1].split("/")[0]

fails = []


def check(label, cond, detail=""):
    print(("  ok   " if cond else "  FAIL ") + label + (f" :: {detail}" if detail and not cond else ""))
    if not cond:
        fails.append(label)


def server_card_ids(path):
    """Ambil ID produk dari HTML server (sumber kebenaran fallback).

    Koneksi langsung ke IP origin via tailnet + header Host, agar tidak
    melewati Cloudflare/Access.
    """
    conn = http.client.HTTPConnection(IP, PORT, timeout=20)
    try:
        conn.request("GET", path, headers={"Host": HOST})
        resp = conn.getresponse()
        html = resp.read().decode("utf-8", "replace")
        if resp.status != 200:
            raise RuntimeError(f"HTTP {resp.status} untuk {path}")
    finally:
        conn.close()
    ids = []
    for tag in re.findall(r'<article[^>]*>', html):
        m = re.search(r'data-product-card="(\d+)"', tag)
        if not m:
            continue
        c = re.search(r'class="([^"]*)"', tag)
        if c and 'hidden' in c.group(1).split():
            continue
        ids.append(m.group(1))
    return ids


def visible_ids(pg):
    vals = pg.locator("[data-product-card]:not(.hidden)").evaluate_all(
        "els => els.map(e => e.dataset.productCard)"
    )
    return sorted(vals)


with sync_playwright() as p:
    b = p.chromium.launch(args=[f"--host-resolver-rules=MAP {HOST} {IP}"])
    ctx = b.new_context(viewport={"width": 1280, "height": 900})
    pg = ctx.new_page()
    reqs = []
    pg.on("request", lambda r: reqs.append(r.resource_type))
    pg.goto(BASE + "/", wait_until="load")
    pg.wait_for_timeout(300)

    print("\n[live search]")
    total = pg.locator("[data-product-card]").count()
    reqs.clear()
    pg.click("#q-desktop")
    pg.type("#q-desktop", "canva", delay=40)
    vis = pg.locator("[data-product-card]:not(.hidden)").count()
    check("kartu menyusut saat mengetik", vis < total, f"{vis}/{total}")
    net = [r for r in reqs if r in ("xhr", "fetch", "document")]
    check("0 request jaringan saat mengetik", net == [], net)
    check("URL ikut q=canva", "q=canva" in pg.url, pg.url)
    pg.fill("#q-desktop", "")
    check("kosongkan → semua kartu kembali", pg.locator("[data-product-card]:not(.hidden)").count() == total)
    pg.type("#q-desktop", "zzz-tidak-ada")
    check("empty state muncul saat 0 hasil", not pg.locator("#empty-filter").is_hidden())
    pg.fill("#q-desktop", "")

    print("\n[kategori tanpa reload]")
    nav_count = pg.evaluate("performance.getEntriesByType('navigation').length")
    # Baris chip APK hanya tampil setelah grup APK Premium dipilih
    # (model owner). Klik grupnya dulu, baru chip kategorinya.
    pg.click('a[data-nav-group="apk"]')
    pg.wait_for_timeout(120)
    pg.click('a[data-nav-subcat="design"]')
    pg.wait_for_timeout(150)
    check("tanpa muat ulang dokumen", pg.evaluate("performance.getEntriesByType('navigation').length") == nav_count)
    check("URL kategori=design", "kategori=design" in pg.url, pg.url)
    check("bar sub design tampil", not pg.locator('[data-sub-bar="design"]').is_hidden())
    check("bar sub lain tersembunyi", pg.locator('[data-sub-bar="ai"]').is_hidden())
    check("pill design aktif", pg.locator('a[data-nav-subcat="design"].nav-pill-active').count() == 1)
    srv = sorted(server_card_ids("/?kategori=design"))
    check("hasil = hasil server (design)", visible_ids(pg) == srv, f"{len(visible_ids(pg))} vs {len(srv)}")

    print("\n[subkategori]")
    pg.click('a[data-nav-sub="canva"]')
    pg.wait_for_timeout(120)
    check("URL sub=canva", "sub=canva" in pg.url, pg.url)
    check("pill canva aktif", pg.locator('a[data-nav-sub="canva"].nav-pill-active').count() == 1)
    srv = sorted(server_card_ids("/?kategori=design&sub=canva"))
    check("hasil = hasil server (canva)", visible_ids(pg) == srv, f"{len(visible_ids(pg))} vs {len(srv)}")

    print("\n[back / forward]")
    pg.go_back()
    pg.wait_for_timeout(120)
    check("back → design tanpa sub", "kategori=design" in pg.url and "sub=" not in pg.url, pg.url)
    pg.go_back()
    pg.wait_for_timeout(120)
    # Alur baru: langkah sebelumnya adalah klik grup APK (?kategori=ai),
    # bukan beranda — back kedua mendarat di sana.
    check("back → kategori ai (klik grup APK)", "kategori=apk" in pg.url, pg.url)
    pg.go_back()
    pg.wait_for_timeout(120)
    check("back kembali ke beranda", "kategori=" not in pg.url, pg.url)
    pg.go_forward()
    pg.wait_for_timeout(120)
    check("forward → ai", "kategori=apk" in pg.url, pg.url)
    pg.go_forward()
    pg.wait_for_timeout(120)
    check("forward → design", "kategori=design" in pg.url, pg.url)

    print("\n[axe pada keadaan terfilter]")
    pg.goto(BASE + "/", wait_until="load")
    pg.click('a[data-nav-group="apk"]')
    pg.wait_for_timeout(120)
    pg.click('a[data-nav-subcat="streaming"]')
    pg.add_script_tag(path=os.path.expanduser("~/.hermes/plugins/a11y-lens/vendor/axe.min.js"))
    res = pg.evaluate("""async () => {
        const r = await axe.run(document, {runOnly: {type: 'tag', values: ['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa','best-practice']}});
        return r.violations.map(v => [v.id, v.impact, v.nodes.length]);
    }""")
    # Tiga jenis ini SUDAH tercatat di audit awal (UX-02/04/05) - bukan regresi baru.
    known = {"label-content-name-mismatch", "page-has-heading-one", "region"}
    new = [v for v in res if v[0] not in known]
    check("axe tanpa pelanggaran BARU (streaming)", new == [], new)

    print("\n[viewport 320/390]")
    for w in (320, 390):
        pg.set_viewport_size({"width": w, "height": 800})
        pg.goto(BASE + "/", wait_until="load")
        sw = pg.evaluate("document.documentElement.scrollWidth")
        # 372 px adalah overflow header yang SUDAH ada sebelumnya (UX-07); jangan bertambah.
        limit = 372 if w == 320 else w
        check(f"{w}px tanpa overflow baru", sw <= limit + 1, sw)
        pg.click('a[data-nav-group="apk"]')
        pg.wait_for_timeout(120)
        pg.click('a[data-nav-subcat="design"]')
        check(f"{w}px bar sub tampil setelah klik", not pg.locator('[data-sub-bar="design"]').is_hidden())
    ctx.close()

    print("\n[tanpa JS - fallback tetap berfungsi]")
    ctx2 = b.new_context(viewport={"width": 1280, "height": 900}, java_script_enabled=False)
    pg2 = ctx2.new_page()
    pg2.goto(BASE + "/", wait_until="load")
    # Tanpa JS: bar chip APK tersembunyi di beranda; klik grup dulu
    # (halaman baru) untuk membuka bar chip, baru klik chip kategori.
    pg2.click('a[data-nav-group="apk"]')
    pg2.wait_for_load_state("load")
    pg2.click('a[data-nav-subcat="design"]')
    pg2.wait_for_load_state("load")
    check("klik kategori tanpa JS → halaman baru", "kategori=design" in pg2.url, pg2.url)
    check("kartu design dirender server", pg2.locator("[data-product-card]:not(.hidden)").count() == len(server_card_ids("/?kategori=design")))
    pg2.fill("#q-desktop", "netflix")
    pg2.keyboard.press("Enter")
    try:
        pg2.wait_for_url("**q=netflix**", timeout=10000)
        ok_url = True
    except Exception:
        ok_url = False
    check("cari tanpa JS → hasil server", ok_url and pg2.locator("[data-product-card]:not(.hidden)").count() >= 1, pg2.url)
    ctx2.close()
    b.close()

print("\n=== HASIL:", "SEMUA LULUS" if not fails else f"{len(fails)} GAGAL: {fails}", "===")
sys.exit(1 if fails else 0)
