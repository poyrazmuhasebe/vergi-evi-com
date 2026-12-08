/* sgkprimi aracı istemci hesabı — app/tools/sgkprimi/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // Prim::formdan / hesapla ile birebir aynı hesap (app/tools/sgkprimi/Prim.php).
  const root = document.querySelector('[data-sgkprimi]'); if (!root || !window.Calc) return;
  const C = window.Calc, r2 = C.round2, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const tabanEl = root.querySelector('[data-taban]'), tavanEl = root.querySelector('[data-tavan]');
  const pf = (k, d) => { const v = C.params[k]; return v === undefined || v === null || v === '' ? d : C.f(k); };
  const p = {
    asgari: C.f('asgari_ucret_brut'), katsayi: C.f('sgk_tavan_katsayi'), sgkIsci: C.f('sgk_isci_orani'), issizlikIsci: C.f('issizlik_isci_orani'),
    sgkIsveren: C.f('sgk_isveren_orani'), issizlikIsveren: C.f('issizlik_isveren_orani'),
    myoIsci: pf('sgkprimi_myo_isci', 9), myoIsveren: pf('sgkprimi_myo_isveren', 12), gssIsveren: pf('sgkprimi_gss_isveren', 7.5),
    puanImalat: pf('sgk_tesvik_imalat', 5), puanDiger: pf('sgk_tesvik_diger', 2),
  };
  const E = (m) => new Error(m);
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulama ve tutarlar onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('sgkprimi') : null;
  const CIK = ['puan', 'taban', 'tavan', 'pek', 'gunluk', 'tabanAlti', 'tavanAsimi', 'isci', 'isverenOnce', 'tesvik', 'isveren', 'toplam',
    'myoIsci', 'myoIsveren', 'gssIsci', 'gssIsveren', 'kvIsveren', 'issizlikIsci', 'issizlikIsveren'];
  const formul = (brut, gun, isyeri) => {
    if (!FR) return null;
    const R = FR.hesapla({ // DogrulamaHatasi fırlatırsa mesaj kullanıcıya gösterilir
      brut: Number.isFinite(brut) ? brut : -1, gun, isyeri, asgari: p.asgari, tavan_katsayisi: p.katsayi,
      sgk_isci_orani: p.sgkIsci, issizlik_isci_orani: p.issizlikIsci, sgk_isveren_orani: p.sgkIsveren, issizlik_isveren_orani: p.issizlikIsveren,
      myo_isci_orani: p.myoIsci, myo_isveren_orani: p.myoIsveren, gss_isveren_orani: p.gssIsveren, puan_imalat: p.puanImalat, puan_diger: p.puanDiger,
    }, C.params);
    if (!R || !CIK.every((k) => typeof R[k] === 'number')) return null;
    return {
      gun, puan: R.puan, taban: R.taban, tavan: R.tavan, pek: R.pek, gunluk: R.gunluk, tabanAlti: R.tabanAlti !== 0, tavanAsimi: R.tavanAsimi,
      'myo.isci': R.myoIsci, 'myo.isveren': R.myoIsveren, 'gss.isci': R.gssIsci, 'gss.isveren': R.gssIsveren,
      'kv.isci': 0, 'kv.isveren': R.kvIsveren, 'issizlik.isci': R.issizlikIsci, 'issizlik.isveren': R.issizlikIsveren,
      isci: R.isci, isverenOnce: R.isverenOnce, tesvik: R.tesvik, isveren: R.isveren, toplam: R.toplam,
    };
  };
  const hesapla = (brut, gun, isyeri) => {
    const F = formul(brut, gun, isyeri); if (F) return F;
    if (!Number.isFinite(brut) || brut <= 0) throw E("Aylık brüt ücreti girin (0'dan büyük olmalı).");
    if (brut > 1e9) throw E('Brüt ücret en fazla 1.000.000.000\u00a0TL olabilir.');
    if (gun < 1 || gun > 30) throw E('Prim gün sayısını 1 ile 30 arasında tam sayı olarak girin.');
    if (!['imalat', 'diger', 'yok'].includes(isyeri)) throw E('İşyeri türünü seçin (imalat, imalat dışı ya da teşviksiz).');
    const puan = isyeri === 'imalat' ? p.puanImalat : (isyeri === 'diger' ? p.puanDiger : 0);
    const gssIsciOran = p.sgkIsci - p.myoIsci, kvOran = p.sgkIsveren - p.myoIsveren - p.gssIsveren;
    if (p.asgari <= 0 || p.katsayi < 1 || gssIsciOran < 0 || kvOran < -1e-9 || puan < 0 || puan > p.sgkIsveren) throw E('SGK prim oranları eksik ya da birbiriyle uyumsuz; prim hesaplanamadı. Sorunu Hata bildirin bağlantısından iletin.');
    const taban = p.asgari / 30 * gun, tavan = taban * p.katsayi;
    const pek = r2(Math.min(Math.max(brut, taban), tavan)), o = (oran) => r2(pek * oran / 100);
    const sgkIsci = o(p.sgkIsci), sgkIsveren = o(p.sgkIsveren), myoIsci = o(p.myoIsci), myoIsveren = o(p.myoIsveren), gssIsveren = o(p.gssIsveren);
    const issIsci = o(p.issizlikIsci), issIsveren = o(p.issizlikIsveren), sgkIsverenNet = o(Math.max(0, p.sgkIsveren - puan));
    const tesvik = r2(sgkIsveren - sgkIsverenNet), isci = r2(sgkIsci + issIsci), isveren = r2(sgkIsverenNet + issIsveren);
    return {
      gun, puan, taban: r2(taban), tavan: r2(tavan), pek, gunluk: r2(pek / gun),
      tabanAlti: brut < r2(taban), tavanAsimi: brut > r2(tavan) ? r2(brut - tavan) : 0,
      'myo.isci': myoIsci, 'myo.isveren': myoIsveren, 'gss.isci': r2(sgkIsci - myoIsci), 'gss.isveren': gssIsveren,
      'kv.isci': 0, 'kv.isveren': r2(sgkIsveren - myoIsveren - gssIsveren), 'issizlik.isci': issIsci, 'issizlik.isveren': issIsveren,
      isci, isverenOnce: r2(sgkIsveren + issIsveren), tesvik, isveren, toplam: r2(isci + isveren),
    };
  };
  const n = (v) => String(Math.round(v * 100) / 100).replace('.', ',');
  const clear = () => {
    root.querySelectorAll('[data-o], [data-o-puan]').forEach((el) => { el.textContent = '—'; });
    tabanEl.hidden = true; tavanEl.hidden = true;
  };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #sgkprimi-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('sgkprimi-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['sgkprimi-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  // Mesajdan hatalı alan (Prim.php mesajlarıyla aynı); parametre tutarsızlığında alan işaretlenmez.
  const alan = (m) => m.startsWith('Prim gün') ? f.gun : (m.startsWith('Aylık brüt') || m.startsWith('Brüt ücret')) ? f.brut
    : m.startsWith('İşyeri türünü') ? f.querySelector('[aria-labelledby="sgkprimi-isyeri-lbl"]') : null;
  const ALAN_EL = { gun: () => f.gun, brut: () => f.brut, isyeri: () => f.querySelector('[aria-labelledby="sgkprimi-isyeri-lbl"]') };
  // a: formül doğrulamasının "alan" anahtarı (varsa); yoksa mesaj öneki
  const fail = (m, a) => { clear(); err.textContent = m; err.hidden = false; inv(typeof a === 'string' && Object.prototype.hasOwnProperty.call(ALAN_EL, a) ? ALAN_EL[a]() : alan(m)); }; // prototip güvenli
  const calc = () => {
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ valid();
    const bs = f.brut.value.trim(); if (bs === '') return clear();
    const gs = f.gun.value.trim();
    if (!/^\d{1,2}$/.test(gs)) return fail('Prim gün sayısını 1 ile 30 arasında tam sayı olarak girin.');
    const brut = C.num(bs);
    if (brut === null) return fail("Aylık brüt ücreti girin (0'dan büyük olmalı).");
    if (Number.isNaN(brut)) return fail('Brüt ücreti yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).');
    const isyeri = (f.querySelector('[name=isyeri]:checked') || {}).value || 'diger';
    let r; try { r = hesapla(brut, parseInt(gs, 10), isyeri); } catch (e) { return fail(e.message, e.alan); }
    root.querySelectorAll('[data-o]').forEach((el) => { const k = el.dataset.o; const v = k === 'tesvik' && Math.abs(r[k]) < 0.005 ? 0 : r[k]; el.textContent = (k === 'tesvik' && v !== 0 ? '−' : '') + C.tl(v) + '\u00a0TL'; }); // teşvik yoksa "0,00" (eksi yok)
    root.querySelector('[data-o-puan]').textContent = '−' + n(r.puan) + ' puan';
    tabanEl.hidden = !r.tabanAlti;
    if (r.tabanAlti) tabanEl.textContent = 'Brüt ücret, ' + r.gun + ' günlük PEK alt sınırının (' + C.tl(r.taban) + '\u00a0TL) altında; primler alt sınır üzerinden hesaplandı. Kısmi süreli çalışmada ay içindeki gün sayısını çalışılan saate göre girin.';
    tavanEl.hidden = !(r.tavanAsimi > 0);
    if (r.tavanAsimi > 0) tavanEl.textContent = 'Brüt ücret, ' + r.gun + ' günlük PEK üst sınırını (' + C.tl(r.tavan) + '\u00a0TL) aşıyor; aşan ' + C.tl(r.tavanAsimi) + '\u00a0TL için prim hesaplanmaz.';
  };
  let timer = 0;
  const later = () => { clearTimeout(timer); timer = setTimeout(calc, 150); };
  f.addEventListener('input', later); f.addEventListener('change', later);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.brut.value.trim() !== '') calc();
});
