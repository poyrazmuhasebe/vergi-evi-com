/* Şirket Kuruluş ve Ticaret Sicili Masrafı — app/tools/sirketkurulus/Calculator.php ile birebir aynı girdi eşlemesi, hesap ve notlar. */
(() => {
  'use strict';
  const root = document.querySelector('[data-sirketkurulus]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), notlar = root.querySelector('[data-notlar]');
  const money = (n) => C.tl(n) + ' TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const CIKTI = ['istisna_123', 'harc_tescil', 'temsilci_uygulanan', 'harc_temsilci', 'harc_degisiklik', 'harc_terkin', 'harc_toplam',
    'tasdikname', 'ttsg_birim', 'ttsg_ilan', 'rekabet_matrah', 'rekabet_payi', 'resmi_toplam', 'oda_kurulus_tasdik', 'oda_defter_tasdik',
    'oda_islem_ucreti', 'oda_ilan_gideri', 'oda_imza', 'oda_hizmet', 'oda_kayit_ucreti', 'genel_toplam', 'oda_kayit_alt', 'oda_kayit_ust',
    'asgari_sermaye', 'asgari_alti', 'damga_istisna'];
  const PARA = ['harc_tescil', 'harc_temsilci', 'harc_degisiklik', 'harc_terkin', 'tasdikname', 'ttsg_ilan', 'rekabet_payi', 'resmi_toplam',
    'oda_kurulus_tasdik', 'oda_defter_tasdik', 'oda_islem_ucreti', 'oda_ilan_gideri', 'oda_imza', 'oda_hizmet', 'oda_kayit_ucreti', 'genel_toplam'];
  const TURLER = ['gercek', 'limited', 'anonim', 'kollektif', 'komandit', 'kooperatif'];
  const ISLEMLER = ['kurulus', 'degisiklik', 'sermaye_artirimi', 'temsilci', 'pay_devri', 'sube', 'merkez_nakli', 'tasfiye', 'terkin'];
  const VARSAYILAN = {
    ts_harc_tescil_gercek: 5466.10, ts_harc_tescil_sahis: 15688.40, ts_harc_tescil_sermaye: 35354.50,
    ts_harc_temsilci_gercek: 2707.50, ts_harc_temsilci_sahis: 3881.60, ts_harc_temsilci_sermaye: 8598.80,
    ts_harc_degisiklik_gercek: 2707.50, ts_harc_degisiklik_sahis: 3881.60, ts_harc_degisiklik_sermaye: 8598.80,
    ts_harc_terkin_gercek: 1053.00, ts_harc_terkin_sahis: 1526.20, ts_harc_terkin_sermaye: 2707.50,
    ts_harc_tasdikname: 895.80, ts_harc_suret: 266.30,
    ttsg_kelime_sirket: 5.53, ttsg_kelime_sirket_kurulus: 2.48, ttsg_kelime_koop: 2.85, ttsg_kelime_koop_kurulus: 1.78, ttsg_gercek_baslama: 708,
    ito_kurulus_tasdik: 2160, ito_defter_tasdik: 2760, ito_islem_ucreti: 3440, ito_ilan_gideri: 250, ito_imza_beyani: 1720,
    oda_kayit_alt_orani: 10, oda_kayit_ust_orani: 50,
    rekabet_payi_onbinde: 4, asgari_sermaye_limited: 50000, asgari_sermaye_anonim: 250000, asgari_ucret_brut: 33030,
  };
  const r2 = C.round2;
  const zorunlu = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const istege = (x) => (x === null ? 0 : zorunlu(x));
  const sp = (k) => { const v = String(C.params[k] ?? '').trim().replace(',', '.'); const x = Number(v); return v !== '' && Number.isFinite(x) ? x : VARSAYILAN[k]; };
  const P = () => { const p = {}; Object.keys(VARSAYILAN).forEach((k) => { p[k] = sp(k); }); return p; };
  const sermayeGerekli = (tur, islem) => (islem === 'sermaye_artirimi' || islem === 'kurulus') && (tur === 'limited' || tur === 'anonim');

  // Calculator::girdi
  const girdi = () => {
    const tur = f.tur.value, islem = f.islem.value;
    return {
      tur: TURLER.includes(tur) ? tur : 'limited', islem: ISLEMLER.includes(islem) ? islem : 'kurulus',
      sermaye: zorunlu(C.num(f.sermaye.value)), kelime: istege(C.num(f.kelime.value)), temsilci: istege(C.num(f.temsilci.value)),
      imza: istege(C.num(f.imza.value)), oda: radio('oda') === 'diger' ? 'diger' : 'ito',
      oda_ucret: istege(C.num(f.oda_ucret.value)), oda_kayit: istege(C.num(f.oda_kayit.value)), kadin_koop: f.kadin_koop.checked ? 1 : 0,
    };
  };
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };
  const tamSayi = (x, ust) => x >= 0 && x <= ust && Math.floor(x) === x;

  // Calculator::kod (yedek hesap)
  const kod = (g, p) => {
    const tur = g.tur, islem = g.islem;
    if (!(islem !== 'sermaye_artirimi' || tur === 'limited' || tur === 'anonim' || tur === 'kooperatif')) hata('Sermaye artırımı hesabı limited, anonim şirket ve kooperatif içindir; kollektif, komandit şirket ve şahıs işletmesinde "Değişiklik" işlemini seçin.', 'islem');
    if (!(islem !== 'pay_devri' || tur === 'limited')) hata('Pay devri tescili limited şirket içindir; anonim şirkette pay devri ticaret siciline tescil edilmez.', 'islem');
    if (!(islem !== 'tasfiye' || tur !== 'gercek')) hata('Tasfiye şirket ve kooperatifler içindir; şahıs işletmesinin kapanışı için "Kayıt silme (terkin)" işlemini seçin.', 'islem');
    if (sermayeGerekli(tur, islem) && !(g.sermaye > 0 && g.sermaye <= 1e13)) hata('Sermaye tutarını girin (kuruluşta esas sermaye, artırımda artırılan tutar).', 'sermaye');
    if (!tamSayi(g.kelime, 1000000)) hata('İlan kelime sayısı 0 veya daha büyük bir tam sayı olmalı (en çok 1.000.000).', 'kelime');
    if (!tamSayi(g.temsilci, 1000)) hata('Temsilci sayısı 0 ile 1.000 arasında bir tam sayı olmalı.', 'temsilci');
    if (!tamSayi(g.imza, 1000)) hata('İmza beyanı verecek kişi sayısı 0 ile 1.000 arasında bir tam sayı olmalı.', 'imza');
    if (!(g.oda_ucret >= 0 && g.oda_ucret <= 1e13 && g.oda_kayit >= 0 && g.oda_kayit <= 1e13)) hata('Oda ücretleri 0 veya daha büyük olmalı.', 'oda_ucret');
    const grup = (tur === 'gercek' || tur === 'kooperatif') ? 'gercek' : ((tur === 'kollektif' || tur === 'komandit') ? 'sahis' : 'sermaye');
    const ss = tur === 'limited' || tur === 'anonim';
    const istisna = (islem === 'kurulus' && (ss || tur === 'kooperatif')) || islem === 'sermaye_artirimi' || islem === 'pay_devri';
    const tescilVar = (islem === 'kurulus' && !istisna) || islem === 'sube' || islem === 'merkez_nakli';
    const harc_tescil = tescilVar ? p['ts_harc_tescil_' + grup] : 0;
    const temsilci_uygulanan = (islem === 'temsilci' || islem === 'tasfiye' || (islem === 'sube' && tur !== 'gercek') || (islem === 'kurulus' && grup === 'sahis')) ? g.temsilci : 0;
    const harc_temsilci = r2(p['ts_harc_temsilci_' + grup] * temsilci_uygulanan);
    const harc_degisiklik = (islem === 'degisiklik' || islem === 'tasfiye') ? p['ts_harc_degisiklik_' + grup] : 0;
    const harc_terkin = islem === 'terkin' ? p['ts_harc_terkin_' + grup] : 0;
    const harc_toplam = r2(harc_tescil + harc_temsilci + harc_degisiklik + harc_terkin);
    const tasdikname = tescilVar ? p.ts_harc_tasdikname : 0;
    let birim;
    if (tur === 'kooperatif' && g.kadin_koop === 1) birim = 0;
    else if (tur === 'gercek' && (islem === 'kurulus' || islem === 'terkin')) birim = 0;
    else if (tur === 'kooperatif') birim = islem === 'kurulus' ? p.ttsg_kelime_koop_kurulus : p.ttsg_kelime_koop;
    else birim = islem === 'kurulus' ? p.ttsg_kelime_sirket_kurulus : p.ttsg_kelime_sirket;
    const ttsg_ilan = (tur === 'gercek' && islem === 'kurulus') ? p.ttsg_gercek_baslama : r2(g.kelime * birim);
    const rekabet_matrah = (ss && (islem === 'kurulus' || islem === 'sermaye_artirimi')) ? g.sermaye : 0;
    const rekabet_payi = r2(rekabet_matrah * p.rekabet_payi_onbinde / 10000);
    const resmi_toplam = r2(harc_toplam + tasdikname + ttsg_ilan + rekabet_payi);
    const ito = g.oda === 'ito', kt = islem === 'kurulus' && istisna;
    const oda_kurulus_tasdik = ito && kt ? p.ito_kurulus_tasdik : 0, oda_defter_tasdik = ito && kt ? p.ito_defter_tasdik : 0;
    const oda_islem_ucreti = ito && (islem === 'sermaye_artirimi' || islem === 'pay_devri') ? p.ito_islem_ucreti : 0;
    const oda_ilan_gideri = ito ? p.ito_ilan_gideri : 0, oda_imza = ito ? r2(g.imza * p.ito_imza_beyani) : 0;
    const oda_hizmet = ito ? r2(oda_kurulus_tasdik + oda_defter_tasdik + oda_islem_ucreti + oda_ilan_gideri + oda_imza) : g.oda_ucret;
    const asgari_sermaye = tur === 'anonim' ? p.asgari_sermaye_anonim : (tur === 'limited' ? p.asgari_sermaye_limited : 0);
    return { istisna_123: istisna ? 1 : 0, harc_tescil, temsilci_uygulanan, harc_temsilci, harc_degisiklik, harc_terkin, harc_toplam, tasdikname,
      ttsg_birim: birim, ttsg_ilan, rekabet_matrah, rekabet_payi, resmi_toplam, oda_kurulus_tasdik, oda_defter_tasdik, oda_islem_ucreti,
      oda_ilan_gideri, oda_imza, oda_hizmet, oda_kayit_ucreti: g.oda_kayit, genel_toplam: r2(resmi_toplam + oda_hizmet + g.oda_kayit),
      oda_kayit_alt: r2(p.asgari_ucret_brut * p.oda_kayit_alt_orani / 100), oda_kayit_ust: r2(p.asgari_ucret_brut * p.oda_kayit_ust_orani / 100),
      asgari_sermaye, asgari_alti: (islem === 'kurulus' && ss && g.sermaye < asgari_sermaye) ? 1 : 0,
      damga_istisna: (ss && (islem === 'kurulus' || islem === 'sermaye_artirimi' || islem === 'pay_devri')) ? 1 : 0 };
  };

  const FR = window.Formul ? window.Formul.arac('sirketkurulus') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'islem').split(',')[0]; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  // Calculator::notlar
  const notMetin = (g, r) => {
    const tur = g.tur, islem = g.islem, n = [];
    if (r.asgari_alti > 0) n.push('Sermaye, ' + (tur === 'anonim' ? 'anonim' : 'limited') + ' şirketin asgari sermayesinin (' + C.tl(r.asgari_sermaye) + ' TL) altında; bu sermayeyle kuruluş tescil edilmez.');
    if (r.istisna_123 > 0) n.push(islem === 'kurulus'
      ? 'Kuruluş işlemleri Harçlar Kanunu md. 123/2 uyarınca ticaret sicili harcından müstesnadır; İstanbul Ticaret Odası kuruluşta müdür (temsilci) tescili için de harç almaz.'
      : 'Bu işlem Harçlar Kanunu md. 123/2 uyarınca ticaret sicili harcından müstesnadır; yalnız ilan ve oda ücretleri ödenir.');
    const ilanli = !(tur === 'gercek' && (islem === 'kurulus' || islem === 'terkin')) && !(tur === 'kooperatif' && g.kadin_koop === 1);
    if (ilanli && g.kelime === 0) n.push('İlan kelime sayısını girmediğiniz için TTSG ilan ücreti 0 hesaplandı. Kelime sayısını ilan metninden ya da sicil müdürlüğünün ön incelemesinden öğrenin.');
    if (r.temsilci_uygulanan === 0 && (islem === 'temsilci' || islem === 'tasfiye' || (islem === 'sube' && tur !== 'gercek') || (islem === 'kurulus' && (tur === 'kollektif' || tur === 'komandit')))) {
      n.push('Temsilci sayısı 0 girildi; bu işlemde en az bir temsilci (müdür, şube müdürü ya da tasfiye memuru) tescil edilir ve kişi başına temsilci harcı alınır.');
    }
    if (tur === 'gercek' && islem === 'terkin') n.push('İşin bırakılmasına ilişkin terk ilanı TTSG\'de ücretsiz yayımlanır (5174 sayılı Kanun md. 10).');
    else if (tur === 'gercek' && islem !== 'kurulus') n.push('Gerçek kişinin ticarete başlama dışındaki ilanları için İTO tablosunda ayrı birim fiyat yoktur; şirket ilanı birim fiyatı uygulandı. Sicil müdürlüğünden teyit edin.');
    if (islem === 'kurulus' && (tur === 'kollektif' || tur === 'komandit')) n.push('Kollektif ve komandit şirket sözleşmesi Damga Vergisi Kanunu (2) sayılı tablo IV-16 istisnasının kapsamında değildir; sermaye tutarı içeren sözleşme (1) sayılı tablodaki nispi damga vergisine tabi olabilir. Bu araç damga vergisini hesaplamaz; vergi dairesinden teyit edin.');
    if (islem === 'kurulus' && (tur === 'kollektif' || tur === 'komandit')) n.push('Kollektif ve komandit şirket kuruluş ilanına şirket kuruluş ilanı birim fiyatı uygulandı. Sermayesi paylara bölünmüş komandit şirketin kuruluşu harçtan müstesnadır; bu hesap adi komandit şirket içindir.');
    if (islem === 'tasfiye') n.push('Tasfiyeye giriş, değişiklik harcı ve tasfiye memuru başına temsilci harcıyla hesaplandı (İTO tablosunda ayrı satır yok). Alacaklılara çağrı ilanının kelimelerini ilan kelime sayısına ekleyin; ilan ücreti bir kez alınır, ilan üç kez yayımlanır.');
    if (g.oda === 'diger') n.push('Oda hizmet ücretleri odadan odaya değişir; girdiğiniz tutar kullanıldı. Harç, belge harcı, TTSG ilan ücreti ve Rekabet Kurumu payı tüm Türkiye\'de aynıdır.');
    return n;
  };

  const gorunum = (g) => {
    root.querySelector('[data-sermaye-alan]').hidden = !sermayeGerekli(g.tur, g.islem);
    root.querySelector('[data-kadin-koop]').hidden = g.tur !== 'kooperatif';
    root.querySelector('[data-ito]').hidden = g.oda !== 'ito';
    root.querySelector('[data-diger]').hidden = g.oda !== 'diger';
    root.querySelectorAll('[data-ito-satir]').forEach((tr) => { tr.hidden = g.oda !== 'ito'; });
  };

  const calc = (gonderim) => {
    const g = girdi();
    gorunum(g);
    C.clearErrors(f);
    PARA.concat(['genel_toplam2', 'damga']).forEach((k) => out(k, '—'));
    out('temsilci_uygulanan', '—');
    notlar.replaceChildren();
    // Sermaye gereken işlemde alan boşken yazarken hata gösterilmez; gönderimde gösterilir.
    if (!gonderim && sermayeGerekli(g.tur, g.islem) && f.sermaye.value.trim() === '') return;
    let r;
    try { r = formul(g) || kod(g, P()); } catch (e) { C.markErrors(f, e.alan, e.message); return; }
    PARA.forEach((k) => out(k, money(r[k])));
    out('genel_toplam2', money(r.genel_toplam));
    out('damga', r.damga_istisna > 0 ? '0,00 TL (istisna)' : 'Hesaba dahil değil');
    out('temsilci_uygulanan', C.fmt(r.temsilci_uygulanan));
    out('oda_kayit_alt', C.tl(r.oda_kayit_alt));
    out('oda_kayit_ust', C.tl(r.oda_kayit_ust));
    notlar.replaceChildren(...notMetin(g, r).map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
  };

  f.addEventListener('input', () => calc(false));
  f.addEventListener('change', () => calc(false));
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(true); });
  if (root.querySelector('[data-o="genel_toplam"]').textContent.trim() !== '—') calc(false);
})();
