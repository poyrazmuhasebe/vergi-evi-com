/* e-Arşiv Fatura aracı — istemci. Bağımlılıksız (ES2020).
   Güvenlik: GİB verisi DOM'a yalnızca textContent ile yazılır; fatura HTML'i yalnızca sandbox'lı iframe'de açılır. */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const root = $('[data-earsiv]');

  // ------------------------------------------------------------ yardımcılar
  const h = (tag, attrs = {}, ...kids) => {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs || {})) {
      if (v === false || v == null) continue;
      if (k === 'class') el.className = v;
      else if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
      else if (k === 'html') el.innerHTML = v; // yalnızca sabit (kod içi) metinler için
      else el.setAttribute(k, v === true ? '' : v);
    }
    kids.flat().forEach((c) => { if (c != null && c !== false) el.append(c instanceof Node ? c : document.createTextNode(String(c))); });
    return el;
  };
  const icon = (name) => {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('class', 'ico'); svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS(ns, 'use');
    const sprite = (document.querySelector('use')?.getAttribute('href') || '').split('#')[0];
    use.setAttribute('href', sprite + '#' + name);
    svg.append(use);
    return svg;
  };
  const fmt = (n) => (Number.isFinite(n) ? n : 0).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const num = (v) => {
    const s = String(v ?? '').trim();
    if (!/^(\d+([.,]\d*)?|[.,]\d+)$/.test(s)) return null;
    return parseFloat(s.replace(',', '.'));
  };
  const isoToTr = (iso) => (iso ? iso.split('-').reverse().join('/') : '');
  const trToIso = (tr) => (tr && /^\d{2}\/\d{2}\/\d{4}$/.test(tr) ? tr.split('/').reverse().join('-') : '');
  const toast = (msg, ok = true) => {
    const t = h('div', { class: 'toast ' + (ok ? 'toast-ok' : 'toast-err'), role: 'status' }, msg);
    document.body.append(t);
    setTimeout(() => t.remove(), 4500);
  };
  const store = {
    get(k, d) { try { const v = localStorage.getItem(k); return v ? JSON.parse(v) : d; } catch (_) { return d; } },
    set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (_) { /* depolama kapalı */ } },
  };
  const lowerTr = (s) => String(s || '').toLocaleLowerCase('tr-TR').trim();

  // ------------------------------------------------------------ giriş ekranı
  const login = $('[data-earsiv-login]');
  if (login) {
    const code = $('[data-remember-code]', login);
    const rem = $('[data-remember-toggle]', login);
    const saved = store.get('ea-kod', null);
    if (saved && code) { code.value = saved; rem.checked = true; }
    login.addEventListener('submit', () => {
      if (rem.checked && code.value.trim()) store.set('ea-kod', code.value.trim());
      else try { localStorage.removeItem('ea-kod'); } catch (_) { /* yok say */ }
      const b = $('button[type=submit]', login); b.classList.add('is-busy'); b.disabled = true;
    });
    // Geri tuşuyla (bfcache) dönüldüğünde düğme "meşgul" ve devre dışı kalmasın.
    window.addEventListener('pageshow', () => {
      const b = $('button[type=submit]', login); if (b) { b.classList.remove('is-busy'); b.disabled = false; }
    });
    const mock = $('[data-mock-toggle]', login);
    mock?.addEventListener('change', () => {
      $$('input[name=kullanici_kodu],input[name=sifre]', login).forEach((i) => { i.required = !mock.checked; });
    });
  }
  if (!root) return;

  const base = root.dataset.base;
  const csrf = root.dataset.csrf;
  const userKey = root.dataset.user || 'x';

  const api = async (action, body = {}) => {
    let res;
    try {
      res = await fetch(base + '/api/' + action, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, 'X-Requested-With': 'fetch', Accept: 'application/json' },
        body: JSON.stringify(body),
      });
    } catch (_) {
      return { ok: false, message: 'Sunucuya ulaşılamadı. İnternet bağlantınızı kontrol edin.' };
    }
    let data;
    try { data = await res.json(); } catch (_) { data = { ok: false, message: 'Sunucudan beklenmeyen bir yanıt geldi (HTTP ' + res.status + ').' }; }
    if (data.relogin) {
      toast(data.message || 'Oturum sona erdi.', false);
      setTimeout(() => { location.href = base; }, 1200);
    }
    return data;
  };
  const busy = (btn, on) => { if (!btn) return; btn.disabled = on; btn.classList.toggle('is-busy', on); };

  // ------------------------------------------------------------ defterler (yalnızca tarayıcıda)
  const books = {
    buyers: () => store.get('ea-alici-' + userKey, []),
    items: () => store.get('ea-kalem-' + userKey, []),
    addBuyer(b) {
      if (!b.vknTckn) return;
      const list = this.buyers().filter((x) => x.vknTckn !== b.vknTckn);
      list.unshift(b);
      store.set('ea-alici-' + userKey, list.slice(0, 50));
    },
    removeBuyer(v) { store.set('ea-alici-' + userKey, this.buyers().filter((x) => x.vknTckn !== v)); },
    addItem(name) {
      name = String(name || '').trim().slice(0, 500);
      if (!name) return false;
      const list = this.items().filter((x) => lowerTr(x) !== lowerTr(name));
      list.unshift(name);
      store.set('ea-kalem-' + userKey, list.slice(0, 50));
      return true;
    },
    removeItem(name) { store.set('ea-kalem-' + userKey, this.items().filter((x) => x !== name)); },
  };

  // ------------------------------------------------------------ diyalog
  const dlg = $('#ea-dialog');
  const openDialog = (title, body, actions) => {
    $('#ea-dialog-title').textContent = title;
    const b = $('#ea-dialog-body'); b.replaceChildren(...[].concat(body));
    const f = $('#ea-dialog-foot'); f.replaceChildren(h('button', { class: 'btn btn-ghost', type: 'button', onclick: () => dlg.close() }, 'Vazgeç'), ...[].concat(actions || []));
    dlg.showModal();
  };
  $$('dialog [data-close]').forEach((b) => b.addEventListener('click', () => b.closest('dialog').close()));
  const viewer = $('#ea-viewer');
  let frame = null;
  // Her görüntülemede yeni iframe: sandbox'lı (allow-same-origin YOK) → ana sayfanın çerezlerine/DOM'una erişemez;
  // Fatura HTML'i kendi adresinden (src) yüklenir: yanıtın kendi CSP başlığı (InvoiceHtml::CSP + sandbox) uygulanır.
  // srcdoc kullanılmaz; srcdoc belgesi ana sayfanın CSP'sini devralır ve GİB HTML'indeki satır içi karekod betiği çalışmazdı.
  const newFrame = () => {
    const f = document.createElement('iframe');
    f.setAttribute('sandbox', 'allow-scripts allow-modals');
    f.setAttribute('referrerpolicy', 'no-referrer');
    f.title = 'Fatura görüntüsü';
    const box = $('.modal-body', viewer);
    box.replaceChildren(f);
    return f;
  };
  $('[data-print-invoice]')?.addEventListener('click', () => frame?.contentWindow?.postMessage({ cmd: 'yazdir' }, '*'));
  viewer?.addEventListener('close', () => { $('.modal-body', viewer).replaceChildren(); frame = null; });
  const showInvoice = async (row) => {
    const q = new URLSearchParams({ od: row.onayDurumu || 'Onaylanmadı', td: row.talepDurum || '', ii: row.iptalItiraz || '' });
    $('#ea-viewer-title').textContent = 'Fatura ' + (row.belgeNumarasi || '');
    viewer.showModal();
    frame = newFrame();
    frame.srcdoc = '<p style="font-family:sans-serif;padding:16px">Fatura GİB\'den alınıyor…</p>';
    // Bekleme metni yüklenince src verilip srcdoc kaldırılır: iframe fatura adresine geçer.
    const f = frame, src = base + '/goruntule/' + encodeURIComponent(row.ettn) + '?' + q.toString();
    f.addEventListener('load', () => { if (frame === f) { f.src = src; f.removeAttribute('srcdoc'); } }, { once: true });
  };

  // ------------------------------------------------------------ tarih aralığı
  const rangeError = (bas, bit) => {
    if (!bas || !bit) return 'Başlangıç ve bitiş tarihini seçin.';
    const a = new Date(bas + 'T00:00:00'), b = new Date(bit + 'T00:00:00'), now = new Date();
    if (a > now || b > now) return 'Sorgu tarihi bugünden ileri olamaz.';
    if (b < a) return 'Bitiş tarihi başlangıçtan önce olamaz.';
    if (bas.slice(0, 7) !== bit.slice(0, 7)) return 'GİB yalnızca aynı ay içindeki tarihlerin sorgulanmasına izin veriyor.';
    if ((b - a) / 86400000 > 6) return 'GİB tek sorguda en fazla 7 günlük aralığa izin veriyor.';
    return null;
  };
  const lastRange = {};
  const bindRange = (id, loader) => {
    const f = $('[data-range-form="' + id + '"]');
    if (!f) return;
    f.addEventListener('submit', async (e) => {
      e.preventDefault();
      const bas = f.bas.value, bit = f.bit.value;
      const err = rangeError(bas, bit);
      if (err) { toast(err, false); return; }
      lastRange[id] = { bas: isoToTr(bas), bit: isoToTr(bit) };
      const btn = $('button[type=submit]', f); busy(btn, true);
      await loader(lastRange[id]);
      busy(btn, false);
    });
    f.requestSubmit();
  };

  // ------------------------------------------------------------ belgeler
  const statusBadge = (r) => {
    if (r.onayDurumu === 'Onaylandı' && r.iptalItiraz !== '1' && r.talepDurum === '1') return h('span', { class: 'badge badge-err' }, 'İptal');
    if (r.onayDurumu === 'Onaylandı') return h('span', { class: 'badge badge-ok' }, 'Onaylı');
    if (r.onayDurumu === 'Silinmiş') return h('span', { class: 'badge' }, 'Silinmiş');
    if (r.onayDurumu === 'Onaylanmadı') return h('span', { class: 'badge badge-warn' }, 'Taslak');
    return h('span', { class: 'badge' }, 'Bilinmiyor');
  };
  const requestText = (r) => {
    const tur = r.iptalItiraz === '1' ? 'İtiraz' : 'İptal';
    return { 0: tur + ' aşamasında', 1: tur + ' kabul edildi', 2: tur + ' reddedildi' }[r.talepDurum] || '';
  };
  const listBox = $('[data-list="belgeler"]');
  const loadDocs = async (range) => {
    listBox.replaceChildren(h('p', { class: 'muted' }, 'Yükleniyor…'));
    const d = await api('belgeler', range);
    if (!d.ok) { listBox.replaceChildren(h('div', { class: 'alert alert-error' }, d.message || 'Liste alınamadı.')); return; }
    if (!d.rows.length) { listBox.replaceChildren(h('p', { class: 'muted' }, 'Bu aralıkta belge yok.')); return; }
    const tbody = h('tbody');
    d.rows.forEach((r) => {
      const hasReq = ['0', '1', '2'].includes(r.talepDurum);
      const acts = h('div', { class: 'row-gap' },
        h('button', { class: 'btn btn-ghost btn-sm', type: 'button', onclick: () => showInvoice(r) }, icon('eye'), 'Görüntüle'),
        r.onayDurumu === 'Onaylanmadı' && h('button', { class: 'btn btn-primary btn-sm', type: 'button', onclick: () => smsFlow(r) }, icon('sign'), 'SMS ile onayla'),
        r.onayDurumu === 'Onaylanmadı' && h('a', { class: 'btn btn-ghost btn-sm', href: base + '/fatura/' + encodeURIComponent(r.ettn) }, icon('edit'), 'Düzenle'),
        r.onayDurumu === 'Onaylanmadı' && h('button', { class: 'btn btn-ghost btn-sm', type: 'button', onclick: () => deleteFlow(r) }, icon('trash'), 'Sil'),
        r.onayDurumu === 'Onaylandı' && !hasReq && h('button', { class: 'btn btn-ghost btn-sm', type: 'button', onclick: () => cancelFlow(r) }, icon('ban'), 'İptal talebi'),
      );
      tbody.append(h('tr', {},
        h('td', {}, h('strong', {}, r.belgeNumarasi || '—'), h('br'), h('small', { class: 'muted' }, r.belgeTarihi || '')),
        h('td', {}, r.aliciUnvanAdSoyad || '', h('br'), h('small', { class: 'muted' }, r.aliciVknTckn || '')),
        h('td', { class: 'r nowrap' }, fmt(parseFloat(r.toplamTutar) || 0)),
        h('td', {}, statusBadge(r), requestText(r) ? h('div', { class: 'small muted' }, requestText(r)) : null),
        h('td', {}, acts),
      ));
    });
    listBox.replaceChildren(h('div', { class: 'table-wrap' }, h('table', { class: 'tbl' },
      h('thead', {}, h('tr', {}, h('th', {}, 'Belge'), h('th', {}, 'Alıcı'), h('th', { class: 'r' }, 'Tutar'), h('th', {}, 'Durum'), h('th', {}, 'İşlemler'))),
      tbody)));
  };
  const reloadDocs = () => lastRange.belgeler && loadDocs(lastRange.belgeler);
  if (listBox) bindRange('belgeler', loadDocs);

  const ackBox = (text) => {
    const cb = h('input', { type: 'checkbox' });
    return { el: h('div', {}, h('div', { class: 'alert alert-warning' }, text), h('label', { class: 'check' }, cb, 'Uyarıyı okudum')), cb };
  };

  function deleteFlow(r) {
    const ack = ackBox('Bu belgeyi silmek üzeresiniz. Silinen taslak geri getirilemez.');
    const reason = h('textarea', { rows: '2', maxlength: '500', required: true });
    const btn = h('button', { class: 'btn btn-danger', type: 'button', disabled: true }, 'Sil');
    ack.cb.addEventListener('change', () => { btn.disabled = !ack.cb.checked; });
    btn.addEventListener('click', async () => {
      if (!reason.value.trim()) { toast('Silme gerekçesini girin.', false); return; }
      busy(btn, true);
      const d = await api('sil', { row: r, aciklama: reason.value.trim() });
      busy(btn, false);
      toast(d.message || (d.ok ? 'Silindi.' : 'Silinemedi.'), d.ok);
      if (d.ok) { dlg.close(); reloadDocs(); }
    });
    openDialog('Taslağı sil: ' + (r.belgeNumarasi || ''), [ack.el, h('label', { class: 'fld' }, h('span', {}, 'Silme gerekçesi'), reason)], btn);
  }

  function cancelFlow(r) {
    const ack = ackBox('Düzenlemiş olduğunuz belge için iptal talebi oluşturmak istiyorsunuz. İptal talebi oluşturduğunuzda bu talep geri çekilemeyecek ve alıcıya iletilecektir.');
    const reason = h('textarea', { rows: '3', maxlength: '255' });
    const cnt = h('small', { class: 'muted' }, '0/255');
    reason.addEventListener('input', () => { cnt.textContent = reason.value.length + '/255'; });
    const btn = h('button', { class: 'btn btn-danger', type: 'button', disabled: true }, 'İptal talebi oluştur');
    ack.cb.addEventListener('change', () => { btn.disabled = !ack.cb.checked; });
    btn.addEventListener('click', async () => {
      if (!reason.value.trim()) { toast('Gerekçe girin.', false); return; }
      busy(btn, true);
      const d = await api('iptal', { row: r, aciklama: reason.value.trim() });
      busy(btn, false);
      toast(d.message, d.ok);
      if (d.ok) { dlg.close(); reloadDocs(); }
    });
    openDialog('İptal talebi: ' + (r.belgeNumarasi || ''), [ack.el, h('label', { class: 'fld' }, h('span', {}, 'Talep gerekçesi'), reason, cnt)], btn);
  }

  function smsFlow(r) {
    const ack = ackBox('Bu belge imzalandığında geçerlilik kazanacak olup, imzalandıktan sonra düzeltilmesi mümkün değildir.');
    const phone = h('p', { class: 'muted' }, 'Kayıtlı telefon numarası alınıyor…');
    const code = h('input', { type: 'text', inputmode: 'numeric', maxlength: '8', autocomplete: 'one-time-code', placeholder: 'SMS şifresi', disabled: true });
    const timer = h('small', { class: 'muted' });
    const send = h('button', { class: 'btn btn-ghost', type: 'button', disabled: true }, 'Şifre gönder');
    const ok = h('button', { class: 'btn btn-primary', type: 'button', disabled: true }, 'Onayla');
    let left = 0, iv = null;
    const tick = () => {
      left--;
      timer.textContent = left > 0 ? 'Kalan süre: ' + Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0') : 'Süre doldu, yeni şifre isteyin.';
      if (left <= 0) { clearInterval(iv); ok.disabled = true; code.disabled = true; send.disabled = !ack.cb.checked; }
    };
    ack.cb.addEventListener('change', () => { send.disabled = !ack.cb.checked || left > 0; });
    dlg.addEventListener('close', () => clearInterval(iv), { once: true });
    api('sms-telefon').then((d) => {
      phone.textContent = d.ok ? 'Şifre GİB\'de kayıtlı ' + d.masked + ' numaralı telefona gönderilecek.' : (d.message || 'Telefon numarası alınamadı.');
      if (!d.ok) phone.className = 'alert alert-error';
    });
    send.addEventListener('click', async () => {
      busy(send, true);
      const d = await api('sms-gonder');
      busy(send, false);
      if (!d.ok) { toast(d.message, false); return; }
      toast(d.message);
      left = d.seconds || 180; clearInterval(iv); iv = setInterval(tick, 1000); tick();
      send.disabled = true; code.disabled = false; ok.disabled = false; code.focus();
    });
    ok.addEventListener('click', async () => {
      if (!/^\d{4,8}$/.test(code.value.trim())) { toast('SMS ile gelen şifreyi girin.', false); return; }
      busy(ok, true);
      const d = await api('sms-onayla', { row: r, kod: code.value.trim() });
      busy(ok, false);
      toast(d.message, d.ok);
      if (d.ok) { clearInterval(iv); dlg.close(); }
      reloadDocs();
    });
    openDialog('SMS ile onayla: ' + (r.belgeNumarasi || ''), [ack.el, phone, h('div', { class: 'inline-form' }, code), timer], [send, ok]);
  }

  // ------------------------------------------------------------ gelen talepler
  const reqBox = $('[data-list="talepler"]');
  const loadRequests = async (range) => {
    reqBox.replaceChildren(h('p', { class: 'muted' }, 'Yükleniyor…'));
    const d = await api('talepler', range);
    if (!d.ok) { reqBox.replaceChildren(h('div', { class: 'alert alert-error' }, d.message)); return; }
    if (!d.rows.length) { reqBox.replaceChildren(h('p', { class: 'muted' }, 'Bu aralıkta talep yok.')); return; }
    const tbody = h('tbody');
    d.rows.forEach((q) => {
      const pending = /aşama/i.test(q.iptalItirazDurumuColumn || '') || !q.iptalItirazDurumuColumn;
      tbody.append(h('tr', {},
        h('td', {}, h('strong', {}, q.belgeNumarasi || ''), h('br'), h('small', { class: 'muted' }, q.iptalItirazTalepTarihi || '')),
        h('td', {}, q.aliciUnvanAdSoyad || '', h('br'), h('small', { class: 'muted' }, q.aliciVknTckn || '')),
        h('td', {}, q.itirazYontemi ? 'İtiraz (' + q.itirazYontemi + ')' : 'İptal'),
        h('td', {}, q.iptalItirazDurumuColumn || ''),
        h('td', {}, pending ? h('div', { class: 'row-gap' },
          h('button', { class: 'btn btn-primary btn-sm', type: 'button', onclick: () => answerFlow(q, true) }, 'Kabul et'),
          h('button', { class: 'btn btn-ghost btn-sm', type: 'button', onclick: () => answerFlow(q, false) }, 'Reddet')) : ''),
      ));
    });
    reqBox.replaceChildren(h('div', { class: 'table-wrap' }, h('table', { class: 'tbl' },
      h('thead', {}, h('tr', {}, h('th', {}, 'Belge'), h('th', {}, 'Alıcı'), h('th', {}, 'Tür'), h('th', {}, 'Durum'), h('th', {}, ''))), tbody)));
  };
  function answerFlow(q, accept) {
    const ack = ackBox((q.belgeNumarasi || '') + ' numaralı belge için talebi ' + (accept ? 'onaylamak' : 'reddetmek') + ' istiyorsunuz. Bu işlem geri çekilemez.');
    const reason = h('textarea', { rows: '3', maxlength: '255' });
    const btn = h('button', { class: accept ? 'btn btn-primary' : 'btn btn-danger', type: 'button', disabled: true }, accept ? 'Kabul et' : 'Reddet');
    ack.cb.addEventListener('change', () => { btn.disabled = !ack.cb.checked; });
    btn.addEventListener('click', async () => {
      if (!accept && !reason.value.trim()) { toast('Ret gerekçesini girin.', false); return; }
      busy(btn, true);
      const d = await api('talep-yanit', { oid: q.iptalItirazOid, belgeTuru: q.belgeTuru || 'FATURA', kabul: accept, aciklama: reason.value.trim() });
      busy(btn, false);
      toast(d.message, d.ok);
      if (d.ok) { dlg.close(); lastRange.talepler && loadRequests(lastRange.talepler); }
    });
    openDialog(accept ? 'Talebi kabul et' : 'Talebi reddet', [ack.el, !accept && h('label', { class: 'fld' }, h('span', {}, 'Ret gerekçesi'), reason)].filter(Boolean), btn);
  }
  if (reqBox) bindRange('talepler', loadRequests);

  // ------------------------------------------------------------ adıma düzenlenen
  const recBox = $('[data-list="adima"]');
  if (recBox) bindRange('adima', async (range) => {
    recBox.replaceChildren(h('p', { class: 'muted' }, 'Yükleniyor…'));
    const d = await api('adima', range);
    if (!d.ok) { recBox.replaceChildren(h('div', { class: 'alert alert-error' }, d.message)); return; }
    if (!d.rows.length) { recBox.replaceChildren(h('p', { class: 'muted' }, 'Bu aralıkta adınıza düzenlenmiş belge yok.')); return; }
    const tbody = h('tbody');
    d.rows.forEach((r) => tbody.append(h('tr', {},
      h('td', {}, h('strong', {}, r.belgeNumarasi || ''), h('br'), h('small', { class: 'muted' }, r.belgeTarihi || '')),
      h('td', {}, r.saticiUnvanAdSoyad || '', h('br'), h('small', { class: 'muted' }, r.saticiVknTckn || '')),
      h('td', {}, r.belgeTuru || ''), h('td', {}, r.onayli || r.onayDurumu || ''), h('td', {}, r.talepDurumColumn || ''))));
    recBox.replaceChildren(h('div', { class: 'table-wrap' }, h('table', { class: 'tbl' },
      h('thead', {}, h('tr', {}, h('th', {}, 'Belge'), h('th', {}, 'Satıcı'), h('th', {}, 'Tür'), h('th', {}, 'Onay'), h('th', {}, 'Talep'))), tbody)));
  });

  // ------------------------------------------------------------ kullanıcı bilgileri
  const uf = $('[data-user-form]');
  if (uf) {
    api('kullanici').then((d) => {
      if (!d.ok) { toast(d.message, false); return; }
      Object.entries(d.data || {}).forEach(([k, v]) => {
        const el = uf.elements[k];
        if (!el) return;
        if (el.tagName === 'SELECT' && v && !Array.from(el.options).some((o) => o.value === v)) el.append(new Option(v, v));
        el.value = v ?? '';
      });
    });
    uf.addEventListener('submit', async (e) => {
      e.preventDefault();
      const data = {};
      Array.from(uf.elements).forEach((el) => { if (el.name) data[el.name] = el.value; });
      const btn = $('[data-submit]', uf); busy(btn, true);
      const d = await api('kullanici-kaydet', { data });
      busy(btn, false);
      toast(d.message, d.ok);
    });
  }

  // ------------------------------------------------------------ defterler sayfası
  const bookAlici = $('[data-book="alici"]');
  if (bookAlici) {
    // Akıllı arama: ortak çekirdek window.TextMatch (assets/js/textmatch.js, defterler görünümünde bu betikten önce yüklenir).
    // Kelime sırası bağımsız ("yilmaz ahmet" → Ahmet Yılmaz), Türkçe karakter/ek/yazım hatası toleranslı, şirket kısaltmaları
    // eş anlamlı; VKN/TCKN alanında rakam "içerir" araması. Yalnız tarayıcıdaki defter verisi aranır; vurgu DOM güvenli.
    const TM = window.TextMatch;
    const DEFTER_ES = [['ltd', 'limited'], ['aş', 'anonim', 'anonim şirketi'], ['şti', 'şirketi'], ['san', 'sanayi'], ['tic', 'ticaret'], ['inş', 'inşaat']];
    const aliciAlan = (b) => [[b.unvan || '', 10], [((b.ad || '') + ' ' + (b.soyad || '')).trim(), 8], [String(b.vknTckn || ''), 6]];
    const ALICI_OPTS = { numeric: (t, raw, fi) => (fi === 2 ? raw.includes(t) : null) };
    const say = (el, n, toplam, q) => { if (el) el.textContent = !toplam ? '' : (q.trim() ? n + ' / ' + toplam + ' kayıt bulundu.' : toplam + ' kayıt.'); };
    const isaretle = (text, c) => (c ? TM.highlightNode(String(text), c) : String(text));
    const oneriKutu = (q, vocab, inp, yenile) => {
      const s = TM && q.trim() ? TM.suggest(q, vocab) : null;
      if (!s) return null;
      return h('p', { class: 'muted' }, 'Bunu mu demek istediniz? ',
        h('button', { class: 'btn btn-ghost btn-sm', type: 'button', onclick: () => { inp.value = s; yenile(); inp.focus(); } }, s));
    };
    const search = $('[data-book-search="alici"]');
    const aliciSay = $('[data-book-count="alici"]');
    const renderBuyers = () => {
      const q = search.value, all = books.buyers();
      const list = TM ? TM.filter(all, q, aliciAlan, DEFTER_ES, ALICI_OPTS)
        : all.filter((b) => !lowerTr(q) || lowerTr(b.unvan + ' ' + b.ad + ' ' + b.soyad + ' ' + b.vknTckn).includes(lowerTr(q)));
      const c = TM && q.trim() ? TM.compile(q, DEFTER_ES, ALICI_OPTS) : null;
      say(aliciSay, list.length, all.length, q);
      if (!list.length) {
        const oneri = all.length ? oneriKutu(q, all.map((b) => [b.unvan, b.ad, b.soyad].join(' ')).concat(DEFTER_ES.flat()), search, renderBuyers) : null;
        bookAlici.replaceChildren(...[h('p', { class: 'muted' }, all.length ? 'Aramanıza uyan alıcı yok.' : 'Kayıtlı alıcı yok.'), oneri].filter(Boolean));
        return;
      }
      const vknIsaret = (v) => {
        const t = c ? TM.terms(c).find((x) => /^[0-9]+$/.test(x) && v.includes(x)) : null;
        if (!t) return v;
        const i = v.indexOf(t);
        return [v.slice(0, i), h('mark', {}, t), v.slice(i + t.length)];
      };
      bookAlici.replaceChildren(h('div', { class: 'table-wrap' }, h('table', { class: 'tbl' }, h('tbody', {}, list.map((b) => h('tr', {},
        h('td', {}, h('strong', {}, isaretle(b.unvan || ((b.ad || '') + ' ' + (b.soyad || '')), c)), h('br'), h('small', { class: 'muted' }, vknIsaret(String(b.vknTckn || '')))),
        h('td', {}, b.adres || ''),
        h('td', { class: 'actions' }, h('button', { class: 'btn btn-ghost btn-sm', type: 'button', onclick: () => { books.removeBuyer(b.vknTckn); renderBuyers(); } }, 'Sil'))))))));
    };
    search.addEventListener('input', renderBuyers);
    renderBuyers();
    const bookKalem = $('[data-book="kalem"]');
    const kalemAra = $('[data-book-search="kalem"]');
    const kalemSay = $('[data-book-count="kalem"]');
    const renderItems = () => {
      const all = books.items(), q = kalemAra ? kalemAra.value : '';
      const list = TM ? TM.filter(all, q, (n) => [[n, 10]], DEFTER_ES) : all;
      const c = TM && q.trim() ? TM.compile(q, DEFTER_ES) : null;
      say(kalemSay, list.length, all.length, q);
      if (!list.length) {
        const oneri = all.length && kalemAra ? oneriKutu(q, all, kalemAra, renderItems) : null;
        bookKalem.replaceChildren(...[h('p', { class: 'muted' }, all.length ? 'Aramanıza uyan mal/hizmet yok.' : 'Kayıtlı mal/hizmet yok.'), oneri].filter(Boolean));
        return;
      }
      bookKalem.replaceChildren(h('ul', { class: 'book-list' }, list.map((n) => h('li', {}, h('span', {}, isaretle(n, c)),
        h('button', { class: 'btn btn-ghost btn-sm', type: 'button', onclick: () => { books.removeItem(n); renderItems(); } }, 'Sil')))));
    };
    if (kalemAra) kalemAra.addEventListener('input', renderItems);
    renderItems();
    $('[data-item-add]').addEventListener('submit', (e) => {
      e.preventDefault();
      const inp = e.target.ad;
      if (books.items().some((x) => lowerTr(x) === lowerTr(inp.value))) { toast('Zaten kayıtlı.', false); return; }
      if (books.addItem(inp.value)) { inp.value = ''; renderItems(); }
    });
  }

  // ------------------------------------------------------------ fatura formu
  const form = $('[data-invoice-form]');
  if (!form) return;
  const C = JSON.parse($('#ea-consts').textContent);
  const lines = $('[data-lines]', form);
  const tpl = $('#ea-line-tpl');
  const dl = $('#ea-items');
  dl.replaceChildren(...books.items().map((n) => h('option', { value: n })));
  let nonce = Math.random().toString(36).slice(2) + Date.now().toString(36);

  const isTevTip = () => C.tevkifatliTipler.includes(form.faturaTipi.value);
  const addLine = (v = {}) => {
    const node = tpl.content.firstElementChild.cloneNode(true);
    $$('[data-k]', node).forEach((el) => { if (v[el.dataset.k] != null && v[el.dataset.k] !== '') el.value = v[el.dataset.k]; });
    $('[data-remove-line]', node).addEventListener('click', () => {
      if ($$('.ea-line', lines).length <= 1) { toast('En az bir kalem olmalıdır.', false); return; }
      node.remove(); renumber(); recalc();
    });
    lines.append(node);
    renumber(); syncType(); recalc();
    return node;
  };
  const renumber = () => $$('.ea-line', lines).forEach((l, i) => { $('[data-line-no]', l).textContent = (i + 1) + '. kalem'; });
  const syncType = () => {
    const tev = isTevTip();
    $$('[data-tev-wrap]', lines).forEach((w) => { w.hidden = !tev; if (!tev) $('select', w).value = ''; });
    $('[data-iade]', form).hidden = !C.iadeTipleri.includes(form.faturaTipi.value);
    $('[data-kur]', form).hidden = form.paraBirimi.value === 'TRY';
  };
  const lineVals = (l) => Object.fromEntries($$('[data-k]', l).map((el) => [el.dataset.k, el.value.trim()]));

  const recalc = () => {
    const t = { malHizmet: 0, iskonto: 0, kdv: 0, tevkifat: 0 };
    $$('.ea-line', lines).forEach((l) => {
      const v = lineVals(l);
      const m = num(v.miktar), f = num(v.birimFiyat), isk = v.iskontoOrani === '' ? 0 : num(v.iskontoOrani);
      const sum = $('[data-line-sum]', l);
      if (m == null || f == null || isk == null) { sum.textContent = ''; return; }
      const brut = m * f, iT = brut * (isk / 100), net = brut - iT, kdv = net * (parseInt(v.kdvOrani, 10) / 100);
      const tk = v.tevkifatKodu && C.tevkifat[v.tevkifatKodu] ? C.tevkifat[v.tevkifatKodu].oran : null;
      const tev = tk != null ? kdv * (tk / 10) : 0;
      t.malHizmet += net; t.iskonto += iT; t.kdv += kdv; t.tevkifat += tev;
      sum.textContent = 'Tutar: ' + fmt(net) + ' · KDV: ' + fmt(kdv) + (tk != null ? ' · Tevkifat (' + tk + '/10): ' + fmt(tev) : '');
    });
    t.vergilerDahil = t.malHizmet + t.kdv;
    t.odenecek = t.vergilerDahil - t.tevkifat;
    Object.entries(t).forEach(([k, v]) => { const c = $('[data-t="' + k + '"]', form); if (c) c.textContent = fmt(v); });
    $('[data-tev-row]', form).hidden = t.tevkifat === 0;
  };
  form.addEventListener('input', (e) => { if (e.target.closest('.ea-line')) recalc(); });
  form.addEventListener('change', (e) => {
    if (e.target.name === 'faturaTipi' || e.target.name === 'paraBirimi') { syncType(); recalc(); }
    if (e.target.closest('.ea-line')) recalc();
  });

  // Alıcı sorgusu (400 ms gecikmeli)
  const vkn = form.vknTckn;
  const vstat = $('[data-vkn-status]', form);
  let vt = null, lastQ = '';
  const clearBuyer = () => { ['unvan', 'ad', 'soyad', 'vergiDairesi'].forEach((k) => { form[k].value = ''; }); };
  const setKind = (len) => {
    const isV = len !== 11;
    $('[data-unvan-wrap]', form).hidden = !isV;
    $$('[data-ad-wrap]', form).forEach((w) => { w.hidden = isV; });
  };
  const lookup = async (v) => {
    lastQ = v;
    vstat.textContent = 'GİB\'den sorgulanıyor…'; vstat.className = 'muted';
    const d = await api('mukellef', { vknTckn: v });
    if (v !== lastQ) return;
    if (d.ok) {
      form.unvan.value = d.data.unvan || ''; form.ad.value = d.data.ad || ''; form.soyad.value = d.data.soyad || '';
      form.vergiDairesi.value = d.data.vergiDairesi || '';
      vstat.textContent = '✓ GİB kaydı bulundu.'; vstat.className = 'ok-text';
      const saved = books.buyers().find((b) => b.vknTckn === v);
      if (saved) { ['ulke', 'adres', 'il', 'ilce'].forEach((k) => { if (!form[k].value && saved[k]) form[k].value = saved[k]; }); }
    } else {
      clearBuyer();
      vstat.textContent = d.message || 'Sorgu başarısız.'; vstat.className = 'err-text';
    }
  };
  vkn.addEventListener('input', () => {
    vkn.value = vkn.value.replace(/\D/g, '').slice(0, 11);
    clearBuyer(); setKind(vkn.value.length); clearTimeout(vt);
    if (vkn.value.length === 10 || vkn.value.length === 11) vt = setTimeout(() => lookup(vkn.value), 400);
    else { vstat.textContent = '10 haneli VKN ya da 11 haneli TCKN girin; bilgiler GİB\'den gelir.'; vstat.className = ''; }
  });

  $('[data-add-line]', form).addEventListener('click', () => { const n = addLine(); $('[data-k=ad]', n).focus(); });
  $('[data-pick-buyer]', form).addEventListener('click', () => {
    const list = books.buyers();
    if (!list.length) { toast('Alıcı defteriniz boş. Fatura oluşturdukça alıcılar buraya eklenir.', false); return; }
    openDialog('Kayıtlı alıcılar', h('ul', { class: 'book-list' }, list.map((b) => h('li', {},
      h('span', {}, (b.unvan || (b.ad + ' ' + b.soyad)) + ' — ' + b.vknTckn),
      h('button', { class: 'btn btn-primary btn-sm', type: 'button', onclick: () => {
        dlg.close();
        vkn.value = b.vknTckn; setKind(b.vknTckn.length);
        ['ulke', 'adres', 'il', 'ilce'].forEach((k) => { form[k].value = b[k] || form[k].value; });
        lookup(b.vknTckn);
      } }, 'Seç')))), []);
  });

  const collect = () => {
    const g = (n) => (form[n] ? form[n].value.trim() : '');
    return {
      faturaUuid: g('faturaUuid'), belgeNumarasi: g('belgeNumarasi'),
      faturaTarihi: isoToTr(g('tarih')), saat: g('saat'), faturaTipi: g('faturaTipi'), paraBirimi: g('paraBirimi'), dovizKuru: g('dovizKuru'),
      iadeFaturaNo: g('iadeFaturaNo'), iadeFaturaTarihi: isoToTr(g('iadeFaturaTarihi')),
      vknTckn: g('vknTckn'), unvan: g('unvan'), ad: g('ad'), soyad: g('soyad'), vergiDairesi: g('vergiDairesi'),
      ulke: g('ulke'), il: g('il'), ilce: g('ilce'), adres: g('adres'), telefon: g('telefon'), eposta: g('eposta'),
      irsaliyeNo: g('irsaliyeNo'), irsaliyeTarihi: isoToTr(g('irsaliyeTarihi')), not: g('not'),
      kalemler: $$('.ea-line', lines).map(lineVals),
    };
  };
  const errBox = $('[data-form-error]', form);
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    errBox.hidden = true;
    const data = collect();
    const today = new Date(); today.setHours(0, 0, 0, 0);
    const fd = new Date(form.tarih.value + 'T00:00:00');
    if (!data.faturaUuid && (today - fd) / 86400000 > 7 && !confirm('7 günden geriye dönük fatura oluşturmaya çalışıyorsunuz. Devam etmek istiyor musunuz?')) return;
    const btn = $('[data-submit]', form); busy(btn, true);
    const d = await api('olustur', { form: data, nonce });
    busy(btn, false);
    if (!d.ok) {
      errBox.textContent = d.message || 'Fatura oluşturulamadı.'; errBox.hidden = false; errBox.scrollIntoView({ block: 'nearest' });
      // Zaman aşımında GİB taslağı oluşturmuş olabilir: aynı anahtar korunur, tekrar gönderim sunucuda reddedilir.
      // Diğer hatalarda (doğrulama, GİB reddi) yeni anahtarla tekrar denenebilir.
      if (!d.timeout) nonce = Math.random().toString(36).slice(2) + Date.now().toString(36);
      return;
    }
    books.addBuyer({ vknTckn: data.vknTckn, unvan: data.unvan, ad: data.ad, soyad: data.soyad, vergiDairesi: data.vergiDairesi, ulke: data.ulke, adres: data.adres, il: data.il, ilce: data.ilce });
    data.kalemler.forEach((k) => books.addItem(k.ad));
    const box = h('div', { class: 'alert alert-success' }, d.message + (d.belgeNumarasi ? ' Belge no: ' + d.belgeNumarasi : ''));
    form.replaceChildren(box, h('div', { class: 'row-gap' },
      h('a', { class: 'btn btn-primary', href: base + '/belgeler' }, 'Belgelere git ve onayla'),
      h('a', { class: 'btn btn-ghost', href: base + '/fatura' }, 'Yeni fatura')));
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // Düzenleme modu
  const editEttn = form.dataset.edit;
  if (editEttn) {
    $('[data-submit-label]', form).textContent = 'Taslağı güncelle';
    api('getir', { ettn: editEttn }).then((d) => {
      if (!d.ok) { errBox.textContent = d.message; errBox.hidden = false; $('[data-submit]', form).disabled = true; addLine(); return; }
      const f = d.form;
      ['faturaUuid', 'belgeNumarasi', 'saat', 'faturaTipi', 'paraBirimi', 'dovizKuru', 'vknTckn', 'unvan', 'ad', 'soyad', 'vergiDairesi', 'ulke', 'adres', 'il', 'ilce', 'telefon', 'eposta', 'irsaliyeNo', 'not']
        .forEach((k) => { if (form[k] != null && f[k] != null) form[k].value = f[k]; });
      form.tarih.value = trToIso(f.faturaTarihi);
      form.irsaliyeTarihi.value = trToIso(f.irsaliyeTarihi);
      setKind((f.vknTckn || '').length);
      $('[data-edit-note]', form).hidden = false;
      $('[data-edit-no]', form).textContent = f.belgeNumarasi;
      f.kalemler.forEach((k) => addLine(k));
      syncType(); recalc();
    });
  } else {
    addLine();
  }
})();
