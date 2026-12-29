/* Defter Tasdik Ücreti Hesaplama — app/tools/deftertasdik/Calculator.php ile birebir aynı hesap (calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-deftertasdik]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form');
  let J = {}; try { J = JSON.parse(document.getElementById('deftertasdik-js').textContent); } catch (_) { J = {}; }
  const P = J.P, KALEMLER = ['harc', 'muhur', 'ucret', 'yazi', 'onay', 'kdv', 'toplam'];
  if (!P) return;
  const list = root.querySelector('[data-satirlar-dt]'), ekle = root.querySelector('[data-ekle]');
  const ipucuKutu = root.querySelector('[data-ipucu]'), dokum = root.querySelector('[data-dokum]'), dokumGovde = dokum.querySelector('tbody');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const r2 = C.round2;
  const satirlar = () => [...list.querySelectorAll('[data-satir]')];
  const alan = (s, ad) => s.querySelector('[name="' + ad + '[]"]');
  const tam = (v, max) => v !== null && Number.isFinite(v) && Math.floor(v) === v && v >= 1 && v <= max;

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa defter başına hesap onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('deftertasdik') : null;
  const hesapla = (tur, tasdik, sayfa) => {
    const acilis = tasdik === 'acilis', h = P.harc, o = P.onay, u = P.ucret;
    const s = !acilis ? 0 : (sayfa !== null && Number.isFinite(sayfa) && Math.abs(sayfa) <= 1e18 ? sayfa : -1);
    if (FR) {
      const R = FR.hesapla({ tur, tasdik, sayfa: s, harc_isletme: h.isletme, harc_serbest: h.serbest, harc_bilanco: h.bilanco, harc_muhur: h.muhur,
        ucret_orani: u.oran, asgari_ucret: u.asgari, yazi_ucreti: u.yazi, onay_ilk: o.ilk, onay_ek: o.ek, onay_ara: o.ara, kdv_orani: P.kdv }, C.params);
      if (R && KALEMLER.every((k) => typeof R[k] === 'number')) return R;
    }
    if (acilis && !tam(s, J.AZAMI.sayfa)) throw new Error(J.HATA.sayfa);
    const muaf = tur === 'kooperatif';
    const muhur = acilis && !muaf ? r2(h.muhur * Math.max(1, Math.ceil(s / 50) - 1)) : 0;
    const harc = muaf ? 0 : r2(h[tur] + muhur);
    const ucret = muaf ? 0 : Math.max(u.asgari, r2(harc * u.oran / 100));
    const yazi = r2(u.yazi * J.YAZI[tasdik]);
    const onay = acilis ? r2(o.ilk + o.ek * Math.floor((Math.max(0, s - 100) + 50) / 100)) : o.ara;
    const kdv = r2((ucret + yazi + onay) * P.kdv / 100);
    return { harc, muhur, ucret, yazi, onay, kdv, toplam: r2(harc + ucret + yazi + onay + kdv) };
  };

  // Calculator::basamak ve ::ipucu
  const basamak = (s, tur) => {
    if (tur === 'kooperatif') { const a = Math.floor((s - 50) / 100) * 100 + 50; return s < 150 ? [1, 149] : [a, a + 99]; }
    if (s <= 100) return [1, 100];
    const yuz = Math.floor((s - 1) / 100) * 100, k = s - yuz;
    return k < 50 ? [yuz + 1, yuz + 49] : (k === 50 ? [s, s] : [yuz + 51, yuz + 100]);
  };
  const ipucu = (tur, s, adet) => {
    const [alt, ust] = basamak(s, tur);
    if (alt === 1) return s < ust ? ust + ' sayfaya kadar (' + ust + ' dahil) tutar aynıdır.' : '';
    const fark = r2(hesapla(tur, 'acilis', s).toplam - hesapla(tur, 'acilis', alt - 1).toplam);
    return C.fmt(s) + ' sayfa yerine ' + C.fmt(alt - 1) + ' sayfalık defterde ' + (adet > 1 ? 'defter başına ' : '') + C.tl(fark) + ' TL daha az ödenir.'
      + (ust > s ? ' Aynı tutarla ' + C.fmt(ust) + ' sayfaya kadar tasdik yapılır.' : '');
  };
  const satirAdi = (tur, tasdik, s) => J.KISA[tur] + ', ' + { acilis: 'açılış', ara: 'ara', kapanis: 'kapanış' }[tasdik] + (tasdik === 'acilis' ? ', ' + C.fmt(s) + ' sayfa' : '');

  const duzenle = () => {
    const l = satirlar();
    l.forEach((s, i) => {
      s.querySelector('[data-no]').textContent = i + 1;
      s.querySelector('[data-sil]').hidden = l.length <= 1;
      s.querySelector('[data-sil-ad]').textContent = (i + 1) + '. defteri sil';
      const not = J.TUR_NOTU[alan(s, 'tur').value] || '', kutu = s.querySelector('[data-tur-not]');
      if (kutu.textContent !== not) kutu.textContent = not;
      kutu.hidden = !not;
      s.querySelector('[data-alan="sayfa"]').hidden = alan(s, 'tasdik').value !== 'acilis'; // değer gönderilir, dizi sırası bozulmaz
    });
    ekle.hidden = l.length >= J.AZAMI.satir;
  };
  const bos = () => {
    KALEMLER.concat('toplam2').forEach((k) => out(k, '—'));
    ipucuKutu.replaceChildren(); ipucuKutu.hidden = true; dokumGovde.replaceChildren(); dokum.hidden = true;
  };
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    C.clearErrors(f); duzenle();
    const l = satirlar(), top = Object.fromEntries(KALEMLER.map((k) => [k, 0])), det = [], ipuclari = [];
    let hatali = null;
    try {
      l.forEach((s, i) => {
        const on = l.length > 1 ? (i + 1) + '. defter: ' : '', tur = alan(s, 'tur').value, tasdik = alan(s, 'tasdik').value, acilis = tasdik === 'acilis';
        const sayfa = C.num(alan(s, 'sayfa').value), adet = C.num(alan(s, 'adet').value);
        let b;
        try { b = hesapla(tur, tasdik, sayfa); } catch (e) { hatali = alan(s, 'sayfa'); throw new Error(on + e.message); }
        if (!tam(adet, J.AZAMI.adet)) { hatali = alan(s, 'adet'); throw new Error(on + J.HATA.adet); }
        KALEMLER.forEach((k) => { top[k] = r2(top[k] + r2(b[k] * adet)); });
        det.push([satirAdi(tur, tasdik, sayfa), String(adet), C.tl(b.toplam), C.tl(r2(b.toplam * adet))]);
        const ip = acilis ? ipucu(tur, sayfa, adet) : '';
        if (ip) ipuclari.push(on + ip);
      });
    } catch (e) {
      if (!hatali) throw e;
      bos(); C.markErrors(f, [hatali], e.message);
      return;
    }
    KALEMLER.forEach((k) => out(k, C.tl(top[k]) + '\u00a0TL'));
    out('toplam2', C.tl(top.toplam) + '\u00a0TL');
    ipucuKutu.replaceChildren(...ipuclari.map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
    ipucuKutu.hidden = !ipuclari.length;
    dokumGovde.replaceChildren(...det.map((d) => { const tr = document.createElement('tr'); tr.append(C.td(d[0]), C.td(d[1], 'r'), C.td(d[2], 'r'), C.td(d[3], 'r')); return tr; }));
    dokum.hidden = det.length < 2;
  };

  ekle.type = 'button';
  ekle.addEventListener('click', () => {
    const l = satirlar(); if (l.length >= J.AZAMI.satir) return;
    const n = l[l.length - 1].cloneNode(true);
    ['tur', 'tasdik', 'sayfa', 'adet'].forEach((k) => { alan(n, k).value = J.VARSAYILAN[k]; });
    list.append(n); calc(); alan(n, 'tur').focus();
  });
  list.addEventListener('click', (e) => {
    const b = e.target.closest('[data-sil]'); if (!b || satirlar().length <= 1) return;
    b.closest('[data-satir]').remove(); calc(); alan(satirlar()[0], 'tur').focus();
  });
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { if (FR && FR.sunucuda) return; e.preventDefault(); calc(); });
  calc();
});
