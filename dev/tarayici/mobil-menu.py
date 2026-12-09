#!/usr/bin/env python3
"""
Mobil menü (☰ / #mnav) tarayıcı sınaması: gerçek parmak dokunuşu ve kaydırmasıyla (Chromium, Playwright).

Neden ayrı bir tarayıcı sınaması: menünün kaydırma kilidi ile yapışkan üst bilginin etkileşimi yalnız gerçek düzende görülür.
html açıkken body'ye overflow:hidden verilirse body kendi kaydırma kutusu olur; yapışkan üst bilgi body'nin 0'daki kaydırmasına
göre konumlanır ve aşağı kaydırılmış sayfada menü + X düğmesi ekranın üstünde, görünmeyen yerde açılır (arka plan inert olduğu için
sayfa tamamen kilitlenir). Sayfa en üstteyken bu görünmez; bu yüzden her sayfa üst, orta ve son konumda sınanır.

Dokunma ve kaydırma CDP Input.dispatchTouchEvent ile verilir:
  - Playwright'ın tap()/click() işlemi öğeye dokunmadan önce sayfayı kaydırır; yapışkan düğmede hatayı gizler.
  - Input.synthesizeScrollGesture başsız Chromium'da sayfayı kaydırmaz; touchStart/touchMove/touchEnd dizisi gerçek parmağa yakındır.
  - Dokunarak kaydırmadan sonra savrulma sürer; ölçmeden önce kaydırma konumu duruncaya kadar beklenir.

"Okur aynı yerde mi" ölçütü scrollY değil, menü açılmadan önce ekranın ortasındaki içerik öğesinin görünür konumudur: menü üst bilginin
içinde, akışta açıldığı için tarayıcının kaydırma sabitlemesi (scroll anchoring) açılışta scrollY'yi menü yüksekliği kadar artırır,
kapanışta geri alır. Bu simetrik ve görünmezdir; okurun gördüğü içerik yerinden oynamaz.

Her ekran × sayfa × konum için denetlenen:
  1. ☰'ye dokununca menü açık, sayfa inert, üst bilgi ekranın tepesinde (0), menü üst bilginin hemen altında, ekran içinde; X görünür
     ve dokunulabilir.
  2. Menüdeki bölüme (details) dokunup açıp kapatınca dokunulan başlık ve üst bilgi yerinden oynamaz.
  3. Uzun menü kendi içinde kayar; kaydırma sayfaya geçmez (iki yönde, uçlarda da).
  4. Kısa menünün altındaki boş alanda kaydırma sayfayı kaydırmaz.
  5. X ile kapanınca menü kapalı, inert kalkmış, okurun gördüğü içerik aynı görünür konumda; sayfa yeniden kayar; Esc de kapatır.
Ek senaryolar (her ekranda bir sayfada): döndürme (portre ↔ manzara), 1024 px eşiğini geçme, çerez bandı açıkken menünün son öğesi,
üst bilgideki büyüteçle arama (menüyü açıp arama alanına odaklanır, öneri listesi açılır), koyu tema.

Çalıştırma (Playwright Python paketi ve Chromium gerekir; yollar ortam değişkeniyle verilebilir):
  MUHASEBE_PLAYWRIGHT=/yol/site-packages MUHASEBE_CHROMIUM=/yol/chrome \\
      python3 dev/tarayici/mobil-menu.py --base http://127.0.0.1:8020 [--ekran 412x915] [--sayfa /] [--konum orta]
      [--ek-yok] [--goruntu /tmp/klasor] [--eski-kilit] [--dpr 1]
  --eski-kilit: body'ye de overflow:hidden ekler (hatalı kural); betiğin bu hatayı yakaladığını göstermek içindir, sorun bulunmalıdır.
Çıkış kodu: sorun varsa 1, Playwright bulunamazsa 2.
"""
from __future__ import annotations

import argparse
import os
import sys

EKRANLAR = [(360, 740), (393, 852), (412, 915), (768, 1024), (1000, 700)]
SAYFALAR = ['/', '/araclar/kidem-tazminati-hesaplama', '/oranlar/zam-ve-oran-tablosu', '/rehber/resmi-tatiller-2027', '/beyanname-takvimi']
KONUMLAR = ['ust', 'orta', 'son']
ESKI_KILIT = 'html.mnav-acik body{overflow:hidden;overscroll-behavior:none}'
# Alt piksel konumlar (cihaz piksel oranı 2) yuvarlama farkı üretir; bundan büyük kayma okurun göreceği sıçramadır.
TOL = 1.0


