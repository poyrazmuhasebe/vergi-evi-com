/* SMMM Ücret Tarifesi Hesaplama — app/tools/smmmucret/Calculator.php ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-smmmucret]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let V;
  try { V = JSON.parse(document.getElementById('smmmucret-data').textContent); } catch (_) { return; }
  const body = document.querySelector('[data-plan]'), wrap = document.querySelector('[data-plan-wrap]');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const tlx = (n) => C.tl(n) + '\u00a0TL';
  const fmt = (n) => n.toLocaleString('tr-TR', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
  root.querySelectorAll('[data-js-hide]').forEach((el) => { el.hidden = true; });
  const tarife = () => { try { const t = JSON.parse(C.params.smmmucret_tarife || ''); if (t && t.isletme_ticari && t.basit_iscili) return t; } catch (_) { /* varsayılan yok */ } return null; };
  const oran = (k, d) => { const x = C.f(k); return Number.isFinite(x) && x >= 0 && x < 100 ? x : d; };
  const has = (o, k) => Object.prototype.hasOwnProperty.call(o, k);

  const bilanco = (satir) => (V.satirlar[satir] || [])[1] === 'Bilanço esası';
  const r2 = C.round2, nf = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 2 });
  // Döküm etiketleri Calculator::subeEtiketi / koopEtiketi ile aynı (oranlar Yıllık Parametreler'den, V bloğunda)
  const subeEt = (sube) => sube + ' şube — her biri %' + nf(V.subeOrani) + ', en fazla %' + nf(V.subeTavan) + ' (Not 3.1)';
  const koopEt = (uye) => uye + ' üye — ' + nf(V.koopTabanUye) + ' üyeyi aşan her ' + nf(V.koopTabanUye) + ' üye için %' + nf(V.koopOran) + ' (Not 3.4)';
  const koopIlave = (uye) => Math.max(0, Math.ceil((uye - V.koopTabanUye) / V.koopTabanUye)) * V.koopOran;
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulama ve hesap onunla (Calculator::formul ile aynı girdiler);
  // yoksa/bozuksa aşağıdaki yedek hesap. Döküm satırlarının metinleri burada, oran ve tutarlar formülden.
  const FR = window.Formul ? window.Formul.arac('smmmucret') : null;
  const CIKTI = ['grup', 'taban', 'ilave_orani', 'sube_orani', 'koop_orani', 'nufus_uygulandi', 'ara', 'indirim_tutari_gayrifaal', 'indirim_tutari_ilce',
    'indirim_tutari_ilkiki', 'indirim_tutari_engelli', 'indirim_tutari_yolcu', 'aylik', 'brut', 'kdv', 'stopaj_var', 'stopaj', 'tahsil', 'yillik'];
  const formul = (il, satir, isci, sube, nufus, ilaveler, indirimler, stopaj, uye) => {
    if (!FR) return null;
    const t = tarife(), kdv = oran('kdv_genel', 20), so = oran('stopaj_smm', 20), grup = has(V.iller, il) ? V.iller[il] : null;
    let taban;
    if (grup !== null && has(V.satirlar, satir)) { const st = t && has(t, satir) ? t[satir][grup - 1] : undefined; taban = satir.startsWith('basit_') ? st : (Array.isArray(st) ? st[isci] : undefined); }
    const tv = typeof taban === 'number';
    const g = { il, satir, isci, sube, nufus, uye, ilave_gecersiz: ilaveler.some((x) => !has(V.ilaveler, x)) ? 1 : 0, indirim_gecersiz: indirimler.some((x) => !has(V.indirimler, x)) ? 1 : 0,
      stopaj_istendi: stopaj ? 1 : 0, taban: tv ? taban : 0, taban_var: tv ? 1 : 0, kdv_orani: kdv, stopaj_orani: so };
    Object.keys(V.ilaveler).forEach((k) => { g['ilave_' + k] = ilaveler.includes(k) ? 1 : 0; });
    Object.keys(V.indirimler).forEach((k) => { g['indirim_' + k] = indirimler.includes(k) ? 1 : 0; });
    Object.assign(g, { kip: 'defter', kalem: '', miktar: 1, matrah: -1, matrah2: -1, isci_yuzden_fazla: 0, ayni: 0 }); // Calculator::ISLEM_BOS
    const R = FR.hesapla(g); // doğrulama hatası (DogrulamaHatasi) çağırana gider ve ileti olarak gösterilir
    if (!R || !CIKTI.every((k) => typeof R[k] === 'number')) return null;
    const tb = R.taban, ilv = [], ind = [];
    Object.entries(V.ilaveler).forEach(([k, [o, l]]) => { if (ilaveler.includes(k)) ilv.push([l, r2(tb * o / 100)]); });
    if (sube > 0) ilv.push([subeEt(sube), r2(tb * R.sube_orani / 100)]);
    if (R.koop_orani > 0) ilv.push([koopEt(uye), r2(tb * R.koop_orani / 100)]);
    if (R.nufus_uygulandi === 1) ilv.push(['Merkez nüfusuna göre artırım (Not 3.6)', r2(tb * nufus / 100)]);
    Object.entries(V.indirimler).forEach(([k, [, l]]) => { if (indirimler.includes(k)) ind.push([l, R['indirim_tutari_' + k]]); });
    return { grup: R.grup, taban: tb, ilv, ilaveOran: R.ilave_orani, ara: R.ara, ind, aylik: R.aylik, brut: R.brut, kdvOrani: kdv, kdv: R.kdv, stopajVar: R.stopaj_var === 1,
      stopajOrani: so, stopaj: R.stopaj, tahsil: R.tahsil, yillik: R.yillik, nufusUygulandi: R.nufus_uygulandi === 1, basit: satir.startsWith('basit_'), apartman: satir === 'isletme_apartman' };
  };
  const hesap = (il, satir, isci, sube, nufus, ilaveler, indirimler, stopaj, uye) => {
    const FS = formul(il, satir, isci, sube, nufus, ilaveler, indirimler, stopaj, uye);
    if (FS) return FS;
    if (!has(V.iller, il)) throw new Error('İşletmenin bulunduğu ili seçin.');
    if (!has(V.satirlar, satir)) throw new Error('Mükellef türünü seçin.');
    const basit = satir.startsWith('basit_');
    if (!basit && (isci < 0 || isci > 4)) throw new Error('İşçi sayısı aralığını seçin.');
    if (sube < 0 || sube > V.azamiSube) throw new Error('Şube sayısını 0 ile ' + V.azamiSube + ' arasında tam sayı olarak girin.');
    if (!V.nufus.includes(nufus)) throw new Error('Nüfus artırımı %0, %5, %10, %20 veya %35 olmalıdır.');
    if (ilaveler.some((x) => !has(V.ilaveler, x))) throw new Error('Geçersiz ilave seçimi.');
    if (indirimler.some((x) => !has(V.indirimler, x))) throw new Error('Geçersiz indirim seçimi.');
    if (basit && V.basitteYok.some((x) => ilaveler.includes(x) || indirimler.includes(x))) throw new Error('Basit usulde enflasyon düzeltmesi ilavesi (Not 3.7) ve gerçek usule geçiş indirimi (Not 4.4) uygulanmaz.');
    if (indirimler.includes('yolcu') && !bilanco(satir)) throw new Error('Şehir içi yolcu taşımacılığı indirimi (Not 4.6) yalnızca bilanço esasındaki satırlarda uygulanır.');
    const koop = satir.startsWith('koop_');
    if (koop && (uye < 0 || uye > V.azamiUye)) throw new Error('Üye sayısını 0 ile 1.000.000 arasında tam sayı olarak girin.');
    const t = tarife(), kdv = oran('kdv_genel', 20), so = oran('stopaj_smm', 20), grup = V.iller[il];
    const satirT = t && t[satir] ? t[satir][grup - 1] : undefined;
    const taban = basit ? satirT : (Array.isArray(satirT) ? satirT[isci] : undefined);
    if (typeof taban !== 'number') throw new Error('Seçilen hizmet ve il grubu için tarifede tutar yok; ücret hesaplanamadı. Bu eksiği Hata bildirin bağlantısından iletin.');
    const ilv = []; let ilaveOran = 0;
    Object.entries(V.ilaveler).forEach(([k, [o, l]]) => { if (ilaveler.includes(k)) { ilaveOran += o; ilv.push([l, r2(taban * o / 100)]); } });
    if (sube > 0) { const o = Math.min(sube * V.subeOrani, V.subeTavan); ilaveOran += o; ilv.push([subeEt(sube), r2(taban * o / 100)]); }
    const koopOran = koop ? koopIlave(uye) : 0;
    if (koopOran > 0) { ilaveOran += koopOran; ilv.push([koopEt(uye), r2(taban * koopOran / 100)]); }
    const nufusUygulandi = nufus > 0 && grup === 1 && V.satirlar[satir][2];
    if (nufusUygulandi) { ilaveOran += nufus; ilv.push(['Merkez nüfusuna göre artırım (Not 3.6)', r2(taban * nufus / 100)]); }
    // Satır bazında kuruş: Calculator::hesap ve formul.json ile aynı işlem sırası
    const ara = r2(taban * (1 + ilaveOran / 100));
    let tutar = ara; const ind = [];
    Object.entries(V.indirimler).forEach(([k, [c, l]]) => { if (indirimler.includes(k)) { const once = tutar; tutar = r2(tutar * c); ind.push([l, r2(once - tutar)]); } });
    const brut = r2(tutar / (1 + kdv / 100)), stopajVar = stopaj && !basit, stop = r2(stopajVar ? brut * so / 100 : 0);
    return { grup, taban, ilv, ilaveOran, ara, ind, aylik: tutar, brut, kdvOrani: kdv, kdv: r2(tutar - brut), stopajVar, stopajOrani: so, stopaj: stop, tahsil: r2(tutar - stop), yillik: r2(tutar * 12), nufusUygulandi, basit, apartman: satir === 'isletme_apartman' };
  };
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('smmmucret-hata'));
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['smmmucret-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const temizle = () => { ['aylik', 'aylik2', 'grup', 'taban', 'ilaveOran', 'ilave', 'indirim', 'brut', 'kdvOrani', 'kdv', 'stopajOrani', 'stopaj', 'tahsil', 'yillik', 'not'].forEach((k) => out(k, k === 'not' ? '' : '—')); body.replaceChildren(); wrap.hidden = true; };
  const calc = () => {
    err.hidden = true; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) ssr.remove();
    const kip = (f.querySelector('[name="kip"]:checked') || {}).value === 'islem' ? 'islem' : 'defter';
    root.querySelectorAll('[data-kipalan]').forEach((el) => { el.hidden = el.dataset.kipalan !== kip; });
    const kopya = root.querySelector('[data-copy-table]'); if (kopya) kopya.setAttribute('data-copy-table', kip === 'islem' ? '#sm-islem' : '#sm-sonuc');
    if (kip === 'islem') { wrap.hidden = true; islemCalc(); return; }
    const satir = f.satir.value, basit = satir.startsWith('basit_');
    root.querySelector('[data-f="isci"]').hidden = basit;
    root.querySelector('[data-f="uye"]').hidden = !satir.startsWith('koop_');
    // Satıra uymayan kalemler devre dışı (sunucu seçilirse hata verir).
    f.querySelectorAll('[name="ilave[]"], [name="indirim[]"]').forEach((x) => { const off = (basit && V.basitteYok.includes(x.value)) || (x.value === 'yolcu' && !bilanco(satir)); x.disabled = off; if (off) x.checked = false; });
    const us = f.uye.value.trim();
    const uye = us === '' ? 0 : (/^\d{1,7}$/.test(us) ? parseInt(us, 10) : -1);
    const ss = f.sube.value.trim();
    const sube = ss === '' ? 0 : (/^\d{1,3}$/.test(ss) ? parseInt(ss, 10) : -1);
    const nufus = /^\d{1,2}$/.test(f.nufus.value) ? parseInt(f.nufus.value, 10) : -1;
    const isci = /^[0-4]$/.test(f.isci.value) ? parseInt(f.isci.value, 10) : -1;
    const ilaveler = [...f.querySelectorAll('[name="ilave[]"]:checked')].map((x) => x.value);
    const indirimler = [...f.querySelectorAll('[name="indirim[]"]:checked')].map((x) => x.value);
    try {
      const r = hesap(f.il.value, satir, isci, sube, nufus, ilaveler, indirimler, f.stopaj.checked, uye);
      out('aylik', tlx(r.aylik)); out('aylik2', tlx(r.aylik)); out('grup', r.grup + '. grup'); out('taban', tlx(r.taban));
      out('ilaveOran', '%' + C.tl(r.ilaveOran)); out('ilave', tlx(r.ara - r.taban)); out('indirim', tlx(r.aylik - r.ara));
      out('brut', tlx(r.brut)); out('kdvOrani', fmt(r.kdvOrani)); out('kdv', tlx(r.kdv));
      out('stopajOrani', r.stopajVar ? '%' + fmt(r.stopajOrani) : 'yok'); out('stopaj', tlx(r.stopaj)); out('tahsil', tlx(r.tahsil)); out('yillik', tlx(r.yillik));
      const notlar = [];
      if (r.apartman) notlar.push('Apartman ve site yönetimlerinin serbest meslek ödemelerinde tevkifat yükümlülüğü (GVK md. 94) bulunup bulunmadığını kontrol edin; bu satırda stopaj kutusu varsayılan olarak kapalıdır.');
      if (r.basit) notlar.push('Kazancı basit usulde tespit edilenler stopaj (tevkifat) yapmaz.');
      if (nufus > 0 && !r.nufusUygulandi) notlar.push('Nüfus artırımı seçilen il grubu veya mükellef türü için uygulanmadı.');
      out('not', notlar.join(' '));
      const rows = r.ilv.map(([l, t]) => [l, '+' + C.tl(t)]).concat(r.ind.map(([l, t]) => [l, '−' + C.tl(t)]));
      body.replaceChildren(...rows.map(([l, t]) => { const tr = document.createElement('tr'); tr.append(C.td(l), C.td(t, 'r')); return tr; }));
      wrap.hidden = rows.length === 0;
    } catch (e) {
      temizle(); err.textContent = e.message; err.hidden = false;
      const m = e.message;
      inv(m.startsWith('İşletmenin') ? f.il : (m.startsWith('Mükellef') || m.startsWith('Tarife')) ? f.satir : m.startsWith('İşçi') ? f.isci : m.startsWith('Şube') ? f.sube : m.startsWith('Nüfus') ? f.nufus : m.startsWith('Üye') ? f.uye : (m.startsWith('Basit usulde') || m.startsWith('Şehir içi')) ? f.satir : null);
    }
  };
  // ───────── "Beyanname ve işlem ücretleri" kipi — Calculator::islemGirdi / islemKod / islemNotlari ile birebir ─────────
  const I = V.islem;
  const ICIKTI = ['grup', 'islem_tur', 'islem_birim', 'islem_tutari', 'islem_asgari_uygulandi', 'ayni_ilave', 'islem_ind_isletme', 'indirim_tutari_ilce',
    'indirim_tutari_ilkiki', 'indirim_tutari_engelli', 'indirim_tutari_yolcu', 'danismanlik_aylik', 'kredi_a', 'kredi_b', 'kredi_taraf_secimi', 'aylik', 'brut',
    'kdv', 'stopaj_var', 'stopaj', 'tahsil'];
  const sayiMi = (x) => typeof x === 'number' && Number.isFinite(x);
  const dilimGecerli = (t) => {
    if (!Array.isArray(t) || !t.length) return false;
    let onceki = -Infinity;
    return t.every((r, i) => {
      if (!Array.isArray(r) || r.length < 2 || !sayiMi(r[1])) return false;
      const son = i === t.length - 1;
      if (son ? r[0] !== null : (!sayiMi(r[0]) || r[0] <= onceki)) return false;
      if (!son) onceki = r[0];
      return true;
    });
  };
  const jp = (k) => { try { return JSON.parse(C.params[k] || ''); } catch (_) { return null; } };
  const sp = (k, d) => { const v = String(C.params[k] ?? '').trim().replace(',', '.'); const x = Number(v); return v !== '' && Number.isFinite(x) ? x : d; };
  const islemParams = () => {
    const p = {};
    Object.entries(I.skaler).forEach(([k, d]) => { p[k] = sp(k, d); });
    const t = jp('smmm_islem_tarifesi');
    const ok = Array.isArray(t) && t.length > 0 && t.every((r) => Array.isArray(r) && r.length >= 8 && typeof r[0] === 'string' && [1, 2, 3, 5, 6, 7, 8, 9].includes(r[1])
      && r.slice(2, 8).every(sayiMi));
    p.smmm_islem_tarifesi = ok ? t : I.tarife;
    Object.entries(I.dilimAnahtar).forEach(([k, vk]) => { const x = jp(k); p[k] = dilimGecerli(x) ? x : I.dilimler[vk]; });
    const dn = jp('smmm_danismanlik_ucretleri');
    p.smmm_danismanlik_ucretleri = dilimGecerli(dn) ? dn : I.danismanlik;
    return p;
  };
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
  const isletmeSerbest = (satir) => has(V.satirlar, satir) && !satir.startsWith('basit_') && !satir.startsWith('koop_') && !bilanco(satir);
  const islemSatiri = (t, k) => t.find((r) => r[0] === k) || null;
  const iSayi = (v, bos) => { v = v.trim(); if (v === '') return bos; const x = C.num(v); return typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1; };
  const islemGirdi = () => {
    const iind = [...f.querySelectorAll('[name="iind[]"]:checked')].map((x) => x.value);
    const g = { il: f.il.value, satir: f.satir.value, isci: 0, sube: 0, nufus: 0, uye: 0 };
    Object.keys(V.ilaveler).forEach((k) => { g['ilave_' + k] = 0; });
    // Not 4.6 yalnız bilanço usulünde defter tutanlara (Calculator::islemGirdi ile aynı)
    Object.keys(V.indirimler).forEach((k) => { g['indirim_' + k] = iind.includes(k) && has(I.indirimler, k) && (k !== 'yolcu' || bilanco(g.satir)) ? 1 : 0; });
    Object.assign(g, { ilave_gecersiz: 0, indirim_gecersiz: iind.some((x) => !has(I.indirimler, x)) ? 1 : 0, stopaj_istendi: f.stopaj.checked ? 1 : 0, taban: 0, taban_var: 0,
      kdv_orani: oran('kdv_genel', 20), stopaj_orani: oran('stopaj_smm', 20), kip: 'islem', kalem: f.kalem.value, miktar: iSayi(f.miktar.value, 1),
      matrah: iSayi(f.matrah.value, -1), matrah2: iSayi(f.matrah2.value, -1), isci_yuzden_fazla: f.isci100.checked ? 1 : 0, ayni: f.ayni.checked ? 1 : 0 });
    return { g, iind };
  };
  const islemKod = (g, p) => {
    if (!has(V.iller, g.il)) throw new Error('İşletmenin bulunduğu ili seçin.');
    if (g.ilave_gecersiz !== 0) throw new Error('Geçersiz ilave seçimi.');
    if (g.indirim_gecersiz !== 0) throw new Error('Geçersiz indirim seçimi.');
    const kalem = g.kalem, row = islemSatiri(p.smmm_islem_tarifesi, kalem);
    if (row === null || row[1] <= 0) throw new Error('İşlem kalemini listeden seçin.');
    const miktar = g.miktar;
    if (!(miktar > 0 && miktar <= 100000)) throw new Error('Miktarı (adet, saat ya da ay) 0\'dan büyük ve en çok 100.000 olarak girin.');
    const grup = V.iller[g.il], tur = row[1];
    if ([3, 5, 6, 7, 8].includes(tur) && !(g.matrah > 0 && g.matrah <= 1e15)) throw new Error('Hesaba esas tutarı girin (0\'dan büyük).');
    if (tur === 7 && !(g.matrah2 > 0 && g.matrah2 <= 1e15)) throw new Error('Kredi tutarını girin (0\'dan büyük).');
    const birim = row[grup + 1], asgari = row[6], tablo = row[7], m = Math.max(g.matrah, 0);
    let dan = 0;
    if (tur === 6) {
      const dt = p.smmm_danismanlik_ucretleri;
      if (m === dt[0][0]) dan = dt[1][1]; else { for (const r of dt) { if (r[0] === null || m <= r[0]) { dan = r[1]; break; } } }
    }
    const ka = tur === 7 ? r2(dilim(m, p.smmm_kredi_aktif_dilimleri)) : 0, kb = tur === 7 ? r2(dilim(Math.max(g.matrah2, 0), p.smmm_kredi_tutar_dilimleri)) : 0;
    const secim = tur === 7 && ka + kb > p.smmm_kredi_esik;
    const dt = kalem === 'EK2-7' ? p.smmm_fizibilite_dilimleri : (kalem === 'EK2-12' ? p.smmm_sgk_iliksizlik_dilimleri : p.smmm_dernek_denetim_dilimleri);
    const ss = p.smmm_spk_denetim_saat;
    const hesap = (tur === 1 || tur === 2) ? r2(birim * miktar) : tur === 3 ? r2(m * birim / 100) : tur === 5 ? r2(birim + dilim(m, dt))
      : tur === 6 ? r2(dan * 12 + Math.max(0, miktar - p.smmm_danismanlik_yillik_saat) * p.smmm_danismanlik_ilave_saat_ucreti)
      : tur === 7 ? (secim ? Math.min(ka, kb) : Math.max(ka, kb)) : tur === 8 ? r2(m * miktar)
      : tur === 9 ? r2(birim * Math.min(miktar, ss) + birim * p.smmm_spk_asan_saat_orani / 100 * Math.max(0, miktar - ss)) : 0;
    const asgariEsas = kalem === 'III-4-A' && g.isci_yuzden_fazla === 1 ? 0 : asgari;
    const tutar = Math.max(hesap, asgariEsas);
    const ayni = g.ayni === 1 && (kalem === 'III-2-D-a' || kalem === 'III-2-D-b') ? r2(tutar * p.smmm_ayni_sermaye_ilave_orani / 100) : 0;
    const ilaveli = r2(tutar + ayni);
    const tIs = r2(isletmeSerbest(g.satir) && kalem === 'II-1-A' ? ilaveli * (1 - p.smmm_beyanname_indirim_orani / 100) : ilaveli);
    const k = (x) => V.indirimler[x][0], maktu = [1, 2, 6, 8, 9].includes(tur);
    const tIlce = r2(g.indirim_ilce === 1 && maktu ? tIs * k('ilce') : tIs);
    const tIlk = r2(g.indirim_ilkiki === 1 && tablo === 2 ? tIlce * k('ilkiki') : tIlce);
    const tEng = r2(g.indirim_engelli === 1 ? tIlk * k('engelli') : tIlk);
    const tYol = r2(g.indirim_yolcu === 1 && tablo === 2 && bilanco(g.satir) ? tEng * k('yolcu') : tEng);
    const brut = r2(tYol / (1 + g.kdv_orani / 100));
    const stopVar = g.stopaj_istendi === 1 && !(has(V.satirlar, g.satir) && g.satir.startsWith('basit_'));
    const stop = r2(stopVar ? brut * g.stopaj_orani / 100 : 0);
    return { grup, islem_tur: tur, islem_birim: birim, islem_tutari: tutar, islem_asgari_uygulandi: hesap < asgariEsas ? 1 : 0, ayni_ilave: ayni,
      islem_ind_isletme: r2(ilaveli - tIs), indirim_tutari_ilce: r2(tIs - tIlce), indirim_tutari_ilkiki: r2(tIlce - tIlk), indirim_tutari_engelli: r2(tIlk - tEng),
      indirim_tutari_yolcu: r2(tEng - tYol), danismanlik_aylik: dan, kredi_a: ka, kredi_b: kb, kredi_taraf_secimi: secim ? 1 : 0, aylik: tYol, brut,
      kdv: r2(tYol - brut), stopaj_var: stopVar ? 1 : 0, stopaj: stop, tahsil: r2(tYol - stop) };
  };
  // Yayındaki formül işlem kipinden önceki bir sürümse ("kip" girdisi yoksa) işlem kipinde kullanılmaz (Calculator::islemHesap ile aynı)
  const IFR = (() => { try { const j = JSON.parse(document.getElementById('formul-tanim').textContent); return FR && j.tanim.girdiler.some((x) => x.ad === 'kip') ? FR : null; } catch (_) { return null; } })();
  const islemHesap = (g, p) => {
    if (IFR) {
      const R = IFR.hesapla(g);
      if (R && ICIKTI.every((x) => typeof R[x] === 'number')) return R;
    }
    return islemKod(g, p);
  };
  const islemNotlari = (kalem, iind, ayni, r, p, satir) => {
    const n = [], row = islemSatiri(p.smmm_islem_tarifesi, kalem), tablo = row ? row[7] : 0, kd = [];
    iind.forEach((x) => {
      const kapsam = x === 'ilce' ? [1, 2, 6, 8, 9].includes(r.islem_tur) : (x === 'ilkiki' || x === 'yolcu') ? tablo === 2 : true;
      if (!kapsam && has(I.indirimler, x)) kd.push(I.indirimler[x][0].split(' — ')[0]);
    });
    if (kd.length) n.push('Seçilen kalem şu indirimlerin kapsamında olmadığı için uygulanmadı: ' + kd.join('; ') + '.');
    if (iind.includes('yolcu') && tablo === 2 && !bilanco(satir)) n.push('Şehir içi yolcu taşımacılığı indirimi (Not 4.6) yalnız bilanço usulünde defter tutan mükelleflere uygulanır; seçilen defter türünde uygulanmadı.');
    if (r.islem_ind_isletme > 0) n.push('Müşteri işletme defteri ya da serbest meslek kazanç defteri tuttuğu için yıllık gelir vergisi beyannamesi ücreti %' + nf(p.smmm_beyanname_indirim_orani) + ' indirimli uygulandı (Not 4.1).');
    if (ayni && r.ayni_ilave === 0) n.push('Ayni sermaye ilavesi (Not 3.9) yalnız sermaye artırımı kalemlerinde (III-2-D) uygulanır.');
    if (r.islem_asgari_uygulandi > 0) n.push('Hesaplanan tutar tarifedeki en az ücretin altında kaldığı için en az ücret (' + C.tl(r.islem_tutari) + ' TL) uygulandı.');
    if (r.islem_tur === 6) n.push('Sürekli danışmanlıkta aylık ücret ' + C.tl(r.danismanlik_aylik) + ' TL; sonuç yıllık tutardır (12 ay + yıllık ' + nf(p.smmm_danismanlik_yillik_saat)
      + ' saati aşan her saat için ' + C.tl(p.smmm_danismanlik_ilave_saat_ucreti) + ' TL; miktar = yıllık fiili çalışma saati).');
    if (r.islem_tur === 7) n.push('Kredi tespitinde A (aktif toplamı) ' + C.tl(r.kredi_a) + ' TL, B (kredi tutarı) ' + C.tl(r.kredi_b) + ' TL. '
      + (r.kredi_taraf_secimi > 0 ? 'İkisinin toplamı ' + C.tl(p.smmm_kredi_esik) + ' TL\'yi aştığı için hangisinin uygulanacağını taraflar belirler; sonuçta tarifenin izin verdiği en düşük seçenek gösterildi.'
        : 'Toplam ' + C.tl(p.smmm_kredi_esik) + ' TL\'yi aşmadığı için yüksek olan uygulandı.') + ' Aynı rapora dayanan her ilave kredi başvurusunda ücretin 1/5\'i alınır.');
    if (r.islem_tur === 9) n.push(nf(p.smmm_spk_denetim_saat) + ' saatten sonraki saatler için standart saat ücretinin %' + C.ekli(nf(p.smmm_spk_asan_saat_orani), 'si') + ' en az tutar olarak alındı (üstü serbestçe belirlenir).');
    if (tablo === 2) n.push('Gelir, kurumlar, muhtasar, ÖTV ve KDV beyannamelerini defterini tutan meslek mensubuna imzalatan mükellef, defter tutma ücreti dışında ayrıca beyanname imzalatma ücreti ödemez (Not 1). Çizelgede olmayan yeni beyanname ve bildirimlerin ücreti II-3-B\'deki tutarın altında olamaz (Not 6).');
    return n;
  };
  const iout = (k, v) => { const el = root.querySelector('[data-i="' + k + '"]'); if (el) el.textContent = v; };
  const inotlar = root.querySelector('[data-i-notlar]');
  const islemCalc = () => {
    const { g, iind } = islemGirdi(), p = islemParams();
    const row = islemSatiri(p.smmm_islem_tarifesi, g.kalem), tur = row ? row[1] : 0;
    root.querySelectorAll('[data-itur]').forEach((el) => {
      const a = el.dataset.itur;
      el.hidden = a === 'miktar' ? ![1, 2, 6, 8, 9].includes(tur) : a === 'matrah' ? ![3, 5, 6, 7, 8].includes(tur) : a === 'matrah2' ? tur !== 7
        : a === 'isci100' ? g.kalem !== 'III-4-A' : a === 'ayni' ? !(g.kalem === 'III-2-D-a' || g.kalem === 'III-2-D-b') : false;
    });
    ['aylik', 'aylik2', 'etiket', 'grup', 'islem_tutari', 'ayni_ilave', 'indirim', 'brut', 'kdv', 'stopaj', 'tahsil'].forEach((x) => iout(x, '—'));
    inotlar.replaceChildren();
    if (tur !== 0 && [3, 5, 6, 7, 8].includes(tur) && f.matrah.value.trim() === '') return;
    let r;
    try { r = islemHesap(g, p); } catch (e) {
      err.textContent = e.message; err.hidden = false;
      const m = e.message;
      inv(m.startsWith('İşletmenin') ? f.il : m.startsWith('İşlem') ? f.kalem : m.startsWith('Miktar') ? f.miktar : m.startsWith('Hesaba') ? f.matrah : m.startsWith('Kredi') ? f.matrah2 : null);
      return;
    }
    const lbl = I.kalemler[g.kalem] || ['', '', ''];
    iout('baslik', r.islem_tur === 6 ? 'Yıllık asgari ücret (KDV dahil)' : 'Asgari ücret (KDV dahil)');
    iout('aylik', tlx(r.aylik)); iout('aylik2', tlx(r.aylik)); iout('etiket', g.kalem + ' · ' + lbl[0]); iout('grup', r.grup + '. grup');
    iout('islem_tutari', tlx(r.islem_tutari)); iout('ayni_ilave', '+' + tlx(r.ayni_ilave));
    iout('indirim', '−' + tlx(r.islem_ind_isletme + r.indirim_tutari_ilce + r.indirim_tutari_ilkiki + r.indirim_tutari_engelli + r.indirim_tutari_yolcu));
    iout('brut', tlx(r.brut)); iout('kdv', tlx(r.kdv)); iout('stopaj', tlx(r.stopaj)); iout('tahsil', tlx(r.tahsil));
    inotlar.replaceChildren(...islemNotlari(g.kalem, iind, g.ayni === 1, r, p, g.satir).map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
  };
  // Apartman yönetimi seçilince stopaj kutusu varsayılan olarak kapanır (kullanıcı yeniden işaretleyebilir).
  f.satir.addEventListener('change', () => { if (f.satir.value === 'isletme_apartman') f.stopaj.checked = false; });
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
