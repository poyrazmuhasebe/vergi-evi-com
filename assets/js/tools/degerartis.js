/* degerartis aracı istemci hesabı — app/tools/degerartis/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/degerartis/Calculator.php ile birebir aynı hesap.
  const root = document.querySelector('[data-dak]'); if (!root || !window.Calc) return;
  const { num, tl, incomeTaxCumulative } = window.Calc;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), durum = root.querySelector('[data-o-durum]');
  const istisnaVars = parseFloat(root.dataset.istisna) || 0;
  const aylar = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const keys = ['vergi', 'vergi2', 'gun', 'maliyet', 'endeksDeger', 'endeksArtis', 'endeksliMaliyet', 'kazanc', 'istisna', 'matrah'];
  const yilUyari = root.querySelector('[data-o-yil]');
  const ydUyari = root.querySelector('[data-o-yildonumu]');
  const endUyari = root.querySelector('[data-o-endeks-uyari]');
  const clear = () => { keys.forEach((k) => set(k, '—')); durum.hidden = true; yilUyari.hidden = true; ydUyari.hidden = true; endUyari.hidden = true; };
  const d = (iso) => { if (!/^\d{4}-\d{2}-\d{2}$/.test(iso)) return null; const [y, m, g] = iso.split('-').map(Number); const dt = new Date(Date.UTC(y, m - 1, g)); return dt.getUTCDate() === g ? dt : null; };
  const fd = (dt) => String(dt.getUTCDate()).padStart(2, '0') + '.' + String(dt.getUTCMonth() + 1).padStart(2, '0') + '.' + dt.getUTCFullYear();
  // Yİ-ÜFE tablosu: App\Core\Yiufe + Calculator::endeksler / eksikUyari ile aynı kural ve metinler.
  let yt = {}; try { yt = JSON.parse(document.getElementById('yiufe-data').textContent) || {}; } catch (e) { yt = {}; }
  const yAylar = Object.keys(yt).sort(), yIlk = yAylar[0] || '', ySon = yAylar[yAylar.length - 1] || '';
  const lbl = (ym) => aylar[+ym.slice(5, 7) - 1] + ' ' + ym.slice(0, 4);
  const onceki = (dt) => { if (!dt) return null; let y = dt.getUTCFullYear(), a = dt.getUTCMonth(); if (a === 0) { a = 12; y--; } return y + '-' + String(a).padStart(2, '0'); };
  const eksikUyari = (ad, ym) => ad + ' ayından önceki ayın (' + lbl(ym) + ') Yİ-ÜFE değeri '
    + (ym < yIlk ? 'tabloda yok (tablo ' + lbl(yIlk) + ' ayından başlar)' : (ym > ySon ? 'henüz yayımlanmadı (son veri: ' + lbl(ySon) + ')' : 'tabloda yok'))
    + '; endeksleme için değeri elle girin.';
  const has = (ym) => Object.prototype.hasOwnProperty.call(yt, ym);
  const endeksler = (ae, se, alis, satis) => {
    const o = { alis: ae, satis: se, kaynak: { alis: null, satis: null }, ay: { alis: onceki(alis), satis: onceki(satis) }, uyari: [] }, eksik = [];
    for (const [k, ad] of [['alis', 'Alış'], ['satis', 'Satış']]) {
      const ym = o.ay[k];
      if (o[k] !== null) { o.kaynak[k] = 'kullanici'; continue; }
      if (ym === null) continue;
      if (has(ym)) { o[k] = yt[ym]; o.kaynak[k] = 'tablo'; continue; }
      eksik.push(k); o.uyari.push(eksikUyari(ad, ym));
    }
    if (eksik.length === 1) {
      const dg = eksik[0] === 'alis' ? 'satis' : 'alis';
      if (o.kaynak[dg] === 'tablo') { o[dg] = null; o.kaynak[dg] = null; o.uyari.push('Endeksleme yapılmadan hesaplandı.'); }
    }
    return o;
  };
  const userEndeks = (k) => { const x = num(f[k].value); return x === null || Number.isNaN(x) ? null : x; };
  // Alan altı bilgi ve öneri (placeholder): tarih değişince tablo değeri gösterilir; kullanıcı alanı doldurursa o kullanılır.
  const ay = () => {
    const o = { alis: onceki(d(f.alis_tarih.value)), satis: onceki(d(f.satis_tarih.value)) };
    for (const [k, ad] of [['alis', 'Alış'], ['satis', 'Satış']]) {
      const el = root.querySelector('[data-ay="' + k + '"]'), inp = f[k + '_endeks'], ym = o[k];
      inp.placeholder = ym && has(ym) ? tl(yt[ym]) : 'Tarihe göre tablodan';
      el.textContent = !ym ? '' : (has(ym) ? lbl(ym) + ' endeksi: ' + tl(yt[ym]) + ' (Yİ-ÜFE tablosu)' : (inp.value.trim() !== '' ? lbl(ym) + ' endeksi' : eksikUyari(ad, ym)));
    }
  };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #degerartis-hata-js).
  const strip = (el) => (el.getAttribute('aria-describedby') || '').split(' ').filter((x) => x && !x.startsWith('degerartis-hata'));
  const inv = (el) => { if (Array.isArray(el)) return el.forEach((x) => inv(x)); if (!el) return; el.setAttribute('aria-invalid', 'true'); el.setAttribute('aria-describedby', ['degerartis-hata-js'].concat(strip(el)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((el) => { el.removeAttribute('aria-invalid'); const d = strip(el); d.length ? el.setAttribute('aria-describedby', d.join(' ')) : el.removeAttribute('aria-describedby'); });
  const calc = () => {
    ay(); err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ valid();
    const fail = (m, el) => { err.textContent = m; err.hidden = false; inv(el); clear(); };
    const raw = (k) => num(f[k].value);
    if (raw('alis_bedel') === null && raw('satis_bedel') === null) return clear();
    const n = {}; for (const k of ['alis_bedel', 'satis_bedel', 'alis_gider', 'satis_gider', 'alis_endeks', 'satis_endeks', 'diger', 'istisna']) n[k] = raw(k);
    const bozuk = Object.keys(n).filter((k) => Number.isNaN(n[k]));
    if (bozuk.length) return fail('Tutar ve endeksleri yalnızca rakam ve ondalık için virgülle girin (ör. 2.000.000,00).', bozuk.map((k) => f[k]));
    if (n.istisna === null) n.istisna = istisnaVars;
    const alis = d(f.alis_tarih.value), satis = d(f.satis_tarih.value);
    if (!alis || !satis) return fail('Alış ve satış tarihlerini seçin.', [!alis && f.alis_tarih, !satis && f.satis_tarih].filter(Boolean));
    const ab = n.alis_bedel ?? 0, sb = n.satis_bedel ?? 0, ag = n.alis_gider ?? 0, sg = n.satis_gider ?? 0, ist = n.istisna, dig = n.diger ?? 0;
    if (!(ab > 0) || ab > 1e13) return fail('Alış bedelini girin (0\'dan büyük olmalı).', f.alis_bedel);
    if (!(sb > 0) || sb > 1e13) return fail('Satış bedelini girin (0\'dan büyük olmalı).', f.satis_bedel);
    const neg = [['alis_gider', ag], ['satis_gider', sg], ['istisna', ist], ['diger', dig]].find(([, x]) => x < 0 || x > 1e13);
    if (neg) return fail('Gider, istisna ve diğer gelir tutarları negatif olamaz.', f[neg[0]]);
    if (satis < alis) return fail('Satış tarihi alış tarihinden önce olamaz.', [f.alis_tarih, f.satis_tarih]);
    const en = endeksler(userEndeks('alis_endeks'), userEndeks('satis_endeks'), alis, satis);
    const ae = en.alis, se = en.satis;
    if ((ae === null) !== (se === null)) return fail('Endekslemeyi kullanmak için iki endeks değerini birlikte girin.', ae === null ? f.alis_endeks : f.satis_endeks);
    if (ae !== null && (!(ae > 0) || !(se > 0))) return fail('Yİ-ÜFE endeks değerleri 0\'dan büyük olmalıdır.', [!(ae > 0) && f.alis_endeks, !(se > 0) && f.satis_endeks].filter(Boolean));
    const sureYil = f.alis_tarih.value < '2007-01-01' ? 4 : 5;
    // Calculator::dolum ile aynı: son yılın aynı günü; o gün yoksa (29 Şubat) ayın son günü (VUK md. 18).
    const dy = alis.getUTCFullYear() + sureYil, dm = alis.getUTCMonth();
    const dolum = new Date(Date.UTC(dy, dm, Math.min(alis.getUTCDate(), new Date(Date.UTC(dy, dm + 1, 0)).getUTCDate())));
    const muaf = satis > dolum, gun = Math.round((satis - alis) / 86400000);
    const maliyet = ab + ag, endeksVar = ae !== null, artis = endeksVar ? (se - ae) / ae * 100 : null;
    const endekslendi = endeksVar && Math.round(artis * 1e6) / 1e6 >= 10;
    const em = endekslendi ? maliyet * se / ae : maliyet;
    const kazanc = Math.max(0, sb - em - sg), istT = muaf ? 0 : Math.min(kazanc, ist), matrah = muaf ? 0 : kazanc - istT;
    const vergi = matrah > 0 ? incomeTaxCumulative(dig, matrah, 'diger') : 0;
    set('vergi', tl(vergi) + '\u00a0TL'); set('vergi2', tl(vergi) + '\u00a0TL'); set('gun', gun + ' gün'); set('maliyet', tl(maliyet) + '\u00a0TL');
    const ka = (k) => (k === 'tablo' ? 'tablodan' : 'girilen');
    set('endeksDeger', endeksVar ? tl(ae) + ' (' + ka(en.kaynak.alis) + ') / ' + tl(se) + ' (' + ka(en.kaynak.satis) + ')' : '—');
    endUyari.textContent = en.uyari.join(' '); endUyari.hidden = en.uyari.length === 0;
    set('endeksArtis', endeksVar ? '%' + tl(artis) + (endekslendi ? ' (endekslendi)' : ' (%10 altı, endekslenmedi)') : 'Girilmedi');
    set('endeksliMaliyet', tl(em) + '\u00a0TL'); set('kazanc', tl(kazanc) + '\u00a0TL'); set('istisna', tl(istT) + '\u00a0TL'); set('matrah', tl(matrah) + '\u00a0TL');
    durum.hidden = false;
    durum.textContent = muaf
      ? 'Satış, ' + sureYil + ' yıllık elde tutma süresi dolduktan sonra yapılmış (süre ' + fd(dolum) + ' günü sona erdi). Değer artışı vergiye tabi değildir.'
      : 'Satış, ' + sureYil + ' yıllık elde tutma süresi içinde yapılmış (süre ' + fd(dolum) + ' günü sona erer; vergisiz satış en erken ' + fd(new Date(dolum.getTime() + 86400000)) + '). Kazanç vergiye tabidir.';
    ydUyari.hidden = satis.getTime() !== dolum.getTime(); // Calculator 'yildonumu' ile aynı
    yilUyari.hidden = String(satis.getUTCFullYear()) === yilUyari.dataset.yil;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.alis_bedel.value || f.satis_bedel.value) calc(); else ay();
});
