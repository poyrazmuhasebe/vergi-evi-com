/* sgktecil aracı istemci hesabı — app/tools/sgktecil/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
(() => {
  'use strict';
  // Calculator.php ile birebir aynı hesap (app/tools/sgktecil/Calculator.php).
  const root = document.querySelector('[data-sgk]'); if (!root) return;
  const f = root.querySelector('form'), azami = +root.dataset.azami;
  const err = root.querySelector('[data-err]'), body = document.querySelector('[data-plan]'), foot = document.querySelector('[data-plan-foot]');
  const tl = (n) => n.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const num = (v) => { let s = String(v).trim(); if (!s) return null; s = s.includes(',') ? s.replace(/\./g, '').replace(',', '.') : (/^\d{1,3}(\.\d{3})+$/.test(s) ? s.replace(/\./g, '') : s); return /^\d+(\.\d+)?$/.test(s) ? parseFloat(s) : NaN; };
  const d = (iso) => { const [y, m, g] = iso.split('-').map(Number); return new Date(Date.UTC(y, m - 1, g)); };
  const fd = (dt) => String(dt.getUTCDate()).padStart(2, '0') + '.' + String(dt.getUTCMonth() + 1).padStart(2, '0') + '.' + dt.getUTCFullYear();
  const monthDate = (first, n, day) => { const y = first.getUTCFullYear(), m = first.getUTCMonth() + n; const last = new Date(Date.UTC(y, m + 1, 0)).getUTCDate(); return new Date(Date.UTC(y, m, Math.min(day, last))); };
  const r2 = (n) => Math.round((n + Number.EPSILON) * 100) / 100;
  const cell = (t, cls) => { const td = document.createElement('td'); td.textContent = t; if (cls) td.className = cls; return td; };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa ödeme planı ve toplamlar onunla (Calculator::plan / formulSonucu ile aynı girdi ve eşleme);
  // yoksa/bozuksa aşağıdaki yedek hesap. Doğrulama hatasında Formul.DogrulamaHatasi fırlar.
  const FR = window.Formul ? window.Formul.arac('sgktecil') : null;
  // Calculator::azamiMesaji: taksit mesajındaki "1 ile N" sayısı azami taksit parametresiyle yazılır
  const azamiMesaji = (e) => (e.alan === 'taksit' ? e.message.replace(/\b1 ile \d+\b/, '1 ile ' + azami) : e.message);
  const formul = (g) => {
    const R = FR.hesapla(g);
    const S = ['anaBorc', 'anaTaksit', 'toplamFaiz', 'toplamOdeme', 'ortalama', 'teminatAsan', 'teminat'];
    if (!R || !R.taksitler || !Array.isArray(R.taksitler.satirlar) || !S.every((k) => typeof R[k] === 'number')) return null;
    const rows = R.taksitler.satirlar.map((x) => [x.no, typeof x.tarih === 'string' ? fd(d(x.tarih)) : null, x.gun, x.anapara, x.faiz, x.toplam]);
    if (!rows.every((r) => r[1] !== null && [0, 2, 3, 4, 5].every((j) => typeof r[j] === 'number'))) return null;
    return { rows, o: { anaBorc: R.anaBorc, anaTaksit: R.anaTaksit, toplamFaiz: R.toplamFaiz, toplamOdeme: R.toplamOdeme, ortalama: R.ortalama }, asan: R.teminatAsan, teminat: R.teminat };
  };
  let last = null;
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #sgktecil-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('sgktecil-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['sgktecil-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const dd = strip(x); dd.length ? x.setAttribute('aria-describedby', dd.join(' ')) : x.removeAttribute('aria-describedby'); });
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    const borc = num(f.borc.value), n = parseInt(f.taksit.value, 10), oran = num(f.oran.value), sinir = num(f.sinir.value), tem = num(f.teminat.value);
    const fail = (m, x) => { err.textContent = m; err.hidden = false; last = null; inv(x); };
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ valid();
    if (borc === null) { return; }
    if ([borc, oran, sinir, tem].some(Number.isNaN)) return fail('Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 125.000,50).', [[borc, f.borc], [oran, f.oran], [sinir, f.sinir], [tem, f.teminat]].filter(([v]) => Number.isNaN(v)).map(([, x]) => x));
    if (!(borc > 0)) return fail('Borç tutarını girin (0\'dan büyük olmalı).', f.borc);
    if (!(n >= 1 && n <= azami)) return fail('Taksit sayısı 1 ile ' + azami + ' arasında olmalıdır.', f.taksit);
    if (!f.basvuru.value || !f.ilk.value) return fail('Tarihleri seçin.', [!f.basvuru.value && f.basvuru, !f.ilk.value && f.ilk].filter(Boolean));
    const bas = d(f.basvuru.value), ilk = d(f.ilk.value);
    if (ilk < bas) return fail('İlk taksit tarihi başvuru tarihinden önce olamaz.', [f.basvuru, f.ilk]);
    const kurus = Math.round(borc * 100), esit = Math.floor(kurus / n), day = ilk.getUTCDate(), dahil = f.dahil.checked ? 1 : 0;
    let F = null;
    if (FR && [oran, sinir, tem].every((v) => typeof v === 'number')) {
      try {
        F = formul({ borc, taksit: n, oran, basvuru: f.basvuru.value, ilk: f.ilk.value, dahil, teminatsiz_sinir: sinir, teminat_orani: tem, azami_taksit: azami });
      } catch (e) {
        if (!(e instanceof window.Formul.DogrulamaHatasi)) throw e;
        return fail(azamiMesaji(e), String(e.alan || '').split(',').map((a) => f.elements[a.trim()]).filter(Boolean));
      }
    }
    const rows = F ? F.rows : []; let tf = 0;
    for (let i = 0; !F && i < n; i++) {
      const t = monthDate(ilk, i, day), gun = Math.round((t - bas) / 86400000) + dahil;
      const ana = (i === n - 1 ? kurus - esit * (n - 1) : esit) / 100, faiz = r2(ana * oran * gun / 36000);
      tf += faiz; rows.push([i + 1, fd(t), gun, ana, faiz, r2(ana + faiz)]);
    }
    tf = r2(tf);
    const asan = F ? F.asan : Math.max(0, borc - sinir), teminat = F ? F.teminat : r2(asan * tem / 100), toplam = F ? F.o.toplamOdeme : r2(kurus / 100 + tf);
    const o = F ? F.o : { anaBorc: kurus / 100, anaTaksit: esit / 100, toplamFaiz: tf, toplamOdeme: toplam, ortalama: r2(toplam / n) };
    if (F) tf = F.o.toplamFaiz;
    Object.entries(o).forEach(([k, v]) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = tl(v) + '\u00a0TL'; });
    const tb = root.querySelector('[data-o-teminat]'); tb.hidden = false;
    tb.textContent = teminat > 0 ? 'Borç teminatsız tecil sınırını ' + tl(asan) + '\u00a0TL aşıyor. Tahmini teminat: ' + tl(teminat) + '\u00a0TL.' : 'Borç teminatsız tecil sınırını aşmıyor; bu hesaba göre teminat gerekmez.';
    body.replaceChildren(...rows.map((r) => { const tr = document.createElement('tr'); tr.append(cell(r[0]), cell(r[1]), cell(r[2], 'r'), cell(tl(r[3]), 'r'), cell(tl(r[4]), 'r'), cell(tl(r[5]), 'r')); return tr; }));
    const ft = document.createElement('tr'); ft.className = 'total'; const c = cell('Toplam'); c.colSpan = 3;
    ft.append(c, cell(tl(o.anaBorc), 'r'), cell(tl(tf), 'r'), cell(tl(toplam), 'r')); foot.replaceChildren(ft);
    document.querySelector('[data-plan-wrap]').hidden = false;
    last = rows;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  root.querySelector('[data-csv]').addEventListener('click', () => {
    if (!last) calc(); if (!last) return;
    const lines = ['Taksit;Ödeme tarihi;Gün;Ana taksit;Tecil faizi;Ödenecek', ...last.map((r) => [r[0], r[1], r[2], tl(r[3]), tl(r[4]), tl(r[5])].join(';'))];
    const blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'sgk-tecil-odeme-plani.csv'; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 1000);
  });
  if (f.borc.value) calc();
})();
