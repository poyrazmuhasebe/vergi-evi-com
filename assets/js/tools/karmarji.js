/* karmarji aracı istemci hesabı — app/tools/karmarji/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // Calculator.php ile birebir aynı hesap (app/tools/karmarji/Calculator.php).
  const root = document.querySelector('[data-karmarji]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const BASLIK = { fiyat: 'Kâr marjı', marj: 'Satış fiyatı (KDV hariç)', markup: 'Satış fiyatı (KDV hariç)', maliyet: 'Azami maliyet (KDV hariç)' };
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  // Yarım kuruştan küçük negatifler "-0,00" değil "0,00" (sunucudaki number_format ile aynı)
  const z = (n) => (Math.abs(n) < 0.005 ? 0 : n);
  const pct = (n) => n === null ? '—' : '%' + C.tl(z(n)), tlx = (n) => C.tl(z(n)) + '\u00a0TL';
  root.querySelectorAll('[data-js-hide]').forEach((el) => { el.hidden = true; });
  const ok = (n) => n !== null && Number.isFinite(n) && n > 0 && n <= 1e13;
  const MODLAR = ['fiyat', 'marj', 'markup', 'maliyet'];
  // KDV oranları sunucudan (indirimli oranlar + ortak parametre kdv_genel); Calculator::kdvOranlari ile aynı liste.
  const ORANLAR = (root.dataset.oranlar || '').split(',').filter(Boolean).map(Number);
  const oranMetni = () => { const p = ORANLAR.map((o) => '%' + o), son = p.pop(); return (p.length ? p.join(', ') + ' veya ' : '') + son; };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  // Listede olmayan KDV oranında (mesajı genel orana göre değişen hata) yedek hesap çalışır (Calculator.php ile aynı kural).
  const FR = window.Formul ? window.Formul.arac('karmarji') : null;
  const ALAN = ['maliyet', 'satis', 'kar', 'marj', 'marjVar', 'markup', 'markupVar', 'maliyetKdvli', 'satisKdvli', 'satisKdv'];
  const formulle = (mod, maliyet, satis, yuzde, dahil, oran) => {
    if (!FR || !ORANLAR.includes(oran)) return null;
    const tt = (n) => (n !== null && Number.isFinite(n) && Math.abs(n) <= 1e18 ? n : 0);
    const yy = yuzde === null || !Number.isFinite(yuzde) || yuzde < -1e18 ? -1 : Math.min(yuzde, 1e18);
    const R = FR.hesapla({ mod, maliyet: tt(maliyet), satis: tt(satis), yuzde: yy, kdv: dahil ? 'dahil' : 'haric', oran }, C.params);
    if (!R || !ALAN.every((k) => typeof R[k] === 'number')) return null;
    return { maliyet: R.maliyet, satis: R.satis, kar: R.kar, marj: R.marjVar === 1 ? R.marj : null, markup: R.markupVar === 1 ? R.markup : null, satisKdvli: R.satisKdvli, satisKdv: R.satisKdv };
  };
  const hesap = (mod, maliyet, satis, yuzde, dahil, oran) => {
    const R = formulle(mod, maliyet, satis, yuzde, dahil, oran); if (R) return R;
    if (!MODLAR.includes(mod)) throw new Error('Hesaplama türünü seçin.');
    if (!ORANLAR.includes(oran)) throw new Error('KDV oranı ' + oranMetni() + ' olmalıdır.');
    const k = 1 + oran / 100;
    if (mod !== 'maliyet' && !ok(maliyet)) throw new Error('Maliyeti girin (0\'dan büyük olmalı).');
    if ((mod === 'fiyat' || mod === 'maliyet') && !ok(satis)) throw new Error('Satış fiyatını girin (0\'dan büyük olmalı).');
    if (mod !== 'fiyat') {
      if (yuzde === null || !Number.isFinite(yuzde) || yuzde < 0) throw new Error(mod === 'markup' ? 'Kâr oranını (markup) girin; 0 veya daha büyük olmalı.' : 'Kâr marjını girin; 0 veya daha büyük olmalı.');
      if (mod === 'markup' && yuzde > 100000) throw new Error('Kâr oranı (markup) en fazla %100.000 olabilir.');
      if (mod !== 'markup' && yuzde >= 100) throw new Error('Kâr marjı %100\'ün altında olmalıdır; satış fiyatının tamamı kâr olamaz.');
    }
    let m = mod === 'maliyet' ? 0 : (dahil ? maliyet / k : maliyet);
    let s = (mod === 'fiyat' || mod === 'maliyet') ? (dahil ? satis / k : satis) : 0;
    if (mod === 'marj') s = m / (1 - yuzde / 100);
    else if (mod === 'markup') s = m * (1 + yuzde / 100);
    else if (mod === 'maliyet') m = s * (1 - yuzde / 100);
    const kar = s - m;
    return { maliyet: m, satis: s, kar, marj: s > 0 ? kar / s * 100 : null, markup: m > 0 ? kar / m * 100 : null, satisKdvli: s * k, satisKdv: s * k - s };
  };
  const alanlar = () => {
    const mod = f.mod.value;
    root.querySelector('[data-f="maliyet"]').hidden = mod === 'maliyet';
    root.querySelector('[data-f="satis"]').hidden = mod === 'marj' || mod === 'markup';
    root.querySelector('[data-f="yuzde"]').hidden = mod === 'fiyat';
    root.querySelector('[data-yuzde-label]').textContent = mod === 'markup' ? 'Kâr oranı (markup, maliyete göre)' : 'Kâr marjı (satışa göre)';
    out('baslik', BASLIK[mod] || BASLIK.fiyat);
    [['maliyet', mod !== 'maliyet'], ['satis', mod === 'fiyat' || mod === 'maliyet'], ['yuzde', mod !== 'fiyat']].forEach(([n, z]) => { if (z) f[n].setAttribute('aria-required', 'true'); else f[n].removeAttribute('aria-required'); });
  };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #karmarji-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('karmarji-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['karmarji-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  // Hata ya da boş girişte eski sonuç ekranda kalmaz.
  const temizle = () => { ['ana', 'maliyet', 'satis', 'kar', 'marj', 'markup', 'satisKdv', 'satisKdvli'].forEach((k) => out(k, '—')); };
  const calc = () => {
    alanlar(); err.hidden = true; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) ssr.remove();
    const mod = f.mod.value;
    // Gizli alanlar hesaba girmez (PHP tarafında da yalnızca seçili modun alanları kullanılır).
    const m = mod === 'maliyet' ? null : C.num(f.maliyet.value);
    const s = mod === 'marj' || mod === 'markup' ? null : C.num(f.satis.value);
    const y = mod === 'fiyat' ? null : C.num(f.yuzde.value);
    if (m === null && s === null && y === null) { temizle(); return; } // sunucu da tümü boşken sessiz (Calculator::sorgu 'dolu')
    try {
      if (!MODLAR.includes(mod)) throw new Error('Hesaplama türünü seçin.');
      if ([m, s, y].some((v) => v !== null && Number.isNaN(v))) throw new Error('Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250,50).');
      const r = hesap(mod, m, s, y, f.kdv.value === 'dahil', parseInt(f.oran.value, 10));
      out('ana', mod === 'fiyat' ? pct(r.marj) : (mod === 'maliyet' ? tlx(r.maliyet) : tlx(r.satis)));
      out('maliyet', tlx(r.maliyet)); out('satis', tlx(r.satis)); out('kar', tlx(r.kar)); out('marj', pct(r.marj)); out('markup', pct(r.markup));
      out('oran', '%' + parseInt(f.oran.value, 10)); out('satisKdv', tlx(r.satisKdv)); out('satisKdvli', tlx(r.satisKdvli));
    } catch (e) {
      temizle(); err.textContent = e.message; err.hidden = false;
      const msg = e.message;
      inv(msg.startsWith('Hesaplama türünü') ? f.querySelector('[aria-labelledby="karmarji-mod-lbl"]')
        : msg.startsWith('Maliyeti') ? f.maliyet : msg.startsWith('Satış fiyatını') ? f.satis : msg.startsWith('Kâr ') ? f.yuzde : msg.startsWith('KDV oranı') ? f.oran
        : msg.startsWith('Tutar ve oranları') ? [Number.isNaN(m) && f.maliyet, Number.isNaN(s) && f.satis, Number.isNaN(y) && f.yuzde].filter(Boolean) : null);
    }
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => {
    e.preventDefault(); calc();
    const q = new URLSearchParams(new FormData(f)), mod = f.mod.value;
    if (mod === 'maliyet') q.delete('maliyet'); if (mod === 'marj' || mod === 'markup') q.delete('satis'); if (mod === 'fiyat') q.delete('yuzde');
    
  });
  alanlar();
  if (f.maliyet.value || f.satis.value || f.yuzde.value) calc();
});
