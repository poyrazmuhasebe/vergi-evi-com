/* Kurum numaraları (/kurum-numaralari) — "telefon rehberi" davranışı. Süzme kuralı tek yerde, sunucuda (KurumController::filter;
   arama KurumRehberi::ara / TextMatch). Bu betik:
   1) Anlık süzgeç: form değiştikçe aynı adres ?parca=1 ile istenir, yanıt yalnız partials/kurum-sonuc.php bölümüdür; yanıtlar
      sorgu başına bellekte tutulur (geri silmede/temizlemede ağ yok). Adres çubuğu history.replaceState ile güncellenir.
   2) Dizindeki "Tüm numaralar (N)" bağlantısı (?kurum=ID) düğmeye çevrilir; numaralar ?kurum=ID&parca=1 ile kartın içine açılır.
      Adres #kurum-N ise o kart açılır (site araması derin bağlantısı; derin-baglanti.js vurgular).
   3) Kopyala: her telefon bağlantısının yanına (sunucunun bastığı "Ara" bağlantısından sonra) düğme eklenir (JS'siz çalışmayacağı için sunucu basmaz); sonuç görünür ("Kopyalandı")
      ve ekran okuyucuya aria-live bölgesinden ([data-kr-duyuru]) bildirilir.
   Kurum sayfasında (/kurum-numaralari/{slug}) yalnız 3) çalışır. "Tüm numaralar" bağlantısı JS'siz kurum sayfasına gider.
   JS kapalıyken form, sayfa ve "Tüm numaralar" bağlantıları normal GET ile çalışır. Yalnız DOM/sınıf değişir; CSP uyumlu. */
