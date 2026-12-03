/* borclanma aracı istemci hesabı — app/tools/borclanma/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // Calculator.php ile birebir aynı hesap (app/tools/borclanma/Calculator.php).
  const root = document.querySelector('[data-borclanma]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki yedek hesap çalışır.
  const FR = window.Formul ? window.Formul.arac('borclanma') : null;
  // Yayındaki formül yurt dışı / md. 41 türleri kipinden önceki sürümse yeni türler yedek hesapla, doğum/askerlik eski formülle (Calculator::formulKipli ile aynı)
  const KIPLI = (() => { try { return JSON.parse(document.getElementById('formul-tanim').textContent).tanim.ciktilar.some((c) => c.ad === 'odemeSuresiAy'); } catch (_) { return false; } })();
  const ALAN = ['toplamGun', 'gunlukKazanc', 'gunlukPrim', 'toplam', 'asgariToplam', 'azamiToplam', 'aylikPrim', 'yil', 'kazancAralikDisi', 'odemeSuresiAy'];
  // Türe göre gün metinleri, gün sınırları (Calculator::GUN_SINIRI) ve ödeme süreleri (Calculator::odemeSuresi)
  const J = JSON.parse(document.getElementById('borclanma-js').textContent);
  const GUN_MESAJ = Object.values(J.sinir).map((x) => x[1]);
  // Formülde karşılığı olmayan alan işaretleri (mesaj öneki → alan)
  const ALANI = (m) => (m.startsWith('Doğum sayısı') ? f.dogum : GUN_MESAJ.includes(m) ? f.gun : m.startsWith('Prim oranı') ? f.oran
    : m.startsWith('Borçlanma türünü') ? f.tur : null);
  const alt = parseFloat(root.dataset.alt), ust = parseFloat(root.dataset.ust);
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const oranD = parseFloat(root.dataset.oranDogum), oranA = parseFloat(root.dataset.oranAskerlik), oranY = parseFloat(root.dataset.oranYurtdisi), oranG = parseFloat(root.dataset.oranGss);
  // Calculator::varsayilanOran ile aynı: doğum, yurt dışı, kısmi süreli + GSS, diğerleri (md. 41 genel oranı)
  const varsayilan = (tur) => (tur === 'dogum' ? oranD : tur === 'yurtdisi' ? oranY : tur === 'kismi' && f.gss.checked ? oranG : oranA);
  const clear = () => { root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; }); };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #borclanma-hata-js).
  const strip = (el) => (el.getAttribute('aria-describedby') || '').split(' ').filter((x) => x && !x.startsWith('borclanma-hata'));
  const inv = (el) => { if (Array.isArray(el)) return el.forEach((y) => inv(y)); if (!el || !el.setAttribute) return; el.setAttribute('aria-invalid', 'true'); el.setAttribute('aria-describedby', ['borclanma-hata-js'].concat(strip(el)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((el) => { el.removeAttribute('aria-invalid'); const d = strip(el); d.length ? el.setAttribute('aria-describedby', d.join(' ')) : el.removeAttribute('aria-describedby'); });
  const fail = (m, el) => { err.textContent = m; err.hidden = false; inv(el); clear(); };
  const sync = () => {
    const tur = f.tur.value, dogum = tur === 'dogum', m = J.gun[tur] || J.gun.dogum;
    root.querySelector('[data-dogum-only]').hidden = !dogum;
    root.querySelector('[data-kismi-only]').hidden = tur !== 'kismi';
    root.querySelector('[data-yurtdisi-not]').hidden = tur !== 'yurtdisi';
    root.querySelector('[data-gun-label]').textContent = m[0];
    root.querySelector('[data-gun-help]').textContent = m[1];
    f.kazanc.disabled = f.ktip.value !== 'ozel';
    if (f.ktip.value === 'ozel') f.kazanc.setAttribute('aria-required', 'true'); else f.kazanc.removeAttribute('aria-required');
  };
  const calc = () => {
    sync(); err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ valid();
    const tur = f.tur.value, g = f.gun.value.trim();
    if (!g) return clear();
    // Calculator::formdan() ile aynı doğrulama sırası.
    if (!J.sinir[tur]) return fail('Borçlanma türünü listeden seçin.', f.tur);
    if (tur === 'dogum' && !/^[1-3]$/.test(f.dogum.value)) return fail('Doğum sayısı 1 ile 3 arasında olmalıdır.', f.dogum);
    if (!/^\d{1,5}$/.test(g)) return fail('Gün sayısını tam sayı olarak girin (ör. 720).', f.gun);
    const gun = parseInt(g, 10), n = tur === 'dogum' ? parseInt(f.dogum.value, 10) : 1;
    const os = f.oran.value.trim(), oran = os === '' ? varsayilan(tur) : C.num(os);
    if (f.ktip.value !== 'asgari' && f.ktip.value !== 'ozel') return fail('Günlük kazanç seçeneğini belirtin (alt sınır veya kendim belirleyeyim).', f.querySelector('[aria-labelledby="borclanma-ktip-lbl"]'));
    const kazanc = f.ktip.value === 'ozel' ? C.num(f.kazanc.value) : alt;
    if (kazanc === null) return fail('"Kendim belirleyeyim" seçiliyken günlük kazancı girin.', f.kazanc);
    if (Number.isNaN(oran) || Number.isNaN(kazanc)) return fail('Günlük kazanç ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 2.500,00).', [Number.isNaN(kazanc) && f.kazanc, Number.isNaN(oran) && f.oran].filter(Boolean));
    const kazancHata = () => fail('Günlük kazanç ' + C.tl(alt) + '\u00a0TL ile ' + C.tl(ust) + '\u00a0TL arasında olmalıdır.', f.kazanc);
    let R = null;
    if (FR && (KIPLI || tur === 'dogum' || tur === 'askerlik')) {
      try {
        R = FR.hesapla({ tur, dogum_sayisi: n, gun, gunluk_kazanc: kazanc, prim_orani: oran, kazanc_alt_siniri: alt, kazanc_ust_siniri: ust }, {});
      } catch (x) { return fail(x.message, ALANI(x.message)); }
      if (R && !KIPLI) R = Object.assign({}, R, { odemeSuresiAy: tur === 'yurtdisi' ? J.odeme.yurtdisi : J.odeme.genel });
      if (R && !ALAN.every((k) => typeof R[k] === 'number')) R = null;
      if (R && R.kazancAralikDisi !== 0) return kazancHata();
    }
    if (R) {
      ['gunlukKazanc', 'gunlukPrim', 'toplam', 'asgariToplam', 'azamiToplam', 'aylikPrim'].forEach((k) => out(k, C.tl(R[k]) + '\u00a0TL'));
      out('toplam2', C.tl(R.toplam) + '\u00a0TL'); out('toplamGun', C.tl(R.toplamGun, 0) + ' gün'); out('oran', '%' + String(oran).replace('.', ','));
      out('odemeSuresiAy', R.odemeSuresiAy + ' ay');
      return;
    }
    let toplamGun;
    if (tur === 'dogum') {
      if (!(n >= 1 && n <= 3)) return fail('Doğum sayısı 1 ile 3 arasında olmalıdır.', f.dogum);
      if (!(gun >= 1 && gun <= 720)) return fail('Her doğum için borçlanılacak gün 1 ile 720 arasında olmalıdır.', f.gun);
      toplamGun = n * gun;
    } else {
      const [azami, mesaj] = J.sinir[tur];
      if (!(gun >= 1 && gun <= azami)) return fail(mesaj, f.gun);
      toplamGun = gun;
    }
    if (!(oran > 0 && oran <= 100)) return fail('Prim oranı 0 ile 100 arasında olmalıdır.', f.oran);
    if (kazanc < alt - 0.005 || kazanc > ust + 0.005) return kazancHata();
    const r = {
      gunlukKazanc: C.round2(kazanc), gunlukPrim: C.round2(kazanc * oran / 100), toplam: C.round2(toplamGun * kazanc * oran / 100),
      asgariToplam: C.round2(toplamGun * alt * oran / 100), azamiToplam: C.round2(toplamGun * ust * oran / 100), aylikPrim: C.round2(30 * kazanc * oran / 100),
    };
    Object.entries(r).forEach(([k, v]) => out(k, C.tl(v) + '\u00a0TL'));
    out('toplam2', C.tl(r.toplam) + '\u00a0TL'); out('toplamGun', C.tl(toplamGun, 0) + ' gün'); out('oran', '%' + String(oran).replace('.', ','));
    out('odemeSuresiAy', (tur === 'yurtdisi' ? J.odeme.yurtdisi : J.odeme.genel) + ' ay');
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); f.kazanc.disabled = false; const q = new URLSearchParams(new FormData(f)); sync();  });
  sync(); if (f.gun.value) calc();
});
