#!/usr/bin/env python3
"""Uji alur khusus DompetKu: dashboard saldo & laporan anggaran vs realisasi tampil."""
import http.cookiejar, re, sys, time, urllib.parse, urllib.request

PORT = sys.argv[1] if len(sys.argv) > 1 else "8798"
BASE = f"http://127.0.0.1:{PORT}"
CJ = http.cookiejar.CookieJar()
op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(CJ))

def req(method, path, data=None):
    last = None
    for _ in range(3):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        r = urllib.request.Request(BASE + path, data=body, method=method)
        r.add_header("Connection", "close")
        if body: r.add_header("Content-Type", "application/x-www-form-urlencoded")
        try:
            with op.open(r, timeout=12) as resp:
                return resp.geturl(), resp.read().decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            return BASE + path, e.read().decode("utf-8", "replace")
        except Exception as ex:
            last = ex; time.sleep(1.5)
    raise last

def csrf(html):
    m = re.search(r'name="csrf" value="([a-f0-9]{32,})"', html)
    return m.group(1) if m else ""

ok = True
url, html = req("GET", "/index.php?r=login")
url, html = req("POST", "/index.php?r=login", {"csrf": csrf(html), "username": "admin", "password": "admin123"})
print("PASS login" if "dashboard" in url else "FAIL login"); ok = ok and "dashboard" in url

url, html = req("GET", "/index.php?r=dashboard")
passed = "Total saldo semua kantong" in html and "Rp" in html
print(("PASS" if passed else "FAIL") + " dashboard menampilkan total saldo terhitung"); ok = ok and passed

url, html = req("GET", "/index.php?r=laporan")
passed2 = "Anggaran vs Realisasi" in html and "Saldo per kantong" in html
print(("PASS" if passed2 else "FAIL") + " laporan anggaran vs realisasi tampil"); ok = ok and passed2
print("extra_test:", "OK" if ok else "GAGAL")
sys.exit(0 if ok else 1)
