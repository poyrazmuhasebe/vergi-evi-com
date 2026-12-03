/* Tapu Harcı Hesaplama — app/tools/tapuharci/Calculator.php ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-tapuharci]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('tapuharci-js').textContent); } catch (_) { J = {}; }
  const VARS = J.VARSAYILAN || {}, KEY = J.ANAHTAR || {}, AZAMI_KATSAYI = 5;
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const money = (n) => C.tl(C.round2(n)) + '\u00a0TL';
  const hata = (msg, alan) => { const e = new Error(msg); e.alan = alan; return e; };

  const param = () => {
    const p = {};
    Object.keys(KEY).forEach((k) => {
      const raw = String(C.params[KEY[k]] ?? VARS[k]).trim(), v = /^\d+\.\d{1,2}$/.test(raw) ? parseFloat(raw) : C.num(raw);
      p[k] = v !== null && Number.isFinite(v) && v >= 0 && v <= 1e7 ? v : VARS[k];
    });
    return p;
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('tapuharci') : null;
  const ALAN = ['matrah', 'evdEsas', 'alici', 'satici', 'harc', 'doner', 'aliciToplam', 'toplam'];
  const gecerli = (x) => x !== null && Number.isFinite(x) && Math.abs(x) <= 1e18;
  const formulle = (bedel, evd, katsayi, p) => {
    if (!FR) return null;
    let R;
    try {
      // Boş / geçersiz alan, aynı doğrulama mesajını verecek değere çevrilir (Calculator::hesapla ile aynı).
      R = FR.hesapla({ bedel: gecerli(bedel) ? bedel : 0, evd_var: evd === null ? 0 : 1, evd: evd === null ? 0 : (gecerli(evd) ? evd : -1),
        katsayi_var: katsayi === null ? 0 : 1, katsayi: katsayi === null ? 0 : (gecerli(katsayi) ? katsayi : 0), binde: p.binde, gosterge: p.gosterge }, C.params);
    } catch (e) {
      const alan = bedel === null || Number.isNaN(bedel) || !(bedel > 0) || bedel > 1e13 ? 'bedel'
        : (evd !== null && (Number.isNaN(evd) || evd < 0 || evd > 1e13) ? 'evd' : (katsayi !== null && (Number.isNaN(katsayi) || !(katsayi > 0) || katsayi > AZAMI_KATSAYI) ? 'katsayi' : 'bedel'));
      throw hata(e.message, alan);
    }
    if (!R || !ALAN.every((x) => typeof R[x] === 'number')) return null;
    return { ...R, evdEsas: R.evdEsas !== 0, doner: katsayi === null ? null : R.doner };
  };
  const hesapla = (bedel, evd, katsayi, p) => {
    const R = formulle(bedel, evd, katsayi, p); if (R) return R;
    if (bedel === null || Number.isNaN(bedel) || !(bedel > 0) || bedel > 1e13) throw hata('Satış bedelini girin (0\'dan büyük, ondalık için virgül: 3.000.000,00).', 'bedel');
    if (evd !== null && (Number.isNaN(evd) || evd < 0 || evd > 1e13)) throw hata('Emlak vergisi değeri 0 veya daha büyük olmalıdır (boş bırakılabilir).', 'evd');
    if (katsayi !== null && (Number.isNaN(katsayi) || !(katsayi > 0) || katsayi > AZAMI_KATSAYI)) throw hata('Yöresel katsayı 0\'dan büyük ve en fazla 5 olmalıdır (boş bırakılabilir).', 'katsayi');
    const evdEsas = evd !== null && evd > bedel, matrah = evdEsas ? evd : bedel;
    const taraf = C.round2(matrah * p.binde / 1000), doner = katsayi === null ? null : C.round2(p.gosterge * katsayi);
    return { matrah, evdEsas, alici: taraf, satici: taraf, harc: taraf * 2, doner, aliciToplam: taraf + (doner ?? 0), toplam: taraf * 2 + (doner ?? 0) };
  };

  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const bos = () => { ['harc', 'matrah', 'alici', 'satici', 'doner', 'aliciToplam', 'toplam'].forEach((k) => out(k, '—')); root.querySelector('[data-o="evdUyari"]').hidden = true; };
  const calc = () => {
    clear();
    if (!f.bedel.value.trim()) return bos();
    try {
      const r = hesapla(C.num(f.bedel.value), C.num(f.evd.value), C.num(f.katsayi.value), param());
      ['harc', 'matrah', 'alici', 'satici', 'aliciToplam', 'toplam'].forEach((k) => out(k, money(r[k])));
      out('doner', r.doner === null ? '—' : money(r.doner));
      root.querySelector('[data-o="evdUyari"]').hidden = !r.evdEsas;
    } catch (e) {
      if (!e.alan) throw e;
      bos(); err.textContent = e.message; err.hidden = false;
      const x = f.elements[e.alan]; if (x) { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'tapuharci-hata-js'); }
    }
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.bedel.value) calc();
});
