/* BES devlet katkısı istemci hesabı — app/tools/besdevlet/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
 * app/tools/besdevlet/Calculator.php (hesapla, form) ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const C = window.Calc; const root = document.querySelector('[data-besdevlet]'); if (!root || !C) return;
  const J = JSON.parse(document.getElementById('besdevlet-js').textContent);
  const P = J.P, HM = J.HM, AY = J.AYLAR, H = J.H;
  const f = root.querySelector('form');
  const T = (n) => C.tl(n) + ' TL';
  const pct = (n) => '%' + String(Math.round(n * 100) / 100).replace('.', ',');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const aylar = root.querySelector('[data-o-aylar]'), sinirBox = root.querySelector('[data-o-sinir]'), paramBox = root.querySelector('[data-o-param]');
  const BOS_SATIR = '<tr><td colspan="5">Katkı payını girdiğinizde ay ay döküm burada görünür.</td></tr>';

  const paramNot = (p) => {
    const uniq = (a) => [...new Set(a.map(String))];
    return p.yil + ' parametreleri: devlet katkısı oranı ' + uniq(p.oran).map((o) => pct(+o)).join(' / ')
      + ', aylık brüt asgari ücret ' + uniq(p.asgari).map((a) => T(+a)).join(' / ')
      + ', yıllık devlet katkısı üst sınırı ' + T(p.sinir) + '.';
  };

  // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/besdevlet/formul.json); yoksa ya da hata verirse aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('besdevlet') : null;
  const SAYI = ['toplamKatki', 'hesaplanan', 'devlet', 'kesilen', 'sinir', 'kalanSinir', 'devir', 'devirHesaplanan', 'devirYatan'];
  const formulHesap = (katki, ay, sure, p, devir) => {
    if (!FR || !Array.isArray(p.asgari) || !Array.isArray(p.oran) || p.asgari.length !== 12 || p.oran.length !== 12) return null;
    // Doğrulama hatası (Formul.DogrulamaHatasi) olduğu gibi fırlar; formül kusurunda null → yedek hesap.
    const R = FR.hesapla({ katki, ilk_ay: ay, sure, devir, aylar: p.asgari.map((a, i) => ({ asgari: +a, oran: +p.oran[i] })) }, {});
    if (!R || !(R.rows instanceof window.Formul.Plan) || !SAYI.every((k) => typeof R[k] === 'number')
      || !['sinirAyi', 'sinirAylik'].every((k) => R[k] === null || typeof R[k] === 'number')) return null;
    const rows = R.rows.satirlar.map((r) => ({ ay: r.ay, katki: r.katki_payi, oran: r.oran, hesaplanan: r.hesaplanan, yatan: r.yatan, kumulatif: r.kumulatif }));
    if (!rows.every((r) => Object.values(r).every((v) => typeof v === 'number'))) return null;
    return { rows, toplamKatki: R.toplamKatki, hesaplanan: R.hesaplanan, devlet: R.devlet, kesilen: R.kesilen, sinir: R.sinir, kalanSinir: R.kalanSinir,
      sinirAyi: R.sinirAyi, sinirAylik: R.sinirAylik, ay, sure, yil: p.yil, devir: R.devir, devirHesaplanan: R.devirHesaplanan, devirYatan: R.devirYatan };
  };

  // Calculator::hesapla
  const hesapla = (katki, ay, sure, p, devir = 0) => {
    const fs = formulHesap(katki, ay, sure, p, devir);
    if (fs) return fs;
    if (FR && FR.sunucuda) return null; // süre sınırı aşıldı: canlı hesap bırakılır, form sunucuya gider
    if (!Number.isFinite(katki)) throw new Error(H.bicim);
    if (katki <= 0) throw new Error(H.bos);
    if (katki > J.AZAMI) throw new Error(H.azami);
    if (ay < 1 || ay > 12) throw new Error(H.ay);
    if (sure < 1 || ay + sure - 1 > 12) throw new Error(H.sure);
    if (!Number.isFinite(devir) || devir < 0 || devir > J.AZAMI) throw new Error(H.devir);
    // Yönetmelik md. 7/1: devreden katkı payı 1 Ocak'ta ödenmiş sayılır; yıllık sınırı önce o kullanır.
    devir = C.round2(devir);
    const devirHes = C.round2(devir * p.oran[0] / 100), devirYatan = Math.min(devirHes, p.sinir);
    const rows = []; let kum = devirYatan, hes = devirHes, sinirAyi = devirYatan < devirHes ? 1 : null;
    for (let m = ay; m < ay + sure; m++) {
      const o = p.oran[m - 1], h = C.round2(katki * o / 100);
      const kalan = C.round2(p.sinir - kum), yatan = Math.min(h, Math.max(0, kalan));
      if (yatan < h && sinirAyi === null) sinirAyi = m;
      kum = C.round2(kum + yatan); hes = C.round2(hes + h);
      rows.push({ ay: m, katki: C.round2(katki), oran: o, hesaplanan: h, yatan, kumulatif: kum });
    }
    return { rows, toplamKatki: C.round2(katki * sure), hesaplanan: hes, devlet: kum, kesilen: C.round2(hes - kum), sinir: p.sinir,
      kalanSinir: C.round2(p.sinir - kum), sinirAyi, sinirAylik: p.sinirKatki !== null ? C.round2(Math.max(0, p.sinirKatki - devir) / sure) : null, ay, sure, yil: p.yil,
      devir, devirHesaplanan: devirHes, devirYatan };
  };

  // Calculator::form
  const form = (p) => {
    const k = C.num(f.katki.value);
    if (k === null) throw new Error(H.bos);
    if (!Number.isFinite(k) || k < 0) throw new Error(H.bicim);
    const ayS = f.ay.value.trim(), sureS = f.sure.value.trim();
    if (!/^\d{1,2}$/.test(ayS)) throw new Error(H.ay);
    const ay = +ayS;
    let sure;
    if (sureS === '') sure = ay >= 1 && ay <= 12 ? 13 - ay : 0;
    else if (/^\d{1,2}$/.test(sureS)) sure = +sureS;
    else throw new Error(H.sure);
    const dv = C.num(f.devir.value);
    if (dv !== null && (!Number.isFinite(dv) || dv < 0)) throw new Error(H.devir);
    return hesapla(k, ay, sure, p, dv === null ? 0 : dv);
  };

  // Calculator::sinirMesaj (metin birebir aynı)
  const sinirMesaj = (s) => {
    const devir = (s.devir || 0) > 0
      ? ' Önceki yıldan devreden ' + T(s.devir) + ' katkı payı 1 Ocak\'ta ödenmiş sayıldı ve yıllık sınırı önce o kullandı (' + T(s.devirYatan) + ' devlet katkısı).'
      : ' Önceki yıldan devreden katkı payı 1 Ocak\'ta ödenmiş sayılır ve yıllık sınırı önce o kullanır; devreden tutarınız varsa ilgili alana girmezseniz araç onu hesaba katmaz.';
    return s.sinirAyi !== null
      ? 'Yıllık üst sınıra ' + AY[s.sinirAyi - 1] + ' ayında ulaşılıyor; sınırı aşan katkı paylarına karşılık ' + T(s.kesilen)
        + ' devlet katkısı bu yıl yatmaz. Sözleşmeniz sürüyorsa sınırı aşan katkı payları izleyen yılın ilk günü ödenmiş sayılır ve o yılın oranı ve sınırı içinde devlet katkısına konu olur; sözleşme sona ererse devretmez.' + devir
      : 'Yıllık üst sınıra ulaşılmadı; bu yıl için kalan devlet katkısı hakkı ' + T(s.kalanSinir) + '.' + devir;
  };

  const temizle = (p) => {
    root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; });
    out('sinir', T(p.sinir)); out('sinirKatki', p.sinirKatki !== null ? T(p.sinirKatki) : '—');
    aylar.innerHTML = BOS_SATIR; sinirBox.hidden = true; sinirBox.textContent = '';
  };

  const calc = () => {
    // Formül süre sınırını aştıysa tarayıcıda hesap yapılmaz; form sunucuya gönderilir (formul.js).
    if (FR && FR.sunucuda) return;
    const p = P[f.yil.value] || P[Object.keys(P)[0]];
    C.clearErrors(f);
    paramBox.textContent = paramNot(p);
    if (f.katki.value.trim() === '') return temizle(p);
    let s;
    try { s = form(p); } catch (e) { temizle(p); C.markErrors(f, e.alan ? String(e.alan).split(',') : HM, e.message); return; }
    if (!s) return; // formül süre sınırını aştı: sonuç sunucudan gelir
    out('devlet', T(s.devlet)); out('devlet2', T(s.devlet)); out('toplamKatki', T(s.toplamKatki));
    out('donem', AY[s.ay - 1] + '–' + AY[s.ay + s.sure - 2] + ' ' + s.yil + ' (' + s.sure + ' ay)');
    out('hesaplanan', T(s.hesaplanan)); out('sinir', T(s.sinir)); out('kesilen', (s.kesilen > 0 ? '−' : '') + T(s.kesilen));
    out('sinirKatki', p.sinirKatki !== null ? T(p.sinirKatki) : '—'); out('sinirAylik', s.sinirAylik !== null ? T(s.sinirAylik) : '—');
    out('devir', T(s.devir));
    const devirSatir = s.devir > 0 ? '<tr><td>Devreden (1 Ocak)</td><td class="r">' + T(s.devir) + '</td><td class="r">' + pct(p.oran[0])
      + '</td><td class="r">' + T(s.devirYatan) + '</td><td class="r">' + T(s.devirYatan) + '</td></tr>' : '';
    aylar.innerHTML = devirSatir + s.rows.map((r) => '<tr><td>' + esc(AY[r.ay - 1]) + '</td><td class="r">' + T(r.katki) + '</td><td class="r">' + pct(r.oran)
      + '</td><td class="r">' + T(r.yatan) + '</td><td class="r">' + T(r.kumulatif) + '</td></tr>').join('');
    sinirBox.textContent = sinirMesaj(s);
    sinirBox.hidden = false;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.katki.value) calc();
});
