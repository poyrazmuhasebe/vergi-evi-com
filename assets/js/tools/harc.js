/* Harç Hesaplama — app/tools/harc/Calculator.php ile birebir aynı hesap (calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-harc]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('harc-js').textContent); } catch (_) { J = {}; }
  const P = J.P, SURELER = J.SURELER || {}, KIMLIK = J.KIMLIK || {}, SINIF = J.SINIF || {};
  if (!P) return;
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const money = (n) => C.tl(n) + '\u00a0TL';
  const userErr = (m) => { const e = new Error(m); e.user = true; return e; };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulama ve tutarlar onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('harc') : null;
  // Yayındaki formül IMEI / yurt dışı çıkış kipinden önceki sürümse bu belgeler yedek hesapla (Calculator::formulKipli ile aynı)
  const KIPLI = (() => { try { return JSON.parse(document.getElementById('formul-tanim').textContent).tanim.girdiler.some((g) => g.ad === 'yurtdisi_cikis'); } catch (_) { return false; } })();
  const formulle = (g) => {
    if (!FR || !Number.isInteger(g.adet) || ((g.belge === 'imei' || g.belge === 'yurtdisi') && !KIPLI)) return null;
    const s = (v) => (v === undefined || v === null ? '' : String(v));
    let r;
    try {
      r = FR.hesapla({ belge: s(g.belge), sure: s(g.sure), muaf: g.muaf ? 1 : 0, islem: s(g.islem), sinif: s(g.sinif), neden: s(g.neden), adet: g.adet,
        pasaport_6ay: P.pasaport['6ay'], pasaport_1yil: P.pasaport['1yil'], pasaport_2yil: P.pasaport['2yil'], pasaport_3yil: P.pasaport['3yil'],
        pasaport_3yilfazla: P.pasaport['3yilfazla'], defter: P.defter, surucu_A: P.surucu.A, surucu_B: P.surucu.B, surucu_diger: P.surucu.diger,
        kart: P.kart, vakif_bedeli: P.vakif, kimlik_degistirme: P.kimlik.degistirme, kimlik_kayip: P.kimlik.kayip, imei: P.imei, yurtdisi_cikis: P.yurtdisi }, C.params);
    } catch (e) { throw userErr(e.message); }
    return r && ['harc', 'degerli', 'vakif', 'toplam'].every((k) => typeof r[k] === 'number') ? r : null;
  };

  const hesapla = (g) => {
    const F = formulle(g);
    const adet = g.adet;
    if (!Number.isInteger(adet) || adet < 1 || adet > 20) throw userErr('Kişi / belge sayısı 1 ile 20 arasında olmalı.');
    let harc, degerli, vakif, aciklama;
    if (g.belge === 'pasaport') {
      harc = g.muaf ? 0 : P.pasaport[g.sure]; degerli = P.defter; vakif = 0;
      aciklama = 'Umuma mahsus pasaport, ' + SURELER[g.sure] + (g.muaf ? ', harçtan muaf' : '');
    } else if (g.belge === 'surucu') {
      harc = g.islem === 'ilk' ? P.surucu[g.sinif] : 0; degerli = P.kart; vakif = P.vakif;
      aciklama = g.islem === 'ilk' ? 'Sürücü belgesi, ' + (SINIF[g.sinif] || g.sinif) : 'Yeni tip sürücü belgesinin yenilenmesi';
    } else if (g.belge === 'imei') {
      harc = P.imei; degerli = 0; vakif = 0;
      aciklama = 'Yurt dışından getirilen cep telefonu kayıt (kullanım izni) harcı, cihaz başına';
    } else if (g.belge === 'yurtdisi') {
      harc = g.muaf ? 0 : P.yurtdisi; degerli = 0; vakif = 0;
      aciklama = 'Yurt dışı çıkış harcı, kişi başına' + (g.muaf ? ', harçtan muaf' : '');
    } else {
      harc = 0; degerli = P.kimlik[g.neden]; vakif = 0;
      aciklama = 'T.C. kimlik kartı, ' + KIMLIK[g.neden];
    }
    if (F) return { harc: F.harc, degerli: F.degerli, vakif: F.vakif, toplam: F.toplam, aciklama };
    const birim = C.round2(harc + degerli + vakif);
    return { harc: C.round2(harc * adet), degerli: C.round2(degerli * adet), vakif: C.round2(vakif * adet), toplam: C.round2(birim * adet), aciklama };
  };
  const radio = (n) => f.querySelector('input[name="' + n + '"]:checked')?.value;
  const calc = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.adet.removeAttribute('aria-invalid'); f.adet.removeAttribute('aria-describedby');
    const belge = radio('belge') || 'pasaport';
    root.querySelectorAll('[data-grup]').forEach((el) => { el.hidden = el.dataset.grup !== belge; });
    root.querySelector('[data-sinif]').hidden = f.islem.value !== 'ilk';
    const a = f.adet.value.trim();
    try {
      const r = hesapla({ belge, sure: f.sure.value, muaf: belge === 'yurtdisi' ? f.cmuaf.checked : f.muaf.checked, islem: f.islem.value, sinif: f.sinif.value, neden: f.neden.value,
        adet: a === '' ? 1 : (/^\d{1,3}$/.test(a) ? parseInt(a, 10) : 0) });
      ['harc', 'degerli', 'vakif', 'toplam'].forEach((k) => out(k, money(r[k])));
      out('toplam2', money(r.toplam)); out('aciklama', r.aciklama);
      out('dayanak', belge === 'imei' ? 'Dayanak: 492 s. Harçlar Kanunu (8) s. tarife VIII/1.' : belge === 'yurtdisi' ? 'Dayanak: 5597 s. Kanun md. 1 (harç tarifesi değil, ayrı kanun).' : '');
    } catch (e) {
      if (!e.user) throw e;
      ['harc', 'degerli', 'vakif', 'toplam', 'toplam2'].forEach((k) => out(k, '—')); out('aciklama', '');
      err.textContent = e.message; err.hidden = false;
      f.adet.setAttribute('aria-invalid', 'true'); f.adet.setAttribute('aria-describedby', 'harc-hesap-hata-js');
    }
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
