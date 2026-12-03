/* isgunu aracı istemci hesabı — app/tools/isgunu/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // Calculator.php ile birebir aynı kurallar (app/tools/isgunu/Calculator.php).
  const root = document.querySelector('[data-isgunu]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]'), body = document.querySelector('[data-plan]');
  let B = {}; try { B = JSON.parse(document.getElementById('isgunu-bayramlar').textContent || '{}') || {}; } catch (_) { B = {}; }
  const AZAMI = 7400, GUN = ['', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const RE = /^(\d{4})-(\d{2})-(\d{2})$/;
  const dnum = (iso) => { const m = RE.exec(iso || ''); if (!m) return null; const y = +m[1], mo = +m[2], g = +m[3], d = new Date(Date.UTC(y, mo - 1, g)); if (d.getUTCFullYear() !== y || d.getUTCMonth() !== mo - 1 || d.getUTCDate() !== g || y < 1950 || y > 2100) return null; return Date.UTC(y, mo - 1, g) / 86400000; };
  const iso = (n) => new Date(n * 86400000).toISOString().slice(0, 10);
  const fd = (n) => { const s = iso(n); return s.slice(8, 10) + '.' + s.slice(5, 7) + '.' + s.slice(0, 4); };
  const gunFmt = (n) => n % 1 === 0 ? n.toLocaleString('tr-TR') : n.toLocaleString('tr-TR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
  const tatiller = (yil) => {
    const t = {}, y = String(yil).padStart(4, '0');
    const ekle = (d, ad, v) => { t[d] = t[d] ? [t[d][0] + ' / ' + ad, Math.min(t[d][1], v)] : [ad, v]; };
    ekle(y + '-01-01', 'Yılbaşı', 0); ekle(y + '-04-23', 'Ulusal Egemenlik ve Çocuk Bayramı', 0); ekle(y + '-05-01', 'Emek ve Dayanışma Günü', 0);
    ekle(y + '-05-19', 'Atatürk\'ü Anma, Gençlik ve Spor Bayramı', 0);
    if (yil >= 2017) ekle(y + '-07-15', 'Demokrasi ve Millî Birlik Günü', 0);
    ekle(y + '-08-30', 'Zafer Bayramı', 0); ekle(y + '-10-28', 'Cumhuriyet Bayramı arifesi (öğleden sonra)', 0.5); ekle(y + '-10-29', 'Cumhuriyet Bayramı', 0);
    const b = B[yil] || {};
    [['ramazan', 'Ramazan Bayramı', 3], ['kurban', 'Kurban Bayramı', 4]].forEach(([k, ad, sure]) => {
      const ilk = dnum(b[k]); if (ilk === null) return;
      ekle(iso(ilk - 1), ad + ' arifesi (öğleden sonra)', 0.5);
      for (let i = 0; i < sure; i++) ekle(iso(ilk + i), ad + ' ' + (i + 1) + '. gün', 0);
    });
    return t;
  };
  // Hata durumunda eski sonuç ekranda kalmaz.
  const temizle = () => {
    ['isGunu', 'isGunu2', 'takvim', 'haftaSonu', 'tatil', 'yarim'].forEach((k) => out(k, '—'));
    const ek = root.querySelector('[data-o-eksik]'); ek.hidden = true; ek.textContent = '';
    body.replaceChildren(); document.querySelector('[data-plan-wrap]').hidden = true;
  };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #isgunu-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('isgunu-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['isgunu-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const FR = window.Formul ? window.Formul.arac('isgunu') : null;
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: form sunucuya gönderilir (formul.js)
    err.hidden = true; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) ssr.remove();
    try {
      const bas = dnum(f.bas.value), bit = dnum(f.bit.value);
      if (bas === null || bit === null) throw new Error('Başlangıç ve bitiş tarihlerini geçerli biçimde seçin.');
      const cmt = f.cumartesi.checked, dus = f.tatil.checked, yarimSay = f.arife.checked;
      const yillar = {}, eksik = [];
      if (dus && bit >= bas && +iso(bit).slice(0, 4) - +iso(bas).slice(0, 4) <= 25) {
        for (let y = +iso(bas).slice(0, 4); y <= +iso(bit).slice(0, 4); y++) { yillar[y] = tatiller(y); if (!(B[y] && B[y].ramazan && B[y].kurban)) eksik.push(y); }
      }
      // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/isgunu/formul.json); doğrulama hatası (e.alan) aşağıda gösterilir,
      // formül kusurunda null → yedek hesap.
      let is = 0, hs = 0, tatil = 0, yarim = 0, takvim = bit - bas + 1, R = null; const liste = [];
      if (FR) {
        const lst = []; Object.keys(yillar).sort().forEach((y) => Object.keys(yillar[y]).sort().forEach((t) => lst.push({ tarih: t, deger: yillar[y][t][1] })));
        R = FR.hesapla({ bas: iso(bas), bit: iso(bit), cumartesi: cmt ? 1 : 0, tatil_dus: dus ? 1 : 0, arife_yarim: yarimSay ? 1 : 0, tatiller: lst }, {});
        if (R && (!(R.tatilGunleri instanceof window.Formul.Plan) || !['isGunu', 'takvim', 'haftaSonu', 'tatil', 'yarim'].every((k) => typeof R[k] === 'number'))) R = null;
        if (!R && FR.sunucuda) return; // süre sınırı aşıldı: canlı hesap bırakılır, form sunucuya gider
      }
      if (R) {
        ({ isGunu: is, takvim, haftaSonu: hs, tatil, yarim } = R);
        R.tatilGunleri.satirlar.forEach((r) => {
          if (r.aralikta !== true) return;
          const g = dnum(r.tarih), h = g === null ? null : (yillar[+r.tarih.slice(0, 4)] || {})[r.tarih]; if (!h) return;
          const dow = ((new Date(g * 86400000).getUTCDay() + 6) % 7) + 1;
          liste.push([fd(g), GUN[dow], h[0], !r.hafta_ici ? 'Hafta sonuna denk geliyor' : h[1] < 0.5 ? 'İş günü düşüldü' : yarimSay ? 'Yarım gün sayıldı' : 'Tam iş günü sayıldı']);
        });
      }
      if (!R && bit < bas) throw new Error('Bitiş tarihi başlangıç tarihinden önce olamaz.');
      if (!R && takvim > AZAMI) throw new Error('Tarih aralığı en fazla 20 yıl olabilir.');
      for (let g = bas; !R && g <= bit; g++) {
        const s = iso(g), dow = ((new Date(g * 86400000).getUTCDay() + 6) % 7) + 1;
        const haftaIci = dow <= 5 || (dow === 6 && cmt), h = dus ? (yillar[+s.slice(0, 4)][s] || null) : null;
        if (!haftaIci) hs++;
        let v = haftaIci ? 1 : 0, etki = 'Hafta sonuna denk geliyor';
        if (h && haftaIci) {
          if (h[1] < 0.5) { v = 0; tatil++; etki = 'İş günü düşüldü'; }
          else if (yarimSay) { v = 0.5; yarim++; etki = 'Yarım gün sayıldı'; }
          else etki = 'Tam iş günü sayıldı';
        }
        is += v;
        if (h) liste.push([fd(g), GUN[dow], h[0], etki]);
      }
      out('isGunu', gunFmt(is) + ' gün'); out('isGunu2', gunFmt(is)); out('takvim', String(takvim)); out('haftaSonu', String(hs)); out('tatil', String(tatil)); out('yarim', String(yarim));
      const ek = root.querySelector('[data-o-eksik]'); ek.hidden = !eksik.length; ek.textContent = eksik.length ? eksik.join(', ') + ' yılı için dinî bayram tarihleri tanımlı değil; bu yıllarda yalnızca sabit tarihli tatiller düşüldü.' : '';
      body.replaceChildren(...liste.map((r) => { const tr = document.createElement('tr'); r.forEach((c) => tr.append(C.td(c))); return tr; }));
      document.querySelector('[data-plan-wrap]').hidden = !liste.length;
    } catch (e) { temizle(); err.textContent = e.message; err.hidden = false; inv(e.alan ? String(e.alan).split(',').map((n) => f.elements.namedItem(n)).filter(Boolean) : e.message.startsWith('Başlangıç ve bitiş') ? [dnum(f.bas.value) === null && f.bas, dnum(f.bit.value) === null && f.bit].filter(Boolean) : [f.bas, f.bit]); }
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
