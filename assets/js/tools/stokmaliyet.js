/* Stok Maliyeti — app/tools/stokmaliyet/Calculator.php (satirlar, hao, dsao, fifo) ile birebir aynı hesap ve hata metinleri. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-stokmaliyet]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form');
  let J = { YONTEMLER: { hao: 'Hareketli ağırlıklı ortalama', dsao: 'Dönem sonu ağırlıklı ortalama', fifo: 'FIFO (ilk giren ilk çıkar)' } };
  try { J = JSON.parse(document.getElementById('stokmaliyet-js').textContent); } catch (_) { /* varsayılan */ }
  const AZAMI = parseInt(root.dataset.azami, 10) || 60;
  const SATIR_SINIR = AZAMI + 20, UZUNLUK = 40; // Calculator::SATIR_SINIR, Calculator::UZUNLUK
  const UZUN_MESAJ = { tarih: 'tarih en çok %d karakter olabilir.', tur: 'işlem türü en çok %d karakter olabilir.', miktar: 'miktarı en çok %d karakterle girin.', birim: 'giriş birim maliyetini en çok %d karakterle girin.' };
  const body = root.querySelector('[data-body]'), ekle = root.querySelector('[data-ekle]');
  const wrap = document.querySelector('[data-plan-wrap]'), plan = document.querySelector('[data-plan]'), kars = root.querySelector('[data-karsilastirma]');
  const out = (k, v) => { const el = document.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const T = (n) => C.tl(n) + ' TL';
  const q = (n) => Math.round(n * 1e6) / 1e6;
  const mik = (n) => C.fmt(n, 6);
  const birimTxt = (b) => (Math.abs(b - C.round2(b)) < 1e-9 ? C.tl(b) : C.fmt(b, 4));
  const dmy = (iso) => { const d = C.date(iso); return d && d.getUTCFullYear() >= 1900 && d.getUTCFullYear() <= 2200 ? C.fd(d) : null; };
  const rows = () => [...body.querySelectorAll('[data-satir]')];
  const hata = (no, alan, msg) => { const e = new Error(msg); e.no = no; e.alan = alan; return e; };

  const satirlar = (liste) => {
    if (liste.length > SATIR_SINIR) throw new Error('En fazla ' + SATIR_SINIR + ' satır gönderilebilir; boş satırları silin.');
    const out2 = []; let son = '', stok = 0;
    for (const x of liste) {
      const no = x.no;
      for (const alan of ['tarih', 'tur', 'miktar', 'birim']) {
        if ([...x[alan]].length > UZUNLUK) throw hata(no, alan, no + '. satır: ' + UZUN_MESAJ[alan].replace('%d', UZUNLUK));
      }
      if (x.miktar === '' && x.birim === '') continue;
      if (out2.length >= AZAMI) throw new Error('En fazla ' + AZAMI + ' hareket girilebilir.');
      if (x.tur !== 'giris' && x.tur !== 'cikis') throw hata(no, 'tur', no + '. satır: işlem türünü (giriş/çıkış) seçin.');
      if (x.tarih !== '') {
        if (dmy(x.tarih) === null) throw hata(no, 'tarih', no + '. satır: tarih geçersiz.');
        if (son !== '' && x.tarih < son) throw hata(no, 'tarih', no + '. satır: tarih bir önceki hareketten önce; hareketleri tarih sırasıyla girin.');
        son = x.tarih;
      }
      let mn = C.num(x.miktar);
      if (!(mn !== null && Number.isFinite(mn) && mn >= 0.000001 && mn <= 1e9)) throw hata(no, 'miktar', no + ". satır: miktarı 0'dan büyük bir sayı olarak girin (ör. 150 veya 12,5).");
      mn = q(mn);
      let bn = null;
      if (x.tur === 'giris') {
        bn = C.num(x.birim);
        if (!(bn !== null && Number.isFinite(bn) && bn >= 0 && bn <= 1e9)) throw hata(no, 'birim', no + '. satır: giriş için birim maliyeti girin (ör. 12,50).');
        stok = q(stok + mn);
      } else {
        if (mn > stok) throw hata(no, 'miktar', no + '. satır: çıkış miktarı (' + mik(mn) + ') eldeki stoktan (' + mik(stok) + ') fazla. Stok eksiye düşemez; eksik girişi ekleyin veya hareketleri tarih sırasıyla girin.');
        stok = q(stok - mn);
      }
      out2.push({ no, tarih: x.tarih, tur: x.tur, miktar: mn, birim: bn });
    }
    if (!out2.length) throw new Error('En az bir giriş hareketi girin (miktar ve birim maliyet).');
    return out2;
  };

  const ozet = (rs, kalanM, kalanT, katman) => {
    let gm = 0, gt = 0, cm = 0, smm = 0;
    for (const r of rs) {
      if (r.tur === 'giris') { gm = q(gm + r.miktar); gt = C.round2(gt + r.tutar); } else { cm = q(cm + r.miktar); smm = C.round2(smm + r.tutar); }
    }
    return { rows: rs, girisMiktar: gm, girisTutar: gt, cikisMiktar: cm, smm, kalanMiktar: kalanM, kalanTutar: kalanT, kalanBirim: kalanM > 0 ? kalanT / kalanM : null, katman };
  };

  const hao = (h) => {
    let m = 0, t = 0; const rs = [];
    for (const x of h) {
      let tutar, bm;
      if (x.tur === 'giris') { tutar = C.round2(x.miktar * x.birim); m = q(m + x.miktar); t = C.round2(t + tutar); bm = x.birim; }
      else { const ort = t / m; tutar = x.miktar === m ? t : C.round2(x.miktar * ort); m = q(m - x.miktar); t = C.round2(t - tutar); bm = ort; }
      rs.push(Object.assign({}, x, { bm, tutar, kalanMiktar: m, kalanTutar: t, aciklama: m > 0 ? 'Ort. ' + birimTxt(t / m) : 'Stok sıfır' }));
    }
    return ozet(rs, m, t, []);
  };

  const dsao = (h) => {
    let gm = 0, gt = 0, cm = 0, sonCikis = null;
    h.forEach((x, i) => { if (x.tur === 'giris') { gm = q(gm + x.miktar); gt = C.round2(gt + C.round2(x.miktar * x.birim)); } else { cm = q(cm + x.miktar); sonCikis = i; } });
    const ort = gt / gm, kalanM = q(gm - cm), smm = kalanM === 0 ? gt : C.round2(cm * ort), kalanT = C.round2(gt - smm);
    let m = 0, dag = 0; const rs = [];
    h.forEach((x, i) => {
      let tutar, bm;
      if (x.tur === 'giris') { tutar = C.round2(x.miktar * x.birim); m = q(m + x.miktar); bm = x.birim; }
      else { tutar = i === sonCikis ? C.round2(smm - dag) : C.round2(x.miktar * ort); dag = C.round2(dag + tutar); m = q(m - x.miktar); bm = ort; }
      rs.push(Object.assign({}, x, { bm, tutar, kalanMiktar: m, kalanTutar: i === h.length - 1 ? kalanT : null, aciklama: x.tur === 'cikis' ? 'Dönem ort. ' + birimTxt(ort) : '' }));
    });
    return ozet(rs, kalanM, kalanT, []);
  };

  const fifo = (h) => {
    const k = []; let m = 0, t = 0; const rs = [];
    for (const x of h) {
      if (x.tur === 'giris') {
        const tutar = C.round2(x.miktar * x.birim);
        k.push([x.miktar, x.birim, tutar]); m = q(m + x.miktar); t = C.round2(t + tutar);
        rs.push(Object.assign({}, x, { bm: x.birim, tutar, kalanMiktar: m, kalanTutar: t, aciklama: 'Yeni katman' }));
        continue;
      }
      let kalan = x.miktar, tutar = 0; const parca = [];
      while (kalan > 0 && k.length) {
        const al = Math.min(kalan, k[0][0]); let c;
        parca.push(mik(al) + ' × ' + birimTxt(k[0][1]));
        if (al === k[0][0]) { c = k[0][2]; k.shift(); }
        else { c = C.round2(al * k[0][1]); k[0][0] = q(k[0][0] - al); k[0][2] = C.round2(k[0][2] - c); }
        tutar = C.round2(tutar + c); kalan = q(kalan - al);
      }
      m = q(m - x.miktar); t = C.round2(t - tutar);
      rs.push(Object.assign({}, x, { bm: tutar / x.miktar, tutar, kalanMiktar: m, kalanTutar: t, aciklama: parca.join(' + ') }));
    }
    return ozet(rs, m, t, k.map((y) => ({ miktar: y[0], birim: y[1], tutar: y[2] })));
  };

  const reset = () => {
    ['smm', 'yontem', 'giris', 'cikis', 'kalanMiktar', 'kalanBirim', 'kalanTutar'].forEach((x) => out(x, '—'));
    out('baslik', ''); plan.replaceChildren(); kars.replaceChildren(); wrap.hidden = true;
    const kt = document.querySelector('[data-o="katman"]'); if (kt) kt.hidden = true;
  };

  let last = null;
  const birimDurum = () => rows().forEach((r) => {
    const cik = r.querySelector('[name="tur[]"]').value === 'cikis', b = r.querySelector('[name="birim[]"]');
    b.readOnly = cik; b.placeholder = cik ? 'Hesaplanır' : '12,50'; if (cik) b.value = '';
  });

  const calc = () => {
    C.clearErrors(f); last = null; reset();
    const liste = rows().map((r, i) => {
      const v = (n) => r.querySelector('[name="' + n + '[]"]').value.trim();
      return { no: i + 1, tarih: v('tarih'), tur: v('tur'), miktar: v('miktar'), birim: v('birim') };
    });
    if (!liste.some((x) => x.miktar !== '' || x.birim !== '')) return;
    const yontem = (f.querySelector('[name="yontem"]:checked') || {}).value || 'hao';
    let h;
    try { h = satirlar(liste); } catch (e) {
      const r = e.no ? rows()[e.no - 1] : null;
      C.markErrors(f, r ? [r.querySelector('[name="' + e.alan + '[]"]')] : [], e.message);
      return;
    }
    const hepsi = { hao: hao(h), dsao: dsao(h), fifo: fifo(h) }, s = hepsi[yontem];
    out('smm', T(s.smm)); out('yontem', J.YONTEMLER[yontem]); out('baslik', '(' + J.YONTEMLER[yontem] + ')');
    out('giris', mik(s.girisMiktar) + ' birim / ' + T(s.girisTutar)); out('cikis', mik(s.cikisMiktar) + ' birim');
    out('kalanMiktar', mik(s.kalanMiktar) + ' birim'); out('kalanBirim', s.kalanBirim === null ? '—' : birimTxt(s.kalanBirim) + ' TL'); out('kalanTutar', T(s.kalanTutar));
    kars.replaceChildren(...Object.keys(hepsi).map((k) => {
      const y = hepsi[k], tr = document.createElement('tr'); if (k === yontem) tr.className = 'sm-secili';
      tr.append(C.td(J.YONTEMLER[k]), C.td(C.tl(y.smm), 'r'), C.td(C.tl(y.kalanTutar), 'r'), C.td(C.tl(C.round2(y.smm + y.kalanTutar)), 'r'));
      return tr;
    }));
    plan.replaceChildren(...s.rows.map((r) => {
      const tr = document.createElement('tr');
      tr.append(C.td(String(r.no)), C.td(dmy(r.tarih) || '—'), C.td(r.tur === 'giris' ? 'Giriş' : 'Çıkış'), C.td(mik(r.miktar), 'r'), C.td(birimTxt(r.bm), 'r'),
        C.td(C.tl(r.tutar), 'r'), C.td(mik(r.kalanMiktar), 'r'), C.td(r.kalanTutar === null ? '—' : C.tl(r.kalanTutar), 'r'), C.td(r.aciklama));
      return tr;
    }));
    const kt = document.querySelector('[data-o="katman"]');
    if (kt) { kt.hidden = !s.katman.length; kt.textContent = s.katman.length ? 'Kalan FIFO katmanları: ' + s.katman.map((y) => mik(y.miktar) + ' × ' + birimTxt(y.birim)).join(' + ') : ''; }
    wrap.hidden = false;
    last = { s, yontem };
  };

  const renumber = () => {
    const rs = rows();
    rs.forEach((r, i) => {
      const n = i + 1;
      r.querySelector('[name="tarih[]"]').setAttribute('aria-label', n + '. hareket tarihi');
      r.querySelector('[name="tur[]"]').setAttribute('aria-label', n + '. hareket işlem türü');
      r.querySelector('[name="miktar[]"]').setAttribute('aria-label', n + '. hareket miktarı');
      r.querySelector('[name="birim[]"]').setAttribute('aria-label', n + '. hareket birim maliyeti');
      const b = r.querySelector('[data-sil]'); b.hidden = rs.length <= 1; b.setAttribute('aria-label', n + '. hareketi sil');
    });
    ekle.hidden = rs.length >= AZAMI;
  };
  ekle.addEventListener('click', () => {
    const rs = rows(); if (rs.length >= AZAMI) return;
    const r = rs[rs.length - 1].cloneNode(true);
    r.querySelectorAll('input').forEach((x) => { x.value = ''; x.removeAttribute('aria-invalid'); });
    body.append(r); renumber(); birimDurum(); r.querySelector('input').focus();
  });
  body.addEventListener('click', (e) => {
    const b = e.target.closest('[data-sil]'); if (!b || rows().length <= 1) return;
    b.closest('[data-satir]').remove(); renumber(); calc();
  });
  f.addEventListener('input', calc);
  f.addEventListener('change', (e) => { if (e.target.name === 'tur[]') birimDurum(); calc(); });
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  root.querySelector('[data-csv]').addEventListener('click', () => {
    if (!last) calc(); if (!last) return;
    C.csv('stok-maliyeti.csv', [['#', 'Tarih', 'İşlem', 'Miktar', 'Birim maliyet', 'Tutar', 'Kalan miktar', 'Kalan tutar', 'Açıklama'],
      ...last.s.rows.map((r) => [r.no, dmy(r.tarih) || '', r.tur === 'giris' ? 'Giriş' : 'Çıkış', mik(r.miktar), birimTxt(r.bm), C.tl(r.tutar), mik(r.kalanMiktar), r.kalanTutar === null ? '' : C.tl(r.kalanTutar), r.aciklama]),
      ['', '', 'SMM', '', '', C.tl(last.s.smm), '', C.tl(last.s.kalanTutar), J.YONTEMLER[last.yontem]]]);
  });
  renumber(); birimDurum();
  if (rows().some((r) => r.querySelector('[name="miktar[]"]').value.trim())) calc();
});