def playwright_yukle():
    yol = os.environ.get('MUHASEBE_PLAYWRIGHT', '')
    if yol:
        sys.path.insert(0, yol)
    try:
        from playwright.sync_api import sync_playwright  # noqa: PLC0415
    except ImportError:
        sys.stderr.write(
            'Playwright Python paketi bulunamadı.\n'
            '  MUHASEBE_PLAYWRIGHT ortam değişkenine paketin bulunduğu klasörü (site-packages) verin ya da betiği\n'
            '  Playwright kurulu bir sanal ortamın python\'u ile çalıştırın. Chromium yolu için MUHASEBE_CHROMIUM.\n')
        sys.exit(2)
    return sync_playwright


DURUM_JS = """() => {
  const m = document.getElementById('mnav'), h = document.querySelector('.site-header').getBoundingClientRect();
  const hdr = document.querySelector('.hdr').getBoundingClientRect(), r = m.getBoundingClientRect();
  const b = document.querySelector('[data-mnav]').getBoundingClientRect(), bx = b.left + b.width / 2, by = b.top + b.height / 2;
  const hit = by > 0 && by < innerHeight ? document.elementFromPoint(bx, by) : null;
  return {y: scrollY, ht: h.top, hb: hdr.bottom, mt: r.top, mb: r.bottom, ms: m.scrollTop, msMax: m.scrollHeight - m.clientHeight,
          acik: m.classList.contains('is-open'), kilit: document.documentElement.classList.contains('mnav-acik'),
          inert: !!document.getElementById('icerik')?.inert, x: !!(hit && hit.closest('[data-mnav]')), vh: innerHeight, vw: innerWidth};
}"""

# Menü açılmadan önce ekranın ortasında okurun gördüğü öğe; kapanınca aynı görünür konumda olmalı
CIPA_SEC_JS = """() => {
  const hb = document.querySelector('.site-header').getBoundingClientRect().bottom;
  const el = document.elementFromPoint(innerWidth / 2, hb + (innerHeight - hb) / 2);
  window.__mmCipa = el; return el ? el.getBoundingClientRect().top : null;
}"""
CIPA_JS = '() => window.__mmCipa && document.contains(window.__mmCipa) ? window.__mmCipa.getBoundingClientRect().top : null'


class Sinama:
    def __init__(self, pg, cdp):
        self.pg, self.cdp = pg, cdp

    def durum(self) -> dict:
        return self.pg.evaluate(DURUM_JS)

    def dur(self, en_az: int = 150, en_cok: int = 3000) -> None:
        """Savrulma ve kaydırma sabitlemesi bitene kadar bekler (konum üç ölçümde aynı)."""
        self.pg.wait_for_timeout(en_az)
        son, ayni, t = None, 0, 0
        while t < en_cok:
            v = self.pg.evaluate("[scrollY, document.getElementById('mnav').scrollTop]")
            ayni = ayni + 1 if v == son else 0
            if ayni >= 3:
                return
            son = v
            self.pg.wait_for_timeout(80)
            t += 80

    def dokun(self, x: float, y: float) -> None:
        self.cdp.send('Input.dispatchTouchEvent', {'type': 'touchStart', 'touchPoints': [{'x': x, 'y': y}]})
        self.cdp.send('Input.dispatchTouchEvent', {'type': 'touchEnd', 'touchPoints': []})
        self.dur(250)

    def dokun_sec(self, sel: str) -> bool:
        r = self.pg.evaluate("(s) => { const e = document.querySelector(s); if (!e) return null; const r = e.getBoundingClientRect();"
                             " return [r.left + r.width / 2, r.top + r.height / 2]; }", sel)
        if not r:
            return False
        self.dokun(r[0], r[1])
        return True

    def kaydir(self, x: float, y: float, d: float) -> None:
        """Parmakla kaydırma: d < 0 parmak yukarı (sayfa aşağı iner), d > 0 parmak aşağı."""
        self.cdp.send('Input.dispatchTouchEvent', {'type': 'touchStart', 'touchPoints': [{'x': x, 'y': y}]})
        for i in range(1, 16):
            self.cdp.send('Input.dispatchTouchEvent', {'type': 'touchMove', 'touchPoints': [{'x': x, 'y': y + d * i / 15}]})
            self.pg.wait_for_timeout(16)
        self.cdp.send('Input.dispatchTouchEvent', {'type': 'touchEnd', 'touchPoints': []})
        self.dur(300)


