/* Peşin Gider Dağıtımı — app/tools/pesingider/Calculator.php (hesapla, sorgu) ile birebir aynı. Tarihler UTC gün numarasıyla işlenir. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-pesingider]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form');
  const J = JSON.parse(document.getElementById('pesingider-js').textContent);
  const HM = J.HM, HESAP = J.HESAP, AZAMI = J.AZAMI;
  const H = {
    TUTAR: 'Toplam tutarı girin (0\'dan büyük).', BICIM: 'Tutarı yalnızca rakam ve ondalık için virgülle girin (ör. 12.000,00).',
    BAS: 'Hizmet başlangıç tarihini seçin.', BIT: 'Hizmet bitiş tarihini seçin.', SIRA: 'Bitiş tarihi başlangıç tarihinden önce olamaz.',
    BILANCO: 'Bilanço (dönem sonu) gününü seçin.', AYSONU: 'Bilanço günü bir ayın son günü olmalıdır (ör. 31.12.2026).',
    SURE: 'Hizmet süresi en çok 120 ay olabilir.',
  };
  const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
  const NOT = 'Karşı hesaplar örnektir: gider için 770 yerine 740, 760 veya ilgili 7/A–7/B hesabı; gelir için 649 yerine esas faaliyetse 600 kullanılabilir. Ödeme hesabı 102 yerine 100 veya 320 olabilir. KDV kaydı ayrıca yapılır.';
  const ONCE = 'Bilanço günü hizmet başlangıcından önce: tutarın bilanço gününe kadar ödendiği (tahsil edildiği) varsayıldı. ';

  // Tarih yardımcıları (Calculator::gun, gn, ayGun, ymd, fd, sinir)
  const gun = (iso) => { const d = C.date(iso); return d ? Math.round(d.getTime() / 864e5) : null; };
  const gn = (y, m, d) => Math.round(Date.UTC(y, m - 1, d) / 864e5);
  const ayGun = (y, m) => new Date(Date.UTC(y, m, 0)).getUTCDate();
  const ymd = (g) => { const d = new Date(g * 864e5); return [d.getUTCFullYear(), d.getUTCMonth() + 1, d.getUTCDate()]; };
  const fd = (g) => C.fd(new Date(g * 864e5));
  const sinir = (g) => { const [y, m] = ymd(g); return gn(y + 1, m, ayGun(y + 1, m)); };
  const err = (m) => { const e = new Error(m); e.pg = true; return e; };

  // Yevmiye kayıtları (Calculator::kayitlar ile aynı; formül ve yedek hesap ortak)
  const kayitlar = (tur, h, tutar, acKisa, acUzun, once, odemeTarihi, ilkAy, ilkBitis, ilkPay, virmanlar) => {
    const satir = (hs, x) => [hs, C.round2(x)];
    const sifirsiz = (l) => l.filter((x) => x[1] > 0);
    const kisaUzun = sifirsiz([satir(h.kisa, acKisa), satir(h.uzun, acUzun)]);
    const kayit = [{
      tarih: odemeTarihi, aciklama: (tur === 'gider' ? 'Peşin ödeme' : 'Peşin tahsilat') + (once ? ' (bilanço gününe kadar)' : ''),
      borc: tur === 'gider' ? kisaUzun : [satir(h.kasa, tutar)], alacak: tur === 'gider' ? [satir(h.kasa, tutar)] : kisaUzun,
    }, {
      tarih: ilkBitis, aciklama: 'Ay sonu: ' + ilkAy + ' payı (sonraki aylarda tablodaki pay)',
      borc: [tur === 'gider' ? satir(h.sonuc, ilkPay) : satir(h.kisa, ilkPay)], alacak: [tur === 'gider' ? satir(h.kisa, ilkPay) : satir(h.sonuc, ilkPay)],
    }];
    virmanlar.forEach(({ tarih, tutar: v }) => kayit.push({
      tarih, aciklama: 'Dönem sonu: izleyen 12 aya düşen tutarın aktarımı',
      borc: [tur === 'gider' ? satir(h.kisa, v) : satir(h.uzun, v)], alacak: [tur === 'gider' ? satir(h.uzun, v) : satir(h.kisa, v)],
    }));
    return kayit;
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri; Calculator::formul ile aynı girdiler; geçersiz tarih boş metin).
  // Formül yoksa/hata verirse null: aşağıdaki yedek hesap çalışır.
  const FR = window.Formul ? window.Formul.arac('pesingider') : null;
  const dmy = (iso) => iso.slice(8, 10) + '.' + iso.slice(5, 7) + '.' + iso.slice(0, 4);
  const formulHesap = (tutar, basIso, bitIso, bilancoIso, esas, tur) => {
    if (!FR) return null;
    esas = esas === 'ay' ? 'ay' : 'gun'; tur = tur === 'gelir' ? 'gelir' : 'gider';
    const t = (iso) => (gun(iso) === null ? '' : iso);
    const c = FR.hesapla({ tutar, bas: t(basIso), bit: t(bitIso), bilanco: t(bilancoIso), esas }, C.params);
    if (!c || !c.rows || !Array.isArray(c.rows.satirlar) || !c.rows.satirlar.length || !c.virmanlar || !Array.isArray(c.virmanlar.satirlar)) return null;
    const rows = c.rows.satirlar.map((r) => ({ ay: AYLAR[+r.ay_basi.slice(5, 7) - 1] + ' ' + (+r.ay_basi.slice(0, 4)), bas: dmy(r.donem_basi), bit: dmy(r.donem_sonu),
      gun: r.gun, agirlik: r.agirlik, pay: r.pay, kumulatif: r.kumulatif, kalan: r.kalan, sinif: r.sinif }));
    const virmanlar = c.virmanlar.satirlar.filter((v) => v.yil > 0 && v.aktarim > 0).map((v) => ({ tarih: dmy(v.aktarim_gunu), tutar: v.aktarim }));
    const h = HESAP[tur], ilk = c.rows.satirlar[0];
    return {
      tur, esas, hesap: h, tutar: c.tutar, rows, aySayisi: c.aySayisi, toplamGun: c.toplamGun, toplamAgirlik: c.toplamAgirlik,
      bilanco: dmy(bilancoIso), cariBas: dmy(c.cariBas), once: c.once, onceki: c.onceki, cari: c.cari, kisa: c.kisa, uzun: c.uzun,
      acilisKisa: c.acilisKisa, acilisUzun: c.acilisUzun, virmanlar,
      kayit: kayitlar(tur, h, tutar, c.acilisKisa, c.acilisUzun, c.once, dmy(c.odemeGunu), rows[0].ay, dmy(ilk.donem_sonu), ilk.pay, virmanlar),
    };
  };

  const hesapla = (tutar, basIso, bitIso, bilancoIso, esas, tur) => {
    if (Number.isNaN(tutar) || !(tutar > 0) || tutar > 1e13) throw err(H.TUTAR);
    const b = gun(basIso); if (b === null) throw err(H.BAS);
    const e = gun(bitIso); if (e === null) throw err(H.BIT);
    if (e < b) throw err(H.SIRA);
    const bl = gun(bilancoIso); if (bl === null) throw err(H.BILANCO);
    const [ly, lm, ld] = ymd(bl);
    if (ld !== ayGun(ly, lm)) throw err(H.AYSONU);
    const [by, bm] = ymd(b), [ey, em] = ymd(e);
    const aySay = (ey - by) * 12 + em - bm + 1;
    if (aySay > AZAMI) throw err(H.SURE);
    esas = esas === 'ay' ? 'ay' : 'gun'; tur = tur === 'gelir' ? 'gelir' : 'gider';
    const h = HESAP[tur];

    const rows = []; let W = 0;
    for (let i = 0; i < aySay; i++) {
      const y = by + Math.floor((bm - 1 + i) / 12), m = (bm - 1 + i) % 12 + 1, ag = ayGun(y, m);
      const ps = Math.max(b, gn(y, m, 1)), pe = Math.min(e, gn(y, m, ag)), g = pe - ps + 1;
      const w = esas === 'gun' ? g : g / ag;
      W += w;
      rows.push({ ay: AYLAR[m - 1] + ' ' + y, ps, pe, bas: fd(ps), bit: fd(pe), gun: g, agirlik: w });
    }
    let top = 0;
    rows.forEach((r, i) => {
      r.pay = i === aySay - 1 ? C.round2(tutar - top) : C.round2(tutar * r.agirlik / W);
      top += r.pay; r.kumulatif = C.round2(top); r.kalan = C.round2(tutar - top);
    });

    const cariBas = gn(ly - 1, lm + 1, 1), blSinir = sinir(bl);
    const t = { onceki: 0, cari: 0, kisa: 0, uzun: 0 };
    rows.forEach((r) => { r.sinif = r.pe < cariBas ? 'onceki' : (r.pe <= bl ? 'cari' : (r.pe <= blSinir ? 'kisa' : 'uzun')); t[r.sinif] += r.pay; });
    Object.keys(t).forEach((k) => { t[k] = C.round2(t[k]); });

    const once = bl < b, p = once ? bl : b;
    const [py, pm, pd] = ymd(b);
    const acSinir = once ? blSinir : gn(py + 1, pm, pd) - 1;
    // 12 ay sınırı bir ayın içine düşerse o ayın payı gün oranında 180/380 ile 280/480 arasında bölünür.
    let acKisa = 0; const uzunda = new Map();
    rows.forEach((r, i) => {
      if (r.pe <= acSinir) acKisa += r.pay;
      else if (r.ps <= acSinir) { const k = C.round2(r.pay * (acSinir - r.ps + 1) / r.gun); acKisa += k; uzunda.set(i, C.round2(r.pay - k)); }
      else uzunda.set(i, r.pay);
    });
    acKisa = C.round2(acKisa);
    const acUzun = C.round2(tutar - acKisa);

    const virmanlar = [];
    for (let y = by - 1; y <= ey; y++) {
      const D = gn(y, lm, ayGun(y, lm));
      if (D < p || D >= e || !uzunda.size) continue;
      const lim = sinir(D); let v = 0;
      [...uzunda].forEach(([i, u]) => { if (rows[i].pe <= lim) { v += u; uzunda.delete(i); } });
      v = C.round2(v);
      if (v > 0) virmanlar.push({ tarih: fd(D), tutar: v });
    }
    const kayit = kayitlar(tur, h, tutar, acKisa, acUzun, once, fd(p), rows[0].ay, fd(rows[0].pe), rows[0].pay, virmanlar);
    return {
      tur, esas, hesap: h, tutar: C.round2(tutar), rows, aySayisi: aySay, toplamGun: e - b + 1, toplamAgirlik: W,
      bilanco: fd(bl), cariBas: fd(cariBas), once, onceki: t.onceki, cari: t.cari, kisa: t.kisa, uzun: t.uzun,
      acilisKisa: acKisa, acilisUzun: acUzun, virmanlar, kayit,
    };
  };

  const wrap = document.querySelector('[data-plan-wrap]'), plan = document.querySelector('[data-plan]'), planTop = document.querySelector('[data-plan-top]');
  const kayitBody = root.querySelector('[data-kayit]'), notEl = root.querySelector('[data-not]');
  const T = (n) => C.tl(n) + ' TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const lbl = (k, v) => { const el = root.querySelector('[data-l="' + k + '"]'); if (el) el.textContent = v; };
  const etiket = (tur) => {
    const h = HESAP[tur];
    lbl('cariBaslik', tur === 'gelir' ? 'Cari dönem geliri' : 'Cari dönem gideri');
    lbl('kisa', h.kisa + ' bakiyesi'); lbl('uzun', h.uzun + ' bakiyesi');
  };
  const reset = () => {
    ['cari', 'tutar', 'onceki', 'cari2', 'kisa', 'uzun', 'sure'].forEach((k) => out(k, '—')); out('donem', '');
    plan.replaceChildren(); planTop.replaceChildren(); kayitBody.replaceChildren(); wrap.hidden = true; notEl.textContent = NOT;
  };
  const tr = (cls, ...tds) => { const x = document.createElement('tr'); if (cls) x.className = cls; x.append(...tds); return x; };

  const calc = () => {
    C.clearErrors(f);
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    const tur = f.tur.value === 'gelir' ? 'gelir' : 'gider';
    etiket(tur); reset();
    if (f.tutar.value.trim() === '' && !f.bas.value && !f.bit.value) return;
    let s;
    try {
      const x = C.num(f.tutar.value);
      if (x !== null && Number.isNaN(x)) throw err(H.BICIM);
      s = formulHesap(x ?? NaN, f.bas.value, f.bit.value, f.bilanco.value, f.esas.value, tur) || hesapla(x ?? NaN, f.bas.value, f.bit.value, f.bilanco.value, f.esas.value, tur);
    } catch (e) {
      // Formül doğrulaması: işaretlenecek alanlar "alan" anahtarından (yönetici mesajı değiştirse de doğru alan)
      if (window.Formul && e instanceof window.Formul.DogrulamaHatasi) { C.markErrors(f, e.alan ? { [e.message]: e.alan.split(',') } : HM, e.message); return; }
      if (!e.pg) throw e;
      C.markErrors(f, HM, e.message); return;
    }
    const k3 = (hs) => hs.slice(0, 3);
    const sinifAd = { onceki: 'Önceki dönem', cari: 'Cari dönem', kisa: k3(s.hesap.kisa), uzun: k3(s.hesap.uzun) };
    out('cari', T(s.cari)); out('cari2', T(s.cari)); out('tutar', T(s.tutar)); out('onceki', T(s.onceki));
    out('kisa', T(s.kisa)); out('uzun', T(s.uzun)); out('donem', '(' + s.cariBas + ' – ' + s.bilanco + ')');
    out('sure', s.toplamGun + ' gün, ' + s.aySayisi + ' takvim ayı');
    const satirlar = [];
    s.kayit.forEach((k) => {
      const a = C.td(k.aciklama); a.colSpan = 3;
      satirlar.push(tr('pg-acik', C.td(k.tarih), a));
      k.borc.forEach(([hs, t]) => satirlar.push(tr('', C.td(''), C.td(hs), C.td(C.tl(t), 'r'), C.td(''))));
      k.alacak.forEach(([hs, t]) => satirlar.push(tr('pg-alacak', C.td(''), C.td(hs), C.td(''), C.td(C.tl(t), 'r'))));
    });
    kayitBody.replaceChildren(...satirlar);
    plan.replaceChildren(...s.rows.map((r) => tr('', C.td(r.ay), C.td(r.bas + ' – ' + r.bit), C.td(String(r.gun), 'r'), C.td(C.tl(r.pay), 'r'),
      C.td(C.tl(r.kumulatif), 'r'), C.td(C.tl(r.kalan), 'r'), C.td(sinifAd[r.sinif]))));
    const t1 = C.td('Toplam'); t1.colSpan = 2; const t2 = C.td(''); t2.colSpan = 3;
    planTop.replaceChildren(tr('total', t1, C.td(String(s.toplamGun), 'r'), C.td(C.tl(s.tutar), 'r'), t2));
    notEl.textContent = (s.once ? ONCE : '') + NOT;
    wrap.hidden = false;
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.tutar.value.trim()) calc();
});
