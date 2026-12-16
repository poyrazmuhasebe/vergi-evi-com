/* Genel site davranışları — bağımlılıksız. Üst menü JS olmadan da çalışır (başlıklar bağlantıdır, paneller :hover/:focus-within ile açılır). */
(() => {
  'use strict';
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  // Açılır menüler: başlık bağlantısı <button aria-expanded aria-controls> olur. Tıklama/Enter/Boşluk açar-kapatır,
  // Esc kapatır (odak tetikleyiciye döner), dışarı tıklama ve Tab ile çıkış kapatır, fareli cihazda üzerine gelince açılır.
  // Aynı anda tek menü açıktır; ↓ tuşu paneli açıp ilk bağlantısına odaklanır.
  const dds = $$('[data-dd]');
  const hoverable = window.matchMedia('(hover: hover) and (pointer: fine)');
  const setDd = (d, open) => {
    d.classList.toggle('is-open', open);
    d._btn?.setAttribute('aria-expanded', open ? 'true' : 'false');
  };
  const closeAll = (except) => dds.forEach((o) => { if (o !== except && o.classList.contains('is-open')) setDd(o, false); });
  dds.forEach((d) => {
    const a = d.querySelector('[data-dd-trigger]');
    const panel = a && document.getElementById(a.getAttribute('aria-controls') || '');
    if (!a || !panel) return;
    const b = document.createElement('button');
    b.type = 'button';
    b.className = a.className;
    b.setAttribute('aria-expanded', 'false');
    b.setAttribute('aria-controls', panel.id);
    b.append(...a.childNodes);
    a.replaceWith(b);
    d._btn = b;
    let hoverOpened = 0;
    let timer = 0;
    b.addEventListener('click', () => {
      // Fareyle üzerine gelip hemen tıklayan kullanıcının menüsü kapanmasın
      if (d.classList.contains('is-open') && Date.now() - hoverOpened < 400) return;
      const open = !d.classList.contains('is-open');
      closeAll(d);
      setDd(d, open);
    });
    b.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        closeAll(d);
        setDd(d, true);
        panel.querySelector('a')?.focus();
      }
    });
    d.addEventListener('mouseenter', () => {
      if (!hoverable.matches) return;
      clearTimeout(timer);
      if (!d.classList.contains('is-open')) { closeAll(d); setDd(d, true); hoverOpened = Date.now(); }
    });
    d.addEventListener('mouseleave', () => {
      if (!hoverable.matches) return;
      clearTimeout(timer);
      // Klavyeyle panelin içinde gezilirken fare çıkınca kapanmasın
      timer = setTimeout(() => { if (!d.contains(document.activeElement) || document.activeElement === b) setDd(d, false); }, 180);
    });
    // Klavyeyle (Tab) menüden çıkılınca kapanır; alttaki odaklanan içeriği örtmez (WCAG 2.4.11)
    d.addEventListener('focusout', (e) => {
      if (d.classList.contains('is-open') && e.relatedTarget && !d.contains(e.relatedTarget)) setDd(d, false);
    });
  });
  if (dds.length) document.documentElement.classList.add('nav-js');
  document.addEventListener('click', (e) => { dds.forEach((d) => { if (d.classList.contains('is-open') && !d.contains(e.target)) setDd(d, false); }); });
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    dds.forEach((d) => {
      if (!d.classList.contains('is-open')) return;
      const inside = d.contains(document.activeElement);
      setDd(d, false);
      if (inside) d._btn?.focus();
    });
  });

  // Mobil menü: Esc ile kapanır, odak düğmeye döner; düğme etiketi duruma göre değişir
  const mbtn = document.querySelector('[data-mnav]');
  const mnav = document.getElementById('mnav');
  // Açıkken: arka plan (main, alt bilgi, WhatsApp/Yardım düğmesi ve penceresi) inert — Tab ve ekran okuyucu menüde kalır; sayfa kaydırması
  // kilitli (html.mnav-acik; kilit yalnız html'de, nedeni main.css'te); simge X (CSS: [aria-expanded=true] .ico-menu ↔ .ico-close).
  const arka = () => [document.getElementById('icerik'), document.querySelector('.site-footer'), document.querySelector('.wa-float,.as-dugme'), document.getElementById('as-pencere')].filter(Boolean);
  const setMnav = (open) => {
    mnav.classList.toggle('is-open', open);
    mbtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    mbtn.setAttribute('aria-label', open ? 'Menüyü kapat' : 'Menüyü aç');
    document.documentElement.classList.toggle('mnav-acik', open);
    arka().forEach((el) => { el.inert = open; if (open) el.setAttribute('inert', ''); else el.removeAttribute('inert'); });
  };
  mbtn?.addEventListener('click', () => setMnav(!mnav.classList.contains('is-open')));
  // Geniş ekrana geçilince (menü satırı görünür) açık kalmış mobil menünün durumu sıfırlanır
  window.matchMedia('(min-width: 1024px)').addEventListener?.('change', (e) => { if (e.matches && mbtn && mnav?.classList.contains('is-open')) setMnav(false); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && mbtn && mnav?.classList.contains('is-open')) { setMnav(false); mbtn.focus(); }
  });

  // Tema düğmesi: her tıklama GÖRÜNEN temanın tersine geçer (ilk tıklamada mutlaka bir şey değişir). Seçilen tema
  // sistem temasıyla aynıysa tercih silinir ve site yeniden sistemi izler; farklıysa localStorage'da saklanır (tema.js uygular).
  // Simge (ay/güneş) CSS ile görünen temaya göre değişir; etiket bir sonraki eylemi söyler; theme-color metaları güncellenir.
  const tbtn = document.querySelector('[data-theme-toggle]');
  const sysDark = window.matchMedia('(prefers-color-scheme: dark)');
  const root = document.documentElement;
  const shown = () => root.dataset.theme || (sysDark.matches ? 'dark' : 'light');
  const syncTheme = () => {
    const forced = root.dataset.theme || '';
    $$('meta[name="theme-color"]').forEach((m) => {
      const own = (m.media || '').includes('dark') ? 'dark' : 'light';
      m.content = m.getAttribute('data-tc-' + (forced || own)) || m.content;
    });
    if (!tbtn) return;
    const label = shown() === 'dark' ? 'Açık temaya geç' : 'Koyu temaya geç';
    tbtn.setAttribute('aria-label', label);
    tbtn.title = label;
  };
  tbtn?.addEventListener('click', () => {
    const next = shown() === 'dark' ? 'light' : 'dark';
    const sys = sysDark.matches ? 'dark' : 'light';
    if (next === sys) delete root.dataset.theme; else root.dataset.theme = next;
    try {
      if (next === sys) localStorage.removeItem('ma-tema'); else localStorage.setItem('ma-tema', next);
    } catch (_) { /* yok say */ }
    syncTheme();
  });
  sysDark.addEventListener?.('change', syncTheme);
  syncTheme();

  // Duyuru şeridi: kapat düğmesi betikle görünür. Kapatılan duyurunun jetonu yerel depoya yazılır (en çok 10, en yenisi sonda);
  // tema.js sonraki sayfalarda ilk boyamadan önce <html data-duyuru-kapali> niteliğine taşır, şerit hiç görünmez.
  // Odak içeriğe geçer ki klavye kullanıcısı kaybolmasın.
  $$('[data-duyuru-kapat]').forEach((b) => {
    const bant = b.closest('[data-duyuru]');
    if (!bant) return;
    b.hidden = false;
    b.addEventListener('click', () => {
      const jeton = bant.getAttribute('data-duyuru') || '';
      const liste = (root.getAttribute('data-duyuru-kapali') || '').split(' ').filter((j) => j && j !== jeton);
      liste.push(jeton);
      const yeni = liste.slice(-10).join(' ');
      root.setAttribute('data-duyuru-kapali', yeni);
      try { localStorage.setItem('ve-duyuru-kapali', yeni); } catch (_) { /* depolama kapalı: yalnız bu sayfada kapanır */ }
      bant.hidden = true;
      const main = document.getElementById('icerik');
      if (main) { if (!main.hasAttribute('tabindex')) main.setAttribute('tabindex', '-1'); main.focus({ preventScroll: true }); }
    });
  });

  // Düğme etiketini geçici olarak değiştirip özgün etikete (ikonlar dahil) geri döndürür.
  const flash = (b, text) => {
    if (b.dataset.busyLabel) return;
    b.dataset.busyLabel = '1';
    const original = Array.from(b.childNodes).map((n) => n.cloneNode(true));
    b.textContent = text;
    setTimeout(() => { b.replaceChildren(...original); delete b.dataset.busyLabel; }, 1600);
  };
  const copyText = async (txt) => {
    try { await navigator.clipboard.writeText(txt); return true; } catch (_) {
      const ta = document.createElement('textarea'); ta.value = txt; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
      document.body.append(ta); ta.select(); let ok = false; try { ok = document.execCommand('copy'); } catch (_) { ok = false; } ta.remove(); return ok;
    }
  };

  // Sonucu kopyala (tablo → sekmeyle ayrılmış metin, Excel'e yapıştırılabilir)
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-copy-table]');
    if (!b) return;
    const t = document.querySelector(b.dataset.copyTable);
    if (!t) return;
    const txt = Array.from(t.rows).map((r) => Array.from(r.cells).map((c) => c.innerText.trim()).join('\t')).join('\n');
    flash(b, (await copyText(txt)) ? 'Kopyalandı' : 'Kopyalanamadı');
  });
  document.addEventListener('click', (e) => { if (e.target.closest('[data-print]')) window.print(); });

  // Yazdır / PDF: tüm araçlardaki [data-print] düğmeleri ortak etiket ve ipucu alır (ek kütüphane yok;
  // PDF tarayıcının yazdırma penceresindeki "PDF olarak kaydet" hedefiyle alınır).
  $$('button[data-print]').forEach((b) => {
    const txt = Array.from(b.childNodes).find((n) => n.nodeType === 3 && n.textContent.trim() !== '');
    if (txt) txt.textContent = ' Yazdır / PDF'; else b.append(' Yazdır / PDF');
    b.title = "Tarayıcının yazdırma penceresinde 'PDF olarak kaydet'i seçin";
  });

  // Yazdırma öncesi: tarih güncellenir ve form alanlarından "etiket: değer" özeti çıkarılır; özet doluysa form basılmaz
  // (html.print-has-summary). JS yoksa özet boş kalır ve form olduğu gibi basılır.
  const fieldLabel = (el) => {
    const lab = el.closest('label');
    const own = el.id ? document.querySelector('label[for="' + CSS.escape(el.id) + '"]') : null;
    const src = own || lab;
    if (el.getAttribute('aria-label')) return el.getAttribute('aria-label').trim();
    if (!src) return '';
    const span = src.querySelector(':scope > span');
    const clone = (span || src).cloneNode(true);
    clone.querySelectorAll('input,select,textarea,small,button,b').forEach((n) => n.remove());
    return clone.textContent.replace(/\s+/g, ' ').trim();
  };
  const inputSummary = (form) => {
    const rows = [];
    const seen = new Set();
    Array.from(form.elements).forEach((el) => {
      if (!el.tagName || el.disabled || ['button', 'submit', 'reset', 'hidden', 'file', 'password'].includes(el.type) || el.tagName === 'FIELDSET' || el.tagName === 'BUTTON') return;
      if (el.closest('[hidden]') || (el.offsetParent === null && el.type !== 'radio' && el.type !== 'checkbox')) return;
      if (el.type === 'radio') {
        const key = 'r:' + (el.name || el.id);
        if (seen.has(key) || !el.checked) return;
        seen.add(key);
        const legend = el.closest('fieldset')?.querySelector('legend');
        const label = (legend ? legend.textContent : '').replace(/\s+/g, ' ').trim();
        const val = (el.closest('label')?.textContent || el.value).replace(/\s+/g, ' ').trim();
        rows.push([label || 'Seçim', val]);
        return;
      }
      if (el.type === 'checkbox') {
        const label = (el.closest('label')?.textContent || '').replace(/\s+/g, ' ').trim();
        if (label) rows.push([label, el.checked ? 'Evet' : 'Hayır']);
        return;
      }
      let val = el.tagName === 'SELECT' ? (el.selectedOptions[0]?.textContent || '') : el.value;
      val = String(val).replace(/\s+/g, ' ').trim();
      if (val === '') return;
      if (el.type === 'date' && /^\d{4}-\d{2}-\d{2}$/.test(val)) val = val.split('-').reverse().join('.');
      const suffix = el.closest('.input-suffix')?.querySelector('b')?.textContent.trim();
      rows.push([fieldLabel(el) || el.name || 'Alan', suffix ? val + ' ' + suffix : val]);
    });
    return rows;
  };
  window.addEventListener('beforeprint', () => {
    const now = new Date();
    $$('[data-print-date]').forEach((s) => { s.textContent = now.toLocaleString('tr-TR', { dateStyle: 'short', timeStyle: 'short' }); });
    const box = document.querySelector('[data-print-inputs]');
    const form = document.querySelector('.tool-layout form.tool-form');
    if (!box || !form) return;
    // Kişisel veri içeren araçlarda (data-no-share) girdiler yazdırılan sayfaya kopyalanmaz: özet yok, form CSS ile gizli, sonuç basılır
    const rows = form.closest('[data-no-share]') ? [] : inputSummary(form);
    const dl = box.querySelector('dl');
    dl.replaceChildren(...rows.flatMap(([k, v]) => { const dt = document.createElement('dt'); dt.textContent = k; const dd = document.createElement('dd'); dd.textContent = v; return [dt, dd]; }));
    box.hidden = rows.length === 0;
    document.documentElement.classList.toggle('print-has-summary', rows.length > 0);
  });
  window.addEventListener('afterprint', () => { document.documentElement.classList.remove('print-has-summary'); });

  // Gömme kodu (araç sayfası, "Bu aracı sitenize ekleyin") ve aynı kutuyu kullanan takvim abonelik adresi.
  // Başarı metni düğmede (data-copy-ok) verilebilir; düğme kod yerine adres kopyalıyorsa "Kod kopyalandı" yanlış olur.
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-copy-embed]');
    if (!b) return;
    const ta = b.closest('details')?.querySelector('[data-embed-code]');
    if (ta) flash(b, (await copyText(ta.value)) ? (b.dataset.copyOk || 'Kod kopyalandı') : 'Kopyalanamadı');
  });

  // Hesap girdileri varsayılan olarak adres satırına yazılmaz (gizlilik). Kullanıcı isterse "Bağlantıyı paylaş"
  // düğmesi girdileri içeren bir bağlantı üretir ve panoya kopyalar. Adı olmayan alanlar (ör. TCKN) bağlantıya girmez.
  // Kişisel veri içeren araçlar (VKN, TCKN, IBAN) data-no-share ile işaretlenir; bu araçlarda düğme hiç oluşturulmaz.
  document.querySelectorAll('.tool-layout:not([data-no-share])').forEach((layout) => {
    const form = layout.querySelector('form.tool-form');
    const actions = layout.querySelector('.result-actions');
    if (!form || !actions || !Array.from(form.elements).some((el) => el.name && !el.name.startsWith('_'))) return;
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-ghost btn-sm';
    btn.textContent = 'Bağlantıyı paylaş';
    btn.title = 'Girdiğiniz değerleri içeren bir bağlantı kopyalar. Bağlantıyı paylaştığınız kişi aynı sonucu görür.';
    btn.addEventListener('click', async () => {
      const q = new URLSearchParams();
      new FormData(form).forEach((v, k) => { if (!k.startsWith('_') && typeof v === 'string' && v.trim() !== '') q.append(k, v); });
      // Kanonik araç adresi: gömme sayfasında (/gom) da paylaşılan bağlantı asıl araç sayfasına gider.
      const canon = document.querySelector('link[rel="canonical"]')?.href;
      const url = (canon || location.origin + location.pathname) + (q.toString() ? '?' + q.toString() : '');
      flash(btn, (await copyText(url)) ? 'Bağlantı kopyalandı' : 'Kopyalanamadı');
    });
    actions.append(btn);
  });

  // Tek sütunlu araç düzeninde (<1024 px, main.css .tool-layout) sonuç formun altında kalır: hesap düğmesine basınca
  // görünür bir hata yoksa sonuç kutusuna kaydırılır. Araç betiği submit'i önce işler (hesap/hata), bu dinleyici sonra çalışır.
  const oneCol = window.matchMedia('(max-width:1023.98px)');
  const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('.tool-layout form.tool-form') || !oneCol.matches) return;
    if (!e.defaultPrevented) return; // sayfa yenilenecek: JS kapalı gibi #sonuc bağlantısı işi görür
    const res = form.closest('.tool-layout').querySelector('.tool-result');
    if (!res) return;
    requestAnimationFrame(() => setTimeout(() => {
      const err = $$('.alert-error, [data-err], [aria-invalid="true"]', form).some((x) => !x.hidden && x.offsetParent !== null && (x.matches('[aria-invalid="true"]') || x.textContent.trim() !== ''));
      if (err || res.hidden || res.offsetParent === null) return;
      res.scrollIntoView({ block: 'start', behavior: calm.matches ? 'auto' : 'smooth' });
    }, 0));
  });

  // Paylaşılan sonuç bağlantısı (?tutar=… gibi girdilerle, SSR sonuçlu) telefonda/tablette açılınca sonuç kutusuna gidilir
  // (denetim m2). Yalnız adres sorgusunda aracın form alanlarından biri varsa ve adreste #bölüm yoksa.
  if (oneCol.matches && location.search && !location.hash) {
    const res = document.querySelector('.tool-layout .tool-result');
    const form = document.querySelector('.tool-layout form.tool-form');
    if (res && form && !res.hidden && res.offsetParent !== null) {
      const names = new Set($$('[name]', form).map((x) => x.name));
      if ([...new URLSearchParams(location.search).keys()].some((k) => names.has(k))) {
        // Yazı tipi ve araç betiğinin eklediği öğeler yerleştikten sonra (aksi halde konum kayar)
        const go = () => requestAnimationFrame(() => res.scrollIntoView({ block: 'start', behavior: 'auto' }));
        window.addEventListener('load', () => (document.fonts ? document.fonts.ready.then(go) : go()), { once: true });
      }
    }
  }

  // WhatsApp ya da Yardım düğmesi (<768 px): aşağı kaydırırken ve sayfadaki bir form alanı odaktayken gizlenir (içerikteki düğmeleri
  // örtmesin; denetim m1), yukarı kaydırınca ya da sayfa sonuna gelince yeniden görünür. Gizliyken tıklanamaz.
  // Yardım düğmesi: pencere betiği ve stili (asistan.js/.css) yalnız ilk tıklamada yüklenir. JS'siz düğme WhatsApp bağlantısıdır;
  // yalnız sol tık (değiştirici tuşsuz) pencereyi açar, orta tık / Ctrl+tık WhatsApp'ı yeni sekmede açmayı sürdürür.
  // WhatsApp kapalıyken sunucu düğmeyi gizli basar (JS'siz işe yaramaz); burada görünür olur. Önceki sayfada pencere açık
  // bırakıldıysa (sessionStorage) dosyalar hemen yüklenir ve pencere odak çalmadan yeniden açılır.
  const asd = document.querySelector('[data-asistan]');
  if (asd && window.fetch && asd.dataset.js && asd.dataset.css) {
    asd.hidden = false;
    asd.setAttribute('aria-label', asd.dataset.baslik || 'Site Adı Yardım');
    asd.setAttribute('aria-haspopup', 'dialog');
    asd.setAttribute('aria-expanded', 'false');
    asd.setAttribute('aria-controls', 'as-pencere');
    let yuk = null;
    const dosya = (etiket, nit) => new Promise((ok, hata) => {
      const x = document.createElement(etiket);
      Object.assign(x, nit);
      x.addEventListener('load', () => ok(), { once: true });
      x.addEventListener('error', () => { x.remove(); hata(new Error(nit.src || nit.href)); }, { once: true });
      document.head.append(x);
    });
    const yukle = () => yuk || (yuk = Promise.all([
      dosya('link', { rel: 'stylesheet', href: asd.dataset.css }),
      dosya('script', { src: asd.dataset.js, async: true }),
    ]).then(() => { if (!window.__veAsistan) throw new Error('asistan'); }).catch((e) => { yuk = null; throw e; }));
    asd.addEventListener('click', (e) => {
      if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
      e.preventDefault();
      if (window.__veAsistan) { window.__veAsistan.gecis(); return; }
      asd.setAttribute('aria-busy', 'true');
      yukle().then(() => window.__veAsistan.ac()).catch(() => {
        // Pencere yüklenemedi: JS'siz davranışa düş (WhatsApp bağlantısı varsa)
        const h = asd.getAttribute('href');
        if (h) window.open(h, '_blank', 'noopener');
      }).finally(() => asd.removeAttribute('aria-busy'));
    });
    let onceAcik = false;
    try { onceAcik = !!JSON.parse(sessionStorage.getItem('ve-asistan') || 'null')?.acik; } catch (_) { onceAcik = false; }
    if (onceAcik) yukle().then(() => window.__veAsistan.ac({ odak: false })).catch(() => {});
  }
  const wa = document.querySelector('.wa-float,.as-dugme');
  const narrow = window.matchMedia('(max-width:767.98px)');
  if (wa) {
    let lastY = window.scrollY;
    let ticking = false;
    const isField = (el) => !!(el && el.closest && el.closest('main') && el.matches('input,select,textarea'));
    const set = (hide) => wa.classList.toggle('is-hidden', hide && narrow.matches);
    // Yardım düğmesi sitenin ana yardım girişidir: kaydırırken ya da altında tıklanabilir öğe varken gizlenmez (ölçümde telefonda
    // sayfaların yarısında yüklemede gizli kalıyordu). Son içeriğin altında kalmaması için main ve alt bilgi alt boşluk taşır (main.css).
    // Yalnız sayfadaki bir alana yazarken (klavye açık) çekilir. Eski WhatsApp düğmesi önceki davranışı korur.
    const hepGorunur = wa.classList.contains('as-dugme');
    // Denetim C9: düğmenin altında içerikteki tıklanabilir bir öğe (kart, bağlantı, düğme, alan) varsa gizlenir — ölçülür (daire içi
    // nokta ızgarası); ör. 360 px'te /oranlar değer kartları, /rehber "Rehberi oku" bağlantısı.
    const TIK = 'a,button,input,select,textarea,summary,label,[tabindex]:not([tabindex="-1"])';
    const covers = () => {
      if (!narrow.matches || !document.elementsFromPoint) return false;
      // Gizliyken düğme translateY(12px) ile aşağıdadır (CSS .is-hidden): görünür konumu ölç
      const g = wa.getBoundingClientRect();
      const dy = wa.classList.contains('is-hidden') ? -12 : 0;
      const r = { left: g.left, width: g.width, top: g.top + dy, height: g.height };
      const pts = [];
      // Düğme yuvarlak: 9 × 9 ızgaranın (~7 px aralık) daire içindeki noktaları (kenara 1 px pay)
      const fr = [0.02, 0.14, 0.26, 0.38, 0.5, 0.62, 0.74, 0.86, 0.98];
      for (const fx of fr) for (const fy of fr) if ((fx - 0.5) ** 2 + (fy - 0.5) ** 2 <= 0.25) pts.push([r.left + r.width * fx, r.top + r.height * fy]);
      return pts.some(([x, y]) => document.elementsFromPoint(x, y).some((el) => !wa.contains(el) && el.closest('main') && el.closest(TIK)));
    };
    let down = false;
    const update = () => {
      ticking = false;
      const y = window.scrollY;
      const atEnd = window.innerHeight + y >= document.documentElement.scrollHeight - 80;
      if (Math.abs(y - lastY) >= 6 || atEnd) {
        down = !atEnd && y > lastY && y > 120;
        lastY = y;
      }
      set(isField(document.activeElement) || (!hepGorunur && (down || covers())));
    };
    window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    window.addEventListener('resize', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    window.addEventListener('load', update, { once: true });
    update();
    document.addEventListener('focusin', (e) => { if (isField(e.target)) set(true); });
    document.addEventListener('focusout', () => setTimeout(() => { if (!isField(document.activeElement)) set(!hepGorunur && (down || covers())); }, 0));
    narrow.addEventListener('change', () => set(false));
  }

  // Çerez onayı (yalnızca yönetimde GA4 kimliği tanımlıysa bant sayfada bulunur).
  // GA4 betiği ancak "Kabul et" seçildiğinde yüklenir; ret ya da seçim yoksa hiçbir analitik istek gitmez.
  const bar = document.getElementById('cerez-bandi');
  let ga = null;
  try { ga = JSON.parse(document.getElementById('ga-config')?.textContent || 'null'); } catch (_) { ga = null; }
  const readChoice = () => (document.cookie.match(/(?:^|;\s*)MA_CEREZ=([01])/) || [])[1] || '';
  const loadGa = () => {
    if (!ga || !/^G-[A-Z0-9]+$/.test(ga.id) || window.__maGa) return;
    window.__maGa = true;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function gtag() { window.dataLayer.push(arguments); };
    window.gtag('js', new Date());
    window.gtag('config', ga.id);
    const s = document.createElement('script');
    s.async = true;
    s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ga.id);
    document.head.append(s);
  };
  const dropGaCookies = () => {
    const host = location.hostname.split('.');
    const domains = [''];
    for (let i = 0; i < host.length - 1; i++) domains.push('; domain=.' + host.slice(i).join('.'));
    document.cookie.split(';').map((c) => c.split('=')[0].trim()).filter((n) => /^_ga/.test(n)).forEach((n) => {
      domains.forEach((d) => { document.cookie = n + '=; Max-Age=0; path=/' + d; });
    });
  };
  // Bant açıkken sayfa sonu (alt bilgi) bandın altında kalmasın.
  // html.has-cookie-bar + --cookie-h: main.css body alt boşluğunu ve scroll-padding-bottom'u bandın yüksekliğine göre verir.
  const pad = () => {
    const on = !!(bar && !bar.hidden);
    document.documentElement.classList.toggle('has-cookie-bar', on);
    if (on) document.documentElement.style.setProperty('--cookie-h', bar.offsetHeight + 'px');
    else document.documentElement.style.removeProperty('--cookie-h');
  };
  // Odak bandın kendisine gider (bir seçeneğe yönlendirmemek için); kapanınca bandı açan öğeye ya da içeriğe döner.
  let opener = null;
  const showBar = (from) => { if (bar) { opener = from || null; bar.hidden = false; pad(); bar.focus(); } };
  const hideBar = () => {
    bar.hidden = true;
    pad();
    const back = opener && document.contains(opener) ? opener : document.getElementById('icerik');
    if (back) { if (!back.hasAttribute('tabindex') && back.id === 'icerik') back.setAttribute('tabindex', '-1'); back.focus({ preventScroll: true }); }
    opener = null;
  };
  if (bar) {
    // Esc: seçim yapmadan yalnızca bu sayfada gizler (tercih kaydedilmez, analitik yüklenmez).
    bar.addEventListener('keydown', (e) => { if (e.key === 'Escape') hideBar(); });
    const choice = readChoice();
    if (choice === '1') loadGa(); else if (choice === '') { bar.hidden = false; pad(); }
    window.addEventListener('resize', pad);
    bar.addEventListener('click', (e) => {
      const b = e.target.closest('[data-cerez]');
      if (!b) return;
      const val = b.dataset.cerez === '1' ? '1' : '0';
      const prev = readChoice();
      document.cookie = 'MA_CEREZ=' + val + '; Max-Age=15552000; path=' + ((ga && ga.path) || '/') + '; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
      hideBar();
      if (val === '1') loadGa();
      else { dropGaCookies(); if (prev === '1') location.reload(); }
    });
  }
  // "Çerez tercihleri" bağlantıları bandı yeniden açar (bant yoksa politika sayfasına gider).
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href$="#cerez-tercihleri"]');
    if (a && bar) { e.preventDefault(); showBar(a); }
  });
  if (bar && location.hash === '#cerez-tercihleri') showBar();
})();
