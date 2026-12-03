/* bagkurprimi aracı istemci hesabı — app/tools/bagkurprimi/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="bagkurprimi-js"> bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const J = JSON.parse(document.getElementById('bagkurprimi-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // app/tools/bagkurprimi/Calculator.php ile birebir aynı hesap.
  const root = document.querySelector('[data-bagkur]'); if (!root || !window.Calc) return;
  const { num, round2: r, tl, params, f: pf } = window.Calc;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), uyari = root.querySelector('[data-o-uyari]');
  const g = (k, d) => (params[k] === undefined || params[k] === null || params[k] === '' ? d : pf(k));
  const P = () => ({
    taban: pf('asgari_ucret_brut'), tavan: pf('asgari_ucret_brut') * pf('sgk_tavan_katsayi'),
    myo: g('bagkur_myo_orani', 21), gss: g('bagkur_gss_orani', 12.5), kv: g('bagkur_kisa_vade_orani', 2.25),
    indirim: g('bagkur_indirim_puani', 5), istege: g('bagkur_istege_orani', 33), istegeGss: g('bagkur_istege_gss_orani', 12),
  });
  const pct = (n) => '%' + tl(n).replace(/,?0+$/, '');
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const setR = (k, t) => { const el = root.querySelector('[data-o-r="' + k + '"]'); if (el) el.textContent = t; };
  const keys = ['pek', 'myo', 'gss', 'kv', 'toplam', 'indirim', 'aylik', 'aylik2', 'yillik'];
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('bagkurprimi') : null;
  const ALAN = ['pek', 'altinda', 'ustunde', 'oran', 'myo', 'gss', 'kv', 'toplam', 'indirim', 'aylik', 'yillik'];
  const clear = () => { keys.forEach((k) => set(k, '—')); uyari.hidden = true; };
  // Hatalı alanı işaretle / temizle (sunucudaki $hataMap ile aynı tablo; aria-describedby → #bagkurprimi-hata-js).
  const HM = J.HM;
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('bagkurprimi-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['bagkurprimi-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => { const x = f.elements[n]; return x instanceof RadioNodeList ? (x[0] && (x[0].closest('[role="radiogroup"]') || x[0])) : x; };
  const mark = (m) => { const k = Object.keys(HM).find((p) => m.startsWith(p)); if (k) HM[k].forEach((n) => inv(fld(n))); };
  const calc = () => {
    err.hidden = true; valid();
    const srvErr = f.querySelector('.alert-error:not([data-err])'); if (srvErr) { srvErr.hidden = true; f.removeAttribute('aria-describedby'); }
    const p = P(), statu = f.statu.value, secim = f.secim.value, ay = parseInt(f.ay.value, 10), zorunlu = statu === 'zorunlu';
    f.indirim.disabled = !zorunlu;
    const fail = (m) => { err.textContent = m; err.hidden = false; mark(m); clear(); };
    let k;
    if (secim === 'tutar') {
      k = num(f.kazanc.value);
      if (k === null) { clear(); return; }
      if (Number.isNaN(k)) return fail('Kazancı yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).');
    } else {
      k = secim === 'tavan' ? p.tavan : p.taban;
    }
    let R = null;
    if (FR) {
      try {
        R = FR.hesapla({ kazanc: k, ay: Number.isFinite(ay) ? ay : 0, statu, indirimli: f.indirim.checked ? 1 : 0, taban: p.taban, tavan: p.tavan,
          myo: p.myo, gss: p.gss, kv: p.kv, indirim_puani: p.indirim, istege: p.istege, istege_gss: p.istegeGss }, params);
      } catch (e) { return fail(e.message); }
      if (R && !ALAN.every((x) => typeof R[x] === 'number')) R = null;
    }
    if (!R) {
      if (!(k > 0) || k > 1e9) return fail('Prime esas kazancı girin (0\'dan büyük olmalı).');
      if (!(ay >= 1 && ay <= 12)) return fail('Ay sayısı 1 ile 12 arasında olmalıdır.');
      const pek = Math.min(Math.max(k, p.taban), p.tavan), indirim = zorunlu && f.indirim.checked;
      const oran = zorunlu ? p.myo + p.gss + p.kv : p.istege;
      const ind = indirim ? r(pek * p.indirim / 100) : 0, toplam = r(pek * oran / 100), aylik = r(toplam - ind);
      R = { pek: r(pek), altinda: k < p.taban ? 1 : 0, ustunde: k > p.tavan ? 1 : 0, oran, toplam, indirim: ind, aylik, yillik: r(aylik * ay),
        myo: r(pek * (zorunlu ? p.myo : p.istege - p.istegeGss) / 100), gss: r(pek * (zorunlu ? p.gss : p.istegeGss) / 100), kv: zorunlu ? r(pek * p.kv / 100) : 0 };
    }
    if (zorunlu) { setR('myo', pct(p.myo)); setR('gss', pct(p.gss)); setR('kv', pct(p.kv)); }
    else { setR('myo', pct(p.istege - p.istegeGss)); setR('gss', pct(p.istegeGss)); setR('kv', pct(0)); }
    setR('oran', pct(R.oran));
    const o = { pek: R.pek, myo: R.myo, gss: R.gss, kv: R.kv, toplam: R.toplam, aylik: R.aylik, aylik2: R.aylik, yillik: R.yillik };
    Object.entries(o).forEach(([key, val]) => set(key, tl(val) + '\u00a0TL'));
    set('indirim', '−' + tl(R.indirim) + '\u00a0TL');
    root.querySelector('[data-o-ay]').textContent = String(ay);
    const altinda = R.altinda !== 0, ustunde = R.ustunde !== 0;
    uyari.hidden = !(altinda || ustunde);
    if (altinda) uyari.textContent = 'Girdiğiniz tutar alt sınırın altında; prim taban kazanç (' + tl(p.taban) + '\u00a0TL) üzerinden hesaplandı.';
    else if (ustunde) uyari.textContent = 'Girdiğiniz tutar üst sınırı aşıyor; prim tavan kazanç (' + tl(p.tavan) + '\u00a0TL) üzerinden hesaplandı.';
  };
  // Hızlı seçim: taban/tavan seçilince tutar alanı doldurulur; tutar yazılınca "Tutar gir" seçilir.
  f.addEventListener('change', (e) => {
    if (e.target.name === 'secim' && e.target.value !== 'tutar') { const p = P(); f.kazanc.value = tl(e.target.value === 'tavan' ? p.tavan : p.taban); }
  });
  f.kazanc.addEventListener('input', () => { f.querySelector('[name=secim][value=tutar]').checked = true; });
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (!f.querySelector('.alert-error:not([data-err])')) calc();
});
