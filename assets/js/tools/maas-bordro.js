/* Bordro motorunun istemci karşılığı (window.Bordro) — app/tools/maas/Bordro.php ile birebir aynı formül ve yuvarlama.
   Yüklenişi: app/tools/maas/views/bordro-js.php (calc-kit.js'den sonra, araç betiğinden önce, defer). */
window.Bordro = window.Bordro || (() => {
  'use strict';
  const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
  const C = () => window.Calc;
  const r2 = (n) => C().round2(n);
  const params = () => {
    const f = C().f;
    return {
      asgari: f('asgari_ucret_brut'), sgkIsci: f('sgk_isci_orani'), issizlikIsci: f('issizlik_isci_orani'),
      sgkIsveren: f('sgk_isveren_orani'), tesvikPuani: f('sgk_tesvik_diger'), issizlikIsveren: f('issizlik_isveren_orani'),
      puanImalat: f('sgk_tesvik_imalat'), puanDiger: f('sgk_tesvik_diger'), // Hazine teşviki (Bordro::params; seçim kuralı aşağıda, Tesvik.php)
      tavan: f('asgari_ucret_brut') * f('sgk_tavan_katsayi'), damgaBinde: f('damga_ucret_binde'), yil: String(C().params.parametre_yili || ''),
    };
  };
  const asgariMatrah = (p) => p.asgari - r2(p.asgari * p.sgkIsci / 100) - r2(p.asgari * p.issizlikIsci / 100);
  const asgariIstisna = (ay, p) => {
    const am = asgariMatrah(p);
    return { gv: r2(C().incomeTaxCumulative(am * (ay - 1), am, 'ucret')), dv: r2(p.asgari * p.damgaBinde / 1000) };
  };
  const ay = (brut, m, kum, p, tesvik = 0) => {
    const sgkMatrah = Math.min(brut, p.tavan);
    const sgk = r2(sgkMatrah * p.sgkIsci / 100), issizlik = r2(sgkMatrah * p.issizlikIsci / 100);
    const gvMatrah = r2(brut - sgk - issizlik);
    const hesGv = r2(C().incomeTaxCumulative(kum, gvMatrah, 'ucret'));
    const ist = asgariIstisna(m, p);
    const gvIstisna = Math.min(hesGv, ist.gv), gv = r2(hesGv - gvIstisna);
    const hesDv = r2(brut * p.damgaBinde / 1000), dvIstisna = Math.min(hesDv, ist.dv), damga = r2(hesDv - dvIstisna);
    const net = r2(brut - sgk - issizlik - gv - damga);
    const sgkIsveren = r2(sgkMatrah * Math.max(0, p.sgkIsveren - tesvik) / 100), issizlikIsveren = r2(sgkMatrah * p.issizlikIsveren / 100);
    return { ay: m, brut, sgkMatrah, sgk, issizlik, gvMatrah, kumulatif: r2(kum + gvMatrah), hesGv, gvIstisna, gv, hesDv, dvIstisna, damga, net,
      sgkIsveren, issizlikIsveren, maliyet: r2(brut + sgkIsveren + issizlikIsveren) };
  };
  const KEYS = ['brut', 'sgk', 'issizlik', 'gvMatrah', 'hesGv', 'gvIstisna', 'gv', 'hesDv', 'dvIstisna', 'damga', 'net', 'sgkIsveren', 'issizlikIsveren', 'maliyet'];
  const sum = (rows) => Object.fromEntries(KEYS.map((k) => [k, r2(rows.reduce((s, r) => s + r[k], 0))]));
  const check = (b) => {
    if (!Number.isFinite(b) || b <= 0) throw new Error('Brüt ücreti girin (0\'dan büyük olmalı).');
    if (b > 1e8) throw new Error('Brüt ücret en fazla 100.000.000\u00a0TL olabilir.');
  };
  const yil = (brutler, p, tesvik = 0) => {
    brutler.forEach(check);
    const rows = []; let kum = 0;
    brutler.forEach((b, i) => { const r = ay(b, i + 1, kum, p, tesvik); kum = r.kumulatif; rows.push(r); });
    return { rows, toplam: sum(rows) };
  };
  const nettenAy = (hedef, m, kum, p, tesvik = 0) => {
    const target = Math.round(hedef * 100);
    let lo = target, hi = Math.ceil(target * 2.2) + 100;
    while (lo < hi) {
      const mid = Math.floor((lo + hi) / 2);
      if (Math.round(ay(mid / 100, m, kum, p, tesvik).net * 100) >= target) hi = mid; else lo = mid + 1;
    }
    return ay(lo / 100, m, kum, p, tesvik);
  };
  const nettenYil = (netler, p, tesvik = 0) => {
    netler.forEach((n) => {
      if (!Number.isFinite(n) || n <= 0) throw new Error('Net ücreti girin (0\'dan büyük olmalı).');
      if (n > 1e8) throw new Error('Net ücret en fazla 100.000.000\u00a0TL olabilir.');
    });
    const rows = []; let kum = 0;
    netler.forEach((n, i) => { const r = nettenAy(n, i + 1, kum, p, tesvik); r.hedef = n; kum = r.kumulatif; rows.push(r); });
    return { rows, toplam: sum(rows) };
  };
  // views/tablo.php'deki tabloyu yeniden çizer. cols: [[anahtar, başlık], …]
  const draw = (wrap, res, cols) => {
    const tl = C().tl, td = C().td;
    wrap.querySelector('[data-plan]').replaceChildren(...res.rows.map((r) => {
      const tr = document.createElement('tr'); tr.append(td(AYLAR[r.ay - 1]), ...cols.map(([k]) => td(tl(r[k]), 'r'))); return tr;
    }));
    const ft = document.createElement('tr'); ft.className = 'total';
    ft.append(td('Toplam'), ...cols.map(([k]) => td(k in res.toplam ? tl(res.toplam[k]) : '', 'r')));
    wrap.querySelector('[data-plan-foot]').replaceChildren(ft);
    wrap.hidden = false;
  };
  const csv = (file, res, cols) => C().csv(file, [['Ay', ...cols.map((c) => c[1])],
    ...res.rows.map((r) => [AYLAR[r.ay - 1], ...cols.map(([k]) => C().tl(r[k]))]),
    ['Toplam', ...cols.map(([k]) => (k in res.toplam ? C().tl(res.toplam[k]) : ''))]]);
  // Bordro::tabanAlti / tabanUyari ile aynı (SGK prime esas kazanç alt sınırı uyarısı).
  const tabanAlti = (rows, p) => rows.filter((r) => r.brut < p.asgari).map((r) => r.ay);
  const tabanUyari = (p) => 'Brüt ücret, SGK prime esas kazanç alt sınırının (brüt asgari ücret ' + C().tl(p.asgari) + '\u00a0TL) altında. '
    + 'Tam ay çalışmada SGK matrahı tabandan aşağı olamaz; tutarlar kısmi ay (eksik gün ya da kısmi süreli çalışma) varsayımıyla, SGK matrahı brüt ücrete eşit alınarak hesaplandı.';
  // Hata ya da boş girdi: eski sonuç ekranda kalmasın (özet hücreleri "—", tablo gizli).
  const clear = (root, wrap) => {
    root.querySelectorAll('[data-o], [data-t]').forEach((el) => { el.textContent = '—'; });
    if (wrap) { wrap.hidden = true; wrap.querySelector('[data-plan]').replaceChildren(); wrap.querySelector('[data-plan-foot]').replaceChildren(); }
  };
  // Formül köprüsü (app/tools/maas/Formulden.php karşılığı): yayındaki formülün çıktısını Bordro satırlarına çevirir; tür beklenmedikse null (yedek hesap).
  const SATIR = ['ay', 'brut', 'sgkMatrah', 'sgk', 'issizlik', 'gvMatrah', 'kumulatif', 'hesGv', 'gvIstisna', 'gv', 'hesDv', 'dvIstisna', 'damga', 'net',
    'sgkIsveren', 'issizlikIsveren', 'maliyet'];
  const formulParametre = (p) => ({ asgari: p.asgari, sgk_isci_orani: p.sgkIsci, issizlik_isci_orani: p.issizlikIsci, sgk_isveren_orani: p.sgkIsveren,
    issizlik_isveren_orani: p.issizlikIsveren, sgk_tavani: p.tavan, damga_binde: p.damgaBinde });
  const formulPlan = (pl, sutunlar) => (pl && Array.isArray(pl.satirlar) && pl.satirlar.every((r) => r && sutunlar.every((k) => typeof r[k] === 'number'))
    ? pl.satirlar.map((r) => Object.fromEntries(sutunlar.map((k) => [k, r[k]]))) : null);
  const formulYil = (R, aySayisi) => {
    if (!R || !KEYS.every((k) => typeof R['toplam_' + k] === 'number')) return null;
    const rows = formulPlan(R.aylar, SATIR);
    return rows && (aySayisi === undefined || rows.length === aySayisi) ? { rows, toplam: Object.fromEntries(KEYS.map((k) => [k, R['toplam_' + k]])) } : null;
  };
  // Hazine teşviki seçimi (app/tools/maas/Tesvik.php ile birebir): imalat | diger (varsayılan) | yok; puanlar params()'tan.
  const TESVIK = ['imalat', 'diger', 'yok'];
  const TESVIK_HATA = 'İşyeri türünü seçin (imalat, imalat dışı ya da teşviksiz).';
  const tesvikPuan = (isyeri, p) => (isyeri === 'imalat' ? p.puanImalat : isyeri === 'diger' ? p.puanDiger : 0);
  const puanMetni = (v) => String(Math.round(v * 100) / 100).replace('.', ',');
  const tesvikEtiket = (isyeri, p) => (isyeri === 'imalat' ? 'İmalat (' + puanMetni(p.puanImalat) + ' puan)'
    : isyeri === 'diger' ? 'İmalat dışı (' + puanMetni(p.puanDiger) + ' puan)' : 'Teşviksiz');
  const tesvikUygulanan = (isyeri, p) => {
    const puan = tesvikPuan(isyeri, p);
    if (isyeri === 'yok' || !(puan > 0)) return 'Hazine teşviki uygulanmadı (teşviksiz): işveren SGK payı %' + puanMetni(p.sgkIsveren) + '. Teşvik net ücreti değiştirmez.';
    return 'Uygulanan Hazine teşviki: ' + tesvikEtiket(isyeri, p) + '. İşveren SGK payı %' + puanMetni(p.sgkIsveren) + ' yerine %'
      + puanMetni(Math.max(0, p.sgkIsveren - puan)) + ' alındı; teşvik net ücreti değiştirmez.';
  };
  // Formdaki seçim (name="isyeri" radyo grubu); seçili yoksa varsayılan. Geçersiz değer null döner (çağıran TESVIK_HATA verir).
  const tesvikSecim = (form) => { const el = form.querySelector('[name=isyeri]:checked'); const v = el ? el.value : 'diger'; return TESVIK.includes(v) ? v : null; };
  return { AYLAR, TESVIK, TESVIK_HATA, tesvikPuan, tesvikEtiket, tesvikUygulanan, tesvikSecim, params, asgariMatrah, asgariIstisna, ay, yil, nettenAy, nettenYil, draw, csv, tabanAlti, tabanUyari, clear, SATIR, formulParametre, formulPlan, formulYil };
})();
