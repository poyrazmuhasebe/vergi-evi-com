/* smm aracı istemci hesabı — app/tools/smm/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="smm-js"> bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const J = JSON.parse(document.getElementById('smm-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // app/tools/smm/Calculator.php ile birebir aynı hesap.
  const root = document.querySelector('[data-smm]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const etiket = { brut: 'Brüt ücret', net: 'Net ücret (eline geçecek)', tahsil: 'Tahsil edilecek toplam' };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('smm') : null;
  const ALAN = ['brut', 'stopaj', 'net', 'kdv', 'tahsil'];
  const sn = (x) => (Number.isFinite(x) ? x : -1);
  const rk = (x) => Math.floor(x + 0.5 + 1e-6);
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = C.tl(v) + '\u00a0TL'; };
  const pct = (n) => '%' + String(n).replace('.', ',');
  // Hatalı alanı işaretle / temizle (sunucudaki $hataMap ile aynı tablo; aria-describedby → #smm-hata-js).
  const HM = J.HM;
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('smm-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['smm-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => { const x = f.elements[n]; return x instanceof RadioNodeList ? (x[0] && (x[0].closest('[role="radiogroup"]') || x[0])) : x; };
  const bozuk = (n) => { if (n === 'oran' && f.stopajsiz.checked) return false; const v = C.num(f.elements[n].value); return v === null || Number.isNaN(v); };
  const mark = (m) => { const k = Object.keys(HM).find((p) => m.startsWith(p)); if (k) HM[k].filter((n) => k !== 'Tutarı ve oranı' || bozuk(n)).forEach((n) => inv(fld(n))); };
  const calc = () => {
    const yon = f.yon.value, kdvO = parseInt(f.kdv.value, 10), stopajsiz = f.stopajsiz.checked;
    root.querySelector('[data-tutar-label]').textContent = etiket[yon];
    f.oran.disabled = stopajsiz;
    const t = C.num(f.tutar.value), oran = stopajsiz ? 0 : C.num(f.oran.value);
    err.hidden = true; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    // Hata ya da boş girişte önceki sonuç ekranda kalmasın.
    const temizle = (bos) => { ['brut', 'stopaj', 'net', 'kdv', 'tahsil', 'tahsil2'].forEach((k) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = bos ? C.tl(0) + '\u00a0TL' : '—'; }); };
    const fail = (m) => { err.textContent = m; err.hidden = false; mark(m); temizle(false); };
    if (t === null) return temizle(true);
    if (Number.isNaN(t) || oran === null || Number.isNaN(oran)) return fail('Tutarı ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 12.500,00).');
    let R = null;
    if (FR) {
      try { R = FR.hesapla({ yon, tutar: sn(t), stopaj_orani: sn(oran), kdv_orani: sn(kdvO) }, C.params); } catch (e) { return fail(e.message); }
      if (R && !ALAN.every((k) => typeof R[k] === 'number')) R = null;
    }
    if (!R) {
      if (!(t > 0) || t > 1e12) return fail('Tutarı girin (0\'dan büyük, en fazla 1 trilyon TL).');
      if (oran < 0 || oran >= 100) return fail('Stopaj oranı 0 ile 99 arasında olmalıdır.');
      const s = oran / 100, k = kdvO / 100, x = t * 100;
      const brut = rk(yon === 'brut' ? x : (yon === 'net' ? x / (1 - s) : x / (1 - s + k)));
      const stopaj = rk(brut * s), kdv = rk(brut * k), net = brut - stopaj;
      R = { brut: brut / 100, stopaj: stopaj / 100, net: net / 100, kdv: kdv / 100, tahsil: (net + kdv) / 100 };
    }
    ALAN.forEach((k) => out(k, R[k])); out('tahsil2', R.tahsil);
    root.querySelector('[data-o-oran]').textContent = pct(oran);
    root.querySelector('[data-o-kdv]').textContent = '%' + kdvO;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
