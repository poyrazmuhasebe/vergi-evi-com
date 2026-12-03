/* Finansal Oran Analizi — app/tools/finansaloran/Calculator.php ile birebir aynı girdi eşlemesi ve hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-finansaloran]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form');
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const val = (n) => { const el = f.elements.namedItem(n); return el && typeof el.value === 'string' ? el.value.trim() : ''; };
  const SUTUNLAR = ['dv', 'stok', 'hazir', 'menkul', 'alacak', 'gaag', 'yyi_maliyet', 'ta', 'kvyk', 'yyi_hakedis', 'kvbb', 'uvyk', 'ok', 'satis', 'smm',
    'faaliyet_gider', 'amortisman', 'net_kar'];
  const KIK = ['dv', 'yyi_maliyet', 'kvyk', 'yyi_hakedis', 'ta', 'ok', 'kvbb'];
  const BAS = ['stok', 'alacak', 'ok', 'ta'];
  const GIB = { gib_red_ust: '1', gib_dusuk_ust: '0,50', gib_orta_ay: '18', gib_dusuk_ay: '36' };
  const OK_BOS = -1e18;
  const zorunlu = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const istege = (x) => (x === null ? 0 : zorunlu(x));
  const eksi = (x, bos) => (x === null ? bos : (Number.isFinite(x) && Math.abs(x) < 1e15 ? x : OK_BOS));
  const n = (k) => C.num(val(k));
  const P = (k) => C.f(k);
  let YIUFE = {};
  try { YIUFE = JSON.parse(document.getElementById('finansaloran-js').textContent).yiufe || {}; } catch (_) { YIUFE = {}; }
  // Yiufe::addMonths(ym, -1) + Yiufe::get (ay yoksa 0)
  const oncekiAy = (ym) => { let y = +ym.slice(0, 4), m = +ym.slice(5, 7) - 1; if (m === 0) { y -= 1; m = 12; } return String(y).padStart(4, '0') + '-' + String(m).padStart(2, '0'); };
  const endeks = (ym) => (Object.prototype.hasOwnProperty.call(YIUFE, ym) ? Number(YIUFE[ym]) : 0);
  const tarihOk = (t, alt) => { const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(t); if (!m) return false; const d = new Date(Date.UTC(+m[1], +m[2] - 1, +m[3]));
    return d.getUTCFullYear() === +m[1] && d.getUTCMonth() === +m[2] - 1 && d.getUTCDate() === +m[3] && +m[1] >= alt && +m[1] <= 2100; };

  // Calculator::girdi
  const girdi = () => {
    const kip = ['kik', 'tecil', 'genel'].includes(radio('kip')) ? radio('kip') : 'kik';
    const bos = () => Object.fromEntries(SUTUNLAR.map((c) => [c, 0]));
    const rows = [];
    if (kip === 'kik') {
      let son = 1;
      for (let y = 1; y <= 3; y++) KIK.forEach((c) => { if (val('k' + y + '_' + c) !== '') son = y; });
      for (let y = 1; y <= son; y++) {
        const v = (c) => n('k' + y + '_' + c);
        rows.push(Object.assign(bos(), { dv: zorunlu(v('dv')), yyi_maliyet: istege(v('yyi_maliyet')), kvyk: zorunlu(v('kvyk')), yyi_hakedis: istege(v('yyi_hakedis')),
          ta: zorunlu(v('ta')), ok: eksi(v('ok'), OK_BOS), kvbb: istege(v('kvbb')) }));
      }
    } else if (kip === 'tecil') {
      rows.push(Object.assign(bos(), { dv: zorunlu(n('dv')), stok: istege(n('stok')), hazir: istege(n('hazir')), alacak: istege(n('alacak')), kvyk: zorunlu(n('kvyk')) }));
    } else {
      const r = {};
      SUTUNLAR.forEach((c) => {
        r[c] = (c === 'dv' || c === 'kvyk') ? zorunlu(n(c)) : ((c === 'ok' || c === 'net_kar') ? eksi(n(c), 0) : (['yyi_maliyet', 'yyi_hakedis', 'kvbb'].includes(c) ? 0 : istege(n(c))));
      });
      rows.push(r);
      if (BAS.some((c) => val(c + '_bas') !== '')) {
        const r2 = Object.fromEntries(SUTUNLAR.map((c) => [c, null]));
        BAS.forEach((c) => { const x = n(c + '_bas'); r2[c] = c === 'ok' ? eksi(x, null) : (x === null ? null : zorunlu(x)); });
        rows.push(r2);
      }
    }
    let tarih = val('ihale_tarihi');
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(tarih);
    const d = m ? new Date(Date.UTC(+m[1], +m[2] - 1, +m[3])) : null;
    if (!d || d.getUTCFullYear() !== +m[1] || d.getUTCMonth() !== +m[2] - 1 || d.getUTCDate() !== +m[3] || +m[1] < 2000 || +m[1] > 2100) tarih = root.dataset.bugun;
    let ilan = val('ilan_tarihi');
    if (!tarihOk(ilan, 2000)) ilan = tarih;
    const cy = val('ciro_yili');
    const ciroYili = cy === '' ? 0 : (/^\d{4}$/.test(cy) && +cy >= 1990 && +cy <= 2100 ? +cy : -1);
    const ft = val('fatura_tarihi'), ftOk = tarihOk(ft, 1990);
    const yaygin = parseInt(val('yaygin_yil'), 10) || 0;
    const gib = (k) => zorunlu(C.num(f.elements.namedItem(k) ? val(k) : GIB[k]));
    return {
      kip, donemler: rows, is_turu: ['yapim', 'mal', 'hizmet'].includes(val('is_turu')) ? val('is_turu') : 'yapim', ihale_tarihi: tarih,
      usul: radio('usul') === 'belli' ? 'belli' : 'acik', teklif: istege(n('teklif')), toplam_ciro: istege(n('toplam_ciro')), is_ciro: istege(n('is_ciro')),
      asgari_toplam_idare: istege(n('asgari_toplam_idare')), asgari_is_idare: istege(n('asgari_is_idare')), yaygin_yil: yaygin >= 0 && yaygin <= 3 ? yaygin : 0,
      yalniz_b: f.yalniz_b.checked ? 'evet' : 'hayir', defter: radio('defter') === 'isletme' ? 'isletme' : 'bilanco',
      gib_red_ust: gib('gib_red_ust'), gib_dusuk_ust: gib('gib_dusuk_ust'), gib_orta_ay: gib('gib_orta_ay'), gib_dusuk_ay: gib('gib_dusuk_ay'),
      gun: val('gun') === '360' ? 360 : 365,
      ciro_yili: ciroYili, is_guncelle: ftOk ? 'evet' : 'hayir', endeks_ilan: endeks(oncekiAy(ilan.slice(0, 7))),
      endeks_ciro: ciroYili > 0 ? endeks(String(ciroYili) + '-06') : 0, endeks_fatura: ftOk ? endeks(oncekiAy(ft.slice(0, 7))) : 0, ilan_tarihi: ilan,
    };
  };
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };
  const enKucuk = (rows, c) => { let m = null; rows.forEach((r) => { if (m === null || r[c] < m) m = r[c]; }); return m; };

  const kik = (g) => {
    const rows = g.donemler, a = { yil_sayisi: rows.length };
    KIK.forEach((c) => { let t = 0; rows.forEach((r) => { t += r[c]; }); a['ort_' + c] = t / a.yil_sayisi; });
    a.duz_dv = a.ort_dv - a.ort_yyi_maliyet; a.duz_kvyk = a.ort_kvyk - a.ort_yyi_hakedis; a.duz_ta = a.ort_ta - a.ort_yyi_maliyet;
    a.cari_oran = a.duz_kvyk > 0 ? a.duz_dv / a.duz_kvyk : null;
    a.cari_saglar = a.cari_oran === null || a.cari_oran >= P('fo_kik_cari_oran_min');
    a.ozkaynak_orani = a.duz_ta > 0 ? a.ort_ok / a.duz_ta : null;
    a.ozkaynak_saglar = a.ozkaynak_orani !== null && a.ozkaynak_orani >= P('fo_kik_ozkaynak_oran_min');
    a.kvbb_orani = a.ort_ok > 0 ? a.ort_kvbb / a.ort_ok : null;
    a.kvbb_saglar = a.kvbb_orani !== null && a.kvbb_orani < P('fo_kik_kvbb_ozkaynak_max');
    a.yeterli = a.cari_saglar && a.ozkaynak_saglar && a.kvbb_saglar;
    a.bilanco_yili = +g.ihale_tarihi.slice(0, 4) - (+g.ihale_tarihi.slice(5, 7) <= P('fo_kik_ilk_donem_ay') ? 2 : 1);
    return a;
  };
  const isHacmi = (g) => {
    const a = {}, acik = g.usul === 'acik';
    a.is_hacmi_var = acik ? g.teklif > 0 : g.asgari_toplam_idare > 0 && g.asgari_is_idare > 0;
    let carpan = 1;
    if (g.is_turu === 'hizmet' && acik) {
      let t = []; try { t = JSON.parse(String(C.params.fo_kik_hizmet_carpan || '[]')); } catch (_) { t = []; }
      const r = (Array.isArray(t) ? t : []).find((x) => Array.isArray(x) && x.length >= 2 && Number(x[0]) === g.yaygin_yil);
      if (r) carpan = Number(r[1]);
    }
    a.carpan = carpan;
    a.asgari_toplam = acik ? C.round2(g.teklif * P('fo_kik_ciro_toplam_oran') / 100 * carpan) : g.asgari_toplam_idare;
    a.asgari_is = acik ? C.round2(g.teklif * P('fo_kik_ciro_is_oran') / 100 * carpan) : g.asgari_is_idare;
    a.yalniz_b_uygula = g.yalniz_b === 'evet' && g.is_turu === 'yapim' && acik;
    a.yarim_is_kati = 0.5;
    a.b_toplam_asgari = C.round2(g.teklif * P('fo_kik_yalniz_b_toplam_oran') / 100);
    a.toplam_katsayi = g.ciro_yili > 0 ? g.endeks_ilan / g.endeks_ciro : 1;
    a.is_katsayi = g.is_guncelle === 'evet' ? g.endeks_ilan / g.endeks_fatura : 1;
    a.guncel_toplam_ciro = C.round2(g.toplam_ciro * a.toplam_katsayi);
    a.guncel_is_ciro = C.round2(g.is_ciro * a.is_katsayi);
    a.toplam_saglar = a.guncel_toplam_ciro >= a.asgari_toplam;
    a.is_saglar = a.guncel_is_ciro >= a.asgari_is;
    a.is_hacmi_yeterli = a.yalniz_b_uygula ? a.is_saglar || (a.guncel_is_ciro >= a.asgari_is * a.yarim_is_kati && a.guncel_toplam_ciro >= a.b_toplam_asgari) : a.toplam_saglar || a.is_saglar;
    return a;
  };
  const tecil = (g) => {
    const r = g.donemler[0], a = {};
    a.pay = g.defter === 'bilanco' ? r.dv - r.stok : r.hazir + r.alacak;
    a.borc = r.kvyk; a.likidite = a.pay / a.borc;
    a.likidite_kesik = Math.floor(a.pay * 100 / a.borc + 0.0000001) / 100;
    a.sgk_ret = a.likidite_kesik >= P('fo_tecil_sgk_red_alt');
    a.sgk_ay = a.sgk_ret ? 0 : (a.likidite_kesik <= P('fo_tecil_sgk_dusuk_ust') ? P('fo_tecil_sgk_dusuk_ay') : P('fo_tecil_sgk_orta_ay'));
    a.gib_ret = a.likidite > g.gib_red_ust;
    a.gib_ay = a.gib_ret ? 0 : (a.likidite <= g.gib_dusuk_ust ? g.gib_dusuk_ay : g.gib_orta_ay);
    return a;
  };
  const genel = (g) => {
    const r = g.donemler[0], b = g.donemler[1] || null;
    const a = { bas_var: g.donemler.length >= 2, kvyk: r.kvyk, ok: r.ok, ta: r.ta, satis: r.satis };
    a.cari_oran = r.dv / a.kvyk; a.asit_test = (r.dv - r.stok) / a.kvyk; a.asit_test_gaag = (r.dv - r.stok - r.gaag) / a.kvyk;
    a.nakit_orani = (r.hazir + r.menkul) / a.kvyk;
    a.borc_ozkaynak = a.ok > 0 ? (a.kvyk + r.uvyk) / a.ok : null;
    a.kaldirac = a.ta > 0 ? (a.kvyk + r.uvyk) / a.ta * 100 : null;
    a.ozkaynak_aktif = a.ta > 0 ? a.ok / a.ta * 100 : null;
    BAS.forEach((c) => { a['ort_' + c] = a.bas_var && b[c] !== null ? (b[c] + r[c]) / 2 : r[c]; });
    a.stok_devir_hizi = a.ort_stok > 0 ? r.smm / a.ort_stok : null;
    a.stok_devir_suresi = a.stok_devir_hizi === null || a.stok_devir_hizi === 0 ? null : g.gun / a.stok_devir_hizi;
    a.alacak_devir_hizi = a.ort_alacak > 0 ? a.satis / a.ort_alacak : null;
    a.alacak_tahsil_suresi = a.alacak_devir_hizi === null || a.alacak_devir_hizi === 0 ? null : g.gun / a.alacak_devir_hizi;
    a.brut_kar_marji = a.satis > 0 ? (a.satis - r.smm) / a.satis * 100 : null;
    a.faaliyet_kari = a.satis - r.smm - r.faaliyet_gider;
    a.faaliyet_kar_marji = a.satis > 0 ? a.faaliyet_kari / a.satis * 100 : null;
    a.favok = a.faaliyet_kari + r.amortisman;
    a.favok_marji = a.satis > 0 ? a.favok / a.satis * 100 : null;
    a.net_kar_marji = a.satis > 0 ? r.net_kar / a.satis * 100 : null;
    a.roe = a.ort_ok > 0 ? r.net_kar / a.ort_ok * 100 : null;
    a.roa = a.ort_ta > 0 ? r.net_kar / a.ort_ta * 100 : null;
    return a;
  };

  // Calculator::kod (yedek hesap)
  const kod = (g) => {
    const rows = g.donemler, r1 = rows[0], ik = g.kip === 'kik', tc = g.kip === 'tecil', gn = g.kip === 'genel';
    const limit = g.is_turu === 'yapim' ? P('fo_kik_ort_yil_yapim') : P('fo_kik_ort_yil_mal_hizmet');
    const k = [
      [!ik || rows.length <= limit, 'Mal ve hizmet alımında en çok iki, yapım işlerinde en çok üç yılın tutarları girilir.', 'k3_dv'],
      [!ik || enKucuk(rows, 'dv') > 0, 'Her yıl için dönen varlıkları girin (0\'dan büyük).', 'k1_dv'],
      [!ik || enKucuk(rows, 'kvyk') > 0, 'Her yıl için kısa vadeli yabancı kaynakları girin (0\'dan büyük).', 'k1_kvyk'],
      [!ik || enKucuk(rows, 'ta') > 0, 'Her yıl için aktif (pasif) toplamını girin (0\'dan büyük).', 'k1_ta'],
      [!ik || enKucuk(rows, 'ok') > -1e15, 'Her yıl için özkaynak tutarını girin (negatifse eksi işaretiyle).', 'k1_ok'],
      [!ik || (enKucuk(rows, 'yyi_maliyet') >= 0 && enKucuk(rows, 'yyi_hakedis') >= 0 && enKucuk(rows, 'kvbb') >= 0), 'Yıllara yaygın inşaat tutarları ve kısa vadeli banka borçları 0 veya daha büyük olmalı.', 'k1_kvbb'],
      [!ik || (g.teklif >= 0 && g.toplam_ciro >= 0 && g.is_ciro >= 0 && g.asgari_toplam_idare >= 0 && g.asgari_is_idare >= 0), 'İş hacmi tutarları 0 veya daha büyük olmalı.', 'teklif'],
      [!ik || g.ciro_yili === 0 || (g.ciro_yili >= 1990 && g.endeks_ciro > 0 && g.endeks_ilan > 0),
        'Toplam ciro güncellemesi için gelir yılını girin (ör. 2025); Yİ-ÜFE tablosunda o yılın Haziran endeksi ve ilan ayından önceki ayın endeksi bulunmalı.', 'ciro_yili'],
      [!ik || g.is_guncelle === 'hayir' || (g.endeks_fatura > 0 && g.endeks_ilan > 0),
        'İşle ilgili ciro güncellemesi için Yİ-ÜFE tablosunda fatura ayından ve ilan ayından önceki ayın endeksi bulunmalı.', 'fatura_tarihi'],
      [!tc || g.defter === 'isletme' || r1.dv > 0, 'Dönen varlıkları girin (0\'dan büyük).', 'dv'],
      [!tc || g.defter === 'isletme' || (r1.stok >= 0 && r1.stok <= r1.dv), 'Stoklar 0 ile dönen varlıklar toplamı arasında olmalı.', 'stok'],
      [!tc || g.defter === 'bilanco' || (r1.hazir >= 0 && r1.alacak >= 0), 'Kasa, banka ve alacak tutarları 0 veya daha büyük olmalı.', 'hazir'],
      [!tc || r1.kvyk > 0, 'Kısa vadeli borçları girin; kısa vadeli borç olmadan likidite oranı hesaplanamaz.', 'kvyk'],
      [!tc || (g.gib_dusuk_ust > 0 && g.gib_dusuk_ust < g.gib_red_ust && g.gib_red_ust <= 10 && g.gib_orta_ay >= 1 && g.gib_orta_ay <= 120 && g.gib_dusuk_ay >= 1 && g.gib_dusuk_ay <= 120),
        'Vergi dairesi eşiklerini kontrol edin: alt sınır üst sınırdan küçük, süreler 1 ile 120 ay arasında olmalı.', 'gib_red_ust'],
      [!gn || r1.dv > 0, 'Dönen varlıkları girin (0\'dan büyük).', 'dv'],
      [!gn || r1.kvyk > 0, 'Kısa vadeli yabancı kaynakları girin (0\'dan büyük).', 'kvyk'],
    ];
    k.forEach(([ok, m, alan]) => { if (!ok) hata(m, alan); });
    if (gn) {
      if (!['stok', 'hazir', 'menkul', 'alacak', 'gaag', 'ta', 'uvyk', 'satis', 'smm', 'faaliyet_gider', 'amortisman'].every((c) => r1[c] >= 0)) hata('Tutarlar 0 veya daha büyük olmalı; yalnız özkaynak ve net kâr negatif olabilir.', 'stok');
      if (!(r1.ok > -1e15 && r1.net_kar > -1e15)) hata('Özkaynak ve dönem net kârını sayı olarak girin (negatifse eksi işaretiyle).', 'ok');
      const r2 = rows[1];
      if (r2 && (!['stok', 'alacak', 'ta'].every((c) => r2[c] === null || r2[c] >= 0) || !(r2.ok === null || r2.ok > -1e15))) hata('Dönem başı tutarları 0 veya daha büyük olmalı; özkaynak negatif olabilir.', 'stok_bas');
    }
    const out = { kik: null, is_hacmi: null, tecil: null, genel: null };
    if (ik) {
      out.kik = kik(g);
      if (!(out.kik.duz_dv >= 0 && out.kik.duz_ta > 0)) hata('Yıllara yaygın inşaat maliyetleri dönen varlıklardan ve aktif toplamından büyük olamaz.', 'k1_yyi_maliyet');
      out.is_hacmi = isHacmi(g);
    } else if (tc) out.tecil = tecil(g);
    else out.genel = genel(g);
    return out;
  };

  const FR = window.Formul ? window.Formul.arac('finansaloran') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'k1_dv').split(',')[0]; throw x; }
    if (!R) return null;
    const out = {};
    for (const k of ['kik', 'is_hacmi', 'tecil', 'genel']) {
      const v = R[k];
      if (v === null) { out[k] = null; continue; }
      if (!v || typeof v !== 'object' || !v.alanlar) return null;
      const a = v.alanlar;
      if (Object.keys(a).some((x) => !(typeof a[x] === 'number' || typeof a[x] === 'boolean' || a[x] === null))) return null;
      out[k] = a;
    }
    return out;
  };

  // Görünümdeki $bic ile aynı
  const tl4 = (v, d) => v.toLocaleString('tr-TR', { minimumFractionDigits: d, maximumFractionDigits: d });
  const bic = (v, fmt) => {
    if (v === null || v === undefined) return fmt === 'saglar' ? 'Sağlar (KV borç yok)' : '—';
    switch (fmt) {
      case 'o4': return tl4(v, 4);
      case 'o2': return C.tl(v);
      case 'pct': return '%' + C.tl(v);
      case 'tl': return C.tl(v) + ' TL';
      case 'gun': return C.tl(v) + ' gün';
      case 'kez': return C.tl(v) + ' kez';
      case 'saglar': return v ? 'Sağlar' : 'Sağlamaz';
      case 'ay': return v > 0 ? 'En fazla ' + C.fmt(v) + ' ay' : 'Tecil yapılmaz';
      default: return String(v);
    }
  };
  const yilMetni = (g, a) => {
    const y = a.bilanco_yili, ilk = +g.ihale_tarihi.slice(0, 4) - y === 2;
    const ek = g.is_turu === 'yapim' ? (ilk ? (y - 1) + ' ve ' + (y - 2) : (y - 1) + ' (ve gerekirse ' + (y - 2) + ')') : String(y - 1);
    const t = g.ihale_tarihi.split('-');
    let m = 'İhale tarihi ' + t[2] + '.' + t[1] + '.' + t[0] + ': ' + y + ' yılı bilançosu sunulur. Kriterler sağlanamazsa ' + y + ' ile ' + ek + ' yıllarının tutar ortalaması kullanılabilir.';
    if ((g.ilan_tarihi || g.ihale_tarihi) < '2026-05-09') m += ' İlanı 09.05.2026\'dan önce yapılan ihalelerde değişiklik öncesi hüküm uygulanır (YİİUY geçici md. 35); sunulacak yıl farklı olabilir.';
    return m;
  };
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };

  const goster = (g) => {
    root.querySelectorAll('[data-only]').forEach((el) => { el.hidden = !el.dataset.only.split(' ').includes(g.kip); });
    root.querySelectorAll('[data-sonuc]').forEach((el) => { el.hidden = el.dataset.sonuc !== g.kip; });
    root.querySelectorAll('[data-defter]').forEach((el) => { el.hidden = g.kip === 'tecil' && el.dataset.defter !== g.defter; });
    out('anaEtiket', { kik: 'Bilanço yeterliği', tecil: 'Likidite oranı (SGK, kesilmiş)', genel: 'Cari oran' }[g.kip]);
  };
  const temizle = () => {
    C.clearErrors(f);
    root.querySelectorAll('[data-f]').forEach((el) => { el.textContent = '—'; });
    out('ana', '—'); out('yilMetni', '');
    const ih = root.querySelector('[data-ishacmi]'); if (ih) ih.hidden = true;
  };

  const calc = () => {
    const g = girdi();
    goster(g);
    temizle();
    const ana = g.kip === 'kik' ? 'k1_dv' : (g.kip === 'tecil' ? 'kvyk' : 'dv');
    if (val(ana) === '') return;
    let r;
    try { r = formul(g) || kod(g); } catch (e) { C.markErrors(f, e.alan, e.message); return; }
    const s = r[g.kip];
    root.querySelectorAll('[data-sonuc="' + g.kip + '"] [data-f]').forEach((el) => {
      const [b, k] = el.dataset.o.split('.');
      if (r[b]) el.textContent = bic(r[b][k], el.dataset.f);
    });
    if (g.kip === 'kik') {
      out('ana', s.yeterli ? 'Yeterli' : 'Yetersiz');
      out('yilMetni', yilMetni(g, s));
      const ih = root.querySelector('[data-ishacmi]'); if (ih) ih.hidden = !(r.is_hacmi && r.is_hacmi.is_hacmi_var);
    } else out('ana', C.tl(g.kip === 'tecil' ? s.likidite_kesik : s.cari_oran));
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  goster(girdi());
  if (val(radio('kip') === 'kik' || !radio('kip') ? 'k1_dv' : (radio('kip') === 'tecil' ? 'kvyk' : 'dv')) !== '') calc();
})();