(() => {
  'use strict';
  const form = document.querySelector('[data-kurum-filtre]');
  const sayi = document.querySelector('[data-kurum-sayi]');
  const duyuru = document.querySelector('[data-kr-duyuru]');
  const base = form ? form.getAttribute('action') : '';
  // Arama formundaki "Ara" düğmesi JS açıkken de görünür kalır (gizlemek arama kutusunu genişletip yerleşim kayması yaratıyordu; Enter/düğme anında süzer)

  // ---------------------------------------------------------------- kopyala
  const kopyalaVar = !!(navigator.clipboard && window.isSecureContext) || !!document.queryCommandSupported?.('copy');
  const zenginlestir = (kok) => {
    if (kopyalaVar) {
      kok.querySelectorAll('a[data-kr-tel]').forEach((a) => {
        // Sıra: numara · Ara (sunucu basar, .kr-cagri) · Kopyala. Ara yoksa Kopyala numaranın ardına gelir.
        const yer = a.nextElementSibling?.classList.contains('kr-cagri') ? a.nextElementSibling : a;
        if (yer.nextElementSibling?.classList.contains('kr-kopyala')) return;
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'kr-kopyala';
        b.textContent = 'Kopyala';
        b.dataset.tel = a.textContent.trim();
        b.setAttribute('aria-label', b.dataset.tel + ' numarasını kopyala');
        yer.after(b);
      });
    }
    if (form && window.fetch) kok.querySelectorAll('a[data-kr-ac]').forEach((a) => {
      const id = a.dataset.krAc;
      const b = document.createElement('button');
      b.type = 'button';
      b.className = a.className;
      b.dataset.krAc = id;
      b.dataset.href = a.getAttribute('href');
      b.textContent = a.textContent;
      b.dataset.metin = a.textContent;
      b.setAttribute('aria-expanded', 'false');
      b.setAttribute('aria-controls', 'kr-n-' + id);
      a.replaceWith(b);
    });
  };
  const bildir = (metin) => {
    if (!duyuru) return;
    duyuru.textContent = '';
    setTimeout(() => { duyuru.textContent = metin; }, 50); // aynı metin art arda da okunsun
  };
  const kopyala = async (metin) => {
    try {
      if (navigator.clipboard && window.isSecureContext) { await navigator.clipboard.writeText(metin); return true; }
    } catch (e) { /* yedek yola düş */ }
    const t = document.createElement('textarea');
    t.value = metin; t.setAttribute('readonly', ''); t.className = 'kr-gizli-alan';
    document.body.appendChild(t); t.select();
    let ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    t.remove();
    return ok;
  };

  const kopyalaTikla = async (k) => {
    const ok = await kopyala(k.dataset.tel || '');
    k.textContent = ok ? 'Kopyalandı' : 'Kopyalanamadı';
    k.classList.toggle('is-ok', ok);
    bildir(ok ? k.dataset.tel + ' panoya kopyalandı.' : 'Numara kopyalanamadı; elle seçip kopyalayın.');
    clearTimeout(k._z);
    k._z = setTimeout(() => { k.textContent = 'Kopyala'; k.classList.remove('is-ok'); }, 2000);
  };

  // ---------------------------------------------------------------- kartta tüm numaralar
  const ac = async (b, odak) => {
    const id = b.dataset.krAc, kart = b.closest('.kr-kart');
    let panel = document.getElementById('kr-n-' + id);
    if (panel) {
      const acik = panel.hidden;
      panel.hidden = !acik;
      kart?.classList.toggle('kr-acik', acik);
      b.setAttribute('aria-expanded', String(acik));
      b.textContent = acik ? 'Numaraları gizle' : b.dataset.metin;
      return;
    }
    if (b.classList.contains('is-busy')) return;
    b.classList.add('is-busy');
    try {
      const r = await fetch(base + '?kurum=' + encodeURIComponent(id) + '&parca=1', { credentials: 'same-origin', headers: { Accept: 'text/html' } });
      if (!r.ok) throw new Error(String(r.status));
      const t = document.createElement('template');
      t.innerHTML = await r.text(); // sunucunun kaçışlanmış (e()) şablon çıktısı
      const kaynak = t.content.getElementById('kurum-' + id);
      if (!kaynak) throw new Error('kart yok');
      panel = document.createElement('div');
      panel.id = 'kr-n-' + id;
      panel.className = 'kr-acilan';
      kaynak.querySelectorAll('[data-kr-numaralar],[data-kr-iletisim],[data-kr-kaynak]').forEach((el) => panel.appendChild(el));
      b.after(panel);
      zenginlestir(panel);
      kart?.classList.add('kr-acik');
      b.setAttribute('aria-expanded', 'true');
      b.textContent = 'Numaraları gizle';
      if (odak) kart?.scrollIntoView({ block: 'start' });
    } catch (e) {
      location.href = b.dataset.href; // ağ hatası: JS'siz yol (ayrıntı sayfası)
    } finally {
      b.classList.remove('is-busy');
    }
  };

  // Kurum sayfasında (/kurum-numaralari/{slug}) yalnız kopyala çalışır: süzgeç formu yok
  if (!form || !sayi || !window.fetch || !window.URLSearchParams) {
    zenginlestir(document);
    document.addEventListener('click', (e) => { const k = e.target.closest('button.kr-kopyala'); if (k) kopyalaTikla(k); });
    return;
  }

  // ---------------------------------------------------------------- anlık süzgeç
  const query = () => {
    const q = new URLSearchParams();
    new FormData(form).forEach((v, k) => { if (String(v).trim() !== '') q.set(k, String(v).trim()); });
    return q;
  };
  const bellek = new Map();
  let ctrl = null, zaman = 0, sayiZaman = 0, son = query().toString();
  const ilk = document.querySelector('[data-kurum-sonuc]');
  if (ilk) bellek.set(son, ilk.outerHTML);
  const yerlestir = (html, qs) => {
    const t = document.createElement('template');
    t.innerHTML = html;
    const yeni = t.content.querySelector('[data-kurum-sonuc]'), eski = document.querySelector('[data-kurum-sonuc]');
    if (!yeni || !eski) return;
    zenginlestir(yeni);
    eski.replaceWith(yeni);
    history.replaceState(null, '', base + (qs ? '?' + qs : ''));
    // Ekran okuyucu her tuşta konuşmasın: sayaç kısa gecikmeyle güncellenir
    clearTimeout(sayiZaman);
    sayiZaman = setTimeout(() => { sayi.textContent = yeni.dataset.sayi || ''; }, 400);
  };
  const yukle = async () => {
    const q = query(), qs = q.toString();
    if (qs === son) return;
    son = qs;
    if (ctrl) ctrl.abort();
    if (bellek.has(qs)) { yerlestir(bellek.get(qs), qs); return; }
    ctrl = new AbortController();
    const p = new URLSearchParams(q); p.set('parca', '1');
    form.setAttribute('aria-busy', 'true');
    try {
      const r = await fetch(base + '?' + p.toString(), { signal: ctrl.signal, credentials: 'same-origin', headers: { Accept: 'text/html' } });
      if (!r.ok) throw new Error(String(r.status));
      const html = await r.text();
      if (bellek.size > 40) bellek.delete(bellek.keys().next().value);
      bellek.set(qs, html);
      if (qs === son) yerlestir(html, qs);
    } catch (e) {
      if (e.name !== 'AbortError') son = null; // bağlantı hatası: aynı sorgu yeniden denenebilsin
    } finally {
      form.removeAttribute('aria-busy');
    }
  };
  const gecikmeli = () => { clearTimeout(zaman); zaman = setTimeout(yukle, 180); };
  form.addEventListener('input', (e) => { if (e.target.type === 'search' || e.target.type === 'text') gecikmeli(); else yukle(); });
  form.addEventListener('change', yukle);
  form.addEventListener('submit', (e) => { e.preventDefault(); clearTimeout(zaman); yukle(); });
  const temizle = () => {
    form.q.value = '';
    Array.from(form.elements).forEach((el) => {
      if (el.tagName === 'SELECT') el.value = '';
      if (el.type === 'checkbox') el.checked = false;
      if (el.type === 'radio') el.checked = el.value === '';
    });
    clearTimeout(zaman); yukle(); form.q.focus();
  };

  // ---------------------------------------------------------------- tıklamalar (tek dinleyici; yenilenen sonuçlarda da geçerli)
  document.addEventListener('click', async (e) => {
    const yeni = e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0;
    const k = e.target.closest('button.kr-kopyala');
    if (k) { kopyalaTikla(k); return; }
    const b = e.target.closest('button[data-kr-ac]');
    if (b) { ac(b, false); return; }
    const a = e.target.closest('a[data-kurum-oneri]');
    if (a && !yeni) {
      e.preventDefault();
      form.q.value = a.dataset.kurumOneri || '';
      clearTimeout(zaman); yukle(); form.q.focus();
      return;
    }
    const t = e.target.closest('a[data-kurum-temizle]');
    if (t && !yeni) { e.preventDefault(); temizle(); }
  });

  zenginlestir(document);
  // Derin bağlantı (#kurum-N) dizinde: kartın numaralarını aç
  const hashAc = () => {
    const m = /^#kurum-(\d{1,9})$/.exec(location.hash);
    const b = m && document.querySelector('#kurum-' + m[1] + ' button[data-kr-ac]');
    if (b && b.getAttribute('aria-expanded') === 'false') ac(b, true);
  };
  window.addEventListener('hashchange', hashAc);
  hashAc();
})();
