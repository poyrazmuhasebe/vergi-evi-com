/* Döviz Çevirici — app/tools/dovizcevirici/Calculator.php (sorgu, kurBul, kod) ile birebir aynı girdi eşlemesi, mesajlar ve hesap.
   Kurlar aracın kendi adresinden alınır (/araclar/{slug}/kur → App\Tools\Dovizcevirici\TcmbKur::jsonYanit); tarayıcı TCMB'ye gitmez. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-dovizcevirici]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), notlar = root.querySelector('[data-notlar]');
  let J = { DOVIZLER: {}, TURLER: {}, gun: null };
  try { J = JSON.parse(document.getElementById('dovizcevirici-js').textContent); } catch (_) { /* varsayılan */ }
  const kurUrl = root.dataset.kurUrl;
  const gunWrap = document.querySelector('[data-gun-wrap]'), gunBody = document.querySelector('[data-gun]'), gunBaslik = document.querySelector('[data-o="gun_baslik"]');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const CIKTI = ['tl_tutari', 'sonuc', 'capraz_kur', 'ters_kur'];
  const ILK = '1996-04-16';
  const r6 = (x) => (window.Formul && window.Formul.phpRound ? window.Formul.phpRound(x, 6) : Math.round(x * 1e6) / 1e6);
  const kurx = (v) => (v === null || v === undefined ? '—' : C.fmt(v, 6));
  const gk = (k) => (k === 'TRY' ? 'TL' : k);
  const dmy = (iso) => (/^\d{4}-\d{2}-\d{2}$/.test(iso) ? iso.slice(8, 10) + '.' + iso.slice(5, 7) + '.' + iso.slice(0, 4) : '');
  const zorunlu = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };
  const gunler = new Map();
  if (J.gun) gunler.set(J.gun.istenen + '|' + J.gun.esas, J.gun);

  // TcmbKur::tarihHatasi (bugün = alanın max değeri, sunucudan)
  const tarihHatasi = (iso) => {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso);
    const d = m ? new Date(Date.UTC(+m[1], +m[2] - 1, +m[3])) : null;
    if (!m || d.getUTCFullYear() !== +m[1] || d.getUTCMonth() !== +m[2] - 1 || d.getUTCDate() !== +m[3]) return 'Kur tarihini GG.AA.YYYY biçiminde seçin.';
    if (iso < ILK) return 'TCMB kur arşivi 16.04.1996\'da başlar; daha eski bir tarih seçilemez.';
    if (iso > f.tarih.max) return 'Gelecek tarihin kuru yoktur; bugün ya da daha eski bir tarih seçin.';
    return null;
  };
  // Calculator::kurBul
  const kurBul = (kurlar, kod, tur, tarih) => {
    if (kod === 'TRY') return [1, 1];
    const ad = J.DOVIZLER[kod] || kod;
    if (!Object.prototype.hasOwnProperty.call(kurlar, kod)) return dmy(tarih) + ' tarihli TCMB listesinde ' + ad + ' (' + kod + ') yok.';
    const v = kurlar[kod][tur];
    if (typeof v !== 'number') return 'TCMB, ' + dmy(tarih) + ' tarihinde ' + ad + ' için ' + J.TURLER[tur].toLocaleLowerCase('tr-TR') + ' kuru ilan etmedi; başka bir kur türü seçin.';
    return [v, kurlar[kod].birim];
  };
  // Calculator::kod (yedek hesap) — formul.json ile aynı doğrulama ve işlem sırası
  const kod = (g) => {
    if (!(g.tutar > 0 && g.tutar <= 1e12)) hata('Çevrilecek tutarı girin; 0\'dan büyük olmalı.', 'tutar');
    if (!(g.kaynak_kur > 0 && g.kaynak_kur <= 1e6 && g.kaynak_birim >= 1 && g.kaynak_birim <= 10000)) hata('Kaynak döviz için geçerli bir TCMB kuru yok.', 'kaynak');
    if (!(g.hedef_kur > 0 && g.hedef_kur <= 1e6 && g.hedef_birim >= 1 && g.hedef_birim <= 10000)) hata('Hedef döviz için geçerli bir TCMB kuru yok.', 'hedef');
    const bk = g.kaynak_kur / g.kaynak_birim, bh = g.hedef_kur / g.hedef_birim, tl = g.tutar * bk;
    return { tl_tutari: C.round2(tl), sonuc: C.round2(tl / bh), capraz_kur: r6(bk / bh), ters_kur: r6(bh / bk) };
  };
  const FR = window.Formul ? window.Formul.arac('dovizcevirici') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'tutar').split(',')[0]; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  const gunGoster = (gun) => {
    if (!gun || !gun.kurlar || !Object.keys(gun.kurlar).length) { gunWrap.hidden = true; return; }
    gunBaslik.textContent = '(' + dmy(gun.tarih) + (gun.bulten ? ', bülten ' + gun.bulten : '') + ')';
    gunBody.replaceChildren(...Object.keys(gun.kurlar).map((k) => {
      const v = gun.kurlar[k], tr = document.createElement('tr');
      tr.append(C.td(k + ' – ' + (J.DOVIZLER[k] || v.isim)), C.td(String(v.birim), 'r'), C.td(kurx(v.doviz_alis), 'r'), C.td(kurx(v.doviz_satis), 'r'),
        C.td(kurx(v.efektif_alis), 'r'), C.td(kurx(v.efektif_satis), 'r'));
      return tr;
    }));
    gunWrap.hidden = false;
  };
  const reset = () => {
    ['sonuc', 'kur_tarihi', 'kaynak_kur', 'hedef_kur', 'tl_tutari', 'capraz', 'ters'].forEach((k) => out(k, '—'));
    notlar.replaceChildren();
  };
  const notYaz = (liste) => notlar.replaceChildren(...liste.map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));

  let sira = 0;
  const kurAl = async (tarih, esas) => {
    const key = tarih + '|' + esas;
    if (gunler.has(key)) return gunler.get(key);
    const res = await fetch(kurUrl + '?tarih=' + encodeURIComponent(tarih) + '&esas=' + encodeURIComponent(esas), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    const j = await res.json();
    if (j && j.tarih && j.kurlar) gunler.set(key, j);
    return j;
  };

  const calc = async () => {
    const benim = ++sira;
    C.clearErrors(f);
    const g = { tarih: f.tarih.value.trim(), esas: radio('esas') === 'gecerli' ? 'gecerli' : 'ilan', tutar: f.tutar.value.trim(), kaynak: f.kaynak.value, hedef: f.hedef.value, tur: f.tur.value };
    out('tur', J.TURLER[g.tur] || '');
    reset();
    if (g.tutar === '') return;
    const fail = (m, alan) => { if (benim === sira) { reset(); C.markErrors(f, alan, m); } };
    const tutar = C.num(g.tutar);
    if (tutar === null) return fail('Çevrilecek tutarı girin; 0\'dan büyük olmalı.', 'tutar');
    const th = tarihHatasi(g.tarih);
    if (th) return fail(th, 'tarih');
    let gun = null, kurlar = {}, kurTarihi = g.tarih;
    if (g.kaynak !== 'TRY' || g.hedef !== 'TRY') {
      out('sonuc', '…');
      try { gun = await kurAl(g.tarih, g.esas); } catch (_) { gun = null; }
      if (benim !== sira) return;
      if (!gun || !gun.tarih) return fail((gun && gun.mesaj) || 'TCMB kurları şu an alınamadı. Lütfen biraz sonra yeniden deneyin; kur tahmin edilmez.', 'tarih');
      kurlar = gun.kurlar; kurTarihi = gun.tarih;
      gunGoster(gun);
    }
    const k = kurBul(kurlar, g.kaynak, g.tur, kurTarihi);
    if (typeof k === 'string') return fail(k, Object.prototype.hasOwnProperty.call(kurlar, g.kaynak) || g.kaynak === 'TRY' ? 'tur' : 'kaynak');
    const h = kurBul(kurlar, g.hedef, g.tur, kurTarihi);
    if (typeof h === 'string') return fail(h, Object.prototype.hasOwnProperty.call(kurlar, g.hedef) ? 'tur' : 'hedef');
    const fx = { tutar: zorunlu(tutar), kaynak_kur: k[0], kaynak_birim: k[1], hedef_kur: h[0], hedef_birim: h[1] };
    let r;
    try { r = formul(fx) || kod(fx); } catch (e) { return fail(e.message, e.alan || 'tutar'); }
    out('sonuc', C.tl(r.sonuc) + ' ' + gk(g.hedef));
    out('kur_tarihi', gun ? dmy(gun.tarih) : '—');
    out('kaynak_kur', g.kaynak === 'TRY' ? '1' : kurx(fx.kaynak_kur) + ' TL / ' + fx.kaynak_birim + ' ' + g.kaynak);
    out('hedef_kur', g.hedef === 'TRY' ? '1' : kurx(fx.hedef_kur) + ' TL / ' + fx.hedef_birim + ' ' + g.hedef);
    out('tl_tutari', C.tl(r.tl_tutari) + ' TL');
    out('capraz', '1 ' + gk(g.kaynak) + ' = ' + C.fmt(r.capraz_kur, 6) + ' ' + gk(g.hedef));
    out('ters', '1 ' + gk(g.hedef) + ' = ' + C.fmt(r.ters_kur, 6) + ' ' + gk(g.kaynak));
    notYaz(gun ? gun.notlar || [] : []);
  };

  let zaman = null;
  const gecikmeli = () => { clearTimeout(zaman); zaman = setTimeout(calc, 250); };
  f.addEventListener('input', gecikmeli);
  f.addEventListener('change', gecikmeli);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
});
