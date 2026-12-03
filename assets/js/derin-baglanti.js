/* Site araması derin bağlantısı: adresteki çapanın (#sss-3, #hp-600 …) hedefini görünür kılar.
   - <details> (araç SSS'si) ise açar; kapalı bir <details> içindeyse onu da açar.
   - Hedefi .capa-hedef ile işaretler (CSS: main.css; JS'siz durumda :target aynı görünümü verir) ve ortalar.
   Tablo süzgeci (tablo-suzgec.js) ?ara= ile satırları süzdüyse ve hedef satır gizliyse o betik süzgeci kaldırır.
   Sayfaya defer ile eklenir: app/views/pages/tool.php (SSS varsa), page.php, takvim.php (#t-), kurumlar.php (#kurum-). yalnız sınıf/öznitelik değişir; CSP uyumlu. */
(() => {
  'use strict';
  let onceki = null;
  const uygula = () => {
    let id = '';
    try { id = decodeURIComponent(location.hash.slice(1)); } catch (e) { return; }
    if (!/^(sss|hp|am|dv|p|tufe|yiufe|dh|fs|mk|tsh|tsb|tst|tso|t|kurum)-[A-Za-z0-9_-]{1,80}$/.test(id)) return;
    const el = document.getElementById(id);
    if (!el) return;
    for (let d = el.parentElement; d; d = d.parentElement) if (d.tagName === 'DETAILS') d.open = true;
    if (el.tagName === 'DETAILS') el.open = true;
    if (onceki && onceki !== el) onceki.classList.remove('capa-hedef');
    el.classList.add('capa-hedef');
    onceki = el;
    if (!el.hidden) el.scrollIntoView({ block: 'center' });
  };
  window.addEventListener('hashchange', uygula);
  // tablo-suzgec.js (defer, sonra) ?ara= süzgecini kurduktan sonra çalışsın
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => setTimeout(uygula, 0));
  else setTimeout(uygula, 0);
})();
