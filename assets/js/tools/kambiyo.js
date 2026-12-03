/* Kambiyo Vergisi Hesaplama — app/tools/kambiyo/Calculator.php ile birebir aynı girdi eşlemesi ve hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-kambiyo]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), notlar = root.querySelector('[data-notlar]');
  const money = (n) => C.tl(n) + ' TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const CIKTI = ['vergi_binde', 'satis_tutari', 'bsmv', 'toplam', 'doviz', 'kurus_farki'];
  const ALICILAR = ['genel', 'sanayi', 'ihracatci', 'diger_sifir'];
  const zorunlu = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const r2 = C.round2;
  // Tax::sayiParam karşılığı: sayı değilse kod varsayılanı
  const sp = (k, d) => { const v = String(C.params[k] ?? '').trim().replace(/,/g, '.'); return /^[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?$/.test(v) && Number.isFinite(Number(v)) ? Number(v) : d; };

  // Calculator::girdi
  const girdi = () => {
    const kip = radio('kip') === 'butce' ? 'butce' : 'miktar', alici = ALICILAR.includes(f.alici.value) ? f.alici.value : 'genel';
    return {
      kip, yon: radio('yon') === 'bozdurma' ? 'bozdurma' : 'alis', sifir_oran: alici === 'genel' ? 'hayir' : 'evet',
      miktar: kip === 'miktar' ? zorunlu(C.num(f.miktar.value)) : 0, butce: kip === 'butce' ? zorunlu(C.num(f.butce.value)) : 0,
      kur: zorunlu(C.num(f.kur.value)),
    };
  };
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };

  // Calculator::kod (yedek hesap) — formul.json ile aynı doğrulama ve işlem sırası
  const kod = (g) => {
    if (!(g.kip === 'butce' || (g.miktar > 0 && g.miktar <= 1e12))) hata('Döviz miktarını girin; 0\'dan büyük olmalı.', 'miktar');
    if (!(g.kip === 'miktar' || (g.butce > 0 && g.butce <= 1e12))) hata('TL bütçeyi girin; 0\'dan büyük olmalı.', 'butce');
    if (!(g.kur > 0 && g.kur <= 1e6)) hata('Bankanın döviz satış kurunu girin (ör. 42,5000); 0\'dan büyük olmalı.', 'kur');
    const binde = g.yon === 'bozdurma' || g.sifir_oran === 'evet' ? 0 : sp('kambiyo_bsmv_binde', 2), oran = binde / 1000, ters = g.kip === 'butce';
    const satisIlk = ters ? r2(g.butce / (1 + oran)) : r2(g.miktar * g.kur), bsmvIlk = r2(satisIlk * oran);
    const fark = ters ? Math.max(0, r2(satisIlk + bsmvIlk - g.butce)) : 0;
    const satis = r2(satisIlk - fark), bsmv = r2(satis * oran);
    return { vergi_binde: binde, satis_tutari: satis, bsmv, toplam: r2(satis + bsmv), doviz: ters ? Math.floor(satis / g.kur * 100) / 100 : g.miktar, kurus_farki: fark };
  };

  const FR = window.Formul ? window.Formul.arac('kambiyo') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'miktar').split(',')[0]; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  // Calculator::notlar
  const notMetin = (g, r) => {
    const n = [];
    if (g.yon === 'bozdurma') n.push('Döviz bozdurmada (bankaya döviz satışı) kambiyo vergisi alınmaz; vergi yalnız bankanın size döviz sattığı işlemde doğar.');
    else if (g.sifir_oran === 'evet') n.push('Sıfır oran için belge şartını (sanayi sicil belgesi, ihracatçı birliği üyeliği vb.) banka arar; araç yalnız seçiminizi uygular.');
    if (g.kip === 'butce') {
      n.push('Bankalar genellikle kesirli döviz satmaz; alınabilecek döviz aşağı yuvarlandı. Bankanın kur makası ve masrafları hesaba katılmadı.');
      if (r.kurus_farki > 0) n.push('Toplamın bütçeyi aşmaması için satış tutarından ' + C.fmt(r.kurus_farki) + ' TL kuruş farkı düşüldü.');
    }
    return n;
  };

  const goster = (g) => {
    root.querySelectorAll('[data-only]').forEach((el) => { el.hidden = el.dataset.only !== g.kip; });
    out('toplam_etiket', g.yon === 'bozdurma' ? 'Hesabınıza geçecek tutar' : 'Ödenecek toplam');
  };
  const calc = () => {
    const g = girdi();
    goster(g);
    C.clearErrors(f);
    ['toplam', 'toplam2', 'satis_tutari', 'bsmv', 'doviz'].forEach((k) => out(k, '—'));
    notlar.replaceChildren();
    if ((g.kip === 'butce' ? f.butce : f.miktar).value.trim() === '') return;
    let r;
    try { r = formul(g) || kod(g); } catch (e) { C.markErrors(f, e.alan || 'miktar', e.message); return; }
    ['satis_tutari', 'bsmv', 'toplam'].forEach((k) => out(k, money(r[k])));
    out('toplam2', money(r.toplam));
    out('doviz', C.tl(r.doviz));
    out('vergi_binde', 'binde ' + C.fmt(r.vergi_binde));
    notlar.replaceChildren(...notMetin(g, r).map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  goster(girdi());
  if (f.miktar.value || f.butce.value) calc();
})();
