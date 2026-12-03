/* ortalamavade aracı istemci hesabı — app/tools/ortalamavade/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // Calculator.php ile birebir aynı hesap (app/tools/ortalamavade/Calculator.php).
  const root = document.querySelector('[data-ortalamavade]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]'), AZAMI = +root.dataset.azami, J_AZAMI_HATA = root.dataset.azamiHata || 'En fazla ' + AZAMI + ' satır girilebilir.';
  const list = root.querySelector('[data-rows]'), body = document.querySelector('[data-plan]'), addBtn = root.querySelector('[data-add]');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const RE = /^(\d{4})-(\d{2})-(\d{2})$/;
  const dnum = (iso) => { const m = RE.exec(iso); if (!m) return null; const y = +m[1], mo = +m[2], g = +m[3]; const t = Date.UTC(y, mo - 1, g), d = new Date(t); if (d.getUTCFullYear() !== y || d.getUTCMonth() !== mo - 1 || d.getUTCDate() !== g || y < 1900 || y > 2200) return null; return t / 86400000; };
  const fd = (n) => { const d = new Date(n * 86400000); return String(d.getUTCDate()).padStart(2, '0') + '.' + String(d.getUTCMonth() + 1).padStart(2, '0') + '.' + d.getUTCFullYear(); };
  const yuvarla = (x) => (x < 0 ? -1 : 1) * Math.floor(Math.abs(x) + 0.5);
  const gunTxt = (n) => C.tl(n).replace(/,?0+$/, '');
  const rows = () => [...list.querySelectorAll('[data-row]')];
  const renumber = () => {
    rows().forEach((r, i) => { r.querySelector('[data-no]').textContent = i + 1; r.querySelector('[name="tutar[]"]').setAttribute('aria-label', (i + 1) + '. satır tutar'); r.querySelector('[name="vade[]"]').setAttribute('aria-label', (i + 1) + '. satır vade tarihi'); r.querySelector('[data-del]').hidden = rows().length <= 1; });
    addBtn.hidden = rows().length >= AZAMI;
  };
  let last = null;
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa günler, ağırlıklı ortalama, yuvarlama, ortalama tarih ve paylar onunla;
  // yoksa/bozuksa aşağıdaki yedek hesap. Satırların okunması (satır numaralı hatalar) burada kalır (Calculator::satirlar ile aynı).
  const FR = window.Formul ? window.Formul.arac('ortalamavade') : null;
  const formul = (bazIso, items) => {
    if (!FR) return null;
    const R = FR.hesapla({ baz: bazIso, senetler: items.map(([t, , iso]) => ({ tutar: t, vade: iso })) });
    if (!R || !['toplam', 'ortGun', 'gun'].every((k) => typeof R[k] === 'number') || !R.gunler || !R.paylar
      || !Array.isArray(R.gunler.satirlar) || !Array.isArray(R.paylar.satirlar) || R.gunler.satirlar.length !== items.length || R.paylar.satirlar.length !== items.length) return null;
    const tarih = dnum(String(R.tarih)), ilk = dnum(String(R.ilk)), son = dnum(String(R.son));
    const det = items.map(([t, v], i) => ({ tutar: t, vade: fd(v), gun: R.gunler.satirlar[i].gun, pay: R.paylar.satirlar[i].pay }));
    if (tarih === null || ilk === null || son === null || !det.every((r) => typeof r.gun === 'number' && typeof r.pay === 'number')) return null;
    return { det, toplam: R.toplam, ort: R.ortGun, tarih, ilk, son };
  };
  // Hata ya da boş girişte eski sonuç ekranda kalmaz.
  const temizle = () => {
    ['tarih', 'gun', 'adet', 'aralik', 'toplam'].forEach((k) => out(k, '—'));
    body.replaceChildren(); document.querySelector('[data-plan-wrap]').hidden = true;
  };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #ortalamavade-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('ortalamavade-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['ortalamavade-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    err.hidden = true; last = null; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) ssr.remove();
    const items = []; let dolu = false;
    try {
      if (rows().length > AZAMI) throw new Error(J_AZAMI_HATA); // Calculator::AZAMI_HATA (sunucuyla aynı)
      rows().forEach((r, i) => {
        const t = r.querySelector('[name="tutar[]"]').value.trim(), v = r.querySelector('[name="vade[]"]').value.trim(), no = i + 1;
        if (!t && !v) return;
        dolu = true;
        if (!t) throw new Error(no + '. satır: tutar eksik.');
        if (!v) throw new Error(no + '. satır: vade tarihi eksik.');
        const tn = C.num(t);
        if (!(Number.isFinite(tn) && tn >= 0.01 && tn <= 1e13)) throw new Error(no + ". satır: tutarı 0'dan büyük, rakam ve ondalık için virgülle girin (ör. 10.000,00).");
        const vn = dnum(v); if (vn === null) throw new Error(no + '. satır: vade tarihi geçersiz.');
        items.push([tn, vn, v]);
      });
      if (!dolu) { temizle(); return; }
      if (!items.length) throw new Error('En az bir satıra tutar ve vade tarihi girin.');
      const baz = dnum(f.baz.value); if (baz === null) throw new Error('Baz tarihi seçin.');
      let F = null;
      try { F = formul(f.baz.value, items); } catch (e) { throw new Error(e.message); }
      let toplam = 0, agirlik = 0, ilk = null, son = null, det, ort, tarih;
      if (F) {
        ({ det, toplam, ort, tarih, ilk, son } = F);
      } else {
        det = items.map(([t, v]) => { const g = v - baz; toplam += t; agirlik += t * g; ilk = ilk === null || v < ilk ? v : ilk; son = son === null || v > son ? v : son; return { tutar: t, vade: fd(v), gun: g }; });
        det.forEach((r) => { r.pay = r.tutar / toplam * 100; });
        ort = agirlik / toplam; tarih = baz + yuvarla(ort);
      }
      out('tarih', fd(tarih)); out('gun', gunTxt(ort) + ' gün'); out('adet', String(det.length)); out('aralik', fd(ilk) + ' / ' + fd(son)); out('toplam', C.tl(toplam) + '\u00a0TL');
      body.replaceChildren(...det.map((r, i) => { const tr = document.createElement('tr'); tr.append(C.td(String(i + 1)), C.td(r.vade), C.td(C.tl(r.tutar), 'r'), C.td(String(r.gun), 'r'), C.td('%' + C.tl(r.pay), 'r'), C.td(C.tl(r.tutar * r.gun), 'r')); return tr; }));
      document.querySelector('[data-plan-wrap]').hidden = false;
      last = det;
    } catch (e) {
      temizle(); err.textContent = e.message; err.hidden = false;
      const m = /^(\d+)\. satır: (tutar|vade)/.exec(e.message), r = m ? rows()[+m[1] - 1] : null;
      const ilk = rows()[0];
      inv(r ? r.querySelector(m[2] === 'vade' ? '[name="vade[]"]' : '[name="tutar[]"]') : e.message.startsWith('Baz tarihi') ? f.baz
        : (e.message.startsWith('En az bir satıra') && ilk) ? [ilk.querySelector('[name="tutar[]"]'), ilk.querySelector('[name="vade[]"]')] : null);
    }
  };
  addBtn.addEventListener('click', () => {
    if (rows().length >= AZAMI) return;
    const n = rows()[rows().length - 1].cloneNode(true);
    n.querySelectorAll('input').forEach((i) => { i.value = ''; });
    list.append(n); renumber(); n.querySelector('input').focus();
  });
  list.addEventListener('click', (e) => {
    const b = e.target.closest('[data-del]'); if (!b || rows().length <= 1) return;
    b.closest('[data-row]').remove(); renumber(); calc();
  });
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => {
    e.preventDefault(); calc();
    const q = new URLSearchParams(); q.set('baz', f.baz.value);
    rows().forEach((r) => { const t = r.querySelector('[name="tutar[]"]').value.trim(), v = r.querySelector('[name="vade[]"]').value; if (t || v) { q.append('tutar[]', t); q.append('vade[]', v); } });
    
  });
  root.querySelector('[data-csv]').addEventListener('click', () => {
    if (!last) calc(); if (!last) return;
    C.csv('ortalama-vade.csv', [['Sıra', 'Vade tarihi', 'Tutar', 'Gün', 'Pay (%)'], ...last.map((r, i) => [i + 1, r.vade, C.tl(r.tutar), r.gun, C.tl(r.pay)])]);
  });
  renumber();
  calc();
});
