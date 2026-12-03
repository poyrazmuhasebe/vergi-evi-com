/* basabas aracı istemci hesabı — app/tools/basabas/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/basabas/Calculator.php ile birebir aynı formül ve hata metinleri. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-basabas]'); if (!root || !window.Calc) return;
  const J = JSON.parse(document.getElementById('basabas-js').textContent);
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]'), HM = J.HM;
  const E = {
    bicim: 'Tutarları ve miktarı yalnızca rakam ve ondalık için virgülle girin (ör. 300.000,00).',
    sabit: 'Sabit giderleri girin (0 veya daha büyük olmalı).',
    fiyat: 'Birim satış fiyatını girin (0\'dan büyük olmalı).',
    degisken: 'Birim değişken maliyeti girin (0 veya daha büyük olmalı).',
    katki: 'Birim satış fiyatı birim değişken maliyetten büyük olmalıdır; aksi halde her satış zarar ettirir ve başabaş noktası oluşmaz.',
    hedef: 'Hedef kâr 0 veya daha büyük olmalıdır.',
    plan: 'Planlanan satış miktarı 0\'dan büyük olmalıdır.',
  };
  const ALAN = ['sabit', 'fiyat', 'degisken', 'hedef', 'plan'];
  const ok = (n) => n !== null && Number.isFinite(n) && n >= 0 && n <= 1e13;
  const adet = (x) => Math.ceil(x - 1e-9);
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const tlx = (n) => n === null ? '—' : C.tl(n) + '\u00a0TL';
  const ad = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 0 });
  const mik = (n, a) => n === null ? '—' : C.tl(n) + (a !== undefined && a !== null ? ' (' + ad(a) + ' adet)' : '');
  const pct = (n) => n === null ? '—' : '%' + C.tl(n);

  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('basabas-hata'));
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['basabas-hata-js'].concat(strip(x)).join(' ')); };
  const clearInv = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const mark = (m, n) => {
    const k = Object.keys(HM).find((p) => m.startsWith(p)); if (!k) return;
    HM[k].filter((a) => k !== 'Tutarları ve miktarı' || Number.isNaN(n[a])).forEach((a) => inv(f.elements[a]));
  };

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulama ve hesap onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  // Girdi eşlemesi Calculator::hesapla ile aynı: boş / sonlu olmayan / 10¹⁸'i aşan tutar −1; isteğe bağlı alanlar bayrakla.
  const FR = window.Formul ? window.Formul.arac('basabas') : null;
  const CIKTI = ['katki_payi', 'katki_orani', 'basabas_miktari', 'basabas_adedi', 'basabas_tutari', 'hedef_miktari', 'hedef_adedi',
    'hedef_tutari', 'guvenlik_miktari', 'guvenlik_orani', 'plan_satis', 'plan_kari', 'kaldirac_var', 'kaldirac'];
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const formul = (F, p, v, K, plan) => {
    if (!FR) return null;
    let R;
    try {
      R = FR.hesapla({ sabit: sn(F), fiyat: sn(p), degisken: sn(v), hedef: K === null ? 0 : sn(K), hedef_var: K === null ? 0 : 1,
        plan: plan === null ? 0 : sn(plan), plan_var: plan === null ? 0 : 1 });
    } catch (e) { throw new Error(e.message); }
    if (!R || !CIKTI.every((k) => typeof R[k] === 'number')) return null;
    const h = K !== null, pl = plan !== null;
    return { katki: R.katki_payi, katkiOrani: R.katki_orani, bepMiktar: R.basabas_miktari, bepAdet: R.basabas_adedi, bepTutar: R.basabas_tutari,
      hedefMiktar: h ? R.hedef_miktari : null, hedefAdet: h ? R.hedef_adedi : null, hedefTutar: h ? R.hedef_tutari : null,
      guvenlikMiktar: pl ? R.guvenlik_miktari : null, guvenlikOrani: pl ? R.guvenlik_orani : null, planSatis: pl ? R.plan_satis : null,
      planKar: pl ? R.plan_kari : null, kaldirac: R.kaldirac_var === 1 ? R.kaldirac : null };
  };
  const hesapla = (F, p, v, K, plan) => {
    const FS = formul(F, p, v, K, plan);
    if (FS) return FS;
    if (!ok(F)) throw new Error(E.sabit);
    if (!ok(p) || p <= 0) throw new Error(E.fiyat);
    if (!ok(v)) throw new Error(E.degisken);
    if (p <= v) throw new Error(E.katki);
    if (K !== null && !ok(K)) throw new Error(E.hedef);
    if (plan !== null && (!ok(plan) || plan <= 0)) throw new Error(E.plan);
    const katki = p - v, bep = F / katki;
    const r = { katki, katkiOrani: katki / p * 100, bepMiktar: bep, bepAdet: adet(bep), bepTutar: bep * p,
      hedefMiktar: null, hedefAdet: null, hedefTutar: null, guvenlikMiktar: null, guvenlikOrani: null, planSatis: null, planKar: null, kaldirac: null };
    if (K !== null) { const h = (F + K) / katki; r.hedefMiktar = h; r.hedefAdet = adet(h); r.hedefTutar = h * p; }
    if (plan !== null) {
      const kar = plan * katki - F;
      r.guvenlikMiktar = plan - bep; r.guvenlikOrani = (plan - bep) / plan * 100; r.planSatis = plan * p; r.planKar = kar;
      r.kaldirac = kar > 1e-9 ? plan * katki / kar : null;
    }
    return r;
  };

  const KEYS = ['ana', 'katki', 'katkiOrani', 'bepMiktar', 'bepTutar', 'hedefMiktar', 'hedefTutar', 'planSatis', 'planKar', 'guvenlikMiktar', 'guvenlikOrani', 'kaldirac'];
  const calc = () => {
    err.hidden = true; clearInv();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    const n = {}; ALAN.forEach((a) => { n[a] = C.num(f.elements[a].value); });
    const temizle = () => KEYS.forEach((k) => set(k, '—'));
    if (n.sabit === null && n.fiyat === null && n.degisken === null) return temizle();
    let r;
    try {
      if (ALAN.some((a) => n[a] !== null && Number.isNaN(n[a]))) throw new Error(E.bicim);
      r = hesapla(n.sabit, n.fiyat, n.degisken, n.hedef, n.plan);
    } catch (e) { err.textContent = e.message; err.hidden = false; mark(e.message, n); return temizle(); }
    set('ana', ad(r.bepAdet) + ' adet');
    set('katki', tlx(r.katki)); set('katkiOrani', pct(r.katkiOrani)); set('bepMiktar', mik(r.bepMiktar)); set('bepTutar', tlx(r.bepTutar));
    set('hedefMiktar', mik(r.hedefMiktar, r.hedefAdet)); set('hedefTutar', tlx(r.hedefTutar));
    set('planSatis', tlx(r.planSatis)); set('planKar', tlx(r.planKar)); set('guvenlikMiktar', mik(r.guvenlikMiktar)); set('guvenlikOrani', pct(r.guvenlikOrani));
    set('kaldirac', r.kaldirac === null ? '—' : C.tl(r.kaldirac));
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
