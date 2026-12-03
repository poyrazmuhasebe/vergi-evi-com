/* yapilandirma aracı istemci hesabı — app/tools/yapilandirma/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="yapilandirma-js"> bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const J = JSON.parse(document.getElementById('yapilandirma-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // Calculator.php ve tool.php ile birebir aynı hesap ve senaryo kuralı (app/tools/yapilandirma/).
  const root = document.querySelector('[data-yap]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]'), body = root.querySelector('[data-sec]');
  const S = JSON.parse(document.getElementById('yap-senaryolar').textContent || '{}'), SATIR = J.SATIR;
  const ikiRow = root.querySelector('[data-iki-row]'), ikiNote = root.querySelector('[data-iki-note]'), note = root.querySelector('[data-sen-note]');
  const r2 = (n) => Math.round((n + Number.EPSILON) * 100) / 100;
  const tr2 = (v) => String(v).replace('.', ',');
  const fark = (v) => v >= 0 ? C.tl(v) + '\u00a0TL daha az' : C.tl(-v) + '\u00a0TL daha fazla';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const FMT = 'Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 125.000,50).';
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla (Calculator::hesapla + tool.php sırası);
  // yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('yapilandirma') : null;
  const OZET = ['mevcut', 'guncelleme', 'yapilandirilmis', 'pesinIndirim', 'pesin', 'pesinFark', 'iki', 'ikiFark'];
  // Hazır senaryo seçilince alanlar senaryo değerleriyle doldurulur (tool.php ile aynı).
  const fill = () => {
    const s = S[f.senaryo.value];
    if (!s) { note.textContent = 'Kendi girdiğiniz oran ve katsayılar kullanılıyor.'; return; }
    f.pesin.value = tr2(s.pesin); f.baz.value = s.baz;
    for (let i = 1; i <= SATIR; i++) { const t = s.taksit[i - 1]; f['t' + i].value = t ? String(t[0]) : ''; f['k' + i].value = t ? tr2(t[1]) : ''; }
    note.textContent = s.ad + ': taksitler ' + s.aralik + ' ödenir; peşin ödemede indirim oranı %' + tr2(s.pesin) + '.';
  };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #yapilandirma-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('yapilandirma-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['yapilandirma-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const calc = () => {
    // Hata gösterildiğinde eski sonuç ekranda kalmaz.
    const reset = () => { root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; }); body.replaceChildren(); ikiRow.hidden = true; ikiNote.hidden = true; };
    const fail = (m) => { reset(); err.textContent = m; err.hidden = false; };
    const failAt = (m, x) => { fail(m); inv(x); }; // hatalı alanı da işaretler
    err.hidden = true; root.querySelectorAll('[data-ssr-err]').forEach((el) => { el.hidden = true; }); valid();
    const v = (name) => { const s = f[name].value.trim(); const x = C.num(s === '' ? '0' : s); return x; };
    if (f.asil.value.trim() === '') return reset();
    const s = S[f.senaryo.value], ikiOran = s ? s.iki : 0;
    const asil = v('asil'), fer = v('fer'), go = v('guncelleme'), po = v('pesin'), baz = f.baz.value;
    // Biçim hatası: sayı olmayan tüm alanlar (ana alanlar ve dolu satırların katsayıları) işaretlenir; görünümdeki $hataAlan ile aynı.
    const fmtAlan = () => ['asil', 'fer', 'guncelleme', 'pesin'].filter((k) => Number.isNaN(v(k)))
      .concat(Array.from({ length: SATIR }, (_, j) => 'k' + (j + 1)).filter((k) => { const s = f[k].value.trim(); return s !== '' && Number.isNaN(C.num(s)); })).map((k) => f[k]);
    // Sonuç gösterimi (formül ve yedek hesap ortak): V tutarları yuvarlanmış, satırlar [n, katsayı, toplam, taksit, fark].
    const goster = (V, satirlar) => {
      out('pesin', C.tl(V.pesin) + '\u00a0TL'); out('mevcut', C.tl(V.mevcut) + '\u00a0TL'); out('guncelleme', C.tl(V.guncelleme) + '\u00a0TL');
      out('yapilandirilmis', C.tl(V.yapilandirilmis) + '\u00a0TL'); out('pesinIndirim', C.tl(V.pesinIndirim) + '\u00a0TL'); out('pesinFark', fark(V.pesinFark));
      if (ikiOran > 0) { out('iki', C.tl(V.iki) + '\u00a0TL (' + fark(V.ikiFark) + ')'); ikiRow.hidden = false; ikiNote.hidden = false; } else { ikiRow.hidden = true; ikiNote.hidden = true; }
      body.replaceChildren(...satirlar.map(([n, k, toplam, taksit, frk]) => {
        const tr = document.createElement('tr');
        tr.append(C.td(n), C.td(tr2(k), 'r'), C.td(C.tl(toplam), 'r'), C.td(C.tl(taksit), 'r'), C.td(fark(frk), 'r'));
        return tr;
      }));
    };
    if (FR && Number.isFinite(ikiOran)) {
      // tool.php sırası: önce taksit satırları (birlikte girilmeli, katsayı biçimi), sonra ana alanların biçimi, sonra formülün doğrulamaları.
      const sec = [], satirNo = [];
      for (let i = 1; i <= SATIR; i++) {
        const t = f['t' + i].value.trim(), k = f['k' + i].value.trim();
        if (t === '' && k === '') continue;
        if (!/^\d{1,3}$/.test(t) || k === '') return failAt(i + '. taksit seçeneği için taksit sayısını ve katsayıyı birlikte girin.', [!/^\d{1,3}$/.test(t) && f['t' + i], k === '' && f['k' + i]].filter(Boolean));
        const kk = C.num(k); if (Number.isNaN(kk)) return failAt(FMT, fmtAlan());
        sec.push([parseInt(t, 10), kk]); satirNo.push(i);
      }
      if ([asil, fer, go, po].some(Number.isNaN)) return failAt(FMT, fmtAlan());
      const sn = (x) => (Number.isFinite(x) ? x : -1);
      const girdi = { asil_borc: sn(asil), gecikme_tutari: sn(fer), guncelleme_orani: sn(go), pesin_orani: sn(po), pesin_baz: baz, iki_taksit_orani: ikiOran, secenek_sayisi: sec.length };
      for (let i = 1; i <= SATIR; i++) { const x = sec[i - 1] || [0, 0]; girdi['taksit_sayisi_' + i] = sn(x[0]); girdi['katsayi_' + i] = sn(x[1]); }
      let R;
      try { R = FR.hesapla(girdi); } catch (e) {
        // Hatalı alan: ana alan ya da kuralı sağlamayan ilk taksit satırı
        const ana = { "Asıl borç tutarını girin (0'dan büyük olmalı).": 'asil', 'Mevcut gecikme zammı / faizi tutarı 0 veya daha büyük olmalıdır.': 'fer',
          'Yİ-ÜFE güncelleme oranı 0 ile 1000 arasında olmalıdır.': 'guncelleme', 'Peşin indirim oranı 0 ile 100 arasında olmalıdır.': 'pesin' }[e.message];
        const j = e.message.startsWith('Taksit sayısı') ? sec.findIndex(([n]) => !(n >= 2 && n <= 120)) : (e.message.startsWith('Taksit katsayısı') ? sec.findIndex(([, k]) => !(k >= 1 && k <= 10)) : -1);
        return failAt(e.message, ana ? f[ana] : (j >= 0 ? f[(e.message.startsWith('Taksit sayısı') ? 't' : 'k') + satirNo[j]] : null));
      }
      const anahtar = OZET.concat(...sec.map((_, j) => ['toplam_' + (j + 1), 'taksit_' + (j + 1), 'fark_' + (j + 1)]));
      if (R && anahtar.every((k) => typeof R[k] === 'number')) return goster(R, sec.map(([n, k], j) => [n, k, R['toplam_' + (j + 1)], R['taksit_' + (j + 1)], R['fark_' + (j + 1)]]));
    }
    if ([asil, fer, go, po].some(Number.isNaN)) return failAt(FMT, fmtAlan());
    if (!(asil > 0 && asil <= 1e13)) return failAt('Asıl borç tutarını girin (0\'dan büyük olmalı).', f.asil);
    if (!(fer >= 0 && fer <= 1e13)) return failAt('Mevcut gecikme zammı / faizi tutarı 0 veya daha büyük olmalıdır.', f.fer);
    if (!(go >= 0 && go <= 1000)) return failAt('Yİ-ÜFE güncelleme oranı 0 ile 1000 arasında olmalıdır.', f.guncelleme);
    if (!(po >= 0 && po <= 100)) return failAt('Peşin indirim oranı 0 ile 100 arasında olmalıdır.', f.pesin);
    const sec = [];
    for (let i = 1; i <= SATIR; i++) {
      const t = f['t' + i].value.trim(), k = f['k' + i].value.trim();
      if (t === '' && k === '') continue;
      if (!/^\d{1,3}$/.test(t) || k === '') return failAt(i + '. taksit seçeneği için taksit sayısını ve katsayıyı birlikte girin.', [!/^\d{1,3}$/.test(t) && f['t' + i], k === '' && f['k' + i]].filter(Boolean));
      const kk = C.num(k); if (Number.isNaN(kk)) return failAt(FMT, fmtAlan());
      const n = parseInt(t, 10);
      if (n < 2 || n > 120) return failAt('Taksit sayısı 2 ile 120 arasında olmalıdır.', f['t' + i]);
      if (!(kk >= 1 && kk <= 10)) return failAt('Taksit katsayısı 1 ile 10 arasında olmalıdır (ör. 1,09).', f['k' + i]);
      sec.push([n, kk]);
    }
    const mevcut = asil + fer, guncelleme = asil * go / 100, yap = asil + guncelleme;
    const indirim = (baz === 'toplam' ? yap : guncelleme) * po / 100, pesin = yap - indirim;
    const iki = ikiOran > 0 ? yap - guncelleme * ikiOran / 100 : 0;
    goster({ mevcut: r2(mevcut), guncelleme: r2(guncelleme), yapilandirilmis: r2(yap), pesinIndirim: r2(indirim), pesin: r2(pesin), pesinFark: r2(mevcut - pesin),
      iki: r2(iki), ikiFark: r2(mevcut - iki) }, sec.map(([n, k]) => { const toplam = yap * k; return [n, k, r2(toplam), r2(toplam / n), r2(mevcut - toplam)]; }));
  };
  // Senaryo değerlerinden biri elle değiştirilirse seçim "Kendi değerlerim"e geçer.
  const toOzel = (e) => { if (e.target.matches('[data-sen]') && f.senaryo.value !== 'ozel') { f.senaryo.value = 'ozel'; fill(); } };
  f.addEventListener('input', (e) => { toOzel(e); calc(); });
  f.addEventListener('change', (e) => { if (e.target === f.senaryo) fill(); else toOzel(e); calc(); });
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.asil.value) calc();
});
