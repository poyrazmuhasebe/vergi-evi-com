/* kidem aracı istemci hesabı — app/tools/kidem/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/kidem/Calculator.php ve app/tools/ihbar/Calculator.php ile birebir aynı hesap.
  const C = window.Calc; const root = document.querySelector('[data-kidem]'); if (!root || !C) return;
  let NED = {}; try { NED = JSON.parse(document.getElementById('kidem-nedenler').textContent); } catch (_) { NED = {}; }
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), ssr = root.querySelector('[data-err-ssr]');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const T = (n) => C.tl(n) + '\u00a0TL', M = (n) => '−' + T(n);
  const D = (iso) => { if (!/^\d{4}-\d{2}-\d{2}$/.test(iso)) return null; const [y, m, g] = iso.split('-').map(Number); const d = new Date(Date.UTC(y, m - 1, g)); return d.getUTCDate() === g ? d : null; };
  const addMonths = (d, n) => { const y = d.getUTCFullYear(), m = d.getUTCMonth() + n; const last = new Date(Date.UTC(y, m + 1, 0)).getUTCDate(); return new Date(Date.UTC(y, m, Math.min(d.getUTCDate(), last))); };
  const sure = (g, c) => {
    const son = new Date(c.getTime() + 864e5);
    let k = (son.getUTCFullYear() - g.getUTCFullYear()) * 12 + son.getUTCMonth() - g.getUTCMonth();
    while (k > 0 && addMonths(g, k) > son) k--;
    return { yil: Math.floor(k / 12), ay: k % 12, gun: Math.round((son - addMonths(g, k)) / 864e5), aylar: k };
  };
  // Calculator::primGunu: çıkış ayının varsayılan prim günü (ayın günü, en çok 30; ay sonunda 30; giriş aynı aydaysa giriş gününden itibaren)
  const primGunu = (g, c) => {
    const j = c.getUTCDate(), son = new Date(Date.UTC(c.getUTCFullYear(), c.getUTCMonth() + 1, 0)).getUTCDate();
    const ayni = c >= g && g.getUTCFullYear() === c.getUTCFullYear() && g.getUTCMonth() === c.getUTCMonth();
    return j === son && (!ayni || g.getUTCDate() === 1) ? 30 : Math.min(30, j - (ayni ? g.getUTCDate() - 1 : 0));
  };
  const yasalHafta = (s) => s.aylar < 6 ? 2 : s.aylar < 18 ? 4 : (s.aylar < 36 || (s.aylar === 36 && s.gun === 0)) ? 6 : 8;
  const vergi = (brut, matrah, kum) => ({ gv: C.round2(C.incomeTaxCumulative(kum, Math.max(0, matrah), 'ucret')), damga: C.round2(C.stampOnWage(brut)) });
  // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki yedek hesap çalışır.
  const FR = window.Formul ? window.Formul.arac('kidem') : null;
  const ALAN = ['hak', 'yilSarti', 'nedenHak', 'giydirilmis', 'tavan', 'tavanUygulandi', 'esas', 'carpan', 'kidemBrut', 'kidemDamga', 'kidemNet', 'ihbarHak',
    'ihbarHafta', 'ihbarBrut', 'ihbarGv', 'ihbarDamga', 'ihbarNet', 'izinBrut', 'sgkTavan', 'sgkGun', 'sgkSinir', 'izinSgkMatrah', 'izinSgkTavanUygulandi', 'izinSgk', 'izinMatrah',
    'izinGv', 'izinDamga', 'izinNet', 'toplamBrut', 'toplamNet'];
  const HATA_ALAN = { 'Aylık brüt': 'brut', 'Düzenli ek': 'ekler', 'Geçerli bir çıkış nedeni': 'neden', 'Kullanılmamış izin': 'izin', 'Kümülatif': 'kum',
    'Kıdem tavanı': 'tavan', 'Çıkış ayının SGK': 'sgkAy', 'Çıkış ayının prim': 'sgkGun' };
  const sn = (x) => (Number.isNaN(x) || (Number.isFinite(x) && Math.abs(x) <= 1e15) ? x : -1e6), snK = (x) => (Number.isFinite(x) && Math.abs(x) <= 1e15 ? x : -1e6);
  const msgBox = root.querySelector('[data-o-msg]'), ekWrap = root.querySelector('[data-ek-wrap]');
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #kidem-hata-js).
  // Formülden (yönetici) gelen alan adıyla güvenli erişim: namedItem (prototip/özellik adı dönmez), yalnız tek öğe
  const alanEl = (n) => { const x = typeof n === 'string' && n ? f.elements.namedItem(n) : null; return x && typeof x.setAttribute === 'function' ? x : null; };
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('kidem-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['kidem-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  // Sonucu ekrana yazar (formül ya da yedek hesap; R alanları Calculator ile aynı adlarla).
  const goster = (s, R, v, ek) => {
    out('sure', s.yil + ' yıl ' + s.ay + ' ay ' + s.gun + ' gün'); out('giydirilmis', T(R.giydirilmis)); out('tavan', T(R.tavan));
    out('esas', T(R.esas)); out('kidemBrut', T(R.kidemBrut)); out('kidemDamga', M(R.kidemDamga)); out('kidemNet', T(R.kidemNet));
    if (ek) {
      out('ihbarHafta', R.ihbarHafta + ' hafta'); out('ihbarBrut', T(R.ihbarBrut)); out('ihbarGv', M(R.ihbarGv)); out('ihbarDamga', M(R.ihbarDamga)); out('ihbarNet', T(R.ihbarNet));
      out('izinBrut', T(R.izinBrut)); out('izinSgk', M(R.izinSgk)); out('izinGv', M(R.izinGv)); out('izinDamga', M(R.izinDamga)); out('izinNet', T(R.izinNet));
      out('toplamBrut', T(R.toplamBrut)); out('toplamNet', T(R.toplamNet));
    }
    ekWrap.hidden = !ek;
    out('baslik', ek ? 'Toplam net ödeme' : 'Net kıdem tazminatı'); out('anaNet', T(ek ? R.toplamNet : R.kidemNet));
    const msgs = [];
    if (!R.nedenHak) msgs.push('Seçilen çıkış nedeninde kıdem tazminatı hakkı doğmaz.');
    else if (!R.yilSarti) msgs.push('Kıdem tazminatı için aynı işverende en az 1 yıl çalışma gerekir; hizmet süresi 1 yılın altında.');
    if (R.hak && R.tavanUygulandi) msgs.push('Giydirilmiş ücret kıdem tavanını aşıyor; hesapta tavan (' + C.tl(R.tavan) + '\u00a0TL) kullanıldı.');
    const yil = String(C.params.parametre_yili);
    const cikisYil = +f.cikis.value.slice(0, 4);
    // Calculator::ilkTavanKaydi ile aynı: tablonun 1900 sonrası ilk satırı, en geç temel yılın 1 Ocak'ı
    const kt = C.params._kidemTavan || [], temel = yil + '-01-01', ilkTavan = kt[1] && kt[1][0] < temel ? kt[1][0] : temel;
    if (v.tavan === null && f.cikis.value < ilkTavan) msgs.push('Çıkış tarihi kayıtlı ilk kıdem tavanından (' + ilkTavan.slice(8, 10) + '.' + ilkTavan.slice(5, 7) + '.' + ilkTavan.slice(0, 4) + ') önce; o tarihte geçerli kıdem tavanını gelişmiş ayarlardan girin.');
    if (v.tavan === null && cikisYil > +yil) msgs.push('Çıkış tarihi ' + yil + ' parametre yılından sonra; hesapta ' + yil + ' tavanı kullanıldı. O tarihte geçerli kıdem tavanını gelişmiş ayarlardan girin.');
    if (ek && !R.ihbarHak) msgs.push('Seçilen çıkış nedeninde işçiye ihbar tazminatı ödenmez; yalnızca izin ücreti hesaplandı.');
    // Calculator::sgkSinirMesaji ile aynı metin
    if (ek && R.izinSgkTavanUygulandi) msgs.push('İzin ücretinin SGK matrahı çıkış ayının prim günü sınırıyla (' + Math.trunc(R.sgkGun) + ' gün × günlük üst sınır = ' + C.tl(R.sgkSinir) + '\u00a0TL; ayın diğer SGK matrahı düşülür) sınırlandı; SGK kesintisi ' + C.tl(R.izinSgkMatrah) + '\u00a0TL üzerinden hesaplandı.');
    msgBox.replaceChildren(...msgs.map((m) => { const p = document.createElement('p'); p.className = 'mb-0'; p.textContent = m; return p; }));
    msgBox.hidden = msgs.length === 0;
  };
  const calc = () => {
    const v = {}; for (const k of ['brut', 'ekler', 'izin', 'kum', 'tavan', 'sgkAy', 'sgkGun']) v[k] = C.num(f[k].value);
    // Hata gösterildiğinde önceki sonuç ekranda kalmaz.
    const clear = () => { root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; }); out('baslik', 'Net kıdem tazminatı'); msgBox.hidden = true; msgBox.replaceChildren(); ekWrap.hidden = true; };
    const fail = (m, x) => { clear(); err.textContent = m; err.hidden = false; inv(x); };
    err.hidden = true; if (ssr) ssr.hidden = true; valid();
    if (v.brut === null) return clear();
    // Sayı biçimi tarihlerden önce (tool.php ile aynı sıra): "abc" gibi brüt girişi Türkçe biçim hatası gösterir.
    const bozuk = Object.keys(v).filter((k) => v[k] !== null && (!Number.isFinite(v[k]) || v[k] < 0));
    if (bozuk.length) return fail('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).', bozuk.map((k) => f[k]));
    const g = D(f.giris.value), c = D(f.cikis.value);
    if (!g || !c) return fail('Giriş ve çıkış tarihlerini seçin.', [!g && f.giris, !c && f.cikis].filter(Boolean));
    const brut = v.brut, ekler = v.ekler ?? 0, izin = v.izin ?? 0, kum = v.kum ?? 0, neden = f.neden.value, ek = f.ek.checked;
    // Tavan, seçili dönemden bağımsız olarak çıkış yılının yayındaki değerleriyle (Tax::severanceCeiling ile aynı kural)
    const cikisTavani = () => {
      const cp = (C.params._donemler && C.params._donemler[f.cikis.value.slice(0, 4)]) || C.params, cf = (k) => parseFloat(String(cp[k] ?? '0').replace(',', '.'));
      const cy = f.cikis.value.slice(0, 4), bas = String(cp.kidem_tavani_2_baslangic);
      // Tax::severanceCeiling ile aynı: Temmuz tavanı, başlangıcı çıkış yılındaysa ya da çıkış yılı için Ocak tavanı yayında değilse
      const ikinci = f.cikis.value >= bas && (bas.slice(0, 4) === cy || !(cp._donem == cy && (cp._kayitli || []).includes('kidem_tavani_1')));
      // Önce ortak tablo (Calc.severanceCeiling = Tax::severanceCeiling, geçmiş yıllar dahil); tablo yoksa yukarıdaki kural.
      const ortak = C.severanceCeiling ? C.severanceCeiling(f.cikis.value) : null;
      return ortak ?? (ikinci ? cf('kidem_tavani_2') : cf('kidem_tavani_1'));
    };
    let R = null;
    const s = c < g ? null : sure(g, c);
    const sgkGun = v.sgkGun ?? primGunu(g, c); // boşsa çıkış tarihinden (tool.php → Calculator::primGunu)
    if (FR) {
      const sgk0 = v.sgkAy ?? 0;
      try {
        R = FR.hesapla({ giris: f.giris.value, cikis: f.cikis.value, hizmet_ay: s ? s.aylar : 0, kalan_gun: s ? s.gun : 0, brut_ucret: snK(brut), ekler: sn(ekler),
          neden, ek_kalemler: ek ? 1 : 0, izin_gun: sn(izin), kumulatif_matrah: sn(kum), tavan_elle_var: v.tavan === null ? 0 : 1, tavan_elle: v.tavan === null ? 0 : snK(v.tavan),
          cikis_tavani: v.tavan === null ? cikisTavani() : 0, sgk_ay_matrahi: sn(sgk0), sgk_gun: snK(sgkGun) }, C.params);
      } catch (x) {
        const m = x.message, k = Object.keys(HATA_ALAN).find((p) => m.startsWith(p));
        if (x.alan) return fail(m, String(x.alan).split(',').map(alanEl).filter(Boolean)); // formül "alan" anahtarı
        return fail(m, m.startsWith('Çıkış tarihi') ? [f.giris, f.cikis] : (k ? f[HATA_ALAN[k]] : []));
      }
      if (R && !ALAN.every((k) => typeof R[k] === 'number')) R = null;
    }
    if (R) return goster(s, R, v, ek);
    if (!(brut > 0) || brut > 1e9) return fail('Aylık brüt ücreti girin (0\'dan büyük olmalı).', f.brut);
    if (ekler > 1e9) return fail('Düzenli ek ödemeler 0 veya pozitif olmalıdır.', f.ekler);
    if (!NED[neden]) return fail('Geçerli bir çıkış nedeni seçin.', f.neden);
    if (izin > 365) return fail('Kullanılmamış izin günü 0 ile 365 arasında olmalıdır.', f.izin);
    if (kum > 1e11) return fail('Kümülatif gelir vergisi matrahı 0 veya pozitif olmalıdır.', f.kum);
    if (v.tavan !== null && (!(v.tavan > 0) || v.tavan > 1e9)) return fail('Kıdem tavanı 0\'dan büyük olmalıdır.', f.tavan);
    const sgkAy = v.sgkAy ?? 0;
    if (sgkAy > 1e9) return fail('Çıkış ayının SGK matrahı 0 veya pozitif olmalıdır.', f.sgkAy);
    if (!(sgkGun >= 0 && sgkGun <= 30) || Math.floor(sgkGun) !== sgkGun) return fail('Çıkış ayının prim günü 0 ile 30 arasında tam sayı olmalıdır.', f.sgkGun);
    if (c < g) return fail('Çıkış tarihi giriş tarihinden önce olamaz.', [f.giris, f.cikis]);
    const [, kidemHak, ihbarHak] = NED[neden], yilSarti = s.aylar >= 12, hak = kidemHak && yilSarti;
    const giy = brut + ekler, tavan = v.tavan !== null ? v.tavan : cikisTavani();
    const esas = Math.min(giy, tavan), carpan = s.yil + s.ay / 12 + s.gun / 365;
    const kBrut = hak ? C.round2(esas * carpan) : 0, kDamga = C.round2(C.stampOnWage(kBrut)), kNet = C.round2(kBrut - kDamga);
    const Y = { hak: hak ? 1 : 0, yilSarti: yilSarti ? 1 : 0, nedenHak: kidemHak ? 1 : 0, ihbarHak: ihbarHak ? 1 : 0, giydirilmis: C.round2(giy), tavan,
      tavanUygulandi: giy > tavan ? 1 : 0, esas: C.round2(esas), carpan, kidemBrut: kBrut, kidemDamga: kDamga, kidemNet: kNet, toplamBrut: kBrut, toplamNet: kNet };
    if (ek) {
      const hafta = yasalHafta(s), iBrut = ihbarHak ? C.round2(giy / 30 * hafta * 7) : 0, iv = vergi(iBrut, iBrut, kum), iNet = C.round2(iBrut - iv.gv - iv.damga);
      const zBrut = C.round2(brut / 30 * izin), sgkTavan = C.f('asgari_ucret_brut') * C.f('sgk_tavan_katsayi');
      const sgkSinir = C.round2(sgkTavan / 30 * sgkGun); // 5510 md. 82: prim günü × günlük üst sınır
      const zMatSgk = C.round2(Math.min(zBrut, Math.max(0, sgkSinir - sgkAy)));
      const zSgk = C.round2(zMatSgk * (C.f('sgk_isci_orani') + C.f('issizlik_isci_orani')) / 100);
      const zMat = C.round2(zBrut - zSgk), zv = vergi(zBrut, zMat, kum + iBrut), zNet = C.round2(zBrut - zSgk - zv.gv - zv.damga);
      Object.assign(Y, { ihbarHafta: hafta, ihbarBrut: iBrut, ihbarGv: iv.gv, ihbarDamga: iv.damga, ihbarNet: iNet, izinBrut: zBrut, sgkTavan: C.round2(sgkTavan), sgkGun, sgkSinir,
        izinSgkMatrah: zMatSgk, izinSgkTavanUygulandi: zMatSgk < zBrut ? 1 : 0, izinSgk: zSgk, izinGv: zv.gv, izinDamga: zv.damga, izinNet: zNet,
        toplamBrut: C.round2(kBrut + iBrut + zBrut), toplamNet: C.round2(kNet + iNet + zNet) });
    }
    goster(s, Y, v, ek);
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => {
    if (e.submitter && e.submitter.hasAttribute('data-tum-haklar')) return; // işten çıkış aracına GET ile gider
    e.preventDefault(); calc();
  });
  if (f.brut.value) calc();
});
