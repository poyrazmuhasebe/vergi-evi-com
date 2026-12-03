/* emeklizam aracı istemci hesabı — app/tools/emeklizam/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="emeklizam-js"> bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const J = JSON.parse(document.getElementById('emeklizam-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // app/tools/emeklizam/Calculator.php ve app/tools/memurzam/Calculator.php ile birebir aynı hesap.
  const root = document.querySelector('[data-emeklizam]'); if (!root || !window.Calc) return;
  const { num, round2: r, tl } = window.Calc;
  // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki yedek hesap çalışır.
  const FR = window.Formul ? window.Formul.arac('emeklizam') : null;
  const ALAN = ['oran', 'fark', 'tsz', 'yeniAylik', 'artisTutari', 'enDusukUygulanir', 'odenecek', 'ilave'];
  let V = { tsz: {}, tufe: {} }; try { V = JSON.parse(document.getElementById('emeklizam-veri').textContent || '{}'); } catch (_) { /* boş */ }
  const enDusuk = parseFloat(root.dataset.enDusuk) || 0;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const pct = (n) => '%' + tl(n);
  const r2 = (x) => Math.round((x + 1e-9) * 100) / 100;
  const onceki = (d) => { const [y, m] = d.split('-'); return m === '01' ? (Number(y) - 1) + '-07' : y + '-01'; };
  const ad = (d) => (d.slice(5) === '01' ? 'Ocak ' : 'Temmuz ') + d.slice(0, 4);
  const keys = ['fark', 'tsz', 'oran', 'artisTutari', 'yeniAylik', 'ilave', 'odenecek', 'odenecek2'];
  const showIlave = (on) => { root.querySelector('[data-ilave-satir]').hidden = !on; root.querySelector('[data-o-endusuk]').hidden = !on; };
  const clear = () => { keys.forEach((k) => set(k, '—')); showIlave(false); };
  let sonVarsayilan = V.tufe[f.donem_zam.value] || '';
  // Hatalı alanı işaretle / temizle (sunucudaki $hataMap ile aynı tablo; aria-describedby → #emeklizam-hata-js).
  const HM = J.HM;
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('emeklizam-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['emeklizam-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => { const x = f.elements[n]; return x instanceof RadioNodeList ? (x[0] && (x[0].closest('[role="radiogroup"]') || x[0])) : x; };
  const mark = (m) => { const k = Object.keys(HM).find((p) => m.startsWith(p)); if (k) HM[k].forEach((n) => inv(fld(n))); };
  const calc = () => {
    err.hidden = true; valid();
    const srvErr = f.querySelector('.alert-error:not([data-err])'); if (srvErr) { srvErr.hidden = true; f.removeAttribute('aria-describedby'); }
    const d = f.donem_zam.value, o = onceki(d), statu = f.statu.value, memur = statu === 'memur';
    root.querySelector('[data-yari]').textContent = ad(o) + ' – ' + (o.slice(5) === '01' ? 'Haziran ' : 'Aralık ') + o.slice(0, 4);
    root.querySelectorAll('[data-memur-satir]').forEach((el) => { el.hidden = !memur; });
    const fail = (m) => { err.textContent = m; err.hidden = false; mark(m); clear(); };
    const a = num(f.aylik.value), t = num(f.tufe.value);
    if (a === null) { clear(); return; }
    if (Number.isNaN(a)) return fail('Aylığı yalnızca rakam ve ondalık için virgülle girin (ör. 20.000,00).', f.aylik);
    if (!(a > 0) || a > 1e9) return fail('Mevcut aylığı girin (0\'dan büyük olmalı).', f.aylik);
    if (t === null) { clear(); return; }
    if (Number.isNaN(t)) return fail('TÜFE oranını yalnızca rakam ve ondalık için virgülle girin (ör. 12,5).', f.tufe);
    let R = null;
    if (FR) {
      const bicim = /^\d{4}-(01|07)$/.test(d), ok = bicim && (d in V.tsz) && (o in V.tsz);
      const sn = (x) => (Number.isFinite(x) && Math.abs(x) <= 1e15 ? x : -1e6);
      try {
        R = FR.hesapla({ statu, mevcut_aylik: sn(a), tufe: sn(t), en_dusuk_aylik: enDusuk, donem_bicimi_uygun: bicim ? 1 : 0, donem_takvimde: ok ? 1 : 0,
          onceki_donem_orani: ok ? V.tsz[o] : 0, yeni_donem_orani: ok ? V.tsz[d] : 0 }, {});
      } catch (x) { return fail(x.message); }
      if (R && !ALAN.every((k) => typeof R[k] === 'number')) R = null;
    }
    if (!R) {
      if (!(t >= -50 && t <= 200)) return fail('6 aylık TÜFE oranı -50 ile 200 arasında bir yüzde olmalıdır (ör. 12,5).', f.tufe);
      let oran, fark = 0, tsz = 0, yeni, alt = false;
      if (memur) {
        if (!(d in V.tsz) || !(o in V.tsz)) return fail('Zam dönemi toplu sözleşme takviminde yok; listeden bir dönem seçin.', f.donem_zam);
        fark = Math.max(0, r2(((1 + t / 100) / (1 + V.tsz[o] / 100) - 1) * 100)); tsz = V.tsz[d];
        const carpan = (1 + fark / 100) * (1 + tsz / 100);
        yeni = r(a * carpan); oran = r2((carpan - 1) * 100);
      } else {
        oran = Math.max(0, t); yeni = r(a * (1 + oran / 100)); alt = enDusuk > 0 && yeni < enDusuk;
      }
      R = { oran, fark, tsz, yeniAylik: yeni, artisTutari: r(yeni - a), enDusukUygulanir: alt ? 1 : 0, odenecek: alt ? r(enDusuk) : yeni, ilave: alt ? r(enDusuk - yeni) : 0 };
    }
    const alt = R.enDusukUygulanir !== 0;
    set('fark', pct(R.fark)); set('tsz', pct(R.tsz)); set('oran', pct(R.oran)); set('artisTutari', tl(R.artisTutari) + '\u00a0TL');
    set('yeniAylik', tl(R.yeniAylik) + '\u00a0TL'); set('ilave', tl(R.ilave) + '\u00a0TL');
    set('odenecek', tl(R.odenecek) + '\u00a0TL'); set('odenecek2', tl(R.odenecek) + '\u00a0TL');
    showIlave(alt);
  };
  f.donem_zam.addEventListener('change', () => {
    if (f.tufe.value.trim() === '' || f.tufe.value.trim() === sonVarsayilan) f.tufe.value = V.tufe[f.donem_zam.value] || '';
    sonVarsayilan = V.tufe[f.donem_zam.value] || '';
  });
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.aylik.value && !f.querySelector('.alert-error:not([data-err])')) calc();
});
