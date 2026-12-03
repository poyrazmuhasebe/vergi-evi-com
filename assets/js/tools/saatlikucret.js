/* Saatlik ve Günlük Ücret Hesaplama — app/tools/saatlikucret/Calculator.php ile birebir aynı hesap (net: window.Bordro = Maas\Bordro). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-saatlikucret]');
  if (!root || !window.Calc || !window.Bordro) return;
  const C = window.Calc, B = window.Bordro, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('saatlikucret-js').textContent); } catch (_) { J = {}; }
  const MESAJ = J.MESAJ || {}, ALANLAR = J.ALANLAR || {}, AZAMI = 1e8;
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const tlx = (n) => C.tl(n) + '\u00a0TL';
  const hata = (k) => { const e = new Error(MESAJ[k]); e.alan = ALANLAR[k]; return e; };
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  // Calculator::aylikSaat karşılığı
  const aylikSaat = () => { const v = C.num(String(C.params.fazlamesai_aylik_saat ?? '225').trim().replace('.', ',')); return v !== null && Number.isFinite(v) && v > 0 && v <= 1000 ? v : 225; };
  // Calculator::bordro karşılığı
  const bordro = (yon, tur, t, p) => {
    const o = { ocak_net: 0, ortalama_net: 0, ocak_brut: 0 };
    if (yon !== 'aylik' || !(t > 0) || t > AZAMI) return o;
    if (tur === 'brut') { const y = B.yil(Array(12).fill(t), p); o.ocak_net = y.rows[0].net; o.ortalama_net = y.toplam.net / 12; } else { o.ocak_brut = B.nettenAy(t, 1, 0, p).brut; }
    return o;
  };
  // Calculator::kod karşılığı (yedek)
  const kod = (g) => {
    if (!(g.tutar > 0) || g.tutar > AZAMI) throw hata(1);
    const azami = 45;
    if (!(g.hafta > 0) || g.hafta > azami) throw hata(2);
    const bolen = g.aylik_saat * g.hafta / azami, aylik = g.yon === 'saatlik' ? C.round2(g.tutar * bolen) : g.tutar, netVar = g.ocak_net > 0;
    return {
      aylik, gunluk: C.round2(aylik / 30), saatlik: g.yon === 'saatlik' ? g.tutar : C.round2(aylik / bolen), haftalik: C.round2(aylik / 30 * 7),
      aylikBolen: bolen, gunlukSaat: bolen / 30,
      ocakNetSaatlik: netVar ? C.round2(g.ocak_net / bolen) : 0, ocakNetGunluk: netVar ? C.round2(g.ocak_net / 30) : 0,
      ortNetSaatlik: netVar ? C.round2(g.ortalama_net / bolen) : 0, brutSaatlik: g.ocak_brut > 0 ? C.round2(g.ocak_brut / bolen) : 0,
    };
  };
  const FR = window.Formul ? window.Formul.arac('saatlikucret') : null;
  const SAYI = ['aylik', 'gunluk', 'saatlik', 'haftalik', 'aylikBolen', 'gunlukSaat', 'ocakNetSaatlik', 'ocakNetGunluk', 'ortNetSaatlik', 'brutSaatlik'];
  const hesapla = (g) => {
    if (FR) {
      let R;
      try { R = FR.hesapla(g); } catch (e) {
        const k = Object.keys(MESAJ).find((x) => MESAJ[x] === e.message);
        const x = new Error(e.message); x.alan = e.alan || (k ? ALANLAR[k] : 'tutar'); throw x;
      }
      if (R && SAYI.every((k) => typeof R[k] === 'number')) return R;
    }
    return kod(g);
  };
  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const fail = (e) => {
    err.textContent = e.message; err.hidden = false;
    const x = f.elements[e.alan];
    if (x) { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'saatlikucret-hata-js'); }
  };
  const goster = (sec, on) => root.querySelectorAll(sec).forEach((x) => { x.hidden = !on; });
  const bos = () => {
    ['ana', 'aylik', 'haftalik', 'gunluk', 'saatlik', 'ocakNetSaatlik', 'ocakNetGunluk', 'ortNetSaatlik', 'brutSaatlik'].forEach((k) => out(k, '—'));
    goster('[data-net], [data-brut]', false); root.querySelector('[data-o="taban"]').hidden = true;
  };
  const calc = () => {
    if (FR && FR.sunucuda) return;
    clear();
    const yon = radio('yon') === 'saatlik' ? 'saatlik' : 'aylik', tur = radio('tur') === 'net' ? 'net' : 'brut';
    out('tutarEtiket', yon === 'saatlik' ? 'Saatlik ücret' : 'Aylık ücret');
    out('anaEtiket', (yon === 'saatlik' ? 'Aylık ücret' : 'Saatlik ücret') + ' (' + (tur === 'net' ? 'net' : 'brüt') + ')');
    if (!f.tutar.value.trim()) return bos();
    const hs = f.hafta.value.trim() || '45';
    const t = sn(C.num(f.tutar.value)), h = sn(C.num(hs)), p = B.params();
    const b = t > 0 && t <= AZAMI && h > 0 && h <= 45 ? bordro(yon, tur, t, p) : { ocak_net: 0, ortalama_net: 0, ocak_brut: 0 };
    const g = { yon, tur, tutar: t, hafta: h, aylik_saat: aylikSaat(), ocak_net: b.ocak_net, ortalama_net: b.ortalama_net, ocak_brut: b.ocak_brut };
    let r;
    try { r = hesapla(g); } catch (e) { if (!e.alan) throw e; bos(); fail(e); return; }
    out('ana', tlx(yon === 'saatlik' ? r.aylik : r.saatlik));
    ['aylik', 'haftalik', 'gunluk', 'saatlik'].forEach((k) => out(k, tlx(r[k])));
    out('bolen', C.fmt(r.aylikBolen, 2));
    const net = yon === 'aylik' && tur === 'brut' && r.ocakNetSaatlik > 0, brut = yon === 'aylik' && tur === 'net' && r.brutSaatlik > 0;
    goster('[data-net]', net); goster('[data-brut]', brut);
    ['ocakNetSaatlik', 'ocakNetGunluk', 'ortNetSaatlik'].forEach((k) => out(k, net ? tlx(r[k]) : '—'));
    out('brutSaatlik', brut ? tlx(r.brutSaatlik) : '—');
    root.querySelector('[data-o="taban"]').hidden = !(tur === 'brut' && yon === 'aylik' && t < p.asgari);
    const not = root.querySelector('[data-o="not"]');
    if (not) not.textContent = not.textContent.replace(/^Günlük çalışma [^.]*saat, aylık bölen [^.]*saat\. /, '').replace(/^/, 'Günlük çalışma ' + C.fmt(r.gunlukSaat, 2) + ' saat, aylık bölen ' + C.fmt(r.aylikBolen, 2) + ' saat. ');
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.tutar.value) calc();
});
