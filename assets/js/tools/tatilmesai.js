/* tatilmesai aracı istemci hesabı — app/tools/tatilmesai/views/index.php (scripts bölümü, calc-kit.js ve maas-bordro.js'den sonra, defer).
   App\Tools\Tatilmesai\TatilMesai::hesapla ve tool.php'deki girdi kurallarıyla birebir aynı. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-tatilmesai]'); if (!root || !window.Calc || !window.Bordro) return;
  const C = window.Calc, B = window.Bordro, r2 = C.round2;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const gunlukSaat = parseFloat(root.dataset.gunlukSaat) || 7.5, buAy = +root.dataset.buAy;
  const boxes = Array.from(f.querySelectorAll('input[name="g[]"]'));
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const T = (n) => C.tl(n) + '\u00a0TL', M = (n) => (n > 0 ? '−' : '') + T(n);
  const G = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 2 });
  const clear = () => root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; });
  const marks = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  const fail = (m, el) => { clear(); err.textContent = m; err.hidden = false; if (el) { el.setAttribute('aria-invalid', 'true'); el.setAttribute('aria-describedby', 'tatilmesai-hata-js'); } };
  // Formül ya da yedek hesabın sonucunu gösterir (TatilMesai::hesapla dizisiyle aynı anahtarlar).
  const goster = (r, ay) => {
    out('gunluk', T(r.gunluk)); out('saatlik', T(r.saatlik));
    out('gunSayisi', G(r.gunSayisi) + ' gün (' + r.tam + ' tam, ' + r.yarim + ' yarım)');
    out('gunEk', T(r.gunEk)); out('saatEk', T(r.saatEk)); out('brut', T(r.brut)); out('brut2', T(r.brut));
    out('sgk', M(r.sgk)); out('issizlik', M(r.issizlik)); out('gv', M(r.gv)); out('damga', M(r.damga));
    out('net', T(r.net)); out('ay', B.AYLAR[ay - 1]); out('kumulatif', T(r.kumulatif));
  };
  const FR = window.Formul ? window.Formul.arac('tatilmesai') : null;
  const SAYI = ['gunluk', 'saatlik', 'tam', 'yarim', 'gunSayisi', 'saat', 'gunEk', 'saatEk', 'brut', 'kumulatif', 'sgk', 'issizlik', 'gv', 'damga', 'net'];
  const ALAN = { brut: f.brut, saat: f.saat, ay: f.ay, kum: f.kum };
  const calc = () => {
    err.hidden = true; marks();
    const ssr = f.querySelector('[data-err-ssr]'); if (ssr) ssr.hidden = true;
    const p = B.params();
    const sec = boxes.filter((b) => b.checked);
    const aylik = C.num(f.brut.value), saat = C.num(f.saat.value) ?? 0, kumIn = C.num(f.kum.value);
    if (aylik === null) { clear(); return; }
    if (Number.isNaN(aylik) || Number.isNaN(saat) || (kumIn !== null && Number.isNaN(kumIn))) return fail('Tutar ve saatleri yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00 ya da 4,5).', Number.isNaN(aylik) ? f.brut : Number.isNaN(saat) ? f.saat : f.kum);
    // Yayındaki formül (Yönetim → Hesaplama formülleri; Formulden::tatilmesai ile aynı girdiler) varsa doğrulama ve hesap onunla; yoksa aşağıdaki yedek hesap.
    if (FR) {
      const fay = f.ay.value ? +f.ay.value : (sec.length ? Math.max(...sec.map((b) => +b.value.slice(5, 7))) : buAy);
      const ftam = sec.filter((b) => parseFloat(b.dataset.deger) >= 1).length;
      let R;
      try {
        R = FR.hesapla(Object.assign({ aylik, tam: ftam, yarim: sec.length - ftam, saat, ay: fay, kum: kumIn === null ? 0 : kumIn, kum_bos: kumIn === null ? 1 : 0,
          gunluk_saat: gunlukSaat }, B.formulParametre(p)), C.params);
      } catch (e) { return fail(e.message, e.alan ? ALAN[e.alan] : null); }
      if (R === null && FR.sunucuda) return; // süre sınırı: hesap sunucuda (form gönderilir)
      if (R && SAYI.every((k) => typeof R[k] === 'number')) return goster(R, fay);
    }
    if (!(aylik > 0)) return fail('Aylık brüt ücreti girin (0\'dan büyük olmalı).', f.brut);
    if (aylik > 1e8) return fail('Aylık brüt ücret en fazla 100.000.000\u00a0TL olabilir.', f.brut);
    if (saat < 0 || saat > 500) return fail('Kısmi çalışma saati 0 ile 500 arasında olmalıdır.', f.saat);
    const ay = f.ay.value ? +f.ay.value : (sec.length ? Math.max(...sec.map((b) => +b.value.slice(5, 7))) : buAy);
    if (kumIn !== null && (kumIn < 0 || kumIn > 1e10)) return fail('Kümülatif matrah 0 ya da pozitif bir tutar olmalıdır.', f.kum);
    const tam = sec.filter((b) => parseFloat(b.dataset.deger) >= 1).length, yarim = sec.length - tam;
    if (tam + yarim === 0 && saat <= 0) return fail('Çalıştığınız tatil gününü seçin ya da kısmi çalışma saatini girin.', f.saat);
    const gunluk = aylik / 30;
    const gunEk = r2(gunluk * (tam + 0.5 * yarim)), saatEk = r2(gunluk / gunlukSaat * saat), brut = r2(gunEk + saatEk);
    const kum = kumIn ?? r2((ay - 1) * B.ay(aylik, 1, 0, p).gvMatrah);
    const once = B.ay(aylik, ay, kum, p), sonra = B.ay(aylik + brut, ay, kum, p);
    const fark = (k) => r2(sonra[k] - once[k]);
    goster({ gunluk: r2(gunluk), saatlik: r2(gunluk / gunlukSaat), tam, yarim, gunSayisi: tam + 0.5 * yarim, gunEk, saatEk, brut, kumulatif: kum,
      sgk: fark('sgk'), issizlik: fark('issizlik'), gv: fark('gv'), damga: fark('damga'), net: fark('net') }, ay);
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.brut.value) calc();
});
