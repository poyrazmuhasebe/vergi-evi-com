/* İskonto Hesaplama — app/tools/iskonto/Calculator.php ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-iskonto]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const body = document.querySelector('[data-plan]'), wrap = document.querySelector('[data-plan-wrap]');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const pct = (n) => n === null ? '—' : '%' + C.tl(n), tlx = (n) => C.tl(n) + '\u00a0TL';
  const MODLAR = ['zincir', 'hedef'], AZAMI = 10;
  const ORANLAR = (root.dataset.oranlar || '').split(',').filter(Boolean).map(Number);
  const oranMetni = () => { const p = ORANLAR.map((o) => '%' + o), son = p.pop(); return (p.length ? p.join(', ') + ' veya ' : '') + son; };
  const ORAN_HATA = 'İskonto oranlarını 10+5+2 biçiminde girin; her oran 0 ile 100 arasında olmalı, ondalık için virgül kullanın (ör. 2,5).';
  root.querySelectorAll('[data-js-hide]').forEach((el) => { el.hidden = true; });

  const oranlar = (s) => {
    s = String(s).replace(/%/g, ' ').trim();
    if (!s) return [];
    const res = s.split(/[+;/\s]+/).filter(Boolean).map((p) => {
      const n = C.num(p);
      if (n === null || Number.isNaN(n) || n < 0 || n > 100) throw new Error(ORAN_HATA);
      return n;
    });
    if (res.length > AZAMI) throw new Error('En fazla ' + AZAMI + ' iskonto oranı girilebilir.');
    return res;
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulamalar, zincir adımları ve sonuçlar onunla; yoksa/bozuksa aşağıdaki
  // yedek hesap. Girdi eşlemesi Calculator::formul ile aynı (boş / sayı olmayan tutar −1; oranlar liste girdisi). KDV oranı denetimi
  // (mesajı genel orana bağlı) burada, koddaki sırayla: tür ve liste fiyatı geçerliyse formülün kalan doğrulamalarından önce.
  const FR = window.Formul ? window.Formul.arac('iskonto') : null;
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const formul = (mod, liste, rs, hedef, kdv) => {
    if (!FR) return null;
    let R;
    try {
      R = FR.hesapla({ mod, liste: sn(liste), oranlar: rs.map((o) => ({ oran: o })), hedef: sn(hedef), kdv_var: kdv === null ? 0 : 1, kdv_orani: kdv === null ? 0 : sn(kdv) });
    } catch (e) { const x = new Error(e.message); x.alan = e.alan; throw x; }
    const hm = mod === 'hedef';
    if (!R || !['net', 'iskonto', 'etkin', 'kdv', 'kdvDahil'].every((k) => typeof R[k] === 'number') || !R.adimlar || !Array.isArray(R.adimlar.satirlar)
      || R.adimlar.satirlar.length !== rs.length || (hm && (typeof R.gereken !== 'number' || typeof R.hedef_iskonto !== 'number'))) return null;
    const adimlar = R.adimlar.satirlar.map((a, i) => ({ oran: rs[i], iskonto: a.iskonto, kalan: a.kalan }));
    if (!adimlar.every((a) => typeof a.iskonto === 'number' && typeof a.kalan === 'number')) return null;
    if (hm) adimlar.push({ oran: R.gereken, iskonto: R.hedef_iskonto, kalan: hedef });
    return { liste, adimlar, net: R.net, iskonto: R.iskonto, etkin: R.etkin, gereken: hm ? R.gereken : null, kdv: R.kdv, kdvDahil: R.kdvDahil };
  };
  const hesap = (mod, liste, rs, hedef, kdv) => {
    if (kdv !== null && !ORANLAR.includes(kdv) && MODLAR.includes(mod) && liste !== null && Number.isFinite(liste) && liste > 0 && liste <= 1e13) throw new Error('KDV oranı ' + oranMetni() + ' olmalıdır.');
    const F = formul(mod, liste, rs, hedef, kdv);
    if (F) return F;
    if (!MODLAR.includes(mod)) throw new Error('Hesaplama türünü seçin.');
    if (liste === null || !Number.isFinite(liste) || liste <= 0 || liste > 1e13) throw new Error('Liste fiyatını girin (0\'dan büyük olmalı).');
    if (kdv !== null && !ORANLAR.includes(kdv)) throw new Error('KDV oranı ' + oranMetni() + ' olmalıdır.');
    if (mod === 'zincir' && !rs.length) throw new Error('En az bir iskonto oranı girin (ör. 10 veya 10+5+2).');
    const adimlar = []; let kalan = liste;
    rs.forEach((r) => { const isk = kalan * r / 100; kalan -= isk; adimlar.push({ oran: r, iskonto: isk, kalan }); });
    let gereken = null;
    if (mod === 'hedef') {
      if (hedef === null || !Number.isFinite(hedef) || hedef <= 0 || hedef > 1e13) throw new Error('Hedef net fiyatı girin (0\'dan büyük olmalı).');
      if (kalan <= 0) throw new Error('Uygulanmış iskontolar fiyatı sıfırlıyor; hedef fiyat için ek iskonto hesaplanamaz.');
      if (hedef > kalan) throw new Error(rs.length ? 'Hedef net fiyat, uygulanmış iskontolardan sonraki fiyattan büyük olamaz.' : 'Hedef net fiyat liste fiyatından büyük olamaz.');
      gereken = (1 - hedef / kalan) * 100;
      adimlar.push({ oran: gereken, iskonto: kalan - hedef, kalan: hedef });
      kalan = hedef;
    }
    const kdvT = kdv === null ? 0 : kalan * kdv / 100;
    return { liste, adimlar, net: kalan, iskonto: liste - kalan, etkin: (1 - kalan / liste) * 100, gereken, kdv: kdvT, kdvDahil: kalan + kdvT };
  };

  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('iskonto-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach(inv); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['iskonto-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const temizle = () => { ['ana', 'liste', 'iskonto', 'etkin', 'net', 'kdv', 'kdvDahil'].forEach((k) => out(k, '—')); body.replaceChildren(); wrap.hidden = true; };
  const alanlar = () => {
    const h = f.mod.value === 'hedef';
    root.querySelector('[data-f="hedef"]').hidden = !h;
    root.querySelector('[data-oranlar-label]').textContent = h ? 'Önceden uygulanan iskontolar (isteğe bağlı)' : 'İskonto oranları';
    out('baslik', h ? 'Gereken iskonto oranı' : 'İskonto sonrası tutar');
    if (h) { f.hedef.setAttribute('aria-required', 'true'); f.oranlar.removeAttribute('aria-required'); } else { f.hedef.removeAttribute('aria-required'); f.oranlar.setAttribute('aria-required', 'true'); }
    out('oran', f.kdv.value === 'ekle' ? '%' + parseInt(f.oran.value, 10) : 'eklenmedi');
  };
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    alanlar(); err.hidden = true; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) ssr.remove();
    const mod = f.mod.value, hm = mod === 'hedef';
    const ls = f.liste.value.trim(), os = f.oranlar.value.trim(), hs = hm ? f.hedef.value.trim() : '';
    if (!ls && !os && !hs) { temizle(); return; }
    const l = C.num(ls), h = hm ? C.num(hs) : null;
    try {
      if (!MODLAR.includes(mod)) throw new Error('Hesaplama türünü seçin.');
      if ((l !== null && Number.isNaN(l)) || (h !== null && Number.isNaN(h))) throw new Error('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250,50).');
      const r = hesap(mod, l, oranlar(os), h, f.kdv.value === 'ekle' ? parseInt(f.oran.value, 10) : null);
      out('ana', hm ? pct(r.gereken) : tlx(r.net));
      out('liste', tlx(r.liste)); out('iskonto', tlx(r.iskonto)); out('etkin', pct(r.etkin)); out('net', tlx(r.net));
      out('kdv', tlx(r.kdv)); out('kdvDahil', tlx(r.kdvDahil));
      body.replaceChildren(...r.adimlar.map((a, i) => { const tr = document.createElement('tr'); tr.append(C.td(String(i + 1)), C.td(pct(a.oran), 'r'), C.td(C.tl(a.iskonto), 'r'), C.td(C.tl(a.kalan), 'r')); return tr; }));
      wrap.hidden = false;
    } catch (e) {
      temizle(); err.textContent = e.message; err.hidden = false;
      const m = e.message;
      if (e.alan) { inv(e.alan.split(',').map((n) => f.elements[n]).filter(Boolean)); return; }
      inv(m.startsWith('Liste fiyatını') ? f.liste : m.startsWith('Hedef') ? f.hedef : m.startsWith('KDV oranı') ? f.oran
        : (m.startsWith('İskonto oranlarını') || m.startsWith('En fazla') || m.startsWith('En az bir') || m.startsWith('Uygulanmış')) ? f.oranlar
        : m.startsWith('Tutarları') ? [Number.isNaN(l) && f.liste, Number.isNaN(h) && f.hedef].filter(Boolean) : null);
    }
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  alanlar();
  if (f.liste.value || f.oranlar.value || f.hedef.value) calc();
});
