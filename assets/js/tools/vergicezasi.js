/* vergicezasi aracı istemci hesabı — app/tools/vergicezasi/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/vergicezasi/Calculator.php (vergiZiyai, usulsuzluk, ozel, satirlar, form) ile birebir aynı hesap ve metinler;
   parametreler ve hata metinleri #vergicezasi-data JSON bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-vergicezasi]'); if (!root || !window.Calc) return;
  const C = window.Calc;
  let J = {}; try { J = JSON.parse(document.getElementById('vergicezasi-data').textContent || '{}'); } catch (_) { return; }
  const P = J.P, E = J.E;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const r2 = C.round2;
  const fmt = (n) => { const s = C.tl(n, 2); return s.includes(',') ? s.replace(/0+$/, '').replace(/,$/, '') : s; };
  const valid = (n, min, max) => n !== null && Number.isFinite(n) && n >= min && n <= max;
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa üç hesap da onunla (Calculator::formul ile aynı girdiler; doğrulama
  // hatası mesajıyla fırlar); yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('vergicezasi') : null;
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) ? x : -1);
  const formul = (g, keys) => {
    if (!FR) return null;
    const ps = [P.enAz, P.enAzDamga, P.uzlasma, P.ozelYillik, P.ozelTespit, P.ozel3, P.ozel3Yillik, P.ozel4];
    if (!ps.every(Number.isFinite)) return null;
    const girdi = Object.assign({ vergi: 0, fiil: 'normal', gec_beyan: 0, kayit_disi: 0, damga: 0, tekerrur: 0, onceki_ceza_var: 0, onceki_ceza: 0, grup: 'sermaye',
      derece: 1, resen: 0, cetvel_tutari: 0, adet: 0, bent: '1', meblag: 0, tespit: 0, katsayi: 0, tespit_asgari: 0, en_az_ceza: P.enAz, en_az_damga: P.enAzDamga,
      uzlasma_siniri: P.uzlasma, ozel_yillik_ust: P.ozelYillik, ozel_tespit_ust: P.ozelTespit, ozel3_tutari: P.ozel3, ozel3_yillik_ust: P.ozel3Yillik, ozel4_tutari: P.ozel4 }, g);
    const R = FR.hesapla(girdi);
    return R && keys.every((k) => typeof R[k] === 'number') ? R : null;
  };
  const IND = (R) => ({ indirimOran: R.indirimOran, indirim: R.indirim, indirimli: R.indirimli, uzlasma: R.uzlasma !== 0 });

  const indirim = (ceza, usul, uzlasmaVar) => {
    const oran = usul && ceza <= P.uzlasma ? 75 : 50, ind = r2(ceza * oran / 100);
    return { indirimOran: oran, indirim: ind, indirimli: r2(ceza - ind), uzlasma: usul ? ceza > P.uzlasma : uzlasmaVar && ceza > 0 };
  };
  const vergiZiyai = (vergi, fiil, gecBeyan, kayitDisi, tekerrur, onceki, damga) => {
    const R = formul({ mod: 'vz', vergi: sn(vergi), fiil, gec_beyan: gecBeyan ? 1 : 0, kayit_disi: kayitDisi ? 1 : 0, damga: damga ? 1 : 0, tekerrur: tekerrur ? 1 : 0,
      onceki_ceza_var: onceki !== null ? 1 : 0, onceki_ceza: onceki !== null ? sn(onceki) : 0 },
    ['kat', 'temel', 'gecIndirim', 'kayitArtis', 'tekerrurArtis', 'ceza', 'kesilmez', 'asgariUyg', 'enAz', 'toplamIndirimli', 'indirimOran', 'indirim', 'indirimli', 'uzlasma']);
    if (R) return Object.assign({ tur: 'vz', vergi, kat: R.kat, temel: R.temel, gecIndirim: R.gecIndirim, kayitArtis: R.kayitArtis, tekerrurArtis: R.tekerrurArtis,
      ceza: R.ceza, kesilmez: R.kesilmez !== 0, asgariUyg: R.asgariUyg !== 0, enAz: R.enAz, toplamIndirimli: R.toplamIndirimli }, IND(R));
    if (!J.F.includes(fiil)) throw new Error(E.secim);
    if (!valid(vergi, 0.01, 1e13)) throw new Error(E.vergi);
    if (tekerrur && onceki !== null && !valid(onceki, 0.01, 1e13)) throw new Error(E.onceki);
    const kat = fiil === 'kacakcilik' ? 3 : 1, temel = vergi * kat, gec = gecBeyan ? temel * 0.5 : temel, kayit = kayitDisi ? gec * 1.5 : gec;
    let artis = 0;
    if (tekerrur) { artis = kayit * 0.5; if (onceki !== null) artis = Math.min(artis, onceki); }
    let ceza = r2(kayit + artis);
    const enAz = damga ? P.enAzDamga : P.enAz, kesilmez = !damga && ceza > 0 && ceza < enAz, asgariUyg = damga && ceza < enAz;
    if (kesilmez) ceza = 0; else if (asgariUyg) ceza = enAz; // damga: kâğıt başına en az ceza (1 kâğıt)
    const ind = indirim(ceza, false, fiil === 'normal');
    return Object.assign({ tur: 'vz', vergi, kat, temel: r2(temel), gecIndirim: r2(temel - gec), kayitArtis: r2(kayit - gec), tekerrurArtis: r2(artis),
      ceza, kesilmez, asgariUyg, enAz, toplamIndirimli: r2(vergi + ind.indirimli) }, ind);
  };
  const usulsuzluk = (grup, derece, adet, resen, tekerrur, onceki) => {
    const cetvel = J.G.includes(grup) && (derece === 1 || derece === 2) ? P.usul[grup][derece - 1] : 0;
    const R = formul({ mod: 'usul', grup, derece, adet, resen: resen ? 1 : 0, cetvel_tutari: cetvel, tekerrur: tekerrur ? 1 : 0,
      onceki_ceza_var: onceki !== null ? 1 : 0, onceki_ceza: onceki !== null ? sn(onceki) : 0 }, ['birim', 'sonraki', 'tekerrurArtis', 'ceza', 'indirimOran', 'indirim', 'indirimli', 'uzlasma']);
    if (R) return Object.assign({ tur: 'usul', birim: R.birim, adet, sonraki: R.sonraki, tekerrurArtis: R.tekerrurArtis, ceza: R.ceza }, IND(R));
    if (!J.G.includes(grup) || (derece !== 1 && derece !== 2)) throw new Error(E.secim);
    if (adet < 1 || adet > 100000) throw new Error(E.adet);
    if (tekerrur && onceki !== null && !valid(onceki, 0.01, 1e13)) throw new Error(E.onceki);
    const birim = P.usul[grup][derece - 1] * (resen ? 2 : 1), sonraki = (adet - 1) * birim / 4, ceza0 = birim + sonraki;
    let artis = 0;
    if (tekerrur) { artis = ceza0 * 0.25; if (onceki !== null) artis = Math.min(artis, onceki); }
    const ceza = r2(ceza0 + artis);
    return Object.assign({ tur: 'usul', birim, adet, sonraki: r2(sonraki), tekerrurArtis: r2(artis), ceza }, indirim(ceza, true, true));
  };
  const ozel = (bent, adet, meblag, tespit, katsayi) => {
    const asg = tespit >= 1 && tespit <= 6 ? P.cetvel[tespit - 1] : 0;
    const R = formul({ mod: 'ozel', bent, adet, meblag: sn(meblag), tespit, katsayi, tespit_asgari: asg },
      ['kat', 'yuzde', 'belge', 'hesap', 'ust', 'sinirlandi', 'ceza', 'indirimOran', 'indirim', 'indirimli', 'uzlasma']);
    if (R) return Object.assign({ tur: 'ozel', bent, adet, asgari: asg, yuzde: R.yuzde, kat: R.kat, belge: R.belge, hesap: R.hesap, ust: bent === '4' ? null : R.ust,
      sinirlandi: R.sinirlandi !== 0, ceza: R.ceza }, IND(R));
    if (!J.B.includes(bent) || !J.K.includes(String(katsayi)) || tespit < 1 || tespit > 6) throw new Error(E.secim);
    if (adet < 1 || adet > 100000) throw new Error(E.adet);
    if (bent === '1' && !valid(meblag, 0.01, 1e13)) throw new Error(E.meblag);
    const kat = bent === '1' || bent === '2' ? katsayi : 1, asgari = P.cetvel[tespit - 1];
    let ust = null, yuzde = 0, belge;
    if (bent === '1') { yuzde = meblag * 0.10; belge = Math.max(yuzde, asgari) * kat; ust = P.ozelYillik; }
    else if (bent === '2') { belge = asgari * kat; ust = Math.min(P.ozelTespit, P.ozelYillik); }
    else if (bent === '3') { belge = P.ozel3; ust = P.ozel3Yillik; }
    else belge = P.ozel4;
    const hesap = belge * adet, ceza = r2(ust !== null ? Math.min(hesap, ust) : hesap);
    return Object.assign({ tur: 'ozel', bent, adet, asgari, yuzde: r2(yuzde), kat, belge: r2(belge), hesap: r2(hesap), ust, sinirlandi: ust !== null && hesap > ust, ceza }, indirim(ceza, true, true));
  };
  const satirlar = (r) => {
    const T = (n) => C.tl(n) + '\u00a0TL', M = (n) => '−' + C.tl(n) + '\u00a0TL', A = (n) => '+' + C.tl(n) + '\u00a0TL', o = [];
    if (r.tur === 'vz') {
      o.push(['Ziyaa uğratılan vergi', T(r.vergi), ''], ['Temel ceza (' + r.kat + ' kat)', T(r.temel), '']);
      if (r.gecIndirim > 0) o.push(['Süresinden sonra kendiliğinden beyan (%50 uygulanır)', M(r.gecIndirim), '']);
      if (r.kayitArtis > 0) o.push(['Mükellefiyetsiz faaliyet artırımı (%50)', A(r.kayitArtis), '']);
      if (r.tekerrurArtis > 0) o.push(['Tekerrür artırımı (%50)', A(r.tekerrurArtis), '']);
      o.push(['Vergi ziyaı cezası' + (r.kesilmez ? ' (en az ceza haddinin altında, kesilmez)' : (r.asgariUyg ? ' (damga vergisinde kâğıt başına en az ' + C.tl(r.enAz, 0) + '\u00a0TL; 1 kâğıt varsayıldı)' : '')), T(r.ceza), 'total']);
    } else if (r.tur === 'usul') {
      o.push(['Cetvel tutarı (ilk usulsüzlük)', T(r.birim), '']);
      if (r.adet > 1) o.push(['Aynı nevi sonraki ' + (r.adet - 1) + ' usulsüzlük (her biri 1/4)', A(r.sonraki), '']);
      if (r.tekerrurArtis > 0) o.push(['Tekerrür artırımı (%25)', A(r.tekerrurArtis), '']);
      o.push(['Usulsüzlük cezası', T(r.ceza), 'total']);
    } else {
      if (r.bent === '1') o.push(['Belge tutarının %10\'u', T(r.yuzde), ''], ['Tespit sırasına göre asgari tutar', T(r.asgari), '']);
      else if (r.bent === '2') o.push(['Tespit sırasına göre belge başına tutar', T(r.asgari), '']);
      o.push(['Belge başına ceza' + (r.kat > 1 ? ' (' + r.kat + ' kat)' : ''), T(r.belge), ''], [(r.bent === '4' ? 'Tespit' : 'Belge') + ' sayısı', String(r.adet), '']);
      if (r.sinirlandi) o.push(['Hesaplanan (üst sınır uygulanmadan)', T(r.hesap), ''], ['Üst sınır' + (r.kat > 1 ? ' (kat sonrası uygulandı; yorum)' : ''), T(r.ust), '']);
      o.push(['Özel usulsüzlük cezası', T(r.ceza), 'total']);
    }
    o.push(['376. madde indirimi (%' + fmt(r.indirimOran) + ')', M(r.indirim), ''], ['İndirimli ödenecek ceza', T(r.indirimli), 'total']);
    if (r.tur === 'vz') o.push(['Vergi aslı + indirimli ceza (gecikme faizi hariç)', T(r.toplamIndirimli), '']);
    o.push(['Uzlaşma başvurusu', r.uzlasma ? 'Yapılabilir' : 'Yapılamaz', '']);
    return o;
  };

  const goster = () => {
    const m = ['usul', 'ozel'].includes(radio('mod')) ? radio('mod') : 'vz';
    root.querySelectorAll('[data-mod]').forEach((el) => { el.hidden = !el.getAttribute('data-mod').split(' ').includes(m); });
    const b = f.bent.value;
    root.querySelectorAll('[data-bent]').forEach((el) => { el.hidden = !el.getAttribute('data-bent').includes(b); });
    return m;
  };
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('vergicezasi-hata'));
  // n formülden (yönetici) gelebilir: namedItem ile prototip güvenli, virgülle birden çok alan
  const inv = (n) => { if (typeof n === 'string' && n.includes(',')) return n.split(',').forEach(inv); const x = typeof n === 'string' && n ? f.elements.namedItem(n) : null; if (!x || typeof x.setAttribute !== 'function') return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['vergicezasi-hata-js'].concat(strip(x)).join(' ')); };
  const clearInv = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const tbody = root.querySelector('[data-o-satirlar]'), main = root.querySelector('[data-o="indirimli"]');
  const tam = (v) => (/^\d{1,6}$/.test(String(v).trim()) ? parseInt(String(v).trim(), 10) : -1);

  const calc = () => {
    const m = goster();
    err.hidden = true; clearInv();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    const temizle = (bos) => { main.textContent = bos ? C.tl(0) + '\u00a0TL' : '—'; tbody.replaceChildren(); };
    const fail = (msg, alan) => { err.textContent = msg; err.hidden = false; if (alan) inv(alan); temizle(false); };
    const tek = f.querySelector('input[name="tekerrur"]').checked;
    let r;
    try {
      if (m === 'vz') {
        if (f.vergi.value.trim() === '') return temizle(true);
        const v = C.num(f.vergi.value); if (Number.isNaN(v)) return fail(E.bicim, 'vergi');
        const o = tek ? C.num(f.onceki.value) : null; if (Number.isNaN(o)) return fail(E.bicim, 'onceki');
        r = vergiZiyai(v ?? 0, f.fiil.value, f.gec.checked, f.kayitdisi.checked, tek, o, f.damga.checked);
      } else if (m === 'usul') {
        const o = tek ? C.num(f.onceki.value) : null; if (Number.isNaN(o)) return fail(E.bicim, 'onceki');
        r = usulsuzluk(f.grup.value, radio('derece') === '2' ? 2 : 1, tam(f.adet.value), f.resen.checked, tek, o);
      } else {
        const b = f.bent.value;
        let mb = 0;
        if (b === '1') { mb = C.num(f.meblag.value); if (Number.isNaN(mb)) return fail(E.bicim, 'meblag'); if (mb === null && f.meblag.value.trim() === '') return temizle(true); }
        r = ozel(b, tam(f.oadet.value), mb ?? 0, tam(f.tespit.value), tam(f.katsayi.value));
      }
    } catch (e) {
      const alan = e.alan || { [E.vergi]: 'vergi', [E.onceki]: 'onceki', [E.meblag]: 'meblag', [E.adet]: m === 'usul' ? 'adet' : 'oadet' }[e.message] || null;
      return fail(e.message, alan);
    }
    main.textContent = C.tl(r.indirimli) + '\u00a0TL';
    tbody.replaceChildren(...satirlar(r).map(([a, b, c]) => {
      const tr = document.createElement('tr'), x = document.createElement('td'), y = document.createElement('td');
      if (c) tr.className = c; x.textContent = a; y.className = 'r'; y.textContent = b; tr.append(x, y); return tr;
    }));
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
