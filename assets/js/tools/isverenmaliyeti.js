/* isverenmaliyeti aracı istemci hesabı — app/tools/isverenmaliyeti/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // Maliyet::formdan / hesapla ile birebir aynı adımlar; bordro motoru window.Bordro (maas/views/bordro-js.php).
  const root = document.querySelector('[data-isverenmaliyeti]'); if (!root || !window.Calc || !window.Bordro) return;
  const C = window.Calc, B = window.Bordro, r2 = C.round2, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const tavanEl = root.querySelector('[data-tavan]'), tabanEl = root.querySelector('[data-taban]');
  const pf = (k, d) => { const v = C.params[k]; return v === undefined || v === null || v === '' ? d : C.f(k); };
  const p = Object.assign(B.params(), { puanImalat: pf('sgk_tesvik_imalat', 5), puanDiger: pf('sgk_tesvik_diger', 2) });
  const ISYERI = ['imalat', 'diger', 'yok'];
  const E = (m) => new Error(m);
  const checkBrut = (b) => {
    if (!Number.isFinite(b) || b <= 0) throw E("Brüt ücreti girin (0'dan büyük olmalı).");
    if (b > 1e8) throw E('Brüt ücret en fazla 100.000.000\u00a0TL olabilir.');
  };
  const checkNet = (n) => {
    if (!Number.isFinite(n) || n <= 0) throw E("Net ücreti girin (0'dan büyük olmalı).");
    if (n > 1e8) throw E('Net ücret en fazla 100.000.000\u00a0TL olabilir.');
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri; Formulden::isverenmaliyeti ile aynı girdiler) varsa doğrulama ve hesap onunla.
  const FR = window.Formul ? window.Formul.arac('isverenmaliyeti') : null;
  const SAYI = B.SATIR.concat(['puan', 'oncekiKumulatif', 'sgkIsverenTesviksiz', 'tesvik', 'kesinti', 'isverenPrim', 'tavanAsimi']);
  const hesapla = (tip, tutar, ay, kum, isyeri) => {
    if (FR) {
      const R = FR.hesapla(Object.assign({ tip, tutar, ay, kum: kum === null ? 0 : kum, kum_bos: kum === null ? 1 : 0, isyeri,
        puan_imalat: p.puanImalat, puan_diger: p.puanDiger }, B.formulParametre(p)), C.params); // doğrulama hatası DogrulamaHatasi fırlatır
      if (R === null && FR.sunucuda) return null; // süre sınırı: hesap sunucuda (form gönderilir)
      if (R && SAYI.every((k) => typeof R[k] === 'number') && typeof R.tabanAlti === 'boolean') return Object.assign({}, R);
    }
    if (!(ay >= 1 && ay <= 12)) throw E('Ayı Ocak ile Aralık arasından seçin.');
    if (!ISYERI.includes(isyeri)) throw E('İşyeri türünü seçin (imalat, imalat dışı ya da teşviksiz).');
    if (kum !== null && !(Number.isFinite(kum) && kum >= 0 && kum <= 1e10)) throw E('Önceki ayların kümülatif matrahı 0 ile 10.000.000.000\u00a0TL arasında olmalıdır.');
    const puan = isyeri === 'imalat' ? p.puanImalat : (isyeri === 'diger' ? p.puanDiger : 0);
    if (puan < 0 || puan > p.sgkIsveren) throw E('Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.');
    let r;
    if (tip === 'net') {
      if (kum === null) r = B.nettenYil(Array(ay).fill(tutar), p, puan).rows[ay - 1];
      else { checkNet(tutar); r = B.nettenAy(tutar, ay, kum, p, puan); }
    } else if (tip === 'brut') {
      if (kum === null) r = B.yil(Array(ay).fill(tutar), p, puan).rows[ay - 1];
      else { checkBrut(tutar); r = B.ay(tutar, ay, kum, p, puan); }
    } else throw E('Ücret türünü seçin (brüt ya da net).');
    const sgkTam = r2(r.sgkMatrah * p.sgkIsveren / 100);
    return Object.assign({}, r, {
      puan, oncekiKumulatif: r2(r.kumulatif - r.gvMatrah), sgkIsverenTesviksiz: sgkTam, tesvik: r2(sgkTam - r.sgkIsveren),
      kesinti: r2(r.sgk + r.issizlik + r.gv + r.damga), isverenPrim: r2(r.sgkIsveren + r.issizlikIsveren),
      tavanAsimi: r.brut > p.tavan ? r2(r.brut - p.tavan) : 0, tabanAlti: r.brut < p.asgari,
    });
  };
  const tavanUyari = (asim) => 'Brüt ücret SGK prime esas kazanç üst sınırını (' + C.tl(p.tavan) + '\u00a0TL) aşıyor. Aşan ' + C.tl(asim)
    + '\u00a0TL için SGK ve işsizlik primi hesaplanmaz; gelir vergisi ve damga vergisi brütün tamamı üzerinden hesaplanır.';
  const pct = (v) => String(Math.round(v * 100) / 100).replace('.', ',');
  const clear = () => {
    root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; });
    root.querySelector('[data-o-puan]').textContent = '—'; tavanEl.hidden = true; tabanEl.hidden = true;
  };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #isverenmaliyeti-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('isverenmaliyeti-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['isverenmaliyeti-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  // hesapla() mesajından hatalı alan (Maliyet.php mesajlarıyla aynı).
  // Radyo grubunda işaret role="radiogroup" kapsayıcısına konur.
  const grp = (id) => f.querySelector('[aria-labelledby="' + id + '"]');
  const alan = (m) => m.startsWith('Ücret türünü') ? grp('ism-tip-lbl') : m.startsWith('İşyeri türünü') ? grp('ism-isyeri-lbl')
    : /^(Brüt|Net) ücret/.test(m) ? f.tutar : m.startsWith('Ayı ') ? f.ay : m.startsWith('Önceki ayların') ? f.kum : null;
  const fail = (m, x) => { clear(); err.textContent = m; err.hidden = false; inv(x === undefined ? alan(m) : x); };
  const calc = () => {
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ valid();
    const ts = f.tutar.value.trim(); if (ts === '') return clear();
    const tip = (f.querySelector('[name=tip]:checked') || {}).value || 'brut';
    if (tip !== 'brut' && tip !== 'net') return fail('Ücret türünü seçin (brüt ya da net).');
    const ayS = f.ay.value.trim();
    if (!/^\d{1,2}$/.test(ayS) || +ayS < 1 || +ayS > 12) return fail('Ayı Ocak ile Aralık arasından seçin.');
    const isyeri = (f.querySelector('[name=isyeri]:checked') || {}).value || 'diger';
    if (!ISYERI.includes(isyeri)) return fail('İşyeri türünü seçin (imalat, imalat dışı ya da teşviksiz).');
    const tutar = C.num(ts);
    if (tutar === null) return fail(tip === 'net' ? "Net ücreti girin (0'dan büyük olmalı)." : "Brüt ücreti girin (0'dan büyük olmalı).");
    const ks = f.kum.value.trim(), kum = ks === '' ? null : C.num(ks);
    if (Number.isNaN(tutar) || (kum !== null && Number.isNaN(kum))) return fail('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).', [Number.isNaN(tutar) && f.tutar, (kum !== null && Number.isNaN(kum)) && f.kum].filter(Boolean));
    const alanAdi = { tip: grp('ism-tip-lbl'), isyeri: grp('ism-isyeri-lbl'), tutar: f.tutar, ay: f.ay, kum: f.kum };
    let r; try { r = hesapla(tip, tutar, parseInt(ayS, 10), kum, isyeri); } catch (e) { return fail(e.message, e.alan ? (alanAdi[e.alan] || null) : undefined); }
    if (r === null) return;
    root.querySelectorAll('[data-o]').forEach((el) => { const k = el.dataset.o; el.textContent = (k === 'tesvik' ? '−' : '') + C.tl(r[k]) + '\u00a0TL'; });
    root.querySelector('[data-o-puan]').textContent = pct(r.puan);
    tavanEl.hidden = !(r.tavanAsimi > 0); if (r.tavanAsimi > 0) tavanEl.textContent = tavanUyari(r.tavanAsimi);
    tabanEl.hidden = !r.tabanAlti; if (r.tabanAlti) tabanEl.textContent = B.tabanUyari(p);
  };
  let timer = 0;
  const later = () => { clearTimeout(timer); timer = setTimeout(calc, 150); };
  f.addEventListener('input', later); f.addEventListener('change', later);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.tutar.value.trim() !== '') calc();
});
