/* Basit ve Bileşik Faiz Hesaplama — app/tools/faiz/Calculator.php ile birebir aynı hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-faiz]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const wrap = document.querySelector('[data-plan-wrap]'), body = document.querySelector('[data-plan]');
  const KAP = { aylik: 12, ucaylik: 4, yillik: 1 }, KAP_AD = { aylik: 'Aylık', ucaylik: 'Üç aylık', yillik: 'Yıllık' };
  const AZAMI = { gun: 36500, ay: 1200, yil: 100 }, BIRIM = { gun: 'gün', ay: 'ay', yil: 'yıl' };
  const money = (n) => C.tl(C.round2(n)) + '\u00a0TL';
  const fmt = (n) => C.tl(n, 4).replace(/0+$/, '').replace(/,$/, '');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  let last = null;

  const fail = (msg, name) => {
    err.textContent = msg; err.hidden = false; last = null;
    const x = name && f.elements[name];
    if (x) { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'faiz-hata-js'); }
  };
  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const toggle = () => {
    const bil = radio('yontem') === 'bilesik';
    root.querySelectorAll('[data-only="bilesik"]').forEach((el) => { el.hidden = !bil; });
    root.querySelectorAll('[data-only-gun]').forEach((el) => { el.hidden = f.birim.value !== 'gun'; });
  };

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulamalar, dönem tablosu ve toplamlar onunla; yoksa/bozuksa aşağıdaki
  // yedek hesap. Girdi eşlemesi Calculator::formul ile aynı: boş / sonlu olmayan sayı −1, çok büyük süre 10¹⁸, boş stopaj → stopaj_bos = 1.
  const FR = window.Formul ? window.Formul.arac('faiz') : null;
  const us = window.Formul ? window.Formul.us : Math.pow; // PHP yedeği Us::us ile aynı algoritma (formul.js yüklüyse)
  const sn = (x, tavan) => (x === null || Number.isNaN(x) ? -1 : (tavan && x > 1e18 ? 1e18 : (Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1)));
  const SAYI = ['esas', 'stopajOran', 'donem', 'brutFaiz', 'stopaj', 'netFaiz', 'vadeSonu', 'efektif'];
  const formul = (a, oran, sure, birim, yontem, esas, kap, st) => {
    if (!FR) return null;
    const R = FR.hesapla({ anapara: sn(a), oran: sn(oran), sure: sn(sure, true), birim, yontem, esas, kap, stopaj: st === null ? 0 : sn(st), stopaj_bos: st === null ? 1 : 0 });
    if (!R || !SAYI.every((k) => typeof R[k] === 'number') || !['basit', 'bilesik'].includes(R.yontem) || !AZAMI[R.birim] || !KAP[R.kap] || !R.rows || !Array.isArray(R.rows.satirlar)) return null;
    const rows = R.rows.satirlar.map((x) => ({ no: x.no, kist: x.kist, bas: x.bas, brut: x.brut, stopaj: x.kesinti, net: x.net, son: x.son }));
    if (!rows.every((x) => typeof x.kist === 'boolean' && ['no', 'bas', 'brut', 'stopaj', 'net', 'son'].every((k) => typeof x[k] === 'number'))) return null;
    return { yontem: R.yontem, anapara: a, oran, sure, birim: R.birim, esas: R.esas, kap: R.kap, stopajOran: R.stopajOran, donem: R.donem, brutFaiz: R.brutFaiz,
      stopaj: R.stopaj, netFaiz: R.netFaiz, vadeSonu: R.vadeSonu, efektif: R.efektif, rows };
  };

  const hesapla = (a, oran, sure, birim, yontem, esas, kap, s) => {
    const yil = birim === 'gun' ? sure / esas : (birim === 'ay' ? sure / 12 : sure);
    const rows = []; let n = null, efektif;
    if (yontem === 'bilesik') {
      const m = KAP[kap];
      n = birim === 'gun' ? sure * m / esas : (birim === 'ay' ? sure * m / 12 : sure * m);
      const tam = Math.floor(n + 1e-9); let kesir = n - tam; if (kesir < 1e-9) kesir = 0;
      const i = oran / 100 / m; let bakiye = a;
      for (let k = 1; k <= tam + (kesir > 0 ? 1 : 0); k++) {
        const kat = k > tam ? kesir : 1, brut = C.round2(bakiye * i * kat), kes = C.round2(brut * s / 100);
        rows.push({ no: k, kist: k > tam, bas: bakiye, brut, stopaj: kes, net: brut - kes, son: bakiye + brut - kes });
        bakiye += brut - kes;
      }
      efektif = (us(1 + i, m) - 1) * 100;
    } else {
      const brut = C.round2(a * oran / 100 * yil), kes = C.round2(brut * s / 100);
      rows.push({ no: 1, kist: false, bas: a, brut, stopaj: kes, net: brut - kes, son: a + brut - kes });
      efektif = oran;
    }
    const brutT = rows.reduce((t, r) => t + r.brut, 0), stT = rows.reduce((t, r) => t + r.stopaj, 0);
    return { yontem, anapara: a, oran, sure, birim, esas, kap, stopajOran: s, donem: n === null ? yil : n, brutFaiz: brutT, stopaj: stT, netFaiz: brutT - stT, vadeSonu: a + brutT - stT, efektif, rows };
  };

  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    toggle(); clear();
    const a = C.num(f.anapara.value), oran = C.num(f.oran.value), sure = C.num(f.sure.value), st = C.num(f.stopaj.value);
    const birim = AZAMI[f.birim.value] ? f.birim.value : 'gun', yontem = radio('yontem') === 'bilesik' ? 'bilesik' : 'basit';
    const esas = radio('esas') === '360' ? 360 : 365, kap = KAP[radio('kap')] ? radio('kap') : 'aylik';
    if (a === null) return;
    let r;
    try { r = formul(a, oran, sure, f.birim.value, radio('yontem') || '', esas, radio('kap') || '', st); } catch (e) { return fail(e.message, e.alan || 'anapara'); }
    if (!r) {
      if (Number.isNaN(a) || !(a > 0) || a > 1e13) return fail('Anaparayı girin (0\'dan büyük, rakam ve ondalık için virgül: 100.000,00).', 'anapara');
      if (oran === null || Number.isNaN(oran) || oran < 0 || oran > 1000) return fail('Yıllık faiz oranı 0 ile 1.000 arasında olmalıdır.', 'oran');
      if (sure === null || Number.isNaN(sure) || !(sure > 0)) return fail('Süreyi girin (0\'dan büyük olmalı).', 'sure');
      if (sure > AZAMI[birim]) return fail('Süre en fazla 100 yıl (36.500 gün, 1.200 ay) olabilir.', 'sure');
      if (st !== null && (Number.isNaN(st) || st < 0 || st > 100)) return fail('Stopaj oranı 0 ile 100 arasında olmalıdır (boş bırakılabilir).', 'stopaj');
      r = hesapla(a, oran, sure, birim, yontem, esas, kap, st === null ? 0 : st);
    }
    ['anapara', 'brutFaiz', 'stopaj', 'netFaiz', 'vadeSonu'].forEach((k) => out(k, money(r[k])));
    out('vadeSonu2', money(r.vadeSonu)); out('stopajOran', '%' + fmt(r.stopajOran)); out('efektif', '%' + fmt(r.efektif));
    const gunNot = r.birim === 'gun' ? ', ' + r.esas + ' gün esası' : '';
    out('not', r.yontem === 'basit'
      ? 'Basit faiz: ' + fmt(sure) + ' ' + BIRIM[r.birim] + gunNot + '.'
      : 'Bileşik faiz: ' + KAP_AD[r.kap] + ' kapitalizasyon, ' + fmt(r.donem) + ' dönem' + gunNot + '. Kesirli son dönem basit faizle eklenir.');
    if (r.yontem === 'bilesik') {
      body.replaceChildren(...r.rows.map((x) => {
        const tr = document.createElement('tr');
        tr.append(C.td(x.no + (x.kist ? ' (kıst)' : '')), C.td(C.tl(C.round2(x.bas)), 'r'), C.td(C.tl(C.round2(x.brut)), 'r'), C.td(C.tl(C.round2(x.stopaj)), 'r'), C.td(C.tl(C.round2(x.net)), 'r'), C.td(C.tl(C.round2(x.son)), 'r'));
        return tr;
      }));
      wrap.hidden = false;
    } else {
      body.replaceChildren(); wrap.hidden = true;
    }
    last = r;
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  const csvBtn = document.querySelector('[data-plan-wrap] [data-csv]');
  if (csvBtn) csvBtn.addEventListener('click', () => {
    if (!last) calc(); if (!last || last.yontem !== 'bilesik') return;
    C.csv('bilesik-faiz-tablosu.csv', [['Dönem', 'Dönem başı', 'Brüt faiz', 'Stopaj', 'Net faiz', 'Dönem sonu'],
      ...last.rows.map((x) => [x.no + (x.kist ? ' (kıst)' : ''), C.tl(C.round2(x.bas)), C.tl(C.round2(x.brut)), C.tl(C.round2(x.stopaj)), C.tl(C.round2(x.net)), C.tl(C.round2(x.son))])]);
  });
  toggle();
  if (f.anapara.value) calc();
})();
