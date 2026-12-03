/* iban aracı istemci hesabı — app/tools/iban/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // IbanCheck.php ile birebir aynı kurallar (app/tools/iban/IbanCheck.php).
  const root = document.querySelector('[data-iban]'); if (!root) return;
  let D = { banks: {}, bics: {}, lengths: {} };
  try { D = JSON.parse(document.getElementById('iban-data').textContent); } catch (_) { /* yok say */ }
  const f = root.querySelector('form'), inp = f.iban;
  const $ = (s) => root.querySelector(s);
  // Yalnızca ASCII harfler büyütülür (PHP strtoupper ile aynı); 'ı', 'i̇', 'ß' gibi karakterler korunur ve karakter hatası verir.
  const normalize = (v) => { const s = String(v).replace(/[ \t\n\r\f\x0B\u00A0\u202F\-]+/g, '').replace(/[a-z]/g, (c) => c.toUpperCase()); return s.startsWith('IBAN') ? s.slice(4) : s; };
  const format = (s) => (s.match(/.{1,4}/g) || []).join(' ');
  const numeric = (s) => (s.slice(4) + s.slice(0, 4)).split('').map((c) => (/[A-Z]/.test(c) ? String(c.charCodeAt(0) - 55) : c)).join('');
  const mod97 = (d) => { let r = 0; for (let i = 0; i < d.length; i++) r = (r * 10 + +d[i]) % 97; return r; };
  const check = (raw) => {
    const n = normalize(String(raw).trim());
    const o = { iban: n, bicimli: format(n), gecerli: false, mesaj: '', uyari: null, ulke: null, uzunluk: n.length, beklenenUzunluk: null, kalan: null, bankaKodu: null, banka: null, rezerv: null, hesapNo: null, bic: null, bic11: null };
    if (n === '') { o.mesaj = 'IBAN girin.'; return o; }
    if (!/^[A-Z0-9]+$/.test(n)) { o.mesaj = 'IBAN yalnızca harf ve rakamlardan oluşur; Türkçe karakter veya noktalama içeremez.'; return o; }
    if (!/^[A-Z]{2}\d{2}/.test(n)) { o.mesaj = 'IBAN iki harfli ülke kodu ve iki haneli kontrol numarasıyla başlamalı (ör. TR12).'; return o; }
    const ulke = n.slice(0, 2); o.ulke = ulke;
    const bek = D.lengths[ulke] ?? null; o.beklenenUzunluk = bek;
    if (bek === null) { o.mesaj = ulke + ' ülke kodu, aracın kullandığı SWIFT IBAN ülke listesinde yok. Ülke kodunu kontrol edin.'; return o; }
    if (n.length !== bek) { o.mesaj = (ulke === 'TR' ? 'IBAN' : ulke + " IBAN'ı") + ' ' + bek + ' karakter olmalı. Girdiğiniz değer ' + n.length + ' karakter.'; return o; }
    if (ulke === 'TR' && !/^TR\d{24}$/.test(n)) { o.mesaj = "TR IBAN'ında ülke kodundan sonra yalnızca rakam bulunur."; return o; }
    o.kalan = mod97(numeric(n)); o.gecerli = o.kalan === 1;
    if (ulke === 'TR') {
      o.bankaKodu = n.slice(4, 9); o.banka = D.banks[o.bankaKodu] ?? null; o.rezerv = n[9]; o.hesapNo = n.slice(10);
      const bic = (D.bics || {})[o.bankaKodu]; // IbanCheck::check ile aynı: yalnız geçerli TR IBAN'ında ve listede varsa
      if (o.gecerli && typeof bic === 'string') { o.bic = bic; o.bic11 = bic + 'XXX'; }
      if (o.rezerv !== '0') o.uyari = "TR IBAN'ında 10. karakter (rezerv alanı) normalde 0'dır; burada " + o.rezerv + ' yazılmış.';
    }
    o.mesaj = o.gecerli ? 'IBAN kontrol basamakları doğru.' : 'Kontrol basamakları tutmuyor (mod 97 sonucu ' + o.kalan + ", 1 olmalı). IBAN'da yazım hatası olabilir.";
    return o;
  };
  const iconHtml = (name) => { const u = root.querySelector('svg use'); const base = u ? u.getAttribute('href').split('#')[0] : ''; return '<svg class="ico" aria-hidden="true" focusable="false"><use href="' + base + '#' + name + '"></use></svg>'; };
  const out = (k, v) => { const el = $('[data-out="' + k + '"]'); if (el) el.textContent = v; };
  let last = null;
  const run = () => {
    const durum = $('[data-out="durum"]'), uy = $('[data-out="uyari"]');
    if (!inp.value.trim()) {
      durum.className = 'iban-durum'; durum.textContent = '—'; out('mesaj', "IBAN'ı yazdığınızda sonuç burada görünür."); uy.hidden = true;
      ['bicimli', 'ulke', 'uzunluk', 'bankaKodu', 'banka', 'hesapNo', 'kalan', 'bic'].forEach((k) => out(k, '—')); inp.removeAttribute('aria-invalid'); last = null; return;
    }
    const o = check(inp.value); last = o;
    durum.className = 'iban-durum ' + (o.gecerli ? 'iban-ok' : 'iban-err');
    durum.innerHTML = iconHtml(o.gecerli ? 'check' : 'alert'); durum.append(o.gecerli ? 'Geçerli IBAN' : 'Geçersiz');
    out('mesaj', o.mesaj);
    uy.hidden = !o.uyari; uy.textContent = o.uyari || '';
    if (o.gecerli) inp.removeAttribute('aria-invalid'); else inp.setAttribute('aria-invalid', 'true');
    out('bicimli', o.iban !== '' ? o.bicimli : '—'); out('ulke', o.ulke ?? '—');
    out('uzunluk', o.uzunluk + (o.beklenenUzunluk ? ' / ' + o.beklenenUzunluk + ' karakter' : ' karakter'));
    out('bankaKodu', o.bankaKodu ?? '—'); out('banka', o.bankaKodu !== null ? (o.banka ?? 'Listede yok') : '—');
    out('hesapNo', o.hesapNo ?? '—'); out('kalan', o.kalan !== null ? String(o.kalan) : '—');
    out('bic', o.bic !== null ? o.bic + ' / ' + o.bic11 : (o.gecerli && o.bankaKodu !== null ? 'Listemizde yok, bankanızdan öğrenin' : '—'));
  };
  inp.addEventListener('input', run);
  f.addEventListener('submit', (e) => { e.preventDefault(); run(); });
  const cb = $('[data-copy-iban]');
  cb.addEventListener('click', async () => {
    const o = last || check(inp.value); if (!o.iban) return;
    try { await navigator.clipboard.writeText(o.bicimli); cb.textContent = 'Kopyalandı'; setTimeout(() => { cb.textContent = "IBAN'ı kopyala"; }, 1500); } catch (_) { /* yok say */ }
  });
  if (inp.value.trim()) run();
});
