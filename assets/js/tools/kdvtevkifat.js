/* kdvtevkifat aracı istemci hesabı — app/tools/kdvtevkifat/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="kdvtevkifat-js"> bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const J = JSON.parse(document.getElementById('kdvtevkifat-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // app/tools/kdvtevkifat/Calculator.php ile birebir aynı hesap.
  const root = document.querySelector('[data-kdvtev]'); if (!root || !window.Calc) return;
  const { num, round2: r, tl } = window.Calc;
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('kdvtevkifat') : null;
  const ALAN = ['matrah', 'kdv', 'tevkifat', 'saticiKdv', 'toplam', 'odenecek', 'sinirAlti'];
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), altSinir = parseFloat(root.dataset.sinir) || 0;
  let kodlar = {}; try { kodlar = JSON.parse(document.getElementById('kdvtev-kodlar').textContent || '{}'); } catch (_) { kodlar = {}; }
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const clear = () => ['matrah', 'kdv', 'tevkifat', 'saticiKdv', 'toplam', 'odenecek', 'odenecek2'].forEach((k) => set(k, '—'));
  // Hatalı alanı işaretle / temizle (sunucudaki $hataMap ile aynı tablo; aria-describedby → #kdvtevkifat-hata-js).
  const HM = J.HM;
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('kdvtevkifat-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['kdvtevkifat-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => { const x = f.elements[n]; return x instanceof RadioNodeList ? (x[0] && (x[0].closest('[role="radiogroup"]') || x[0])) : x; };
  const mark = (m) => { const k = Object.keys(HM).find((p) => m.startsWith(p)); if (k) HM[k].forEach((n) => inv(fld(n))); };
  const calc = () => {
    err.hidden = true; valid();
    const kod = f.kod.value; if (kod && kodlar[kod]) f.pay.value = String(kodlar[kod]);
    const t = num(f.tutar.value), oran = parseInt(f.oran.value, 10), pay = parseInt(f.pay.value, 10), dahil = f.tip.value === 'dahil';
    root.querySelector('[data-o-oran]').textContent = '%' + oran; root.querySelector('[data-o-pay]').textContent = pay + '/10';
    const fail = (m) => { err.textContent = m; err.hidden = false; mark(m); clear(); root.querySelector('[data-o-sinir]').hidden = true; };
    const srvErr = f.querySelector('.alert-error:not([data-err])'); if (srvErr) { srvErr.hidden = true; f.removeAttribute('aria-describedby'); }
    if (t === null) { clear(); root.querySelector('[data-o-sinir]').hidden = true; return; }
    if (Number.isNaN(t)) return fail('Tutarı yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).');
    const goster = (o, sinirAlti) => {
      o.odenecek2 = o.odenecek;
      Object.entries(o).forEach(([k, val]) => set(k, tl(val) + '\u00a0TL'));
      root.querySelector('[data-o-sinir]').hidden = !sinirAlti;
    };
    if (FR) {
      let R;
      try { R = FR.hesapla({ tutar: t, tip: dahil ? 'dahil' : 'haric', oran, pay, altSinir, sinir: f.sinir.checked ? 1 : 0 }, window.Calc.params); } catch (e) { return fail(e.message); }
      if (R && ALAN.every((k) => typeof R[k] === 'number')) {
        return goster({ matrah: R.matrah, kdv: R.kdv, tevkifat: R.tevkifat, saticiKdv: R.saticiKdv, toplam: R.toplam, odenecek: R.odenecek }, R.sinirAlti === 1);
      }
    }
    if (!(t > 0) || t > 1e13) return fail('Tutarı girin (0\'dan büyük olmalı).');
    if (![1, 10, 20].includes(oran)) return fail('KDV oranı %1, %10 veya %20 olmalıdır.');
    if (!(pay >= 1 && pay <= 10)) return fail('Tevkifat oranı 1/10 ile 10/10 arasında olmalıdır.');
    let matrah, kdv, toplam;
    if (dahil) { toplam = r(t); matrah = r(t / (1 + oran / 100)); kdv = r(toplam - matrah); }
    else { matrah = r(t); kdv = r(matrah * oran / 100); toplam = r(matrah + kdv); }
    const sinirAlti = f.sinir.checked && pay < 10 && toplam <= altSinir;
    const tev = sinirAlti ? 0 : r(kdv * pay / 10);
    goster({ matrah, kdv, tevkifat: tev, saticiKdv: r(kdv - tev), toplam, odenecek: r(toplam - tev) }, sinirAlti);
  };
  f.pay.addEventListener('change', () => { if (f.kod.value && kodlar[f.kod.value] !== parseInt(f.pay.value, 10)) f.kod.value = ''; });
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  // Sunucu girdi hatası gösterdiyse (ör. URL'de geçersiz kod/oran) ilk yüklemede varsayılanlarla hesaplayıp hatayı gölgeleme.
  if (f.tutar.value && !f.querySelector('.alert-error:not([data-err])')) calc();
});
