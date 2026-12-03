/* damga aracı istemci hesabı — app/tools/damga/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/damga/Calculator.php ile birebir aynı hesap ve hata sırası.
  const root = document.querySelector('[data-damga]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]'), ust = parseFloat(root.dataset.ust);
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa vergi, üst sınır ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('damga') : null;
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = C.tl(v) + '\u00a0TL'; };
  const bt = (n) => String(Math.round(n * 10000) / 10000).replace('.', ',');
  const show = (tur) => {
    root.querySelector('[data-show="genel"]').hidden = tur === 'kira';
    root.querySelector('[data-show="kira"]').hidden = tur !== 'kira';
    root.querySelector('[data-show="ozel"]').hidden = tur !== 'ozel';
  };
  // Hata ya da boş girişte önceki sonuç ekranda kalmasın.
  const temizle = (bos) => {
    ['matrah', 'hesaplanan', 'vergi', 'vergi2'].forEach((k) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = bos ? C.tl(0) + '\u00a0TL' : '—'; });
    root.querySelector('[data-o-sinir]').hidden = true;
  };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #damga-hata-js).
  const strip = (el) => (el.getAttribute('aria-describedby') || '').split(' ').filter((x) => x && !x.startsWith('damga-hata'));
  const inv = (el) => { if (Array.isArray(el)) return el.forEach((y) => inv(y)); if (!el) return; el.setAttribute('aria-invalid', 'true'); el.setAttribute('aria-describedby', ['damga-hata-js'].concat(strip(el)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((el) => { el.removeAttribute('aria-invalid'); const d = strip(el); d.length ? el.setAttribute('aria-describedby', d.join(' ')) : el.removeAttribute('aria-describedby'); });
  const calc = () => {
    const tur = f.tur.value, opt = f.tur.selectedOptions[0];
    show(tur);
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ valid();
    const fail = (m, el) => { err.textContent = m; err.hidden = false; inv(el); temizle(false); };
    const tf = tur === 'kira' ? f.aylik : f.tutar;
    const t = C.num(tur === 'kira' ? f.aylik.value : f.tutar.value);
    if (t === null) return temizle(true);
    if (Number.isNaN(t)) return fail('Tutarı yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000,00).', tf);
    let matrah = t;
    if (tur === 'kira') {
      const sv = f.sure.value.trim(), ay = /^\d{1,4}$/.test(sv) ? parseInt(sv, 10) : 0;
      if (!(t > 0) || t > 1e12) return fail('Aylık kira tutarını girin (0\'dan büyük olmalı).', f.aylik);
      if (!(ay >= 1 && ay <= 1200)) return fail('Sözleşme süresi 1 ile 1200 ay arasında olmalıdır.', f.sure);
      matrah = Math.round(t * 100) * ay / 100;
    }
    const binde = opt.dataset.binde === '' ? C.num(f.oran.value) : parseFloat(opt.dataset.binde);
    if (opt.dataset.binde === '' && (binde === null || Number.isNaN(binde))) return fail('Diğer belge türü için binde oranı girin (ör. 9,48).', f.oran);
    let R = null;
    if (FR) {
      try { R = FR.hesapla({ matrah, binde, ust_sinir: ust }, C.params); } catch (e) {
        return fail(e.message, !(matrah > 0) || matrah > 1e13 ? tf : (opt.dataset.binde === '' && (!(binde > 0) || binde > 1000) ? f.oran : null));
      }
      if (R && !['hesaplanan', 'sinirli', 'vergi'].every((x) => typeof R[x] === 'number')) R = null;
    }
    if (!R) {
      if (!(matrah > 0) || matrah > 1e13) return fail('Belge tutarını girin (0\'dan büyük olmalı).', tf);
      if (!(binde > 0) || binde > 1000) return fail('Damga vergisi oranı binde 0 ile 1000 arasında olmalıdır.', opt.dataset.binde === '' ? f.oran : null);
      const hes = Math.floor(matrah * binde / 10 + 0.5 + 1e-6), sinir = Math.round(ust * 100);
      R = { hesaplanan: hes / 100, vergi: Math.min(hes, sinir) / 100, sinirli: hes > sinir ? 1 : 0 };
    }
    out('matrah', matrah); out('hesaplanan', R.hesaplanan); out('vergi', R.vergi); out('vergi2', R.vergi);
    root.querySelector('[data-o-binde]').textContent = 'binde ' + bt(binde);
    root.querySelector('[data-o-sinir]').hidden = R.sinirli === 0;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
