/* Kıdem Tazminatı Karşılığı — app/tools/kidemkarsilik/Calculator.php (sorgu, hesapla) ve app/tools/ihbar/Calculator.php (sure) ile birebir aynı. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-kidemkarsilik]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const AZAMI = parseInt(root.dataset.azami, 10) || 50;
  const GIDER = '654 Karşılık Giderleri', KARSILIK = '472 Kıdem Tazminatı Karşılığı', IPTAL = '644 Konusu Kalmayan Karşılıklar';
  const body = root.querySelector('[data-body]'), ekle = root.querySelector('[data-ekle]');
  const wrap = document.querySelector('[data-plan-wrap]'), plan = document.querySelector('[data-plan]'), kayitBody = root.querySelector('[data-kayit]');
  const T = (n) => C.tl(n) + '\u00a0TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const D = (iso) => { if (!/^\d{4}-\d{2}-\d{2}$/.test(iso)) return null; const [y, m, g] = iso.split('-').map(Number); const d = new Date(Date.UTC(y, m - 1, g)); return d.getUTCDate() === g ? d : null; };
  const addMonths = (d, n) => { const y = d.getUTCFullYear(), m = d.getUTCMonth() + n; const last = new Date(Date.UTC(y, m + 1, 0)).getUTCDate(); return new Date(Date.UTC(y, m, Math.min(d.getUTCDate(), last))); };
  const sure = (g, c) => {
    const son = new Date(c.getTime() + 864e5);
    let k = (son.getUTCFullYear() - g.getUTCFullYear()) * 12 + son.getUTCMonth() - g.getUTCMonth();
    while (k > 0 && addMonths(g, k) > son) k--;
    return { yil: Math.floor(k / 12), ay: k % 12, gun: Math.round((son - addMonths(g, k)) / 864e5), aylar: k };
  };
  // Tax::severanceCeiling ile aynı kural (kıdem aracındaki gibi): tarih yılının dönem paketi, Temmuz tavanı yıl içindeyse
  const tavanAt = (iso) => {
    const ortak = C.severanceCeiling ? C.severanceCeiling(iso) : null; if (ortak !== null) return ortak; // ortak tablo (Tax::severanceCeiling)
    const cp = (C.params._donemler && C.params._donemler[iso.slice(0, 4)]) || C.params, cf = (k) => parseFloat(String(cp[k] ?? '0').replace(',', '.'));
    const cy = iso.slice(0, 4), bas = String(cp.kidem_tavani_2_baslangic);
    const ikinci = iso >= bas && (bas.slice(0, 4) === cy || !(cp._donem == cy && (cp._kayitli || []).includes('kidem_tavani_1')));
    return ikinci ? cf('kidem_tavani_2') : cf('kidem_tavani_1');
  };
  // Calculator::tavanKayitli ile aynı: temel yıldan önceki yıllarda o yılın kidem_tavani_1 dönem kaydı gerekir.
  const TEMEL = parseInt(root.dataset.temelYil, 10) || 0;
  // Kidem\Calculator::ilkTavanKaydi ile aynı: tablonun 1900 sonrası ilk satırı, en geç temel yılın 1 Ocak'ı
  const ilkTavanKaydi = () => { const kt = C.params._kidemTavan || [], temel = TEMEL + '-01-01'; return kt[1] && kt[1][0] < temel ? kt[1][0] : temel; };
  const tavanKayitli = (iso) => iso >= ilkTavanKaydi();
  const sureMetni = (s) => s.yil + ' yıl ' + s.ay + ' ay ' + s.gun + ' gün';
  const dmy = (iso) => iso.slice(8, 10) + '.' + iso.slice(5, 7) + '.' + iso.slice(0, 4);
  const reset = () => { ['esasToplam', 'tavan', 'kanuni', 'tms', 'mevcut', 'fark', 'kkeg', 'sayi'].forEach((k) => out(k, '—')); plan.replaceChildren(); kayitBody.replaceChildren(); wrap.hidden = true; };
  const fail = (m) => { reset(); err.textContent = m; err.hidden = false; };

  // TMS çarpanının üssü formül diliyle aynı algoritma (Calculator: Us::us; formül yüklüyse Formul.us — PHP ile bit düzeyinde aynı)
  const us = (window.Formul && window.Formul.us) || Math.pow;
  // Çalışan satırı denetimi (Calculator::satirHatasi ile aynı sıra ve metinler); geçerliyse null
  const satirHatasi = (c, deg) => {
    const no = c.satir;
    if (!c.giris) return no + '. çalışanın giriş tarihini seçin.';
    if (Number.isNaN(c.brut) || !(c.brut > 0) || c.brut > 1e9) return no + '. çalışanın aylık brüt ücretini girin (0\'dan büyük).';
    if (Number.isNaN(c.ek) || c.ek < 0 || c.ek > 1e9) return no + '. çalışanın düzenli ek ödemeleri 0 veya pozitif olmalıdır.';
    if (D(c.giris) > deg) return no + '. çalışanın giriş tarihi değerleme gününden sonra olamaz.';
    return null;
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri; Calculator::formul ile aynı girdiler). Geçersiz satırda ya da formül
  // yoksa/hata verirse null: aşağıdaki yedek hesap aynı sırayla aynı hatayı verir.
  const FR = window.Formul ? window.Formul.arac('kidemkarsilik') : null;
  const formulHesap = (calisanlar, degIso, tavanElle, tms, yildanAz, mevcut) => {
    const deg = D(degIso);
    if (!FR || !deg || calisanlar.some((c) => satirHatasi(c, deg) !== null)) return null;
    const kayitli = tavanKayitli(degIso);
    const c = FR.hesapla({ calisanlar: calisanlar.map((x) => ({ giris: x.giris, brut: x.brut, ek: x.ek })), degerleme: degIso,
      tavan_elle_var: tavanElle === null ? 0 : 1, tavan_elle: tavanElle ?? 0, tavan_kayitli: kayitli ? 1 : 0,
      degerleme_tavani: tavanElle === null && kayitli ? tavanAt(degIso) : 0, mevcut, yildan_az: yildanAz ? 1 : 0,
      tms_var: tms === null ? 0 : 1, iskonto: tms ? tms.iskonto : 0, artis: tms ? tms.artis : 0, sure: tms ? tms.sure : 0, olasilik: tms ? tms.olasilik : 0 }, C.params);
    if (!c || !c.rows || !Array.isArray(c.rows.satirlar) || c.rows.satirlar.length !== calisanlar.length) return null;
    const rows = calisanlar.map((x, i) => {
      const r = c.rows.satirlar[i];
      return { no: x.satir, giris: dmy(x.giris), sure: { yil: r.yil, ay: r.ay, gun: r.gun, aylar: r.hizmet_ay }, kidemli: r.kidemli, dahil: r.dahil,
        giydirilmis: r.giydirilmis, esas: r.esas, tavanli: r.tavanli, kanuni: r.kanuni, tms: tms !== null ? r.tahmin : null };
    });
    const fark = c.fark;
    return { rows, tavan: c.tavan, kanuni: c.kanuni, tms: tms !== null ? c.tms : null, esasToplam: c.esasToplam, mevcut, fark, kkeg: c.kkeg,
      kayit: fark > 0 ? [GIDER, KARSILIK, fark] : (fark < 0 ? [KARSILIK, IPTAL, -fark] : null), dahil: c.dahil, haric: rows.length - c.dahil };
  };

  const hesapla = (calisanlar, degIso, tavanElle, tms, yildanAz, mevcut) => {
    if (tavanElle !== null && (Number.isNaN(tavanElle) || !(tavanElle > 0) || tavanElle > 1e9)) throw new Error('Kıdem tavanı 0\'dan büyük olmalıdır.');
    if (Number.isNaN(mevcut) || mevcut < 0 || mevcut > 1e13) throw new Error('Önceki karşılık bakiyesi 0 veya pozitif olmalıdır.');
    if (!calisanlar.length) throw new Error('En az bir çalışanın giriş tarihini ve brüt ücretini girin.');
    if (calisanlar.length > AZAMI) throw new Error('En fazla ' + AZAMI + ' çalışan girilebilir.');
    let carpanTms = null;
    if (tms !== null) {
      for (const [k, max] of [['iskonto', 100], ['artis', 100], ['sure', 50], ['olasilik', 100]]) {
        if (Number.isNaN(tms[k]) || tms[k] < 0 || tms[k] > max) throw new Error('TMS 19 tahmini için iskonto ve ücret artış oranını (%0–100), kalan süreyi (0–50 yıl) ve ayrılma olasılığını (%0–100) girin.');
      }
      carpanTms = us((1 + tms.artis / 100) / (1 + tms.iskonto / 100), tms.sure) * tms.olasilik / 100;
    }
    if (tavanElle === null && !tavanKayitli(degIso)) throw new Error('Bu tarih için kıdem tavanı kayıtlı değil; tavanı elle girin.');
    const deg = D(degIso), tavan = tavanElle !== null ? tavanElle : tavanAt(degIso);
    const rows = []; let tk = 0, tt = 0, dahilSay = 0;
    for (const c of calisanlar) {
      const no = c.satir, h = satirHatasi(c, deg);
      if (h !== null) throw new Error(h);
      const g = D(c.giris);
      const s = sure(g, deg), kidemli = s.aylar >= 12, dahil = kidemli || yildanAz;
      const giy = c.brut + c.ek, esas = Math.min(giy, tavan), carpan = s.yil + s.ay / 12 + s.gun / 365;
      const kanuni = dahil ? C.round2(esas * carpan) : 0, tahmin = carpanTms !== null ? C.round2(kanuni * carpanTms) : null;
      rows.push({ no, giris: dmy(c.giris), sure: s, kidemli, dahil, giydirilmis: C.round2(giy), esas: C.round2(esas), tavanli: giy > tavan, kanuni, tms: tahmin });
      tk += kanuni; tt += tahmin ?? 0; dahilSay += dahil ? 1 : 0;
    }
    const kanuniToplam = C.round2(tk), tmsToplam = carpanTms !== null ? C.round2(tt) : null, esasToplam = tmsToplam ?? kanuniToplam;
    const fark = C.round2(esasToplam - mevcut);
    const kayit = fark > 0 ? [GIDER, KARSILIK, fark] : (fark < 0 ? [KARSILIK, IPTAL, -fark] : null);
    return { rows, tavan, kanuni: kanuniToplam, tms: tmsToplam, esasToplam, mevcut, fark, kkeg: Math.max(0, fark), kayit, dahil: dahilSay, haric: rows.length - dahilSay };
  };

  const calc = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    reset();
    const trs = body.querySelectorAll('[data-satir]'), dolu = [];
    trs.forEach((tr, i) => {
      const v = (n) => tr.querySelector('[name="' + n + '[]"]').value.trim();
      const x = { giris: v('giris'), brut: v('brut'), ek: v('ek') };
      if (x.giris !== '' || x.brut !== '' || x.ek !== '') dolu.push(Object.assign(x, { satir: i + 1 }));
    });
    if (!dolu.length) return;
    const degIso = f.degerleme.value;
    if (!D(degIso)) return fail('Değerleme gününü seçin.');
    const bicim = 'Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).';
    const num = (v, m) => { const x = C.num(v); if (x !== null && Number.isNaN(x)) throw new Error(m); return x; };
    let s;
    try {
      const tavan = num(f.tavan.value, bicim), mevcut = num(f.mevcut.value, bicim);
      let tms = null;
      if (f.tms.checked) { tms = {}; for (const k of ['iskonto', 'artis', 'sure', 'olasilik']) tms[k] = num(f.elements[k].value, bicim) ?? NaN; }
      const liste = dolu.map((x) => {
        const m = x.satir + '. çalışanın tutarlarını yalnızca rakam ve ondalık için virgülle girin.';
        return { giris: D(x.giris) ? x.giris : null, brut: num(x.brut, m) ?? NaN, ek: num(x.ek, m) ?? 0, satir: x.satir };
      });
      s = formulHesap(liste, degIso, tavan, tms, f.yildan_az.checked, mevcut ?? 0) || hesapla(liste, degIso, tavan, tms, f.yildan_az.checked, mevcut ?? 0);
    } catch (e) { return fail(e.message); }
    out('esasToplam', T(s.esasToplam)); out('tavan', T(s.tavan)); out('kanuni', T(s.kanuni)); out('tms', s.tms !== null ? T(s.tms) : '—');
    out('mevcut', T(s.mevcut)); out('fark', s.fark < 0 ? '−' + T(-s.fark) : T(s.fark)); out('kkeg', T(s.kkeg)); out('sayi', s.dahil + ' / ' + s.haric);
    if (s.kayit) { const tr = document.createElement('tr'); tr.append(C.td(s.kayit[0]), C.td(s.kayit[1]), C.td(C.tl(s.kayit[2]), 'r')); kayitBody.replaceChildren(tr); }
    plan.replaceChildren(...s.rows.map((r) => {
      const tr = document.createElement('tr');
      tr.append(C.td(String(r.no)), C.td(r.giris), C.td(sureMetni(r.sure) + (r.kidemli ? '' : ' (1 yıldan az)')), C.td(C.tl(r.giydirilmis), 'r'),
        C.td(C.tl(r.esas) + (r.tavanli ? ' (tavan)' : ''), 'r'), C.td(C.tl(r.kanuni), 'r'), C.td(r.tms !== null ? C.tl(r.tms) : '—', 'r'));
      return tr;
    }));
    wrap.hidden = false;
  };

  const renumber = () => {
    const rows = body.querySelectorAll('[data-satir]');
    rows.forEach((r, i) => {
      const n = i + 1;
      r.querySelector('[data-no]').textContent = n + '. çalışan';
      r.querySelector('[name="giris[]"]').setAttribute('aria-label', n + '. çalışan işe giriş tarihi');
      r.querySelector('[name="brut[]"]').setAttribute('aria-label', n + '. çalışan aylık brüt ücret');
      r.querySelector('[name="ek[]"]').setAttribute('aria-label', n + '. çalışan düzenli ek ödemeler');
      const b = r.querySelector('[data-sil]'); b.hidden = rows.length <= 1; b.setAttribute('aria-label', n + '. çalışanı sil');
    });
    ekle.hidden = rows.length >= AZAMI;
  };
  ekle.addEventListener('click', () => {
    const rows = body.querySelectorAll('[data-satir]'); if (rows.length >= AZAMI) return;
    const r = rows[rows.length - 1].cloneNode(true);
    r.querySelectorAll('input').forEach((x) => { x.value = ''; });
    body.append(r); renumber(); r.querySelector('input').focus();
  });
  body.addEventListener('click', (e) => {
    const b = e.target.closest('[data-sil]'); if (!b || body.querySelectorAll('[data-satir]').length <= 1) return;
    b.closest('[data-satir]').remove(); renumber(); calc();
  });
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  renumber();
  if ([...f.querySelectorAll('[name="brut[]"]')].some((x) => x.value.trim())) calc();
});
