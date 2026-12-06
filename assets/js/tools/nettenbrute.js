/* nettenbrute aracı istemci hesabı — app/tools/nettenbrute/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // Bordro::nettenYil ile birebir aynı arama (window.Bordro, maas/views/bordro-js.php).
  const root = document.querySelector('[data-nettenbrute]'); if (!root || !window.Calc || !window.Bordro) return;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), taban = root.querySelector('[data-taban]'), B = window.Bordro, C = window.Calc;
  const wrap = document.querySelector('[data-plan-wrap]'), cols = JSON.parse(document.getElementById('nb-cols').textContent);
  const p = B.params();
  // Hazine teşviki (açık üç seçenek; B.tesvik* = app/tools/maas/Tesvik.php): gereken brütü değiştirmez, yalnız işveren maliyetini
  const isyeriEl = f.querySelector('[aria-labelledby="nb-isyeri-lbl"]'), notEl = root.querySelector('[data-tesvik-not]'), adEl = root.querySelector('[data-tesvik-ad]');
  const FR = window.Formul ? window.Formul.arac('nettenbrute') : null; // yayındaki formül (Yönetim → Hesaplama formülleri)
  let last = null, timer = 0;
  const out = (sel, v) => { const el = root.querySelector(sel); if (el) el.textContent = C.tl(v) + '\u00a0TL'; };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #nettenbrute-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('nettenbrute-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['nettenbrute-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const calc = () => {
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ taban.hidden = true; last = null; B.clear(root, wrap); valid();
    const isyeri = B.tesvikSecim(f);
    if (isyeri) { notEl.textContent = B.tesvikUygulanan(isyeri, p); adEl.textContent = B.tesvikEtiket(isyeri, p); }
    const net = C.num(f.net.value); if (net === null) return;
    const fail = (m, x) => { err.textContent = m; err.hidden = false; inv(x); };
    if (isyeri === null) return fail(B.TESVIK_HATA, isyeriEl);
    const puan = B.tesvikPuan(isyeri, p);
    if (Number.isNaN(net)) return fail('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 40.000,00).', f.net);
    if (puan < 0 || puan > p.sgkIsveren) return fail('Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.', isyeriEl);
    // Yayındaki formül (Formulden::nettenbrute ile aynı girdiler) varsa hesap onunla; yoksa / bozuksa B.nettenYil (yedek).
    let res = null;
    if (FR) {
      let R;
      try { R = FR.hesapla(Object.assign({ hedef_net: net, puan }, B.formulParametre(p)), C.params); } catch (e) { return fail(e.message, e.alan ? (e.alan === 'puan' || e.alan === 'isyeri' ? isyeriEl : f.elements[e.alan] || null) : null); }
      if (R === null && FR.sunucuda) return; // süre sınırı: hesap sunucuda (form gönderilir)
      if (R) { res = B.formulYil(R, 12); if (res && !(res.rows = B.formulPlan(R.aylar, B.SATIR.concat(['hedef'])))) res = null; }
    }
    if (!res) { try { res = B.nettenYil(Array(12).fill(net), p, puan); } catch (e) { return fail(e.message, /^Net ücret/.test(e.message) ? f.net : null); } }
    const r = res.rows[0];
    out('[data-o="brut"]', r.brut); out('[data-o="net"]', r.net); out('[data-o="maliyet"]', r.maliyet); out('[data-o="brut12"]', res.rows[11].brut);
    out('[data-t="brut"]', res.toplam.brut); out('[data-t="ort"]', res.toplam.brut / 12); out('[data-t="maliyet"]', res.toplam.maliyet);
    B.draw(wrap, res, cols);
    if (B.tabanAlti(res.rows, p).length) { taban.textContent = B.tabanUyari(p); taban.hidden = false; }
    last = res;
  };
  const later = () => { clearTimeout(timer); timer = setTimeout(calc, 150); };
  f.addEventListener('input', later); f.addEventListener('change', later);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  root.querySelector('[data-csv]').addEventListener('click', () => { if (!last) calc(); if (last) B.csv('netten-brute-maas-tablosu.csv', last, cols); });
  if (f.net.value) calc();
});
