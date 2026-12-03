/* asgariucret aracı istemci hesabı — app/tools/asgariucret/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // Asgari::dokum ile birebir aynı hesap (app/tools/asgariucret/Asgari.php).
  const root = document.querySelector('[data-asgari]'); if (!root || !window.Calc || !window.Bordro) return;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), B = window.Bordro, C = window.Calc, p = B.params();
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulama ve döküm tutarları onunla; yoksa/bozuksa Bordro ile yedek hesap.
  const FR = window.Formul ? window.Formul.arac('asgariucret') : null;
  const CIK = ['brut', 'sgk', 'issizlik', 'gv', 'damga', 'net', 'gunlukBrut', 'gunlukNet', 'saatlikBrut', 'saatlikNet',
    'sgkIsverenTesvikli', 'sgkIsverenTesviksiz', 'issizlikIsveren', 'maliyetTesvikli', 'maliyetTesviksiz'];
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = C.tl(v) + '\u00a0TL'; };
  const calc = () => {
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ f.puan.removeAttribute('aria-invalid'); f.puan.removeAttribute('aria-describedby');
    const puan = C.num(f.puan.value);
    const fail = (m) => { err.textContent = m; err.hidden = false; f.puan.setAttribute('aria-invalid', 'true'); f.puan.setAttribute('aria-describedby', 'asgariucret-hata-js'); ['sgkIsverenTesvikli', 'maliyetTesvikli'].forEach((k) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = '—'; }); };
    if (puan === null || Number.isNaN(puan)) return fail('Teşvik puanını yalnızca rakam ve ondalık için virgülle girin (ör. 5 ya da 2,5).');
    if (FR) {
      let R;
      try {
        R = FR.hesapla({ tesvik_puani: Number.isFinite(puan) ? puan : -1, asgari: p.asgari, sgk_isci_orani: p.sgkIsci, issizlik_isci_orani: p.issizlikIsci,
          sgk_isveren_orani: p.sgkIsveren, issizlik_isveren_orani: p.issizlikIsveren, sgk_tavani: p.tavan, damga_binde: p.damgaBinde }, C.params);
      } catch (e) { return fail(e.message); }
      if (R && CIK.every((k) => typeof R[k] === 'number')) {
        CIK.forEach((k) => out(k, R[k]));
        out('net2', R.net); out('brut3', R.brut); out('brut4', R.brut); out('issizlikIsveren2', R.issizlikIsveren);
        return;
      }
    }
    if (puan < 0 || puan > p.sgkIsveren) return fail('Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.');
    const t = B.ay(p.asgari, 1, 0, p, puan), z = B.ay(p.asgari, 1, 0, p, 0);
    ['brut', 'sgk', 'issizlik', 'gv', 'damga', 'net'].forEach((k) => out(k, t[k]));
    out('net2', t.net); out('brut3', t.brut); out('brut4', t.brut);
    out('gunlukBrut', C.round2(p.asgari / 30)); out('gunlukNet', C.round2(t.net / 30));
    out('saatlikBrut', C.round2(p.asgari / 225)); out('saatlikNet', C.round2(t.net / 225));
    out('sgkIsverenTesvikli', t.sgkIsveren); out('sgkIsverenTesviksiz', z.sgkIsveren);
    out('issizlikIsveren', t.issizlikIsveren); out('issizlikIsveren2', t.issizlikIsveren);
    out('maliyetTesvikli', t.maliyet); out('maliyetTesviksiz', z.maliyet);
  };
  f.addEventListener('input', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
});
