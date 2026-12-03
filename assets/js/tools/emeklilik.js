/* emeklilik aracı istemci hesabı — app/tools/emeklilik/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="emeklilik-js"> bloğundan okunur. */
(() => {
  'use strict';
  const J = JSON.parse(document.getElementById('emeklilik-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // Calculator.php ile birebir aynı kurallar (app/tools/emeklilik/Calculator.php).
  const root = document.querySelector('[data-emeklilik]'); if (!root) return;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const D = (iso) => { if (!/^\d{4}-\d{2}-\d{2}$/.test(iso || '')) return null; const [y, m, g] = iso.split('-').map(Number); const d = new Date(Date.UTC(y, m - 1, g)); return d.getUTCDate() === g ? d : null; };
  const addY = (d, n) => new Date(Date.UTC(d.getUTCFullYear() + n, d.getUTCMonth(), d.getUTCDate()));
  const addD = (d, n) => new Date(d.getTime() + n * 86400000);
  const fd = (d) => String(d.getUTCDate()).padStart(2, '0') + '.' + String(d.getUTCMonth() + 1).padStart(2, '0') + '.' + d.getUTCFullYear();
  const md = (d) => (d.getUTCMonth() + 1) * 100 + d.getUTCDate();
  const age = (b, t) => t.getUTCFullYear() - b.getUTCFullYear() - (md(t) < md(b) ? 1 : 0);
  const iso = (d) => d.toISOString().slice(0, 10);
  const n0 = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 0 });
  // 506 geçici 81/B (23.05.2002 tablosu) ve 81/C yaş tablosu — Calculator::TAM_TABLO / KISMI_YAS ile aynı.
  const TAM = {
    k: [['1984-05-23', 5000], ['1985-05-23', 5000], ['1986-05-23', 5075], ['1987-05-23', 5150], ['1988-05-23', 5225], ['1989-05-23', 5300], ['1990-05-23', 5375], ['1991-05-23', 5450], ['1992-05-23', 5525], ['1993-05-23', 5600], ['1994-05-23', 5675], ['1995-05-23', 5750], ['1996-05-23', 5825], ['1997-05-23', 5900], ['1999-09-08', 5975]],
    e: [['1979-05-23', 5000], ['1980-11-23', 5000], ['1982-05-23', 5075], ['1983-11-23', 5150], ['1985-05-23', 5225], ['1986-11-23', 5300], ['1988-05-23', 5375], ['1989-11-23', 5450], ['1991-05-23', 5525], ['1992-11-23', 5600], ['1994-05-23', 5675], ['1995-11-23', 5750], ['1997-05-23', 5825], ['1998-11-23', 5900], ['1999-09-08', 5975]],
  };
  const KISMI_YAS = [['2002-05-23', 50, 55], ['2005-05-23', 52, 56], ['2008-05-23', 54, 57], ['2011-05-23', 56, 58], ['2014-05-23', 58, 59], [null, 58, 60]];
  const once1999Tam = (c, g) => { const s = iso(g); for (const [son, gun] of TAM[c === 'k' ? 'k' : 'e']) if (s <= son) return gun; return 5975; };
  const once1999KismiYas = (c, dogum, kosul) => {
    for (const [son, yk, ye] of KISMI_YAS) { const yas = c === 'k' ? yk : ye, a = addY(dogum, yas), t = a > kosul ? a : kosul; if (son === null || iso(t) <= son) return yas; }
    return c === 'k' ? 58 : 60;
  };
  const sonra2008Kismi = (g) => Math.min(5400, 4600 + 100 * Math.max(0, g.getUTCFullYear() - 2008));
  const kismiGun = (st, g) => (st === '4a' ? sonra2008Kismi(g) : 5400);
  // Bilgi metinleri Calculator::once1999Bilgi() / BILGI_1999_2008 ile aynı (sunucudan basılır).
  const BILGI = J.BILGI;
  const kademeYas = (c, y, ek) => { const add = y < 2036 ? 0 : Math.min(7, Math.floor((y - 2036) / 2) + 1); return Math.min(65, (c === 'k' ? 58 : 60) + add + ek); };
  const donem = (st, g) => { const s = iso(g); if (s <= '1999-09-08') return 'once1999'; return s <= '2008-04-30' ? '1999_2008' : 'sonra2008'; };
  const secenek = (c, ad, yas, ek, sigYil, gun) => {
    const eksik = Math.max(0, gun - c.prim), gunT = addD(c.bugun, Math.ceil(eksik * 365 / c.yillik));
    const sigT = sigYil === null ? null : addY(c.giris, sigYil);
    const kosul = sigT && sigT > gunT ? sigT : gunT;
    if (yas === -1) yas = kademeYas(c.cins, gunT.getUTCFullYear(), ek);
    else if (yas === -2) yas = once1999KismiYas(c.cins, c.dogum, kosul);
    const yasT = yas === null ? null : addY(c.dogum, yas);
    const t = yasT && yasT > kosul ? yasT : kosul;
    return { ad, yas, sigYil, gun, eksik, gunT, sigT, yasT, t, yasinda: age(c.dogum, t), ok: t <= c.bugun };
  };
  const hesapla = (st, cins, dogum, giris, prim, bugun, yillik) => {
    if (dogum.getUTCFullYear() < 1920 || dogum >= bugun) throw 'Doğum tarihini kontrol edin.';
    if (giris <= dogum) throw 'İlk sigortalılık tarihi doğum tarihinden sonra olmalıdır.';
    if (giris > bugun) throw 'İlk sigortalılık tarihi bugünden sonra olamaz.';
    if (prim < 0 || prim > 20000) throw 'Prim gün sayısı 0 ile 20.000 arasında olmalıdır.';
    if (yillik < 1 || yillik > 360) throw 'Yılda çalışılacak gün 1 ile 360 arasında olmalıdır.';
    const c = { cins, dogum, giris, prim, bugun, yillik }, k = cins === 'k', dn = donem(st, giris), s = [], notlar = [];
    let ad, yok = null;
    if (dn === 'once1999') {
      ad = '08.09.1999 ve öncesi';
      if (st === '4a') {
        s.push(secenek(c, 'Tam emeklilik (EYT, yaş şartı yok)', null, 0, k ? 20 : 25, once1999Tam(cins, giris)));
        s.push(secenek(c, 'Yaştan emeklilik (15 yıl, 3600 gün, kısmi aylık)', -2, 0, 15, 3600));
        notlar.push('7438 sayılı Kanun (EYT) ile 08.09.1999 öncesi sigortalılar için tam emeklilikte yaş şartı kaldırıldı; sigortalılık süresi ve prim günü şartı devam eder. Prim günü, 23.05.2002 tarihindeki sigortalılık sürenize göre 506 sayılı Kanun geçici 81/B tablosundan bulunur.');
        notlar.push("Yaştan emeklilikte yaş, 15 yıl ve 3600 gün şartlarının yerine getirildiği tarihe göre belirlenir (506 geçici 81/C). Araç, prim günü tamamlanmışsa şartın bugün tamamlandığını varsayar; şartları daha önce (ör. 24.05.2014'ten önce) tamamladıysanız yaşınız daha düşük olabilir.");
      } else yok = BILGI[st];
    } else if (dn === '1999_2008') {
      ad = '09.09.1999 – 30.04.2008';
      if (st === '4a') {
        s.push(secenek(c, 'Tam emeklilik (7000 gün)', k ? 58 : 60, 0, null, 7000));
        s.push(secenek(c, 'Yaş + 25 yıl + 4500 gün', k ? 58 : 60, 0, 25, 4500));
      } else yok = BILGI.d2;
    } else {
      ad = '01.05.2008 ve sonrası';
      s.push(secenek(c, 'Tam emeklilik (' + (st === '4a' ? '7200' : '9000') + ' gün)', -1, 0, null, st === '4a' ? 7200 : 9000));
      const kg = kismiGun(st, giris);
      s.push(secenek(c, 'Yaştan emeklilik (yaş + 3, ' + kg + ' gün, kısmi aylık)', -1, 3, null, kg));
      notlar.push("5510 md. 28 uyarınca 58/60 yaş şartı 2036'dan itibaren kademeli olarak artar (en çok 65). Yaş, prim günü şartının doldurulduğu tarihte geçerli olan yaş haddine göre belirlenir.");
      notlar.push(st === '4a'
        ? 'Yaştan aylıkta (md. 28/3) aranan 5400 gün, 4/a için geçici md. 6 uyarınca ilk sigortalılık yılına göre 4600 günden başlar ve her takvim yılı 100 gün artar.'
        : 'Yaştan aylıkta (md. 28/3) 4/b ve 4/c için 5400 gün aranır; 4600 günden başlayan kademe (geçici md. 6) yalnızca 4/a sigortalılarına uygulanır.');
      if (st === '4c' && iso(giris) <= '2008-09-30') notlar.push("01.05.2008 sonrası 4/c'de şartlar 5510 md. 28'e göredir (Tahsis Tebliği, RG 27019 md. 8); aylık tutarı 5434'e göre hesaplanabilir.");
    }
    let en = null; s.forEach((x, i) => { if (en === null || x.t < s[en].t) en = i; });
    return { ad, s, en, notlar, yok };
  };
  const td = (main, sub, cls) => { const el = document.createElement('td'); if (cls) el.className = cls; const b = document.createElement(cls === 'r strong' ? 'strong' : 'span'); b.textContent = main; el.append(b); if (sub) { const sm = document.createElement('small'); sm.textContent = sub; el.append(sm); } if (cls === 'r strong') el.className = 'r'; return el; };
  const out = (k) => root.querySelector('[data-o="' + k + '"]');
  const clear = () => { out('tarih').textContent = '—'; out('ozet').textContent = ''; out('hesaplanamadi').hidden = true; root.querySelector('[data-rows]').replaceChildren(); out('notlar').replaceChildren(); };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #emeklilik-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('emeklilik-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x || !x.setAttribute) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['emeklilik-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  // hesapla() mesajından hatalı alan(lar) (Calculator.php mesajları ve görünümdeki $hataAlan ile aynı).
  const grp = (id) => f.querySelector('[aria-labelledby="' + id + '"]');
  const alan = (m) => m.startsWith('Sigortalılık statüsünü') ? grp('emk-statu-lbl') : m === 'Cinsiyet seçin.' ? grp('emk-cins-lbl')
    : m === 'Doğum tarihini kontrol edin.' ? f.dogum : m.startsWith('İlk sigortalılık tarihi doğum') ? [f.dogum, f.giris] : m.startsWith('İlk sigortalılık tarihi') ? f.giris
    : m.startsWith('Prim gün sayısı') ? f.prim : m.startsWith('Yılda çalışılacak') ? f.yillik : null;
  const fail = (m, x) => { err.textContent = m; err.hidden = false; inv(x === undefined ? alan(m) : x); clear(); };
  const calc = () => {
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ valid();
    const dogum = D(f.dogum.value), giris = D(f.giris.value), p = f.prim.value.trim(), y = f.yillik.value.trim();
    if (!dogum || !giris || p === '') return clear();
    // Calculator::formdan() ile aynı doğrulama.
    if (!['4a', '4b', '4c'].includes(f.statu.value)) return fail('Sigortalılık statüsünü seçin (4/a, 4/b veya 4/c).');
    if (!['k', 'e'].includes(f.cins.value)) return fail('Cinsiyet seçin.');
    if (!/^\d{1,5}$/.test(p) || !/^\d{1,3}$/.test(y)) return fail('Prim gün sayısını ve yıllık gün sayısını tam sayı olarak girin (ör. 4.500 yerine 4500).', [!/^\d{1,5}$/.test(p) && f.prim, !/^\d{1,3}$/.test(y) && f.yillik].filter(Boolean));
    const n = new Date(), ts = f.tarih.value.trim();
    const bugun = ts === '' ? new Date(Date.UTC(n.getFullYear(), n.getMonth(), n.getDate())) : D(ts);
    if (!bugun) return fail('Hesap tarihini takvimden geçerli bir tarih olarak seçin ya da boş bırakın.', f.tarih);
    let r; try { r = hesapla(f.statu.value, f.cins.value, dogum, giris, parseInt(p, 10), bugun, parseInt(y, 10)); } catch (m) { return fail(String(m)); }
    const e = r.en === null ? null : r.s[r.en];
    out('tarih').textContent = e ? fd(e.t) : '—';
    out('ozet').textContent = e ? e.ad + ' · ' + e.yasinda + ' yaşında' + (e.ok ? ' · şartlar bu tarih itibarıyla sağlanıyor' : '') : 'Dönem: ' + r.ad;
    out('hesaplanamadi').hidden = !r.yok; out('hesaplanamadi').textContent = r.yok || '';
    root.querySelector('[data-rows]').replaceChildren(...r.s.map((x) => {
      const tr = document.createElement('tr');
      tr.append(td(x.ad), td(x.yas === null ? 'Aranmaz' : String(x.yas), x.yasT ? fd(x.yasT) : '', 'r'),
        td(x.sigYil === null ? 'Aranmaz' : x.sigYil + ' yıl', x.sigT ? fd(x.sigT) : '', 'r'),
        td(n0(x.gun), x.eksik > 0 ? 'Eksik ' + n0(x.eksik) + ' · ' + fd(x.gunT) : 'Tamam', 'r'), td(fd(x.t), '', 'r strong'));
      return tr;
    }));
    out('notlar').replaceChildren(...r.notlar.map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (ev) => { ev.preventDefault(); calc(); });
  if (f.dogum.value && f.giris.value) calc();
})();
