/* otv aracı istemci hesabı — app/tools/otv/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/otv/Calculator.php (dilimler, motosikletDilimler, oran, ileri, geri, aralikHata, form) ile birebir aynı hesap ve metinler;
   tarife, asgari maktu ÖTV (sunucuda hesap tarihine göre seçilmiş tutar), KDV oranı ve motor hacmi alt sınırı
   (CC_ALT; altı litre girişi sayılır) #otv-data JSON bloğundan okunur. Yayındaki formül varsa (formul.js, Arac::istemciBlogu) hesap
   formülle yapılır (formulHesap; tarife listesi #otv-data TL); yoksa ya da hata verirse aşağıdaki hesap (yedek) çalışır. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-otv]'); if (!root || !window.Calc) return;
  const C = window.Calc;
  let J = {}; try { J = JSON.parse(document.getElementById('otv-data').textContent || '{}'); } catch (_) { return; }
  const P = J.P, E = J.E, TR = P.tarife;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let A = P.asgari; // uygulanan asgari maktu ÖTV (motosiklette 0)
  const r2 = C.round2, T = (n) => C.tl(n) + '\u00a0TL';
  const fmt = (n, d = 2) => { const s = C.tl(n, d); return s.includes(',') ? s.replace(/0+$/, '').replace(/,$/, '') : s; };
  const cs = (n) => C.tl(n, 0);
  const valid = (n, min, max) => n !== null && Number.isFinite(n) && n >= min && n <= max;
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };

  // Şarj edilebilir hibrit boşlukları (Calculator::boslukCc / boslukMatrah ile aynı metin): Kararda satır yok, hesap yapılmaz.
  const boslukCc = (ustCc) => E.boslukCc + ': 10115 sayılı Cumhurbaşkanı Kararı şarj edilebilir hibritler için yalnız motor silindir hacmi '
    + C.tl(ustCc, 0) + ' cm³\'e kadar olanlara oran belirliyor. ' + E.boslukSon;
  const boslukMatrah = (ust, fiyatSiniri = null) => E.boslukMatrah + ': 10115 sayılı Cumhurbaşkanı Kararı bu motor hacmindeki şarj edilebilir hibritler için yalnız '
    + C.tl(ust, 0) + '\u00a0TL\'ye kadar vergisiz fiyata (ÖTV matrahına) oran belirliyor'
    + (fiyatSiniri === null ? '' : ' (bu sınırda anahtar teslim fiyat ' + C.tl(r2(fiyatSiniri)) + '\u00a0TL)')
    + '; aşan matrah için satır yok. ' + E.boslukSon;
  const norm = (d) => d.map((r) => [r[0] === null ? null : Number(r[0]), Number(r[1])]);
  const dilimler = (tip, cc, kw) => {
    if (!J.TIP.includes(tip)) throw new Error(E.tip);
    if (tip !== 'ev' && !valid(cc, J.CC_ALT, 10000)) throw new Error(cc !== null && Number.isFinite(cc) && cc > 0 && cc < J.CC_ALT ? E.ccLitre : E.cc);
    if (tip !== 'icten' && !valid(kw, 0.01, 2000)) throw new Error(E.kw);
    if (tip === 'ev') {
      let alt = 0;
      for (const g of TR.ev) {
        if (g.kw === null || kw <= g.kw) return { dilimler: norm(g.d), grup: 'Sadece elektrik motorlu, motor gücü ' + (g.kw === null ? cs(alt) + ' kW\'ı geçen' : cs(g.kw) + ' kW\'ı geçmeyen') };
        alt = g.kw;
      }
    }
    const genel = () => {
      let alt = 0;
      for (const g of TR.icten) {
        if (g.cc === null || cc <= g.cc) {
          const ad = 'Motor silindir hacmi ' + (alt > 0 ? cs(alt) + ' cm³\'ü geçen' : '') + (alt > 0 && g.cc !== null ? ', ' : '') + (g.cc !== null ? cs(g.cc) + ' cm³\'ü geçmeyen' : '');
          const h = g.h || null;
          if (tip !== 'icten' && h !== null && kw > h.kw && cc <= h.cc) return { dilimler: norm(h.d), grup: ad + '; elektrik motor gücü ' + cs(h.kw) + ' kW\'ı geçen ve ' + cs(h.cc) + ' cm³\'ü geçmeyen hibrit' };
          return { dilimler: norm(g.d), grup: ad };
        }
        alt = g.cc;
      }
      throw new Error(E.cc);
    };
    if (tip !== 'phev') return genel();
    let alt = 0;
    for (const g of TR.phev) {
      if (cc <= g.cc) {
        const d = norm(g.d);
        let ad = 'Şarj edilebilir hibrit, motor silindir hacmi ' + (alt > 0 ? cs(alt) + '–' + cs(g.cc) + ' cm³' : cs(g.cc) + ' cm³\'e kadar');
        const son = d[d.length - 1][0];
        if (son !== null) ad += '; ' + C.tl(son, 0) + '\u00a0TL\'yi aşan matrah için Kararda satır yok';
        return { dilimler: d, grup: ad };
      }
      alt = g.cc;
    }
    throw new Error(boslukCc(alt));
  };
  // Motosiklet (87.11; Calculator::motosikletDilimler): matrah dilimi yok, tek oran; asgari maktu ÖTV uygulanmaz.
  const MT = P.moto, MO = J.MOTO;
  const motoDilimler = (tip, cc, kw) => {
    if (!J.MTIP.includes(tip)) throw new Error(E.tip);
    if (tip === 'pedal') return { dilimler: [[null, Number(MT.pedal)]], grup: 'Sürekli nominal gücü 250 W\'ı geçmeyen yardımcı elektrik motorlu pedal yardımlı taşıt (8711.60.10)' };
    let deger, birim, ad;
    if (tip === 'icten') {
      if (!valid(cc, MO.ccAlt, MO.ccUst)) throw new Error(cc !== null && Number.isFinite(cc) && cc > 0 && cc < MO.ccAlt ? E.mccLitre : E.mcc);
      [deger, birim, ad] = [cc, ' cm³\'ü', 'Motosiklet (87.11, benzinli / hibrit), motor silindir hacmi '];
    } else {
      if (!valid(kw, 0.01, MO.kwUst)) throw new Error(E.mkw);
      [deger, birim, ad] = [kw, ' kW\'ı', 'Sadece elektrik motorlu motosiklet (8711.60.90), motor gücü '];
    }
    let alt = 0;
    for (const [ust, o] of MT[tip]) {
      if (ust === null || deger <= ust) return { dilimler: [[null, Number(o)]], grup: ad + (ust === null ? cs(alt) + birim + ' geçen' : (alt > 0 ? cs(alt) + birim + ' geçen, ' : '') + cs(ust) + birim + ' geçmeyen') };
      alt = ust;
    }
    throw new Error(E.tip);
  };
  const oran = (m, d) => { for (const [ust, o] of d) if (ust === null || m <= ust) return o; return d[d.length - 1][1]; };
  const paket = (matrah, o, oranla, asgariUyg, otv, kdvMatrah, kdv, toplam) => ({ matrah, oran: o, oranla: r2(oranla), asgariUyg, otv, kdvMatrah, kdv, toplam,
    vergiPayi: toplam > 0 ? (otv + kdv) / toplam * 100 : 0 });
  const ileri = (m, d) => {
    if (!valid(m, 0.01, 1e12)) throw new Error(E.fiyat);
    const son = d[d.length - 1][0];
    if (son !== null && m > son) throw new Error(boslukMatrah(son));
    const o = oran(m, d), oranla = m * o / 100, asgariUyg = A > 0 && oranla < A;
    const otv = r2(asgariUyg ? A : oranla), kdvMatrah = r2(m + otv), kdv = r2(kdvMatrah * P.kdv / 100);
    return paket(m, o, oranla, asgariUyg, otv, kdvMatrah, kdv, r2(kdvMatrah + kdv));
  };
  const geriPaket = (fiyat, m, o, asgariUyg) => {
    const matrah = r2(m), otv = r2(asgariUyg ? A : matrah * o / 100);
    return paket(matrah, o, matrah * o / 100, asgariUyg, otv, r2(matrah + otv), r2(fiyat - matrah - otv), r2(fiyat));
  };
  const aralikHata = (ust, alti, ustu) => E.aralik + ': vergisiz fiyat ' + C.tl(ust) + '\u00a0TL iken anahtar teslim fiyat ' + C.tl(r2(alti))
    + '\u00a0TL; vergisiz fiyat bu sınırı aştığında anahtar teslim fiyat en az ' + C.tl(r2(ustu)) + '\u00a0TL olur. Arada kalan fiyatlar oluşmaz.';
  const geri = (fiyat, d) => {
    if (!valid(fiyat, 0.01, 1e13)) throw new Error(E.fiyat);
    const k = 1 + P.kdv / 100, base = fiyat / k;
    let alt = 0;
    for (const [ust, o] of d) {
      const icinde = (m) => m > alt + 1e-9 && (ust === null || m <= ust + 1e-6);
      const m1 = base / (1 + o / 100);
      if (icinde(m1) && !(A > 0 && m1 * o / 100 < A - 1e-6)) return geriPaket(fiyat, m1, o, false);
      if (A > 0) { const m2 = base - A; if (icinde(m2) && m2 * o / 100 < A) return geriPaket(fiyat, m2, o, true); }
      if (ust === null) break;
      alt = ust;
    }
    const [son, sonOran] = d[d.length - 1];
    if (son !== null) {
      const sinir = (son + Math.max(son * sonOran / 100, A)) * k;
      if (fiyat > sinir) throw new Error(boslukMatrah(son, sinir));
    }
    if (base - (A > 0 ? A : 0) <= 0.01) throw new Error(E.dusuk);
    for (let i = 0; i < d.length - 1; i++) {
      const [ust, o] = d[i]; if (ust === null) continue;
      const alti = (ust + Math.max(ust * o / 100, A)) * k, ustu = (ust + Math.max(ust * d[i + 1][1] / 100, A)) * k;
      if (fiyat > alti && fiyat < ustu) throw new Error(aralikHata(ust, alti, ustu));
    }
    throw new Error(E.fiyat);
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri; Calculator::formul ile aynı girdiler): sınıf, oran, ileri/ters hesap ve hata türü formülden;
  // değişken metinli hatalar yukarıdaki aynı metin işlevleriyle kurulur. Formül yoksa / hata verirse null → yukarıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('otv') : null;
  const grupMetni = (s, sonMatrahUst) => {
    const alt = s.sinif_alt, ust = s.sinif_ust;
    if (s.grup === 'ev') return 'Sadece elektrik motorlu, motor gücü ' + (ust === null ? cs(alt) + ' kW\'ı geçen' : cs(ust) + ' kW\'ı geçmeyen');
    if (s.grup === 'phev') return 'Şarj edilebilir hibrit, motor silindir hacmi ' + (alt > 0 ? cs(alt) + '–' + cs(ust) + ' cm³' : cs(ust) + ' cm³\'e kadar')
      + (sonMatrahUst !== null ? '; ' + C.tl(sonMatrahUst, 0) + '\u00a0TL\'yi aşan matrah için Kararda satır yok' : '');
    if (s.grup === 'moto_pedal') return 'Sürekli nominal gücü 250 W\'ı geçmeyen yardımcı elektrik motorlu pedal yardımlı taşıt (8711.60.10)';
    if (s.grup === 'moto_icten' || s.grup === 'moto_ev') {
      const [birim, ad] = s.grup === 'moto_icten' ? [' cm³\'ü', 'Motosiklet (87.11, benzinli / hibrit), motor silindir hacmi '] : [' kW\'ı', 'Sadece elektrik motorlu motosiklet (8711.60.90), motor gücü '];
      return ad + (ust === null ? cs(alt) + birim + ' geçen' : (alt > 0 ? cs(alt) + birim + ' geçen, ' : '') + cs(ust) + birim + ' geçmeyen');
    }
    const ad = 'Motor silindir hacmi ' + (alt > 0 ? cs(alt) + ' cm³\'ü geçen' : '') + (alt > 0 && ust !== null ? ', ' : '') + (ust !== null ? cs(ust) + ' cm³\'ü geçmeyen' : '');
    return s.hibrit === 1 ? ad + '; elektrik motor gücü ' + cs(s.hibrit_kw) + ' kW\'ı geçen ve ' + cs(s.hibrit_cc) + ' cm³\'ü geçmeyen hibrit' : ad;
  };
  const CIKTILAR = ['hata_kodu', 'hata_sinir', 'hata_fiyat_1', 'hata_fiyat_2', 'ilk_dilim', 'dilim_sayisi', 'matrah', 'oran', 'oranla', 'otv', 'kdvMatrah', 'kdv', 'toplam', 'vergiPayi', 'efektifOtv'];
  // Dönüş: null (yedek hesap) ya da { d: {dilimler, grup} | null, r: sonuç | null, hata: metin | null }; doğrulama hatası Formul.DogrulamaHatasi fırlar.
  const formulHesap = (yon, moto, tip, mtip, n) => {
    if (!FR || !Array.isArray(J.TL)) return null;
    const c = FR.hesapla({ arac: moto ? 'motosiklet' : 'otomobil', yon, tip, mtip, cc: n.cc ?? 0, kw: n.kw ?? 0, fiyat: n.fiyat ?? 0,
      kdv_orani: P.kdv, asgari_maktu: P.asgari, tarife: J.TL }, C.params);
    if (!c || typeof c.asgariUyg !== 'boolean' || !CIKTILAR.every((k) => typeof c[k] === 'number')) return null;
    const kod = c.hata_kodu, ilk = c.ilk_dilim, adet = c.dilim_sayisi;
    const blokOk = Number.isInteger(ilk) && Number.isInteger(adet) && ilk >= 1 && adet >= 1 && ilk + adet - 1 <= J.TL.length;
    if (![0, 1, 2, 3, 4, 5, 6].includes(kod) || (kod !== 1 && !blokOk)) return null;
    let d = null;
    if (kod !== 1) {
      const blok = J.TL.slice(ilk - 1, ilk - 1 + adet);
      d = { dilimler: blok.map((s) => [s.matrah_ust, s.oran]), grup: grupMetni(blok[0], blok[blok.length - 1].matrah_ust) };
    }
    const hata = kod === 1 ? boslukCc(c.hata_sinir) : kod === 2 ? boslukMatrah(c.hata_sinir) : kod === 3 ? boslukMatrah(c.hata_sinir, c.hata_fiyat_1)
      : kod === 4 ? aralikHata(c.hata_sinir, c.hata_fiyat_1, c.hata_fiyat_2) : kod === 5 ? E.dusuk : kod === 6 ? E.fiyat : null;
    const r = kod === 0 ? { matrah: c.matrah, oran: c.oran, oranla: c.oranla, asgariUyg: c.asgariUyg, otv: c.otv, kdvMatrah: c.kdvMatrah, kdv: c.kdv, toplam: c.toplam, vergiPayi: c.vergiPayi } : null;
    return { d, r, hata };
  };
  const dilimMetni = (d) => d.map(([ust, o]) => (ust === null ? (d.length > 1 ? 'üzeri' : 'tüm matrahlar') : C.tl(ust, 0) + '\u00a0TL\'ye kadar') + ' %' + fmt(o)).join(', ');

  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('otv-hata'));
  const inv = (n) => { const x = f.elements[n]; if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['otv-hata-js'].concat(strip(x)).join(' ')); };
  const clearInv = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const dd = strip(x); dd.length ? x.setAttribute('aria-describedby', dd.join(' ')) : x.removeAttribute('aria-describedby'); });
  const KEYS = ['matrah', 'oran', 'oranla', 'otv', 'kdvMatrah', 'kdv', 'toplam', 'vergiPayi'];
  const grupP = root.querySelector('[data-o-grup]');

  const calc = () => {
    const yon = radio('yon') === 'geri' ? 'geri' : 'ileri', tip = radio('tip') || 'icten', moto = radio('arac') === 'motosiklet', mtip = radio('mtip') || 'icten';
    A = moto ? 0 : P.asgari;
    root.querySelector('[data-alan="tip"]').hidden = moto;
    root.querySelector('[data-alan="mtip"]').hidden = !moto;
    root.querySelectorAll('[data-not]').forEach((x) => { x.hidden = x.getAttribute('data-not') !== (moto ? 'motosiklet' : 'otomobil'); });
    root.querySelector('[data-fiyat-etiket]').textContent = yon === 'geri' ? 'Anahtar teslim fiyat (ÖTV ve KDV dahil)' : 'Vergisiz fiyat (ÖTV matrahı)';
    root.querySelector('[data-o-baslik]').textContent = yon === 'geri' ? 'Vergisiz fiyat' : 'Anahtar teslim fiyat';
    root.querySelector('[data-alan="cc"]').hidden = moto ? mtip !== 'icten' : tip === 'ev';
    root.querySelector('[data-alan="kw"]').hidden = moto ? mtip !== 'ev' : tip === 'icten';
    err.hidden = true; clearInv();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    const temizle = (bos) => { set('ana', bos ? T(0) : '—'); KEYS.forEach((k) => set(k, '—')); root.querySelector('[data-o-asgari]').textContent = ''; grupP.hidden = true; };
    const fail = (m, alan) => { err.textContent = m; err.hidden = false; if (alan) inv(alan); temizle(false); };
    if (f.fiyat.value.trim() === '') return temizle(true);
    const n = { fiyat: C.num(f.fiyat.value), cc: C.num(f.cc.value), kw: C.num(f.kw.value) };
    for (const k of ['fiyat', 'cc', 'kw']) if (Number.isNaN(n[k])) return fail(E.bicim, k);
    let d, r;
    try {
      const fr = formulHesap(yon, moto, tip, mtip, n);
      if (fr) {
        if (fr.hata !== null) throw new Error(fr.hata);
        ({ d, r } = fr);
      } else {
        d = moto ? motoDilimler(mtip, n.cc, n.kw) : dilimler(tip, n.cc, n.kw);
        r = yon === 'geri' ? geri(n.fiyat, d.dilimler) : ileri(n.fiyat, d.dilimler);
      }
    } catch (e) {
      const m = e.message;
      if (e && e.alan) return fail(m, e.alan.split(',')[0]);
      return fail(m, (m === E.cc || m === E.ccLitre || m === E.mcc || m === E.mccLitre || m.startsWith(E.boslukCc)) ? 'cc' : (m === E.kw || m === E.mkw) ? 'kw' : (m === E.fiyat || m === E.dusuk || m.startsWith(E.aralik) || m.startsWith(E.boslukMatrah)) ? 'fiyat' : null);
    }
    set('ana', T(yon === 'geri' ? r.matrah : r.toplam));
    ['matrah', 'oranla', 'otv', 'kdvMatrah', 'kdv', 'toplam'].forEach((k) => set(k, T(r[k])));
    set('oran', '%' + fmt(r.oran)); set('vergiPayi', '%' + C.tl(r.vergiPayi));
    root.querySelector('[data-o-asgari]').textContent = r.asgariUyg ? '(asgari maktu tutar)' : '';
    root.querySelector('[data-o-grup-ad]').textContent = d.grup;
    root.querySelector('[data-o-dilim]').textContent = dilimMetni(d.dilimler);
    grupP.hidden = false;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
