/* vergidairesi aracı — app/tools/vergidairesi/views/index.php (scripts bölümü, defer).
   Süzme ve sayfalama tek yerde, sunucuda (App\Tools\Vergidairesi\Rehber). Form değiştikçe aynı adres ?parca=1 ile istenir;
   yanıt yalnız views/sonuc.php bölümüdür ve yerine konur. Tam liste sayfaya inmez. Adres satırı değiştirilmez
   (history.replaceState yok); "Bağlantıyı paylaş" için geçerli sayfa gizli "sayfa" alanında tutulur.
   JS kapalıyken form ve sayfa bağlantıları normal GET ile çalışır. Eşleşen sözcük vurgusu (<mark>) ve "Bunu mu demek
   istediniz?" önerisi sunucu HTML'inde gelir (Rehber::vurguTerimleri, Rehber::oneri); öneri bağlantısı burada yerinde uygulanır. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-vergidairesi]');
  if (!root || !window.fetch) return;
  const form = root.querySelector('form');
  const canli = root.querySelector('[data-vd-canli]');
  // pages/tool.php form adresine #sonuc ekler (JS kapalıyken sonuca atlar); sorgu parçası ondan önce gelmeli
  const base = (form.getAttribute('action') || location.pathname).split('#')[0];
  const sayfaAlan = document.createElement('input');
  sayfaAlan.type = 'hidden'; sayfaAlan.name = 'sayfa'; sayfaAlan.value = '';
  form.append(sayfaAlan);

  const sorgu = () => {
    const p = new URLSearchParams();
    new FormData(form).forEach((v, k) => { const s = String(v).trim(); if (s !== '') p.set(k, s); });
    return p;
  };
  let ctrl = null, zaman = 0, canliZaman = 0, son = sorgu().toString();

  const yukle = async (odakla) => {
    const p = sorgu(), qs = p.toString();
    if (qs === son && !odakla) return;
    son = qs;
    if (ctrl) ctrl.abort();
    ctrl = new AbortController();
    const eski = root.querySelector('[data-vd-sonuc]');
    if (eski) eski.setAttribute('aria-busy', 'true');
    p.set('parca', '1');
    let html;
    try {
      const r = await fetch(base + '?' + p.toString(), { signal: ctrl.signal, credentials: 'same-origin', headers: { Accept: 'text/html' } });
      if (!r.ok) throw new Error(String(r.status));
      html = await r.text();
    } catch (e) {
      if (e.name === 'AbortError') return;
      son = null; // bağlantı hatası: aynı sorgu yeniden denenebilsin
      if (eski) eski.removeAttribute('aria-busy');
      if (canli) canli.textContent = 'Sonuçlar yüklenemedi. Bağlantınızı kontrol edip yeniden deneyin.';
      return;
    }
    const t = document.createElement('template');
    t.innerHTML = html; // sunucunun kaçışlanmış (e()) şablon çıktısı
    const yeni = t.content.querySelector('[data-vd-sonuc]'), simdiki = root.querySelector('[data-vd-sonuc]');
    if (!yeni || !simdiki) return;
    simdiki.replaceWith(yeni);
    if (odakla) {
      yeni.setAttribute('tabindex', '-1');
      yeni.focus({ preventScroll: true });
      yeni.scrollIntoView({ block: 'start', behavior: 'smooth' });
    }
    // Ekran okuyucu her tuşta konuşmasın: sayaç kısa gecikmeyle duyurulur
    clearTimeout(canliZaman);
    canliZaman = setTimeout(() => { if (canli) canli.textContent = yeni.dataset.sayi || ''; }, 400);
  };
  const filtreDegisti = (gecikmeli) => {
    sayfaAlan.value = '';
    clearTimeout(zaman);
    if (gecikmeli) zaman = setTimeout(() => yukle(false), 250); else yukle(false);
  };

  form.addEventListener('input', (e) => { if (e.target.name === 'q') filtreDegisti(true); });
  form.addEventListener('change', (e) => { if (e.target.name === 'il') filtreDegisti(false); });
  form.addEventListener('submit', (e) => { e.preventDefault(); clearTimeout(zaman); yukle(false); });
  root.addEventListener('click', (e) => {
    // "Bunu mu demek istediniz?" bağlantısı: öneriyi arama kutusuna yazıp sonucu yerinde yenile
    const o = e.target.closest('a[data-vd-oneri]');
    if (o && !(e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0)) {
      e.preventDefault();
      const kutu = form.querySelector('input[name="q"]');
      if (kutu) { kutu.value = o.dataset.vdOneri || ''; kutu.focus(); }
      clearTimeout(zaman);
      filtreDegisti(false);
      return;
    }
    const a = e.target.closest('a[data-vd-sayfa]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
    e.preventDefault();
    sayfaAlan.value = a.dataset.vdSayfa === '1' ? '' : a.dataset.vdSayfa;
    clearTimeout(zaman);
    yukle(true);
  });
});