class Sonuc:
    def __init__(self):
        self.say, self.sorunlar = 0, []

    def ok(self, kosul: bool, ad: str, ayrinti=None) -> None:
        self.say += 1
        if not kosul:
            satir = f'SORUN {ad}' + (f' {ayrinti}' if ayrinti is not None else '')
            self.sorunlar.append(satir)
            print(satir, flush=True)


def yuvarla(s: dict) -> dict:
    return {k: (round(v, 1) if isinstance(v, float) else v) for k, v in s.items()}


def acik_dogru(sn: Sinama, s: dict) -> bool:
    return (s['acik'] and s['kilit'] and s['inert'] and abs(s['ht']) < TOL and abs(s['mt'] - s['hb']) < TOL + 1
            and s['mb'] <= s['vh'] + TOL and s['x'])


def git(sn: Sinama, url: str, eski: bool) -> None:
    sn.pg.goto(url, wait_until='networkidle')
    if eski:
        sn.pg.add_style_tag(content=ESKI_KILIT)


def konuma_git(sn: Sinama, konum: str) -> None:
    s = sn.durum()
    if konum == 'orta':
        for _ in range(2):
            sn.kaydir(s['vw'] / 2, s['vh'] - 150, -(s['vh'] - 300))
    elif konum == 'son':
        sn.pg.evaluate('window.scrollTo(0, document.documentElement.scrollHeight)')
        sn.kaydir(s['vw'] / 2, s['vh'] - 150, -200)


