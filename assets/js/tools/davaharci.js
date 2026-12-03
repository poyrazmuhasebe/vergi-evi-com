/* Dava Harcı Hesaplama — app/tools/davaharci/Calculator.php ile birebir aynı hesap (calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-davaharci]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('davaharci-js').textContent); } catch (_) { J = {}; }
  const P = J.P;
  if (!P) return;
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const money = (n) => C.tl(n) + ' TL';
  const r2 = C.round2;
  const hata = (msg, alan) => { const e = new Error(msg); e.alan = alan; return e; };
  const sn = (x) => (x === null || x === undefined ? -1 : (Number.isFinite(x) && Math.abs(x) <= 1e15 ? x : -2));
  const CIKTI = ['basvurma', 'nispi_harc', 'nispi_alt_uygulandi', 'pesin', 'vekalet_suret', 'vekalet_pulu_toplam', 'gider_avansi',
    'acilis_harc', 'acilis_toplam', 'islah_harci', 'karar_harci', 'odenen_pesin', 'bakiye', 'yol_basvuru', 'yol_karar', 'yol_toplam'];

  // Calculator::formulGirdisi ile aynı eşleme
  const girdi = (g) => ({
    asama: g.asama, mahkeme: g.mahkeme, tur: g.tur, sonuc: g.sonuc, yol: g.yol,
    deger: sn(g.deger), yeni_deger: sn(g.yeni_deger), taraf: sn(g.taraf), vekalet: sn(g.vekalet), tebligat: sn(g.tebligat),
    kabul: sn(g.kabul), odenen: sn(g.odenen),
    basvurma_harci: (J.MAHKEMELER || []).includes(g.mahkeme) ? P['basvurma_' + g.mahkeme] : 0,
    nispi_binde: P.nispi_binde, nispi_alt: P.nispi_alt, maktu_karar: P.maktu_karar, pesin_bolen: P.pesin_bolen, pesin_bolen_olum: P.pesin_bolen_olum,
    feragat_ilk_pay: P.feragat_ilk_pay, feragat_sonra_pay: P.feragat_sonra_pay, feragat_payda: P.feragat_payda,
    istinaf_basvuru: P.istinaf_basvuru, temyiz_basvuru: P.temyiz_basvuru, vekalet_suret_harci: P.vekalet_suret, vekalet_pulu: P.vekalet_pulu,
    avans_sabit: P.avans_sabit, avans_tebligat_kat: P.avans_tebligat_kat,
  });

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('davaharci') : null;
  const formul = (x) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(x, C.params); } catch (e) { throw hata(e.message, e.alan || 'deger'); }
    if (!R || !CIKTI.every((k) => typeof R[k] === 'number')) return null;
    return R;
  };

  const kod = (x) => {
    const tam = (v, a, b) => Math.floor(v) === v && v >= a && v <= b;
    const asama = x.asama, tur = x.tur;
    if (!J.ASAMALAR.includes(asama)) throw hata('Hesap aşamasını seçin.', 'asama');
    if (!J.TURLER.includes(tur)) throw hata('Dava türünü seçin.', 'tur');
    if (tur !== 'maktu' && asama !== 'kanun_yolu' && !(x.deger > 0 && x.deger <= 1e12)) throw hata('Dava değerini girin (0\'dan büyük, ör. 100.000,00).', 'deger');
    if (asama === 'acilis') {
      if (!J.MAHKEMELER.includes(x.mahkeme)) throw hata('Mahkemeyi seçin.', 'mahkeme');
      if (!tam(x.taraf, 2, 100)) throw hata('Taraf sayısı 2 ile 100 arasında tam sayı olmalı.', 'taraf');
      if (!tam(x.vekalet, 0, 50)) throw hata('Vekâletname sayısı 0 ile 50 arasında tam sayı olmalı.', 'vekalet');
      if (!(x.tebligat >= 0 && x.tebligat <= 100000)) throw hata('Tebligat ücreti 0 ile 100.000 TL arasında olmalı.', 'tebligat');
    }
    if (asama === 'islah') {
      if (tur === 'maktu') throw hata('Değeri belli olmayan davada ıslah harcı hesaplanmaz; dava türünü değiştirin.', 'tur');
      if (!(x.yeni_deger > x.deger && x.yeni_deger <= 1e12)) throw hata('Islah sonrası değer, dava değerinden büyük olmalı.', 'yeni_deger');
    }
    if (asama === 'karar') {
      if (!J.SONUCLAR.includes(x.sonuc)) throw hata('Karar sonucunu seçin.', 'sonuc');
      if (x.sonuc === 'kismen' && tur !== 'maktu' && !(x.kabul > 0 && x.kabul < x.deger)) throw hata('Kabul edilen tutar 0\'dan büyük ve dava değerinden küçük olmalı.', 'kabul');
      if (!(x.odenen === -1 || (x.odenen >= 0 && x.odenen <= 1e12))) throw hata('Ödenen peşin harç negatif olamaz.', 'odenen');
    }
    if (asama === 'kanun_yolu' && !J.YOLLAR.includes(x.yol)) throw hata('Kanun yolunu seçin.', 'yol');

    const acilis = asama === 'acilis', ky = asama === 'kanun_yolu';
    const basvurma = acilis ? x.basvurma_harci : 0;
    const bolen = tur === 'olum' ? x.pesin_bolen_olum : x.pesin_bolen;
    const nispiHam = tur === 'maktu' || ky ? 0 : r2(x.deger * x.nispi_binde / 1000);
    const nispiHarc = ky ? 0 : (tur === 'maktu' ? x.maktu_karar : Math.max(nispiHam, x.nispi_alt));
    const altUyg = !ky && tur !== 'maktu' && nispiHam < x.nispi_alt ? 1 : 0;
    const pesin = ky ? 0 : (tur === 'maktu' ? x.maktu_karar : r2(nispiHarc / bolen));
    const suret = acilis ? r2(x.vekalet * x.vekalet_suret_harci) : 0;
    const pulu = acilis ? r2(x.vekalet * x.vekalet_pulu) : 0;
    const avans = acilis ? r2(x.avans_tebligat_kat * x.taraf * x.tebligat + x.avans_sabit) : 0;
    const acilisHarc = acilis ? r2(basvurma + pesin + suret) : 0;
    const acilisToplam = acilis ? r2(acilisHarc + avans + pulu) : 0;
    const islah = asama === 'islah' ? r2(r2((x.yeni_deger - x.deger) * x.nispi_binde / 1000) / bolen) : 0;
    let karar = 0, odenen = 0, bakiye = 0;
    if (asama === 'karar') {
      const son = x.sonuc;
      const hukmedilen = son === 'kismen' ? x.kabul : x.deger;
      const kararNispi = tur === 'maktu' ? 0 : r2(hukmedilen * x.nispi_binde / 1000);
      if (tur === 'maktu' || son === 'ret') karar = x.maktu_karar;
      else if (son === 'feragat_ilk') karar = r2(nispiHarc * x.feragat_ilk_pay / x.feragat_payda);
      else if (son === 'feragat_sonra') karar = r2(nispiHarc * x.feragat_sonra_pay / x.feragat_payda);
      else karar = Math.max(kararNispi, x.nispi_alt);
      odenen = x.odenen < 0 ? pesin : x.odenen;
      bakiye = r2(karar - odenen);
    }
    let yb = 0, yk = 0, yt = 0;
    if (ky) { yb = x.yol === 'istinaf' ? x.istinaf_basvuru : x.temyiz_basvuru; yk = x.maktu_karar; yt = r2(yb + yk); }
    return { basvurma, nispi_harc: nispiHarc, nispi_alt_uygulandi: altUyg, pesin, vekalet_suret: suret, vekalet_pulu_toplam: pulu,
      gider_avansi: avans, acilis_harc: acilisHarc, acilis_toplam: acilisToplam, islah_harci: islah, karar_harci: karar, odenen_pesin: odenen,
      bakiye, yol_basvuru: yb, yol_karar: yk, yol_toplam: yt };
  };
  const hesapla = (g) => { const x = girdi(g); return formul(x) || kod(x); };

  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value || '';
  const n = (v, d) => { v = String(v).trim(); return v === '' ? d : C.num(v); };
  const GORUNUR = {
    mahkeme: ['acilis'], deger: ['acilis', 'islah', 'karar'], yeni_deger: ['islah'], sonuc: ['karar'], kabul: ['karar'], odenen: ['karar'],
    yol: ['kanun_yolu'], acilis: ['acilis'],
  };
  const show = (asama) => {
    root.querySelectorAll('[data-alan]').forEach((el) => { el.hidden = !(GORUNUR[el.dataset.alan] || []).includes(asama); });
    root.querySelectorAll('tr[data-a]').forEach((tr) => { tr.hidden = !tr.dataset.a.split(' ').includes(asama); });
    const kabul = f.elements.namedItem('kabul');
    if (kabul) kabul.closest('[data-alan]').hidden = asama !== 'karar' || f.sonuc.value !== 'kismen';
  };
  const bos = () => { CIKTI.forEach((k) => out(k, '—')); out('ana', '—'); out('not', ''); };
  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const calc = () => {
    clear();
    const asama = radio('asama');
    show(asama);
    const ana = (J.ANA || {})[asama] || J.ANA.acilis;
    out('ana_etiket', ana[1]); out('bakiye_etiket', 'Ödenecek bakiye karar harcı');
    if (f.deger.value.trim() === '' && f.tur.value !== 'maktu' && asama !== 'kanun_yolu') return bos();
    const g = { asama, mahkeme: f.mahkeme.value, tur: f.tur.value, sonuc: f.sonuc.value, yol: radio('yol'),
      deger: n(f.deger.value, null), yeni_deger: n(f.yeni_deger.value, null), taraf: n(f.taraf.value, 2), vekalet: n(f.vekalet.value, 0),
      tebligat: n(f.tebligat.value, P.tebligat), kabul: n(f.kabul.value, null), odenen: n(f.odenen.value, null) };
    try {
      const r = hesapla(g);
      CIKTI.forEach((k) => out(k, money(r[k])));
      const iade = asama === 'karar' && r.bakiye < 0;
      out('bakiye', money(Math.abs(r.bakiye)));
      if (iade) { out('bakiye_etiket', 'İade edilebilir tutar'); out('ana_etiket', 'İade edilebilir peşin harç fazlası'); }
      out('ana', money(Math.abs(r[ana[0]])));
      const not = [];
      if (r.nispi_alt_uygulandi === 1) not.push('Nispi harç alt sınırı (' + C.tl(P.nispi_alt) + ' TL) uygulandı; peşin harç bu tutarın payı olarak hesaplandı. Bazı mahkemeler peşin harcı da alt sınırdan istiyor; veznede teyit edin.');
      if (asama === 'acilis' && r.vekalet_pulu_toplam > 0) not.push('Baro vekâlet pulu (' + C.tl(r.vekalet_pulu_toplam) + ' TL) harç değildir; harçlar toplamına girmez, açılışta yatırılan toplama eklendi.');
      if (asama === 'acilis') not.push('Gider avansı ilk tebligat giderlerini karşılar; bilirkişi, tanık ve keşif için delil avansı ayrıca istenir.');
      if (asama === 'islah') not.push('Islah harcı, artırılan kısmın nispi harcının peşin payıdır; kalan kısım karar harcıyla birlikte alınır.');
      if (asama === 'karar') {
        if (iade) not.push('Karar harcından fazla ödenen peşin harç, istek üzerine iade edilir (HK md. 31).');
        else if (g.sonuc === 'feragat_ilk' || g.sonuc === 'feragat_sonra') not.push('Bakiyeyi kimin ödeyeceği karara bağlıdır: feragatte davacı, kabulde davalı, sulhte anlaşmaya göre.');
        else if (g.sonuc === 'tam' || g.sonuc === 'kismen') not.push('Bakiye karar harcı davalıya yükletilir ve kararın tebliğinden itibaren bir ay içinde ödenir (HK md. 28/a).');
        if (g.sonuc === 'kismen') not.push('Uygulamada reddedilen kısım için davacıdan ayrıca nispi harç alınmaz.');
      }
      if (asama === 'kanun_yolu') not.push('Başvuruda alınan maktu karar harcı uygulamaya göre eklendi. Esastan ret hâlinde nispi harç ayrıca istenebilir; tebligat giderleri ayrıca yatırılır.');
      out('not', not.join(' '));
    } catch (e) {
      if (!e.alan) throw e;
      bos(); err.textContent = e.message; err.hidden = false;
      const el = typeof e.alan === 'string' ? f.elements.namedItem(e.alan) : null;
      const x = el && typeof el.setAttribute === 'function' ? el : (el && el[0]) || null;
      if (x && typeof x.setAttribute === 'function') { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'davaharci-hata-js'); }
    }
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
