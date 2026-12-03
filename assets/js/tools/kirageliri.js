/* kirageliri aracı istemci hesabı — app/tools/kirageliri/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/kirageliri/Calculator.php (hesapla, form) ile birebir aynı hesap ve aynı metinler.
  const root = document.querySelector('[data-kira]'); if (!root || !window.Calc) return;
  const { num, tl, round2 } = window.Calc;
  let P = {}; try { P = JSON.parse(document.getElementById('kira-params').textContent || '{}'); } catch (_) { P = {}; }
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const T = (n) => tl(n) + '\u00a0TL';
  // Sonuç tablosu tutarı: sunucudaki $sgn ile aynı (negatif/indirim "−", yuvarlanmış sıfır işaretsiz)
  const S = (n, ded) => { const r = round2(n) * (ded ? -1 : 1); return (r < 0 ? '−' : '') + tl(Math.abs(r)) + '\u00a0TL'; };
  const fmt = (n) => { const s = n.toLocaleString('tr-TR', { maximumFractionDigits: 2 }); return s; };
  const KEYS = ['konutDahil', 'isyeriDahil', 'msiDahil', 'istisna', 'vergiyeTabi', 'gider', 'safi', 'digerBeyan', 'matrah', 'hesaplanan', 'mahsup', 'odenecek', 'odenecek2', 'iade', 'taksit1', 'taksit2'];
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
  // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/kirageliri/formul.json); yoksa ya da hata verirse aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('kirageliri') : null;
  const CIKTI = ['stopaj', 'toplamGayrisafi', 'kontrol', 'stopajsizDahil', 'msiDahil', 'istisna', 'konutDahil', 'isyeriDahil', 'hasilat', 'vergiyeTabi', 'gider',
    'giderFazlasi', 'safi', 'digerBeyan', 'matrah', 'hesaplanan', 'mahsup', 'odenecek', 'iade', 'taksit1', 'taksit2', 'beyanVar', 'istisnaYok', 'sinirAsildi',
    'konutIstisnasi', 'konutAsan', 'stopajsizToplam', 'stopajsizBeyan', 'isyeriBeyan'];
  const formulden = (g, p) => {
    if (!FR) return null; // götürü oran: sunucu p.goturu = formüldeki param.kira_goturu_gider_orani (aynı dönem)
    const r = FR.hesapla({ konut: g.konut, isyeri: g.isyeri, stopajli: g.stopajli ? 1 : 0, stopajsiz: g.stopajsiz ?? 0, stopaj_girildi: g.stopaj == null ? 0 : 1,
      stopaj: g.stopaj ?? 0, gider: g.gider === 'gercek' ? 'gercek' : 'goturu', gercek_gider: g.gercekGider, ticari: g.ticari ? 1 : 0, diger_gayrisafi: g.digerGayrisafi,
      msi: g.msi ?? 0, diger_beyan: g.digerBeyan, diger_kesinti: g.digerKesinti, konut_istisna: p.konutIstisna, stopajsiz_sinir: p.stopajsizSinir,
      stopaj_orani: p.stopajOran, gelir_siniri: p.gelirSiniri, stopajli_sinir: p.stopajliSinir,
      tarife: p.tarife.map((t) => ({ ust: t[0] === null ? null : t[0], oran: t[1] })) }, window.Calc.params);
    return r && CIKTI.every((k) => typeof r[k] === 'number') ? r : null;
  };
  const hesapla = (g, p) => {
    let konut = g.konut, isyeri = g.isyeri, stopajli = g.stopajli;
    let stopaj = stopajli ? (g.stopaj ?? isyeri * p.stopajOran / 100) : 0;
    let stopajliKira = stopajli ? isyeri : 0, stopajsizIsyeri = (stopajli ? 0 : isyeri) + (g.stopajsiz ?? 0), digerBeyan = g.digerBeyan, msi = g.msi ?? 0;
    let toplamGayrisafi = konut + stopajliKira + stopajsizIsyeri + Math.max(g.digerGayrisafi, digerBeyan + msi);
    let sinirAsildi = konut > p.konutIstisna && toplamGayrisafi > p.gelirSiniri, istisnaYok = g.ticari || sinirAsildi;
    let istisna = istisnaYok ? 0 : Math.min(konut, p.konutIstisna), konutAsan = konut - istisna;
    // GVK 86/1: konutun istisnayı aşan kısmı hep beyan edilir; 86/1-d sınırı stopajsız işyeri kirası + stopajsız menkul sermaye
    // iradı toplamına uygulanır (aşarsa ikisi de beyana ve 86/1-c kontrolüne girer); stopajlı 86/1-c kontrolü
    let konutDahil = konutAsan > 0, stopajsizToplam = stopajsizIsyeri + msi, stopajsizIsyeriDahil = stopajsizToplam > p.stopajsizSinir;
    let msiDahil = stopajsizIsyeriDahil ? msi : 0;
    let kontrol = stopajliKira + (konutDahil ? konutAsan : 0) + (stopajsizIsyeriDahil ? stopajsizToplam : 0) + digerBeyan;
    let isyeriDahil = stopajliKira > 0 && kontrol > p.stopajliSinir;
    let beyan = konutDahil || stopajsizIsyeriDahil || isyeriDahil;
    let ticariBelirsiz = g.ticari && konut > 0 && (konut + stopajsizToplam <= p.stopajsizSinir || (stopajsizToplam > 0 && !stopajsizIsyeriDahil));
    let hasilat = (konutDahil ? konut : 0) + (stopajsizIsyeriDahil ? stopajsizIsyeri : 0) + (isyeriDahil ? stopajliKira : 0);
    let uygulananIstisna = konutDahil ? istisna : 0, vergiyeTabi = hasilat - uygulananIstisna;
    let gider = g.gider === 'gercek' ? (hasilat > 0 ? g.gercekGider * vergiyeTabi / hasilat : 0) : vergiyeTabi * p.goturu / 100;
    let oranlamaKarma = g.gider === 'gercek' && uygulananIstisna > 0 && hasilat > konut;
    let safi = Math.max(0, vergiyeTabi - gider), giderFazlasi = Math.max(0, gider - vergiyeTabi);
    let matrah = beyan ? safi + msiDahil + digerBeyan : 0, hesaplanan = beyan ? vergi(matrah, p.tarife) : 0;
    let mahsupStopaj = isyeriDahil ? stopaj : 0, mahsupDiger = beyan ? g.digerKesinti : 0;
    let fark = hesaplanan - mahsupStopaj - mahsupDiger, odenecek = Math.max(0, fark), iade = Math.max(0, -fark);
    let taksit1 = round2(odenecek / 2), taksit2 = round2(odenecek) - taksit1;
    // Yayındaki formülün sonuçları (varsa) koddaki hesabın yerine geçer; notlar aynı değerlerle üretilir.
    const F = formulden(g, p);
    if (F) {
      ({ stopaj, toplamGayrisafi, kontrol, hasilat, vergiyeTabi, gider, giderFazlasi, safi, matrah, hesaplanan, odenecek, iade, taksit1, taksit2 } = F);
      istisna = F.konutIstisnasi; konutAsan = F.konutAsan; stopajsizToplam = F.stopajsizToplam; uygulananIstisna = F.istisna; msiDahil = F.msiDahil;
      sinirAsildi = F.sinirAsildi === 1; stopajsizIsyeriDahil = F.stopajsizBeyan === 1; isyeriDahil = F.isyeriBeyan === 1; beyan = F.beyanVar === 1;
      istisnaYok = F.istisnaYok === 1; konutDahil = F.konutAsan > 0;
      ticariBelirsiz = g.ticari && konut > 0 && (konut + stopajsizToplam <= p.stopajsizSinir || (stopajsizToplam > 0 && !stopajsizIsyeriDahil));
      oranlamaKarma = g.gider === 'gercek' && uygulananIstisna > 0 && hasilat > konut;
    }
    const y = String(p.yil), notlar = [];
    if (konut > 0) {
      if (g.ticari) notlar.push('Ticari, zirai veya mesleki kazanç beyan etme zorunluluğu olduğu için konut kira istisnası uygulanmadı.');
      else if (sinirAsildi) notlar.push('Gelirlerinizin gayrisafi toplamı (' + T(toplamGayrisafi) + ') ' + y + ' için ' + T(p.gelirSiniri) + ' sınırını aştığı için konut kira istisnası uygulanmadı.');
      else if (konutAsan <= 0) notlar.push('Konut kira geliriniz ' + y + ' istisna tutarı olan ' + T(p.konutIstisna) + ' altında kaldığı için beyan edilmez.');
      else notlar.push('Konut kira gelirinin ' + T(istisna) + ' tutarındaki kısmı istisnadır; istisnayı aşan ' + T(konutAsan) + ' beyan edilir.');
    }
    if (ticariBelirsiz) notlar.push('İstisna uygulanmayan konut kirasının stopajsız kira gelirleri için ' + T(p.stopajsizSinir) + ' beyan sınırı (GVK 86/1-d) kapsamında değerlendirilip değerlendirilmeyeceği belirsizdir; araç konut kirasını beyana dahil eder. Beyandan önce kontrol edin.');
    if (stopajliKira > 0) {
      notlar.push(isyeriDahil
        ? 'Stopajlı işyeri kirası ile beyana dahil edilen diğer gelirlerin toplamı (' + T(kontrol) + ') ' + T(p.stopajliSinir) + ' sınırını aştığı için işyeri kirası beyana dahil edildi; kesilen ' + T(stopaj) + ' stopaj mahsup edildi.'
        : 'Stopajlı işyeri kirası ile beyana dahil edilen diğer gelirlerin toplamı (' + T(kontrol) + ') ' + T(p.stopajliSinir) + ' sınırını aşmadığı için işyeri kirası beyan edilmez; kesilen ' + T(stopaj) + ' stopaj nihai vergidir.');
    }
    if (stopajsizToplam > 0) {
      const ad = msi > 0
        ? (stopajsizIsyeri > 0 ? 'Stopaj kesilmeyen işyeri kirası ile menkul sermaye iradının toplamı' : 'Stopaj kesilmeyen menkul sermaye iradı')
        : 'Stopaj kesilmeyen işyeri kirası';
      notlar.push(stopajsizIsyeriDahil
        ? ad + ' (' + T(stopajsizToplam) + ') ' + y + ' beyan sınırı olan ' + T(p.stopajsizSinir) + ' tutarını aştığı için beyana dahil edildi'
          + (msi > 0 ? '; menkul sermaye iradı gider düşülmeden matraha eklendi.' : '.')
        : ad + ' (' + T(stopajsizToplam) + ') ' + T(p.stopajsizSinir) + ' beyan sınırını aşmadığı için beyan edilmez; başka gelir nedeniyle beyanname verilse de beyannameye ve stopajlı kira sınırı kontrolüne dahil edilmez (GVK 86/1-d).'
          + (msi > 0 ? '' : ' Stopaj kesilmeyen menkul sermaye iradınız varsa sınır kira ile bu gelirin toplamına uygulanır.'));
    }
    if (oranlamaKarma) notlar.push('Konut ve işyeri kirası birlikte beyan edildiği için gerçek gider toplam hasılata göre oranlandı. GİB\'in resmî örneği yalnız konut içerir; işyerine özgü giderler de oranlamaya girdiği için indirilebilir gider düşük çıkabilir. Beyandan önce kontrol edin.');
    if (giderFazlasi > 0) notlar.push('Gerçek giderler vergiye tabi hasılatı ' + T(giderFazlasi) + ' aşıyor; bu fazla izleyen 5 yılın kira gelirinden düşülebilir (konut iktisap bedelinin %5\'i ve kirada oturulan konut bedelinden doğan kısım hariç).');
    if (iade > 0) notlar.push('Mahsup edilen kesintiler hesaplanan vergiyi aştığı için ' + T(iade) + ' iade veya mahsup yoluyla geri alınabilir.');
    const mesaj = !beyan
      ? 'Beyan gerekmez: girdiğiniz bilgilere göre ' + y + ' kira gelirleriniz için yıllık beyanname vermeniz gerekmez.'
      : hasilat > 0
        ? 'Beyan gerekir: ' + y + ' kira gelirinizi ' + (p.yil + 1) + ' yılı Mart ayında yıllık gelir vergisi beyannamesiyle beyan etmeniz gerekir.'
        : 'Beyan gerekir: ' + y + ' kira gelirleriniz beyan dışında kalır, ancak stopaj kesilmeyen menkul sermaye iradınızı ' + (p.yil + 1) + ' yılı Mart ayında yıllık gelir vergisi beyannamesiyle beyan etmeniz gerekir.';
    if (F) return { beyan, mesaj, notlar, konutDahil: F.konutDahil, isyeriDahil: F.isyeriDahil, msiDahil, istisna: uygulananIstisna, vergiyeTabi, gider, safi,
      digerBeyan: F.digerBeyan, matrah, hesaplanan, mahsup: F.mahsup, odenecek, iade, taksit1, taksit2 };
    return { beyan, mesaj, notlar, konutDahil: konutDahil ? konut : 0, isyeriDahil: (isyeriDahil ? stopajliKira : 0) + (stopajsizIsyeriDahil ? stopajsizIsyeri : 0), msiDahil,
      istisna: uygulananIstisna, vergiyeTabi, gider, safi, digerBeyan: beyan ? digerBeyan : 0, matrah, hesaplanan, mahsup: mahsupStopaj + mahsupDiger, odenecek, iade, taksit1, taksit2 };
  };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #kirageliri-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('kirageliri-hata'));
  const inv = (names) => names.forEach((n) => { const x = f.elements[n]; if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['kirageliri-hata-js'].concat(strip(x)).join(' ')); });
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const dd = strip(x); dd.length ? x.setAttribute('aria-describedby', dd.join(' ')) : x.removeAttribute('aria-describedby'); });
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const clear = () => { KEYS.forEach((k) => set(k, '—')); root.querySelector('[data-o-beyan]').hidden = true; root.querySelector('[data-o-notlar]').hidden = true; };
  const paramNot = (p) => p.yil + ' gelirleri: konut istisnası ' + tl(p.konutIstisna) + '\u00a0TL, istisna gelir sınırı ' + tl(p.gelirSiniri)
    + '\u00a0TL (ücret tarifesi 3. dilim), stopajlı işyeri beyan sınırı ' + tl(p.stopajliSinir) + '\u00a0TL (ücret dışı tarife 2. dilim), stopajsız beyan sınırı '
    + tl(p.stopajsizSinir) + '\u00a0TL, stopaj %' + fmt(p.stopajOran) + ', götürü gider %' + fmt(p.goturu)
    + '. Taksit son günleri: ' + p.taksit1 + ' ve ' + p.taksit2 + ' (hafta sonu kaydırılır, resmî tatiller dikkate alınmaz).';
  const calc = () => {
    if (FR && FR.sunucuda) return; // süre sınırı: hesap sunucuda (form gönderilir)
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ valid();
    const p = P[f.yil.value] || P[Object.keys(P)[0]]; if (!p) return;
    root.querySelector('[data-o-param]').textContent = paramNot(p);
    root.querySelector('[data-o-t1]').textContent = p.taksit1; root.querySelector('[data-o-t2]').textContent = p.taksit2;
    const gercek = radio('gider') === 'gercek';
    root.querySelector('[data-o-gider-ad]').textContent = gercek ? 'Gerçek gider (indirilebilir kısım)' : 'Götürü gider (%15)';
    const fail = (m, names) => { err.textContent = m; err.hidden = false; inv(names); clear(); };
    if (!f.konut.value.trim() && !f.isyeri.value.trim() && !f.isyeri_stopajsiz.value.trim()) return clear();
    const n = {};
    ['konut', 'isyeri', 'isyeri_stopajsiz', 'stopaj', 'gercek_gider', 'diger_gayrisafi', 'msi_stopajsiz', 'diger_beyan', 'diger_kesinti'].forEach((k) => { n[k] = num(f.elements[k].value); });
    const ks = Object.keys(n);
    const bad = ks.filter((k) => n[k] !== null && Number.isNaN(n[k]));
    if (bad.length) return fail('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 240.000,00).', bad);
    const neg = ks.filter((k) => n[k] !== null && n[k] < 0);
    if (neg.length) return fail('Tutarlar negatif olamaz.', neg);
    const big = ks.filter((k) => n[k] !== null && n[k] > 1e12);
    if (big.length) return fail('Tutar en fazla 1.000.000.000.000\u00a0TL olabilir.', big);
    if (!((n.konut ?? 0) > 0) && !((n.isyeri ?? 0) > 0) && !((n.isyeri_stopajsiz ?? 0) > 0)) return fail('Konut veya işyeri kira gelirini girin (0\'dan büyük olmalı).', ['konut', 'isyeri', 'isyeri_stopajsiz']);
    if (n.stopaj !== null && n.stopaj > 0 && !((n.isyeri ?? 0) > 0)) return fail('Kesilen stopaj yalnız stopajlı işyeri kirası için girilir.', ['stopaj']);
    if (n.stopaj !== null && n.stopaj > (n.isyeri ?? 0)) return fail('Kesilen stopaj, işyeri brüt kirasından büyük olamaz.', ['stopaj']);
    if (gercek && n.gercek_gider === null) return fail('Gerçek gider yönteminde gider toplamını girin (gider yoksa 0 yazın).', ['gercek_gider']);
    let r;
    try {
      r = hesapla({ konut: n.konut ?? 0, isyeri: n.isyeri ?? 0, stopajsiz: n.isyeri_stopajsiz ?? 0, stopajli: true, stopaj: n.stopaj, gider: gercek ? 'gercek' : 'goturu', gercekGider: n.gercek_gider ?? 0,
        ticari: f.ticari.checked, digerGayrisafi: n.diger_gayrisafi ?? 0, msi: n.msi_stopajsiz ?? 0, digerBeyan: n.diger_beyan ?? 0, digerKesinti: n.diger_kesinti ?? 0 }, p);
    } catch (x) { // yayındaki formülün doğrulaması: mesaj + formülün "alan" anahtarı
      if (window.Formul && x instanceof window.Formul.DogrulamaHatasi) return fail(x.message, x.alan ? String(x.alan).split(',') : []);
      throw x;
    }
    ['konutDahil', 'isyeriDahil', 'msiDahil', 'vergiyeTabi', 'safi', 'digerBeyan', 'matrah', 'hesaplanan', 'odenecek', 'iade', 'taksit1', 'taksit2'].forEach((k) => set(k, S(r[k])));
    set('odenecek2', S(r.odenecek)); ['istisna', 'gider', 'mahsup'].forEach((k) => set(k, S(r[k], true)));
    const b = root.querySelector('[data-o-beyan]'); b.textContent = r.mesaj; b.hidden = false;
    const ul = root.querySelector('[data-o-notlar]');
    ul.replaceChildren(...r.notlar.map((t) => { const li = document.createElement('li'); li.textContent = t; return li; })); ul.hidden = r.notlar.length === 0;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.konut.value || f.isyeri.value || f.isyeri_stopajsiz.value) calc();
});