def temel(sn: Sinama, so: Sonuc, e: str, konum: str, goruntu: str | None) -> None:
    pg = sn.pg
    cipa0 = pg.evaluate(CIPA_SEC_JS)
    sn.dokun_sec('[data-mnav]')
    s = sn.durum()
    so.ok(acik_dogru(sn, s), f'{e}: ☰ ile menü ekranda açılır (üst bilgi 0, menü altında, X dokunulabilir)', yuvarla(s))
    if goruntu:
        pg.screenshot(path=goruntu)

    # Bölüm başlığına dokunup aç/kapat: başlık ve üst bilgi yerinde kalmalı
    for tur in ('aç', 'kapat'):
        r0 = pg.evaluate("() => { const s = [...document.querySelectorAll('#mnav details.mnav-sec > summary')]"
                         ".find(x => { const r = x.getBoundingClientRect(); return r.top >= 0 && r.bottom <= innerHeight; });"
                         " if (!s) return null; window.__mmSum = s; const r = s.getBoundingClientRect(); return [r.left + r.width / 2, r.top + r.height / 2, r.top]; }")
        if not r0:
            so.ok(False, f'{e}: menüde görünür bölüm başlığı yok')
            break
        sn.dokun(r0[0], r0[1])
        t1 = pg.evaluate('() => window.__mmSum.getBoundingClientRect().top')
        s = sn.durum()
        so.ok(abs(t1 - r0[2]) < TOL and abs(s['ht']) < TOL and s['acik'],
              f'{e}: bölüm {tur}ınca başlık ve üst bilgi yerinde', {'once': round(r0[2], 1), 'sonra': round(t1, 1), 'ht': round(s['ht'], 1)})

    # Uzun menü: kendi içinde kayar, kaydırma sayfaya geçmez (uçlarda da)
    pg.evaluate("() => document.querySelectorAll('#mnav details').forEach(d => d.open = true)")
    sn.dur()
    s = sn.durum()
    if s['msMax'] > 5:
        y1, x, alt = s['y'], s['vw'] / 2, min(s['vh'], s['mb']) - 40
        sn.kaydir(x, alt, -(s['vh'] / 2))
        s2 = sn.durum()
        so.ok(s2['ms'] > 0 and abs(s2['y'] - y1) < TOL and abs(s2['ht']) < TOL, f'{e}: menü kendi içinde kayar, sayfa yerinde', yuvarla(s2))
        pg.evaluate("() => { const m = document.getElementById('mnav'); m.scrollTop = m.scrollHeight; }")
        sn.dur()
        sn.kaydir(x, alt, -(s['vh'] / 2))
        s3 = sn.durum()
        so.ok(abs(s3['y'] - y1) < TOL and abs(s3['ht']) < TOL, f'{e}: menü sonunda kaydırma sayfaya geçmez', yuvarla(s3))
        pg.evaluate("() => { document.getElementById('mnav').scrollTop = 0; }")
        sn.dur()
        sn.kaydir(x, s['mt'] + 60, s['vh'] / 2)
        s4 = sn.durum()
        so.ok(abs(s4['y'] - y1) < TOL and abs(s4['ht']) < TOL, f'{e}: menü başında aşağı çekmek sayfaya geçmez', yuvarla(s4))
    pg.evaluate("() => { document.querySelectorAll('#mnav details').forEach(d => d.open = false); document.getElementById('mnav').scrollTop = 0; }")
    sn.dur()

    # Kısa menü: altındaki boş alanda (inert içerik üstünde) kaydırma sayfayı kaydırmaz
    s = sn.durum()
    if s['mb'] < s['vh'] - 120:
        y1 = s['y']
        for d in (-300, 300):
            sn.kaydir(s['vw'] / 2, s['vh'] - 60, d)
            s2 = sn.durum()
            so.ok(abs(s2['y'] - y1) < TOL and abs(s2['ht']) < TOL, f'{e}: menü altındaki boş alanda kaydırma ({d:+d}) sayfayı kaydırmaz', yuvarla(s2))

    # X ile kapat: okurun gördüğü içerik aynı yerde
    sn.dokun_sec('[data-mnav]')
    s = sn.durum()
    cipa1 = pg.evaluate(CIPA_JS)
    so.ok(not s['acik'] and not s['kilit'] and not s['inert'], f'{e}: X ile kapanır, inert kalkar', yuvarla(s))
    # Sayfa sonunda belge yüksekliği kesirli; menü kısalıp uzadıkça en büyük kaydırma konumuna kırpma 1 px aşağı ya da yukarı yuvarlanabilir
    pay = TOL + 0.5 if konum == 'son' else TOL
    so.ok(cipa0 is not None and cipa1 is not None and abs(cipa1 - cipa0) < pay, f'{e}: kapanınca okur aynı içerikte',
          {'once': cipa0, 'sonra': cipa1})

    # Kapanınca sayfa yeniden kayar
    y1 = s['y']
    sn.kaydir(s['vw'] / 2, s['vh'] / 2, 300 if konum == 'son' else -300)
    y2 = sn.durum()['y']
    so.ok((y2 < y1) if konum == 'son' else (y2 > y1), f'{e}: kapanınca sayfa yeniden kayar', {'once': y1, 'sonra': y2})

    # Esc ile kapanır, odak düğmeye döner
    sn.dokun_sec('[data-mnav]')
    pg.keyboard.press('Escape')
    sn.dur()
    s = sn.durum()
    odak = pg.evaluate("() => document.activeElement === document.querySelector('[data-mnav]')")
    so.ok(not s['acik'] and not s['kilit'] and odak, f'{e}: Esc ile kapanır, odak düğmede')


