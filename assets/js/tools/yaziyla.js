/* yaziyla aracı istemci hesabı — app/tools/yaziyla/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
(() => {
  'use strict';
  // app/tools/yaziyla/Converter.php ile birebir aynı kurallar.
  const root = document.querySelector('[data-yaziyla]'); if (!root) return;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), outY = root.querySelector('[data-o-yazi]'), outR = root.querySelector('[data-o-rakam]');
  const copyBtn = root.querySelector('[data-copy-yazi]'); copyBtn.hidden = false;
  const BIRLER = ['', 'bir', 'iki', 'üç', 'dört', 'beş', 'altı', 'yedi', 'sekiz', 'dokuz'];
  const ONLAR = ['', 'on', 'yirmi', 'otuz', 'kırk', 'elli', 'altmış', 'yetmiş', 'seksen', 'doksan'];
  const OLCEK = ['', 'bin', 'milyon', 'milyar', 'trilyon'];
  const MAX = 999999999999999;
  const LIMIT = 'En fazla 999 trilyon TL\'ye kadar tutarlar yazıya çevrilebilir.';
  const parse = (girdi) => {
    let s = String(girdi).replace(/\s+/g, '').replace(/(₺|TL|tl)$/, '');
    if (s === '') throw new Error('Yazıya çevrilecek tutarı girin.');
    if (s.startsWith('-')) throw new Error('Negatif tutar yazıya çevrilemez.');
    if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.');
    else if (/^\d{1,3}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
    const m = /^(\d*)(?:\.(\d*))?$/.exec(s);
    if (!m || !/\d/.test(s)) throw new Error('Tutarı yalnızca rakam, binlik için nokta ve kuruş için virgülle girin (ör. 1.234,50).');
    const tam = m[1].replace(/^0+/, ''), ond = (m[2] || '') + '000';
    if (tam.length > 15) throw new Error(LIMIT);
    let lira = tam === '' ? 0 : parseInt(tam, 10), kurus = parseInt(ond.slice(0, 2), 10) + (parseInt(ond[2], 10) >= 5 ? 1 : 0);
    if (kurus === 100) { kurus = 0; lira++; }
    if (lira > MAX) throw new Error(LIMIT);
    return [lira, kurus];
  };
  const uclu = (g) => {
    const out = [], y = Math.floor(g / 100), o = Math.floor((g % 100) / 10), b = g % 10;
    if (y > 0) { if (y > 1) out.push(BIRLER[y]); out.push('yüz'); }
    if (o > 0) out.push(ONLAR[o]);
    if (b > 0) out.push(BIRLER[b]);
    return out;
  };
  const kelimeler = (n) => {
    if (n === 0) return ['sıfır'];
    const gruplar = [];
    while (n > 0) { gruplar.push(n % 1000); n = Math.floor(n / 1000); }
    const out = [];
    for (let i = gruplar.length - 1; i >= 0; i--) {
      const g = gruplar[i];
      if (g === 0) continue;
      if (!(i === 1 && g === 1)) out.push(...uclu(g));
      if (i > 0) out.push(OLCEK[i]);
    }
    return out;
  };
  const buyuk = (s) => s.replace(/i/g, 'İ').replace(/ı/g, 'I').toUpperCase();
  const ilkBuyuk = (s) => s === '' ? '' : buyuk(s.charAt(0)) + s.slice(1);
  const yaz = (lira, kurus, o) => {
    const kisa = o.birim === 'kisa', t = o.yalniz ? ['Yalnız'] : [];
    if (lira > 0 || kurus === 0) { t.push(...kelimeler(lira)); t.push(...(kisa ? ['TL'] : ['Türk', 'lirası'])); }
    if (kurus > 0) { t.push(...kelimeler(kurus)); t.push(kisa ? 'Kr.' : 'kuruş'); }
    const s = o.bitisik ? t.map(ilkBuyuk).join('') : ilkBuyuk(t.join(' '));
    return o.buyuk ? buyuk(s) : s;
  };
  const bos = 'Tutar girdiğinizde yazıyla karşılığı burada görünür.';
  let son = outY.textContent === bos ? '' : outY.textContent;
  const calc = () => {
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ f.tutar.removeAttribute('aria-invalid'); f.tutar.removeAttribute('aria-describedby');
    if (f.tutar.value.trim() === '') { outY.textContent = bos; outR.textContent = '—'; son = ''; return; }
    try {
      const [lira, kurus] = parse(f.tutar.value);
      son = yaz(lira, kurus, { yalniz: f.yalniz.checked, bitisik: f.yazim.value === 'bitisik', buyuk: f.harf.value === 'buyuk', birim: f.birim.value });
      outY.textContent = son;
      outR.textContent = lira.toLocaleString('tr-TR', { maximumFractionDigits: 0 }) + ',' + String(kurus).padStart(2, '0') + ' TL';
    } catch (e) {
      err.textContent = e.message; err.hidden = false; f.tutar.setAttribute('aria-invalid', 'true'); f.tutar.setAttribute('aria-describedby', 'yaziyla-hata-js'); son = '';
      outY.textContent = bos; outR.textContent = '—';   // önceki sonuç ekranda kalmasın
    }
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  copyBtn.addEventListener('click', async () => {
    if (!son) return;
    try { await navigator.clipboard.writeText(son); copyBtn.textContent = 'Kopyalandı'; setTimeout(() => { copyBtn.textContent = 'Yazıyı kopyala'; }, 1500); } catch (_) { /* yok say */ }
  });
  if (f.tutar.value.trim() !== '') calc();
})();
