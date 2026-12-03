/* harcirah aracı istemci hesabı — app/tools/harcirah/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   App\Tools\Harcirah\Harcirah::kamu / ::ozel ve tool.php'deki girdi kurallarıyla birebir aynı. Parametreler #harcirah-js bloğundan. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-harcirah]'); if (!root || !window.Calc) return;
  const C = window.Calc, r2 = C.round2, P = JSON.parse(document.getElementById('harcirah-js').textContent).p;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const T = (n) => C.tl(n) + '\u00a0TL';
  const fmt = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 2 });
  const clear = () => root.querySelectorAll('[data-o]:not([data-o="baslik"])').forEach((el) => { el.textContent = '—'; });
  const marks = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  const fail = (m, el) => { clear(); err.textContent = m; err.hidden = false; if (el) { el.setAttribute('aria-invalid', 'true'); el.setAttribute('aria-describedby', 'harcirah-hata-js'); } };
  const NUM = 'Tutar ve gün sayılarını yalnızca rakam ve ondalık için virgülle girin (ör. 1.500,00).';
  class Hata extends Error { constructor(m, el) { super(m); this.el = el; } }
  const sayi = (el) => { const x = C.num(el.value) ?? 0; if (Number.isNaN(x)) throw new Hata(NUM, el); return x; };
  const tam = (el, m) => { const x = sayi(el); if (Math.floor(x) !== x || x < 0 || x > 1000) throw new Hata(m, el); return x; };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulama ve hesap onunla (Harcirah::formul ile aynı girdiler);
  // yoksa/bozuksa aşağıdaki yedek hesap. Doğrulama hatası, formülün "alan" anahtarındaki alanı işaretler.
  const FR = window.Formul ? window.Formul.arac('harcirah') : null;
  const CIKTI = ['gundelik', 'tam_gun', 'az_gun', 'gundelik_tutari', 'konaklama_tutari', 'yol_tutari', 'toplam', 'istisna_gunluk', 'toplam_odenen', 'istisna', 'vergili'];
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try {
      R = FR.hesapla(Object.assign({ grup: 'b5', gundelik: 0, gece: 0, otel: 0, yol: 0, brut: 0, odenen: 0,
        konaklama: P.konaklama.map(([son, oran]) => ({ son, oran })), basamaklar: P.basamaklar.map(([alt, tutar]) => ({ alt, tutar })) }, g));
    } catch (e) { throw new Hata(e.message, e.alan ? f.elements[e.alan] : null); }
    return R && CIKTI.every((k) => typeof R[k] === 'number') && R.donemler instanceof window.Formul.Plan ? R : null;
  };
  const oranAl = (gun) => { for (const [son, oran] of P.konaklama) { if (gun <= son) return oran; } return 0; };
  const kamu = () => {
    const gun = tam(f.gun, 'Görev gün sayısı 1 ile 180 arasında tam sayı olmalıdır.');
    const gece = tam(f.gece, 'Konaklama gecesi 0 ile görev gün sayısı arasında olmalıdır.');
    const otel = sayi(f.otel), yol = sayi(f.yol), g = P.gundelik[f.grup.value] || 0;
    const R = formul({ mod: 'kamu', grup: f.grup.value, gundelik: g, gun, gece, otel, yol });
    if (R) {
      out('gundelik', T(R.gundelik)); out('tamGun', R.tam_gun + ' gün'); out('azGun', R.az_gun + ' gün'); out('gundelikTutar', T(R.gundelik_tutari));
      const dn = R.donemler.satirlar;
      out('donem', dn.length ? dn.map((d) => d.adet + ' gece × en çok ' + C.tl(d.sinir) + '\u00a0TL (%' + fmt(d.oran) + ')').join('; ') : '—');
      out('konaklama', T(R.konaklama_tutari)); out('yol', T(R.yol_tutari)); out('toplam', T(R.toplam)); out('ana', T(R.toplam));
      return;
    }
    if (!(g > 0)) throw new Hata('Kadro ve ek gösterge grubunu seçin.', f.grup);
    if (gun < 1 || gun > 180) throw new Hata('Görev gün sayısı 1 ile 180 arasında tam sayı olmalıdır.', f.gun);
    if (gece < 0 || gece > gun) throw new Hata('Konaklama gecesi 0 ile görev gün sayısı arasında olmalıdır.', f.gece);
    if (otel < 0 || otel > 1e6) throw new Hata('Gecelik konaklama ücreti 0 ile 1.000.000\u00a0TL arasında olmalıdır.', f.otel);
    if (yol < 0 || yol > 1e8) throw new Hata('Yol gideri 0 ile 100.000.000\u00a0TL arasında olmalıdır.', f.yol);
    const tamEsik = P.tamGun ?? 90, azPay = P.azPay ?? 2, azPayda = P.azPayda ?? 3;
    const tamGun = Math.min(gun, tamEsik), azGun = Math.max(0, gun - tamEsik);
    const gundelikTutar = r2(g * tamGun + g * azPay / azPayda * azGun);
    let kon = 0; const don = new Map();
    for (let i = 1; i <= gece; i++) {
      const oran = oranAl(i), sinir = r2((i > tamEsik ? g * azPay / azPayda : g) * oran / 100), od = Math.min(otel, sinir);
      kon += od;
      const d = don.get(oran) || { oran, sinir, gece: 0 }; d.gece++; don.set(oran, d);
    }
    kon = r2(kon);
    const toplam = r2(gundelikTutar + kon + r2(yol));
    out('gundelik', T(g)); out('tamGun', tamGun + ' gün'); out('azGun', azGun + ' gün'); out('gundelikTutar', T(gundelikTutar));
    out('donem', don.size ? [...don.values()].map((d) => d.gece + ' gece × en çok ' + C.tl(d.sinir) + '\u00a0TL (%' + fmt(d.oran) + ')').join('; ') : '—');
    out('konaklama', T(kon)); out('yol', T(r2(yol))); out('toplam', T(toplam)); out('ana', T(toplam));
  };
  const ozel = () => {
    const gun = tam(f.gun, 'Gündelik ödenen gün sayısı 1 ile 366 arasında tam sayı olmalıdır.');
    const brut = sayi(f.brut), odenen = sayi(f.odenen);
    const R = formul({ mod: 'ozel', gun, brut, odenen });
    if (R) {
      out('istisnaGunluk', T(R.istisna_gunluk)); out('toplamOdenen', T(R.toplam_odenen)); out('istisna', T(R.istisna)); out('vergili', T(R.vergili)); out('ana', T(R.istisna));
      return;
    }
    if (!(brut > 0) || brut > 1e8) throw new Hata('Çalışanın brüt aylık ücretini girin (0\'dan büyük olmalı).', f.brut);
    if (!(odenen > 0) || odenen > 1e6) throw new Hata('İşverenin ödediği günlük gündeliği girin (0\'dan büyük olmalı).', f.odenen);
    if (gun < 1 || gun > 366) throw new Hata('Gündelik ödenen gün sayısı 1 ile 366 arasında tam sayı olmalıdır.', f.gun);
    const bas = [...P.basamaklar].sort((a, b) => b[0] - a[0]);
    let ist = bas.length ? bas[bas.length - 1][1] : 0;
    for (const [alt, tutar] of bas) { if (brut >= alt) { ist = tutar; break; } }
    const gIst = Math.min(odenen, ist), istisna = r2(gIst * gun);
    out('istisnaGunluk', T(ist)); out('toplamOdenen', T(r2(odenen * gun))); out('istisna', T(istisna)); out('vergili', T(r2((odenen - gIst) * gun))); out('ana', T(istisna));
  };
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül tarayıcıda süre sınırını aştı: hesap sunucuda (form gönderilir)
    const mod = f.mod.value;
    root.querySelector('[data-mod="kamu"]').hidden = mod !== 'kamu';
    root.querySelector('[data-mod="ozel"]').hidden = mod !== 'ozel';
    root.querySelectorAll('[data-sonuc]').forEach((t) => { t.hidden = t.dataset.sonuc !== mod; if (t.hidden) t.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; }); });
    out('baslik', mod === 'kamu' ? 'Toplam geçici görev yolluğu' : 'Vergiden istisna gündelik toplamı');
    err.hidden = true; marks();
    const ssr = f.querySelector('[data-err-ssr]'); if (ssr) ssr.hidden = true;
    if (!f.gun.value.trim()) { clear(); return; }
    try { (mod === 'kamu' ? kamu : ozel)(); } catch (e) { if (e instanceof Hata) fail(e.message, e.el); else throw e; }
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
