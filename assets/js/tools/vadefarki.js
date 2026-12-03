/* Vade Farkı Hesaplama — app/tools/vadefarki/Calculator.php ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-vadefarki]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const tlx = (n) => C.tl(n) + '\u00a0TL';
  const ORANLAR = (root.dataset.oranlar || '').split(',').filter(Boolean).map(Number);
  const oranMetni = () => { const p = ORANLAR.map((o) => '%' + o), son = p.pop(); return (p.length ? p.join(', ') + ' veya ' : '') + son; };
  const AZAMI_GUN = 36500;
  root.querySelectorAll('[data-js-hide]').forEach((el) => { el.hidden = true; });

  // Calculator::gunNo karşılığı: geçersiz veya 1900–2200 dışı → null
  const gunNo = (iso) => { const d = C.date(iso); if (!d) return null; const y = d.getUTCFullYear(); if (y < 1900 || y > 2200) return null; return Math.floor(d.getTime() / 86400000); };
  const gunFarki = (vade, odeme) => {
    const a = gunNo(vade); if (a === null) throw new Error('Vade tarihini seçin.');
    const b = gunNo(odeme); if (b === null) throw new Error('Ödeme tarihini seçin.');
    if (b <= a) throw new Error('Ödeme tarihi vade tarihinden sonra olmalıdır; erken ödemede vade farkı doğmaz.');
    return b - a;
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa ilk beş doğrulama ve hesap onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  // Girdi eşlemesi Calculator::hesap ile aynı: boş / sonlu olmayan / 10¹⁸'i aşan sayı −1. KDV oranı listesi denetimi formülden sonra.
  const FR = window.Formul ? window.Formul.arac('vadefarki') : null;
  const CIKTI = ['vade_farki', 'matrah', 'kdv', 'fatura_toplami', 'genel_toplam', 'donem_orani'];
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g); } catch (e) { throw new Error(e.message); }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };
  const hesap = (tutar, oran, tip, gun, kdvMod, ko) => {
    const F = formul({ tutar: sn(tutar), oran: sn(oran), tip, gun: sn(gun), kdv_mod: kdvMod, kdv_orani: sn(ko) });
    if (F) {
      if (!ORANLAR.includes(ko)) throw new Error('KDV oranı ' + oranMetni() + ' olmalıdır.');
      return { gun, vf: F.vade_farki, matrah: F.matrah, kdv: F.kdv, fatura: F.fatura_toplami, toplam: F.genel_toplam, donemOrani: F.donem_orani };
    }
    if (tutar === null || !Number.isFinite(tutar) || tutar <= 0 || tutar > 1e13) throw new Error('Tutarı girin (0\'dan büyük olmalı).');
    if (tip !== 'aylik' && tip !== 'yillik') throw new Error('Oranın aylık mı yıllık mı olduğunu seçin.');
    if (oran === null || !Number.isFinite(oran) || oran <= 0 || oran > 1000) throw new Error('Vade farkı oranını girin (0\'dan büyük, en fazla %1.000).');
    if (gun === null || gun < 1 || gun > AZAMI_GUN) throw new Error('Gün sayısını 1 ile ' + C.tl(AZAMI_GUN, 0) + ' arasında tam sayı olarak girin.');
    if (kdvMod !== 'ekle' && kdvMod !== 'dahil') throw new Error('KDV uygulamasını seçin.');
    if (!ORANLAR.includes(ko)) throw new Error('KDV oranı ' + oranMetni() + ' olmalıdır.');
    const vf = tutar * oran / 100 * gun / (tip === 'aylik' ? 30 : 365);
    let matrah, kdv;
    if (kdvMod === 'ekle') { matrah = vf; kdv = vf * ko / 100; } else { matrah = vf / (1 + ko / 100); kdv = vf - matrah; }
    const fatura = matrah + kdv;
    return { gun, vf, matrah, kdv, fatura, toplam: tutar + fatura, donemOrani: vf / tutar * 100 };
  };
  const alanlar = () => {
    const t = f.sure.value === 'tarih';
    root.querySelector('[data-f="gun"]').hidden = t; root.querySelector('[data-f="tarih"]').hidden = !t;
    if (t) { f.gun.removeAttribute('aria-required'); f.vade.setAttribute('aria-required', 'true'); f.odeme.setAttribute('aria-required', 'true'); } else { f.gun.setAttribute('aria-required', 'true'); f.vade.removeAttribute('aria-required'); f.odeme.removeAttribute('aria-required'); }
    out('kdvoran', '%' + parseInt(f.kdvoran.value, 10));
  };
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('vadefarki-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach(inv); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['vadefarki-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const temizle = () => { ['fatura', 'gun', 'donem', 'vf', 'matrah', 'kdv', 'fatura2', 'toplam'].forEach((k) => out(k, '—')); };
  const calc = () => {
    alanlar(); err.hidden = true; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) ssr.remove();
    const tarihli = f.sure.value === 'tarih';
    const ts = f.tutar.value.trim(), os = f.oran.value.trim(), gs = f.gun.value.trim(), vs = f.vade.value.trim(), ps = f.odeme.value.trim();
    if (!ts && !os && !(tarihli ? (vs || ps) : gs)) { temizle(); return; }
    const t = C.num(ts), o = C.num(os);
    try {
      if ((t !== null && Number.isNaN(t)) || (o !== null && Number.isNaN(o))) throw new Error('Tutar ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 1.250,50).');
      const gun = tarihli ? gunFarki(vs, ps) : (/^\d{1,6}$/.test(gs) ? parseInt(gs, 10) : null);
      const r = hesap(t, o, f.tip.value, gun, f.kdv.value, parseInt(f.kdvoran.value, 10));
      out('fatura', tlx(r.fatura)); out('fatura2', tlx(r.fatura)); out('gun', r.gun + ' gün'); out('donem', '%' + C.tl(r.donemOrani));
      out('vf', tlx(r.vf)); out('matrah', tlx(r.matrah)); out('kdv', tlx(r.kdv)); out('toplam', tlx(r.toplam));
    } catch (e) {
      temizle(); err.textContent = e.message; err.hidden = false;
      const m = e.message;
      inv(m.startsWith('Tutarı') ? f.tutar : m.startsWith('Vade farkı oranını') ? f.oran : m.startsWith('Gün sayısını') ? f.gun
        : m.startsWith('Vade tarihini') ? f.vade : m.startsWith('Ödeme tarihi') ? f.odeme : m.startsWith('KDV oranı') ? f.kdvoran
        : m.startsWith('Tutar ve oranı') ? [Number.isNaN(t) && f.tutar, Number.isNaN(o) && f.oran].filter(Boolean) : null);
    }
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  alanlar();
  if (f.tutar.value || f.oran.value) calc();
});
