/* yenidendegerleme aracı istemci hesabı — app/tools/yenidendegerleme/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/yenidendegerleme/Calculator.php (form, kontrol, hesapla) ile birebir aynı hesap ve aynı metinler.
  const root = document.querySelector('[data-yd]'); if (!root || !window.Calc) return;
  const { num, tl, round2 } = window.Calc;
  let P = {}; try { P = JSON.parse(document.getElementById('yd-params').textContent || '{}'); } catch (_) { P = {}; }
  const OR = P.oranlar || {}, TH = P.turHata || {}, TURLER = P.turler || [], DK = P.donemKisa || {}, MAX = P.max || 10;
  const DON = { g1: 1, g2: 2, g3: 3, yil: 4 };
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const S = (n) => { if (n === null || n === undefined) return '—'; const r = round2(n); return (r < 0 ? '−' : '') + tl(Math.abs(r)) + '\u00a0TL'; };
  const fmt = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 2 });
  const pct = (n) => (n === null || n === undefined ? 'oran yok' : '%' + fmt(n));
  const radio = (n) => { const el = f.elements[n]; return el ? el.value : undefined; }; // radyo grubu (RadioNodeList) ve select için ortak
  const val = (n) => (f.elements[n] ? String(f.elements[n].value).trim() : '');
  const tab = () => OR[val('yil')] || { g1: null, g2: null, g3: null, yil: null, yilDurum: null };
  const dlbl = (tb, d) => pct(tb[d]) + (d === 'yil' && tb.yilDurum === 'bekleniyor' ? ', tebliğ bekleniyor' : '');
  const paramNot = (y, tb) => y + ' yeniden değerleme oranları: 1. geçici dönem ' + pct(tb.g1) + ', 2. geçici dönem ' + pct(tb.g2)
    + ', 3. geçici dönem ' + pct(tb.g3) + ', yıl sonu ' + pct(tb.yil) + (tb.yilDurum === 'bekleniyor' ? ' (hesaplanan; tebliğ bekleniyor)' : '') + '.';

  const kontrol = (ks, yil) => {
    for (const x of ks) {
      const i = x.satir, ad = i + '. satır' + (x.ad !== '' ? ' (' + x.ad + ')' : '');
      if (!(x.brut > 0)) return [ad + ': brüt değeri (maliyet bedelini) girin.', ['brut' + i]];
      if (x.tur !== 'amortismana') return [ad + ': ' + (TH[x.tur] || 'bu kıymet yeniden değerlenemez.'), ['tur' + i]];
      if (x.girisYili !== null && x.girisYili > yil) return [ad + ': aktife giriş yılı değerleme yılından sonra olamaz.', ['giris' + i]];
      if (x.girisYili !== null && x.girisYili === yil) return [ad + ': ' + TH.yeni, ['giris' + i]];
      if (x.birikmis > x.brut) return [ad + ': birikmiş amortisman brüt değerden büyük olamaz.', ['bir' + i]];
      if (x.amortOran !== null && x.amortOran > 100) return [ad + ': amortisman oranı %100\'den büyük olamaz.', ['aor' + i]];
    }
    return null;
  };
  const hesapla = (ks, yil, oran, oncekiOran, donem, onceki) => {
    const o = oran / 100, op = onceki === 'yok' ? 0 : oncekiOran / 100, kd = DON[donem], donemli = kd < 4 || onceki !== 'yok';
    const sumKeys = ['brut', 'birikmis', 'esasBirikmis', 'ayrilmisSayilan', 'net', 'yeniBrut', 'yeniBirikmis', 'yeniNet', 'artis', 'oncekiArtis', 'kaydedilecek', 'brutFark', 'birFark', 'yillikAmort', 'kumAmort', 'oncekiKumAmort', 'donemAmort'];
    const top = {}; sumKeys.forEach((k) => { top[k] = 0; });
    let amortVar = false; const rows = [];
    for (const x of ks) {
      const brut = x.brut, r = x.amortOran;
      const gereken = r !== null && x.girisYili !== null ? Math.min(brut, brut * r / 100 * (yil - x.girisYili)) : null;
      const esas = gereken !== null ? Math.max(x.birikmis, gereken) : x.birikmis;
      const net = brut - esas, yeniBrut = brut * (1 + o), yeniBir = esas * (1 + o), yeniNet = net * (1 + o), artis = net * o, oncekiArtis = net * op;
      const row = { satir: x.satir, ad: x.ad, brut, birikmis: x.birikmis, gereken, esasBirikmis: esas, ayrilmisSayilan: esas - x.birikmis, net,
        yeniBrut, yeniBirikmis: yeniBir, yeniNet, artis, oncekiArtis, kaydedilecek: artis - oncekiArtis,
        brutFark: brut * (o - op), birFark: esas * (o - op), yillikAmort: null, kumAmort: null, oncekiKumAmort: null, donemAmort: null };
      if (r !== null) {
        amortVar = true;
        row.yillikAmort = Math.min(yeniBrut * r / 100, yeniNet);
        if (donemli) {
          const oncekiBrut = brut * (1 + op), oncekiNet = net * (1 + op);
          row.kumAmort = Math.min(yeniBrut * r / 100 * kd / 4, yeniNet);
          row.oncekiKumAmort = kd > 1 ? Math.min(oncekiBrut * r / 100 * (kd - 1) / 4, oncekiNet) : 0;
          row.donemAmort = Math.max(0, row.kumAmort - row.oncekiKumAmort);
        }
      }
      sumKeys.forEach((k) => { top[k] += row[k] ?? 0; });
      rows.push(row);
    }
    return { yil, oran, oncekiOran: onceki === 'yok' ? null : oncekiOran, donem, onceki, k: kd, donemli, amortVar, rows, toplam: top, notlar: notlarYap(top, oran, oncekiOran, onceki, kd, donemli, amortVar) };
  };
  // Sonuç açıklama notları (Calculator::notlar ile aynı; formül ve yedek hesap ortak)
  const notlarYap = (top, oran, oncekiOran, onceki, kd, donemli, amortVar) => {
    const notlar = [];
    if (top.ayrilmisSayilan > 0.004) notlar.push('Ayrılmamış amortisman ayrılmış sayıldı: birikmiş amortisman, aktife giriş yılı ve amortisman oranına göre ayrılması gereken tutara tamamlandı (toplam ' + tl(top.ayrilmisSayilan) + '\u00a0TL). Değerleme bu tutar düşülmüş net değer üzerinden yapıldı.');
    if (onceki !== 'yok') {
      notlar.push('Oran yıl başı değerlerine uygulandı; ' + DK[onceki] + 'de kaydedilen ' + tl(top.oncekiArtis) + '\u00a0TL düşülerek yalnız fark kaydedilir.');
      if (oran < oncekiOran) notlar.push('Uygulanan oran önceki dönemde uygulanan orandan düşük; kaydedilecek fark negatiftir (kayıt ters yönlüdür).');
    }
    if (amortVar && donemli) {
      notlar.push(kd < 4
        ? 'Bu dönem amortismanı: yeni brüt × oran × ' + kd + '/4 kümülatif tutardan önceki geçici dönemlerde ayrılan kümülatif amortisman düşülerek bulundu' + (onceki === 'yok' && kd > 1 ? ' (önceki dönemlerin değerlenmemiş tutarlar üzerinden ayrıldığı varsayıldı).' : '.')
        : 'Yıl sonu amortismanı: yeni brüt × oran yıllık tutarından önceki geçici dönemlerde ayrılan kümülatif amortisman düşülerek bulundu.');
    }
    return notlar;
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri; Calculator::formul ile aynı girdiler). Formül yoksa/hata verirse null (yedek hesap).
  const FR = window.Formul ? window.Formul.arac('yenidendegerleme') : null;
  const SUM = ['brut', 'birikmis', 'esasBirikmis', 'ayrilmisSayilan', 'net', 'yeniBrut', 'yeniBirikmis', 'yeniNet', 'artis', 'oncekiArtis', 'kaydedilecek', 'brutFark', 'birFark', 'yillikAmort', 'kumAmort', 'oncekiKumAmort', 'donemAmort'];
  const formulHesap = (ks, yil, oran, oncekiOran, donem, onceki) => {
    if (!FR || ks.some((x) => ![x.brut, x.birikmis, x.amortOran ?? 0].every(Number.isFinite))) return null;
    const c = FR.hesapla({ kiymetler: ks.map((x) => ({ brut: x.brut, birikmis: x.birikmis, amort_oran: x.amortOran, giris_yili: x.girisYili })), yil, oran, donem, onceki,
      onceki_oran_var: oncekiOran === null ? 0 : 1, onceki_oran: oncekiOran ?? 0 }, window.Calc.params);
    if (!c || !c.rows || !Array.isArray(c.rows.satirlar) || c.rows.satirlar.length !== ks.length) return null;
    const top = {}; SUM.forEach((k) => { top[k] = c[k]; });
    const rows = ks.map((x, i) => {
      const r = c.rows.satirlar[i], amort = x.amortOran !== null, dA = amort && c.donemli;
      const row = { satir: x.satir, ad: x.ad, brut: x.brut, birikmis: x.birikmis, gereken: amort && x.girisYili !== null ? r.gereken : null };
      SUM.slice(2).forEach((k) => { row[k] = r[k]; });
      if (!amort) row.yillikAmort = null;
      if (!dA) { row.kumAmort = null; row.oncekiKumAmort = null; row.donemAmort = null; }
      return row;
    });
    return { yil, oran, oncekiOran: onceki === 'yok' ? null : oncekiOran, donem, onceki, k: c.k, donemli: c.donemli, amortVar: c.amortVar, rows, toplam: top,
      notlar: notlarYap(top, oran, oncekiOran, onceki, c.k, c.donemli, c.amortVar) };
  };
  const form = () => {
    const fail = (m, alan) => ({ sonuc: null, hata: m, hataAlan: alan });
    const yil = parseInt(val('yil'), 10) || 0;
    const donem = Object.prototype.hasOwnProperty.call(DON, radio('ddonem')) ? radio('ddonem') : 'yil';
    const onceki = ['g1', 'g2', 'g3'].includes(radio('onceki')) ? radio('onceki') : 'yok';
    const n = {}; ['oran', 'onceki_oran'].forEach((k) => { n[k] = num(val(k)); });
    for (let i = 1; i <= MAX; i++) ['brut', 'bir', 'aor'].forEach((k) => { n[k + i] = num(val(k + i)); });
    const keys = Object.keys(n);
    const bad = keys.filter((k) => n[k] !== null && Number.isNaN(n[k]));
    if (bad.length) return fail('Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 200.000,00).', bad);
    const badYil = []; for (let i = 1; i <= MAX; i++) if (val('giris' + i) !== '' && !/^\d{4}$/.test(val('giris' + i))) badYil.push('giris' + i);
    if (badYil.length) return fail('Aktife giriş yılını dört haneli yazın (ör. 2019).', badYil);
    const neg = keys.filter((k) => n[k] !== null && n[k] < 0);
    if (neg.length) return fail('Tutar ve oranlar negatif olamaz.', neg);
    const big = keys.filter((k) => n[k] !== null && n[k] > 1e13);
    if (big.length) return fail('Tutar en fazla 10.000.000.000.000\u00a0TL olabilir.', big);
    const ks = [];
    for (let i = 1; i <= MAX; i++) {
      if (n['brut' + i] === null && n['bir' + i] === null && n['aor' + i] === null && val('giris' + i) === '') continue;
      const tur = val('tur' + i);
      ks.push({ satir: i, ad: val('ad' + i).slice(0, 80), tur: TURLER.includes(tur) ? tur : 'amortismana', brut: n['brut' + i] ?? 0, birikmis: n['bir' + i] ?? 0,
        amortOran: n['aor' + i], girisYili: val('giris' + i) !== '' ? parseInt(val('giris' + i), 10) : null });
    }
    if (!ks.length) return fail('En az bir kıymetin brüt değerini (maliyet bedelini) girin.', ['brut1']);
    if (n.oran !== null && n.oran > 1000) return fail('Yeniden değerleme oranı en fazla %1.000 olabilir.', ['oran']);
    if (n.onceki_oran !== null && n.onceki_oran > 1000) return fail('Yeniden değerleme oranı en fazla %1.000 olabilir.', ['onceki_oran']);
    if (onceki !== 'yok' && DON[onceki] >= DON[donem]) return fail('Önceki değerleme dönemi, uygulanacak dönemden önce olmalıdır.', ['onceki']);
    const tb = OR[String(yil)] || null;
    const oran = n.oran ?? (tb ? tb[donem] ?? null : null);
    if (oran === null) return fail(yil + ' ' + DK[donem] + ' için tabloda oran yok; oranı "Uygulanacak oran" alanına yazın.', ['oran']);
    let oncekiOran = null;
    if (onceki !== 'yok') {
      oncekiOran = n.onceki_oran ?? (tb ? tb[onceki] ?? null : null);
      if (oncekiOran === null) return fail(yil + ' ' + DK[onceki] + ' için tabloda oran yok; oranı "Önceki dönemde uygulanan oran" alanına yazın.', ['onceki_oran']);
    }
    const k = kontrol(ks, yil); if (k) return fail(k[0], k[1]);
    let sonuc;
    try { sonuc = formulHesap(ks, yil, oran, oncekiOran, donem, onceki) || hesapla(ks, yil, oran, oncekiOran, donem, onceki); } catch (e) {
      return fail(e.message, e && typeof e.alan === 'string' && e.alan ? e.alan.split(',') : []);
    }
    if (n.oran === null && donem === 'yil' && tb && tb.yilDurum === 'bekleniyor') sonuc.notlar.unshift(yil + ' yıl sonu oranı (%' + fmt(oran) + ') Ekim ayı Yİ-ÜFE verisinden hesaplanmıştır; Bakanlık tebliği henüz yayımlanmadı. Tebliğdeki oranı "Uygulanacak oran" alanına yazarak kontrol edin.');
    return { sonuc, hata: null, hataAlan: [] };
  };

  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('yd-hata'));
  const target = (n) => (n === 'onceki' ? f.querySelector('[aria-labelledby="yd-onceki-lbl"]') : n === 'ddonem' ? f.querySelector('[aria-labelledby="yd-donem-lbl"]') : f.elements[n]);
  const inv = (names) => names.forEach((n) => { const x = target(n); if (!x || !x.setAttribute) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['yd-hata-js'].concat(strip(x)).join(' ')); });
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const dd = strip(x); dd.length ? x.setAttribute('aria-describedby', dd.join(' ')) : x.removeAttribute('aria-describedby'); });
  const KEYS = ['brut', 'esasBirikmis', 'net', 'oran', 'yeniBrut', 'yeniBirikmis', 'yeniNet', 'artis', 'oncekiArtis', 'kaydedilecek', 'kaydedilecek2', 'kaydedilecek3', 'yillikAmort', 'donemAmort', 'brutFark', 'birFark'];
  const only = (k, on) => { const el = root.querySelector('[data-only="' + k + '"]'); if (el) el.hidden = !on; };
  const clear = () => { KEYS.forEach((k) => set(k, '—')); root.querySelector('[data-o-rows]').replaceChildren(); root.querySelector('[data-o-notlar]').hidden = true; only('onceki', false); only('amort', false); only('donem', false); };
  const showRows = () => {
    // Dolu son satıra kadar satırları göster (en az 5); "Satır ekle" düğmesi sonraki gizli satırı açar.
    const rows = Array.from(f.querySelectorAll('[data-row]'));
    const add = f.querySelector('[data-add]'); add.hidden = rows.every((r) => !r.hidden);
  };
  const refreshLabels = () => {
    const tb = tab();
    Object.keys(DON).forEach((d) => { const el = f.querySelector('[data-dl="' + d + '"]'); if (el) el.textContent = (el.dataset.ad ? el.dataset.ad + ' — ' : '') + dlbl(tb, d); });
    const d = radio('ddonem') || 'yil', o = radio('onceki') || 'yok';
    f.elements.oran.placeholder = tb[d] === null || tb[d] === undefined ? '' : fmt(tb[d]);
    f.elements.onceki_oran.placeholder = o !== 'yok' && tb[o] !== null && tb[o] !== undefined ? fmt(tb[o]) : '';
    root.querySelector('[data-o-param]').textContent = paramNot(val('yil'), tb);
  };
  const dolu = () => { for (let i = 1; i <= MAX; i++) if (['brut', 'bir', 'aor', 'giris'].some((k) => val(k + i) !== '')) return true; return false; };
  // Sunucunun yıl/dönem seçim hatası (tabloda olmayan değer) ilk yüklemede korunur; kullanıcı formla etkileşince kalkar.
  let secimHata = !!f.querySelector('[data-secim-hata]');
  const calc = (ev) => {
    if (secimHata && !ev) { refreshLabels(); return; }
    secimHata = false;
    err.hidden = true; { const ssr = f.querySelector('.alert-error:not([data-err])'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); } } valid();
    refreshLabels();
    if (!dolu()) return clear();
    const r = form();
    if (r.hata) { err.textContent = r.hata; err.hidden = false; inv(r.hataAlan); return clear(); }
    const v = r.sonuc, t = v.toplam;
    ['brut', 'esasBirikmis', 'net', 'yeniBrut', 'yeniBirikmis', 'yeniNet', 'artis', 'oncekiArtis', 'kaydedilecek', 'yillikAmort', 'donemAmort', 'brutFark', 'birFark'].forEach((k) => set(k, S(t[k])));
    set('kaydedilecek2', S(t.kaydedilecek)); set('kaydedilecek3', S(t.kaydedilecek)); set('oran', pct(v.oran));
    set('oncekiOran', v.onceki !== 'yok' ? pct(v.oncekiOran) : ''); if (v.onceki === 'yok') set('oncekiArtis', '—'); set('kist', v.k + '/4 kümülatif');
    only('onceki', v.onceki !== 'yok'); only('amort', v.amortVar); only('donem', v.amortVar && v.donemli);
    const tbody = root.querySelector('[data-o-rows]');
    tbody.replaceChildren(...v.rows.map((x) => { const tr = document.createElement('tr'); tr.append(window.Calc.td(x.satir + '. ' + (x.ad !== '' ? x.ad : 'Kıymet')), window.Calc.td(S(x.yeniBrut), 'r'), window.Calc.td(S(x.yeniBirikmis), 'r'), window.Calc.td(S(x.kaydedilecek), 'r'), window.Calc.td(S(x.yillikAmort), 'r')); return tr; }));
    const ul = root.querySelector('[data-o-notlar]');
    ul.replaceChildren(...v.notlar.map((s) => { const li = document.createElement('li'); li.textContent = s; return li; })); ul.hidden = v.notlar.length === 0;
  };
  f.querySelector('[data-add]').addEventListener('click', () => {
    const next = f.querySelector('[data-row][hidden]'); if (next) { next.hidden = false; const inp = next.querySelector('input'); if (inp) inp.focus(); } showRows();
  });
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(e); });
  showRows();
  if (dolu()) calc(); else refreshLabels();
});
