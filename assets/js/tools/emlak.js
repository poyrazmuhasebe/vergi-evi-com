/* emlak aracı istemci hesabı — app/tools/emlak/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/emlak/Calculator.php ile birebir aynı hesap ve hata metinleri. PHP sabitleri #emlak-data JSON bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-emlak]'); if (!root || !window.Calc) return;
  const J = JSON.parse(document.getElementById('emlak-data').textContent);
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const HM = J.HM, V = J.V;
  const E = {
    bicim: 'Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 2.500.000).',
    tur: 'Taşınmaz türünü seçin (konut, işyeri, arsa veya arazi).',
    deger: 'Vergi değerini girin (0\'dan büyük olmalı).',
    yontem: 'Vergi değerini girin veya "m² × birim değer" seçeneğini işaretleyin.',
    bina: 'Bina (konut, işyeri) vergi değeri m² × birim değerle bulunamaz; e-Devlet\'teki veya belediyedeki vergi değerini girin.',
    m2: 'Yüzölçümünü (m²) girin (0\'dan büyük olmalı).',
    birim: 'Metrekare birim değerini girin (0\'dan büyük olmalı).',
    hisse: 'Hisse oranı 0\'dan büyük, en fazla 100 olmalıdır.',
    onceki: 'Önceki yıl vergi değeri 0\'dan büyük olmalıdır.',
  };
  const KEYS = { konut: 'emlak_oran_konut', isyeri: 'emlak_oran_isyeri', arsa: 'emlak_oran_arsa', arazi: 'emlak_oran_arazi', artirim: 'emlak_buyuksehir_artirim', sinirKat: 'emlak_sinir_kat' };
  const params = () => {
    const p = {};
    Object.keys(KEYS).forEach((k) => {
      const raw = C.params[KEYS[k]];
      if (k === 'sinirKat' && raw !== undefined && String(raw).trim() === '') { p[k] = 0; return; } // boş: sınır kapalı (PHP ile aynı)
      const v = raw === undefined || raw === '' ? NaN : C.f(KEYS[k]); p[k] = Number.isFinite(v) && v >= 0 ? v : V[k];
    });
    return p;
  };
  const fmt = (n, d) => { const s = C.tl(n, d); return s.includes(',') ? s.replace(/0+$/, '').replace(/,$/, '') : s; };
  const bin = (n) => 'binde ' + fmt(n, 2);
  const valid = (n, min, max) => n !== null && Number.isFinite(n) && n >= min && n <= max;
  const radio = (n) => { const x = f.querySelector('[name="' + n + '"]:checked'); return x ? x.value : ''; };
  const set = (sel, t) => { const el = root.querySelector(sel); if (el) el.textContent = t; };

  // Hatalı alan işaretleme (sunucudaki HATA_ALAN ile aynı tablo)
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('emlak-hata'));
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['emlak-hata-js'].concat(strip(x)).join(' ')); };
  const clearInv = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => { const x = f.elements[n]; return x instanceof RadioNodeList ? (x[0] && (x[0].closest('[role="radiogroup"]') || x[0])) : x; };
  const mark = (m) => {
    const k = Object.keys(HM).find((p) => m.startsWith(p)); if (!k) return;
    HM[k].filter((n) => f.elements[n] && (k !== 'Tutarları' || Number.isNaN(C.num(f.elements[n].value)))).forEach((n) => inv(fld(n)));
  };

  const bina = (t) => t === 'konut' || t === 'isyeri';
  const yontemGoster = () => {
    // Binada m² × birim değer yöntemi yok: seçim gizlenir, "vergi değeri" işaretlenir.
    const b = bina(radio('tur'));
    root.querySelector('[data-yontem-secim]').hidden = b;
    if (b && radio('yontem') === 'birim') f.querySelector('[name="yontem"][value="deger"]').checked = true;
    const y = radio('yontem') === 'birim' ? 'birim' : 'deger';
    root.querySelectorAll('[data-yontem]').forEach((el) => { el.hidden = el.getAttribute('data-yontem') !== y; });
  };

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('emlak') : null;
  const ALAN = ['hesaplanan', 'sinir', 'sinirli', 'uygulanan', 'payDeger', 'oran', 'muafUygulandi', 'vergi', 'taksit1', 'taksit2'];
  const sn = (x) => (x !== null && x !== undefined && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const formul = (tur, bs, deger, hisse, muaf, onceki, p, m2, birim) => {
    if (!FR) return null;
    const R = FR.hesapla({ tur, buyuksehir: bs ? 1 : 0, yontem: deger === null ? 'birim' : 'deger', deger: sn(deger), m2: sn(m2), birim_deger: sn(birim),
      hisse: sn(hisse), muaf: muaf ? 1 : 0, onceki_var: onceki === null ? 0 : 1, onceki: sn(onceki),
      oran_konut: p.konut, oran_isyeri: p.isyeri, oran_arsa: p.arsa, oran_arazi: p.arazi, buyuksehir_artirim: p.artirim, sinir_kat: p.sinirKat }, C.params);
    if (!R || !ALAN.every((k) => typeof R[k] === 'number')) return null;
    return { hesaplanan: R.hesaplanan, sinir: onceki !== null && p.sinirKat > 0 ? R.sinir : null, sinirli: R.sinirli !== 0, uygulanan: R.uygulanan,
      payDeger: R.payDeger, oran: R.oran, vergi: R.vergi, taksit1: R.taksit1, taksit2: R.taksit2, muafUygulandi: R.muafUygulandi !== 0, hisse };
  };

  const hesapla = (tur, bs, deger, hisse, muaf, onceki, p, m2, birim) => {
    const F = formul(tur, bs, deger, hisse, muaf, onceki, p, m2, birim);
    if (F) return F;
    if (!Object.prototype.hasOwnProperty.call(V, tur) || tur === 'artirim' || tur === 'sinirKat') throw new Error(E.tur);
    let hesaplanan;
    if (deger === null) {
      if (bina(tur)) throw new Error(E.bina);
      if (!valid(m2, 1e-9, 1e9)) throw new Error(E.m2);
      if (!valid(birim, 1e-9, 1e9)) throw new Error(E.birim);
      hesaplanan = Math.floor(m2 * birim / 1000 + 1e-9) * 1000;
      if (hesaplanan <= 0) throw new Error(E.deger);
    } else {
      if (!valid(deger, 1e-9, 1e12)) throw new Error(E.deger);
      hesaplanan = deger;
    }
    if (!Number.isFinite(hisse) || hisse <= 0 || hisse > 100) throw new Error(E.hisse);
    if (!(p.sinirKat > 0)) onceki = null; // sınır parametresi kapalı
    if (onceki !== null && !valid(onceki, 1e-9, 1e12)) throw new Error(E.onceki);
    const sinir = onceki !== null ? Math.floor(onceki * p.sinirKat / 1000 + 1e-9) * 1000 : null;
    const sinirli = sinir !== null && hesaplanan > sinir;
    const uygulanan = sinirli ? sinir : hesaplanan;
    const payDeger = uygulanan * hisse / 100;
    const muafUygulandi = muaf && tur === 'konut';
    const oran = muafUygulandi ? 0 : p[tur] * (bs ? 1 + p.artirim / 100 : 1);
    const vergi = Math.floor(payDeger * oran / 1000 + 1e-9);
    const t1 = Math.floor(vergi * 100 / 2) / 100;
    return { hesaplanan, sinir, sinirli, uygulanan, payDeger, oran, vergi, taksit1: t1, taksit2: vergi - t1, muafUygulandi, hisse };
  };

  const OUT = ['vergi', 'hesaplanan', 'uygulanan', 'payDeger', 'vergi2', 'taksit1', 'taksit2'];
  const calc = () => {
    yontemGoster();
    const p = params(), bs = radio('bs') !== '0';
    const c = bs ? 1 + p.artirim / 100 : 1;
    set('[data-o-not]', J.yil + ' oranları (1319 s.K. md. 8 ve 18): konut ' + bin(p.konut * c) + ', işyeri ' + bin(p.isyeri * c) + ', arsa ' + bin(p.arsa * c) + ', arazi ' + bin(p.arazi * c)
      + (bs ? ' (büyükşehir, %' + fmt(p.artirim, 2) + ' artırımlı)' : '') + '. Vergi değerinde bin liraya, vergide bir liraya kadar kesirler dikkate alınmaz.');
    err.hidden = true; clearInv();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    const temizle = (bos) => {
      OUT.forEach((k) => set('[data-o="' + k + '"]', bos ? C.tl(0) + '\u00a0TL' : '—'));
      set('[data-o-oran]', '—'); root.querySelector('[data-sinir-satir]').hidden = true;
      root.querySelector('[data-not-sinir]').hidden = true; root.querySelector('[data-not-muaf]').hidden = true;
    };
    const fail = (m) => { err.textContent = m; err.hidden = false; mark(m); temizle(false); };
    const tur = radio('tur'), yontem = radio('yontem') === 'birim' ? 'birim' : 'deger';
    const birimDolu = !bina(tur) && (f.m2.value.trim() !== '' || f.birim.value.trim() !== '');
    const girdi = yontem === 'deger' ? f.deger.value.trim() !== '' || birimDolu : birimDolu;
    if (!girdi) return temizle(true);
    if (yontem === 'deger' && f.deger.value.trim() === '' && birimDolu) return fail(E.yontem);
    let r;
    try {
      if (!Object.prototype.hasOwnProperty.call(J.V, tur) || tur === 'artirim' || tur === 'sinirKat') throw new Error(E.tur);
      if (yontem === 'birim' && bina(tur)) throw new Error(E.bina);
      const alanlar = yontem === 'birim' ? ['m2', 'birim', 'hisse'] : ['deger', 'hisse'];
      if (p.sinirKat > 0 && f.elements.onceki) alanlar.push('onceki');
      const n = { onceki: null };
      alanlar.forEach((a) => { n[a] = C.num(f.elements[a].value); if (Number.isNaN(n[a])) throw new Error(E.bicim); });
      if (yontem === 'birim') {
        if (!valid(n.m2, 1e-9, 1e9)) throw new Error(E.m2);
        if (!valid(n.birim, 1e-9, 1e9)) throw new Error(E.birim);
      }
      r = hesapla(tur, bs, yontem === 'birim' ? null : n.deger, n.hisse === null ? 100 : n.hisse, f.muaf.checked, n.onceki, p, n.m2 ?? null, n.birim ?? null);
    } catch (e) { return fail(e.message); }
    const tl = (x) => C.tl(x) + '\u00a0TL';
    set('[data-o="vergi"]', tl(r.vergi)); set('[data-o="vergi2"]', tl(r.vergi));
    set('[data-o="hesaplanan"]', tl(r.hesaplanan)); set('[data-o="uygulanan"]', tl(r.uygulanan));
    set('[data-o="payDeger"]', tl(r.payDeger)); set('[data-o="taksit1"]', tl(r.taksit1)); set('[data-o="taksit2"]', tl(r.taksit2));
    set('[data-o-hisse]', '%' + fmt(r.hisse, 4)); set('[data-o-oran]', bin(r.oran));
    root.querySelector('[data-sinir-satir]').hidden = r.sinir === null;
    set('[data-o="sinir"]', r.sinir === null ? '—' : tl(r.sinir));
    root.querySelector('[data-not-sinir]').hidden = !r.sinirli;
    root.querySelector('[data-not-muaf]').hidden = !r.muafUygulandi;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
