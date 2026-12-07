/* Site araması: gruplu canlı öneri (WAI-ARIA combobox + listbox) ve üst bilgideki arama paneli — bağımlılıksız, tek modül.
   Tüm genel arama kutuları (partials/arama-kutusu.php: üst menü, mobil menü, ana sayfa, /arama, /araclar, 404) bu betiği kullanır.
   JS kapalıyken her arama formu /arama?q=… adresine normal gönderilir; bu betik yalnız iyileştirir.
   Öneri ucu: formun data-suggest niteliği → GET ?q=… → JSON (docs/planlar/site-arama.md "Sözleşme"):
   {q, tur, en_iyi: ?Oge, gruplar: [{kod, ad, ogeler: Oge[], toplam, kart: ?{metin,url}}], oneri: ?string, yonlendir: ?{metin,url}}
   Oge = {baslik, url, ozet, ust, grup, kaynak, vurgu: string[]}. Eski biçim ({items, categories, pages, suggestion}) geçiş için uyarlanır.
   Güvenlik: sunucu verisi DOM'a yalnız textContent / createTextNode ile yazılır (innerHTML yok); adresler safeHref'ten geçer.
   Gizlilik: TCKN/VKN/IBAN biçimli sorgu sunucuya HİÇ gönderilmez; form gönderimi de değeri taşımadan doğrulama aracına gider
   (kural App\Core\AramaSunum::kisiselTur ile aynı; hedefler formun data-kisisel niteliğinde). */
