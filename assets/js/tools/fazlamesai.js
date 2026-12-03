/* fazlamesai aracı istemci hesabı — app/tools/fazlamesai/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // FazlaMesai::hesapla ile birebir aynı hesap (app/tools/fazlamesai/FazlaMesai.php).
  const root = document.querySelector('[data-fazlamesai]'); if (!root || !window.Calc || !window.Bordro) return;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), warn = root.querySelector('[data-warn]');
  const B = window.Bordro, C = window.Calc, p = B.params(), aylikSaat = parseFloat(root.dataset.aylikSaat), sinir = +root.dataset.sinir, r2 = C.round2;
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('fazlamesai') : null;
  const ALAN = ['saatlik', 'saatlik50', 'saatlik25', 'fazlaCalisma', 'fazlaSure', 'brut', 'kumulatif', 'sgk', 'issizlik', 'gv', 'damga', 'net'];
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = C.tl(v) + '\u00a0TL'; };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #fazlamesai-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('fazlamesai-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['fazlamesai-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const calc = () => {
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ warn.hidden = true; B.clear(root, null); valid();
    const aylik = C.num(f.brut.value); if (aylik === null) return;
    const s50 = C.num(f.saat50.value) ?? 0, s25 = C.num(f.saat25.value) ?? 0, kumIn = C.num(f.kum.value);
    const fail = (m, x) => { err.textContent = m; err.hidden = false; inv(x); };
    if ([aylik, s50, s25].some(Number.isNaN) || (kumIn !== null && Number.isNaN(kumIn))) return fail('Tutar ve saatleri yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00 ya da 7,5).', [[aylik, f.brut], [s50, f.saat50], [s25, f.saat25], [kumIn, f.kum]].filter(([x]) => Number.isNaN(x)).map(([, el]) => el));
    let R = null;
    if (FR) {
      try {
        R = FR.hesapla({ aylik, saat50: s50, saat25: s25, kum_var: kumIn === null ? 0 : 1, kumulatif: kumIn ?? 0, aylik_saat: aylikSaat,
          tavan: p.tavan, sgk_isci: p.sgkIsci, issizlik_isci: p.issizlikIsci, damga_binde: p.damgaBinde }, C.params);
      } catch (e) {
        // Hatalı alan: koddaki kuralların ilk sağlanmayanı
        const alan = !(aylik > 0) || aylik > 1e8 ? f.brut : (s50 < 0 || s50 > 1000 ? f.saat50 : (s25 < 0 || s25 > 1000 ? f.saat25
          : (s50 + s25 <= 0 ? [f.saat50, f.saat25] : (kumIn !== null && (kumIn < 0 || kumIn > 1e10) ? f.kum : null))));
        return fail(e.message, alan);
      }
      if (R && !ALAN.every((x) => typeof R[x] === 'number')) R = null;
    }
    if (R) {
      Object.entries({ ...R, brut2: R.brut }).forEach(([k, v]) => out(k, v));
      warn.hidden = !(s50 + s25 > sinir);
      return;
    }
    if (!(aylik > 0)) return fail('Aylık brüt ücreti girin (0\'dan büyük olmalı).', f.brut);
    if (aylik > 1e8) return fail('Aylık brüt ücret en fazla 100.000.000\u00a0TL olabilir.', f.brut);
    if (s50 < 0 || s25 < 0 || s50 > 1000 || s25 > 1000) return fail('Saat sayıları 0 ile 1.000 arasında olmalıdır.', [(s50 < 0 || s50 > 1000) && f.saat50, (s25 < 0 || s25 > 1000) && f.saat25].filter(Boolean));
    if (s50 + s25 <= 0) return fail('Fazla çalışma ya da fazla sürelerle çalışma saatini girin.', [f.saat50, f.saat25]);
    if (kumIn !== null && (kumIn < 0 || kumIn > 1e10)) return fail('Kümülatif matrah 0 ya da pozitif bir tutar olmalıdır.', f.kum);
    const saatlik = aylik / aylikSaat, fc = r2(saatlik * 1.5 * s50), fs = r2(saatlik * 1.25 * s25), brut = r2(fc + fs);
    const kum = kumIn ?? B.ay(aylik, 1, 0, p).gvMatrah;
    const sgkMatrah = Math.max(0, Math.min(aylik + brut, p.tavan) - Math.min(aylik, p.tavan));
    const sgk = r2(sgkMatrah * p.sgkIsci / 100), issizlik = r2(sgkMatrah * p.issizlikIsci / 100), gvMatrah = r2(brut - sgk - issizlik);
    const gv = r2(C.incomeTaxCumulative(kum, gvMatrah, 'ucret')), damga = r2(brut * p.damgaBinde / 1000);
    const o = { saatlik: r2(saatlik), saatlik50: r2(saatlik * 1.5), saatlik25: r2(saatlik * 1.25), fazlaCalisma: fc, fazlaSure: fs, brut, brut2: brut,
      kumulatif: r2(kum), sgk, issizlik, gv, damga, net: r2(brut - sgk - issizlik - gv - damga) };
    Object.entries(o).forEach(([k, v]) => out(k, v));
    warn.hidden = !(s50 + s25 > sinir);
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.brut.value) calc();
});
