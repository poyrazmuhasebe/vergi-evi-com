/* maas aracı istemci hesabı — app/tools/maas/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // Bordro.php ile birebir aynı hesap (window.Bordro, views/bordro-js.php).
  const root = document.querySelector('[data-maas]'); if (!root || !window.Calc || !window.Bordro) return;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), taban = root.querySelector('[data-taban]'), B = window.Bordro, C = window.Calc;
  const wrap = document.querySelector('[data-plan-wrap]'), cols = JSON.parse(document.getElementById('maas-cols').textContent);
  const p = B.params();
  const FR = window.Formul ? window.Formul.arac('maas') : null; // yayındaki formül (Yönetim → Hesaplama formülleri)
  // Yayındaki formül maaş zammı kipinden önceki sürümse karşılaştırma yedek hesapla (Formulden::maasKipli ile aynı)
  const KIPLI = (() => { try { return JSON.parse(document.getElementById('formul-tanim').textContent).tanim.girdiler.some((g) => g.ad === 'karsilastir'); } catch (_) { return false; } })();
  let last = null;
  // Maaş zammı karşılaştırması (app/tools/maas/Zam.php ile birebir)
  const zkSonuc = root.querySelector('[data-zk-sonuc]'), zkWrap = document.querySelector('[data-zk-wrap]'), zkEk = root.querySelector('[data-zk-ek]');
  const zkTipEl = f.querySelector('[aria-labelledby="maas-zk-tip-lbl"]');
  // Hazine teşviki (açık üç seçenek; B.tesvik* = app/tools/maas/Tesvik.php)
  const isyeriEl = f.querySelector('[aria-labelledby="maas-isyeri-lbl"]'), notEl = root.querySelector('[data-tesvik-not]'), adEl = root.querySelector('[data-tesvik-ad]');
  const alanEl = (a) => (a === 'puan' || a === 'isyeri' ? isyeriEl : f.elements[a] || null); // formül doğrulama alanı → form öğesi
  const zOut = (k, v) => { const el = root.querySelector('[data-z="' + k + '"]'); if (el) el.textContent = v; };
  const zClear = () => { zkSonuc.hidden = true; zkWrap.hidden = true; zkWrap.querySelector('[data-zk-plan]').replaceChildren(); };
  const zamHesap = (brut, ay, tip, deger, puan) => {
    B.yil([brut], p, puan); // Bordro::check (brüt hataları)
    if (!(ay >= 1 && ay <= 12)) throw new Error('Zam ayını seçin (Ocak–Aralık).');
    if (!['oran', 'tutar', 'brut'].includes(tip)) throw new Error('Zam türünü seçin (oran, tutar ya da zamlı brüt).');
    if (tip === 'oran' && !(deger > 0)) throw new Error("Zam oranını 0'dan büyük girin.");
    if (tip === 'oran' && !(deger <= 1000)) throw new Error('Zam oranı en fazla %1.000 olabilir.');
    if (tip === 'tutar' && !(deger > 0)) throw new Error("Zam tutarını 0'dan büyük girin.");
    if (tip === 'brut' && !(deger > brut)) throw new Error('Zamlı brüt mevcut brütten büyük olmalıdır.');
    const yeni = tip === 'oran' ? C.round2(brut * (1 + deger / 100)) : tip === 'tutar' ? C.round2(brut + deger) : deger;
    if (!(yeni <= 1e8)) throw new Error('Zamlı brüt ücret en fazla 100.000.000 TL olabilir.');
    const a = B.yil(Array(12).fill(brut), p, puan), b = B.yil(Array.from({ length: 12 }, (_, i) => (i >= ay - 1 ? yeni : brut)), p, puan);
    const eski = a.rows[ay - 1].net, yn = b.rows[ay - 1].net, fark = C.round2(yn - eski);
    return { rows: b.rows, toplam: b.toplam, ozet: { yeniBrut: yeni, eskiNet: eski, yeniNet: yn, netFark: fark, netZamOrani: eski > 0 ? C.round2((yn / eski - 1) * 100) : 0,
      brutZamOrani: C.round2((yeni / brut - 1) * 100), kesintiFark: C.round2((yeni - brut) - fark), maliyetFark: C.round2(b.rows[ay - 1].maliyet - a.rows[ay - 1].maliyet),
      yillikNetFark: C.round2(b.toplam.net - a.toplam.net), yillikMaliyetFark: C.round2(b.toplam.maliyet - a.toplam.maliyet) },
      karsilastirma: a.rows.map((r, i) => ({ ay: r.ay, eskiNet: r.net, yeniNet: b.rows[i].net, netFark: C.round2(b.rows[i].net - r.net) })) };
  };
  const OZET = { yeni_brut: 'yeniBrut', eski_net_zam_ayi: 'eskiNet', yeni_net_zam_ayi: 'yeniNet', net_fark_zam_ayi: 'netFark', net_zam_orani: 'netZamOrani',
    brut_zam_orani: 'brutZamOrani', kesinti_farki_zam_ayi: 'kesintiFark', maliyet_fark_zam_ayi: 'maliyetFark', yillik_net_fark: 'yillikNetFark', yillik_maliyet_fark: 'yillikMaliyetFark' };
  const zamFormulden = (R) => {
    const res = B.formulYil(R, 12);
    if (!res || !Object.keys(OZET).every((k) => typeof R[k] === 'number')) return null;
    const z = B.formulPlan(R.zamsiz_aylar, ['ay', 'net', 'yeni_net', 'net_fark']);
    if (!z || z.length !== 12) return null;
    res.ozet = Object.fromEntries(Object.entries(OZET).map(([k, a]) => [a, R[k]]));
    res.karsilastirma = z.map((r) => ({ ay: r.ay, eskiNet: r.net, yeniNet: r.yeni_net, netFark: r.net_fark }));
    return res;
  };
  const zGoster = (res, ay, brut) => {
    const o = res.ozet, tl = (v) => C.tl(v) + '\u00a0TL';
    root.querySelector('[data-zk-baslik]').textContent = B.AYLAR[ay - 1] + ' ayındaki net artış';
    zOut('netFark', tl(o.netFark)); zOut('netFark2', tl(o.netFark)); zOut('brut', tl(brut));
    ['yeniBrut', 'eskiNet', 'yeniNet', 'kesintiFark', 'maliyetFark', 'yillikNetFark', 'yillikMaliyetFark'].forEach((k) => zOut(k, tl(o[k])));
    zOut('brutZamOrani', '%' + C.tl(o.brutZamOrani)); zOut('netZamOrani', '%' + C.tl(o.netZamOrani));
    zkWrap.querySelector('[data-zk-plan]').replaceChildren(...res.karsilastirma.map((r) => {
      const tr = document.createElement('tr'); tr.append(C.td(B.AYLAR[r.ay - 1]), C.td(C.tl(r.eskiNet), 'r'), C.td(C.tl(r.yeniNet), 'r'), C.td(C.tl(r.netFark), 'r')); return tr;
    }));
    zkSonuc.hidden = false; zkWrap.hidden = false;
  };
  const out = (sel, v) => { const el = root.querySelector(sel); if (el) el.textContent = C.tl(v) + '\u00a0TL'; };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #maas-hata-js).
  const strip = (el) => (el.getAttribute('aria-describedby') || '').split(' ').filter((x) => x && !x.startsWith('maas-hata'));
  const inv = (el) => { if (Array.isArray(el)) return el.forEach((x) => inv(x)); if (!el) return; el.setAttribute('aria-invalid', 'true'); el.setAttribute('aria-describedby', ['maas-hata-js'].concat(strip(el)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((el) => { el.removeAttribute('aria-invalid'); const d = strip(el); d.length ? el.setAttribute('aria-describedby', d.join(' ')) : el.removeAttribute('aria-describedby'); });
  const calc = () => {
    zkEk.textContent = f.zk_tip.value === 'oran' ? '%' : 'TL'; zClear();
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ taban.hidden = true; last = null; B.clear(root, wrap); valid();
    const isyeri = B.tesvikSecim(f);
    if (isyeri) { notEl.textContent = B.tesvikUygulanan(isyeri, p); adEl.textContent = B.tesvikEtiket(isyeri, p); }
    const brut = C.num(f.brut.value); if (brut === null) return;
    const zamAy = parseInt(f.zam_ay.value, 10) || 0;
    const fail = (m, el) => { err.textContent = m; err.hidden = false; inv(el); };
    if (isyeri === null) return fail(B.TESVIK_HATA, isyeriEl);
    const puan = B.tesvikPuan(isyeri, p);
    if (Number.isNaN(brut)) return fail('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).', f.brut);
    if (puan < 0 || puan > p.sgkIsveren) return fail('Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.', isyeriEl);
    if (f.zk.checked) {
      const tip = f.zk_tip.value, ay = /^\d{1,2}$/.test(f.zk_ay.value) ? parseInt(f.zk_ay.value, 10) : 0;
      if (!['oran', 'tutar', 'brut'].includes(tip)) return fail('Zam türünü seçin (oran, tutar ya da zamlı brüt).', zkTipEl);
      const dv = f.zk_deger.value.trim(), deger = dv === '' ? 0 : C.num(dv);
      if (deger === null || Number.isNaN(deger)) return fail('Zam değerini yalnızca rakam ve ondalık için virgülle girin (ör. 10 ya da 5.000,00).', f.zk_deger);
      const alanZ = (m) => (/^Brüt ücret/.test(m) ? f.brut : /^Zam ayını/.test(m) ? f.zk_ay : /^Zam türünü/.test(m) ? zkTipEl : f.zk_deger);
      let res = null;
      if (FR && KIPLI) {
        let R;
        try {
          R = FR.hesapla(Object.assign({ aylik_brut: brut, zam_ay: ay, zamli_brut: tip === 'brut' ? deger : 0, zam_girildi: 0, puan }, B.formulParametre(p),
            { karsilastir: 1, zam_tipi: tip, zam_orani: tip === 'oran' ? deger : 0, zam_tutari: tip === 'tutar' ? deger : 0 }), C.params);
        } catch (e) { return fail(e.message, e.alan ? (e.alan === 'puan' || e.alan === 'isyeri' ? isyeriEl : (f.elements[e.alan] && e.alan !== 'zk_tip' ? f.elements[e.alan] : zkTipEl)) : null); }
        if (R === null && FR.sunucuda) return;
        res = zamFormulden(R);
      }
      if (!res) { try { res = zamHesap(brut, ay, tip, deger, puan); } catch (e) { return fail(e.message, alanZ(e.message)); } }
      const r = res.rows[0];
      ['brut', 'sgk', 'issizlik', 'gv', 'damga', 'net', 'maliyet'].forEach((k) => out('[data-o="' + k + '"]', r[k]));
      out('[data-o="net2"]', r.net); out('[data-t="net"]', res.toplam.net); out('[data-t="ort"]', res.toplam.net / 12); out('[data-t="maliyet"]', res.toplam.maliyet);
      B.draw(wrap, res, cols); zGoster(res, ay, brut);
      if (B.tabanAlti(res.rows, p).length) { taban.textContent = B.tabanUyari(p); taban.hidden = false; }
      last = res;
      return;
    }
    const brutler = Array(12).fill(brut);
    let zb = null;
    if (zamAy >= 2 && f.zam_brut.value.trim() !== '') {
      zb = C.num(f.zam_brut.value);
      if (Number.isNaN(zb)) return fail('Zamlı brüt ücreti yalnızca rakam ve ondalık için virgülle girin.', f.zam_brut);
      for (let i = zamAy - 1; i < 12; i++) brutler[i] = zb;
    }
    // Yayındaki formül (Formulden::maas ile aynı girdiler) varsa hesap onunla; yoksa / bozuksa B.yil (yedek).
    let res = null;
    if (FR) {
      let R;
      try {
        R = FR.hesapla(Object.assign({ aylik_brut: brut, zam_ay: zamAy, zamli_brut: zb === null ? 0 : zb, zam_girildi: zb === null ? 0 : 1, puan }, B.formulParametre(p),
          { karsilastir: 0, zam_tipi: 'brut', zam_orani: 0, zam_tutari: 0 }), C.params);
      } catch (e) { return fail(e.message, e.alan ? alanEl(e.alan) : null); }
      if (R === null && FR.sunucuda) return; // süre sınırı: hesap sunucuda (form gönderilir)
      res = B.formulYil(R, 12);
    }
    // Bordro tutar hatası: aylık brüt geçerliyse sorun zamlı brüttedir (tool.php ile aynı kural).
    if (!res) { try { res = B.yil(brutler, p, puan); } catch (e) { return fail(e.message, /^Brüt ücret/.test(e.message) ? (brut > 0 && brut <= 1e8 ? f.zam_brut : f.brut) : null); } }
    const r = res.rows[0];
    ['brut', 'sgk', 'issizlik', 'gv', 'damga', 'net', 'maliyet'].forEach((k) => out('[data-o="' + k + '"]', r[k]));
    out('[data-o="net2"]', r.net); out('[data-t="net"]', res.toplam.net); out('[data-t="ort"]', res.toplam.net / 12); out('[data-t="maliyet"]', res.toplam.maliyet);
    B.draw(wrap, res, cols);
    if (B.tabanAlti(res.rows, p).length) { taban.textContent = B.tabanUyari(p); taban.hidden = false; }
    last = res;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  root.querySelector('[data-csv]').addEventListener('click', () => { if (!last) calc(); if (last) B.csv('maas-bordro-tablosu.csv', last, cols); });
  if (f.brut.value) calc();
});
