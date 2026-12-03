/* Noter Ücreti Hesaplama — app/tools/noter/Calculator.php ile birebir aynı hesap (calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-noter]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('noter-js').textContent); } catch (_) { J = {}; }
  const P = J.P, BEDELLI = J.BEDELLI || [], IMZALI = J.IMZALI || [];
  if (!P) return;
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const money = (n) => C.tl(n) + '\u00a0TL';
  const r2 = C.round2;
  const hata = (msg, alan) => { const e = new Error(msg); e.alan = alan; return e; };
  const tam = (v, min, max) => v !== null && Number.isFinite(v) && Math.floor(v) === v && v >= min && v <= max;

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('noter') : null;
  const ALAN = ['harc', 'harc_siniri', 'ucret', 'ucret_asgari', 'yazi', 'tescil', 'kdv', 'damga', 'toplam'];
  const sn = (x) => (x !== null && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  // Doğrulama mesajından hatalı alan (Calculator::hataKodu ile aynı)
  const alanBul = (m) => (m.startsWith('İmza') ? 'imza' : (m.startsWith('Suret sayfa') || m.startsWith('Sayfa sayısı') ? 'sayfa' : (m.startsWith('Tebliğ') ? 'nusha' : 'bedel')));
  const formul = (islem, bedel, imza, sayfa, nusha) => {
    if (!FR) return null;
    const h = P.harc, u = P.ucret;
    let R;
    try {
      R = FR.hesapla({ islem, bedel: sn(bedel), imza: sn(imza), sayfa: sn(sayfa), nusha: sn(nusha),
        ucret_orani: u.oran, asgari_ucret: u.asgari, yazi_ucreti: u.yazi, tescil_ucreti: u.tescil,
        tasinmaz_binde: u.tasinmaz_binde, tasinmaz_alt: u.tasinmaz_min, tasinmaz_ust: u.tasinmaz_max,
        sozlesme_harc_binde: h.sozlesme_binde, sozlesme_harc_alt: h.sozlesme_min, sozlesme_harc_ust: h.sozlesme_max,
        arac_harc_binde: h.arac_binde, arac_harc_alt: h.arac_min, vekalet_harci: h.vekalet, imza_harci: h.imza,
        suret_harci: h.suret, ihtar_harci: h.ihtar, kdv_orani: P.kdv, damga_binde: P.damgaBinde, damga_ust: P.damgaUst }, C.params);
    } catch (e) { throw hata(e.message, e.alan || alanBul(e.message)); } // formül "alan" anahtarı; yoksa mesaj öneki
    if (!R || !ALAN.every((k) => typeof R[k] === 'number')) return null;
    return { islem, harc: R.harc, ucret: R.ucret, yazi: R.yazi, tescil: R.tescil, kdv: R.kdv, damga: islem === 'vaat' ? R.damga : null,
      toplam: R.toplam, ucretAsgari: R.ucret_asgari !== 0, harcSinir: R.harc_siniri === 1 ? 'alt' : (R.harc_siniri === 2 ? 'ust' : null) };
  };

  const hesapla = (islem, bedel, imza, sayfa, nusha) => {
    const F = formul(islem, bedel, imza, sayfa, nusha);
    if (F) return F;
    if (BEDELLI.includes(islem) && (bedel === null || !Number.isFinite(bedel) || !(bedel > 0) || bedel > 1e12)) throw hata('İşlem bedelini girin (0\'dan büyük, ör. 750.000,00).', 'bedel');
    if (IMZALI.includes(islem) && !tam(imza, 1, 50)) throw hata('İmza sayısı 1 ile 50 arasında tam sayı olmalı.', 'imza');
    if (islem !== 'tasinmaz' && !tam(sayfa, islem === 'suret' ? 1 : 0, 500)) throw hata(islem === 'suret' ? 'Suret sayfa sayısı 1 ile 500 arasında tam sayı olmalı.' : 'Sayfa sayısı 0 ile 500 arasında tam sayı olmalı.', 'sayfa');
    if (islem === 'ihtar' && !tam(nusha, 1, 50)) throw hata('Tebliğ edilecek nüsha sayısı 1 ile 50 arasında tam sayı olmalı.', 'nusha');
    const h = P.harc, u = P.ucret;
    let harc = 0, harcSinir = null;
    if (islem === 'arac') { harc = r2(bedel * h.arac_binde / 1000); if (harc < h.arac_min) { harc = h.arac_min; harcSinir = 'alt'; } }
    else if (islem === 'vaat') {
      harc = r2(bedel * h.sozlesme_binde / 1000 * imza);
      if (harc < h.sozlesme_min) { harc = h.sozlesme_min; harcSinir = 'alt'; } else if (harc > h.sozlesme_max) { harc = h.sozlesme_max; harcSinir = 'ust'; }
    } else if (islem === 'vekalet') harc = r2(h.vekalet * imza);
    else if (islem === 'imza') harc = r2(h.imza * imza);
    else if (islem === 'suret') harc = r2(h.suret * sayfa);
    else if (islem === 'ihtar') harc = r2(h.ihtar * nusha);
    let ucret, yazi, ucretAsgari = false;
    if (islem === 'tasinmaz') { ucret = Math.min(u.tasinmaz_max, Math.max(u.tasinmaz_min, r2(bedel * u.tasinmaz_binde / 1000))); yazi = 0; }
    else { ucret = r2(harc * u.oran / 100); if (ucret < u.asgari) { ucret = u.asgari; ucretAsgari = true; } yazi = r2(u.yazi * sayfa); }
    const tescil = islem === 'arac' ? u.tescil : 0;
    const kdv = r2((ucret + yazi + tescil) * P.kdv / 100);
    const damga = islem === 'vaat' ? Math.min(P.damgaUst, r2(bedel * P.damgaBinde / 1000)) : null;
    return { islem, harc, ucret, yazi, tescil, kdv, damga, toplam: r2(harc + ucret + yazi + tescil + kdv + (damga ?? 0)), ucretAsgari, harcSinir };
  };

  const n = (v, d) => { v = String(v).trim(); return v === '' ? d : C.num(v); };
  const show = (islem) => {
    const vis = { bedel: BEDELLI.includes(islem), imza: IMZALI.includes(islem), sayfa: islem !== 'tasinmaz', nusha: islem === 'ihtar' };
    root.querySelectorAll('[data-alan]').forEach((el) => { el.hidden = !vis[el.dataset.alan]; });
    f.imza.placeholder = islem === 'vaat' ? '2' : '1';
  };
  const bos = () => { ['harc', 'ucret', 'yazi', 'tescil', 'kdv', 'damga', 'toplam', 'toplam2'].forEach((k) => out(k, '—')); out('not', ''); };
  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const calc = () => {
    clear();
    const islem = f.islem.value;
    show(islem);
    if (BEDELLI.includes(islem) && !f.bedel.value.trim()) return bos();
    try {
      const r = hesapla(islem, n(f.bedel.value, null), n(f.imza.value, islem === 'vaat' ? 2 : 1), n(f.sayfa.value, 1), n(f.nusha.value, 1));
      ['harc', 'ucret', 'yazi', 'tescil', 'kdv', 'toplam'].forEach((k) => out(k, money(r[k])));
      out('toplam2', money(r.toplam)); out('damga', r.damga === null ? '—' : money(r.damga));
      const not = [];
      if (r.harcSinir === 'alt') not.push('Harç alt sınırı uygulandı.');
      if (r.harcSinir === 'ust') not.push('Harç üst sınırı uygulandı.');
      if (r.ucretAsgari) not.push('Noter ücreti en az tutar (' + C.tl(P.ucret.asgari) + '\u00a0TL) olarak alındı.');
      if (islem === 'tasinmaz') not.push('Taşınmaz satışında noter yalnız bu ücreti alır; tapu harcı ve döner sermaye ayrıca ödenir.');
      if (['arac', 'vekalet', 'imza', 'suret', 'ihtar'].includes(islem)) not.push('Damga vergisi bu işlemde hesaplanmadı (varsa noter ayrıca tahsil eder).');
      if (islem === 'ihtar') not.push('İhtarname harcı kaynaklarda 411,60 TL ve 434,30 TL olarak farklı geçiyor; işlem öncesi noterden teyit edin.');
      out('not', not.join(' '));
    } catch (e) {
      if (!e.alan) throw e;
      bos(); err.textContent = e.message; err.hidden = false;
      const x = typeof e.alan === 'string' ? f.elements.namedItem(e.alan) : null; // formül alanı: prototip güvenli
      if (x && typeof x.setAttribute === 'function') { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'noter-hata-js'); }
    }
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
