/* kardagitimi aracı istemci hesabı — app/tools/kardagitimi/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/kardagitimi/Calculator.php (hesaplaA, hesaplaB, formA, formB) ile birebir aynı hesap ve aynı metinler.
  const root = document.querySelector('[data-kd]'); if (!root || !window.Calc) return;
  const { num, tl, round2 } = window.Calc;
  let P = { a: null, b: {} }; try { P = JSON.parse(document.getElementById('kd-params').textContent || '{}'); } catch (_) { return; }
  const f = root.querySelector('form'), errA = root.querySelector('[data-err-a]'), errB = root.querySelector('[data-err-b]');
  const T = (n) => tl(n) + '\u00a0TL';
  const S = (n, ded) => { const r = round2(n) * (ded ? -1 : 1); return (r < 0 ? '−' : '') + tl(Math.abs(r)) + '\u00a0TL'; };
  const fmt = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 2 });
  const pct = (n) => '%' + fmt(n);
  const tarihTr = (iso) => { const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso); return m ? m[3] + '.' + m[2] + '.' + m[1] : iso; };
  const TUR = { gercek: 'Gerçek kişi (tam mükellef)', dar: 'Dar mükellef (kişi veya kurum)', kurum: 'Tam mükellef kurum' };
  // Calculator::sabitler() (ISTISNA, BIRINCI, SINIR, ILK, IKINCI, ILK_TARIH, ESKI_ORAN, YENI_TARIH, ORTAK); JS'de sabit yazılmaz.
  const C = P.c; if (!C || !P.a) return;
  const vergi = (m, tarife) => {
    if (!(m > 0)) return 0;
    let tax = 0, prev = 0;
    for (const [limit, rate] of tarife) {
      const upper = limit === null ? m : Math.min(m, limit);
      if (upper > prev) tax += (upper - prev) * rate / 100;
      if (limit === null || m <= limit) break;
      prev = limit;
    }
    return tax;
  };
  const stopajOrani = (tarih, donemler) => { let o = null; for (const [from, r] of donemler) { if (from <= tarih) o = Number(r); } return o; };
  // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/kardagitimi/formul.json; bölüm a / b); yoksa ya da hata verirse aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('kardagitimi') : null;
  const CA = ['kv', 'net', 'esas', 'birinci', 'dagitilabilir', 'ilkTemettu', 'azami', 'brut', 'ikinci', 'asim', 'stopaj', 'kalanHam', 'birinciHam'];
  const CB = ['ortakIstisna', 'ortakTabi', 'ortakStopaj', 'ortakIratStopaj', 'ortakIratSafi', 'ortakKontrol', 'ortakBeyan', 'ortakBeyanKarPayi', 'ortakBeyanIrat',
    'ortakBeyanDiger', 'ortakMatrah', 'ortakHesaplanan', 'ortakMahsup', 'ortakOdenecek', 'ortakAlacak', 'ortakMahsupStopaj'];
  const BOS = { bolum: 'a', ticari: 0, kv_tahmini: 0, kv: 0, gecmis_zarar: 0, sermaye: 0, yedek: 0, tamami: 0, tutar: 0, oran: 0, kv_oran: 0, ortaklar: [], b_brut: 0,
    b_stopaj_girildi: 0, b_stopaj: 0, b_irat: 0, b_irat_stopaj: 0, b_irat_gider: 'goturu', b_irat_safi: 0, b_diger: 0, b_diger_kesinti: 0, b_stopaj_orani: 0, b_sinir: 0, b_tarife: [] };
  const formulA = (g, p) => {
    if (!FR) return null;
    const r = FR.hesapla(Object.assign({}, BOS, { bolum: 'a', ticari: g.ticari, kv_tahmini: g.kvTahmini ? 1 : 0, kv: g.kv, gecmis_zarar: g.gecmisZarar, sermaye: g.sermaye,
      yedek: g.yedek, tamami: g.tamami ? 1 : 0, tutar: g.tutar, oran: g.oran, kv_oran: p.kvOran, ortaklar: g.ortaklar.map(([pay, tur]) => ({ pay, tur })) }), window.Calc.params);
    const sat = r && r.ortaklar && Array.isArray(r.ortaklar.satirlar) ? r.ortaklar.satirlar : null;
    if (!sat || sat.length !== Math.max(1, g.ortaklar.length) || !CA.every((k) => typeof r[k] === 'number')
      || !sat.every((x) => ['no', 'pay', 'stopaj_orani', 'brut_pay', 'stopaj', 'net_pay'].every((k) => typeof x[k] === 'number') && typeof x.tur === 'string')) return null;
    return r;
  };
  const formulB = (g, p) => {
    if (!FR || p.istisna !== C.ISTISNA) return null;
    const r = FR.hesapla(Object.assign({}, BOS, { bolum: 'b', b_brut: g.brut, b_stopaj_girildi: g.stopaj == null ? 0 : 1, b_stopaj: g.stopaj ?? 0, b_irat: g.irat || 0,
      b_irat_stopaj: g.iratStopaj || 0, b_irat_gider: C.IRAT_GIDER.includes(g.iratGider) ? g.iratGider : 'goturu', b_irat_safi: g.iratSafi || 0, b_diger: g.diger,
      b_diger_kesinti: g.digerKesinti, b_stopaj_orani: p.stopajOran, b_sinir: p.sinir, b_tarife: p.tarife.map((t) => ({ ust: t[0], oran: t[1] })) }), window.Calc.params);
    return r && CB.every((k) => typeof r[k] === 'number') ? r : null;
  };
  const hesaplaA = (g, p) => {
    let kv = g.kvTahmini ? Math.max(0, g.ticari) * p.kvOran / 100 : g.kv;
    let net = g.ticari - kv, esas = Math.max(0, net - g.gecmisZarar);
    let yedekSiniri = g.sermaye * C.SINIR / 100, kalanSinir = Math.max(0, yedekSiniri - g.yedek);
    let birinciHam = esas * C.BIRINCI / 100, birinci = Math.min(birinciHam, kalanSinir);
    let dagitilabilir = esas - birinci, ilkTemettu = g.sermaye * C.ILK / 100, k = C.IKINCI / 100;
    let azami = dagitilabilir <= ilkTemettu ? dagitilabilir : (dagitilabilir + k * ilkTemettu) / (1 + k);
    let brut = g.tamami ? azami : g.tutar, ikinci = Math.max(0, (brut - ilkTemettu) * k);
    let kalan = dagitilabilir - brut - ikinci, asim = !g.tamami && kalan < -0.005;
    let varsayilan = g.ortaklar.length === 0, ortaklar = varsayilan ? [[100, 'gercek']] : g.ortaklar;
    let topStopaj = 0;
    let satirlar = ortaklar.map(([pay, tur], i) => {
      const oran = tur === 'kurum' ? 0 : g.oran, b = brut * pay / 100, s = b * oran / 100;
      topStopaj += s;
      return { no: varsayilan ? 0 : i + 1, pay, tur, oran, brut: b, stopaj: s, net: b - s };
    });
    const F = formulA(g, p);
    if (F) {
      ({ kv, net, esas, birinciHam, birinci, dagitilabilir, ilkTemettu, azami, brut, ikinci } = F);
      kalan = F.kalanHam; asim = F.asim === 1; topStopaj = F.stopaj;
      satirlar = F.ortaklar.satirlar.map((x) => ({ no: x.no, pay: x.pay, tur: x.tur, oran: x.stopaj_orani, brut: x.brut_pay, stopaj: x.stopaj, net: x.net_pay }));
    }
    const turler = ortaklar.map((o) => o[1]), notlar = [];
    if (g.kvTahmini) notlar.push('Kurumlar vergisi ticari bilanço kârı üzerinden ' + pct(p.kvOran) + ' oranıyla tahmin edildi. Kanunen kabul edilmeyen giderler, istisnalar ve geçmiş yıl zararları matrahı değiştirir; kesin tutarı kurumlar vergisi hesabından alın.');
    if (net - g.gecmisZarar <= 0) notlar.push('Vergi sonrası kâr geçmiş yıl zararlarını karşılamadığı için dağıtılabilir kâr yoktur.');
    else if (birinci < birinciHam) {
      notlar.push(kalanSinir > 0
        ? '1. tertip yedek akçe, ödenmiş sermayenin %' + fmt(C.SINIR) + '\'si olan ' + T(yedekSiniri) + ' sınırına kadar kalan ' + T(kalanSinir) + ' ile sınırlandı.'
        : 'Mevcut 1. tertip yedek akçe ödenmiş sermayenin %' + fmt(C.SINIR) + '\'sine (' + T(yedekSiniri) + ') ulaştığı için bu yıl 1. tertip yedek akçe ayrılmaz.');
    }
    if (brut > 0 && brut <= ilkTemettu) notlar.push('Brüt kâr payı ödenmiş sermayenin %' + fmt(C.ILK) + '\'ini (' + T(ilkTemettu) + ') aşmadığı için 2. tertip yedek akçe ayrılmaz.');
    if (varsayilan) notlar.push('Ortak payı girilmediği için kâr payının tamamı gerçek kişi ortağa dağıtılmış kabul edildi.');
    if (g.tarih < C.YENI_TARIH) notlar.push('Dağıtım tarihi (' + tarihTr(g.tarih) + ') 22.12.2024 öncesinde olduğu için stopaj oranı ' + pct(g.oran) + ' uygulandı (4936 sayılı Cumhurbaşkanı Kararı).');
    if (turler.includes('dar')) notlar.push('Dar mükellef ortakta çifte vergilendirmeyi önleme anlaşmasındaki oran daha düşükse, mukimlik belgesi ibraz edilmesi koşuluyla anlaşma oranı uygulanır.');
    if (turler.includes('kurum')) notlar.push('Tam mükellef kurum ortağa dağıtılan kâr payından stopaj yapılmaz; kurum bu kazancı iştirak kazancı istisnasıyla kurumlar vergisinden müstesna tutar (KVK md. 5/1-a).');
    if (!g.tamami && !asim && kalan > 0.005) notlar.push('Dağıtılmayan ' + T(kalan) + ' olağanüstü yedek akçe ya da geçmiş yıl kârı olarak şirkette kalır.');
    return { kv, net, gecmisZarar: g.gecmisZarar, esas, birinci, dagitilabilir, ilkTemettu, azami, brut, ikinci, kalan: Math.max(0, kalan), asim, oran: g.oran, satirlar, stopaj: topStopaj, netKarPayi: brut - topStopaj, notlar };
  };
  const hesaplaB = (g, p) => {
    let brut = g.brut, irat = g.irat || 0, iratStopaj = irat > 0 ? (g.iratStopaj || 0) : 0;
    let istisna = brut * p.istisna / 100, tabi = brut - istisna, stopaj = g.stopaj ?? brut * p.stopajOran / 100;
    let iratGider = C.IRAT_GIDER.includes(g.iratGider) ? g.iratGider : 'goturu';
    let iratSafi = iratGider === 'goturu' ? irat * (100 - C.GOTURU) / 100 : iratGider === 'safi' ? Math.min(irat, Math.max(0, g.iratSafi || 0)) : irat;
    // GVK 86/1-c: sınır "vergiye tâbi gelir toplamına" uygulanır: kâr payının kalan yarısı + tevkifatlı iratlar (brüt) +
    // beyana tabi diğer gelirler (ücret hariç). İrat sınır kontrolünde brüt tutarla yer alır (GİB kira rehberi Örnek 3).
    let kontrol = tabi + irat + g.diger, beyan = kontrol > p.sinir;
    let beyanKarPayi = beyan ? tabi : 0, beyanIrat = beyan ? iratSafi : 0, beyanDiger = beyan ? g.diger : 0;
    let matrah = beyanKarPayi + beyanIrat + beyanDiger, hesaplanan = vergi(matrah, p.tarife);
    let mahsupStopaj = beyan ? stopaj + iratStopaj : 0, mahsup = mahsupStopaj + (beyanDiger > 0 ? g.digerKesinti : 0);
    let fark = hesaplanan - mahsup, odenecek = Math.max(0, fark), alacak = Math.max(0, -fark);
    const F = formulB(g, p);
    if (F) {
      istisna = F.ortakIstisna; tabi = F.ortakTabi; stopaj = F.ortakStopaj; iratStopaj = F.ortakIratStopaj; iratSafi = F.ortakIratSafi; kontrol = F.ortakKontrol;
      beyan = F.ortakBeyan === 1; beyanKarPayi = F.ortakBeyanKarPayi; beyanIrat = F.ortakBeyanIrat; beyanDiger = F.ortakBeyanDiger; matrah = F.ortakMatrah;
      hesaplanan = F.ortakHesaplanan; mahsupStopaj = F.ortakMahsupStopaj; mahsup = F.ortakMahsup; odenecek = F.ortakOdenecek; alacak = F.ortakAlacak;
    }
    const y = String(p.yil), notlar = [];
    const ekler = [irat > 0 ? 'stopajı kesilmiş diğer iratların' : '', g.diger > 0 ? 'beyana tabi diğer gelirlerin' : ''].filter(Boolean);
    const parca = 'Kâr payının istisna sonrası kalan ' + T(tabi) + ' tutarı' + (ekler.length ? ' ile ' + ekler.join(' ve ') + ' toplamı (' + T(kontrol) + ')' : '');
    const sinir = ' ' + y + ' beyan sınırı olan ' + T(p.sinir) + ' tutarını';
    notlar.push(beyan
      ? parca + sinir + ' aştığı için ' + (irat > 0
        ? 'kâr payı ve bu iratlar beyan edilir; kesilen stopajların tamamı (' + T(mahsupStopaj) + ') hesaplanan vergiden mahsup edilir.'
        : 'beyan edilir; kesilen stopajın tamamı (' + T(stopaj) + ') hesaplanan vergiden mahsup edilir.')
      : parca + sinir + ' aşmadığı için ' + (irat > 0
        ? 'kâr payı ve bu iratlar beyan edilmez; kesilen stopajlar nihai vergidir.'
        : 'kâr payı beyan edilmez; kesilen ' + T(stopaj) + ' stopaj nihai vergidir.'));
    if (alacak > 0) notlar.push('Mahsup edilecek stopaj hesaplanan vergiyi ' + T(alacak) + ' aşıyor. Bu tutarın iadesi ya da diğer vergi borçlarına mahsubu vergi dairesine başvuruya ve iade usulüne bağlıdır; başvurmadan önce güncel GİB düzenlemesini ve istenen belgeleri kontrol edin.');
    if (g.diger > 0) {
      notlar.push(beyan
        ? 'Beyana tabi diğer gelirler (serbest meslek, ticari kazanç vb.; ücret hariç) beyan sınırının hesabına katıldı (GVK md. 86/1-c: vergiye tâbi gelir toplamı) ve matraha eklendi; vergi toplam matrah üzerinden hesaplandı.'
        : 'Beyana tabi diğer gelirler (serbest meslek, ticari kazanç vb.; ücret hariç) beyan sınırının hesabına katıldı; toplam sınırı aşmadığı için kâr payı beyannameye dahil edilmez (GVK md. 86/1-c). Diğer gelirlerin vergisi bu bölümde hesaplanmadı.');
    }
    if (beyan && irat > 0) {
      notlar.push(iratGider === 'goturu'
        ? 'Beyana giren kira gelirinden %' + fmt(C.GOTURU) + ' götürü gider düşüldü (GVK md. 74): brüt ' + T(irat) + ', matraha giren ' + T(iratSafi) + '. Sınır kontrolünde brüt tutar kullanıldı. İrat menkul sermaye iradıysa "Gider yok" seçeneğini kullanın.'
        : iratGider === 'safi'
          ? 'Beyana giren iratlar girilen safi tutarla (' + T(iratSafi) + ') matraha eklendi; sınır kontrolünde brüt tutar (' + T(irat) + ') kullanıldı.'
          : 'İratlar gider düşülmeden brüt tutarıyla (' + T(irat) + ') matraha eklendi.');
    }
    const mesaj = beyan
      ? 'Beyan gerekir: ' + y + ' yılında elde ettiğiniz kâr payını' + (irat > 0 ? ' ve stopajlı diğer iratları' : '') + ' ' + (p.yil + 1) + ' yılı Mart ayında yıllık gelir vergisi beyannamesiyle beyan etmeniz gerekir.'
      : 'Kâr payı için beyan gerekmez: ' + y + ' yılında elde ettiğiniz kâr payı beyan sınırının altında kalıyor.';
    return { brut, istisna, tabi, stopaj, netKarPayi: brut - stopaj, irat, iratStopaj, iratGider, iratSafi, kontrol, beyan, beyanKarPayi, beyanIrat, diger: g.diger, beyanDiger, matrah, hesaplanan, mahsup, odenecek, alacak, mesaj, notlar };
  };
  // Alan hatası işaretleme (aria-invalid + aria-describedby → bölümün JS hata kutusu)
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('kardagitimi-hata'));
  const inv = (names, id) => names.forEach((n) => { const x = f.elements[n]; if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', [id].concat(strip(x)).join(' ')); });
  const valid = (names) => names.forEach((n) => { const x = f.elements[n]; if (!x || !x.hasAttribute('aria-invalid')) return; x.removeAttribute('aria-invalid'); const dd = strip(x); dd.length ? x.setAttribute('aria-describedby', dd.join(' ')) : x.removeAttribute('aria-describedby'); });
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const notes = (sel, list) => { const ul = root.querySelector(sel); ul.replaceChildren(...list.map((t) => { const li = document.createElement('li'); li.textContent = t; return li; })); ul.hidden = list.length === 0; };
  const PAY = Array.from({ length: C.ORTAK }, (_, i) => 'pay' + (i + 1));
  const A_TUTAR = C.ALANLAR_A.concat(PAY), A_ALAN = A_TUTAR.concat(['tarih']);
  const B_ALAN = C.ALANLAR_B;
  const tutarHatasi = (n) => {
    const ks = Object.keys(n);
    const bad = ks.filter((k) => n[k] !== null && Number.isNaN(n[k]));
    if (bad.length) return ['Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.000.000,00).', bad];
    const neg = ks.filter((k) => n[k] !== null && n[k] < 0);
    if (neg.length) return ['Tutarlar negatif olamaz.', neg];
    const big = ks.filter((k) => n[k] !== null && n[k] > 1e12);
    if (big.length) return ['Tutar en fazla 1.000.000.000.000\u00a0TL olabilir.', big];
    return null;
  };
  const hideSsr = (id) => { const el = document.getElementById(id); if (el) el.hidden = true; };
  const setA = (k, t) => { const el = root.querySelector('[data-a="' + k + '"]'); if (el) el.textContent = t; };
  const setB = (k, t) => { const el = root.querySelector('[data-b="' + k + '"]'); if (el) el.textContent = t; };
  const A_KEYS = ['brut', 'brut2', 'kv', 'net', 'gecmisZarar', 'birinci', 'dagitilabilir', 'ikinci', 'kalan', 'stopaj', 'netKarPayi'];
  const B_KEYS = ['ana', 'brut', 'stopaj', 'netKarPayi', 'istisna', 'tabi', 'kontrol', 'beyanKarPayi', 'beyanIrat', 'beyanDiger', 'matrah', 'hesaplanan', 'mahsup', 'odenecek', 'alacak'];
  const tbody = root.querySelector('[data-a-satirlar]');
  const bosSatir = () => { const tr = document.createElement('tr'); const td = document.createElement('td'); td.colSpan = 6; td.textContent = '—'; tr.append(td); tbody.replaceChildren(tr); };
  const clearA = () => { A_KEYS.forEach((k) => setA(k, '—')); bosSatir(); root.querySelector('[data-a-notlar]').hidden = true; };
  const clearB = () => { B_KEYS.forEach((k) => setB(k, '—')); root.querySelector('[data-b-etiket]').textContent = 'Ödenecek gelir vergisi'; root.querySelector('[data-b-mesaj]').hidden = true; root.querySelector('[data-b-notlar]').hidden = true; };
  const calcA = () => {
    errA.hidden = true; hideSsr('kardagitimi-hata-a'); valid(A_ALAN);
    const fail = (m, names) => { errA.textContent = m; errA.hidden = false; inv(names, 'kardagitimi-hata-a-js'); clearA(); };
    if (!f.ticari.value.trim()) return clearA();
    const p = P.a, n = {};
    A_TUTAR.forEach((k) => { n[k] = num(f.elements[k].value); });
    const th = tutarHatasi(n); if (th) return fail(th[0], th[1]);
    const tahmini = radio('kv_yontem') !== 'girilen', tamami = radio('dagitim') !== 'tutar';
    if (!((n.ticari ?? 0) > 0)) return fail('Ticari bilanço kârını girin (0\'dan büyük olmalı). Zarar eden şirket kâr dağıtamaz.', ['ticari']);
    if (!tahmini && n.kv === null) return fail('Kurumlar vergisi tutarını girin ya da tahmini hesap seçeneğini işaretleyin.', ['kv']);
    if (!((n.sermaye ?? 0) > 0)) return fail('Ödenmiş sermayeyi girin (0\'dan büyük olmalı).', ['sermaye']);
    if (!tamami && !((n.dagitim_tutar ?? 0) > 0)) return fail('Dağıtılacak brüt kâr payını girin (0\'dan büyük olmalı).', ['dagitim_tutar']);
    let tarih = f.tarih.value.trim();
    if (tarih === '') tarih = p.bugun;
    else if (!window.Calc.date(tarih)) return fail('Geçerli bir dağıtım tarihi girin.', ['tarih']);
    const oran = stopajOrani(tarih, p.donemler);
    if (oran === null) return fail('Araç 22.12.2021 ve sonrasında yapılan dağıtımları hesaplar.', ['tarih']);
    const ortaklar = [], payAlan = [], payHatali = [];
    PAY.forEach((k, i) => {
      const pay = n[k]; if (pay === null) return;
      payAlan.push(k); if (!(pay > 0) || pay > 100) payHatali.push(k);
      const t = f.elements['tur' + (i + 1)].value; ortaklar.push([pay, TUR[t] ? t : 'gercek']);
    });
    if (payHatali.length) return fail('Ortak payı 0\'dan büyük ve en fazla %100 olmalı.', payHatali);
    const toplam = ortaklar.reduce((s, o) => s + o[0], 0);
    if (ortaklar.length && Math.abs(toplam - 100) > 0.01) return fail('Ortak payları toplamı %100 olmalı (şu an ' + pct(toplam) + ').', payAlan);
    let r;
    try {
      r = hesaplaA({ ticari: n.ticari, kvTahmini: tahmini, kv: n.kv ?? 0, gecmisZarar: n.gecmis_zarar ?? 0, sermaye: n.sermaye, yedek: n.yedek ?? 0,
        tamami, tutar: n.dagitim_tutar ?? 0, oran, tarih, ortaklar }, p);
    } catch (x) { // yayındaki formülün doğrulaması: mesaj + formülün "alan" anahtarı
      if (window.Formul && x instanceof window.Formul.DogrulamaHatasi) return fail(x.message, x.alan ? String(x.alan).split(',') : []);
      throw x;
    }
    if (r.asim) return fail('Brüt kâr payı ile 2. tertip yedek akçenin toplamı dağıtılabilir kârı aşıyor; en fazla ' + tl(r.azami) + '\u00a0TL brüt kâr payı dağıtılabilir.', ['dagitim_tutar']);
    ['brut', 'net', 'dagitilabilir', 'ikinci', 'kalan', 'stopaj', 'netKarPayi'].forEach((k) => setA(k, S(r[k])));
    setA('brut2', S(r.brut)); ['kv', 'gecmisZarar', 'birinci'].forEach((k) => setA(k, S(r[k], true)));
    tbody.replaceChildren(...r.satirlar.map((s) => {
      const tr = document.createElement('tr'), td = window.Calc.td;
      tr.append(td(s.no ? 'Ortak ' + s.no : 'Tüm ortaklar'), td(TUR[s.tur]), td('%' + fmt(s.pay), 'r'), td(S(s.brut), 'r'), td(S(s.stopaj) + ' (%' + fmt(s.oran) + ')', 'r'), td(S(s.net), 'r'));
      return tr;
    }));
    notes('[data-a-notlar]', r.notlar);
  };
  const calcB = () => {
    errB.hidden = true; hideSsr('kardagitimi-hata-b'); valid(B_ALAN);
    const p = P.b[f.yil.value] || P.b[Object.keys(P.b)[0]]; if (!p) return;
    root.querySelector('[data-b-param]').textContent = p.yil + ' gelirleri: kâr payı istisnası %' + fmt(p.istisna) + ' (GVK 22/3), beyan sınırı ' + tl(p.sinir)
      + '\u00a0TL (ücret dışı tarife 2. dilim), stopaj %' + fmt(p.stopajOran) + '. Vergi ücret dışı gelirler tarifesiyle hesaplanır.';
    f.b_stopaj.placeholder = 'Boşsa brütün %' + fmt(p.stopajOran) + '\'i';
    const fail = (m, names) => { errB.textContent = m; errB.hidden = false; inv(names, 'kardagitimi-hata-b-js'); clearB(); };
    if (!f.b_brut.value.trim()) return clearB();
    const n = {}; B_ALAN.forEach((k) => { n[k] = num(f.elements[k].value); });
    const th = tutarHatasi(n); if (th) return fail(th[0], th[1]);
    if (!((n.b_brut ?? 0) > 0)) return fail('Brüt kâr payını girin (0\'dan büyük olmalı).', ['b_brut']);
    if (n.b_stopaj !== null && n.b_stopaj > n.b_brut) return fail('Kesilen stopaj brüt kâr payından büyük olamaz.', ['b_stopaj']);
    if ((n.b_irat_stopaj ?? 0) > 0 && !((n.b_irat ?? 0) > 0)) return fail('İratlardan kesilen stopaj yalnız stopajı kesilmiş irat tutarı girildiğinde mahsup edilir.', ['b_irat_stopaj']);
    if (n.b_irat_stopaj !== null && n.b_irat !== null && n.b_irat_stopaj > n.b_irat) return fail('İratlardan kesilen stopaj irat tutarından büyük olamaz.', ['b_irat_stopaj']);
    const iratGider = C.IRAT_GIDER.includes(radio('b_irat_gider')) ? radio('b_irat_gider') : 'goturu';
    if (iratGider === 'safi' && (n.b_irat ?? 0) > 0 && n.b_irat_safi === null) return fail('Gerçek gider yönteminde iradın beyana girecek safi tutarını girin.', ['b_irat_safi']);
    if (iratGider === 'safi' && n.b_irat_safi !== null && n.b_irat_safi > (n.b_irat ?? 0)) return fail('Safi tutar brüt irat tutarından büyük olamaz.', ['b_irat_safi']);
    if ((n.b_diger_kesinti ?? 0) > 0 && !((n.b_diger ?? 0) > 0)) return fail('Diğer gelirlerden kesilen vergi yalnız diğer gelir girildiğinde mahsup edilir.', ['b_diger_kesinti']);
    let r;
    try {
      r = hesaplaB({ brut: n.b_brut, stopaj: n.b_stopaj, irat: n.b_irat ?? 0, iratStopaj: n.b_irat_stopaj ?? 0, iratGider, iratSafi: n.b_irat_safi ?? 0,
        diger: n.b_diger ?? 0, digerKesinti: n.b_diger_kesinti ?? 0 }, p);
    } catch (x) { // yayındaki formülün doğrulaması: mesaj + formülün "alan" anahtarı
      if (window.Formul && x instanceof window.Formul.DogrulamaHatasi) return fail(x.message, x.alan ? String(x.alan).split(',') : []);
      throw x;
    }
    ['brut', 'netKarPayi', 'tabi', 'kontrol', 'beyanKarPayi', 'beyanIrat', 'beyanDiger', 'matrah', 'hesaplanan', 'odenecek', 'alacak'].forEach((k) => setB(k, S(r[k])));
    ['stopaj', 'istisna', 'mahsup'].forEach((k) => setB(k, S(r[k], true)));
    setB('ana', S(r.alacak > 0 ? r.alacak : r.odenecek));
    root.querySelector('[data-b-etiket]').textContent = r.alacak > 0 ? 'İade veya mahsup alacağı' : 'Ödenecek gelir vergisi';
    const m = root.querySelector('[data-b-mesaj]'); m.textContent = r.mesaj; m.hidden = false;
    notes('[data-b-notlar]', r.notlar);
  };
  const calc = () => { if (FR && FR.sunucuda) return; /* süre sınırı: hesap sunucuda (form gönderilir) */ calcA(); calcB(); };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