(() => {
  'use strict';
  const MIN = 2;
  const DELAY = 150;
  const CACHE_MAX = 60;
  const PER_GROUP = 3;
  const desktop = window.matchMedia('(min-width: 1024px)');
  const GROUP_ICON = { araclar: 'calc', sayfalar: 'file', takvim: 'calendar', kayitlar: 'layers', sorular: 'info' };
  const GROUP_NAME = { araclar: 'Araçlar', sayfalar: 'Oranlar ve sayfalar', takvim: 'Takvim', kayitlar: 'Kodlar ve kayıtlar', sorular: 'Sorular' };
  let uid = 0;

  // Simge sprite adresi sayfadaki mevcut bir <use> öğesinden alınır (asset() sürüm sorgusu dahil).
  const spriteUrl = (() => {
    const u = document.querySelector('svg.ico use');
    const h = u ? (u.getAttribute('href') || u.getAttribute('xlink:href') || '') : '';
    return h.split('#')[0];
  })();
  const svgIcon = (name) => {
    const ns = 'http://www.w3.org/2000/svg';
    const s = document.createElementNS(ns, 'svg');
    s.setAttribute('class', 'ico');
    s.setAttribute('aria-hidden', 'true');
    s.setAttribute('focusable', 'false');
    const use = document.createElementNS(ns, 'use');
    use.setAttribute('href', spriteUrl + '#' + (/^[a-z0-9-]+$/.test(name || '') ? name : 'calc'));
    s.append(use);
    return s;
  };

  // Türkçe büyük/küçük harf ve aksan katlaması; karakter başına (uzunluk korunur) — vurgu konumları özgün metne birebir eşlenir.
  const FOLD = { 'ı': 'i', 'ç': 'c', 'ğ': 'g', 'ö': 'o', 'ş': 's', 'ü': 'u', 'â': 'a', 'î': 'i', 'û': 'u', 'ê': 'e', 'ô': 'o' };
  const foldChar = (ch) => {
    const l = ch.toLocaleLowerCase('tr');
    const c = l.length === 1 ? l : ch.toLowerCase().charAt(0);
    return FOLD[c] || c;
  };
  const fold = (s) => Array.from(String(s)).map(foldChar).join('');
  const norm = (s) => String(s).replace(/\s+/g, ' ').trim();

  // Kişisel veri biçimi — App\Core\Search::kisiselTur ile AYNI kural (değişirse üçü birlikte: Search.php, bu dosya, tablo-suzgec.js;
  // dev/tests/_arama_arayuz.php node ile denetler): biçim karakteri silinir, NFKC, Unicode boşluk → ' '; TR IBAN, e-posta, aralıksız
  // 11 (0'sız) / 10 hane, öbekli yazımda sağlaması tutan TCKN/VKN (yıl ve noktalı tutar öbeği birleşmez) ya da TR telefon.
  const personalKind = (q) => {
    const tc = (d) => {
      if (!/^[1-9]\d{10}$/.test(d)) return false;
      const h = Array.from(d, Number);
      const t = h[0] + h[2] + h[4] + h[6] + h[8], c = h[1] + h[3] + h[5] + h[7];
      return (((t * 7 - c) % 10) + 10) % 10 === h[9] && h.slice(0, 10).reduce((a, b) => a + b, 0) % 10 === h[10];
    };
    const vk = (d) => {
      if (!/^\d{10}$/.test(d)) return false;
      const h = Array.from(d, Number);
      let t = 0;
      for (let i = 0; i < 9; i++) {
        const x = (h[i] + 9 - i) % 10;
        if (x === 0) continue;
        const p = (x * 2 ** (9 - i)) % 9;
        t += p === 0 ? 9 : p;
      }
      return (10 - (t % 10)) % 10 === h[9];
    };
    const raw = String(q).replace(/\p{Cf}+/gu, '').normalize('NFKC').replace(/\s/g, ' ');
    const s = raw.replace(/[\s.\-/]+/g, '').toUpperCase();
    if (/TR\d{24}/.test(s) || /(?<![A-Z0-9])TR\d{2}[0-9A-Z]{20,26}/.test(s)) return 'iban';
    if (/[^\s@]+@[^\s@]+\.[a-z]{2,}/i.test(raw)) return 'eposta';
    for (const d of raw.match(/\d+/g) || []) {
      if (d.length === 11 && d[0] !== '0') return 'tckn';
      if (d.length === 10) return 'vkn';
    }
    if (/^[\d\s.\-]+$/.test(raw)) {
      const d = raw.replace(/\D+/g, '');
      if (d.length === 11 && d[0] !== '0') return 'tckn';
      if (d.length === 10) return 'vkn';
    }
    const merge = (t) => t.replace(/(\d)[\s.\-]+(?=\d)/g, '$1');
    const guarded = merge(raw.replace(/(?<![\d.,])((?:19|20)\d{2}|\d{1,3}(?:\.\d{3})+(?:,\d+)?)(?![\d.,])/g, '|$1|'));
    const open = /(?<![\d.,])\d{1,3}(?:\.\d{3})+(?:,\d+)?(?![\d.,])/.test(raw) ? '' : merge(raw);
    for (const [t, vknToo] of [[guarded, true], [open, false]]) {
      for (const d of t.match(/\d+/g) || []) {
        if (d.length === 11 && tc(d)) return 'tckn';
        if (vknToo && d.length === 10 && vk(d)) return 'vkn';
      }
    }
    if (/(?<!\d)(?:\+?90[\s.\-]*)?(?:0[\s.\-]*)?\(?[2-5]\d{2}\)?[\s.\-]*\d{3}[\s.\-]*\d{2}[\s.\-]*\d{2}(?!\d)/.test(raw)) return 'telefon';
    return null;
  };
  // Yazılmakta olan kişisel veri (öneri isteği gönderilmez): 7+ haneli rakam dizisi (TCKN/VKN/telefon/kart yazımı), '@', kısmi IBAN
  const personalPartial = (q) => /\d{7,}/.test(String(q).replace(/(?<![\d.,])((?:19|20)\d{2}|\d{1,3}(?:\.\d{3})+(?:,\d+)?)(?![\d.,])/g, '|$1|').replace(/(\d)[\s.\-]+(?=\d)/g, '$1')) || String(q).includes('@')
    || /(?:^|[^a-z0-9])tr\s?\d{2}[\s\d]{4,}/i.test(String(q));

  // Metni eşleşen terimler <mark> içinde olacak şekilde DOM düğümlerine böler (ham HTML yok).
  const highlight = (text, terms) => {
    const chars = Array.from(String(text || ''));
    const hay = chars.map(foldChar).join('');
    const on = new Array(chars.length).fill(false);
    terms.forEach((t) => {
      if (!t) return;
      let i = hay.indexOf(t);
      while (i !== -1) { for (let k = i; k < i + t.length && k < on.length; k++) on[k] = true; i = hay.indexOf(t, i + t.length); }
    });
    const frag = document.createDocumentFragment();
    let buf = '';
    let mode = false;
    const flush = () => {
      if (!buf) return;
      if (mode) { const m = document.createElement('mark'); m.textContent = buf; frag.append(m); } else frag.append(document.createTextNode(buf));
      buf = '';
    };
    chars.forEach((ch, i) => { if (on[i] !== mode) { flush(); mode = on[i]; } buf += ch; });
    flush();
    return frag;
  };

  const el = (tag, cls, text) => {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  };
  const str = (v) => (typeof v === 'string' ? v : (typeof v === 'number' ? String(v) : ''));
  const int = (v) => (Number.isFinite(Number(v)) && Number(v) > 0 ? Math.floor(Number(v)) : 0);
  const nf = (n) => n.toLocaleString('tr-TR');

  // Sunucunun verdiği yol kök göreli ise ve sitenin alt dizinini içermiyorsa alt dizin eklenir (alt dizin kurulumu için savunma).
  const fixUrl = (url, basePath) => {
    const u = String(url || '');
    if (!u.startsWith('/') || u.startsWith('//') || basePath === '') return u;
    let dec = u;
    try { dec = decodeURI(u); } catch (_) { /* olduğu gibi */ }
    return dec === basePath || dec.startsWith(basePath + '/') ? u : basePath + u;
  };
  // Yalnız site içi (kök göreli) adres; javascript:, data:, // ve mutlak dış adresler '#'.
  const safeHref = (u) => (/^\/(?![/\\])/.test(u) ? u : '#');

  // Yanıtı sözleşme biçimine süzer (eski biçim dahil); bilinmeyen alanlar yok sayılır.
  const toItem = (o, grup) => {
    if (!o || typeof o !== 'object') return null;
    const baslik = norm(str(o.baslik));
    const url = str(o.url);
    if (!baslik || !url) return null;
    return { baslik, url, ozet: norm(str(o.ozet)), ust: norm(str(o.ust)), grup: str(o.grup) || grup || '',
      vurgu: Array.isArray(o.vurgu) ? o.vurgu.filter((t) => typeof t === 'string').map((t) => fold(t)) : [] };
  };
  const shape = (d) => {
    const out = { enIyi: null, gruplar: [], oneri: '', yonlendir: null };
    if (Array.isArray(d.gruplar) || 'en_iyi' in d) {
      out.enIyi = toItem(d.en_iyi, '');
      (Array.isArray(d.gruplar) ? d.gruplar : []).forEach((g) => {
        if (!g || typeof g !== 'object' || !(str(g.kod) in GROUP_NAME)) return;
        const ogeler = (Array.isArray(g.ogeler) ? g.ogeler : []).map((o) => toItem(o, g.kod)).filter((o) => o && (!out.enIyi || o.url !== out.enIyi.url));
        const kart = g.kart && typeof g.kart === 'object' && str(g.kart.metin) && str(g.kart.url) ? { metin: str(g.kart.metin), url: str(g.kart.url) } : null;
        if (!ogeler.length && !kart) return;
        out.gruplar.push({ kod: str(g.kod), ad: str(g.ad) || GROUP_NAME[g.kod], ogeler, kart, toplam: Math.max(int(g.toplam), ogeler.length) });
      });
      if (d.yonlendir && typeof d.yonlendir === 'object' && str(d.yonlendir.url)) out.yonlendir = { metin: str(d.yonlendir.metin), url: str(d.yonlendir.url) };
    } else {
      // Geçiş: eski {items, categories, pages}
      const araclar = (Array.isArray(d.items) ? d.items : []).map((t) => toItem({ baslik: t && t.name, url: t && t.url, ozet: t && t.desc, ust: t && t.category }, 'araclar')).filter(Boolean);
      const sayfalar = (Array.isArray(d.pages) ? d.pages : []).map((p) => toItem({ baslik: p && p.name, url: p && p.url }, 'sayfalar'))
        .concat((Array.isArray(d.categories) ? d.categories : []).map((c) => toItem({ baslik: c && c.name, url: c && c.url, ust: 'Kategori' }, 'sayfalar'))).filter(Boolean);
      const nArac = araclar.length;
      out.enIyi = araclar.shift() || null;
      if (araclar.length) out.gruplar.push({ kod: 'araclar', ad: GROUP_NAME.araclar, ogeler: araclar, kart: null, toplam: nArac });
      if (sayfalar.length) out.gruplar.push({ kod: 'sayfalar', ad: GROUP_NAME.sayfalar, ogeler: sayfalar, kart: null, toplam: sayfalar.length });
    }
    const sug = norm(str(d.oneri || d.suggestion));
    out.oneri = sug;
    return out;
  };

  const cache = new Map();
  const cachePut = (k, v) => {
    if (cache.has(k)) cache.delete(k);
    cache.set(k, v);
    if (cache.size > CACHE_MAX) cache.delete(cache.keys().next().value);
  };

  function attach(form) {
    const input = form.querySelector('input[type=search][name=q]');
    if (!input || form.dataset.sgReady) return;
    form.dataset.sgReady = '1';
    const id = 'sg' + (++uid);
    const actionUrl = new URL(form.getAttribute('action') || form.action, location.href);
    const endpoint = form.dataset.suggest || (actionUrl.pathname.replace(/\/$/, '') + '/oneri');
    let basePath = actionUrl.pathname.replace(/\/arama\/?$/, '');
    try { basePath = decodeURI(basePath); } catch (_) { /* olduğu gibi */ }
    let personal = {};
    try { personal = JSON.parse(form.dataset.kisisel || '{}') || {}; } catch (_) { personal = {}; }
    const maxLen = int(input.getAttribute('maxlength')) || 80;

    form.classList.add('sg');
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-expanded', 'false');
    input.setAttribute('aria-controls', id + '-list');
    input.setAttribute('autocomplete', 'off');
    input.setAttribute('autocapitalize', 'off');
    input.setAttribute('spellcheck', 'false');
    input.setAttribute('enterkeyhint', 'search');

    const pop = el('div', 'sg-pop');
    pop.id = id + '-list';
    pop.setAttribute('role', 'listbox');
    pop.setAttribute('aria-label', 'Arama önerileri');
    pop.hidden = true;
    const live = el('div', 'sr-only');
    live.setAttribute('role', 'status');
    live.setAttribute('aria-live', 'polite');
    form.append(pop, live);

    let timer = 0;
    let ctrl = null;
    let active = -1;
    let options = [];
    let lastQ = '';
    let liveTimer = 0;
    let gidx = 0;

    const announce = (msg) => { clearTimeout(liveTimer); liveTimer = setTimeout(() => { live.textContent = msg; }, 400); };
    const setActive = (i) => {
      options.forEach((o, k) => o.setAttribute('aria-selected', k === i ? 'true' : 'false'));
      active = i;
      if (i >= 0 && options[i]) {
        input.setAttribute('aria-activedescendant', options[i].id);
        options[i].scrollIntoView({ block: 'nearest' });
      } else input.removeAttribute('aria-activedescendant');
    };
    const close = () => {
      if (ctrl) { ctrl.abort(); ctrl = null; }
      clearTimeout(timer);
      pop.hidden = true;
      input.setAttribute('aria-expanded', 'false');
      setActive(-1);
    };
    const isOpen = () => !pop.hidden;
    const allUrl = (q) => actionUrl.pathname + '?q=' + encodeURIComponent(q);
    const personalTarget = (q) => {
      const k = personalKind(q);
      const t = k && personal[k];
      return t && str(t.url) ? { metin: str(t.metin), url: fixUrl(str(t.url), basePath) } : (k ? { metin: '', url: '' } : null);
    };

    const option = (href, cls) => {
      const a = el('a', 'sg-opt' + (cls ? ' ' + cls : ''));
      a.setAttribute('role', 'option');
      a.setAttribute('aria-selected', 'false');
      a.tabIndex = -1;
      a.href = safeHref(href);
      a.id = id + '-o' + options.length;
      options.push(a);
      return a;
    };
    // Grup: role=group + görünür başlık (aria-labelledby) → ekran okuyucu seçenekte grubu okur; başlık seçilemez.
    const group = (label, extra) => {
      const g = el('div', 'sg-group');
      g.setAttribute('role', 'group');
      const h = el('div', 'sg-h');
      h.id = id + '-g' + (++gidx);
      h.setAttribute('role', 'presentation');
      h.append(el('span', '', label));
      if (extra) h.append(el('span', 'sg-h-n', extra));
      // Erişilebilir ad ayrı yazılır: başlık ve sayı span'ları bitişik okunuyordu ("Araçlar17")
      g.setAttribute('aria-label', extra ? label + ', ' + extra + ' sonuç' : label);
      g.append(h);
      return g;
    };
    const itemOption = (it, terms, cls) => {
      const a = option(fixUrl(it.url, basePath), 'sg-item' + (cls ? ' ' + cls : ''));
      const ib = el('span', 'sg-ico');
      ib.append(svgIcon(GROUP_ICON[it.grup] || 'file'));
      const body = el('span', 'sg-body');
      const top = el('span', 'sg-top');
      const name = el('span', 'sg-name');
      const t = it.vurgu.length ? it.vurgu : terms;
      name.append(highlight(it.baslik, t));
      top.append(name);
      if (it.ust) top.append(el('span', 'sg-cat', it.ust));
      body.append(top);
      if (it.ozet) { const d = el('span', 'sg-desc'); d.append(highlight(it.ozet, t)); body.append(d); }
      a.append(ib, body);
      return a;
    };
    const redirectOption = (y, note) => {
      const a = option(y.url, 'sg-yon');
      a.append(svgIcon('lock'));
      const b = el('span', 'sg-body');
      b.append(el('span', 'sg-name', y.metin || 'Doğrulama aracını açın'));
      b.append(el('span', 'sg-desc', note));
      a.append(b);
      return a;
    };

    // Liste görünür alanın (visualViewport: mobil klavye açıkken küçülür) altına taşmaz; sığmazsa iç kaydırma.
    // Yer çok azsa (klavye + sayfanın altındaki kutu) önce kutu yukarı kaydırılır. Stil CSSOM ile (CSP: style niteliği yazılmaz).
    const vv = window.visualViewport;
    const fit = () => {
      if (pop.hidden || getComputedStyle(pop).position === 'static') { pop.style.maxHeight = ''; return; }
      const bottom = vv ? vv.offsetTop + vv.height : window.innerHeight;
      let room = bottom - pop.getBoundingClientRect().top - 8;
      if (room < 220 && input.getBoundingClientRect().top > 80) {
        input.scrollIntoView({ block: 'start' });
        room = bottom - pop.getBoundingClientRect().top - 8;
      }
      pop.style.maxHeight = Math.min(560, Math.max(160, Math.floor(room))) + 'px';
    };
    if (vv) { vv.addEventListener('resize', fit); vv.addEventListener('scroll', fit); }
    window.addEventListener('resize', fit);

    const show = (nodes, msg) => {
      pop.replaceChildren(...nodes);
      pop.hidden = false;
      input.setAttribute('aria-expanded', 'true');
      setActive(-1);
      fit();
      announce(msg);
    };

    // Kişisel veri: istek yok, tek satır (doğrulama aracı).
    const renderPersonal = (y) => {
      options = [];
      gidx = 0;
      if (!y.url) { close(); return; }
      show([redirectOption(y, 'Kişisel veri biçimi: aranmaz, kaydedilmez, adres çubuğuna yazılmaz.')],
        'Kişisel veri biçiminde değer; aranmadı. ' + (y.metin || 'Doğrulama aracı önerildi.'));
    };

    const render = (q, raw) => {
      options = [];
      gidx = 0;
      const d = shape(raw);
      const terms = Array.from(new Set(fold(q).split(' ').filter((t) => t.length >= 2)));
      const nodes = [];
      const short = Array.from(q).length < 3;
      // Grubun 'toplam'ı en iyi eşleşmeyi de sayar (sözleşme); grubu listede yoksa +1 (AramaSunum::toplam ile aynı)
      let total = d.enIyi && !d.gruplar.some((g) => g.kod === d.enIyi.grup) ? 1 : 0;
      d.gruplar.forEach((g) => { total += g.toplam; });

      if (d.yonlendir) nodes.push(redirectOption({ metin: d.yonlendir.metin, url: fixUrl(d.yonlendir.url, basePath) }, 'Kişisel veri biçimi: aranmaz.'));
      if (d.enIyi) {
        const g = group('En iyi eşleşme');
        g.classList.add('sg-best');
        g.append(itemOption(d.enIyi, terms, 'sg-best-opt'));
        nodes.push(g);
      }
      d.gruplar.forEach((gr) => {
        const g = group(gr.ad, gr.toplam > 1 ? nf(gr.toplam) : '');
        gr.ogeler.slice(0, PER_GROUP).forEach((it) => g.append(itemOption(it, terms)));
        if (gr.kart) {
          const a = option(fixUrl(gr.kart.url, basePath), 'sg-kart');
          a.append(el('span', '', gr.kart.metin));
          g.append(a);
        }
        nodes.push(g);
      });
      if (!d.enIyi && !d.gruplar.length && !d.yonlendir) {
        const empty = el('div', 'sg-empty');
        empty.setAttribute('aria-hidden', 'true');
        // Kısa sorguda (2 harf) "bulunamadı" yanlış sinyal verir: nötr ipucu
        empty.textContent = short ? 'Yazmaya devam edin…' : '"' + q + '" için sonuç bulunamadı.';
        nodes.push(empty);
      }
      if (d.oneri && fold(d.oneri) !== fold(q)) {
        const a = option(allUrl(d.oneri), 'sg-sug');
        a.append('Bunu mu demek istediniz: ', el('b', '', d.oneri));
        nodes.push(a);
      }
      const all = option(allUrl(q), 'sg-all');
      all.append(svgIcon('search'), el('span', '', total ? 'Tüm sonuçlar (' + nf(total) + ')' : '"' + q + '" için arama sayfası'), el('span', 'sg-arrow', '→'));
      nodes.push(all);

      const parts = [];
      if (total) parts.push(nf(total) + ' sonuç.');
      if (d.enIyi) parts.push('En iyi eşleşme: ' + d.enIyi.baslik + '.');
      if (d.gruplar.length) parts.push(d.gruplar.map((g) => g.ad + ' ' + g.toplam).join(', ') + '.');
      if (!total) parts.push(short ? 'Yazmaya devam edin.' : 'Sonuç bulunamadı.');
      if (d.oneri && fold(d.oneri) !== fold(q)) parts.push('Öneri: ' + d.oneri + '.');
      if (options.length > 1) parts.push('Seçmek için aşağı ok tuşunu kullanın.');
      show(nodes, parts.join(' '));
    };

    const run = (raw) => {
      const q = norm(raw).slice(0, maxLen);
      lastQ = q;
      if (ctrl) { ctrl.abort(); ctrl = null; }
      const p = personalTarget(q);
      if (p) { renderPersonal(p); return; }
      if (Array.from(q).length < MIN) { close(); live.textContent = ''; return; }
      // Yazılmakta olan kişisel veri gönderilmez (kısa kodlar, VD kodu 6 hane, yıl vb. etkilenmez)
      if (personalPartial(q)) { close(); return; }
      const key = fold(q);
      if (cache.has(key)) { render(q, cache.get(key)); return; }
      ctrl = new AbortController();
      const my = ctrl;
      fetch(endpoint + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, signal: my.signal, credentials: 'same-origin' })
        .then((r) => (r.ok ? r.json() : Promise.reject(new Error('HTTP ' + r.status))))
        .then((data) => {
          if (!data || typeof data !== 'object') return;
          cachePut(key, data);
          // Yarışan yanıt: yalnız hâlâ geçerli sorgunun yanıtı çizilir (iptal edilmeyen eski istek de olsa)
          if (lastQ === q && document.activeElement === input) render(q, data);
        })
        .catch(() => { /* iptal ya da uç yok: form normal çalışır */ })
        .finally(() => { if (ctrl === my) ctrl = null; });
    };

    input.addEventListener('input', (e) => {
      if (e.isComposing) return;
      clearTimeout(timer);
      // Kişisel veri biçimi beklemeden algılanır (öneri isteği hiç gönderilmez)
      if (personalKind(norm(input.value))) { run(input.value); return; }
      timer = setTimeout(() => run(input.value), DELAY);
    });
    input.addEventListener('compositionend', () => { clearTimeout(timer); timer = setTimeout(() => run(input.value), DELAY); });
    input.addEventListener('keydown', (e) => {
      if (e.isComposing) return;
      const n = options.length;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (!isOpen()) { if (Array.from(norm(input.value)).length >= MIN) { e.preventDefault(); clearTimeout(timer); run(input.value); } return; }
        e.preventDefault();
        if (!n) return;
        // Gruplar arası tek sıra; son öğeden sonra / ilk öğeden önce seçim kalkar ve giriş metnine dönülür (yerel combobox davranışı)
        let next;
        if (e.key === 'ArrowDown') next = active + 1 >= n ? -1 : active + 1;
        else next = active === -1 ? n - 1 : active - 1;
        setActive(next);
      } else if (e.key === 'Home' && isOpen() && active >= 0) { e.preventDefault(); setActive(0); } else if (e.key === 'End' && isOpen() && active >= 0) { e.preventDefault(); setActive(n - 1); } else if (e.key === 'Enter') {
        if (isOpen() && active >= 0 && options[active]) {
          e.preventDefault();
          const href = options[active].href;
          close();
          location.assign(href);
        }
        // Seçim yoksa form gönderilir (/arama?q=…; kişisel veride submit dinleyicisi aracı açar)
      } else if (e.key === 'Escape') {
        if (isOpen()) { e.preventDefault(); e.stopPropagation(); close(); }
      } else if (e.key === 'Tab') {
        close();
      }
    });
    input.addEventListener('blur', () => { setTimeout(() => { if (document.activeElement !== input && !pop.contains(document.activeElement)) close(); }, 120); });
    // Fareyle/dokunarak seçim: odak girişte kalır, bağlantı yerel olarak açılır (Ctrl/orta tık yeni sekme dahil)
    pop.addEventListener('mousedown', (e) => { if (e.button === 0) e.preventDefault(); });
    pop.addEventListener('mousemove', (e) => {
      const o = e.target.closest('[role=option]');
      const i = o ? options.indexOf(o) : -1;
      if (i >= 0 && i !== active) setActive(i);
    });
    pop.addEventListener('click', () => { setTimeout(close, 0); });
    form.addEventListener('submit', (e) => {
      close();
      // Kişisel veri adres çubuğuna (ve sunucu erişim günlüğüne) taşınmaz: doğrudan doğrulama aracı
      const p = personalTarget(norm(input.value));
      if (p) {
        e.preventDefault();
        if (p.url) location.assign(safeHref(p.url));
      }
    });
    document.addEventListener('click', (e) => { if (isOpen() && !form.contains(e.target)) close(); });
    window.addEventListener('pageshow', () => close());
    form._sgClose = close;
    return input;
  }

  document.querySelectorAll('form.search-form').forEach(attach);

  // ---------- Üst bilgi arama paneli ----------
  // Masaüstünde (≥1024 px) büyüteç bağlantısı başlığın altında açılan paneli gösterir; dar ekranda mobil menüyü açıp
  // oradaki arama alanına odaklanır. JS kapalıyken bağlantı /arama sayfasına gider. Kısayollar: "/" ve Ctrl/⌘+K.
  const trigger = document.querySelector('[data-search-open]');
  const panel = document.getElementById('hdr-search');
  const panelInput = panel?.querySelector('input[type=search]');
  const mbtn = document.querySelector('[data-mnav]');
  const mnav = document.getElementById('mnav');
  const pageInput = document.querySelector('main form.search-page-form input[type=search][name=q]');

  const setPanel = (open, focusBack) => {
    if (!panel || !trigger) return;
    panel.hidden = !open;
    trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) { panelInput?.focus(); panelInput?.select(); } else {
      panel.querySelector('form')?._sgClose?.();
      if (focusBack) trigger.focus();
    }
  };
  const openSearch = () => {
    // /arama sayfasında sayfadaki arama alanı kullanılır
    if (pageInput && pageInput.offsetParent !== null) { pageInput.focus(); pageInput.select(); pageInput.scrollIntoView({ block: 'nearest' }); return; }
    if (desktop.matches) { setPanel(true); return; }
    if (mnav && mbtn && !mnav.classList.contains('is-open')) mbtn.click();
    const mi = mnav?.querySelector('input[type=search]');
    if (mi) { mi.focus(); mi.scrollIntoView({ block: 'nearest' }); return; }
    pageInput?.focus();
  };

  if (trigger && panel) {
    trigger.setAttribute('role', 'button');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', 'hdr-search');
    trigger.setAttribute('aria-keyshortcuts', '/ Control+K');
    trigger.title = 'Sitede ara (/ veya Ctrl+K)';
    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      if (desktop.matches && !panel.hidden) { setPanel(false); return; }
      openSearch();
    });
    trigger.addEventListener('keydown', (e) => { if (e.key === ' ') { e.preventDefault(); trigger.click(); } });
    panel.querySelector('[data-search-close]')?.addEventListener('click', () => setPanel(false, true));
    panel.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !e.defaultPrevented) { e.preventDefault(); setPanel(false, true); } });
    panel.addEventListener('focusout', (e) => { if (!panel.hidden && e.relatedTarget && !panel.contains(e.relatedTarget) && e.relatedTarget !== trigger) setPanel(false); });
    document.addEventListener('click', (e) => { if (!panel.hidden && !panel.contains(e.target) && !trigger.contains(e.target)) setPanel(false); });
    desktop.addEventListener?.('change', (e) => { if (!e.matches && !panel.hidden) setPanel(false); });
  }

  const editable = (t) => t instanceof Element && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName));
  document.addEventListener('keydown', (e) => {
    if (e.defaultPrevented || e.isComposing) return;
    const k = (e.key || '').toLowerCase();
    const slash = e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey && !editable(e.target);
    const ctrlK = k === 'k' && (e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey;
    if (!slash && !ctrlK) return;
    if (!trigger && !pageInput) return;
    e.preventDefault();
    openSearch();
  });
})();
