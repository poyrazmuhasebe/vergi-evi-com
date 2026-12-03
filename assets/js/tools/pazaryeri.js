/* Pazaryeri Komisyon ve E-ticaret Kâr — app/tools/pazaryeri/Calculator.php ile birebir aynı girdi eşlemesi ve hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-pazaryeri]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), notlar = root.querySelector('[data-notlar]');
  const money = (n) => (n === null ? '—' : C.tl(n) + ' TL'), yuzde = (n) => (n === null ? '—' : '%' + C.tl(n));
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const SATICILAR = ['gercek', 'basit', 'muaf'];
  const CIKTI = ['satis_fiyati', 'satis_matrahi', 'satis_kdv_tutari', 'komisyon_tutari', 'komisyon_kdv', 'alis_haric', 'alis_kdv_tutari', 'kargo_kdv',
    'hizmet_kdv', 'diger_kdv_tutari', 'odenecek_kdv', 'stopaj', 'toplam_gider', 'kar', 'kar_marji', 'maliyet_uzeri', 'hesaba_gecen'];
  const BOS = ['kar_marji', 'maliyet_uzeri'];
  const zorunlu = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const istege = (x) => (x === null ? 0 : zorunlu(x));
  const oran = (v, liste) => { const x = C.num(v); return x !== null && Number.isFinite(x) && liste.includes(x) ? x : -1; };
  const r2 = C.round2;

  // Calculator::girdi
  const girdi = () => {
    const satis = C.kdvOranlari(), gider = [0, ...satis];
    return {
      kip: radio('kip') === 'fiyat' ? 'fiyat' : 'kar', satici: SATICILAR.includes(f.satici.value) ? f.satici.value : 'gercek',
      satis: zorunlu(C.num(f.satis.value)), hedef_tur: radio('hedef_tur') === 'marj' ? 'marj' : 'tutar', hedef: zorunlu(C.num(f.hedef.value)),
      satis_kdv: oran(f.satis_kdv.value, satis), alis: zorunlu(C.num(f.alis.value)), alis_kdv_durumu: radio('alis_kdv_durumu') === 'dahil' ? 'dahil' : 'haric',
      alis_kdv: oran(f.alis_kdv.value, gider), komisyon: zorunlu(C.num(f.komisyon.value)), komisyon_baz: f.komisyon_baz.value === 'haric' ? 'haric' : 'dahil',
      kargo: istege(C.num(f.kargo.value)), hizmet: istege(C.num(f.hizmet.value)), diger: istege(C.num(f.diger.value)), diger_kdv: oran(f.diger_kdv.value, gider),
    };
  };
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };

  // Calculator::kod (yedek hesap)
  const kod = (g) => {
    const fiyatKipi = g.kip === 'fiyat', marj = g.hedef_tur === 'marj';
    if (!(fiyatKipi || (g.satis > 0 && g.satis <= 1e13))) hata('Satış fiyatını girin (KDV dahil, 0\'dan büyük).', 'satis');
    if (!(g.satici === 'muaf' || g.satis_kdv >= 0)) hata('Satış KDV oranını listeden seçin.', 'satis_kdv');
    if (!(g.alis >= 0 && g.alis <= 1e13)) hata('Ürün alış maliyetini girin (0 veya daha büyük).', 'alis');
    if (!(g.alis_kdv >= 0)) hata('Alış KDV oranını listeden seçin.', 'alis_kdv');
    if (!(g.komisyon >= 0 && g.komisyon < 100)) hata('Komisyon oranını girin; %0 ile %100 arasında olmalı.', 'komisyon');
    if (!(g.kargo >= 0 && g.kargo <= 1e13 && g.hizmet >= 0 && g.hizmet <= 1e13 && g.diger >= 0 && g.diger <= 1e13)) hata('Kargo, hizmet bedeli ve diğer giderler 0 veya daha büyük olmalı.', 'kargo');
    if (!(g.diger_kdv >= 0)) hata('Diğer gider KDV oranını listeden seçin.', 'diger_kdv');
    if (!(!fiyatKipi || marj || (g.hedef >= 0 && g.hedef <= 1e13))) hata('Hedef kârı TL olarak girin (0 veya daha büyük).', 'hedef');
    if (!(!fiyatKipi || !marj || (g.hedef >= 0 && g.hedef < 100))) hata('Hedef kâr marjı %0 ile %100 arasında olmalı.', 'hedef');
    const kdvli = g.satici !== 'muaf', gk = C.f('kdv_genel'), rs = kdvli ? g.satis_kdv : 0;
    const alis_haric = g.alis_kdv_durumu === 'dahil' ? r2(g.alis / (1 + g.alis_kdv / 100)) : g.alis;
    const alis_kdv_tutari = g.alis_kdv_durumu === 'dahil' ? r2(g.alis - alis_haric) : r2(g.alis * g.alis_kdv / 100);
    const kargo_kdv = r2(g.kargo * gk / 100), hizmet_kdv = r2(g.hizmet * gk / 100), diger_kdv_tutari = r2(g.diger * g.diger_kdv / 100);
    const sabit = kdvli ? alis_haric + g.kargo + g.hizmet + g.diger
      : alis_haric + alis_kdv_tutari + g.kargo + kargo_kdv + g.hizmet + hizmet_kdv + g.diger + diger_kdv_tutari;
    const k = 1 / (1 + rs / 100);
    const komKat = g.komisyon / 100 * (g.komisyon_baz === 'haric' && kdvli ? k : 1) * (kdvli ? 1 : 1 + gk / 100);
    const payda = marj ? k * (1 - g.hedef / 100) - komKat : k - komKat;
    if (!(!fiyatKipi || payda > 0)) hata('Bu komisyon ve hedefle satış fiyatı bulunamaz: komisyon ile hedef marj fiyatın tamamını aşıyor.', 'komisyon');
    const satis_fiyati = fiyatKipi ? r2((marj ? sabit : sabit + g.hedef) / payda) : g.satis;
    if (!(satis_fiyati > 0 && satis_fiyati <= 1e13)) hata('Satış fiyatı hesaplanamadı; hedef kâr, gider ve komisyon değerlerini kontrol edin.', 'hedef');
    const satis_matrahi = kdvli ? r2(satis_fiyati / (1 + rs / 100)) : satis_fiyati, satis_kdv_tutari = r2(satis_fiyati - satis_matrahi);
    const komisyon_tutari = r2((g.komisyon_baz === 'haric' && kdvli ? satis_matrahi : satis_fiyati) * g.komisyon / 100), komisyon_kdv = r2(komisyon_tutari * gk / 100);
    const odenecek_kdv = kdvli ? r2(satis_kdv_tutari - alis_kdv_tutari - komisyon_kdv - kargo_kdv - hizmet_kdv - diger_kdv_tutari) : 0;
    const stopaj = g.satici === 'gercek' ? r2(satis_matrahi * C.f('eticaret_stopaj_orani') / 100) : 0;
    const toplam_gider = kdvli ? r2(sabit + komisyon_tutari) : r2(sabit + komisyon_tutari + komisyon_kdv), kar = r2(satis_matrahi - toplam_gider);
    const taban = kdvli ? alis_haric : r2(alis_haric + alis_kdv_tutari);
    return { satis_fiyati, satis_matrahi, satis_kdv_tutari, komisyon_tutari, komisyon_kdv, alis_haric, alis_kdv_tutari, kargo_kdv, hizmet_kdv, diger_kdv_tutari,
      odenecek_kdv, stopaj, toplam_gider, kar, kar_marji: satis_matrahi > 0 ? kar / satis_matrahi * 100 : null,
      maliyet_uzeri: taban > 0 ? kar / taban * 100 : null,
      hesaba_gecen: r2(satis_fiyati - komisyon_tutari - komisyon_kdv - g.kargo - kargo_kdv - g.hizmet - hizmet_kdv - stopaj) };
  };

  const FR = window.Formul ? window.Formul.arac('pazaryeri') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'satis').split(',')[0]; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number' || (R[k] === null && BOS.includes(k))) ? R : null;
  };

  // Calculator::notlar
  const notMetin = (g, r) => {
    const n = [];
    n.push(g.satici === 'gercek' ? 'E-ticaret stopajı (' + C.tl(r.stopaj) + ' TL) gider değildir; geçici vergi ve yıllık beyannamede hesaplanan vergiden mahsup edilir.'
      : 'Basit usul, esnaf muafiyeti ve 20/B kapsamındaki satıcılardan e-ticaret stopajı kesilmez.');
    if (g.satici === 'muaf') n.push('Esnaf muafiyetindeki satıcı KDV mükellefi değildir: satış KDV\'siz değerlendirilir, ödenen KDV\'ler maliyete eklenir.');
    else if (r.odenecek_kdv < 0) n.push('Yüklenilen KDV satış KDV\'sini aşıyor; fark devreden KDV olarak sonraki dönemlere aktarılır.');
    if (g.kip === 'fiyat') n.push('Satış fiyatı kuruşa yuvarlandığı için hesaplanan kâr hedeften birkaç kuruş farklı olabilir.');
    return n;
  };

  const goster = (g) => {
    root.querySelectorAll('[data-only]').forEach((el) => { el.hidden = el.dataset.only !== g.kip; });
    root.querySelectorAll('[data-kdvli]').forEach((el) => { el.hidden = g.satici === 'muaf'; });
    out('hedefEk', g.hedef_tur === 'marj' ? '%' : 'TL');
    out('anaEtiket', g.kip === 'fiyat' ? 'Satış fiyatı (KDV dahil)' : 'Birim kâr');
  };

  const calc = () => {
    const g = girdi();
    goster(g);
    C.clearErrors(f);
    CIKTI.concat(['ana', 'gider_kdv']).forEach((k) => out(k, '—'));
    notlar.replaceChildren();
    if ((g.kip === 'fiyat' ? f.hedef : f.satis).value.trim() === '') return;
    let r;
    try { r = formul(g) || kod(g); } catch (e) { C.markErrors(f, e.alan, e.message); return; }
    CIKTI.forEach((k) => out(k, BOS.includes(k) ? yuzde(r[k]) : money(r[k])));
    out('gider_kdv', money(r.kargo_kdv + r.hizmet_kdv + r.diger_kdv_tutari));
    out('ana', money(g.kip === 'fiyat' ? r.satis_fiyati : r.kar));
    notlar.replaceChildren(...notMetin(g, r).map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  goster(girdi());
  if ((radio('kip') === 'fiyat' ? f.hedef : f.satis).value) calc();
})();
