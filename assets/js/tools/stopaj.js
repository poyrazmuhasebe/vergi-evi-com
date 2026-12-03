/* stopaj aracı istemci hesabı — app/tools/stopaj/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/stopaj/Calculator.php ile birebir aynı hesap ve hata metinleri. Oranlar #stopaj-data JSON bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-stopaj]'); if (!root || !window.Calc) return;
  const J = JSON.parse(document.getElementById('stopaj-data').textContent);
  const C = window.Calc, f = root.querySelector('form');
  const HM = J.HM, OR = J.oranlar, TR = J.turler, KDV = J.kdv.map(Number);
  const E = {
    bicim: 'Tutarı ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 10.000,00).',
    tur: 'Ödeme türünü seçin.',
    yon: 'Hesap yönü brüt veya net tutar olmalıdır.',
    tutar: 'Tutarı girin (0\'dan büyük olmalı).',
    oran: 'Stopaj oranı 0 veya daha büyük, 100\'den küçük olmalıdır.',
    oranBos: 'Stopaj oranını girin.',
    kdv: 'KDV oranını listeden seçin.',
  };
  const rk = (x) => Math.floor(x + 0.5 + 1e-6);
  const has = (o, k) => Object.prototype.hasOwnProperty.call(o, k);
  const set = (sel, t) => { const el = root.querySelector(sel); if (el) el.textContent = t; };
  const radio = (n) => { const x = f.querySelector('[name="' + n + '"]:checked'); return x ? x.value : ''; };
  // "Tutarı ve oranı" biçim hatasında yalnız sayı olmayan alan işaretlenir (sunucudaki görünümle aynı).
  const bozuk = (n) => { const v = C.num(f.elements[n].value); return v === null || Number.isNaN(v); };
  const alanlar = (m) => { const k = Object.keys(HM).find((p) => m.startsWith(p)); return k ? HM[k].filter((n) => k !== 'Tutarı ve oranı' || bozuk(n)) : []; };

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('stopaj') : null;
  const ALAN = ['brut', 'stopaj', 'net', 'kdvOrani', 'kdv', 'odenecek'];
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) ? x : -1);
  const hesapla = (tur, yon, tutar, ozelOran, kdvOrani) => {
    if (FR) {
      const oranF = tur === 'diger' ? ozelOran : (has(OR, tur) ? OR[tur] : null);
      const R = FR.hesapla({ tur, yon, tutar: sn(tutar), oran: sn(oranF), kdv_orani: sn(kdvOrani) }, C.params); // doğrulama hatası mesajıyla fırlar
      if (R && ALAN.every((k) => typeof R[k] === 'number')) return Object.assign({ oran: oranF }, R);
    }
    if (!has(TR, tur)) throw new Error(E.tur);
    if (yon !== 'brut' && yon !== 'net') throw new Error(E.yon);
    if (!Number.isFinite(tutar) || tutar <= 0 || tutar > 1e12) throw new Error(E.tutar);
    const oran = tur === 'diger' ? ozelOran : (has(OR, tur) ? OR[tur] : null);
    if (oran === null || !Number.isFinite(oran) || oran < 0 || oran >= 100) throw new Error(E.oran);
    if (!Number.isFinite(kdvOrani) || kdvOrani < 0 || kdvOrani > 100) throw new Error(E.kdv);
    const k = TR[tur][2] ? kdvOrani / 100 : 0, s = oran / 100, x = tutar * 100;
    const brut = rk(yon === 'brut' ? x : x / (1 - s)), stopaj = rk(brut * s), kdv = rk(brut * k), net = brut - stopaj;
    return { oran, brut: brut / 100, stopaj: stopaj / 100, net: net / 100, kdvOrani: k * 100, kdv: kdv / 100, odenecek: (net + kdv) / 100 };
  };

  const kiraNot = root.querySelector('[data-kira-kdv-not]');
  if (kiraNot && J.kiraKdvNot) kiraNot.textContent = J.kiraKdvNot;
  const kdvSatir = (goster) => {
    root.querySelectorAll('[data-kdv-satir]').forEach((tr) => { tr.hidden = !goster; });
    // Gerçek kişiden işyeri kiralamada (GMSİ) KDV kiracıca tamamen tevkif edilir: not PHP ile aynı koşulda görünür
    if (kiraNot) kiraNot.hidden = !(goster && f.tur.value === 'kira');
  };
  const calc = () => {
    const tur = f.tur.value, yon = radio('yon'), kdvUygun = has(TR, tur) && TR[tur][2];
    root.querySelector('[data-oran-alan]').hidden = tur !== 'diger';
    root.querySelector('[data-kdv-alan]').hidden = !kdvUygun;
    f.kdv.disabled = !f.kdvli.checked;
    set('[data-o-ana-etiket]', yon === 'net' ? 'Brüt tutar (stopaj dahil)' : 'Alıcıya ödenecek net tutar');
    set('[data-o-dayanak]', (has(TR, tur) && TR[tur][1]) || '—');
    const oranGoster = tur === 'diger' ? C.num(f.oran.value) : (has(OR, tur) ? OR[tur] : null);
    set('[data-o-oran]', oranGoster !== null && Number.isFinite(oranGoster) ? C.pct(oranGoster) : '—');
    C.clearErrors(f);
    const temizle = (bos) => { ['ana', 'brut', 'stopaj', 'net', 'kdv', 'odenecek'].forEach((k) => set('[data-o="' + k + '"]', bos ? C.tl(0) + ' TL' : '—')); kdvSatir(false); };
    const fail = (m) => { C.markErrors(f, alanlar(m), m); temizle(false); };
    const t = C.num(f.tutar.value);
    if (t === null) return temizle(true);
    let r;
    try {
      if (!Number.isNaN(t) && tur === 'diger' && f.oran.value.trim() === '') throw new Error(E.oranBos);
      const oran = tur === 'diger' ? C.num(f.oran.value) : (has(OR, tur) ? OR[tur] : 0);
      if (Number.isNaN(t) || oran === null || Number.isNaN(oran)) throw new Error(E.bicim);
      let kdv = 0;
      if (f.kdvli.checked && kdvUygun) {
        const kv = f.kdv.value.trim();
        if (!/^\d+(\.\d+)?$/.test(kv) || !KDV.includes(Number(kv))) throw new Error(E.kdv);
        kdv = Number(kv);
      }
      r = hesapla(tur, yon, t, tur === 'diger' ? oran : null, kdv);
    } catch (e) { return fail(e.message); }
    set('[data-o="ana"]', C.tl(yon === 'net' ? r.brut : r.net) + ' TL');
    ['brut', 'stopaj', 'net', 'kdv', 'odenecek'].forEach((k) => set('[data-o="' + k + '"]', C.tl(r[k]) + ' TL'));
    set('[data-o-kdv-oran]', C.pct(r.kdvOrani));
    kdvSatir(r.kdvOrani > 0);
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
