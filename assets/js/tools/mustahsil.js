/* mustahsil aracı istemci hesabı — app/tools/mustahsil/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/mustahsil/Calculator.php ile birebir aynı hesap ve hata metinleri. Stopaj kuralı gider pusulası aracıyla aynıdır
   (stopaj = brüt × oran, kuruşa yuvarlanır); oranlar ve türler #mustahsil-js JSON bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-mustahsil]'); if (!root || !window.Calc) return;
  const J = JSON.parse(document.getElementById('mustahsil-js').textContent);
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const HM = J.HM, OR = J.oranlar, TR = J.turler, SGK = J.sgk, AZB = J.azamiBorsa;
  const E = {
    bicim: 'Tutarları ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 100.000,00).',
    tur: 'Ürün veya hizmet türünü seçin.',
    yon: 'Hesap yönü brüt veya net tutar olmalıdır.',
    tutar: 'Tutarı girin (0\'dan büyük olmalı).',
    borc: 'SGK prim borcu 0\'dan büyük olmalıdır; borç tutarını bilmiyorsanız alanı boş bırakın.',
    borsa: 'Borsa tescil ücreti binde 0 ile binde 50 arasında olmalıdır.',
    odeyen: 'Borsa tescil ücretini kimin ödeyeceğini seçin.',
    toplam: 'Kesinti oranlarının toplamı %100\'ün altında olmalıdır.',
  };
  const rk = (x) => Math.floor(x + 0.5 + 1e-6);
  const has = (o, k) => Object.prototype.hasOwnProperty.call(o, k);
  const fmt = (n) => { const s = C.tl(n, 2); return s.includes(',') ? s.replace(/0+$/, '').replace(/,$/, '') : s; };
  const set = (sel, t) => { const el = root.querySelector(sel); if (el) el.textContent = t; };
  const radio = (n) => { const x = f.querySelector('[name="' + n + '"]:checked'); return x ? x.value : ''; };

  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('mustahsil-hata'));
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['mustahsil-hata-js'].concat(strip(x)).join(' ')); };
  const clearInv = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => { const x = f.elements[n]; return x instanceof RadioNodeList ? (x[0] && (x[0].closest('[role="radiogroup"]') || x[0])) : x; };
  const bozuk = (n) => { const v = C.num(f.elements[n].value); return v !== null && Number.isNaN(v); };
  const mark = (m) => {
    const k = Object.keys(HM).find((p) => m.startsWith(p)); if (!k) return;
    HM[k].filter((n) => k !== 'Tutarları ve oranları' || bozuk(n)).forEach((n) => inv(fld(n)));
  };

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulama ve hesap onunla (Calculator::hesapla ile aynı girdiler);
  // yoksa/bozuksa aşağıdaki yedek hesap. Doğrulama hatası (DogrulamaHatasi) çağırana gider ve ileti olarak gösterilir.
  const FR = window.Formul ? window.Formul.arac('mustahsil') : null;
  const CIKTI = ['brut', 'stopaj', 'sgk', 'sgk_sinirli', 'borsa', 'net', 'alici_maliyet', 'odenecek_sgk'];
  const formul = (tur, yon, tutar, sgkOran, borc, binde, odeyen) => {
    if (!FR || ![tutar, sgkOran, binde].every(Number.isFinite) || (borc !== null && !Number.isFinite(borc))) return null;
    const R = FR.hesapla({ tur, oran: has(OR, tur) ? OR[tur] : -1, oran_var: has(OR, tur) ? 1 : 0, yon, tutar, sgk_orani: sgkOran,
      borc_var: borc !== null ? 1 : 0, borc: borc !== null ? borc : 0, borsa_binde: binde, odeyen });
    if (!R || !CIKTI.every((k) => typeof R[k] === 'number')) return null;
    return { oran: OR[tur], dayanak: TR[tur][1], brut: R.brut, stopaj: R.stopaj, sgk: R.sgk, sgkSinirli: R.sgk_sinirli === 1, borsa: R.borsa, net: R.net, aliciMaliyet: R.alici_maliyet, odenecekSgk: R.odenecek_sgk };
  };
  const hesapla = (tur, yon, tutar, sgkOran, borc, binde, odeyen) => {
    const FS = formul(tur, yon, tutar, sgkOran, borc, binde, odeyen);
    if (FS) return FS;
    if (!has(TR, tur) || !has(OR, tur)) throw new Error(E.tur);
    if (yon !== 'brut' && yon !== 'net') throw new Error(E.yon);
    if (!Number.isFinite(tutar) || tutar <= 0 || tutar > 1e11) throw new Error(E.tutar);
    if (borc !== null && (!Number.isFinite(borc) || borc <= 0 || borc > 1e11)) throw new Error(E.borc);
    if (!Number.isFinite(binde) || binde < 0 || binde > AZB) throw new Error(E.borsa);
    if (odeyen !== 'satici' && odeyen !== 'alici') throw new Error(E.odeyen);
    const s = OR[tur] / 100, k = sgkOran / 100, b = binde / 1000, bs = odeyen === 'satici' ? b : 0;
    if (s + k + bs >= 1) throw new Error(E.toplam);
    const borcK = borc !== null ? rk(borc * 100) : null;
    const parca = (brut) => {
      const stopaj = rk(rk(brut * s) / 100 * 100); // gider pusulası: stopaj = brüt × s (kuruş)
      const sgkHam = rk(brut * k), sgk = borcK !== null ? Math.min(sgkHam, borcK) : sgkHam;
      const borsa = rk(brut * b), net = brut - stopaj - sgk - (odeyen === 'satici' ? borsa : 0);
      return [stopaj, sgk, borsa, net, sgk < sgkHam];
    };
    const x = rk(tutar * 100);
    let brut;
    if (yon === 'brut') brut = x;
    else {
      brut = rk(x / (1 - s - k - bs));
      if (borcK !== null && brut * k > borcK) brut = rk((x + borcK) / (1 - s - bs));
      let en = null;
      for (let d = -3; d <= 3; d++) { if (brut + d > 0 && parca(brut + d)[3] === x) { en = brut + d; break; } }
      if (en !== null) brut = en;
    }
    const [stopaj, sgk, borsa, net, sinirli] = parca(brut);
    return { oran: OR[tur], brut: brut / 100, stopaj: stopaj / 100, sgk: sgk / 100, sgkSinirli: sinirli, borsa: borsa / 100, net: net / 100, aliciMaliyet: (brut + (odeyen === 'alici' ? borsa : 0)) / 100, dayanak: TR[tur][1] };
  };

  const calc = () => {
    if (FR && FR.sunucuda) return; // formül tarayıcıda süre sınırını aştı: hesap sunucuda (form gönderilir)
    const tur = f.tur.value, yon = radio('yon'), odeyen = radio('odeyen'), sgkVar = f.sgk.checked;
    root.querySelector('[data-borc-alan]').hidden = !sgkVar;
    set('[data-o-ana-etiket]', yon === 'net' ? 'Makbuz brüt tutarı' : 'Çiftçiye ödenecek net tutar');
    set('[data-o-dayanak]', has(TR, tur) ? TR[tur][1] : '—');
    set('[data-o-oran]', has(OR, tur) ? '%' + fmt(OR[tur]) : '—');
    set('[data-o-sgk-oran]', '%' + fmt(sgkVar ? SGK : 0));
    set('[data-o-borsa-kim]', odeyen === 'alici' ? 'alıcı öder' : 'çiftçiden kesilir');
    const bv = C.num(f.borsa.value);
    set('[data-o-borsa-oran]', '‰' + (bv !== null && Number.isFinite(bv) ? fmt(bv) : '0'));
    set('[data-o-sgk-not]', '');
    err.hidden = true; clearInv();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    const temizle = () => { ['ana', 'brut', 'stopaj', 'sgk', 'borsa', 'net', 'aliciMaliyet'].forEach((k) => set('[data-o="' + k + '"]', '—')); };
    const fail = (m) => { err.textContent = m; err.hidden = false; mark(m); temizle(); };
    const t = C.num(f.tutar.value);
    if (t === null) return temizle();
    let r;
    try {
      const borc = sgkVar ? C.num(f.borc.value) : null;
      const binde = bv === null ? 0 : bv;
      if ([t, borc, binde].some((x) => x !== null && Number.isNaN(x))) throw new Error(E.bicim);
      r = hesapla(tur, yon, t, sgkVar ? SGK : 0, borc, binde, odeyen);
    } catch (e) { return fail(e.message); }
    const tlx = (n) => C.tl(n) + '\u00a0TL';
    set('[data-o="ana"]', tlx(yon === 'net' ? r.brut : r.net));
    ['brut', 'stopaj', 'sgk', 'borsa', 'net', 'aliciMaliyet'].forEach((k) => set('[data-o="' + k + '"]', tlx(r[k])));
    set('[data-o-sgk-not]', r.sgkSinirli ? ' – borçla sınırlı' : '');
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
