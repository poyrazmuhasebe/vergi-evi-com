/* Yüzde Hesaplama — app/tools/yuzde/Calculator.php ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-yuzde]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let MODLAR = {};
  try { MODLAR = JSON.parse(document.getElementById('yuzde-data').textContent || '{}'); } catch (_) { return; }
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const lbl = (k, v) => { const el = root.querySelector('[data-lbl="' + k + '"]'); if (el) el.textContent = v; };
  // Num::format($n, 4) karşılığı: en fazla 4 ondalık, sondaki sıfırlar atılır.
  const fmt = (n) => n.toLocaleString('tr-TR', { minimumFractionDigits: 0, maximumFractionDigits: 4 });
  const SINIR = 1e15;
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa sonuç ve fark onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('yuzde') : null;
  // Calculator::metin() karşılığı.
  const metin = (mod, a, b, yon, s) => {
    switch (mod) {
      case 'oran': return fmt(a) + ' × %' + fmt(b) + ' = ' + fmt(s);
      case 'kac': return fmt(a) + ' / ' + fmt(b) + ' = %' + fmt(s);
      case 'degisim': return fmt(a) + ' → ' + fmt(b) + ': %' + fmt(Math.abs(s)) + ' ' + (s > 0 ? 'artış' : (s < 0 ? 'azalış' : 'değişim yok')) + '.';
      case 'ekle': return fmt(a) + (yon === 'artis' ? ' + %' : ' − %') + fmt(b) + ' = ' + fmt(s);
      default: return '%' + fmt(b) + (yon === 'artis' ? ' artışla ' : ' azalışla ') + fmt(a) + ' olan değerin aslı ' + fmt(s) + '.';
    }
  };
  root.querySelectorAll('[data-js-hide]').forEach((el) => { el.hidden = true; });

  const hesap = (mod, a, b, yon) => {
    if (FR) {
      const R = FR.hesapla({ mod, yon, a: a ?? 0, aVar: a === null ? 0 : 1, b: b ?? 0, bVar: b === null ? 0 : 1 }, C.params); // doğrulama hatası mesajla fırlar
      if (R && ['sonuc', 'fark', 'farkVar'].every((k) => typeof R[k] === 'number')) return { sonuc: R.sonuc, fark: R.farkVar === 1 ? R.fark : null, metin: metin(mod, a, b, yon, R.sonuc) };
    }
    if (!Object.prototype.hasOwnProperty.call(MODLAR, mod)) throw new Error('Hesaplama türünü seçin.');
    if (yon !== 'artis' && yon !== 'azalis') throw new Error('Artış veya azalış seçin.');
    const ok = (n) => n !== null && Number.isFinite(n) && Math.abs(n) <= SINIR;
    if (!ok(a)) throw new Error('Birinci sayıyı girin.');
    if (!ok(b)) throw new Error('İkinci sayıyı girin.');
    let s;
    switch (mod) {
      case 'oran': s = a * b / 100; return { sonuc: s, fark: null, metin: metin(mod, a, b, yon, s) };
      case 'kac':
        if (b === 0) throw new Error('İkinci sayı 0 olamaz; bir sayının 0\'a oranı hesaplanamaz.');
        s = a / b * 100; return { sonuc: s, fark: null, metin: metin(mod, a, b, yon, s) };
      case 'degisim': {
        if (a === 0) throw new Error('Başlangıç değeri 0 olamaz; 0\'dan değişim yüzde olarak ifade edilemez.');
        s = (b - a) / Math.abs(a) * 100;
        return { sonuc: s, fark: b - a, metin: metin(mod, a, b, yon, s) };
      }
      case 'ekle':
        s = yon === 'artis' ? a * (1 + b / 100) : a * (1 - b / 100);
        return { sonuc: s, fark: s - a, metin: metin(mod, a, b, yon, s) };
      default: {
        const k = yon === 'artis' ? 1 + b / 100 : 1 - b / 100;
        if (k === 0) throw new Error('%100 azalmış bir değerin aslı bulunamaz (sonuç 0 olur).');
        s = a / k;
        return { sonuc: s, fark: a - s, metin: metin(mod, a, b, yon, s) };
      }
    }
  };
  const alanlar = () => {
    const m = MODLAR[f.mod.value]; if (!m) return;
    lbl('a', m.a); lbl('b', m.b); lbl('bEk', m.bEk); out('baslik', m.baslik);
    root.querySelector('[data-f="yon"]').hidden = !m.yon;
    if (m.yon) { lbl('artis', m.yon.artis); lbl('azalis', m.yon.azalis); }
  };
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('yuzde-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach(inv); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['yuzde-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const temizle = () => { out('ana', '—'); out('metin', '—'); out('fark', '—'); root.querySelector('[data-f="fark"]').hidden = true; };
  const calc = () => {
    alanlar(); err.hidden = true; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) ssr.remove();
    const as = f.a.value.trim(), bs = f.b.value.trim();
    if (!as && !bs) { temizle(); return; }
    const a = C.num(as), b = C.num(bs), mod = f.mod.value;
    try {
      if ((a !== null && Number.isNaN(a)) || (b !== null && Number.isNaN(b))) throw new Error('Sayıları yalnızca rakam, eksi işareti ve ondalık için virgülle girin (ör. 1.250,50).');
      const yon = (mod === 'ekle' || mod === 'asil') ? f.yon.value : 'artis';
      const r = hesap(mod, a, b, yon), m = MODLAR[mod];
      out('ana', m.pct ? (r.sonuc < 0 ? '-%' : '%') + fmt(Math.abs(r.sonuc)) : fmt(r.sonuc)); out('metin', r.metin);
      root.querySelector('[data-f="fark"]').hidden = r.fark === null; out('fark', r.fark === null ? '—' : fmt(r.fark));
    } catch (e) {
      temizle(); err.textContent = e.message; err.hidden = false;
      const m = e.message;
      inv(m.startsWith('Birinci') || m.startsWith('Başlangıç') ? f.a : (m.startsWith('İkinci') || m.startsWith('%100')) ? f.b
        : m.startsWith('Sayıları') ? [Number.isNaN(a) && f.a, Number.isNaN(b) && f.b].filter(Boolean) : null);
    }
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  alanlar();
  if (f.a.value || f.b.value) calc();
});
