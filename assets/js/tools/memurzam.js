/* memurzam aracı istemci hesabı — app/tools/memurzam/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="memurzam-js"> bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const J = JSON.parse(document.getElementById('memurzam-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // app/tools/memurzam/Calculator.php ile birebir aynı hesap.
  const root = document.querySelector('[data-memurzam]'); if (!root || !window.Calc) return;
  const { num, round2: r, tl } = window.Calc;
  // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki yedek hesap çalışır.
  const FR = window.Formul ? window.Formul.arac('memurzam') : null;
  const ALAN = ['onceki', 'yeniOran', 'fark', 'toplamArtis', 'yeniMaas', 'artisTutari'];
  let V = { tsz: {}, enf: {} }; try { V = JSON.parse(document.getElementById('memurzam-veri').textContent || '{}'); } catch (_) { /* boş */ }
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const pct = (n) => '%' + tl(n);
  const r2 = (x) => Math.round((x + 1e-9) * 100) / 100;
  const onceki = (d) => { const [y, m] = d.split('-'); return m === '01' ? (Number(y) - 1) + '-07' : y + '-01'; };
  const ad = (d) => (d.slice(5) === '01' ? 'Ocak ' : 'Temmuz ') + d.slice(0, 4);
  const keys = ['onceki', 'enf', 'fark', 'yeniOran', 'toplamArtis', 'artisTutari', 'yeniMaas', 'yeniMaas2'];
  const clear = () => { keys.forEach((k) => set(k, '—')); root.querySelector('[data-o-sifir]').hidden = true; };
  let sonVarsayilan = V.enf[f.donem_zam.value] || '';
  // Hatalı alanı işaretle / temizle (sunucudaki $hataMap ile aynı tablo; aria-describedby → #memurzam-hata-js).
  const HM = J.HM;
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('memurzam-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['memurzam-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const mark = (m) => { const k = Object.keys(HM).find((p) => m.startsWith(p)); if (k) HM[k].forEach((n) => inv(f.elements[n])); };
  const calc = () => {
    err.hidden = true; valid();
    const srvErr = f.querySelector('.alert-error:not([data-err])'); if (srvErr) { srvErr.hidden = true; f.removeAttribute('aria-describedby'); }
    const d = f.donem_zam.value, o = onceki(d);
    root.querySelector('[data-yari]').textContent = ad(o) + ' – ' + (o.slice(5) === '01' ? 'Haziran ' : 'Aralık ') + o.slice(0, 4);
    root.querySelector('[data-o-tur]').textContent = f.tur.value === 'brut' ? 'brüt' : 'net';
    const fail = (m) => { err.textContent = m; err.hidden = false; mark(m); clear(); };
    const m = num(f.maas.value), e = num(f.enf.value);
    if (m === null) { clear(); return; }
    if (Number.isNaN(m)) return fail('Maaşı yalnızca rakam ve ondalık için virgülle girin (ör. 60.000,00).', f.maas);
    if (!(m > 0) || m > 1e9) return fail('Mevcut maaşı girin (0\'dan büyük olmalı).', f.maas);
    if (!(d in V.tsz) || !(o in V.tsz)) return fail('Zam dönemi toplu sözleşme takviminde yok; listeden bir dönem seçin.', f.donem_zam);
    if (e === null) { clear(); return; }
    if (Number.isNaN(e)) return fail('Enflasyon oranını yalnızca rakam ve ondalık için virgülle girin (ör. 12,5).', f.enf);
    let R = null;
    if (FR) {
      const ok = /^\d{4}-(01|07)$/.test(d) && (d in V.tsz) && (o in V.tsz);
      const sn = (x) => (Number.isFinite(x) && Math.abs(x) <= 1e15 ? x : -1e6);
      try {
        R = FR.hesapla({ mevcut_maas: sn(m), donem_takvimde: ok ? 1 : 0, enflasyon: sn(e), onceki_donem_orani: ok ? V.tsz[o] : 0, yeni_donem_orani: ok ? V.tsz[d] : 0 }, {});
      } catch (x) { return fail(x.message); }
      if (R && !ALAN.every((k) => typeof R[k] === 'number')) R = null;
    }
    if (!R) {
      if (!(e >= -50 && e <= 200)) return fail('6 aylık enflasyon oranı -50 ile 200 arasında bir yüzde olmalıdır (ör. 12,5).', f.enf);
      const ot = V.tsz[o], yt = V.tsz[d];
      const fark = Math.max(0, r2(((1 + e / 100) / (1 + ot / 100) - 1) * 100));
      const carpan = (1 + fark / 100) * (1 + yt / 100), yeni = r(m * carpan);
      R = { onceki: ot, yeniOran: yt, fark, toplamArtis: r2((carpan - 1) * 100), yeniMaas: yeni, artisTutari: r(yeni - m) };
    }
    set('onceki', pct(R.onceki)); set('enf', pct(e)); set('fark', pct(R.fark)); set('yeniOran', pct(R.yeniOran));
    set('toplamArtis', pct(R.toplamArtis)); set('artisTutari', tl(R.artisTutari) + '\u00a0TL');
    set('yeniMaas', tl(R.yeniMaas) + '\u00a0TL'); set('yeniMaas2', tl(R.yeniMaas) + '\u00a0TL');
    root.querySelector('[data-o-sifir]').hidden = R.fark > 0;
  };
  // Dönem değişince, enflasyon alanı boşsa ya da önceki parametre değerini taşıyorsa yeni dönemin açıklanmış değeriyle doldur.
  f.donem_zam.addEventListener('change', () => {
    if (f.enf.value.trim() === '' || f.enf.value.trim() === sonVarsayilan) f.enf.value = V.enf[f.donem_zam.value] || '';
    sonVarsayilan = V.enf[f.donem_zam.value] || '';
  });
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.maas.value && !f.querySelector('.alert-error:not([data-err])')) calc();
});
