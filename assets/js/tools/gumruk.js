/* Gümrük Vergisi ve İthalat Maliyeti — app/tools/gumruk/Calculator.php ile birebir aynı girdi eşlemesi ve hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-gumruk]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]'), notlar = root.querySelector('[data-notlar]');
  const money = (n) => C.tl(n) + ' TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const KIPLER = ['normal', 'posta', 'ilac'], ODEMELER = ['pesin', 'akreditif', 'vesaik', 'mal_mukabili', 'kabul_kredili', 'vadeli_akreditif'];
  const KKDF_ODEMELER = ['mal_mukabili', 'kabul_kredili', 'vadeli_akreditif'], DAMGALAR = ['beyanname', 'liste', 'yok'];
  const ALAN = { bedel: 'bedel', navlun: 'navlun', sigorta: 'sigorta', ilave: 'ilave', kur: 'kur', gv: 'gv', igv: 'igv', otv: 'otv', kdv: 'kdv', diger: 'diger' };
  const CIKTI = ['kiymet_doviz', 'kiymet', 'gv', 'igv', 'kkdf_orani', 'kkdf', 'damga_vergisi', 'diger', 'otv_matrahi', 'otv', 'kdv_matrahi', 'kdv',
    'ilac_orani', 'tek_vergi', 'toplam_vergi', 'maliyet_kdv_haric', 'maliyet_kdv_dahil'];
  const zorunlu = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const istege = (x) => (x === null ? 0 : zorunlu(x));
  const r2 = C.round2;

  // Calculator::girdi
  const girdi = () => {
    const sec = (v, l, d) => (l.includes(v) ? v : d);
    const kdv = C.num(f.kdv.value), kdvOk = kdv !== null && Number.isFinite(kdv) && [0, ...C.kdvOranlari()].includes(kdv);
    return {
      kip: sec(radio('kip'), KIPLER, 'normal'), bedel: zorunlu(C.num(f.bedel.value)), navlun: istege(C.num(f.navlun.value)),
      sigorta: istege(C.num(f.sigorta.value)), ilave: istege(C.num(f.ilave.value)), kur: zorunlu(C.num(f.kur.value)),
      gv_orani: istege(C.num(f.gv.value)), igv_orani: istege(C.num(f.igv.value)), odeme: sec(f.odeme.value, ODEMELER, 'pesin'),
      kkdf_istisna: f.kkdf_istisna.checked ? 'evet' : 'hayir', otv_orani: istege(C.num(f.otv.value)), kdv_orani: kdvOk ? kdv : -1,
      damga: sec(f.damga.value, DAMGALAR, 'beyanname'), diger_tl: istege(C.num(f.diger.value)),
      mense: radio('mense') === 'ab' ? 'ab' : 'diger', otv4: f.otv4.checked ? 'evet' : 'hayir',
      navlun_bos: f.navlun.value.trim() === '' ? 'evet' : 'hayir', kitap: f.kitap.checked ? 'evet' : 'hayir',
    };
  };
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };

  // Calculator::kod (yedek hesap) — formul.json ile aynı doğrulama ve işlem sırası
  const kod = (g) => {
    const p = (k) => C.f(k), ilac = g.kip === 'ilac' || (g.kip === 'posta' && g.kitap === 'evet');
    if (!(g.bedel > 0 && g.bedel <= 1e13)) hata('Eşya bedelini (fatura tutarını) girin; 0\'dan büyük olmalı.', 'bedel');
    if (!(g.navlun >= 0 && g.navlun <= 1e13 && g.sigorta >= 0 && g.sigorta <= 1e13 && g.ilave >= 0 && g.ilave <= 1e13)) hata('Navlun, sigorta ve kıymete eklenecek diğer tutarlar 0 veya daha büyük olmalı.', 'navlun');
    if (!(g.kur > 0 && g.kur <= 1e6)) hata('Döviz kurunu girin (ör. 42,1500); 0\'dan büyük olmalı.', 'kur');
    if (!(ilac || (g.gv_orani >= 0 && g.gv_orani <= 500))) hata('Gümrük vergisi oranı %0 ile %500 arasında olmalı.', 'gv');
    if (!(ilac || (g.igv_orani >= 0 && g.igv_orani <= 500))) hata('İlave gümrük vergisi oranı %0 ile %500 arasında olmalı.', 'igv');
    if (!(ilac || (g.otv_orani >= 0 && g.otv_orani <= 500))) hata('ÖTV oranı %0 ile %500 arasında olmalı.', 'otv');
    if (!(ilac || (g.kdv_orani >= 0 && g.kdv_orani <= 100))) hata('KDV oranını listeden seçin.', 'kdv');
    if (!(ilac || (g.diger_tl >= 0 && g.diger_tl <= 1e13))) hata('Diğer giderler ve paylar 0 veya daha büyük olmalı.', 'diger');
    const navlun = g.kip !== 'normal' && g.navlun_bos === 'evet' ? p('gumruk_posta_emsal_navlun_eur') : g.navlun;
    if (!(g.kip === 'normal' || g.bedel + navlun + g.sigorta + g.ilave <= p('gumruk_posta_limit_eur'))) hata('Kıymet posta ve hızlı kargo sınırını aşıyor; normal ithalat kipini kullanın.', 'bedel');
    const kiymet_doviz = g.bedel + navlun + g.sigorta + g.ilave, kiymet = r2(kiymet_doviz * g.kur);
    const ilac_orani = g.kip === 'posta' ? p('gumruk_posta_kitap_oran') : (g.mense === 'ab' ? p('gumruk_posta_ilac_ab_oran') : p('gumruk_posta_ilac_diger_oran')) + (g.otv4 === 'evet' ? p('gumruk_posta_otv4_ilave') : 0);
    const tek_vergi = ilac ? r2(kiymet * ilac_orani / 100) : 0;
    const gv = ilac ? 0 : r2(kiymet * g.gv_orani / 100), igv = ilac ? 0 : r2(kiymet * g.igv_orani / 100);
    const kkdf_orani = g.kip === 'normal' && g.kkdf_istisna === 'hayir' && KKDF_ODEMELER.includes(g.odeme) ? p('gumruk_kkdf_vadeli_ithalat') : 0;
    const kkdf = r2(kiymet * kkdf_orani / 100);
    const damga_vergisi = ilac || g.damga === 'yok' ? 0 : (g.damga === 'liste' ? p('gumruk_damga_posta_liste') : p('gumruk_damga_beyanname'));
    const diger = ilac ? 0 : g.diger_tl;
    const otv_matrahi = ilac ? 0 : r2(kiymet + gv + igv + kkdf + damga_vergisi + diger);
    const otv = r2(otv_matrahi * (ilac ? 0 : g.otv_orani) / 100);
    const kdv_matrahi = ilac ? 0 : r2(otv_matrahi + otv), kdv = ilac ? 0 : r2(kdv_matrahi * g.kdv_orani / 100);
    const toplam_vergi = r2(gv + igv + kkdf + damga_vergisi + otv + kdv + tek_vergi), maliyet_kdv_haric = r2(kiymet + toplam_vergi - kdv + diger);
    return { kiymet_doviz, kiymet, gv, igv, kkdf_orani, kkdf, damga_vergisi, diger, otv_matrahi, otv, kdv_matrahi, kdv, ilac_orani, tek_vergi,
      toplam_vergi, maliyet_kdv_haric, maliyet_kdv_dahil: r2(maliyet_kdv_haric + kdv) };
  };

  const FR = window.Formul ? window.Formul.arac('gumruk') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'bedel').split(',')[0]; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  // Calculator::notlar
  const notMetin = (g, r) => {
    const n = [];
    if (g.kip !== 'normal' && g.navlun_bos === 'evet') n.push('Navlun ayrı gösterilmediği için kıymete ' + C.fmt(C.f('gumruk_posta_emsal_navlun_eur')) + ' € emsal navlun eklendi (Ticaret Bakanlığı SSS).');
    if (g.kip === 'posta' && g.kitap === 'evet') { n.push('Kişisel kullanım için gelen kitap ve basılı yayında tek ve maktu vergi oranı %' + C.ekli(C.fmt(r.ilac_orani), 'dir') + '; gümrük vergisi, ÖTV ve KDV ayrıca alınmaz.'); return n; }
    if (g.kip === 'ilac') { n.push('Tek ve maktu vergi gümrük vergisi, ÖTV ve KDV\'nin yerine geçer; yalnız rapor veya reçeteyle gerçek kişiye gelen ilaç ve takviye edici gıdada (brüt 30 kg\'a kadar) uygulanır.'); return n; }
    if (g.kip === 'posta') {
      n.push('06.02.2026\'dan itibaren bireysel posta ve hızlı kargo gönderilerinde 30 avroluk muafiyet yoktur; vergiler ilk avrodan itibaren normal usulde hesaplanır.');
      n.push('Posta ve kargo beyanında beyanname damga vergisinin mi, liste beyannamesi tutarının mı alınacağı gönderi türüne göre değişebilir; taşıyıcı firmanın hizmet bedeli ayrıca faturalanır.');
    }
    if (g.kip === 'normal' && r.kkdf > 0) n.push('KKDF CIF kıymet üzerinden hesaplandı. Uygulamada fatura bedeli üzerinden hesaplanan durumlar da bulunduğundan bankanızdan veya gümrük müşavirinizden teyit edin.');
    if (r.gv + r.igv > 0) n.push('Menşe ispat belgesi (A.TR, EUR.1, menşe şahadetnamesi) geçerliyse GV ve İGV oranları değişebilir. İGV ile GV toplamı, Kanundaki hadlerin %50 fazlasını aşamaz; araç bu sınırı denetlemez.');
    return n;
  };

  const goster = (kip) => {
    const tek = kip === 'posta' && f.kitap.checked ? 'ilac' : kip; // kitap: tek vergi satırları
    root.querySelectorAll('[data-only]').forEach((el) => { el.hidden = !el.dataset.only.split(' ').includes(el.hasAttribute('data-oran') ? tek : kip); });
    root.querySelectorAll('[data-satir]').forEach((el) => { el.hidden = !el.dataset.satir.split(' ').includes(tek); });
  };
  const temizle = () => {
    C.clearErrors(f);
    CIKTI.concat(['toplam_vergi2']).forEach((k) => out(k, '—'));
    notlar.replaceChildren();
  };

  const calc = () => {
    const g = girdi();
    goster(g.kip);
    temizle();
    if (f.bedel.value.trim() === '') return;
    let r;
    try { r = formul(g) || kod(g); } catch (e) { C.markErrors(f, ALAN[e.alan] || 'bedel', e.message); return; }
    CIKTI.forEach((k) => out(k, money(r[k])));
    out('toplam_vergi2', money(r.toplam_vergi));
    out('kiymet_doviz_m', C.tl(r.kiymet_doviz));
    out('kkdf_orani_m', C.pct(r.kkdf_orani));
    out('ilac_orani_m', C.pct(r.ilac_orani));
    notlar.replaceChildren(...notMetin(g, r).map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  goster(radio('kip') || 'normal');
  if (f.bedel.value) calc();
})();
