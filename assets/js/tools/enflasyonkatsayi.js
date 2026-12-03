/* enflasyonkatsayi aracı istemci hesabı — app/tools/enflasyonkatsayi/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/enflasyonkatsayi/Calculator.php ile birebir aynı formül, yuvarlama ve hata metinleri.
   Yİ-ÜFE tablosu #enflasyonkatsayi-js JSON bloğundan (App\Core\Yiufe::all) okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-enflasyonkatsayi]'); if (!root || !window.Calc) return;
  const J = JSON.parse(document.getElementById('enflasyonkatsayi-js').textContent);
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const T = J.tablo, AY = J.aylar, MAX = 10;
  const E = {
    bicim: 'Tutar ve endeksleri yalnızca rakam ve ondalık için virgülle girin (ör. 1.000.000,00).',
    bilanco: 'Bilanço ayını listeden seçin.',
    bos: 'En az bir kalemin tutarını ve işlem ayını girin.',
  };
  const has = (o, k) => Object.prototype.hasOwnProperty.call(o, k);
  const label = (ym) => AY[parseInt(ym.slice(5, 7), 10) - 1] + ' ' + ym.slice(0, 4);
  const validYm = (ym) => /^(\d{4})-(0[1-9]|1[0-2])$/.test(ym) && +ym.slice(0, 4) >= 1990 && +ym.slice(0, 4) <= 2100;
  const pad = (n) => String(n).padStart(2, '0');
  const ay = (s) => {
    s = s.trim(); let m, ym;
    if ((m = /^(\d{4})-(\d{1,2})$/.exec(s))) ym = m[1] + '-' + pad(+m[2]);
    else if ((m = /^(\d{1,2})[./](\d{4})$/.exec(s))) ym = m[2] + '-' + pad(+m[1]);
    else return null;
    return validYm(ym) ? ym : null;
  };
  const katsayi = (b, i) => Math.round((b / i + 1e-12) * 1e5) / 1e5;
  const k5 = (k) => k.toLocaleString('tr-TR', { minimumFractionDigits: 5, maximumFractionDigits: 5 });
  class HataAlan extends Error { constructor(m, alanlar) { super(m); this.alanlar = alanlar || []; } }

  const form = () => {
    const bilanco = f.bilanco.value;
    if (!has(T, bilanco)) throw new HataAlan(E.bilanco, ['bilanco']);
    const bEnd = T[bilanco], satirlar = [];
    for (let i = 1; i <= MAX; i++) {
      const tS = f['tutar' + i].value.trim(), aS = f['ay' + i].value.trim(), eS = f['endeks' + i].value.trim();
      if (tS === '' && aS === '' && eS === '') continue;
      const ad = f['ad' + i].value.trim() !== '' ? f['ad' + i].value.trim() : 'Kalem ' + i;
      const tutar = C.num(tS), elle = C.num(eS);
      const bozuk = [['tutar' + i, tutar], ['endeks' + i, elle]].filter(([, x]) => x !== null && Number.isNaN(x)).map(([n]) => n);
      if (bozuk.length) throw new HataAlan(E.bicim, bozuk);
      if (tutar === null || tutar <= 0 || tutar > 1e13) throw new HataAlan(ad + ': tutarı girin (0\'dan büyük olmalı).', ['tutar' + i]);
      const ym = ay(aS);
      if (ym === null) throw new HataAlan(ad + ': işlem (kayıt) ayını YYYY-AA biçiminde girin (ör. 2024-03).', ['ay' + i]);
      if (ym < '2004-12') throw new HataAlan(ad + ': düzeltmeye esas tarih Aralık 2004\'ten eski olamaz; son düzeltilmiş (31.12.2004) bilançodaki kalemler için 2004-12 girin (555 VUK GT md. 17/6).', ['ay' + i]);
      if (ym > bilanco) throw new HataAlan(ad + ': işlem ayı (' + label(ym) + ') bilanço ayından (' + label(bilanco) + ') sonra olamaz.', ['ay' + i]);
      if (elle !== null && (elle <= 0 || elle > 1e7)) throw new HataAlan(ad + ': elle girilen endeks 0\'dan büyük olmalıdır.', ['endeks' + i]);
      const iEnd = elle !== null ? elle : (has(T, ym) ? T[ym] : null);
      if (iEnd === null) throw new HataAlan(ad + ': ' + label(ym) + ' Yİ-ÜFE değeri tabloda yok; endeksi satırdaki alana elle girin.', ['endeks' + i]);
      satirlar.push({ ad, tutar, ay: ym, endeks: iEnd, elle: elle !== null });
    }
    if (!satirlar.length) throw new HataAlan(E.bos, ['tutar1', 'ay1']);
    let t = 0, td = 0, tf = 0;
    const out = satirlar.map((s) => {
      const k = katsayi(bEnd, s.endeks), d = C.round2(s.tutar * k), fk = C.round2(d - s.tutar);
      t += s.tutar; td += d; tf += fk;
      return Object.assign({}, s, { katsayi: k, duzeltilmis: d, fark: fk });
    });
    return { bilanco, bilancoEndeks: bEnd, satirlar: out, toplamTutar: C.round2(t), toplamDuzeltilmis: C.round2(td), toplamFark: C.round2(tf) };
  };

  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('ek-hata'));
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['ek-hata-js'].concat(strip(x)).join(' ')); };
  const clearInv = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const tbody = root.querySelector('[data-o="satirlar"]');
  const td = (txt, cls) => { const c = document.createElement('td'); if (cls) c.className = cls; c.textContent = txt; return c; };

  const dolu = (i) => ['tutar', 'ay', 'endeks', 'ad'].some((k) => f[k + i].value.trim() !== '');
  const satirlar = Array.from(root.querySelectorAll('[data-satir]'));
  const ekle = root.querySelector('[data-satir-ekle]');
  // JS açıkken boş ek satırlar gizlenir; "Kalem ekle" ile açılır. JS kapalıyken tüm satırlar görünür.
  let gorunen = Math.max(J.satirIlk, ...satirlar.map((s, i) => (dolu(i + 1) ? i + 1 : 0)));
  const satirGoster = () => { satirlar.forEach((s, i) => { s.hidden = i >= gorunen; }); ekle.hidden = gorunen >= MAX; };
  ekle.addEventListener('click', () => { gorunen = Math.min(MAX, gorunen + 1); satirGoster(); const x = f['ad' + gorunen]; if (x) x.focus(); });
  satirGoster();

  const temizle = (not) => { tbody.textContent = ''; ['ana', 'toplamTutar', 'toplamDuzeltilmis', 'toplamFark'].forEach((k) => set(k, '—')); set('bilanco', not); };
  const calc = () => {
    err.hidden = true; clearInv();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    for (let i = 1; i <= MAX; i++) f['ay' + i].max = f.bilanco.value;
    let bosForm = true; for (let i = 1; i <= MAX; i++) if (['tutar', 'ay', 'endeks'].some((k) => f[k + i].value.trim() !== '')) bosForm = false;
    if (bosForm) return temizle('Kalemlerin tutarını ve işlem ayını girin.');
    let r;
    try { r = form(); } catch (e) {
      err.textContent = e.message; err.hidden = false; (e.alanlar || []).forEach((n) => inv(f.elements[n]));
      return temizle('Bilanço ayı ' + (has(T, f.bilanco.value) ? label(f.bilanco.value) + ', Yİ-ÜFE ' + C.tl(T[f.bilanco.value]) : '—'));
    }
    tbody.textContent = '';
    r.satirlar.forEach((s) => {
      const tr = document.createElement('tr');
      tr.append(td(s.ad), td(label(s.ay) + ' / ' + C.tl(s.endeks) + (s.elle ? ' (elle)' : '')), td(k5(s.katsayi), 'r'), td(C.tl(s.tutar), 'r'), td(C.tl(s.duzeltilmis), 'r'), td(C.tl(s.fark), 'r'));
      tbody.append(tr);
    });
    set('ana', C.tl(r.toplamFark) + '\u00a0TL'); set('toplamTutar', C.tl(r.toplamTutar)); set('toplamDuzeltilmis', C.tl(r.toplamDuzeltilmis)); set('toplamFark', C.tl(r.toplamFark));
    set('bilanco', 'Bilanço ayı ' + label(r.bilanco) + ', Yİ-ÜFE ' + C.tl(r.bilancoEndeks));
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (!root.querySelector('[data-ssr-err]')) calc();
});
