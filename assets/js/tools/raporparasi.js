/* raporparasi aracı istemci hesabı — app/tools/raporparasi/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   App\Tools\Raporparasi\RaporParasi::hesapla ve tool.php'deki girdi kurallarıyla birebir aynı. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-raporparasi]'); if (!root || !window.Calc) return;
  const C = window.Calc, r2 = C.round2;
  const J = JSON.parse(document.getElementById('raporparasi-js').textContent);
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), uyari = root.querySelector('[data-o-uyari]');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const T = (n) => C.tl(n) + '\u00a0TL';
  const P = () => ({
    // Gün parametreleri tam sayıya kesilir (RaporParasi::params'taki (int) ile aynı; panelde kesirli girilse de JS = PHP)
    asgari: C.f('asgari_ucret_brut'), tavanKatsayi: C.f('sgk_tavan_katsayi'), primSarti: Math.trunc(C.f('raporparasi_prim_sarti') || 90),
    sinirGun: Math.trunc(C.f('raporparasi_sinir_gun') || 180), beklemeGun: Math.trunc(C.f('raporparasi_bekleme_gun') || 2),
    analikTekil: Math.trunc(C.f('raporparasi_analik_gun') || 168), analikCogul: Math.trunc(C.f('raporparasi_analik_cogul_gun') || 182),
  });
  const clear = () => { root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = /Gun$/.test(el.dataset.o) && el.tagName === 'SPAN' ? '0' : '—'; }); uyari.hidden = true; };
  const marks = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  const fail = (m, els) => { clear(); err.textContent = m; err.hidden = false; [].concat(els || []).forEach((el) => { el.setAttribute('aria-invalid', 'true'); el.setAttribute('aria-describedby', 'raporparasi-hata-js'); }); };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulama ve tutarlar onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('raporparasi') : null;
  const CIK = ['hak', 'sinirKodu', 'ham', 'gk', 'gunlukYatarak', 'gunlukAyakta', 'raporGun', 'bekleme', 'yatarakGun', 'ayaktaGun', 'yatarakTutar', 'ayaktaTutar', 'toplam'];
  const SINIR = [null, 'alt', 'ust', '180'];
  // Formül doğrulama mesajından hatalı alan (RaporParasi.php / tool.php ile aynı eşleme)
  const alan = (m) => (m.startsWith('Son 12 ayın') ? f.kazanc : m.startsWith('Son 12 aydaki') ? f.prim
    : (m.startsWith('Yatarak ya da') || m.startsWith('Rapor gün')) ? [f.yatarak, f.ayakta] : null);
  const mod = () => {
    const tur = f.tur.value;
    root.querySelector('[data-mod="gun"]').hidden = tur === 'analik';
    root.querySelector('[data-mod="hastalik"]').hidden = tur !== 'hastalik';
    root.querySelector('[data-mod="analik"]').hidden = tur !== 'analik';
  };
  const calc = () => {
    mod(); err.hidden = true; marks();
    const ssr = f.querySelector('[data-err-ssr]'); if (ssr) ssr.hidden = true;
    const p = P(), tur = f.tur.value;
    const kazanc = C.num(f.kazanc.value);
    if (Number.isNaN(kazanc)) return fail('Kazancı yalnızca rakam ve ondalık için virgülle girin (ör. 540.000,00).', f.kazanc);
    if (kazanc === null) { clear(); return; }
    const tam = (el, m) => { const x = C.num(el.value) ?? 0; if (Number.isNaN(x) || Math.floor(x) !== x || x < 0 || x > 999) { fail(m, el); return null; } return x; };
    const prim = tam(f.prim, 'Son 12 aydaki prim gün sayısı 1 ile 360 arasında tam sayı olmalıdır.'); if (prim === null) return;
    let yat = 0, aya = 0;
    if (tur !== 'analik') {
      const m = 'Rapor gün sayıları 0 ile 999 arasında tam sayı olmalıdır.';
      yat = tam(f.yatarak, m); if (yat === null) return;
      aya = tam(f.ayakta, m); if (aya === null) return;
    }
    let F = null;
    if (FR) {
      try {
        F = FR.hesapla({ tur, kazanc: Number.isFinite(kazanc) ? kazanc : -1, prim_gun: prim, yatarak: yat, ayakta: aya,
          baslangic: f.baslangic.value === 'yatarak' ? 'yatarak' : 'ayakta', cogul: f.gebelik.value === 'cogul' ? 1 : 0,
          asgari: p.asgari, tavan_katsayisi: p.tavanKatsayi, prim_sarti: p.primSarti, sinir_gun: p.sinirGun, bekleme_gun: p.beklemeGun,
          analik_tekil_gun: p.analikTekil, analik_cogul_gun: p.analikCogul }, C.params);
      } catch (e) { return fail(e.message, alan(e.message)); }
      if (F && !CIK.every((k) => typeof F[k] === 'number')) F = null;
    }
    if (F) {
      const hakF = F.hak !== 0;
      return goster(p, prim, { ham: F.ham, gk: F.gk, gY: F.gunlukYatarak, gA: F.gunlukAyakta, rapor: F.raporGun, bekleme: F.bekleme,
        yOd: F.yatarakGun, aOd: F.ayaktaGun, tY: F.yatarakTutar, tA: F.ayaktaTutar, top: F.toplam, hak: hakF, sinir: SINIR[F.sinirKodu] ?? null, tur });
    }
    if (!(kazanc > 0) || kazanc > 1e9) return fail('Son 12 ayın prime esas kazanç toplamını girin (0\'dan büyük olmalı).', f.kazanc);
    if (prim < 1 || prim > 360) return fail('Son 12 aydaki prim gün sayısı 1 ile 360 arasında tam sayı olmalıdır.', f.prim);
    if (tur !== 'analik') {
      if (yat + aya === 0) return fail('Yatarak ya da ayakta tedavi gün sayısını girin.', [f.yatarak, f.ayakta]);
    } else {
      aya = f.gebelik.value === 'cogul' ? p.analikCogul : p.analikTekil;
    }
    const alt = p.asgari / 30, ust = p.asgari * p.tavanKatsayi / 30, ham = kazanc / prim;
    let gk = Math.min(Math.max(ham, alt), ust), sinir = null;
    if (ham < alt) sinir = 'alt'; else if (ham > ust) sinir = 'ust';
    if (prim < p.sinirGun && gk > 2 * alt) { gk = 2 * alt; sinir = '180'; }
    gk = r2(gk);
    let hak = true, neden = null;
    if (tur !== 'iskazasi' && prim < p.primSarti) {
      hak = false;
      neden = (tur === 'analik' ? 'Analık' : 'Hastalık') + ' ödeneği için iş göremezlikten (analıkta doğumdan) önceki 1 yılda en az ' + p.primSarti
        + ' gün kısa vadeli sigorta primi bildirilmiş olmalıdır (girilen: ' + prim + ' gün).';
    }
    let yOd = yat, aOd = aya, bekleme = 0;
    if (tur === 'hastalik') {
      let kalan = p.beklemeGun;
      (f.baslangic.value === 'yatarak' ? ['y', 'a'] : ['a', 'y']).forEach((t) => {
        const dus = Math.min(kalan, t === 'y' ? yOd : aOd);
        if (t === 'y') yOd -= dus; else aOd -= dus;
        kalan -= dus; bekleme += dus;
      });
    }
    const gY = r2(gk / 2), gA = r2(gk * 2 / 3);
    const tY = hak ? r2(gY * yOd) : 0, tA = hak ? r2(gA * aOd) : 0, top = r2(tY + tA);
    goster(p, prim, { ham: r2(ham), gk, gY, gA, rapor: yat + aya, bekleme, yOd: hak ? yOd : 0, aOd: hak ? aOd : 0, tY, tA, top, hak, sinir, tur, neden });
  };
  // Sonucu ekrana yazar (formül ve yedek hesap aynı yolu kullanır); hak yoksa gerekçe RaporParasi::hesapla ile aynı metin.
  const goster = (p, prim, r) => {
    const neden = r.neden !== undefined ? r.neden : (r.hak ? null : (r.tur === 'analik' ? 'Analık' : 'Hastalık') + ' ödeneği için iş göremezlikten (analıkta doğumdan) önceki 1 yılda en az ' + p.primSarti
      + ' gün kısa vadeli sigorta primi bildirilmiş olmalıdır (girilen: ' + prim + ' gün).');
    out('ham', T(r.ham)); out('gk', T(r.gk)); out('gunlukYatarak', T(r.gY)); out('gunlukAyakta', T(r.gA));
    out('raporGun', r.rapor + ' gün'); out('bekleme', r.bekleme + ' gün');
    out('yatarakGun', String(r.yOd)); out('ayaktaGun', String(r.aOd));
    out('yatarakTutar', r.hak ? T(r.tY) : '—'); out('ayaktaTutar', r.hak ? T(r.tA) : '—');
    out('toplam', r.hak ? T(r.top) : 'Hak yok'); out('toplam2', r.hak ? T(r.top) : '—');
    const not = !r.hak ? neden : r.sinir === '180' ? 'Son 12 ayda ' + p.sinirGun + ' günden az prim olduğundan günlük kazanç alt sınırın 2 katıyla sınırlandı.' : r.sinir ? J.sinirNot[r.sinir] : '';
    uyari.textContent = not || ''; uyari.hidden = !not;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  mod();
  if (f.kazanc.value) calc();
});
