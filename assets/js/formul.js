/* Güvenli hesap formülü dili — istemci yorumlayıcısı (app/core/formul/*.php ile birebir aynı semantik).
   eval ve Function kurucusu kullanılmaz, dinamik özellik çağrısı yok; yalnız beyaz listedeki AST düğümleri ve işlevler değerlendirilir.
   Ortak test vektörleri: dev/tests/formul-vektorler.json (PHP ve node ile aynı sonuç; dev/tests/formul.php denetler).
   Araç sayfası: <script type="application/json" id="formul-tanim">{"arac":…,"tanim":…}</script> → Formul.arac(modul).
   Yönetim: assets/js/admin-formul.js anlık sözdizimi denetimi için Formul.ayristir / Formul.derle kullanır. */
(() => {
  'use strict';
  const MAKS_UZUNLUK = 2000, MAKS_OGE = 500, MAKS_DERINLIK = 30, SAYI_SINIRI = 1e18, MAKS_ISLEM = 20000;
  const HARF = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyzÇĞİÖŞÜçğıöşüÂâÎîÛû_';
  const ISLEVLER = {
    eger: [3, 3], min: [1, 20], max: [1, 20], yuvarla: [1, 2], asagi: [1, 2], yukari: [1, 2],
    mutlak: [1, 1], isaret: [1, 1], kok: [1, 1], dilim: [2, 2], dilim_marjinal: [2, 2],
    tablo_bul: [2, 3], tablo_tarih: [2, 3], gun_farki: [2, 2], yili: [1, 1], ayi: [1, 1], gunu: [1, 1],
    kurus: [1, 1], yuvarla_tam: [1, 2],
    // Dalga 3a ekleri (docs/panel/formul-dil-ekleri.md)
    ay_ekle: [2, 2], ay_farki: [2, 2], gun_ekle: [2, 2], tarih: [3, 3], ay_sonu: [1, 1], haftanin_gunu: [1, 1],
    us: [2, 2], bos: [0, 0], bos_mu: [1, 1], tablo_bul_alt: [2, 3], tablo_tam: [2, 4],
    satir: [0, 0], onceki: [2, 2], hucre: [3, 3], satir_sayisi: [1, 1], topla: [2, 2], son: [2, 3],
    en_buyuk_satir: [2, 2], en_kucuk_satir: [2, 2], ilk_satir: [2, 2], sirala: [2, 3], grupla: [2, 20],
    ikili_ara: [3, 13], kok_bul: [4, 14], bugunku_deger: [3, 3],
  };
  // Bağımsız değişkeni değer değil AD olan işlevler (Ayristirici::AD_ARGUMAN)
  const AD_ARGUMAN = { onceki: 0, ikili_ara: 2, kok_bul: 3 };
  const MAKS_ISLEM_DONGU = 500000, MAKS_PLAN_SATIR = 10000, MAKS_HUCRE = 300000, IKILI_SINIR = 4503599627370496, MAKS_LISTE = 5000;
  // üs() maliyeti (işlem birimi) ve süre bekçisi (ms) — Degerlendirici::US_MALIYET / SURE_SINIRI
  const US_MALIYET = 150, SURE_SINIRI_MS = 500, TARIH_MALIYET = 5;
  const TARIH_ISLEV = { ay_ekle: 1, ay_farki: 1, gun_ekle: 1, tarih: 1, ay_sonu: 1, haftanin_gunu: 1 };
  const simdi = () => (typeof performance !== 'undefined' && performance.now ? performance.now() : Date.now());
  const GUC = { veya: 1, ve: 2, '=': 4, '<>': 4, '<': 4, '>': 4, '<=': 4, '>=': 4, '+': 5, '-': 5, '*': 6, '/': 6, '^': 8 };
  const KARS = { '=': 1, '<>': 1, '<': 1, '>': 1, '<=': 1, '>=': 1 };
  const ON = [1, 10, 100, 1000, 10000, 100000, 1000000, 10000000, 100000000, 1000000000, 10000000000];
  const AYRILMIS = ['ve', 'veya', 'degil', 'dogru', 'yanlis', 'param', 'tablo'];
  const AD_DESEN = /^[A-Za-zÇĞİÖŞÜçğıöşüÂâÎîÛû][A-Za-z0-9_ÇĞİÖŞÜçğıöşüÂâÎîÛû]{0,39}$/u;
  const KATLA = { 'ç': 'c', 'ğ': 'g', 'ı': 'i', 'ö': 'o', 'ş': 's', 'ü': 'u', 'Ç': 'c', 'Ğ': 'g', 'İ': 'i', 'Ö': 'o', 'Ş': 's', 'Ü': 'u', 'â': 'a', 'Â': 'a', 'î': 'i', 'Î': 'i', 'û': 'u', 'Û': 'u' };

  class Hata extends Error {}
  // Kayıt (sonucu olmayan işlev çağrısı: alanlar) ve plan (sutunlar + satirlar) değerleri — PHP Kayit / Plan ile aynı JSON biçimi
  class Kayit { constructor(alanlar) { this.alanlar = alanlar; } }
  class Plan { constructor(sutunlar, satirlar) { this.sutunlar = sutunlar; this.satirlar = satirlar; } }
  // alan: doğrulamanın isteğe bağlı "alan" anahtarı (hatalı form alanı); araç betikleri işaretlemeyi buna göre yapar
  class DogrulamaHatasi extends Error { constructor(m, alan) { super(m); this.alan = alan == null ? null : alan; } }

  const katla = (s) => Array.from(s).map((c) => KATLA[c] || c).join('').replace(/[A-Z]/g, (c) => c.toLowerCase());
  const harf = (c) => c !== '' && c !== undefined && HARF.includes(c);
  const rakam = (c) => c !== undefined && c.length === 1 && c >= '0' && c <= '9';
  const hata = (p, m) => new Hata('Konum ' + p + ': ' + m);
  const has = (o, k) => Object.prototype.hasOwnProperty.call(o, k);

  // --- Sözcük çözümleyici
  const belirtecler = (metin) => {
    // Bellek koruması: karakterlere bölmeden önce uzunluk (PHP: bayt; mesaj aynı)
    if (String(metin).length > MAKS_UZUNLUK * 4) throw new Hata('Formül çok uzun (en çok ' + MAKS_UZUNLUK + ' karakter).');
    const c = Array.from(String(metin)), n = c.length;
    if (n > MAKS_UZUNLUK) throw new Hata('Formül çok uzun (en çok ' + MAKS_UZUNLUK + ' karakter).');
    const out = [];
    const at = (k) => (k < n ? c[k] : '');
    let i = 0;
    while (i < n) {
      const ch = c[i], p = i + 1;
      if (ch === ' ' || ch === '\t' || ch === '\n' || ch === '\r') { i++; continue; }
      if (out.length >= MAKS_OGE) throw new Hata('Formül çok uzun (en çok ' + MAKS_OGE + ' öğe).');
      if (rakam(ch)) {
        let s = '';
        while (rakam(at(i))) s += c[i++];
        if ((at(i) === ',' || at(i) === '.') && rakam(at(i + 1))) { s += '.'; i++; while (rakam(at(i))) s += c[i++]; }
        if ((at(i) === 'e' || at(i) === 'E') && (rakam(at(i + 1)) || ((at(i + 1) === '+' || at(i + 1) === '-') && rakam(at(i + 2))))) {
          s += 'e'; i++;
          if (at(i) === '+' || at(i) === '-') s += c[i++];
          while (rakam(at(i))) s += c[i++];
        }
        if (harf(at(i)) || rakam(at(i))) throw hata(p, 'Geçersiz sayı.');
        if (s.length > 40) throw hata(p, 'Sayı çok uzun.');
        const v = Number(s);
        if (!Number.isFinite(v) || Math.abs(v) > SAYI_SINIRI) throw hata(p, 'Sayı çok büyük.');
        out.push({ t: 'sayi', v, r: c.slice(p - 1, i).join(''), p });
        continue;
      }
      if (harf(ch)) {
        let s = '', len = 0;
        while (harf(at(i)) || rakam(at(i)) || (at(i) === '.' && harf(at(i + 1)))) { s += c[i++]; len++; }
        if (len > 64) throw hata(p, 'Ad çok uzun.');
        const k = katla(s);
        if (k === 've' || k === 'veya' || k === 'degil') out.push({ t: 'op', v: k, r: s, p });
        else if (k === 'dogru' || k === 'yanlis') out.push({ t: 'mantik', v: k === 'dogru', r: s, p });
        else out.push({ t: 'ad', v: s, r: s, p });
        continue;
      }
      if (ch === '"' || ch === "'") {
        let s = '', len = 0;
        i++;
        while (i < n && c[i] !== ch && c[i] !== '\n') { s += c[i++]; len++; }
        if (at(i) !== ch) throw hata(p, 'Kapanmamış metin.');
        i++;
        if (len > 200) throw hata(p, 'Metin çok uzun.');
        out.push({ t: 'metin', v: s, r: ch + s + ch, p });
        continue;
      }
      const iki = ch + at(i + 1);
      if (['<=', '>=', '<>', '==', '!='].includes(iki)) {
        out.push({ t: 'op', v: iki === '==' ? '=' : (iki === '!=' ? '<>' : iki), r: iki, p });
        i += 2; continue;
      }
      const tek = { '+': '+', '-': '-', '−': '-', '*': '*', '×': '*', '/': '/', '÷': '/', '^': '^', '=': '=', '<': '<', '>': '>' };
      if (has(tek, ch)) { out.push({ t: 'op', v: tek[ch], r: ch, p }); i++; continue; }
      if (ch === '(' || ch === ')' || ch === ';') { out.push({ t: ch, v: ch, r: ch, p }); i++; continue; }
      if (ch === ',') throw hata(p, "Beklenmeyen karakter ','. Bağımsız değişkenleri ';' ile ayırın.");
      throw hata(p, "Beklenmeyen karakter '" + ch + "'.");
    }
    out.push({ t: 'son', v: null, r: 'formül sonu', p: n + 1 });
    return out;
  };

  // --- Pratt ayrıştırıcı
  const ayristir = (metin, kullanici) => {
    const oge = belirtecler(metin);
    const kul = kullanici && typeof kullanici === 'object' ? kullanici : {};
    let i = 0;
    const cagri = (t, derinlik) => {
      const ad = katla(t.v);
      const kulMu = !has(ISLEVLER, ad) && has(kul, t.v);
      if (!has(ISLEVLER, ad) && !kulMu) throw hata(t.p, "Bilinmeyen işlev '" + t.v + "'.");
      i++;
      const args = [];
      if (oge[i].t === ')') i++;
      else {
        for (;;) {
          args.push(ifade(0, derinlik + 1));
          const k = oge[i];
          if (k.t === ';') { i++; continue; }
          if (k.t === ')') { i++; break; }
          throw hata(k.p, "';' ya da ')' bekleniyordu.");
        }
      }
      const [en, cok] = kulMu ? [kul[t.v], kul[t.v]] : ISLEVLER[ad];
      if (args.length < en || args.length > cok) throw hata(t.p, "'" + t.v + "' işlevi " + (en === cok ? String(en) : en + '–' + cok) + ' bağımsız değişken alır.');
      if (kulMu) return { k: 'f', f: t.v, ad: t.v, a: args, p: t.p, u: true };
      if (has(AD_ARGUMAN, ad)) {
        const j = AD_ARGUMAN[ad], x = args[j];
        if (x.k !== 'v' || x.par || x.v.includes('.')) throw hata(x.p, "'" + t.v + "' işlevinin " + (j + 1) + '. bağımsız değişkeni bir ad olmalıdır.');
        args[j] = { k: 'r', v: x.v, p: x.p };
      }
      return { k: 'f', f: ad, ad: t.v, a: args, p: t.p };
    };
    const ifade = (min, derinlik) => {
      const t = oge[i];
      if (derinlik > MAKS_DERINLIK) throw hata(t.p, 'Formül çok derin iç içe (en çok ' + MAKS_DERINLIK + ' düzey).');
      i++;
      let sol;
      switch (t.t) {
        case 'sayi': sol = { k: 'n', v: t.v, p: t.p }; break;
        case 'metin': sol = { k: 's', v: t.v, p: t.p }; break;
        case 'mantik': sol = { k: 'b', v: t.v, p: t.p }; break;
        case 'ad': sol = oge[i].t === '(' ? cagri(t, derinlik) : { k: 'v', v: t.v, p: t.p }; break;
        case '(': {
          sol = ifade(0, derinlik + 1);
          const k = oge[i];
          if (k.t !== ')') throw hata(k.p, "')' bekleniyordu.");
          i++;
          sol.par = true;
          break;
        }
        case 'op':
          if (t.v === '-' || t.v === '+') { sol = { k: 'u', o: t.v, a: ifade(7, derinlik + 1), p: t.p }; break; }
          if (t.v === 'degil') { sol = { k: 'u', o: 'degil', a: ifade(3, derinlik + 1), p: t.p }; break; }
          throw hata(t.p, "Beklenmeyen '" + t.r + "'.");
        case 'son': throw hata(t.p, 'İfade beklenirken formül bitti.');
        default: throw hata(t.p, "Beklenmeyen '" + t.r + "'.");
      }
      for (;;) {
        const o = oge[i];
        if (o.t !== 'op' || !has(GUC, o.v)) break;
        const g = GUC[o.v];
        if (g <= min) break;
        if (has(KARS, o.v) && sol.k === 'i' && has(KARS, sol.o) && !sol.par) throw hata(o.p, "Karşılaştırmalar zincirlenemez; 've' ile birleştirin.");
        i++;
        const sag = ifade(o.v === '^' ? g - 1 : g, derinlik + 1);
        sol = { k: 'i', o: o.v, a: sol, b: sag, p: o.p };
      }
      return sol;
    };
    const d = ifade(0, 1);
    if (oge[i].t !== 'son') throw hata(oge[i].p, "Beklenmeyen '" + oge[i].r + "'.");
    return d;
  };

  const adlar = (d) => {
    const out = [];
    const gez = (x) => {
      if (x.k === 'v') out.push([x.v, x.p]);
      if (x.k === 'f') x.a.forEach(gez); else if (x.a) gez(x.a);
      if (x.k === 'i') gez(x.b);
    };
    gez(d);
    return out;
  };
  // AST'deki işlev çağrıları (Ayristirici::cagrilar)
  const cagrilar = (d) => {
    const out = [];
    const gez = (x) => {
      if (x.k === 'f') { out.push(x); x.a.forEach(gez); return; }
      if (x.a && typeof x.a === 'object') gez(x.a);
      if (x.b && typeof x.b === 'object') gez(x.b);
    };
    gez(d);
    return out;
  };

  // --- Değerlendirici
  const tur = (v) => (typeof v === 'number' ? 'sayı' : typeof v === 'string' ? 'metin' : typeof v === 'boolean' ? 'mantıksal' : Array.isArray(v) ? 'tablo'
    : v instanceof Plan ? 'plan' : v instanceof Kayit ? 'kayıt' : 'boş');
  const chk = (x, p) => {
    if (!Number.isFinite(x) || Math.abs(x) > SAYI_SINIRI) throw hata(p, 'Sayı çok büyük ya da tanımsız.');
    return x === 0 ? 0 : x;
  };
  const sayi = (v, p) => { if (typeof v !== 'number') throw hata(p, 'Sayı bekleniyordu, ' + tur(v) + ' geldi.'); return v; };
  const mantik = (v, p) => { if (typeof v !== 'boolean') throw hata(p, 'Doğru/yanlış değer bekleniyordu, ' + tur(v) + ' geldi.'); return v; };
  const metin = (v, p) => { if (typeof v !== 'string') throw hata(p, 'Metin bekleniyordu, ' + tur(v) + ' geldi.'); return v; };
  const tablo = (v, p) => { if (!Array.isArray(v)) throw hata(p, 'Tablo bekleniyordu, ' + tur(v) + ' geldi.'); return v; };
  const tabloHazirla = (t) => {
    if (!Array.isArray(t) || t.length === 0 || t.length > 500) return null;
    const out = [];
    for (const r of t) {
      if (!Array.isArray(r) || r.length === 0 || r.length > 10) return null;
      const row = [];
      for (const h of r) {
        if (typeof h === 'number') { if (!Number.isFinite(h) || Math.abs(h) > SAYI_SINIRI) return null; }
        else if (h !== null && (typeof h !== 'string' || Array.from(h).length > 200)) return null;
        row.push(h);
      }
      out.push(row);
    }
    return out;
  };
  const paramDeger = (raw, ad, p) => {
    if (typeof raw === 'number') return chk(raw, p);
    if (Array.isArray(raw)) { const t = tabloHazirla(raw); if (!t) throw hata(p, "Parametre '" + ad + "' geçersiz tablo."); return t; }
    const s = typeof raw === 'string' ? raw.trim() : '';
    if (s === '') throw hata(p, "Parametre bulunamadı: '" + ad + "'.");
    if (s[0] === '[') {
      let j = null; try { j = JSON.parse(s); } catch (_) { j = null; }
      const t = tabloHazirla(j); if (!t) throw hata(p, "Parametre '" + ad + "' geçersiz tablo."); return t;
    }
    if (/^-?\d{1,18}([.,]\d{1,12})?$/.test(s)) return chk(Number(s.replace(',', '.')), p);
    if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return s;
    throw hata(p, "Parametre '" + ad + "' sayı değil.");
  };
  const gunNo = (v, p) => {
    const m = typeof v === 'string' ? /^(\d{4})-(\d{2})-(\d{2})$/.exec(v) : null;
    if (!m) throw hata(p, 'Geçersiz tarih (YYYY-AA-GG bekleniyordu).');
    let y = +m[1]; const mo = +m[2], d = +m[3];
    const art = (y % 4 === 0 && y % 100 !== 0) || y % 400 === 0;
    const ayGun = [31, art ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    if (y < 1900 || y > 2200 || mo < 1 || mo > 12 || d < 1 || d > ayGun[mo - 1]) throw hata(p, 'Geçersiz tarih (YYYY-AA-GG bekleniyordu).');
    y -= mo <= 2 ? 1 : 0;
    const era = Math.trunc(y / 400), yoe = y - era * 400;
    const doy = Math.trunc((153 * (mo + (mo > 2 ? -3 : 9)) + 2) / 5) + d - 1;
    const doe = yoe * 365 + Math.trunc(yoe / 4) - Math.trunc(yoe / 100) + doy;
    return era * 146097 + doe - 719468;
  };
  // Kod noktası sırası (PHP strcmp'in UTF-8 bayt sırasıyla aynı; UTF-16 birim sırası değil)
  // PHP 8.3 round(value, places) (PHP_ROUND_HALF_UP) birebir kopyası — php-src ext/standard/math.c _php_math_round:
  // 15 anlamlı basamağa ön yuvarlama (precision_places = 14 − floor(log10|x|)), sonra sıfırdan uzağa yarım yuvarlama.
  // 10^n PHP'deki php_intpow10/pow gibi doğru yuvarlanmış sabit (Number('1eN')). 6,2 milyon değerde PHP ile aynı (dev/tests/formul.php).
  const p10 = (p) => Number('1e' + p);
  const yarim = (v) => (v >= 0 ? Math.floor(v + 0.5) : Math.ceil(v - 0.5));
  // php_intlog10abs: 1e-8…1e22 arasında sabit tabloyla 5 adımlı ikili arama (log10 yuvarlamasından bağımsız), dışında floor(log10)
  const LOG_TABLO = [1e-8, 1e-7, 1e-6, 1e-5, 1e-4, 1e-3, 1e-2, 1e-1, 1e0, 1e1, 1e2, 1e3, 1e4, 1e5, 1e6, 1e7,
    1e8, 1e9, 1e10, 1e11, 1e12, 1e13, 1e14, 1e15, 1e16, 1e17, 1e18, 1e19, 1e20, 1e21, 1e22];
  const intlog10abs = (v) => {
    v = Math.abs(v);
    if (v < 1e-8 || v > 1e22) return Math.floor(Math.log10(v));
    let r = 15;
    r += v < LOG_TABLO[r] ? -8 : 8;
    r += v < LOG_TABLO[r] ? -4 : 4;
    r += v < LOG_TABLO[r] ? -2 : 2;
    r += v < LOG_TABLO[r] ? -1 : 1;
    if (v < LOG_TABLO[r]) r -= 1;
    return r - 8;
  };
  const phpRound = (value, places) => {
    if (!Number.isFinite(value) || value === 0) return value;
    const kesinlik = 14 - intlog10abs(value);
    const f1 = p10(Math.abs(places));
    let tmp;
    if (kesinlik > places && kesinlik - 15 < places) {
      tmp = yarim(kesinlik >= 0 ? value * p10(kesinlik) : value / p10(-kesinlik));
      tmp = tmp / p10(Math.abs(places - kesinlik));
    } else {
      tmp = places >= 0 ? value * f1 : value / f1;
      if (Math.abs(tmp) >= 1e15) return value;
    }
    tmp = yarim(tmp);
    return places > 0 ? tmp / f1 : tmp * f1;
  };
  // App\Core\Num::round2: round(n ± 1e-9, 2)
  const round2 = (n) => phpRound(n + (n >= 0 ? 1e-9 : -1e-9), 2);
  // Kopyasız: kod noktası kod noktası ilerler (vekil çift 2 birim); ortak önek eşitse kısa olan önce — Array.from sürümüyle aynı sıra
  const VEKIL = /[\uD800-\uDFFF]/;
  const strcmp = (a, b) => {
    // Vekil (surrogate) yoksa UTF-16 birim sırası = kod noktası sırası: yerleşik karşılaştırma (hızlı yol)
    if (!VEKIL.test(a) && !VEKIL.test(b)) return a < b ? -1 : (a > b ? 1 : 0);
    let i = 0, j = 0;
    while (i < a.length && j < b.length) {
      const p = a.codePointAt(i), q = b.codePointAt(j);
      if (p !== q) return p < q ? -1 : 1;
      i += p > 0xFFFF ? 2 : 1;
      j += q > 0xFFFF ? 2 : 1;
    }
    return i >= a.length && j >= b.length ? 0 : (i >= a.length ? -1 : 1);
  };

  // --- Gerçel üs: app/core/formul/Us.php ile BİREBİR (yalnız + − × ÷; çift-çift ln/exp; tek yuvarlama). Math.pow kullanılmaz.
  const US_LN2 = [0.6931471805599453, 2.3190468138462996e-17];
  const US_ATANH = [[1.0, 0.0], [0.3333333333333333, 1.850371707708594e-17], [0.2, -1.1102230246251566e-17],
    [0.14285714285714285, 7.93016446160826e-18], [0.1111111111111111, 6.1679056923619804e-18], [0.09090909090909091, -2.523234146875356e-18],
    [0.07692307692307693, -4.270088556250602e-18], [0.06666666666666667, 9.251858538542971e-19], [0.058823529411764705, 8.163404592832033e-19],
    [0.05263157894736842, 2.921639538487254e-18], [0.047619047619047616, 2.64338815386942e-18], [0.043478260869565216, 1.206764157201257e-18],
    [0.04, -8.326672684688674e-19], [0.037037037037037035, 2.05596856412066e-18], [0.034482758620689655, 4.785444071660157e-19],
    [0.03225806451612903, 8.953411488912552e-19], [0.030303030303030304, -8.410780489584519e-19], [0.02857142857142857, 8.921435019309293e-19],
    [0.02702702702702703, -1.50030138462859e-18], [0.02564102564102564, 8.896017825522087e-19], [0.024390243902439025, -8.46206573647223e-19],
    [0.023255813953488372, 3.2273925134452225e-19], [0.022222222222222223, -8.480870326997723e-19], [0.02127659574468085, 5.167261417803255e-19]];
  const US_FAKT = [[1.0, 0.0], [1.0, 0.0], [0.5, 0.0], [0.16666666666666666, 9.25185853854297e-18], [0.041666666666666664, 2.3129646346357427e-18],
    [0.008333333333333333, 1.1564823173178714e-19], [0.001388888888888889, -5.300543954373577e-20], [0.0001984126984126984, 1.7209558293420705e-22],
    [2.48015873015873e-05, 2.1511947866775882e-23], [2.7557319223985893e-06, -1.858393274046472e-22], [2.755731922398589e-07, 2.3767714622250297e-23]];
  const ddTs = (a, b) => { const s = a + b, bb = s - a; return [s, (a - (s - bb)) + (b - bb)]; };
  const ddQts = (a, b) => { const s = a + b; return [s, b - (s - a)]; };
  const ddTp = (a, b) => {
    const p = a * b;
    let t = 134217729.0 * a; const ah = t - (t - a), al = a - ah;
    t = 134217729.0 * b; const bh = t - (t - b), bl = b - bh;
    return [p, ((ah * bh - p) + ah * bl + al * bh) + al * bl];
  };
  const ddAdd = (a, b) => {
    let [s, e] = ddTs(a[0], b[0]); const [t, f] = ddTs(a[1], b[1]);
    e = e + t; [s, e] = ddQts(s, e); e = e + f; return ddQts(s, e);
  };
  const ddMul = (a, b) => { let [p, e] = ddTp(a[0], b[0]); e = e + (a[0] * b[1] + a[1] * b[0]); return ddQts(p, e); };
  const ddMulD = (a, d) => { let [p, e] = ddTp(a[0], d); e = e + a[1] * d; return ddQts(p, e); };
  const ddNeg = (a) => [-a[0], -a[1]];
  const ddDiv = (a, b) => {
    const q1 = a[0] / b[0];
    let r = ddAdd(a, ddNeg(ddMulD(b, q1)));
    const q2 = r[0] / b[0];
    r = ddAdd(r, ddNeg(ddMulD(b, q2)));
    const q3 = r[0] / b[0];
    return ddAdd(ddQts(q1, q2), [q3, 0.0]);
  };
  const usBuf = new DataView(new ArrayBuffer(8));
  const usIki = (k) => {
    if (k < -1022) return usIki(k + 600) * usIki(-600);
    if (k > 1023) return Infinity;
    usBuf.setUint32(0, (k + 1023) * 1048576); usBuf.setUint32(4, 0);
    return usBuf.getFloat64(0);
  };
  const usLn = (x) => {
    usBuf.setFloat64(0, x);
    let ex = (usBuf.getUint32(0) >>> 20) & 0x7FF, duz = 0;
    if (ex === 0) { x *= 18014398509481984.0; usBuf.setFloat64(0, x); ex = (usBuf.getUint32(0) >>> 20) & 0x7FF; duz = -54; }
    usBuf.setUint32(0, (usBuf.getUint32(0) & 0xFFFFF) + 0x3FF00000);
    let m = usBuf.getFloat64(0), e = ex - 1023 + duz;
    if (m > 1.4142135623730951) { m = m / 2; e++; }
    const s = ddDiv([m - 1.0, 0.0], ddTs(m, 1.0)), s2 = ddMul(s, s);
    let t = US_ATANH[23];
    for (let k = 22; k >= 0; k--) t = ddAdd(ddMul(t, s2), US_ATANH[k]);
    const lnm = ddMul([2 * s[0], 2 * s[1]], t);
    return ddAdd(ddMulD(US_LN2, e), lnm);
  };
  const usExp = (t) => {
    if (t[0] > 710.0) return Infinity;
    if (t[0] < -746.0) return 0.0;
    const k = Math.floor(t[0] * 1.4426950408889634 + 0.5);
    let r = ddAdd(t, ddNeg(ddMulD(US_LN2, k)));
    r = [r[0] / 1024, r[1] / 1024];
    let q = US_FAKT[10];
    for (let n = 9; n >= 1; n--) q = ddAdd(ddMul(q, r), US_FAKT[n]);
    let p = ddMul(q, r);
    for (let i = 0; i < 10; i++) p = ddAdd([2 * p[0], 2 * p[1]], ddMul(p, p));
    const s = ddAdd([1.0, 0.0], p);
    return k > 1023 ? (s[0] * 2.0) * usIki(k - 1) : s[0] * usIki(k);
  };
  // Tam sayı üs (1–62) ve kısa mantis: tam sonuç (BigInt → Number en yakın çifte yuvarlar; PHP (float) int ile aynı)
  const usTam = (x, y) => {
    if (y < 1 || y > 62 || y !== Math.floor(y)) return null;
    usBuf.setFloat64(0, x);
    const hi = usBuf.getUint32(0), lo = usBuf.getUint32(4), ex = (hi >>> 20) & 0x7FF;
    if (ex === 0) return null;
    let m = ((hi & 0xFFFFF) + 0x100000) * 4294967296 + lo, e = ex - 1075;
    while (m % 2 === 0) { m = m / 2; e++; }
    let bit = 0;
    for (let t = m; t >= 1; t = Math.floor(t / 2)) bit++;
    if (bit * y > 62) return null;
    let p = BigInt(1);
    const bm = BigInt(m);
    for (let i = 0; i < y; i++) p *= bm;
    const k = e * y;
    return k > 1023 ? Infinity : Number(p) * usIki(k);
  };
  const us = (x, y) => {
    if (Number.isNaN(x) || Number.isNaN(y)) return NaN;
    if (y === 0 || x === 1) return 1;
    if (x === 0) return y > 0 ? 0 : Infinity;
    if (!Number.isFinite(x) || !Number.isFinite(y)) return Math.pow(x, y);
    let neg = false;
    if (x < 0) {
      if (y !== Math.floor(y)) return NaN;
      const ay = Math.abs(y);
      neg = ay < 9007199254740992 && Math.floor(ay / 2) * 2 !== ay;
      x = -x;
    }
    const t = usTam(x, y), r = t !== null ? t : usExp(ddMulD(usLn(x), y));
    return neg ? -r : r;
  };

  // --- Dalga 3a tarih yardımcıları (Degerlendirici.php ile aynı tam sayı aritmetiği)
  const ayGun = (y, m) => { const art = (y % 4 === 0 && y % 100 !== 0) || y % 400 === 0; return [31, art ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][m - 1]; };
  const gunSayisi = (y, mo, d) => {
    y -= mo <= 2 ? 1 : 0;
    const era = Math.floor(y / 400), yoe = y - era * 400;
    const doy = Math.floor((153 * (mo + (mo > 2 ? -3 : 9)) + 2) / 5) + d - 1;
    const doe = yoe * 365 + Math.floor(yoe / 4) - Math.floor(yoe / 100) + doy;
    return era * 146097 + doe - 719468;
  };
  const iki = (n) => String(n).padStart(2, '0');
  const tarihYaz = (y, m, d) => String(y).padStart(4, '0') + '-' + iki(m) + '-' + iki(d);
  const tarihMetni = (n, p) => {
    const z = n + 719468, era = Math.floor(z / 146097), doe = z - era * 146097;
    const yoe = Math.floor((doe - Math.floor(doe / 1460) + Math.floor(doe / 36524) - Math.floor(doe / 146096)) / 365);
    let y = yoe + era * 400;
    const doy = doe - (365 * yoe + Math.floor(yoe / 4) - Math.floor(yoe / 100));
    const mp = Math.floor((5 * doy + 2) / 153), d = doy - Math.floor((153 * mp + 2) / 5) + 1, m = mp < 10 ? mp + 3 : mp - 9;
    y += m <= 2 ? 1 : 0;
    if (y < 1900 || y > 2200) throw hata(p, 'Geçersiz tarih (YYYY-AA-GG bekleniyordu).');
    return tarihYaz(y, m, d);
  };
  const ayEkle = (t, n, p) => {
    const y = Number(t.slice(0, 4)), m = Number(t.slice(5, 7)), g = Number(t.slice(8, 10));
    const tm = y * 12 + m - 1 + n, ny = Math.floor(tm / 12), nm = tm - ny * 12 + 1;
    if (ny < 1900 || ny > 2200) throw hata(p, 'Geçersiz tarih (YYYY-AA-GG bekleniyordu).');
    return tarihYaz(ny, nm, Math.min(g, ayGun(ny, nm)));
  };
  // Kopyasız satır erişimi (plan satırları ad → değer, tablo satırları konumlu)
  const satirlarAl = (x) => (x instanceof Plan ? x.satirlar : x);
  const hucreXJ = (x, r, j) => {
    if (x instanceof Plan) return j < x.sutunlar.length ? r[x.sutunlar[j]] : null;
    return j < r.length && r[j] !== undefined ? r[j] : null;
  };
  const dizinAnahtar = (v) => (typeof v === 'number' ? 'n' + String(v === 0 ? 0 : v) : typeof v === 'string' ? 's' + v : null);
  const siralamaMaliyeti = (n) => { let k = 0; for (let q = 1; q < n; q *= 2) k++; return n * Math.max(1, k); };
  const tabloPlan = (v, p) => { if (!Array.isArray(v) && !(v instanceof Plan)) throw hata(p, 'Tablo ya da plan bekleniyordu, ' + tur(v) + ' geldi.'); return v; };
  const planBekle = (v, p) => { if (!(v instanceof Plan)) throw hata(p, 'Plan bekleniyordu, ' + tur(v) + ' geldi.'); return v; };
  const sutun = (x, s, p) => {
    if (x instanceof Plan && typeof s === 'string') {
      const i = x.sutunlar.indexOf(s);
      if (i < 0) throw hata(p, "Planda '" + s + "' sütunu yok.");
      return i;
    }
    const sv = sayi(s, p);
    if (sv !== Math.floor(sv) || sv < 1 || sv > 10) throw hata(p, 'Sütun numarası 1 ile 10 arasında bir tam sayı olmalıdır.');
    return sv - 1;
  };
  const hucreAl = (r, j) => (j < r.length && r[j] !== undefined ? r[j] : null);
  const karsilastir = (u, v) => { const c = typeof u === 'string' ? strcmp(u, v) : (u < v ? -1 : (u > v ? 1 : 0)); return c < 0 ? -1 : (c > 0 ? 1 : 0); };
  const sar = (e, on) => { if (e instanceof Hata) { const h = new Hata(on + e.message); if (e.sure) h.sure = true; if (e.sinir) h.sinir = true; return h; } return e; };

  class Degerlendirici {
    constructor(degiskenler, tablolar, param) {
      this.degiskenler = degiskenler; this.tablolar = tablolar; this.param = param; this.islem = 0; this.po = Object.create(null);
      this.butce = MAKS_ISLEM; this.hucre = 0; this.girdiDegerleri = Object.create(null); this.islevler = Object.create(null); this.baglam = null;
      // Yerel kapsam çerçeveleri (plan satırı, işlev çağrısı) — kopyasız; PHP $yigin ile aynı
      this.yigin = []; this.bas = simdi(); this.sureSiniri = SURE_SINIRI_MS; this.sonDenetim = 0;
      this.dizinPlan = new WeakMap(); this.dizinAd = Object.create(null);
    }

    // tablo_tam dizini (Degerlendirici::dizin ile aynı sayım): ilk sütun anahtarı → ilk satır sırası
    dizin(tv, dugum) {
      const ad = dugum.k === 'v' && (dugum.v.startsWith('tablo.') || dugum.v.startsWith('param.')) ? dugum.v : null;
      if (tv instanceof Plan) { if (this.dizinPlan.has(tv)) return this.dizinPlan.get(tv); } else if (ad !== null && has(this.dizinAd, ad)) return this.dizinAd[ad];
      const dz = new Map();
      satirlarAl(tv).forEach((r, i) => {
        this.islem++;
        const k = dizinAnahtar(hucreXJ(tv, r, 0));
        if (k !== null && !dz.has(k)) dz.set(k, i);
      });
      if (tv instanceof Plan) this.dizinPlan.set(tv, dz); else if (ad !== null) this.dizinAd[ad] = dz;
      return dz;
    }

    var(ad) { return this.yigin.some((c) => has(c, ad)) || has(this.degiskenler, ad); }

    hucreSay(n, p) { this.hucre += n; if (this.hucre > MAKS_HUCRE) { const e = hata(p, 'Plan çok büyük (en çok ' + MAKS_HUCRE + ' hücre).'); e.sinir = true; throw e; } }

    // Girdiler kopyalanır: ana adımlar degiskenler'e yazılır, işlevler yalnız girdileri görür (PHP'de dizi değer kopyası)
    ortam(islevler, girdiler) { this.islevler = islevler; this.girdiDegerleri = Object.assign(Object.create(null), girdiler); }

    deger(d) {
      if (++this.islem > this.butce) { const e = hata(d.p, 'İşlem sınırı aşıldı.'); e.sinir = true; throw e; }
      if (this.islem - this.sonDenetim >= 4096) {
        this.sonDenetim = this.islem;
        if (simdi() - this.bas > this.sureSiniri) { const e = hata(d.p, 'Süre sınırı aşıldı.'); e.sure = true; throw e; }
      }
      const p = d.p;
      switch (d.k) {
        case 'n': case 's': case 'b': return d.v;
        case 'v': return this.ad(d.v, p);
        case 'u': {
          if (d.o === 'degil') return !mantik(this.deger(d.a), d.a.p);
          const x = sayi(this.deger(d.a), d.a.p);
          return d.o === '-' ? chk(-x, p) : x;
        }
        case 'i': return this.ikili(d);
        case 'f': return this.islev(d);
        default: throw hata(p, 'Geçersiz düğüm.');
      }
    }

    ad(ad, p) {
      if (ad.startsWith('param.')) {
        const k = ad.slice(6);
        if (!/^[a-z0-9_]{1,64}$/.test(k)) throw hata(p, "Geçersiz parametre adı '" + ad + "'.");
        if (!has(this.po, k)) this.po[k] = paramDeger(this.param(k), k, p);
        return this.po[k];
      }
      if (ad.startsWith('tablo.')) {
        const k = ad.slice(6);
        if (!has(this.tablolar, k)) throw hata(p, "Tanımsız ad '" + ad + "'.");
        return this.tablolar[k];
      }
      for (let i = this.yigin.length - 1; i >= 0; i--) if (has(this.yigin[i], ad)) return this.yigin[i][ad];
      if (!has(this.degiskenler, ad)) {
        const n = ad.indexOf('.');
        if (n >= 0 && this.var(ad.slice(0, n))) {
          const on = ad.slice(0, n), k = this.ad(on, p);
          if (!(k instanceof Kayit)) throw hata(p, "'" + on + "' bir kayıt değil.");
          const alan = ad.slice(n + 1);
          if (!has(k.alanlar, alan)) throw hata(p, "Kayıtta '" + alan + "' alanı yok.");
          return k.alanlar[alan];
        }
        throw hata(p, "Tanımsız ad '" + ad + "'.");
      }
      return this.degiskenler[ad];
    }

    ikili(d) {
      const o = d.o, p = d.p;
      if (o === 've' || o === 'veya') {
        const a = mantik(this.deger(d.a), d.a.p);
        if (o === 've' ? !a : a) return a;
        return mantik(this.deger(d.b), d.b.p);
      }
      let a = this.deger(d.a), b = this.deger(d.b);
      if (has(KARS, o)) {
        const ta = tur(a), tb = tur(b);
        if (ta !== tb || ta === 'tablo' || ta === 'plan' || ta === 'kayıt') throw hata(p, 'Karşılaştırılan değerlerin türleri uygun değil (' + ta + ' ve ' + tb + ').');
        if (ta === 'mantıksal' && o !== '=' && o !== '<>') throw hata(p, 'Mantıksal değerler yalnız = ve <> ile karşılaştırılabilir.');
        if (ta === 'metin') { a = strcmp(a, b); b = 0; }
        switch (o) {
          case '=': return a === b;
          case '<>': return a !== b;
          case '<': return a < b;
          case '>': return a > b;
          case '<=': return a <= b;
          default: return a >= b;
        }
      }
      const x = sayi(a, d.a.p), y = sayi(b, d.b.p);
      switch (o) {
        case '+': return chk(x + y, p);
        case '-': return chk(x - y, p);
        case '*': return chk(x * y, p);
        case '/': if (y === 0) throw hata(p, 'Sıfıra bölme.'); return chk(x / y, p);
        case '^': {
          if (y !== Math.floor(y) || Math.abs(y) > 100) throw hata(p, 'Üs -100 ile 100 arasında bir tam sayı olmalıdır.');
          let r = 1;
          const n = Math.abs(y);
          for (let k = 0; k < n; k++) { r *= x; this.islem++; }
          if (y < 0) { if (r === 0) throw hata(p, 'Sıfıra bölme.'); r = 1 / r; }
          return chk(r, p);
        }
        default: throw hata(p, 'Geçersiz işleç.');
      }
    }

    basamak(d, i) {
      if (d.a.length <= i) return 0;
      const n = sayi(this.deger(d.a[i]), d.a[i].p);
      if (n !== Math.floor(n) || n < 0 || n > 10) throw hata(d.a[i].p, 'Basamak sayısı 0 ile 10 arasında bir tam sayı olmalıdır.');
      return n;
    }

    islev(d) {
      const f = d.f, p = d.p, a = d.a;
      if (d.u) {
        if (!has(this.islevler, f)) throw hata(p, "Bilinmeyen işlev '" + f + "'.");
        const fn = this.islevler[f], args = a.map((x) => this.deger(x));
        return this.islevCagir(f, fn, args, p);
      }
      const num = (i) => sayi(this.deger(a[i]), a[i].p);
      const tam = (i, sinir, ne) => {
        const x = num(i);
        if (x !== Math.floor(x) || Math.abs(x) > sinir) throw hata(a[i].p, ne + ' en çok ' + String(sinir) + ' olan bir tam sayı olmalıdır.'); // PHP: tam sayıysa SinirHatasi
        return x;
      };
      switch (f) {
        case 'eger': { const k = mantik(this.deger(a[0]), a[0].p); return this.deger(k ? a[1] : a[2]); }
        case 'min': case 'max': {
          let r = num(0);
          for (let i = 1; i < a.length; i++) { const x = num(i); if (f === 'min' ? x < r : x > r) r = x; }
          return r;
        }
        case 'yuvarla': {
          const x = num(0), P = ON[this.basamak(d, 1)];
          const r = Math.floor(Math.abs(x) * P + 0.5 + 1e-9) / P;
          return chk(x < 0 ? -r : r, p);
        }
        case 'kurus': return chk(round2(num(0)), p);
        case 'yuvarla_tam': { const x = num(0); return chk(phpRound(x, this.basamak(d, 1)), p); }
        case 'asagi': { const x = num(0), P = ON[this.basamak(d, 1)]; return chk(Math.floor(x * P) / P, p); }
        case 'yukari': { const x = num(0), P = ON[this.basamak(d, 1)]; return chk(Math.ceil(x * P) / P, p); }
        case 'mutlak': return chk(Math.abs(num(0)), p);
        case 'isaret': { const x = num(0); return x > 0 ? 1 : (x < 0 ? -1 : 0); }
        case 'kok': { const x = num(0); if (x < 0) throw hata(p, 'Negatif sayının karekökü alınamaz.'); return chk(Math.sqrt(x), p); }
        case 'dilim': case 'dilim_marjinal': {
          const m = num(0), t = tablo(this.deger(a[1]), a[1].p);
          return this.dilim(m, t, f === 'dilim_marjinal', a[1].p);
        }
        case 'tablo_bul': case 'tablo_tarih': {
          let x = this.deger(a[0]);
          const t = tablo(this.deger(a[1]), a[1].p);
          let s = 2;
          if (a.length > 2) {
            const sv = sayi(this.deger(a[2]), a[2].p);
            if (sv !== Math.floor(sv) || sv < 1 || sv > 10) throw hata(a[2].p, 'Sütun numarası 1 ile 10 arasında bir tam sayı olmalıdır.');
            s = sv;
          }
          let bulunan = null;
          if (f === 'tablo_bul') {
            x = sayi(x, a[0].p);
            for (const r of t) {
              this.islem++;
              if (typeof r[0] === 'string') throw hata(a[1].p, 'Tablonun ilk sütunu sayı (ya da son satırda boş) olmalıdır.');
              if (r[0] === null || x <= r[0]) { bulunan = r; break; }
            }
          } else {
            gunNo(x, a[0].p);
            for (const r of t) {
              this.islem++;
              if (typeof r[0] !== 'string') throw hata(a[1].p, 'Tablonun ilk sütunu tarih (YYYY-AA-GG) olmalıdır.');
              if (strcmp(r[0], x) <= 0) bulunan = r;
            }
          }
          if (bulunan === null) throw hata(p, f === 'tablo_bul' ? 'Tabloda değere uyan satır yok.' : 'Tabloda bu tarihte yürürlükte satır yok.');
          if (bulunan.length < s || bulunan[s - 1] === null) throw hata(p, 'Tabloda ' + s + '. sütun yok.');
          return bulunan[s - 1];
        }
        case 'gun_farki': return gunNo(this.deger(a[1]), a[1].p) - gunNo(this.deger(a[0]), a[0].p);
        case 'yili': case 'ayi': case 'gunu': {
          const t = this.deger(a[0]);
          gunNo(t, a[0].p);
          return Number(f === 'yili' ? t.slice(0, 4) : (f === 'ayi' ? t.slice(5, 7) : t.slice(8, 10)));
        }
        default: return this.islev3(f, d, p, a, num, tam);
      }
    }

    sutunDegerleri(x, s, p) {
      const j = sutun(x, s, p), out = [];
      for (const r of satirlarAl(x)) { this.islem++; out.push(hucreXJ(x, r, j)); }
      return out;
    }

    islev3(f, d, p, a, num, tam) {
      if (has(TARIH_ISLEV, f)) this.islem += TARIH_MALIYET;
      switch (f) {
        case 'ay_ekle': { const t = this.deger(a[0]); gunNo(t, a[0].p); return ayEkle(t, tam(1, 12000, 'Ay sayısı'), p); }
        case 'ay_farki': {
          const t1 = this.deger(a[0]); gunNo(t1, a[0].p);
          const t2 = this.deger(a[1]); const g2 = gunNo(t2, a[1].p);
          let n = (Number(t2.slice(0, 4)) - Number(t1.slice(0, 4))) * 12 + Number(t2.slice(5, 7)) - Number(t1.slice(5, 7));
          while (n > 0 && gunNo(ayEkle(t1, n, p), p) > g2) { this.islem++; n--; }
          return Math.max(0, n);
        }
        case 'gun_ekle': { const t = this.deger(a[0]); const g = gunNo(t, a[0].p); return tarihMetni(g + tam(1, 200000, 'Gün sayısı'), p); }
        case 'tarih': {
          const y = tam(0, 3000, 'Yıl'), m = tam(1, 12000, 'Ay'), g = tam(2, 200000, 'Gün');
          if (y < 1800 || y > 2300) throw hata(p, 'Geçersiz tarih (YYYY-AA-GG bekleniyordu).');
          const tm = y * 12 + m - 1, ny = Math.floor(tm / 12), nm = tm - ny * 12 + 1;
          if (ny < 1700 || ny > 2400) throw hata(p, 'Geçersiz tarih (YYYY-AA-GG bekleniyordu).');
          return tarihMetni(gunSayisi(ny, nm, 1) + g - 1, p);
        }
        case 'ay_sonu': {
          const t = this.deger(a[0]); gunNo(t, a[0].p);
          const y = Number(t.slice(0, 4)), m = Number(t.slice(5, 7));
          return tarihYaz(y, m, ayGun(y, m));
        }
        case 'haftanin_gunu': { const n = gunNo(this.deger(a[0]), a[0].p); return ((n + 3) % 7 + 7) % 7 + 1; }
        case 'us': {
          const x = num(0), y = num(1);
          this.islem += US_MALIYET;
          if (x === 0 && y < 0) throw hata(p, 'Sıfıra bölme.');
          if (x < 0 && y !== Math.floor(y)) throw hata(p, 'Negatif sayının tam sayı olmayan kuvveti alınamaz.');
          return chk(us(x, y), p);
        }
        case 'bos': return null;
        case 'bos_mu': return this.deger(a[0]) === null;
        case 'tablo_bul_alt': case 'tablo_tam': {
          let x = this.deger(a[0]);
          const tv = tabloPlan(this.deger(a[1]), a[1].p);
          const j = a.length > 2 ? sutun(tv, this.deger(a[2]), a[2].p) : 1;
          if (f === 'tablo_bul_alt') x = sayi(x, a[0].p);
          else if (typeof x !== 'number' && typeof x !== 'string') throw hata(a[0].p, 'Sayı ya da metin bekleniyordu, ' + tur(x) + ' geldi.');
          let bulunan = null;
          if (f === 'tablo_tam') {
            const dz = this.dizin(tv, a[1]);
            this.islem++;
            const i = dz.get(dizinAnahtar(x));
            bulunan = i === undefined ? null : satirlarAl(tv)[i];
          }
          for (const r of f === 'tablo_tam' ? [] : satirlarAl(tv)) {
            this.islem++;
            const ilk = hucreXJ(tv, r, 0);
            if (f === 'tablo_bul_alt') {
              if (ilk !== null && typeof ilk !== 'number') throw hata(a[1].p, 'Tablonun ilk sütunu sayı (ya da son satırda boş) olmalıdır.');
              if (ilk === null || x >= ilk) { bulunan = r; break; }
            } else if (ilk === x) { bulunan = r; break; }
          }
          if (bulunan === null) {
            if (f === 'tablo_tam' && a.length > 3) return this.deger(a[3]);
            throw hata(p, 'Tabloda değere uyan satır yok.');
          }
          const v = hucreXJ(tv, bulunan, j);
          if (v === null) throw hata(p, 'Tabloda ' + (j + 1) + '. sütun yok.');
          return v;
        }
        case 'satir':
          if (this.baglam === null) throw hata(p, "'satır()' yalnız plan satırında kullanılabilir.");
          return this.baglam.no;
        case 'onceki':
          if (this.baglam === null) throw hata(p, "'önceki' yalnız plan satırında kullanılabilir.");
          if (this.baglam.onceki === null) return this.deger(a[1]);
          if (!has(this.baglam.onceki, a[0].v)) throw hata(a[0].p, "Tanımsız ad '" + a[0].v + "'.");
          return this.baglam.onceki[a[0].v];
        case 'hucre': {
          const tv = tabloPlan(this.deger(a[0]), a[0].p), i = num(1), j = sutun(tv, this.deger(a[2]), a[2].p), rows = tv instanceof Plan ? tv.satirlar : tv;
          if (i !== Math.floor(i) || i < 1 || i > rows.length) throw hata(a[1].p, 'Satır numarası 1 ile ' + rows.length + ' arasında bir tam sayı olmalıdır.');
          if (tv instanceof Plan) return rows[i - 1][tv.sutunlar[j]];
          if (j >= rows[i - 1].length) throw hata(p, 'Tabloda ' + (j + 1) + '. sütun yok.');
          return rows[i - 1][j];
        }
        case 'bugunku_deger': {
          const m = num(0), tv = tabloPlan(this.deger(a[1]), a[1].p);
          let d = 1, t = 0;
          for (const v of this.sutunDegerleri(tv, this.deger(a[2]), a[2].p)) { d = d / (1 + m); t = t + sayi(v, p) * d; }
          return chk(t, p);
        }
        case 'satir_sayisi': { const tv = tabloPlan(this.deger(a[0]), a[0].p); return tv instanceof Plan ? tv.satirlar.length : tv.length; }
        case 'topla': {
          const tv = tabloPlan(this.deger(a[0]), a[0].p);
          let t = 0;
          for (const v of this.sutunDegerleri(tv, this.deger(a[1]), a[1].p)) t += sayi(v, p);
          return chk(t, p);
        }
        case 'son': {
          const tv = tabloPlan(this.deger(a[0]), a[0].p), j = sutun(tv, this.deger(a[1]), a[1].p), rows = tv instanceof Plan ? tv.satirlar : tv;
          if (rows.length === 0) { if (a.length > 2) return this.deger(a[2]); throw hata(p, 'Plan boş.'); }
          return tv instanceof Plan ? rows[rows.length - 1][tv.sutunlar[j]] : hucreAl(rows[rows.length - 1], j);
        }
        case 'en_buyuk_satir': case 'en_kucuk_satir': case 'ilk_satir': {
          const tv = tabloPlan(this.deger(a[0]), a[0].p);
          let en = 0, ed = 0;
          const vs = this.sutunDegerleri(tv, this.deger(a[1]), a[1].p);
          for (let i = 0; i < vs.length; i++) {
            if (f === 'ilk_satir') { if (mantik(vs[i], p)) return i + 1; continue; }
            const v = sayi(vs[i], p);
            if (en === 0 || (f === 'en_buyuk_satir' ? v > ed : v < ed)) { en = i + 1; ed = v; }
          }
          return en;
        }
        case 'sirala': {
          const pl = planBekle(this.deger(a[0]), a[0].p), j = sutun(pl, this.deger(a[1]), a[1].p);
          const azalan = a.length > 2 ? mantik(this.deger(a[2]), a[2].p) : false, ad = pl.sutunlar[j];
          let tr = null;
          for (const r of pl.satirlar) {
            this.islem++;
            const tt = tur(r[ad]);
            if ((tt !== 'sayı' && tt !== 'metin') || (tr !== null && tt !== tr)) throw hata(p, 'Sıralama sütunu yalnız sayı ya da yalnız metin olmalıdır.');
            tr = tt;
          }
          const rows = pl.satirlar.slice();
          this.islem += siralamaMaliyeti(rows.length);
          this.hucreSay(rows.length * pl.sutunlar.length, p);
          rows.sort((x, y) => (azalan ? karsilastir(y[ad], x[ad]) : karsilastir(x[ad], y[ad])));
          return new Plan(pl.sutunlar, rows);
        }
        case 'grupla': {
          const pl = planBekle(this.deger(a[0]), a[0].p), j = sutun(pl, this.deger(a[1]), a[1].p), anahtar = pl.sutunlar[j];
          if (pl.sutunlar.includes('adet')) throw hata(p, "Gruplanan planda 'adet' sütunu olamaz.");
          const kural = Object.create(null), kAd = [];
          for (let i = 2; i < a.length; i++) {
            const s = metin(this.deger(a[i]), a[i].p), son = s.startsWith('son:'), sa = son ? s.slice(4) : s;
            if (!pl.sutunlar.includes(sa) || sa === anahtar) throw hata(a[i].p, "Planda '" + sa + "' sütunu yok (ya da anahtar sütunu).");
            if (!has(kural, sa)) kAd.push(sa);
            kural[sa] = son ? 'son' : 'topla';
          }
          const gruplar = new Map();
          let tr = null;
          for (const r of pl.satirlar) {
            this.islem += 1 + kAd.length;
            let k = r[anahtar];
            if (k === 0) k = 0;
            const tt = tur(k);
            if ((tt !== 'sayı' && tt !== 'metin') || (tr !== null && tt !== tr)) throw hata(p, 'Grup anahtarı yalnız sayı ya da yalnız metin olmalıdır.');
            tr = tt;
            const kk = (typeof k === 'string' ? 's' : 'n') + String(k);
            if (!gruplar.has(kk)) {
              const g = Object.create(null);
              for (const c of pl.sutunlar) g[c] = r[c];
              for (const c of kAd) if (kural[c] === 'topla') g[c] = 0;
              g.adet = 0;
              gruplar.set(kk, g);
            }
            const g = gruplar.get(kk);
            g.adet += 1;
            for (const c of kAd) g[c] = kural[c] === 'son' ? r[c] : chk(g[c] + sayi(r[c], p), p);
          }
          const rows = Array.from(gruplar.values());
          this.islem += siralamaMaliyeti(rows.length);
          rows.sort((x, y) => karsilastir(x[anahtar], y[anahtar]));
          this.hucreSay(rows.length * (pl.sutunlar.length + 1), p);
          return new Plan(pl.sutunlar.concat(['adet']), rows);
        }
        case 'ikili_ara': {
          let lo = num(0), hi = num(1);
          [[lo, 0], [hi, 1]].forEach(([v, i]) => { if (v !== Math.floor(v) || Math.abs(v) > IKILI_SINIR) throw hata(a[i].p, 'Arama sınırları en çok 2^52 olan tam sayılar olmalıdır.'); });
          if (!has(this.islevler, a[2].v)) throw hata(a[2].p, "Bilinmeyen işlev '" + a[2].v + "'.");
          const fn = this.islevler[a[2].v], ek = [];
          for (let i = 3; i < a.length; i++) ek.push(this.deger(a[i]));
          while (lo < hi) {
            const mid = Math.floor((lo + hi) / 2);
            if (mantik(this.islevCagir(a[2].v, fn, [mid].concat(ek), p), a[2].p)) hi = mid; else lo = mid + 1;
          }
          return chk(lo, p);
        }
        case 'kok_bul': {
          let lo = num(0), hi = num(1);
          const n = num(2);
          if (n !== Math.floor(n) || n < 1 || n > 200) throw hata(a[2].p, 'Adım sayısı 1 ile 200 arasında bir tam sayı olmalıdır.');
          if (!has(this.islevler, a[3].v)) throw hata(a[3].p, "Bilinmeyen işlev '" + a[3].v + "'.");
          const fn = this.islevler[a[3].v], ek = [];
          for (let i = 4; i < a.length; i++) ek.push(this.deger(a[i]));
          for (let k = 0; k < n; k++) {
            const mid = (lo + hi) / 2;
            if (mantik(this.islevCagir(a[3].v, fn, [mid].concat(ek), p), a[3].p)) lo = mid; else hi = mid;
          }
          return chk((lo + hi) / 2, p);
        }
        default: throw hata(p, 'Geçersiz işlev.');
      }
    }

    // Derlenmiş adım: formül → değer; plan → Plan
    adim(s) { return s.plan ? this.planCalistir(s.plan) : this.deger(s.ast); }

    planCalistir(pl) {
      const n = this.deger(pl.satir);
      if (typeof n !== 'number' || n !== Math.floor(n) || n < 0 || n > MAKS_PLAN_SATIR) throw hata(pl.satir.p, 'Plan satır sayısı 0 ile ' + MAKS_PLAN_SATIR + ' arasında bir tam sayı olmalıdır.');
      const eski = this.baglam, derinlik = this.yigin.length, satirlar = [];
      let onceki = null;
      try {
        for (let k = 1; k <= n; k++) {
          this.baglam = { no: k, onceki };
          const row = Object.create(null);
          this.yigin[derinlik] = row;
          for (const s of pl.adimlar) {
            this.hucreSay(1, s.ast.p);
            let v;
            try { v = this.deger(s.ast); } catch (e) { throw sar(e, 'Satır ' + k + ", '" + s.ad + "': "); }
            row[s.ad] = v;
          }
          satirlar.push(row);
          onceki = row;
          if (pl.dur !== null) {
            let dur;
            try { dur = mantik(this.deger(pl.dur), pl.dur.p); } catch (e) { throw sar(e, 'Satır ' + k + ', dur: '); }
            if (dur) break;
          }
        }
      } finally {
        this.yigin.length = derinlik;
        this.baglam = eski;
      }
      return new Plan(pl.adimlar.map((s) => s.ad), satirlar);
    }

    islevCagir(ad, fn, args, p) {
      const disari = this.degiskenler, eskiYigin = this.yigin, eski = this.baglam;
      this.islem += 1 + args.length;
      const cerceve = Object.create(null);
      fn.parametreler.forEach((pa, i) => { cerceve[pa] = args[i]; });
      this.degiskenler = this.girdiDegerleri;
      this.yigin = [cerceve];
      this.baglam = null;
      try {
        for (const s of fn.adimlar) {
          let v;
          try { v = this.adim(s); } catch (e) { throw sar(e, "İşlev '" + ad + "', adım '" + s.ad + "': "); }
          cerceve[s.ad] = v;
        }
        if (fn.sonuc === null) { this.hucreSay(Object.keys(cerceve).length, p); return new Kayit(cerceve); }
        try { return this.deger(fn.sonuc); } catch (e) { throw sar(e, "İşlev '" + ad + "', sonuç: "); }
      } finally {
        this.degiskenler = disari;
        this.yigin = eskiYigin;
        this.baglam = eski;
      }
    }

    dilim(m, t, marjinal, tp) {
      let vergi = 0, onceki = 0, marj = 0;
      for (const r of t) {
        this.islem++;
        const limit = r[0], oran = r.length > 1 ? r[1] : null;
        if ((limit !== null && typeof limit !== 'number') || typeof oran !== 'number') throw hata(tp, 'Dilim tablosu satırları [üst sınır; oran] olmalıdır.');
        if (m <= 0) continue;
        const ust = limit === null ? m : Math.min(m, limit);
        if (ust > onceki) { vergi += (ust - onceki) * oran / 100; marj = oran; }
        if (limit === null || m <= limit) break;
        onceki = limit;
      }
      return chk(marjinal ? marj : vergi, tp);
    }
  }

  // --- Tanım derleme ve çalıştırma (app/core/formul/Tanim.php)
  const isObj = (x) => x !== null && typeof x === 'object';
  const metinAlan = (v, maks) => (v === null || v === undefined ? '' : (typeof v === 'string' && Array.from(v).length <= maks ? v : null));
  const TURLER = ['sayi', 'metin', 'secim', 'tarih', 'liste'];
  const LISTE_TURLER = ['sayi', 'metin', 'tarih'];
  const KAYNAKLAR = ['form', 'kod', 'parametre'];
  const ALAN_DESEN = /^[A-Za-z0-9_\-\[\],]{1,60}$/;
  const ALANLAR = ['bicim', 'girdiler', 'tablolar', 'islevler', 'dogrulamalar', 'adimlar', 'ciktilar', 'testler', 'aciklama'];

  const MAKS_JSON = 100000;
  const bayt = (s) => (typeof TextEncoder !== 'undefined' ? new TextEncoder().encode(s).length : s.length);
  const skaler = (v) => typeof v === 'number' || (typeof v === 'string' && Array.from(v).length <= 200);
  // Test girdisi: sayı, ≤200 karakter metin ya da liste girdisi (satır nesneleri; hücre sayı/metin/null) — Tanim::skalerHarita
  const skalerHarita = (g) => Object.keys(g).length <= 30 && Object.keys(g).every((k) => {
    const v = g[k];
    if (Array.isArray(v) && v.length <= MAKS_LISTE) {
      return v.every((r) => isObj(r) && !Array.isArray(r) && Object.keys(r).length <= 20 && Object.keys(r).every((c) => r[c] === null || skaler(r[c])));
    }
    return skaler(v);
  });
  const derle = (t, izinliParam) => {
    if (!isObj(t) || Array.isArray(t)) throw new Hata('Tanım geçerli JSON değil.');
    if (bayt(JSON.stringify(t) || '') > MAKS_JSON) throw new Hata('Tanım çok büyük (en çok 100 KB).');
    const izinli = Array.isArray(izinliParam) ? new Set(izinliParam) : null;
    const h = [];
    const ekle = (m) => { if (h.length < 50) h.push(m); };
    if (t.bicim !== 1) ekle('Tanım biçimi 1 olmalıdır ("bicim": 1).');
    Object.keys(t).forEach((k) => { if (!ALANLAR.includes(k)) ekle("Bilinmeyen alan '" + k + "'."); });
    const liste = (k, en, cok) => {
      const v = t[k] ?? [];
      if (!Array.isArray(v)) { ekle("'" + k + "' bir liste olmalıdır."); return []; }
      if (v.length < en || v.length > cok) { ekle("'" + k + "' " + en + ' ile ' + cok + ' arasında öğe içermelidir.'); return v.slice(0, cok); }
      return v;
    };
    const adGecerli = (ad) => typeof ad === 'string' && AD_DESEN.test(ad) && !AYRILMIS.includes(katla(ad));
    const kapsam = Object.create(null);

    const girdiler = [];
    liste('girdiler', 1, 30).forEach((g, i) => {
      const no = 'Girdi ' + (i + 1);
      if (!isObj(g) || !adGecerli(g.ad ?? null)) { ekle(no + ': Ad geçersiz (harfle başlamalı; harf, rakam ve _ içerebilir; ayrılmış sözcük olamaz).'); return; }
      const ad = g.ad, tr = g.tur ?? 'sayi';
      if (!TURLER.includes(tr)) { ekle(no + " ('" + ad + "'): Tür sayi, metin, secim, tarih ya da liste olmalıdır."); return; }
      if (has(kapsam, ad)) { ekle(no + ": '" + ad + "' adı birden çok kez kullanılmış."); return; }
      const etiket = metinAlan(g.etiket, 100), sec = g.secenekler ?? [];
      if (etiket === null || !Array.isArray(sec) || sec.length > 20 || sec.some((s) => typeof s !== 'string' || Array.from(s).length > 60)) {
        ekle(no + " ('" + ad + "'): Etiket en çok 100 karakter; seçenekler en çok 20 kısa metin olmalıdır."); return;
      }
      const gk = g.kaynak ?? 'form', gAcik = metinAlan(g.aciklama, 300);
      if (!KAYNAKLAR.includes(gk) || gAcik === null) { ekle(no + " ('" + ad + "'): Kaynak form, kod ya da parametre olmalıdır; açıklama en çok 300 karakter."); return; }
      let sutunlar = null;
      if (tr === 'liste') {
        const su = g.sutunlar ?? null, sAd = Object.create(null);
        sutunlar = [];
        let ok = Array.isArray(su) && su.length >= 1 && su.length <= 20;
        for (const c of ok ? su : []) {
          if (!isObj(c) || Array.isArray(c) || !adGecerli(c.ad ?? null) || has(sAd, c.ad) || !LISTE_TURLER.includes(c.tur ?? 'sayi')
            || Object.keys(c).some((k) => k !== 'ad' && k !== 'tur')) { ok = false; break; }
          sAd[c.ad] = true;
          sutunlar.push({ ad: c.ad, tur: c.tur ?? 'sayi' });
        }
        if (!ok) { ekle(no + " ('" + ad + "'): Liste sütunları {\"ad\", \"tur\"} listesi olmalıdır (1–20 sütun; tür sayi, metin ya da tarih)."); return; }
      }
      kapsam[ad] = true;
      const g2 = { ad, tur: tr };
      if (etiket !== '') g2.etiket = etiket;
      if (gk !== 'form') g2.kaynak = gk;
      if (gAcik !== '') g2.aciklama = gAcik;
      if (tr === 'secim') g2.secenekler = sec;
      if (sutunlar !== null) g2.sutunlar = sutunlar;
      girdiler.push(g2);
    });
    const girdiKapsam = Object.assign(Object.create(null), kapsam);

    const tablolar = Object.create(null);
    let tv = t.tablolar ?? {};
    const bos = (Array.isArray(tv) && tv.length === 0) || (isObj(tv) && !Array.isArray(tv) && Object.keys(tv).length === 0);
    if (bos) tv = {};
    else if (!isObj(tv) || Array.isArray(tv) || Object.keys(tv).length > 10) { ekle("'tablolar' ad → tablo eşlemesi olmalıdır (en çok 10)."); tv = {}; }
    Object.keys(tv).forEach((ad) => {
      const hz = tabloHazirla(tv[ad]);
      if (!adGecerli(ad) || hz === null) { ekle("Tablo '" + ad + "': Ad ya da içerik geçersiz (satır listesi; en çok 500 satır, 10 sütun; hücre sayı, metin ya da boş)."); return; }
      tablolar[ad] = hz;
    });

    const parametreler = Object.create(null);
    const formul = (metin, kps, baglam, islevMap, planAdlari) => {
      if (typeof metin !== 'string' || metin.trim() === '') { ekle(baglam + ': Formül boş.'); return null; }
      const im = islevMap || {}, pa = planAdlari === undefined ? null : planAdlari;
      try {
        const ast = ayristir(metin, im);
        for (const c of cagrilar(ast)) {
          if (c.u) continue;
          if ((c.f === 'satir' || c.f === 'onceki') && pa === null) throw hata(c.p, "'" + c.ad + "' yalnız plan satırında kullanılabilir.");
          if (c.f === 'onceki' && !has(pa, c.a[0].v)) throw hata(c.a[0].p, "'" + c.a[0].v + "' bu planın bir adımı değil.");
          if (c.f === 'ikili_ara' || c.f === 'kok_bul') {
            const j = AD_ARGUMAN[c.f], ref = c.a[j];
            if (!has(im, ref.v)) throw hata(ref.p, "Bilinmeyen işlev '" + ref.v + "'.");
            const ver = c.a.length - j;
            if (im[ref.v] !== ver) throw hata(ref.p, "'" + ref.v + "' işlevi " + im[ref.v] + ' bağımsız değişken alır; burada ' + ver + ' verilir (aranan değer + ' + (ver - 1) + ' ek).');
          }
        }
        for (const [ad, p] of adlar(ast)) {
          if (ad.startsWith('param.')) {
            const k = ad.slice(6);
            if (!/^[a-z0-9_]{1,64}$/.test(k)) throw hata(p, "Geçersiz parametre adı '" + ad + "'.");
            if (izinli && !izinli.has(k)) throw hata(p, "Bilinmeyen parametre '" + ad + "' (yalnız vergi/hesap parametreleri kullanılabilir).");
            parametreler[k] = true;
          } else if (ad.startsWith('tablo.') ? !has(tablolar, ad.slice(6)) : !has(kps, ad) && !(ad.includes('.') && has(kps, ad.slice(0, ad.indexOf('.'))))) {
            throw hata(p, "Tanımsız ad '" + ad + "'.");
          }
        }
        return ast;
      } catch (e) {
        if (!(e instanceof Hata)) throw e;
        ekle(baglam + ': ' + e.message);
        return null;
      }
    };

    // Adım listesi derleyicisi (Tanim::derle $adimDerle ile aynı denetim ve mesaj sırası)
    let dongulu = false;
    const adimDerle = (lst, kps, et, etNo, islevMap, planIzin, planAdlari) => {
      const out = [];
      lst.forEach((a, i) => {
        if (!isObj(a) || Array.isArray(a) || !adGecerli(a.ad ?? null)) { ekle(etNo(i + 1) + ': Ad geçersiz (harfle başlamalı; harf, rakam ve _ içerebilir; ayrılmış sözcük olamaz).'); return; }
        const ad = a.ad, acik = metinAlan(a.aciklama, 200);
        if (acik === null) ekle(et(ad) + ': Açıklama en çok 200 karakter olmalıdır.');
        if (has(kps, ad) && kps[ad] !== 'golge') { ekle(et(ad) + ': Bu ad zaten bir girdi ya da önceki adım için kullanılmış.'); return; }
        if (has(a, 'plan')) {
          kps[ad] = true;
          dongulu = true;
          const pl = a.plan;
          if (!planIzin) { ekle(et(ad) + ': Plan satırının adımı yeniden plan olamaz (iç içe plan yok; bir işlev çağırın).'); return; }
          if (a.formul != null && (typeof a.formul !== 'string' || a.formul.trim() !== '')) { ekle(et(ad) + ': Adım ya formül ya plan olmalıdır (ikisi birden olamaz).'); return; }
          if (!isObj(pl) || Array.isArray(pl) || Object.keys(pl).some((k) => !['satir', 'dur', 'adimlar'].includes(k)) || typeof pl.satir !== 'string'
            || (pl.dur != null && typeof pl.dur !== 'string') || !Array.isArray(pl.adimlar) || pl.adimlar.length < 1 || pl.adimlar.length > 40) {
            ekle(et(ad) + ': Plan {"satir": "…", "dur": "…" (isteğe bağlı), "adimlar": [1–40 adım]} olmalıdır.'); return;
          }
          const dis = Object.assign(Object.create(null), kps);
          delete dis[ad];
          const satir = formul(pl.satir, dis, et(ad) + ', satır sayısı', islevMap, null);
          const adl = Object.create(null);
          pl.adimlar.forEach((x) => { if (isObj(x) && typeof x.ad === 'string') adl[x.ad] = true; });
          const ic = Object.assign(Object.create(null), dis);
          const satirlar = adimDerle(pl.adimlar, ic, (x) => et(ad) + ", satır adımı '" + x + "'", (n) => et(ad) + ', satır adımı ' + n, islevMap, false, adl);
          const durVar = pl.dur != null && pl.dur.trim() !== '';
          const dur = durVar ? formul(pl.dur, ic, et(ad) + ', dur', islevMap, adl) : null;
          if (satir !== null && satirlar.length === pl.adimlar.length && (!durVar || dur !== null)) out.push({ ad, plan: { satir, dur, adimlar: satirlar } });
          return;
        }
        const ast = formul(a.formul ?? null, kps, et(ad), islevMap, planAdlari);
        kps[ad] = true;
        if (ast !== null) out.push({ ad, ast });
      });
      return out;
    };

    // İşlevler (Tanim::derle ile aynı kurallar)
    const islevler = Object.create(null), islevMap = Object.create(null);
    let iv = t.islevler ?? [];
    if (!Array.isArray(iv) || iv.length > 10) { ekle("'islevler' en çok 10 işlevden oluşan bir liste olmalıdır."); iv = []; }
    let islevVar = false;
    iv.forEach((f, i) => {
      const no = 'İşlev ' + (i + 1);
      if (!isObj(f) || Array.isArray(f) || !adGecerli(f.ad ?? null) || has(ISLEVLER, katla(f.ad)) || has(islevMap, f.ad) || has(girdiKapsam, f.ad)) {
        ekle(no + ': Ad geçersiz (ad kuralları adımlarla aynı; yerleşik işlev, girdi ya da başka işlevle aynı olamaz).'); return;
      }
      const fad = f.ad, par = f.parametreler ?? [], acik = metinAlan(f.aciklama, 300), fa = f.adimlar ?? [];
      let okPar = Array.isArray(par) && par.length <= 10 && par.every((x) => typeof x === 'string') && new Set(par).size === par.length;
      if (okPar) par.forEach((x) => { if (!adGecerli(x)) okPar = false; });
      if (!okPar || acik === null || !Array.isArray(fa) || fa.length > 30
        || Object.keys(f).some((k) => !['ad', 'parametreler', 'adimlar', 'sonuc', 'aciklama'].includes(k))
        || (f.sonuc != null && typeof f.sonuc !== 'string') || (fa.length === 0 && String(f.sonuc ?? '').trim() === '')) {
        ekle("İşlev '" + fad + "': {\"ad\", \"parametreler\": [en çok 10 ad], \"adimlar\": [en çok 30], \"sonuc\" (isteğe bağlı), \"aciklama\"} olmalıdır.");
        islevMap[fad] = Array.isArray(par) ? par.length : 0;
        return;
      }
      const fk = Object.create(null);
      Object.keys(girdiKapsam).forEach((k) => { fk[k] = 'golge'; });
      par.forEach((x) => { fk[x] = true; });
      const once = Object.assign(Object.create(null), islevMap);
      const fs = adimDerle(fa, fk, (x) => "İşlev '" + fad + "', adım '" + x + "'", (n) => "İşlev '" + fad + "', adım " + n, once, true, null);
      const sonucVar = f.sonuc != null && f.sonuc.trim() !== '';
      const sonuc = sonucVar ? formul(f.sonuc, fk, "İşlev '" + fad + "', sonuç", once, null) : null;
      islevMap[fad] = par.length;
      if (fs.length === fa.length && (!sonucVar || sonuc !== null)) islevler[fad] = { parametreler: par, adimlar: fs, sonuc };
      islevVar = true;
    });
    if (islevVar) dongulu = true;

    const dogrulamalar = [], sonraBekleyen = [];
    liste('dogrulamalar', 0, 30).forEach((d, i) => {
      const no = 'Doğrulama ' + (i + 1);
      const mesaj = isObj(d) ? metinAlan(d.mesaj, 300) : null;
      if (mesaj === null || mesaj.trim() === '') { ekle(no + ': Hata mesajı boş ya da 300 karakterden uzun.'); return; }
      const alan = d.alan ?? null;
      if (alan !== null && (typeof alan !== 'string' || !ALAN_DESEN.test(alan))) { ekle(no + ': Alan adı geçersiz (harf, rakam, _ - [ ] ve virgül; en çok 60 karakter).'); return; }
      const sonra = d.sonra ?? null;
      if (sonra !== null && typeof sonra !== 'string') { ekle(no + ": 'sonra' bir adım adı olmalıdır."); return; }
      if (sonra !== null) { sonraBekleyen.push([i, d, mesaj, alan, sonra]); return; }
      const ast = formul(d.kosul ?? null, girdiKapsam, no, islevMap);
      if (ast !== null) dogrulamalar.push({ kosul: ast, mesaj, alan, no: i + 1, sonra: null });
    });

    const ham = liste('adimlar', 0, 60);
    const adimlar = adimDerle(ham, kapsam, (x) => "Adım '" + x + "'", (n) => 'Adım ' + n, islevMap, true, null);
    const kapsamAdim = Object.assign(Object.create(null), girdiKapsam), kapsamlar = Object.create(null);
    ham.forEach((a) => {
      if (isObj(a) && typeof a.ad === 'string' && adGecerli(a.ad) && !has(kapsamAdim, a.ad)) {
        kapsamAdim[a.ad] = true;
        kapsamlar[a.ad] = Object.assign(Object.create(null), kapsamAdim);
      }
    });
    sonraBekleyen.forEach(([i, d, mesaj, alan, sonra]) => {
      const no = 'Doğrulama ' + (i + 1);
      if (!has(kapsamlar, sonra)) { ekle(no + ": 'sonra' adımı bulunamadı: '" + sonra + "'."); return; }
      const ast = formul(d.kosul ?? null, kapsamlar[sonra], no, islevMap);
      if (ast !== null) dogrulamalar.push({ kosul: ast, mesaj, alan, no: i + 1, sonra });
    });

    const ciktilar = [], ciktiAd = Object.create(null);
    liste('ciktilar', 1, 30).forEach((c, i) => {
      const no = 'Çıktı ' + (i + 1);
      if (!isObj(c) || !adGecerli(c.ad ?? null)) { ekle(no + ': Ad geçersiz.'); return; }
      const ad = c.ad;
      if (has(ciktiAd, ad)) { ekle("Çıktı '" + ad + "': Ad birden çok kez kullanılmış."); return; }
      ciktiAd[ad] = true;
      if (metinAlan(c.etiket, 100) === null) ekle("Çıktı '" + ad + "': Etiket en çok 100 karakter olmalıdır.");
      const f = typeof c.formul === 'string' && c.formul.trim() !== '' ? c.formul : ad;
      const ast = formul(f, kapsam, "Çıktı '" + ad + "'", islevMap);
      if (ast !== null) ciktilar.push({ ad, ast });
    });

    const testler = [];
    liste('testler', 0, 100).forEach((v, i) => {
      const no = 'Test ' + (i + 1);
      if (!isObj(v) || metinAlan(v.ad, 100) === null || !isObj(v.girdi)
        || (v.param != null && !isObj(v.param)) || (v.beklenen != null && !isObj(v.beklenen))
        || (v.hata != null && typeof v.hata !== 'string') || (v.beklenen == null && v.hata == null)
        || (v.tolerans != null && (typeof v.tolerans !== 'number' || v.tolerans < 0 || v.tolerans > 1))
        || !skalerHarita(v.girdi)) {
        ekle(no + ': {"ad", "girdi": {…}, "beklenen": {…} ya da "hata": "…", isteğe bağlı "param", "tolerans" (0–1)} olmalıdır; girdiler sayı ya da en çok 200 karakterlik metin.');
        return;
      }
      testler.push(v);
    });

    if (h.length) throw new Hata(h.join('\n'));
    if (girdiler.some((g) => g.tur === 'liste')) dongulu = true;
    return { girdiler, tablolar, islevler, dogrulamalar, adimlar, ciktilar, parametreler: Object.keys(parametreler).sort(), testler, butce: dongulu ? MAKS_ISLEM_DONGU : MAKS_ISLEM };
  };

  // Liste girdisi → Plan (Tanim::liste)
  const listeYap = (ad, v, sutunlar) => {
    if (!Array.isArray(v) || v.length > MAKS_LISTE) throw new Hata("Girdi '" + ad + "' satır listesi olmalıdır (en çok " + MAKS_LISTE + ' satır).');
    const rows = v.map((r, i) => {
      if (!isObj(r) || Array.isArray(r)) throw new Hata("Girdi '" + ad + "', satır " + (i + 1) + ': satır bir nesne olmalıdır.');
      const row = Object.create(null);
      for (const c of sutunlar) {
        let x = has(r, c.ad) && r[c.ad] !== undefined ? r[c.ad] : null;
        if (x !== null) {
          if (c.tur === 'sayi') {
            if (typeof x !== 'number') throw new Hata("Girdi '" + ad + "', satır " + (i + 1) + ", '" + c.ad + "': sayı olmalıdır.");
            if (!Number.isFinite(x) || Math.abs(x) > SAYI_SINIRI) { const e = new Hata("Girdi '" + ad + "', satır " + (i + 1) + ", '" + c.ad + "': sayı olmalıdır."); e.sinir = true; throw e; } // PHP SinirHatasi
            if (x === 0) x = 0;
          } else if (typeof x !== 'string' || Array.from(x).length > 200) throw new Hata("Girdi '" + ad + "', satır " + (i + 1) + ", '" + c.ad + "': en çok 200 karakterlik metin olmalıdır.");
        }
        row[c.ad] = x;
      }
      return row;
    });
    return new Plan(sutunlar.map((c) => c.ad), rows);
  };

  const calistir = (derli, girdi, param, sureMs) => {
    const degisken = Object.create(null);
    let listeMaliyet = 0;
    for (const g of derli.girdiler) {
      const ad = g.ad;
      if (!isObj(girdi) || !has(girdi, ad)) throw new Hata("Girdi eksik: '" + ad + "'.");
      let v = girdi[ad];
      if (g.tur === 'sayi') {
        if (typeof v !== 'number') throw new Hata("Girdi '" + ad + "' sayı olmalıdır.");
        if (!Number.isFinite(v) || Math.abs(v) > SAYI_SINIRI) { const e = new Hata("Girdi '" + ad + "' sayı olmalıdır."); e.sinir = true; throw e; } // PHP SinirHatasi (sessiz yedek)
        if (v === 0) v = 0;
      } else if (g.tur === 'liste') { v = listeYap(ad, v, g.sutunlar); listeMaliyet += v.satirlar.length * v.sutunlar.length; }
      else if (typeof v !== 'string') throw new Hata("Girdi '" + ad + "' metin olmalıdır.");
      degisken[ad] = v;
    }
    const ev = new Degerlendirici(degisken, derli.tablolar, param);
    ev.butce = derli.butce || MAKS_ISLEM;
    if (typeof sureMs === 'number') ev.sureSiniri = sureMs;
    ev.islem = listeMaliyet;
    ev.ortam(derli.islevler || Object.create(null), degisken);
    const dogrula = (d) => {
      let ok;
      try {
        ok = ev.deger(d.kosul);
        if (typeof ok !== 'boolean') throw new Hata('Koşul doğru/yanlış değer vermelidir.');
      } catch (e) {
        if (e instanceof Hata) throw sar(e, 'Doğrulama ' + d.no + ': ');
        throw e;
      }
      if (!ok) throw new DogrulamaHatasi(d.mesaj, d.alan);
    };
    const sonra = Object.create(null);
    derli.dogrulamalar.forEach((d, i) => {
      const dd = d.no == null ? Object.assign({}, d, { no: i + 1 }) : d;
      if (dd.sonra == null) dogrula(dd); else (sonra[dd.sonra] = sonra[dd.sonra] || []).push(dd);
    });
    const sarF = (on, fn) => { try { return fn(); } catch (e) { throw sar(e, on); } };
    const adimlar = Object.create(null);
    for (const a of derli.adimlar) {
      const v = sarF("Adım '" + a.ad + "': ", () => ev.adim(a));
      ev.degiskenler[a.ad] = v;
      adimlar[a.ad] = v;
      (sonra[a.ad] || []).forEach(dogrula);
    }
    const out = Object.create(null);
    for (const c of derli.ciktilar) out[c.ad] = sarF("Çıktı '" + c.ad + "': ", () => ev.deger(c.ast));
    return { ciktilar: out, adimlar, islem: ev.islem };
  };

  const esit = (g, b, tol = 0) => {
    if (typeof g === 'number' && typeof b === 'number') return tol > 0 ? Math.abs(g - b) <= tol : g === b;
    if (g instanceof Plan || g instanceof Kayit) {
      if (g instanceof Plan && isObj(b) && !Array.isArray(b) && has(b, 'satirlar')) {
        if (b.sutunlar != null && JSON.stringify(b.sutunlar) !== JSON.stringify(g.sutunlar)) return false;
        b = b.satirlar;
      }
      const sat = g instanceof Plan ? g.satirlar : [g.alanlar], bek = g instanceof Plan ? b : [b];
      if (!Array.isArray(bek) || bek.length !== sat.length) return false;
      return sat.every((r, i) => isObj(bek[i]) && !Array.isArray(bek[i]) && Object.keys(bek[i]).every((k) => has(r, k) && esit(r[k], bek[i][k], tol)));
    }
    return g === b;
  };

  const goster = (v) => (typeof v === 'number' ? String(v).replace('.', ',') : typeof v === 'boolean' ? (v ? 'doğru' : 'yanlış') : typeof v === 'string' ? '"' + v + '"' : Array.isArray(v) ? 'tablo (' + v.length + ' satır)'
    : v instanceof Plan ? 'plan (' + v.satirlar.length + ' satır)' : v instanceof Kayit ? 'kayıt (' + Object.keys(v.alanlar).length + ' alan)' : 'boş');

  const testler = (derli, param) => derli.testler.map((v) => {
    const ust = v.param || {};
    const pr = (k) => (has(ust, k) ? ust[k] : param(k));
    const r = { ad: String(v.ad ?? ''), gecti: false, mesaj: '', ciktilar: null };
    try {
      const c = calistir(derli, v.girdi, pr, 5000).ciktilar; // test vakası: gevşek süre bekçisi (Tanim::TEST_SURE)
      r.ciktilar = c;
      if (v.hata != null) r.mesaj = 'Hata bekleniyordu: ' + v.hata;
      else {
        const fark = [];
        Object.keys(v.beklenen).forEach((k) => {
          if (!has(c, k)) fark.push("'" + k + "' çıktısı yok");
          else if (!esit(c[k], v.beklenen[k], Number(v.tolerans || 0))) fark.push("'" + k + "': beklenen " + goster(v.beklenen[k]) + ', gelen ' + goster(c[k]));
        });
        r.gecti = fark.length === 0;
        r.mesaj = fark.join('; ');
      }
    } catch (e) {
      if (e instanceof DogrulamaHatasi) { r.gecti = v.hata != null && v.hata === e.message; r.mesaj = r.gecti ? '' : 'Doğrulama hatası: ' + e.message; }
      else if (e instanceof Hata) r.mesaj = 'Formül hatası: ' + e.message;
      else throw e;
    }
    return r;
  });

  // --- Araç sayfası: yayındaki tanım (sunucunun bastığı JSON blok). Bozuksa null → araç kendi (yedek) hesabını kullanır.
  const araclar = {};
  // Döngülü tanımlarda (plan/işlev/liste) ortak koruma (araç betiklerine tek tek değil, burada):
  // (a) giriş olayları 250 ms geciktirilir (her tuşta yeniden hesap yok); (b) süre bekçisi aşılırsa (0,5 s) araç tarayıcıda hesap yapmaz,
  // form gönderimi sunucuya bırakılır (sunucu da aynı bekçiyle gerekirse koddaki hesabı kullanır).
  let gecikmeKurulu = false;
  const gecikmeKur = () => {
    if (gecikmeKurulu || typeof document === 'undefined') return;
    gecikmeKurulu = true;
    const yeniden = new WeakSet(), bekleyen = new Map();
    document.addEventListener('input', (ev) => {
      const el = ev.target;
      if (yeniden.has(ev) || !el || !el.closest || !el.closest('form.tool-form')) return;
      ev.stopImmediatePropagation();
      if (bekleyen.has(el)) clearTimeout(bekleyen.get(el));
      bekleyen.set(el, setTimeout(() => {
        bekleyen.delete(el);
        const e2 = new Event('input', { bubbles: true });
        yeniden.add(e2);
        el.dispatchEvent(e2);
      }, 250));
    }, true);
  };
  let sunucuyaBirakildi = false;
  const sunucuyaBirak = (modul) => {
    if (sunucuyaBirakildi || typeof document === 'undefined') return;
    sunucuyaBirakildi = true;
    // Araç betiğinin gönderimi engelleyen dinleyicisi çalışmadan form normal POST olur (sunucu hesaplar)
    document.addEventListener('submit', (ev) => { if (ev.target && ev.target.matches && ev.target.matches('form.tool-form')) ev.stopImmediatePropagation(); }, true);
    try { document.dispatchEvent(new CustomEvent('formul:sunucuda', { detail: { arac: modul } })); } catch (_) { /* eski tarayıcı */ }
  };
  const arac = (modul) => {
    if (has(araclar, modul)) return araclar[modul];
    araclar[modul] = null;
    if (typeof document === 'undefined') return null;
    try {
      const el = document.getElementById('formul-tanim');
      if (!el) return null;
      const j = JSON.parse(el.textContent || 'null');
      if (!j || j.arac !== modul) return null;
      const derli = derle(j.tanim);
      const sinirAsan = new Set();
      if (derli.butce > MAKS_ISLEM) gecikmeKur();
      araclar[modul] = {
        surum: j.surum,
        // true: süre sınırı aşıldı; tarayıcıda hesap yapılmaz, form sunucuya gönderilir (hesapla null döner)
        sunucuda: false,
        // Doğrulama hatasında DogrulamaHatasi fırlatır (mesaj kullanıcıya gösterilir); formül kusurunda null (yedek hesap).
        hesapla(girdi, params) {
          if (this.sunucuda) return null;
          // Bütçe/hücre sınırına takılan girdi önbelleğe alınır: aynı girdiyle her (gecikmeli) hesapta yeniden yavaş çalıştırılmaz
          let anahtar = null;
          try { anahtar = JSON.stringify([girdi, params || null]); } catch (_) { anahtar = null; }
          if (anahtar !== null && sinirAsan.has(anahtar)) return null;
          try {
            const yedek = isObj(j.param) ? j.param : {};
            return calistir(derli, girdi, (k) => (params && has(params, k) ? params[k] : (has(yedek, k) ? yedek[k] : null))).ciktilar;
          } catch (e) {
            if (e instanceof DogrulamaHatasi) throw e;
            if (e && e.sure) { this.sunucuda = true; sunucuyaBirak(modul); return null; }
            if (e && e.sinir && anahtar !== null) { if (sinirAsan.size >= 50) sinirAsan.clear(); sinirAsan.add(anahtar); }
            // Beklenen sınır durumu (PHP SinirHatasi: |x| > 10¹⁸, NaN/sonsuz, bütçe) sessizce yedek hesaba düşer; yalnız formül kusuru uyarı yazar
            if (!(e && e.sinir) && typeof console !== 'undefined') console.warn('Formül hatası (' + modul + '), yedek hesap kullanılıyor:', e.message);
            return null;
          }
        },
      };
    } catch (e) {
      if (typeof console !== 'undefined') console.warn('Formül tanımı derlenemedi (' + modul + '):', e.message);
      araclar[modul] = null;
    }
    return araclar[modul];
  };

  const api = { phpRound, round2, us, ayristir, belirtecler, adlar, cagrilar, derle, calistir, testler, esit, goster, katla, arac, Hata, DogrulamaHatasi, Degerlendirici, Plan, Kayit, ISLEVLER };
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
  if (typeof window !== 'undefined') window.Formul = api;
})();
