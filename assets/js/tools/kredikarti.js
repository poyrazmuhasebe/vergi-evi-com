/* Kredi Kartı Gecikme Faizi — app/tools/kredikarti/Calculator.php ile birebir aynı hesap (calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-kredikarti]');
  if (!root || !window.Calc || !window.Calc.kredi) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('kredikarti-js').textContent); } catch (_) { J = {}; }
  const P = J.P || { oran: [], asgari: [] };
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const money = (n) => C.tl(n) + '\u00a0TL';
  const pc = (n) => '%' + String(Math.round(n * 100) / 100).replace('.', ',');
  const tr = (iso) => iso.slice(8, 10) + '.' + iso.slice(5, 7) + '.' + iso.slice(0, 4);
  const hata = (msg, alan) => { const e = new Error(msg); e.alan = alan; return e; };
  const ok = (v, min, max) => v !== null && Number.isFinite(v) && v >= min && v <= max;
  const n = (v) => { v = String(v).trim(); return v === '' ? null : C.num(v.replace(/%/g, '')); };

  const yururlukte = (tablo, tarih) => { let sec = null; tablo.forEach((r) => { if (r[0] <= tarih) sec = r; }); return sec; };
  const tcmbOran = (s, borc) => {
    const alt = s[1], ust = s[2], dilim = borc < alt ? 1 : (borc <= ust ? 2 : 3);
    return { akdi: s[1 + dilim * 2], gecikme: s[2 + dilim * 2], dilim, alt, ust };
  };
  const asgariOran = (s, limit) => { for (const [ust, o] of s[1]) { if (ust === null || limit <= ust) return o; } return s[1][s[1].length - 1][1]; };

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulamalar, yürürlükteki tablo satırı/dilim ve tutarlar onunla — Calculator::formul ile
  // aynı girdi (boş / sonlu olmayan sayı −1; asgari tarihçesi grup, yürürlük, üst sınır, oran satırlarına düzleştirilir); yoksa/bozuksa yedek hesap.
  const FR = window.Formul ? window.Formul.arac('kredikarti') : null;
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const SUT = ['yururluk', 'alt', 'ust', 'akdi1', 'gecikme1', 'akdi2', 'gecikme2', 'akdi3', 'gecikme3'];
  const SAYI = ['asgariOran', 'asgari', 'odenmeyen', 'asgariEksik', 'akdiMatrah2', 'akdiOran', 'gecikmeOran', 'dilim', 'alt', 'ust', 'akdi1', 'akdi2', 'gecikme', 'faiz', 'kkdf', 'bsmv', 'maliyet', 'sonrakiBorc', 'fazla'];
  const formul = (g, vergi) => {
    if (!FR) return null;
    const dl = [];
    P.asgari.forEach(([t, rows], j) => rows.forEach(([u, o]) => dl.push({ grup: j + 1, yururluk: t, ust: u === null ? null : +u, oran: +o })));
    let R;
    try {
      R = FR.hesapla({ borc: sn(g.borc), limit: sn(g.limit), odeme: sn(g.odeme ?? 0), kesim: g.kesim, kesim_gecerli: C.date(g.kesim) ? 1 : 0, gun1: sn(g.gun1), gun2: sn(g.gun2),
        mod: g.mod === 'ozel' ? 'ozel' : 'tcmb', akdi: sn(g.akdi), gecikme: sn(g.gecikme), asgari_otomatik: g.asgari === null ? 1 : 0, asgari: sn(g.asgari),
        kkdf: +vergi.kkdf, bsmv: +vergi.bsmv, oranlar: P.oran.map((r) => Object.fromEntries(SUT.map((k, i) => [k, i ? +r[i] : r[i]]))), asgari_dilimleri: dl });
    } catch (e) {
      if (!(e instanceof window.Formul.DogrulamaHatasi)) throw e;
      throw hata(e.message, e.alan || 'borc');
    }
    if (!R || !SAYI.every((k) => typeof R[k] === 'number') || typeof R.tamOdeme !== 'boolean') return null;
    // Calculator::formul ile aynı: banka oranı kipinde kaynak boş (null), TCMB kipinde yürürlük tarihi (metin)
    if (!Object.prototype.hasOwnProperty.call(R, 'kaynak') || (g.mod === 'ozel' ? R.kaynak !== null : typeof R.kaynak !== 'string')) return null;
    return Object.assign({ gun1: g.gun1, gun2: g.gun2 }, R);
  };

  const hesapla = (g, vergi) => {
    const F = formul(g, vergi);
    if (F) return F;
    const borc = g.borc;
    if (!ok(borc, 0.01, 1e11)) throw hata('Dönem borcunu girin (0\'dan büyük, ör. 45.000,00).', 'borc');
    const odeme = g.odeme ?? 0;
    if (!ok(odeme, 0, 1e11)) throw hata('Ödenen tutar 0 veya daha büyük olmalı (boş bırakılırsa 0).', 'odeme');
    for (const [k, ad] of [['gun1', 'Hesap kesim ile son ödeme arası gün'], ['gun2', 'Son ödeme ile sonraki hesap kesim arası gün']]) {
      if (!ok(g[k], 0, 62) || Math.floor(g[k]) !== g[k]) throw hata(ad + ' 0 ile 62 arasında tam sayı olmalı.', k);
    }
    const tarih = g.kesim;
    if (!C.date(tarih)) throw hata('Hesap kesim tarihini girin (GG.AA.YYYY).', 'kesim');
    const oto = g.asgari === null;
    let aOran;
    if (oto) {
      if (!ok(g.limit, 1, 1e11)) throw hata('Asgari ödeme oranı için kart limitini girin (ya da oranı elle yazın).', 'limit');
      const as = yururlukte(P.asgari, tarih);
      if (!as) throw hata('Asgari ödeme tablosu ' + tr(P.asgari[0][0]) + ' tarihinden başlar; daha eski dönemlerde asgari ödeme oranını elle girin.', 'kesim');
      aOran = asgariOran(as, g.limit);
    } else {
      if (!ok(g.asgari, 0, 100)) throw hata('Asgari ödeme oranı 0 ile 100 arasında olmalı.', 'asgari');
      aOran = g.asgari;
    }
    let oran, kaynak = null;
    if (g.mod === 'ozel') {
      if (!ok(g.akdi, 0, 20)) throw hata('Aylık akdi faiz oranını girin (0 ile 20 arasında, ör. 3,25).', 'akdi');
      if (!ok(g.gecikme, 0, 20)) throw hata('Aylık gecikme faizi oranını girin (0 ile 20 arasında, ör. 3,55).', 'gecikme');
      oran = { akdi: g.akdi, gecikme: g.gecikme, dilim: 0, alt: 0, ust: 0 };
    } else {
      const s = yururlukte(P.oran, tarih);
      if (!s) throw hata('TCMB oran tablosu ' + tr(P.oran[0][0]) + ' tarihinden başlar; daha eski dönemler için bankanızın oranlarını girin.', 'kesim');
      oran = tcmbOran(s, borc); kaynak = s[0];
    }
    const r2 = C.round2;
    const asgari = r2(borc * aOran / 100), odenmeyen = r2(Math.max(0, borc - odeme));
    const asgariEksik = r2(Math.max(0, Math.min(asgari, borc) - odeme)), akdiMatrah2 = r2(odenmeyen - asgariEksik);
    const akdi1 = r2(odenmeyen * oran.akdi / 100 * g.gun1 / 30), akdi2 = r2(akdiMatrah2 * oran.akdi / 100 * g.gun2 / 30);
    const gecikme = r2(asgariEksik * oran.gecikme / 100 * g.gun2 / 30), faiz = r2(akdi1 + akdi2 + gecikme);
    const kkdf = r2(faiz * vergi.kkdf / 100), bsmv = r2(faiz * vergi.bsmv / 100), maliyet = r2(faiz + kkdf + bsmv);
    return { asgariOran: aOran, asgari, odenmeyen, asgariEksik, gun1: g.gun1, gun2: g.gun2, akdiOran: oran.akdi, gecikmeOran: oran.gecikme,
      dilim: oran.dilim, alt: oran.alt, ust: oran.ust, kaynak, akdi1, akdi2, gecikme, faiz, kkdf, bsmv, maliyet,
      sonrakiBorc: r2(odenmeyen + maliyet), tamOdeme: odenmeyen <= 0 };
  };

  const ALAN = ['borc', 'odenmeyen', 'asgariEksik', 'akdi1', 'akdi2', 'gecikme', 'faiz', 'kkdf', 'bsmv', 'sonrakiBorc', 'maliyet', 'asgari'];
  const bos = () => { ALAN.forEach((k) => out(k, '—')); out('oranlar', '—'); out('asgariOran', '—'); out('gun1', '—'); out('gun2', '—'); out('not', ''); root.querySelector('[data-o="tam"]').hidden = true; };
  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const radio = (nm) => f.querySelector('input[name="' + nm + '"]:checked')?.value;
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    clear();
    const mod = radio('mod') === 'ozel' ? 'ozel' : 'tcmb';
    root.querySelector('[data-ozel]').hidden = mod !== 'ozel';
    if (!f.borc.value.trim()) return bos();
    try {
      const vergi = C.kredi('tuketici'); // ortak KKDF/BSMV (Tax::kreditVergileri)
      const r = hesapla({ borc: n(f.borc.value), limit: n(f.limit.value), odeme: n(f.odeme.value), kesim: f.kesim.value.trim(),
        gun1: n(f.gun1.value.trim() === '' ? '10' : f.gun1.value), gun2: n(f.gun2.value.trim() === '' ? '20' : f.gun2.value), mod,
        akdi: n(f.akdi.value), gecikme: n(f.gecikme.value), asgari: n(f.asgari.value) }, vergi);
      ALAN.filter((k) => k !== 'borc').forEach((k) => out(k, money(r[k])));
      out('asgariOran', pc(r.asgariOran)); out('oranlar', pc(r.akdiOran) + ' / ' + pc(r.gecikmeOran));
      out('gun1', String(r.gun1)); out('gun2', String(r.gun2));
      root.querySelector('[data-o="tam"]').hidden = !r.tamOdeme;
      out('not', r.kaynak ? 'TCMB azami oranları (' + tr(r.kaynak) + ' itibarıyla), dönem borcu '
        + (r.dilim === 1 ? C.tl(r.alt) + '\u00a0TL altı' : r.dilim === 2 ? C.tl(r.alt) + '–' + C.tl(r.ust) + '\u00a0TL' : C.tl(r.ust) + '\u00a0TL üzeri') + ' dilimi.'
        : 'Girdiğiniz banka oranları kullanıldı.');
    } catch (e) {
      if (!e.alan) throw e;
      bos(); err.textContent = e.message; err.hidden = false;
      const x = f.elements[e.alan]; if (x) { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'kredikarti-hata-js'); }
    }
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
