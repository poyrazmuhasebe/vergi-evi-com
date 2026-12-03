/* amortisman aracı istemci hesabı — app/tools/amortisman/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="amortisman-js"> bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const J = JSON.parse(document.getElementById('amortisman-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // Calculator.php ve Liste.php ile birebir aynı hesap ve arama (app/tools/amortisman/).
  const root = document.querySelector('[data-amortisman]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const body = document.querySelector('[data-plan]'), AZAMI = 50;
  const TUR_HATA = J.TUR_HATA;
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const pct = (n) => '%' + C.tl(n).replace(/,?0+$/, '');
  let last = null;
  // Hatalı alanı işaretle / temizle (sunucudaki $hataMap ile aynı tablo; aria-describedby → #amortisman-hata-js).
  const HM = J.HM;
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('amortisman-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['amortisman-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => root.querySelectorAll('form [aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => n === 'tur' ? document.getElementById('amr-tur') : n === 'yontem' ? f.querySelector('[role="radiogroup"]') : f.elements[n];
  const mark = (m) => { const k = Object.keys(HM).find((p) => m.startsWith(p)); if (k) HM[k].forEach((n) => inv(fld(n))); };

  // --- Amortisman listesi (Liste.php) ---
  const LD = JSON.parse(document.getElementById('amr-liste').textContent), ROWS = LD.r, NOTLAR = LD.n || {};
  const byNo = new Map(ROWS.map((r) => [r[0], r]));
  const MAKS_SONUC = J.MAKS_SONUC;
  const yalinNo = (no) => no.replace(/-\d+$/, '');
  const ustNo = (no) => { no = yalinNo(no); const p = no.lastIndexOf('.'); return p < 0 ? null : no.slice(0, p); };
  const ustler = (no) => { const u = []; for (let n = ustNo(no); n !== null; n = ustNo(n)) { const r = byNo.get(n); if (r) u.unshift(r); } return u; };
  const kisalt = (s, n) => {
    if (s.length <= n) return s;
    let k = s.slice(0, n - 1); const b = k.lastIndexOf(' ');
    if (b !== -1 && b > n * 0.6) k = k.slice(0, b);
    return k.replace(/[ ,;:(]+$/, '') + '…';
  };
  const kisaAd = (ad, n = 60) => { const p = ad.indexOf(':'); return kisalt(p !== -1 && p > 2 ? ad.slice(0, p) : ad, n); };
  const listeOrani = (yil) => Math.floor(10000 / yil) / 100;
  const oranMetni = (o) => '%' + o.toFixed(2).replace(/0+$/, '').replace(/\.$/, '').replace('.', ',');
  const ZMAP = { 'ı': 'i', 'ş': 's', 'ğ': 'g', 'ü': 'u', 'ö': 'o', 'ç': 'c', 'â': 'a', 'î': 'i', 'û': 'u', 'ê': 'e', '̇': '' };
  const norm = (s) => String(s).replace(/İ/g, 'i').replace(/I/g, 'ı').toLowerCase()
    .replace(/[ışğüöçâîûê̇]/g, (c) => ZMAP[c]).replace(/[^a-z0-9]+/g, ' ').trim();
  const etiket = (r, n = 110) => {
    let ad = r[1]; const u = ustNo(r[0]);
    if (ad.length < 45 && u !== null && u.includes('.') && byNo.has(u)) ad += ' – ' + kisaAd(byNo.get(u)[1], 45);
    return kisalt(yalinNo(r[0]) + ' ' + ad, n);
  };
  const seciliBilgi = (r) => {
    const s = 'Seçilen tür: ' + r[2] + ' yıl, ' + oranMetni(listeOrani(r[2])) + ' (liste sıra no ' + yalinNo(r[0]) + ').';
    return NOTLAR[r[0]] ? s + ' ' + NOTLAR[r[0]] : s;
  };
  const turNotu = (r) => 'Faydalı ömür seçilen türden alındı: ' + etiket(r, 140) + ' – ' + r[2] + ' yıl, listedeki oran ' + oranMetni(listeOrani(r[2])) + '.';
  // Arama dizini (Liste::ara ile aynı): kendi adı ve üst satırların adları, kelime başı eşleşmesi.
  const IDX = ROWS.filter((r) => r[2] > 0).map((r) => ({ r, hk: ' ' + norm(r[1]), hu: ustler(r[0]).map((u) => ' ' + norm(u[1])).join(''), genel: parseInt(r[0], 10) <= 6 }));
  const ara = (q) => {
    q = String(q).trim();
    const noSorgu = /^\d+(?:\.\d+)*\.?$/.test(q) ? q.replace(/\.+$/, '') : null;
    const k = norm(q).split(' ').filter((w) => w !== '');
    const genel = [], kendi = [], ust = [];
    for (const x of IDX) {
      if (noSorgu !== null) { const n = yalinNo(x.r[0]); if (n === noSorgu || n.startsWith(noSorgu + '.')) genel.push(x); continue; }
      if (!k.length) { genel.push(x); continue; }
      let tam = true, ok = true;
      for (const w of k) {
        if (!x.hk.includes(' ' + w)) { tam = false; if (!x.hu.includes(' ' + w)) { ok = false; break; } }
      }
      if (!ok) continue;
      (x.genel ? genel : tam ? kendi : ust).push(x);
    }
    // Her grupta adı aranan ilk kelimeyle BAŞLAYAN kıymetler öne (ör. "otomobil" → 6.1 Otomobiller…, 3.72 lastiklerden önce)
    const bas = (x) => (k.length && x.hk.startsWith(' ' + k[0]) ? 0 : 1);
    // Eşitlikte adı kısa (öz) olan önce: "6.1 Otomobiller ve taksiler", "3.72 Otomobil, kamyon… lastikler" satırından önce gelir
    const sirala = (a) => a.map((x, i) => [bas(x), bas(x) === 0 ? x.hk.length : 0, i, x]).sort((p, q) => p[0] - q[0] || p[1] - q[1] || p[2] - q[2]).map((p) => p[3].r);
    if (noSorgu !== null || !k.length) return genel.map((x) => x.r);
    return sirala(genel).concat(sirala(kendi), sirala(ust));
  };

  // --- Combobox (WAI-ARIA 1.2 combobox + listbox, liste otomatik tamamlama) ---
  const sel = root.querySelector('[data-tur-select]'), satir = root.querySelector('[data-tur-satir]');
  const secili = root.querySelector('[data-tur-secili]'), omurNot = root.querySelector('[data-omur-not]');
  const hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.name = 'tur'; hidden.value = sel.value;
  const wrap = document.createElement('div'); wrap.className = 'amortisman-cb';
  const cb = document.createElement('input');
  Object.assign(cb, { type: 'text', id: 'amr-tur', autocomplete: 'off', spellcheck: false, placeholder: 'Arayın: otomobil, bilgisayar, bina…' });
  cb.setAttribute('role', 'combobox'); cb.setAttribute('aria-autocomplete', 'list'); cb.setAttribute('aria-expanded', 'false');
  cb.setAttribute('aria-controls', 'amr-tur-lb'); cb.setAttribute('aria-describedby', 'amr-tur-yardim amr-tur-durum');
  const lb = document.createElement('ul'); lb.id = 'amr-tur-lb'; lb.setAttribute('role', 'listbox'); lb.setAttribute('aria-labelledby', 'amr-tur-lbl'); lb.hidden = true;
  const bos = document.createElement('p'); bos.className = 'amortisman-cb-bos'; bos.hidden = true;
  bos.textContent = 'Eşleşen tür bulunamadı. Başka bir kelime deneyin ya da türü boş bırakıp faydalı ömrü yazın.';
  const durum = document.createElement('span'); durum.id = 'amr-tur-durum'; durum.className = 'sr-only'; durum.setAttribute('aria-live', 'polite');
  const temizleBtn = document.createElement('button'); temizleBtn.type = 'button'; temizleBtn.className = 'btn btn-ghost btn-sm'; temizleBtn.textContent = 'Türü temizle'; temizleBtn.hidden = true;
  wrap.append(cb, lb, bos);
  sel.remove(); root.querySelector('[data-tur-liste]')?.remove(); satir.append(wrap, temizleBtn); satir.after(durum); f.append(hidden);
  let sonuc = [], aktif = -1;

  const kilitle = (r) => {
    const o = f.omur;
    if (r) {
      o.value = String(r[2]); o.readOnly = true; o.setAttribute('aria-readonly', 'true'); o.classList.add('amortisman-kilit');
      o.max = String(Math.max(AZAMI, r[2])); o.setAttribute('aria-describedby', 'amr-omur-not');
      omurNot.hidden = false; secili.textContent = seciliBilgi(r); secili.hidden = false; temizleBtn.hidden = false;
    } else {
      o.readOnly = false; o.removeAttribute('aria-readonly'); o.classList.remove('amortisman-kilit'); o.max = String(AZAMI); o.removeAttribute('aria-describedby');
      omurNot.hidden = true; secili.textContent = ''; secili.hidden = true; temizleBtn.hidden = true;
    }
  };
  const seciliSatir = () => (hidden.value ? byNo.get(hidden.value) : null);
  const kapat = () => { lb.hidden = true; bos.hidden = true; cb.setAttribute('aria-expanded', 'false'); cb.removeAttribute('aria-activedescendant'); aktif = -1; };
  const aktifYap = (i) => {
    const li = lb.children;
    if (aktif >= 0 && li[aktif]) li[aktif].setAttribute('aria-selected', 'false');
    aktif = i;
    if (i >= 0 && li[i]) { li[i].setAttribute('aria-selected', 'true'); cb.setAttribute('aria-activedescendant', li[i].id); li[i].scrollIntoView({ block: 'nearest' }); }
    else cb.removeAttribute('aria-activedescendant');
  };
  const ac = (q) => {
    const hepsi = ara(q); sonuc = hepsi.slice(0, MAKS_SONUC);
    lb.replaceChildren(...sonuc.map((r, i) => {
      const li = document.createElement('li'); li.id = 'amr-tur-o' + i; li.setAttribute('role', 'option'); li.setAttribute('aria-selected', 'false'); li.dataset.i = String(i);
      const b = document.createElement('b'); b.textContent = yalinNo(r[0]);
      const sm = document.createElement('small'); const u = ustNo(r[0]);
      sm.textContent = (u !== null && byNo.has(u) ? kisaAd(byNo.get(u)[1], 70) + ' · ' : '') + r[2] + ' yıl, ' + oranMetni(listeOrani(r[2]));
      li.append(b, document.createTextNode(r[1]), sm); return li;
    }));
    lb.hidden = sonuc.length === 0; bos.hidden = sonuc.length > 0;
    cb.setAttribute('aria-expanded', sonuc.length ? 'true' : 'false'); aktif = -1; cb.removeAttribute('aria-activedescendant');
    durum.textContent = sonuc.length ? (hepsi.length > sonuc.length ? hepsi.length + ' tür bulundu, ilk ' + sonuc.length + ' gösteriliyor.' : sonuc.length + ' tür bulundu.') : 'Eşleşen tür yok.';
    if (q.trim() !== '' && sonuc.length) aktifYap(0);
  };
  const sec = (r) => { hidden.value = r[0]; cb.value = etiket(r); kapat(); kilitle(r); calc(); };
  const temizle = () => { hidden.value = ''; cb.value = ''; kapat(); kilitle(null); calc(); cb.focus(); };
  const geriYukle = () => { const r = seciliSatir(); cb.value = r ? etiket(r) : ''; };

  cb.addEventListener('focus', () => { const r = seciliSatir(); ac(r && cb.value === etiket(r) ? '' : cb.value); });
  cb.addEventListener('click', () => { if (lb.hidden) { const r = seciliSatir(); ac(r && cb.value === etiket(r) ? '' : cb.value); } });
  cb.addEventListener('input', (e) => { e.stopPropagation(); ac(cb.value); });
  cb.addEventListener('change', (e) => e.stopPropagation());
  cb.addEventListener('keydown', (e) => {
    const n = sonuc.length;
    if (e.key === 'ArrowDown') { e.preventDefault(); if (lb.hidden) ac(cb.value); else if (n) aktifYap(aktif < n - 1 ? aktif + 1 : 0); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); if (lb.hidden) ac(cb.value); else if (n) aktifYap(aktif > 0 ? aktif - 1 : n - 1); }
    else if (e.key === 'Enter') { if (!lb.hidden && aktif >= 0) { e.preventDefault(); sec(sonuc[aktif]); } else if (!lb.hidden) e.preventDefault(); }
    else if (e.key === 'Escape') { if (!lb.hidden || !bos.hidden) { e.preventDefault(); kapat(); geriYukle(); } else if (cb.value && !hidden.value) cb.value = ''; }
    else if (e.key === 'Tab') { kapat(); geriYukle(); }
  });
  cb.addEventListener('blur', () => setTimeout(() => { if (document.activeElement !== cb) { kapat(); geriYukle(); } }, 120));
  lb.addEventListener('mousedown', (e) => e.preventDefault());
  lb.addEventListener('click', (e) => { const li = e.target.closest('li[role="option"]'); if (li) sec(sonuc[Number(li.dataset.i)]); });
  temizleBtn.addEventListener('click', temizle);
  // Sunucudan seçili tür geldiyse (JS kapalıyken gönderilmiş form / paylaşılan bağlantı) aynı durumu kur.
  if (seciliSatir()) { cb.value = etiket(seciliSatir()); kilitle(seciliSatir()); } else { hidden.value = ''; kilitle(null); }

  // Calculator::tamSayi ile aynı: yalnızca 1–4 haneli rakam; aksi halde NaN (aralık kontrolünde hata verir).
  const tam = (s) => /^\d{1,4}$/.test(String(s).trim()) ? parseInt(s, 10) : NaN;
  const tablo = (maliyet, omur, yontem, yil, kist, ay, azami = AZAMI) => {
    if (!(maliyet >= 0.01) || maliyet > 1e13) throw new Error('Maliyet bedelini girin (0\'dan büyük olmalı).');
    if (!(omur >= 1 && omur <= azami)) throw new Error('Faydalı ömür 1 ile ' + azami + ' yıl arasında olmalıdır.');
    if (yontem !== 'normal' && yontem !== 'azalan') throw new Error('Amortisman yöntemini seçin.');
    if (!(yil >= 1900 && yil <= 2200)) throw new Error('Aktifleştirme yılı 1900 ile 2200 arasında olmalıdır.');
    if (kist && !(ay >= 1 && ay <= 12)) throw new Error('Edinim ayı 1 ile 12 arasında olmalıdır.');
    const kurus = Math.round(maliyet * 100), normal = 1 / omur, oran = yontem === 'azalan' ? Math.min(2 * normal, J.AZALAN_AZAMI) : normal;
    const kistAy = kist ? 13 - ay : 12, yillik = Math.round(kurus * normal);
    const rows = []; let kalan = kurus, bir = 0;
    for (let i = 0; i < omur; i++) {
      let a, not = '';
      if (i === omur - 1) { a = kalan; if (omur > 1 && kistAy < 12) not = 'Kalan değer (ilk yıl ayrılmayan kıst tutar dahil)'; else if (yontem === 'azalan' && omur > 1) not = 'Kalan bakiyenin tamamı'; }
      else {
        const tamTutar = yontem === 'azalan' ? Math.round(kalan * oran) : yillik;
        if (i === 0 && kistAy < 12) { a = Math.round(tamTutar * kistAy / 12); not = 'Kıst: ' + kistAy + '/12 ay'; } else a = tamTutar;
      }
      a = Math.min(a, kalan);
      const bas = kalan; kalan -= a; bir += a;
      rows.push({ yil: yil + i, bas: bas / 100, amortisman: a / 100, birikmis: bir / 100, net: kalan / 100, not });
    }
    return { oran: Math.round(oran * 1e6) / 1e4, rows, ilkYil: rows[0].amortisman, toplam: bir / 100 };
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse yukarıdaki yedek hesap (tablo) çalışır.
  // Calculator::formul ile aynı girdi eşlemesi (geçersiz tam sayı alanı PHP'deki gibi 0); satır açıklamaları burada yazılır.
  const FR = window.Formul ? window.Formul.arac('amortisman') : null;
  const sifir = (x) => (Number.isNaN(x) ? 0 : x);
  const formulTablo = (maliyet, omur, yontem, yil, kist, ay, azami) => {
    if (!FR || (azami !== AZAMI && !(omur >= 1 && omur <= azami))) return null; // dinamik ömür mesajı yedek hesapta
    const c = FR.hesapla({ maliyet, omur: sifir(omur), yontem, baslangic_yili: sifir(yil), kist: kist ? 1 : 0, edinim_ayi: sifir(ay), azami_omur: azami }, C.params);
    if (!c || !c.rows || !Array.isArray(c.rows.satirlar) || c.rows.satirlar.length !== omur) return null;
    const n = omur, ka = c.kistAy;
    const rows = c.rows.satirlar.map((r, i) => ({ yil: r.yil, bas: r.bas, amortisman: r.amortisman, birikmis: r.birikmis, net: r.net,
      not: i === n - 1 ? (n > 1 && ka < 12 ? 'Kalan değer (ilk yıl ayrılmayan kıst tutar dahil)' : (yontem === 'azalan' && n > 1 ? 'Kalan bakiyenin tamamı' : ''))
        : (i === 0 && ka < 12 ? 'Kıst: ' + ka + '/12 ay' : '') }));
    return { oran: c.oran, rows, ilkYil: c.ilkYil, toplam: c.toplam };
  };
  const turNotEl = root.querySelector('[data-o="turNot"]');
  // Hata ya da boş girişte eski sonuç ekranda kalmaz.
  const temizleSonuc = () => {
    ['ilkYil', 'oran', 'sure', 'toplam'].forEach((k) => out(k, '—'));
    turNotEl.hidden = true; turNotEl.textContent = '';
    body.replaceChildren(); document.querySelector('[data-plan-wrap]').hidden = true;
  };
  const calc = () => {
    err.hidden = true; last = null; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.remove(); f.removeAttribute('aria-describedby'); }
    const m = C.num(f.maliyet.value);
    if (m === null) { temizleSonuc(); return; }
    try {
      // Calculator::sorgu ile aynı: tür seçiliyse faydalı ömür listedeki değerle ezilir.
      let omur = tam(f.omur.value), azami = AZAMI, tur = null;
      if (hidden.value !== '') {
        tur = byNo.get(hidden.value);
        if (!tur || !(tur[2] > 0)) throw new Error(TUR_HATA);
        omur = tur[2]; azami = Math.max(AZAMI, tur[2]); f.omur.value = String(tur[2]);
      }
      if (Number.isNaN(m)) throw new Error('Maliyet bedelini yalnızca rakam ve ondalık için virgülle girin (ör. 500.000,00).');
      const args = [m, omur, f.yontem.value, tam(f.yil.value), f.kist.checked, tam(f.ay.value), azami];
      const t = formulTablo(...args) || tablo(...args);
      out('ilkYil', C.tl(t.ilkYil) + '\u00a0TL'); out('oran', pct(t.oran)); out('sure', t.rows.length + ' yıl'); out('toplam', C.tl(t.toplam) + '\u00a0TL');
      turNotEl.textContent = tur ? turNotu(tur) : ''; turNotEl.hidden = !tur;
      body.replaceChildren(...t.rows.map((r) => { const tr = document.createElement('tr'); tr.append(C.td(String(r.yil)), C.td(C.tl(r.bas), 'r'), C.td(C.tl(r.amortisman), 'r'), C.td(C.tl(r.birikmis), 'r'), C.td(C.tl(r.net), 'r'), C.td(r.not)); return tr; }));
      document.querySelector('[data-plan-wrap]').hidden = false;
      last = t.rows;
    } catch (e) {
      temizleSonuc(); err.textContent = e.message; err.hidden = false;
      // Formül doğrulamasında alan adı (yönetici mesajı değiştirse de doğru alan); yoksa mesaj öneki eşlemesi
      if (e && typeof e.alan === 'string' && e.alan) e.alan.split(',').forEach((n) => inv(fld(n.trim()))); else mark(e.message);
    }
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  root.querySelector('[data-csv]').addEventListener('click', () => {
    if (!last) calc(); if (!last) return;
    C.csv('amortisman-tablosu.csv', [['Yıl', 'Dönem başı değer', 'Ayrılan amortisman', 'Birikmiş amortisman', 'Net değer', 'Açıklama'], ...last.map((r) => [r.yil, C.tl(r.bas), C.tl(r.amortisman), C.tl(r.birikmis), C.tl(r.net), r.not])]);
  });
  if (f.maliyet.value) calc();
});
