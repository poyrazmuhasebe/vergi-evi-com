/* Yönetim paneli davranışları — bağımlılıksız, ES2020 */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const csrf = $('meta[name="csrf-token"]')?.content || '';

  // Mobil yan menü
  $$('[data-toggle]').forEach((b) => b.addEventListener('click', () => {
    document.getElementById(b.dataset.toggle)?.classList.toggle('is-open');
  }));

  // Onay isteyen düğmeler
  document.addEventListener('click', (ev) => {
    const el = ev.target.closest('[data-confirm]');
    if (el && !window.confirm(el.dataset.confirm)) ev.preventDefault();
  });

  // Karakter sayacı
  $$('[data-count]').forEach((f) => {
    const limit = parseInt(f.dataset.count, 10) || 0;
    const out = document.createElement('small');
    out.className = 'counter';
    f.insertAdjacentElement('afterend', out);
    const upd = () => {
      const n = f.value.length;
      out.textContent = n + (limit ? ' / ' + limit : '') + ' karakter';
      out.classList.toggle('is-over', limit > 0 && n > limit);
    };
    f.addEventListener('input', upd);
    upd();
  });

  // SERP önizleme
  const st = $('input[name="title"]'), sd = $('textarea[name="description"]');
  const pt = $('[data-serp-title]'), pd = $('[data-serp-desc]');
  if (pt && st) st.addEventListener('input', () => { pt.textContent = st.value || pt.textContent; });
  if (pd && sd) sd.addEventListener('input', () => { pd.textContent = sd.value; });

  // Sayfa kart değeri canlı önizleme (sayfa düzenleme; GET …/sayfalar/kart-onizleme?v=, yan etkisiz)
  const kv = $('[data-kart-onizleme]'), kvOut = $('[data-kart-cikti]');
  if (kv && kvOut) {
    let zm = 0, seq = 0;
    kv.addEventListener('input', () => {
      clearTimeout(zm);
      zm = setTimeout(async () => {
        const my = ++seq;
        try {
          const r = await fetch(kv.dataset.kartOnizleme + '?v=' + encodeURIComponent(kv.value), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
          const d = await r.json();
          if (my !== seq) return;
          kvOut.textContent = '';
          if (!d.ok) {
            kvOut.textContent = d.empty ? 'Boş: kartta sayfa özeti görünür.' : 'Çözülemedi (bilinmeyen ya da boş yer tutucu): kartta sayfa özeti görünür.';
            return;
          }
          if (d.label) { const b = document.createElement('b'); b.textContent = d.label; kvOut.append(b, ' · '); }
          const s = document.createElement('strong'); s.textContent = d.value; kvOut.append(s);
          if (d.note) kvOut.append(' — ' + d.note);
        } catch (e) { /* önizleme isteğe bağlı; kayıt etkilenmez */ }
      }, 300);
    });
  }

  // Renk seçici eşleme
  $$('[data-color-sync]').forEach((c) => {
    const t = c.nextElementSibling;
    c.addEventListener('input', () => { t.value = c.value; });
    t.addEventListener('input', () => { if (/^#[0-9a-f]{6}$/i.test(t.value)) c.value = t.value; });
  });

  // Sekmeler (ayarlar)
  const tabs = $$('[data-tab]');
  if (tabs.length) {
    const show = (id) => {
      tabs.forEach((t) => t.classList.toggle('is-active', t.dataset.tab === id));
      $$('[data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== id; });
      const inp = $('[data-tab-input]');
      if (inp) inp.value = id;
    };
    tabs.forEach((t) => t.addEventListener('click', (e) => { e.preventDefault(); show(t.dataset.tab); history.replaceState(null, '', '#' + t.dataset.tab); }));
    const initial = location.hash.slice(1);
    show(tabs.some((t) => t.dataset.tab === initial) ? initial : tabs[0].dataset.tab);
  }

  // SSS satırı ekle
  $$('[data-repeat-add]').forEach((b) => b.addEventListener('click', () => {
    const box = b.previousElementSibling;
    const last = box.lastElementChild;
    const clone = last.cloneNode(true);
    $$('input,textarea', clone).forEach((i) => { i.value = ''; });
    box.appendChild(clone);
  }));

  const post = async (url, body) => {
    const r = await fetch(url, { method: 'POST', body, headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf, Accept: 'application/json' }, credentials: 'same-origin' });
    let data = {};
    try { data = await r.json(); } catch (_) { data = { ok: false, message: 'Sunucu yanıtı okunamadı.' }; }
    return data;
  };

  const toast = (msg, ok = true) => {
    const t = document.createElement('div');
    t.className = 'toast ' + (ok ? 'toast-ok' : 'toast-err');
    t.setAttribute('role', 'status');
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 3500);
  };

  // Yayın anahtarı (AJAX)
  $$('form[data-ajax-toggle]').forEach((f) => f.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = $('button', f);
    const d = await post(f.action, new FormData(f));
    if (d.ok) {
      btn.classList.toggle('is-on', d.active === 1);
      btn.setAttribute('aria-pressed', d.active === 1 ? 'true' : 'false');
      toast(d.active === 1 ? 'Araç yayına alındı.' : 'Araç yayından kaldırıldı.');
    } else toast(d.message || 'İşlem başarısız.', false);
  }));

  // Tek tıkla görsel yükleme
  $$('form[data-media-upload]').forEach((f) => {
    const input = $('input[type=file]', f);
    input.addEventListener('change', async () => {
      if (!input.files.length) return;
      const card = f.closest('.media-card');
      card.classList.add('is-busy');
      const d = await post(f.action, new FormData(f));
      card.classList.remove('is-busy');
      if (d.ok) {
        const img = $('[data-media-img]', card);
        if (img) img.src = d.url;
        toast(d.message || 'Görsel güncellendi.');
        setTimeout(() => location.reload(), 900);
      } else toast(d.message || 'Yükleme başarısız.', false);
      input.value = '';
    });
  });

  // Sürükle-bırak sıralama
  $$('table[data-sortable]').forEach((tbl) => {
    const body = $('tbody', tbl);
    let drag = null;
    $$('tr', body).forEach((tr) => {
      const handle = $('.drag', tr);
      if (!handle) return;
      handle.addEventListener('mousedown', () => { tr.draggable = true; });
      tr.addEventListener('dragstart', () => { drag = tr; tr.classList.add('is-drag'); });
      tr.addEventListener('dragend', async () => {
        tr.classList.remove('is-drag');
        tr.draggable = false;
        const ids = $$('tr', body).map((r) => r.dataset.id);
        const d = await post(tbl.dataset.sortable, JSON.stringify({ ids, _csrf: csrf }));
        toast(d.ok ? 'Sıralama kaydedildi.' : (d.message || 'Sıralama kaydedilemedi.'), !!d.ok);
      });
      tr.addEventListener('dragover', (e) => {
        e.preventDefault();
        if (!drag || drag === tr) return;
        const rect = tr.getBoundingClientRect();
        body.insertBefore(drag, e.clientY < rect.top + rect.height / 2 ? tr : tr.nextSibling);
      });
    });
  });
})();

// Kod ile eşitle: toplu seçim düğmeleri
(() => {
  const boxes = () => document.querySelectorAll('.sync-form input[name^="f["]');
  document.querySelector('[data-sync-all]')?.addEventListener('click', () => boxes().forEach((i) => { i.checked = true; }));
  document.querySelector('[data-sync-safe]')?.addEventListener('click', () => boxes().forEach((i) => { i.checked = i.dataset.state === 'code'; }));
})();