def ek_senaryolar(sn: Sinama, so: Sonuc, base: str, w: int, h: int, eski: bool, goruntu_dir: str | None) -> None:
    pg = sn.pg
    yol = '/araclar/kidem-tazminati-hesaplama'
    e = f'{w}x{h} {yol} [orta]'

    # Döndürme: menü açıkken portre ↔ manzara; üst bilgi ve menü ekranda kalır
    git(sn, base + yol, eski)
    konuma_git(sn, 'orta')
    sn.dokun_sec('[data-mnav]')
    for (vw, vh), ad in (((h, w), 'manzara'), ((w, h), 'portre')):
        if vw >= 1024:
            continue
        pg.set_viewport_size({'width': vw, 'height': vh})
        sn.dur(300)
        s = sn.durum()
        so.ok(acik_dogru(sn, s), f'{e}: döndürünce ({ad} {vw}x{vh}) menü ekranda', yuvarla(s))
    pg.set_viewport_size({'width': w, 'height': h})
    sn.dur(300)
    if sn.durum()['acik']:
        sn.dokun_sec('[data-mnav]')

    # 1024 px eşiği: açık menüyle genişleyince menü kapanır, kilit ve inert kalkar, sayfa kayar
    sn.dokun_sec('[data-mnav]')
    pg.set_viewport_size({'width': 1100, 'height': h})
    sn.dur(300)
    s = sn.durum()
    so.ok(not s['acik'] and not s['kilit'] and not s['inert'], f'{e}: 1024 px üstüne geçince menü kapanır, kilit kalkar', yuvarla(s))
    y1 = s['y']
    pg.mouse.move(550, h / 2)
    pg.mouse.wheel(0, 400)
    sn.dur(300)
    so.ok(sn.durum()['y'] > y1, f'{e}: geniş ekranda sayfa yeniden kayar')
    pg.set_viewport_size({'width': w, 'height': h})
    sn.dur(300)

    # Çerez bandı açıkken (GA kimliği tanımlıyken ilk ziyarette görünür): menünün son öğesi bandın altında kalmamalı.
    # Bant yalnız GA ayarlıyken basıldığı için yoksa düzendeki biçimiyle eklenir; site.js'in yaptığı gibi html sınıfı ve yükseklik verilir.
    git(sn, base + yol, eski)
    pg.evaluate("""() => { if (!document.getElementById('cerez-bandi')) document.body.insertAdjacentHTML('afterbegin',
      '<div class="cookie-bar" id="cerez-bandi" role="region" aria-label="Çerez tercihi"><div class="container cookie-bar-in"><p>Zorunlu çerezlerin yanında, ziyaret istatistikleri için Google Analytics çerezlerini yalnızca onay verirseniz kullanırız (veriler yurt dışına aktarılır). <a href="#">Ayrıntılar</a></p><div class="cookie-bar-act"><button type="button" class="btn btn-primary btn-sm">Kabul et</button><button type="button" class="btn btn-primary btn-sm">Reddet</button></div></div></div>');
      const b = document.getElementById('cerez-bandi'); b.hidden = false; document.documentElement.classList.add('has-cookie-bar');
      document.documentElement.style.setProperty('--cookie-h', b.offsetHeight + 'px'); }""")
    konuma_git(sn, 'orta')
    sn.dokun_sec('[data-mnav]')
    pg.evaluate("() => { document.querySelectorAll('#mnav details').forEach(d => d.open = true); const m = document.getElementById('mnav'); m.scrollTop = m.scrollHeight; }")
    sn.dur()
    r = pg.evaluate("""() => { const n = document.querySelector('#mnav nav'), son = [...n.querySelectorAll('a')].pop().getBoundingClientRect();
      return {son: son.bottom, bant: document.getElementById('cerez-bandi').getBoundingClientRect().top, ht: document.querySelector('.site-header').getBoundingClientRect().top}; }""")
    so.ok(r['son'] <= r['bant'] + TOL and abs(r['ht']) < TOL, f'{e}: çerez bandı açıkken menünün son öğesi bandın üstünde', r)
    if goruntu_dir and (w, h) == (412, 915):
        pg.screenshot(path=os.path.join(goruntu_dir, f'cerez-{w}.png'))

    # Büyüteç: dar ekranda menüyü açıp arama alanına odaklanır; öneri listesi açılır; üst bilgi ve alan ekranda
    git(sn, base + yol, eski)
    konuma_git(sn, 'orta')
    cipa0 = pg.evaluate(CIPA_SEC_JS)
    sn.dokun_sec('[data-search-open]')
    s = sn.durum()
    alan = pg.evaluate("() => { const i = document.querySelector('#mnav input[type=search]'); const r = i.getBoundingClientRect();"
                       " return {odak: document.activeElement === i, ust: r.top, alt: r.bottom}; }")
    so.ok(acik_dogru(sn, s) and alan['odak'] and alan['ust'] >= s['mt'] - TOL and alan['alt'] <= s['vh'],
          f'{e}: büyüteç menüyü açar, arama alanı ekranda ve odakta', {**yuvarla(s), **alan})
    pg.keyboard.type('kıdem', delay=40)
    try:  # ilk aramada dizin indirilir; öneri listesi birkaç yüz ms sonra açılır
        pg.wait_for_function("() => { const p = document.querySelector('#mnav .sg-pop'); return p && !p.hidden; }", timeout=4000)
    except Exception:  # noqa: BLE001 — açılmazsa aşağıdaki denetim sorunu yazar
        pass
    sn.dur()
    s = sn.durum()
    pop = pg.evaluate("() => { const p = document.querySelector('#mnav .sg-pop'); if (!p || p.hidden) return null; const r = p.getBoundingClientRect();"
                      " return {ust: r.top, alt: r.bottom, n: p.querySelectorAll('[role=option]').length}; }")
    so.ok(pop is not None and abs(s['ht']) < TOL and pop['ust'] < s['vh'], f'{e}: arama önerileri menüde görünür, üst bilgi yerinde', {**yuvarla(s), 'pop': pop})
    if goruntu_dir and (w, h) == (412, 915):
        pg.screenshot(path=os.path.join(goruntu_dir, f'arama-{w}.png'))
    sn.dokun_sec('[data-mnav]')
    cipa1 = pg.evaluate(CIPA_JS)
    s = sn.durum()
    so.ok(not s['acik'] and cipa0 is not None and cipa1 is not None and abs(cipa1 - cipa0) < TOL,
          f'{e}: aramadan sonra X ile kapanınca okur aynı içerikte', {'once': cipa0, 'sonra': cipa1})


