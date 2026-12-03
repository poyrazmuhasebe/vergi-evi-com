/* ihbar aracı istemci hesabı — app/tools/ihbar/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/ihbar/Calculator.php ile birebir aynı hesap.
  const C = window.Calc; const root = document.querySelector('[data-ihbar]'); if (!root || !C) return;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), ssr = root.querySelector('[data-err-ssr]');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const D = (iso) => { if (!/^\d{4}-\d{2}-\d{2}$/.test(iso)) return null; const [y, m, g] = iso.split('-').map(Number); const d = new Date(Date.UTC(y, m - 1, g)); return d.getUTCDate() === g ? d : null; };
  const addMonths = (d, n) => { const y = d.getUTCFullYear(), m = d.getUTCMonth() + n; const last = new Date(Date.UTC(y, m + 1, 0)).getUTCDate(); return new Date(Date.UTC(y, m, Math.min(d.getUTCDate(), last))); };
  const sure = (g, c) => {
    const son = new Date(c.getTime() + 864e5);
    let k = (son.getUTCFullYear() - g.getUTCFullYear()) * 12 + son.getUTCMonth() - g.getUTCMonth();
    while (k > 0 && addMonths(g, k) > son) k--;
    return { yil: Math.floor(k / 12), ay: k % 12, gun: Math.round((son - addMonths(g, k)) / 864e5), aylar: k };
  };
  const yasalHafta = (s) => s.aylar < 6 ? 2 : s.aylar < 18 ? 4 : (s.aylar < 36 || (s.aylar === 36 && s.gun === 0)) ? 6 : 8;
  const T = (n) => C.tl(n) + '\u00a0TL';
  // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki yedek hesap çalışır.
  const FR = window.Formul ? window.Formul.arac('ihbar') : null;
  const ALAN = ['hafta', 'yasalHafta', 'gun', 'giydirilmis', 'gunluk', 'brut', 'gv', 'damga', 'net', 'kumulatifSonra'];
  const sn = (x) => (Number.isNaN(x) || (Number.isFinite(x) && Math.abs(x) <= 1e15) ? x : -1e6), snK = (x) => (Number.isFinite(x) && Math.abs(x) <= 1e15 ? x : -1e6);
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #ihbar-hata-js).
  // Formülden (yönetici) gelen alan adıyla güvenli erişim: namedItem (prototip/özellik adı dönmez), yalnız tek öğe
  const alanEl = (n) => { const x = typeof n === 'string' && n ? f.elements.namedItem(n) : null; return x && typeof x.setAttribute === 'function' ? x : null; };
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('ihbar-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['ihbar-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const calc = () => {
    const brutU = C.num(f.brut.value), ekler = C.num(f.ekler.value) ?? 0, kum = C.num(f.kum.value) ?? 0, hv = f.hafta.value.trim();
    // Hata gösterildiğinde önceki sonuç ekranda kalmaz.
    const clear = () => { root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; }); const nb0 = root.querySelector('[data-o-not]'); nb0.hidden = true; nb0.textContent = ''; };
    const fail = (m, x) => { clear(); err.textContent = m; err.hidden = false; inv(x); };
    err.hidden = true; if (ssr) ssr.hidden = true; valid();
    if (brutU === null) return clear();
    const g = D(f.giris.value), c = D(f.cikis.value);
    if (!g || !c) return fail('Giriş ve çıkış tarihlerini seçin.', [!g && f.giris, !c && f.cikis].filter(Boolean));
    const bad = (x) => !Number.isFinite(x) || x < 0;
    if ([brutU, ekler, kum].some(bad)) return fail('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 40.000,00).', [bad(brutU) && f.brut, bad(ekler) && f.ekler, bad(kum) && f.kum].filter(Boolean));
    if (!(brutU > 0) || brutU > 1e9) return fail('Aylık brüt ücreti girin (0\'dan büyük olmalı).', f.brut);
    let elle = null;
    if (hv !== '') { if (!/^\d{1,2}$/.test(hv) || +hv < 1 || +hv > 52) return fail('Bildirim süresi 1 ile 52 hafta arasında olmalıdır.', f.hafta); elle = +hv; }
    let R = null;
    const s = c < g ? null : sure(g, c);
    if (FR) {
      try {
        R = FR.hesapla({ giris: f.giris.value, cikis: f.cikis.value, hizmet_ay: s ? s.aylar : 0, kalan_gun: s ? s.gun : 0, brut_ucret: snK(brutU),
          ekler: sn(ekler), kumulatif_matrah: sn(kum), hafta_elle_var: elle === null ? 0 : 1, hafta_elle: elle === null ? 0 : elle }, C.params);
      } catch (x) {
        const m = x.message;
        if (x.alan) return fail(m, String(x.alan).split(',').map(alanEl).filter(Boolean)); // formül "alan" anahtarı
        return fail(m, m.startsWith('Çıkış tarihi') ? [f.giris, f.cikis] : m.startsWith('Aylık brüt') ? f.brut : m.startsWith('Düzenli ek') ? f.ekler
          : m.startsWith('Kümülatif') ? f.kum : m.startsWith('Bildirim süresi') ? f.hafta : []);
      }
      if (R && !ALAN.every((k) => typeof R[k] === 'number')) R = null;
    }
    if (!R) {
      if (c < g) return fail('Çıkış tarihi giriş tarihinden önce olamaz.', [f.giris, f.cikis]);
      const yasal = yasalHafta(s), hafta = elle !== null ? Math.max(yasal, elle) : yasal, gun = hafta * 7;
      const giy = brutU + ekler, brut = C.round2(giy / 30 * gun);
      const gv = C.round2(C.incomeTaxCumulative(kum, brut, 'ucret')), damga = C.round2(C.stampOnWage(brut));
      R = { hafta, yasalHafta: yasal, gun, giydirilmis: C.round2(giy), gunluk: C.round2(giy / 30), brut, gv, damga, net: C.round2(brut - gv - damga) };
    }
    out('sure', s.yil + ' yıl ' + s.ay + ' ay ' + s.gun + ' gün'); out('hafta', R.hafta + ' hafta (' + R.gun + ' gün)');
    out('giydirilmis', T(R.giydirilmis)); out('gunluk', T(R.gunluk)); out('brut', T(R.brut));
    out('gv', '−' + T(R.gv)); out('damga', '−' + T(R.damga)); out('net', T(R.net)); out('net2', T(R.net));
    const nb = root.querySelector('[data-o-not]'); nb.hidden = R.hafta === R.yasalHafta;
    nb.textContent = 'Yasal bildirim süresi ' + R.yasalHafta + ' hafta; sözleşmedeki ' + R.hafta + ' haftalık süre uygulandı.';
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => {
    if (e.submitter && e.submitter.hasAttribute('data-tum-haklar')) return; // işten çıkış aracına GET ile gider
    e.preventDefault(); calc();
  });
  if (f.brut.value) calc();
});
