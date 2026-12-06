/* Asgari Kurumlar Vergisi — app/tools/asgarikv/Calculator.php ve app/tools/kurumlarvergisi/Calculator.php (hesapla) ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-asgarikv]');
  if (!root || !window.Calc) return;
  const { num, tl, round2 } = window.Calc;
  let P = {}; try { P = JSON.parse(document.getElementById('asgarikv-js').textContent || '{}'); } catch (_) { P = {}; }
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const S = (n, ded) => { const r = round2(n) * (ded ? -1 : 1); return (r < 0 ? '−' : '') + tl(Math.abs(r)) + '\u00a0TL'; };
  const T = (n) => tl(round2(n)) + '\u00a0TL';
  const fmt = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 2 });
  const radio = (n) => { const el = f.elements[n]; return el ? el.value : undefined; }; // radyo grubu (RadioNodeList) ve select için ortak
  const KEYS = ['fark', 'kurumKazanci', 'istisnaAsgari', 'gecmisZarar', 'istisnaDiger', 'matrah', 'hesaplanan', 'asgariMatrah', 'asgariBrut', 'vazgecilen', 'asgariNet', 'tahakkuk', 'esik', 'tampon', 'efektif'];
  const BOS = 'Tutarları girin; hesaplanan vergi ile asgari vergi karşılaştırılır.';

  // Kurumlarvergisi\Calculator::hesapla (halka arz yok, muafiyet yok, mahsup yok) + eşik/tampon
  // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/asgarikv/formul.json); yoksa ya da hata verirse aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('asgarikv') : null;
  const CIKTI = ['kurumKazanci', 'istisnaAsgari', 'gecmisZarar', 'istisnaDiger', 'donemZarari', 'matrah', 'oran', 'vazgecilen', 'hesaplanan',
    'asgariZarar', 'asgariMatrah', 'asgariBrut', 'asgariNet', 'fark', 'tahakkuk', 'esik', 'tampon', 'efektif'];
  const hesapla = (g, p) => {
    if (FR) {
      const r = FR.hesapla({ ticari: g.ticari, kkeg: g.kkeg, istisna_asgari: g.istisnaAsgari, gecmis_zarar: g.gecmisZarar, istisna_diger: g.istisnaDiger,
        kurum: g.kurum, ihracat: g.ihracat, uretim: g.uretim, zarar_asgari: g.zararAsgari ? 1 : 0, genel_oran: p.genel, finans_oran: p.finans,
        asgari_oran: p.asgari, ihracat_puan: p.ihracat, uretim_puan: p.uretim }, window.Calc.params);
      if (r && CIKTI.every((k) => typeof r[k] === 'number')) return Object.assign({}, r, { devrede: r.fark > 0 });
    }
    return hesaplaKod(g, p);
  };
  const hesaplaKod = (g, p) => {
    const kurumKazanci = g.ticari + g.kkeg, b = kurumKazanci - g.istisnaAsgari;
    let gzKul = 0, diKul = 0, matrah = 0, donemZarari = 0;
    if (b > 0) { gzKul = Math.min(b, g.gecmisZarar); const c = b - gzKul; diKul = Math.min(c, g.istisnaDiger); matrah = c - diKul; } else { donemZarari = -b; }
    const oran = g.kurum === 'genel' ? p.genel : p.finans;
    // Matrahı aşarsa önce puanı yüksek olan (Kurumlarvergisi\Calculator::sayisal): 2026'ya kadar ihracat, 2027+ üretim
    const uOnce = p.uretim > p.ihracat, ur = uOnce ? Math.min(g.uretim, matrah) : Math.min(g.uretim, matrah - Math.min(g.ihracat, matrah));
    const ihr = Math.min(g.ihracat, matrah - (uOnce ? ur : 0));
    const vazgecilen = ihr * p.ihracat / 100 + ur * p.uretim / 100;
    const hesaplanan = matrah * oran / 100 - vazgecilen;
    const asgariZarar = g.zararAsgari ? gzKul : 0, asgariMatrah = Math.max(0, kurumKazanci - g.istisnaAsgari - asgariZarar), asgariBrut = asgariMatrah * p.asgari / 100;
    const asgariNet = Math.max(0, asgariBrut - vazgecilen), tahakkuk = Math.max(hesaplanan, asgariNet), fark = tahakkuk - hesaplanan;
    const esik = oran > 0 ? asgariBrut * 100 / oran : 0;
    return { kurumKazanci, istisnaAsgari: g.istisnaAsgari, gecmisZarar: gzKul, istisnaDiger: diKul, donemZarari, matrah, oran, vazgecilen, hesaplanan,
      asgariZarar, asgariMatrah, asgariBrut, asgariNet, fark, tahakkuk, devrede: fark > 0, esik, tampon: matrah - esik,
      efektif: kurumKazanci > 0 ? tahakkuk / kurumKazanci * 100 : 0 };
  };
  const ozet = (r, kapsam) => {
    const vergi = kapsam === 'gecici' ? 'geçici vergi' : 'kurumlar vergisi';
    if (r.kurumKazanci <= 0 || r.asgariNet <= 0) return 'Asgari kurumlar vergisi doğmuyor: indirim ve istisnalar düşülmeden önceki kurum kazancı veya asgari matrah sıfır.';
    if (r.devrede) return 'Asgari vergi devrede: hesaplanan ' + vergi + ' asgari vergiden ' + T(r.fark) + ' düşük; tahakkuk ' + T(r.tahakkuk) + ' olur.';
    return 'Asgari vergi devrede değil: hesaplanan ' + vergi + ' asgari vergiyi ' + T(r.hesaplanan - r.asgariNet) + ' aşıyor. Matrah ' + T(r.esik) + ' altına inerse asgari vergi uygulanır.';
  };
  const paramNot = (p) => p.yil + ' hesap dönemi: asgari kurumlar vergisi %' + fmt(p.asgari) + ', genel oran %' + fmt(p.genel)
    + ', %' + fmt(p.finans) + ' oranlı kurumlar, ihracat ' + fmt(p.ihracat) + ' puan ve üretim ' + fmt(p.uretim) + ' puan indirim (kurumlar vergisi aracının parametreleri).' + (p.uretimNot || '');

  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('asgarikv-hata'));
  const inv = (names) => names.forEach((n) => { const x = f.elements[n]; if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['asgarikv-hata-js'].concat(strip(x)).join(' ')); });
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const clear = () => { KEYS.forEach((k) => set(k, '—')); set('ozet', BOS); };

  const calc = () => {
    err.hidden = true; valid();
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    const kapsam = radio('kapsam') === 'gecici' ? 'gecici' : 'yillik';
    root.querySelectorAll('[data-only-gecici]').forEach((el) => { el.hidden = kapsam !== 'gecici'; });
    const vEl = root.querySelector('[data-o-vergi]'); if (vEl) vEl.textContent = kapsam === 'gecici' ? 'geçici vergi' : 'kurumlar vergisi';
    const p = P[f.yil.value] || P[Object.keys(P)[0]]; if (!p) return;
    root.querySelector('[data-o-param]').textContent = paramNot(p);
    { const up = root.querySelector('[data-o-up]'), ip = root.querySelector('[data-o-ip]'); if (up) up.textContent = fmt(p.uretim); if (ip) ip.textContent = fmt(p.ihracat); }
    const fail = (m, names) => { clear(); err.textContent = m; err.hidden = false; inv(names); };
    const ks = ['ticari', 'kkeg', 'istisna_asgari', 'gecmis_zarar', 'istisna_diger', 'ihracat', 'uretim'], n = {};
    if (!ks.some((k) => f.elements[k].value.trim())) return clear(); // tüm alanlar boşsa sonuç yok; ana alan boş, diğeri doluysa hata

    ks.forEach((k) => { n[k] = num(f.elements[k].value); });
    const bad = ks.filter((k) => n[k] !== null && Number.isNaN(n[k]));
    if (bad.length) return fail('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000,00).', bad);
    const neg = ks.filter((k) => n[k] !== null && n[k] < 0);
    if (neg.length) return fail('Tutarlar negatif olamaz; dönem zararını "Zarar" seçeneğiyle girin.', neg);
    const big = ks.filter((k) => n[k] !== null && n[k] > 1e13);
    if (big.length) return fail('Tutar en fazla 10.000.000.000.000\u00a0TL olabilir.', big);
    if (n.ticari === null) return fail('Ticari bilanço kârını ya da zararını girin.', ['ticari']);
    const kurum = ['finans', 'yid'].includes(radio('kurum')) ? radio('kurum') : 'genel';
    if (p.uretimHata && kurum !== 'genel' && (n.uretim ?? 0) > 0) return fail(p.uretimHata, ['uretim']); // Kv::uretimHatasi (2027+ %30 oranlı kurumda üretim)
    const v = (k) => n[k] ?? 0;
    let r;
    try {
      r = hesapla({ ticari: radio('sonuc_turu') === 'zarar' ? -v('ticari') : v('ticari'), kkeg: v('kkeg'), istisnaAsgari: v('istisna_asgari'),
        gecmisZarar: v('gecmis_zarar'), istisnaDiger: v('istisna_diger'), kurum, ihracat: v('ihracat'), uretim: v('uretim'),
        zararAsgari: f.querySelector('input[type="checkbox"][name="zarar_asgari"]').checked }, p);
    } catch (x) { // yayındaki formülün doğrulaması: mesaj + formülün "alan" anahtarı
      if (window.Formul && x instanceof window.Formul.DogrulamaHatasi) return fail(x.message, x.alan ? String(x.alan).split(',') : []);
      throw x;
    }
    ['fark', 'kurumKazanci', 'matrah', 'hesaplanan', 'asgariMatrah', 'asgariBrut', 'asgariNet', 'tahakkuk', 'esik', 'tampon'].forEach((k) => set(k, S(r[k])));
    ['istisnaAsgari', 'gecmisZarar', 'istisnaDiger', 'vazgecilen'].forEach((k) => set(k, S(r[k], true)));
    set('efektif', '%' + tl(r.efektif));
    set('ozet', ozet(r, kapsam));
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