def main() -> int:
    ap = argparse.ArgumentParser(description='Mobil menü tarayıcı sınaması (dokunmatik)')
    ap.add_argument('--base', default='http://127.0.0.1:8020')
    ap.add_argument('--ekran', help='virgüllü GENxYUK listesi, ör. 412x915,360x740')
    ap.add_argument('--sayfa', action='append')
    ap.add_argument('--konum', action='append', choices=KONUMLAR)
    ap.add_argument('--ek-yok', action='store_true', help='döndürme/eşik/çerez/arama/koyu tema senaryolarını atla')
    ap.add_argument('--goruntu', help='412x915 ekran görüntüleri bu klasöre')
    ap.add_argument('--eski-kilit', action='store_true', help='hatalı body kilidini ekle (betik sorun bulmalı)')
    ap.add_argument('--dpr', type=float, default=2.0, help='cihaz piksel oranı (yavaş makinede 1; kesirli piksel durumları 2 ile görülür)')
    a = ap.parse_args()

    ekranlar = [tuple(int(v) for v in x.split('x')) for x in a.ekran.split(',')] if a.ekran else EKRANLAR
    sayfalar, konumlar = a.sayfa or SAYFALAR, a.konum or KONUMLAR
    base = a.base.rstrip('/')
    if a.goruntu:
        os.makedirs(a.goruntu, exist_ok=True)
    sync_playwright = playwright_yukle()
    so = Sonuc()
    with sync_playwright() as p:
        tarayici = p.chromium.launch(executable_path=os.environ.get('MUHASEBE_CHROMIUM') or None)
        for w, h in ekranlar:
            for tema in (['light', 'dark'] if (w, h) == (412, 915) and not a.ek_yok else ['light']):
                # bypass_csp yalnız --eski-kilit'in stil eklemesi için; sitenin CSP'si sınanan davranışı etkilemez
                ctx = tarayici.new_context(viewport={'width': w, 'height': h}, device_scale_factor=a.dpr, is_mobile=True, has_touch=True,
                                           color_scheme=tema, bypass_csp=a.eski_kilit)
                pg = ctx.new_page()
                sn = Sinama(pg, ctx.new_cdp_session(pg))
                for yol in (sayfalar if tema == 'light' else ['/araclar/kidem-tazminati-hesaplama']):
                    for konum in (konumlar if tema == 'light' else ['orta']):
                        git(sn, base + yol, a.eski_kilit)
                        konuma_git(sn, konum)
                        e = f'{w}x{h}{" koyu" if tema == "dark" else ""} {yol} [{konum}, y={round(sn.durum()["y"])}]'
                        gor = None
                        if a.goruntu and (w, h) == (412, 915) and yol == '/araclar/kidem-tazminati-hesaplama' and konum == 'orta':
                            gor = os.path.join(a.goruntu, f'menu-{w}{"-koyu" if tema == "dark" else ""}.png')
                        temel(sn, so, e, konum, gor)
                if tema == 'light' and not a.ek_yok:
                    ek_senaryolar(sn, so, base, w, h, a.eski_kilit, a.goruntu)
                ctx.close()
            print(f'{w}x{h}: bitti ({len(so.sorunlar)} sorun şimdiye kadar)', flush=True)
        tarayici.close()
    print(f'SONUÇ: {so.say} denetim, ' + ('TEMİZ' if not so.sorunlar else f'{len(so.sorunlar)} SORUN'))
    return 1 if so.sorunlar else 0


if __name__ == '__main__':
    sys.exit(main())
