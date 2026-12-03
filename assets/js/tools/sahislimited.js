/* Şahıs mı Limited mi — app/tools/sahislimited/Calculator.php ile birebir aynı girdi eşlemesi ve hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-sahislimited]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), notlar = root.querySelector('[data-notlar]');
  const money = (n) => C.tl(n) + ' TL', yuzde = (n) => '%' + C.tl(n);
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const CIKTI = ['sahis_gv', 'sahis_net', 'sahis_efektif', 'kv', 'dagitilabilir', 'dagitilan', 'sirkette_kalan', 'ortak_brut', 'ortak_stopaj',
    'ortak_istisna_sonrasi', 'beyan_siniri', 'beyan', 'ortak_beyan_gv', 'ortak_nihai', 'ortak_fark', 'toplam_stopaj', 'ortaklar_vergi', 'limited_toplam',
    'limited_efektif', 'ortaklara_net', 'fark', 'bagkur_yillik', 'limited_bagkur', 'sahis_toplam_bk', 'limited_toplam_bk'];
  const YUZDE = ['sahis_efektif', 'limited_efektif'], GIZLI = ['beyan', 'ortak_nihai', 'ortak_stopaj'];
  const r2 = C.round2;
  const sayi = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const sp = (k, d) => { const v = String(C.params[k] ?? '').trim().replace(',', '.'); const x = Number(v); return v !== '' && Number.isFinite(x) ? x : d; };
  const dflt = (n, d) => { const v = f[n].value.trim(); return v === '' ? d : v; };

  // Calculator::oku
  const girdi = () => {
    const bk = f.bagkur.value.trim();
    return { kar: sayi(C.num(f.kar.value)), ortak: sayi(C.num(dflt('ortak', '1'))), dagitim: sayi(C.num(dflt('dagitim', '100'))), bagkur: bk === '' ? 0 : sayi(C.num(bk)) };
  };
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };

  // Calculator::kod (yedek hesap)
  const kod = (g) => {
    if (!(g.kar > 0 && g.kar <= 1e13)) hata('Yıllık vergi öncesi kârı girin (0\'dan büyük; zararda vergi yükü doğmaz).', 'kar');
    if (!(g.ortak >= 1 && g.ortak <= 50 && Math.floor(g.ortak) === g.ortak)) hata('Ortak sayısı 1 ile 50 arasında tam sayı olmalı.', 'ortak');
    if (!(g.dagitim >= 0 && g.dagitim <= 100)) hata('Dağıtım oranı %0 ile %100 arasında olmalı.', 'dagitim');
    if (!(g.bagkur >= 0 && g.bagkur <= 1e9)) hata('Aylık Bağ-Kur primi 0 veya daha büyük olmalı.', 'bagkur');
    const n = g.ortak, sahis_gv = r2(C.incomeTax(g.kar, 'diger'));
    const kv = r2(g.kar * sp('kurumlarvergisi_genel_oran', 25) / 100), dagitilabilir = r2(g.kar - kv), dagitilan = r2(dagitilabilir * g.dagitim / 100);
    const ortak_brut = r2(dagitilan / n), ortak_stopaj = r2(ortak_brut * sp('kardagitimi_stopaj_orani', 15) / 100);
    const ortak_istisna_sonrasi = r2(ortak_brut * (100 - sp('kar_payi_istisna_orani', 50)) / 100);
    const t = C.params.gv_tarife_diger, ikinci = t && t[1] ? t[1][0] : null, beyan_siniri = ikinci === null || ikinci === undefined ? 1e18 : Number(ikinci);
    const beyan = ortak_istisna_sonrasi > beyan_siniri ? 1 : 0;
    const ortak_beyan_gv = beyan ? r2(C.incomeTax(ortak_istisna_sonrasi, 'diger')) : 0, ortak_nihai = beyan ? ortak_beyan_gv : ortak_stopaj;
    const ortaklar_vergi = r2(ortak_nihai * n), limited_toplam = r2(kv + ortaklar_vergi);
    const bagkur_yillik = r2(g.bagkur * 12), limited_bagkur = r2(bagkur_yillik * n);
    return { sahis_gv, sahis_net: r2(g.kar - sahis_gv), sahis_efektif: sahis_gv / g.kar * 100, kv, dagitilabilir, dagitilan, sirkette_kalan: r2(dagitilabilir - dagitilan),
      ortak_brut, ortak_stopaj, ortak_istisna_sonrasi, beyan_siniri, beyan, ortak_beyan_gv, ortak_nihai, ortak_fark: beyan ? r2(ortak_beyan_gv - ortak_stopaj) : 0,
      toplam_stopaj: r2(ortak_stopaj * n), ortaklar_vergi, limited_toplam, limited_efektif: limited_toplam / g.kar * 100, ortaklara_net: r2(dagitilan - ortaklar_vergi),
      fark: r2(limited_toplam - sahis_gv), bagkur_yillik, limited_bagkur, sahis_toplam_bk: r2(sahis_gv + bagkur_yillik), limited_toplam_bk: r2(limited_toplam + limited_bagkur) };
  };

  const FR = window.Formul ? window.Formul.arac('sahislimited') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'kar').split(',')[0]; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  // Calculator::notlar
  const notMetin = (r) => {
    const n = [];
    n.push(r.fark > 0 ? 'Bu varsayımlarla limited yapının vergi yükü ' + C.tl(r.fark) + ' TL daha yüksek.'
      : (r.fark < 0 ? 'Bu varsayımlarla limited yapının vergi yükü ' + C.tl(-r.fark) + ' TL daha düşük.' : 'Bu varsayımlarla iki yapının vergi yükü eşit.'));
    if (r.beyan > 0) {
      n.push(r.ortak_fark < 0
        ? 'Ortak başına istisna sonrası kâr payı beyan sınırını (' + C.tl(r.beyan_siniri) + ' TL) aşıyor; beyannamede kesilen stopaj mahsup edilir, ' + C.tl(-r.ortak_fark) + ' TL fazla stopaj iade ya da mahsup konusu olur.'
        : 'Ortak başına istisna sonrası kâr payı beyan sınırını (' + C.tl(r.beyan_siniri) + ' TL) aşıyor; beyannamede stopaj mahsup edildikten sonra ortak başına ' + C.tl(r.ortak_fark) + ' TL ödenir.');
    } else if (r.dagitilan > 0) {
      n.push('Ortak başına istisna sonrası kâr payı beyan sınırının (' + C.tl(r.beyan_siniri) + ' TL) altında; kesilen stopaj nihai vergidir (ortakların başka geliri olmadığı varsayımıyla).');
    }
    if (r.sirkette_kalan > 0) n.push('Şirkette bırakılan ' + C.tl(r.sirkette_kalan) + ' TL kâr ileride dağıtıldığında stopaj ve beyan doğar.');
    n.push('Bağ-Kur primi şahıs işletmesinin sahibi ve limited şirketin her ortağı için ödenir; vergi hesabına katılmadan ayrı satırda gösterilir.');
    return n;
  };

  const calc = () => {
    const g = girdi();
    C.clearErrors(f);
    CIKTI.concat(['sahis_gv2']).forEach((k) => out(k, '—'));
    notlar.replaceChildren();
    if (f.kar.value.trim() === '') return;
    let r;
    try { r = formul(g) || kod(g); } catch (e) { C.markErrors(f, e.alan, e.message); return; }
    CIKTI.filter((k) => !GIZLI.includes(k)).forEach((k) => out(k, YUZDE.includes(k) ? yuzde(r[k]) : money(r[k])));
    out('sahis_gv2', money(r.sahis_gv));
    notlar.replaceChildren(...notMetin(r).map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.kar.value) calc();
})();
