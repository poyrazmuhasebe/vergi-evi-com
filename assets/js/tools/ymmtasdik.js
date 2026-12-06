/* YMM Tasdik Ücreti Hesaplama — app/tools/ymmtasdik/Calculator.php ile birebir aynı girdi eşlemesi ve hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-ymmtasdik]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), notlar = root.querySelector('[data-notlar]');
  let V;
  try { V = JSON.parse(document.getElementById('ymmtasdik-data').textContent); } catch (_) { return; }
  const body = document.querySelector('[data-plan]'), wrap = document.querySelector('[data-plan-wrap]');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const has = (o, k) => Object.prototype.hasOwnProperty.call(o, k);
  const r2 = C.round2, tlx = (n) => C.tl(n) + ' TL', pc = (n) => '%' + C.fmt(n);
  const CIKTI = ['grup', 'il_azami', 'esas_matrah', 'nispi_ham', 'gv_indirimi', 'nispi', 'asgari_baz', 'insaat_artisi', 'asgari', 'il_indirim_nispi', 'nispi_il',
    'nispi_indirim_orani', 'nispi_indirim_tutari', 'nispi_son', 'asgari_il_indirimi', 'asgari_taban', 'asgari_uygulandi', 'maktu_birim', 'maktu_tutar',
    'maktu_il_indirimi', 'tarife_ucreti', 'sozlesmesiz_artis', 'raporsuz_indirimi', 'kist_oncesi', 'kist_indirimi', 'ucret', 'kdv_haric', 'kdv', 'stopaj', 'tahsil'];

  // Calculator::params (Tax::sayiParam + tablo doğrulaması)
  const sp = (k, d) => { const v = String(C.params[k] ?? '').trim().replace(',', '.'); const x = Number(v); return v !== '' && Number.isFinite(x) ? x : d; };
  const sayiMi = (x) => typeof x === 'number' && Number.isFinite(x);
  const dilimGecerli = (t) => {
    if (!Array.isArray(t) || !t.length) return false;
    let onceki = 0;
    return t.every((r, i) => {
      if (!Array.isArray(r) || r.length < 2 || !sayiMi(r[1])) return false;
      const son = i === t.length - 1;
      if (son ? r[0] !== null : (!sayiMi(r[0]) || r[0] <= onceki)) return false;
      if (!son) onceki = r[0];
      return true;
    });
  };
  const ciftGecerli = (t, metin) => Array.isArray(t) && t.length > 0 && t.every((r) => Array.isArray(r) && r.length >= 2 && sayiMi(r[1]) && (metin ? typeof r[0] === 'string' : sayiMi(r[0])));
  const params = () => {
    const p = {};
    Object.entries(V.skaler).forEach(([k, d]) => { p[k] = sp(k, d); });
    Object.entries(V.varsayilan).forEach(([k, d]) => {
      let t = null; try { t = JSON.parse(C.params[k] || ''); } catch (_) { t = null; }
      const ok = k.endsWith('_dilimleri') ? dilimGecerli(t) : ciftGecerli(t, k !== 'ymm_il_indirim_azami');
      p[k] = ok ? t : d;
    });
    return p;
  };
  const sayi = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const val = (n, d) => { const el = f.elements[n]; const v = el ? el.value.trim() : ''; return v === '' ? d : v; };
  const bit = (n) => (f.elements[n] && f.elements[n].checked ? 1 : 0);

  // Calculator::girdi
  const girdi = () => {
    const kip = radio('kip');
    const ni = f.nispi_indirim.value;
    return {
      kip: ['tam', 'kdv', 'maktu'].includes(kip) ? kip : 'tam', matrah: sayi(C.num(f.matrah.value)), mukellef: radio('mukellef') === 'gv' ? 'gv' : 'kv',
      insaat: bit('insaat'), ay: sayi(C.num(val('ay', '12'))), hasilat: bit('hasilat'), gayrifaal: bit('gayrifaal'), il: f.il.value.trim(),
      il_indirim: sayi(C.num(val('il_indirim', '0'))), nispi_indirim: V.nispi.includes(ni) ? ni : 'yok', sozlesmesiz: bit('sozlesmesiz'), raporsuz: bit('raporsuz'),
      kalem: f.kalem.value.trim(), adet: sayi(C.num(val('adet', '1'))), stopaj_istendi: bit('stopaj'), kdv_orani: V.kdv, stopaj_orani: V.stopaj,
    };
  };
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };
  // Degerlendirici::dilim
  const dilim = (m, t) => {
    let vergi = 0, onceki = 0;
    for (const [limit, oran] of t) {
      if (m <= 0) continue;
      const ust = limit === null ? m : Math.min(m, limit);
      if (ust > onceki) vergi += (ust - onceki) * oran / 100;
      if (limit === null || m <= limit) break;
      onceki = limit;
    }
    return vergi;
  };
  const bul = (t, k, yoksa) => { const r = t.find((x) => x[0] === k); return r ? r[1] : yoksa; };

  // Calculator::kod (yedek hesap)
  const kod = (g, p) => {
    const kip = g.kip;
    if (!(kip !== 'maktu' || bul(p.ymm_maktu_kalemler, g.kalem, -1) >= 0)) hata('Hizmet kalemini listeden seçin.', 'kalem');
    if (!(kip !== 'maktu' || (g.adet > 0 && g.adet <= 100000))) hata('Miktarı 0\'dan büyük ve en çok 100.000 olarak girin.', 'adet');
    if (!(kip !== 'tam' || (g.matrah > 0 && g.matrah <= 1e15))) hata('Önceki yılın net satış tutarını girin (0\'dan büyük).', 'matrah');
    if (!(kip !== 'kdv' || (g.matrah > 0 && g.matrah <= 1e15))) hata('İade ve mahsup tutarını girin (0\'dan büyük).', 'matrah');
    if (!(kip !== 'tam' || (g.ay >= 1 && g.ay <= 12 && g.ay === Math.floor(g.ay)))) hata('Faaliyet ay sayısını 1 ile 12 arasında tam sayı olarak girin.', 'ay');
    if (!(g.il === '' || (has(V.iller, g.il) && V.iller[g.il] > 0))) hata('İli listeden seçin.', 'il');
    const grup = g.il === '' ? 0 : (V.iller[g.il] || 0);
    const ilAzami = grup === 0 ? 0 : (V.buyukUc.includes(g.il) ? 0 : bul(p.ymm_il_indirim_azami, grup, 0));
    if (!(g.il_indirim >= 0 && g.il_indirim <= ilAzami)) hata('İl grubu indirimi, ilin grubu için tarifedeki azami oranı aşamaz (Ankara, İstanbul ve İzmir\'de uygulanmaz; önce ili seçin).', 'il_indirim');
    if (kip === 'tam' && g.nispi_indirim === 'b') hata('Not 12-B (b) indirimi gelir ve kurumlar vergisi beyannamesi tasdik ücretine uygulanmaz.', 'nispi_indirim');
    const ii = g.il_indirim;
    const hp = g.hasilat === 1 || g.gayrifaal === 1 ? p.ymm_hasilat_esasi_orani : 100;
    const esas = kip === 'maktu' ? 0 : r2(g.matrah * hp / 100);
    const nispiHam = kip === 'tam' ? r2(dilim(esas, p.ymm_tam_tasdik_dilimleri)) : (kip === 'kdv' ? r2(dilim(esas, p.ymm_kdv_iade_dilimleri)) : 0);
    const gv = kip === 'tam' && g.mukellef === 'gv' ? r2(nispiHam * p.ymm_gv_nispi_indirim_orani / 100) : 0;
    const nispi = r2(nispiHam - gv);
    const asgariBaz = kip === 'tam' ? (g.mukellef === 'gv' ? p.ymm_tam_tasdik_asgari_gv : p.ymm_tam_tasdik_asgari_kv) : (kip === 'kdv' ? p.ymm_kdv_iade_asgari : 0);
    const insaat = kip === 'tam' && g.insaat === 1 ? r2(asgariBaz * p.ymm_insaat_sanayi_artis_orani / 100) : 0;
    const asgari = r2(asgariBaz + insaat);
    const ilNispi = r2(nispi * ii / 100), nispiIl = r2(nispi - ilNispi);
    const nOran = kip === 'maktu' || g.nispi_indirim === 'yok' ? 0 : bul(p.ymm_nispi_indirim_oranlari, g.nispi_indirim, 0);
    const nTutar = r2(nispiIl * nOran / 100), nispiSon = r2(nispiIl - nTutar);
    const asgariIl = r2(asgari * ii / 100);
    const taban = g.gayrifaal === 1 ? r2(asgari * p.ymm_gayrifaal_asgari_orani / 100) : r2(asgari - asgariIl);
    const maktuBirim = kip === 'maktu' ? bul(p.ymm_maktu_kalemler, g.kalem, 0) : 0;
    const maktu = r2(maktuBirim * (kip === 'maktu' ? g.adet : 0)), maktuIl = r2(maktu * ii / 100);
    const tarife = kip === 'maktu' ? r2(maktu - maktuIl) : Math.max(nispiSon, taban);
    const soz = kip === 'kdv' && g.sozlesmesiz === 1 ? r2(tarife * p.ymm_kdv_sozlesmesiz_artis_orani / 100) : 0;
    const artisli = r2(tarife + soz);
    const rap = kip === 'kdv' && g.raporsuz === 1 ? r2(artisli - r2(artisli * p.ymm_kdv_raporsuz_orani / 100)) : 0;
    const kistOnce = r2(artisli - rap);
    const kist = kip === 'tam' && g.ay < 12 ? r2(kistOnce - r2(kistOnce * g.ay / 12)) : 0;
    const ucret = r2(kistOnce - kist), haric = r2(ucret / (1 + g.kdv_orani / 100));
    const stopaj = r2(g.stopaj_istendi === 1 ? haric * g.stopaj_orani / 100 : 0);
    return { grup, il_azami: ilAzami, esas_matrah: esas, nispi_ham: nispiHam, gv_indirimi: gv, nispi, asgari_baz: asgariBaz, insaat_artisi: insaat, asgari,
      il_indirim_nispi: ilNispi, nispi_il: nispiIl, nispi_indirim_orani: nOran, nispi_indirim_tutari: nTutar, nispi_son: nispiSon, asgari_il_indirimi: asgariIl,
      asgari_taban: taban, asgari_uygulandi: kip !== 'maktu' && nispiSon < taban ? 1 : 0, maktu_birim: maktuBirim, maktu_tutar: maktu, maktu_il_indirimi: maktuIl,
      tarife_ucreti: tarife, sozlesmesiz_artis: soz, raporsuz_indirimi: rap, kist_oncesi: kistOnce, kist_indirimi: kist, ucret, kdv_haric: haric,
      kdv: r2(ucret - haric), stopaj, tahsil: r2(ucret - stopaj) };
  };

  const FR = window.Formul ? window.Formul.arac('ymmtasdik') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'matrah').split(',')[0]; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  // Calculator::dokum
  const dokum = (m, t) => {
    const rows = []; let onceki = 0;
    for (const [limit, oran] of t) {
      if (m <= onceki) break;
      const ust = limit === null ? m : Math.min(m, limit);
      rows.push({ alt: onceki, ust: limit, oran, tutar: ust - onceki, ucret: (ust - onceki) * oran / 100 });
      if (limit === null || m <= limit) break;
      onceki = limit;
    }
    return rows;
  };
  const esit = (a, b) => JSON.stringify(a) === JSON.stringify(b);
  // Calculator::esikNotu
  const esikNotu = (kip, m, p) => {
    const k = kip === 'tam' ? 'ymm_tam_tasdik_dilimleri' : 'ymm_kdv_iade_dilimleri';
    if (!esit(p[k], V.varsayilan[k])) return null;
    const [toplam, esik, dl] = kip === 'tam' ? [4293103465, 4293103466, 'vi. dilim (%0,002)'] : [11476877, 11476897, 'v. dilim (%0,55)'];
    if (m <= toplam) return null;
    return 'Tarifede dilim genişliklerinin toplamı (' + C.tl(toplam, 0) + ' TL) ile "' + C.tl(esik, 0) + ' TL\'yi aşan kısım" eşiği arasında ' + C.tl(esik - toplam, 0)
      + ' TL fark vardır. Araç tarifenin yazılı eşiğini esas aldı: ' + dl + ' ' + C.tl(esik, 0) + ' TL\'ye kadar uygulanır (ücrete etkisi 1 TL\'nin altında).';
  };
  // Calculator::notlar
  const notMetin = (g, r, p) => {
    const n = [];
    if (g.kip === 'tam') {
      n.push('Tam tasdik asgari ücreti: kurumlar vergisi mükellefinde ' + tlx(p.ymm_tam_tasdik_asgari_kv) + ', gelir vergisi mükellefinde ' + tlx(p.ymm_tam_tasdik_asgari_gv) + '.'
        + (g.mukellef === 'gv' ? ' Gelir vergisi beyanname tasdikinde nispi ücrete ' + pc(p.ymm_gv_nispi_indirim_orani) + ' indirim uygulandı.' : ''));
      if (g.insaat === 1) n.push('Uygulanan yorum (lafzi okuma): tarifedeki "İnşaat ve sanayi işletmelerinde bu rakamlar %20 arttırılarak uygulanır" cümlesi, hemen önceki cümlede sayılan asgari tutarları ("bu rakamlar") gösterir. Bu yüzden ' + pc(p.ymm_insaat_sanayi_artis_orani) + ' artış asgari ücrete uygulandı (' + tlx(r.asgari) + '); nispi ücret artırılmadı.');
      if (g.ay < 12) n.push('Yıl içinde işe başlayan mükellef: ücret ' + C.fmt(g.ay) + '/12 oranında kıst uygulandı (Not 11; ay kesirleri tam sayılır).');
    }
    if (g.kip === 'kdv') {
      n.push('KDV ve ÖTV iade tasdikinde asgari ücret ' + tlx(p.ymm_kdv_iade_asgari) + '. Aynı sözleşme ve raporda yer alan iadeler tek dönem sayılır (Not 5).');
      if (g.sozlesmesiz === 1 || g.raporsuz === 1) n.push('Uygulanan yorum (lafzi okuma): tarife önce "bu suretle hesaplanacak ücret ' + C.tl(p.ymm_kdv_iade_asgari) + ' TL\'den az olamaz" der; sözleşmesizlik artışı ve rapor tanzimi gerektirmeyen iade "bu tarifeye göre bulunacak ücret" üzerinden tanımlanır. Bu yüzden sıra: dilimli ücret → asgari → '
        + pc(p.ymm_kdv_sozlesmesiz_artis_orani) + ' artış → ücretin ' + C.ekli(pc(p.ymm_kdv_raporsuz_orani), 'si') + '.');
      if (g.raporsuz === 1 && r.ucret < r.asgari) n.push('Rapor tanzimi gerektirmeyen iadede ücret asgari tutarın (' + tlx(r.asgari) + ') altına iner: tarife bu iadelerde "bu tarifeye göre bulunacak ücretin" ' + C.ekli(pc(p.ymm_kdv_raporsuz_orani), 'sini') + ' öngörür; Not 12\'deki taban kuralı "aksi belirtilmedikçe" geçerli olduğundan bu özel hüküm uygulandı.');
    }
    if (g.kip !== 'maktu') {
      if (g.hasilat === 1 || g.gayrifaal === 1) n.push('Not 12-A: ücrete esas tutar olarak hasılatın ' + C.ekli(pc(p.ymm_hasilat_esasi_orani), 'si') + ' alındı (' + tlx(r.esas_matrah) + ').');
      if (g.gayrifaal === 1) n.push('Gayrifaal kurumda indirimli ücret asgari maktu ücretin ' + C.ekli(pc(p.ymm_gayrifaal_asgari_orani), 'sinin') + ' altına inemez (Not 12).');
      if (r.asgari_uygulandi > 0) n.push('Nispi ücret (' + tlx(r.nispi_son) + ') en az ücretin altında kaldığı için ' + tlx(r.asgari_taban) + ' uygulandı.');
      const e = esikNotu(g.kip, r.esas_matrah, p); if (e) n.push(e);
    }
    if (g.il_indirim > 0 || (g.kip !== 'maktu' && g.nispi_indirim !== 'yok')) n.push('Not 12-B indirimleri isteğe bağlıdır ("… kadar"). İl grubu indirimi asgari maktu ücretler dahil tüm ücrete, (a), (b) ve (c) indirimleri yalnız nispi ücrete uygulandı; (a) ile (b)\'den yalnız biri, (c) varsa hiçbiri uygulanabilir.');
    if (g.kip === 'maktu') {
      const k = V.kalemler[g.kalem];
      if (k && k[2] === 'TL (en az)') n.push('Bu kalemde tarife yalnız en az tutarı belirler; ücret işin süresine göre taraflarca daha yüksek belirlenebilir (saat ücreti en az ' + tlx(bul(p.ymm_maktu_kalemler, 'EK3-NOT-10', 3089)) + ', Not 10).');
    }
    n.push('Bu bir asgari ücret tarifesidir: taraflar daha yüksek ücret kararlaştırabilir, notlardaki indirimler dışında altına inilemez. Tutarlar KDV dahildir (Ek-3 Not 4).');
    return n;
  };

  const ALAN = ['esas_matrah', 'nispi_ham', 'gv_indirimi', 'asgari', 'maktu_tutar', 'il_indirimi', 'nispi_indirim_tutari', 'asgari_taban', 'tarife_ucreti',
    'sozlesmesiz_artis', 'raporsuz_indirimi', 'kist_indirimi', 'kdv_haric', 'kdv', 'stopaj', 'tahsil'];
  const ON = { gv_indirimi: '−', il_indirimi: '−', nispi_indirim_tutari: '−', raporsuz_indirimi: '−', kist_indirimi: '−', sozlesmesiz_artis: '+' };
  const goster = (g) => {
    root.querySelectorAll('[data-kip]').forEach((el) => { el.hidden = !el.dataset.kip.split(' ').includes(g.kip); });
    out('matrahEtiket', g.kip === 'kdv' ? 'İade ve mahsup tutarı' : 'Önceki yılın net satışları');
  };
  const temizle = () => { ALAN.concat(['ucret', 'ucret2']).forEach((k) => out(k, '—')); notlar.replaceChildren(); body.replaceChildren(); wrap.hidden = true; };

  const calc = () => {
    const g = girdi();
    goster(g);
    C.clearErrors(f);
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) ssr.remove();
    temizle();
    if (g.kip !== 'maktu' && f.matrah.value.trim() === '') return;
    const p = params();
    let r;
    try { r = formul(g) || kod(g, p); } catch (e) { C.markErrors(f, e.alan, e.message); return; }
    const v = Object.assign({}, r, { il_indirimi: g.kip === 'maktu' ? r.maktu_il_indirimi : r.il_indirim_nispi });
    ALAN.forEach((k) => out(k, (ON[k] || '') + tlx(v[k])));
    out('ucret', tlx(r.ucret)); out('ucret2', tlx(r.ucret));
    notlar.replaceChildren(...notMetin(g, r, p).map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
    if (g.kip !== 'maktu') {
      const rows = dokum(r.esas_matrah, p[g.kip === 'tam' ? 'ymm_tam_tasdik_dilimleri' : 'ymm_kdv_iade_dilimleri']);
      body.replaceChildren(...rows.map((d) => {
        const tr = document.createElement('tr');
        tr.append(C.td(d.ust === null ? C.tl(d.alt, 0) + ' TL üzeri' : C.tl(d.alt, 0) + ' – ' + C.tl(d.ust, 0) + ' TL'), C.td('%' + C.fmt(d.oran, 4), 'r'), C.td(C.tl(d.tutar), 'r'), C.td(C.tl(d.ucret), 'r'));
        return tr;
      }));
      wrap.hidden = rows.length === 0;
    }
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  goster(girdi());
  if (f.matrah.value.trim() || radio('kip') === 'maktu') calc();
})();
