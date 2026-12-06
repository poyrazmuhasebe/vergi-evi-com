/* Hesaplama araçları için ortak yardımcılar (app/core/Num.php ve Tax.php'nin istemci karşılığı).
   Kullanım: araç görünümünde <script src="calc-kit.js" defer> + window.Calc.
   Parametreler sayfaya <script type="application/json" id="calc-params"> ile basılır (Tax::clientParams()). */
(() => {
  'use strict';
  const num = (v) => {
    let s = String(v ?? '').trim();
    if (!s) return null;
    let neg = false;
    if (s.startsWith('-')) { neg = true; s = s.slice(1).trim(); }
    if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.');
    else if (/^\d{1,3}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
    if (!/^\d+(\.\d+)?$/.test(s)) return NaN;
    return neg ? -parseFloat(s) : parseFloat(s);
  };
  const round2 = (n) => Math.round((n + (n >= 0 ? 1e-9 : -1e-9)) * 100) / 100;
  const tl = (n, dec = 2) => (Number.isFinite(n) ? n : 0).toLocaleString('tr-TR', { minimumFractionDigits: dec, maximumFractionDigits: dec });
  let params = {};
  try { params = JSON.parse(document.getElementById('calc-params')?.textContent || '{}'); } catch (_) { params = {}; }
  // Dönem seçimi: birden fazla dönem yayındaysa paket `_donemler` taşır. [name=donem] değiştiğinde aynı nesnenin
  // içeriği değiştirilir (araçların tuttuğu Calc.params başvurusu geçerli kalır); yakalama aşamasında çalıştığı için
  // aracın kendi input/change dinleyicisinden önce güncellenir.
  const periods = params._donemler || null;
  const usePeriod = (y) => {
    if (!periods || !periods[y]) return;
    const keep = periods;
    Object.keys(params).forEach((k) => { delete params[k]; });
    Object.assign(params, keep[y], { _donem: Number(y), _donemler: keep });
  };
  if (periods) {
    const sel = document.querySelector('[name="donem"]');
    if (sel && sel.value) usePeriod(sel.value);
    // Bazı araçlar parametreleri açılışta bir kez okur; tutarlı sonuç için dönem değişince form sunucuya POST edilir
    // (girdiler adres satırına yazılmaz) ve sayfa seçilen dönemle yeniden hesaplanır. Native submit, aracın
    // submit dinleyicisini (preventDefault) atlar.
    document.addEventListener('change', (e) => {
      const t = e.target;
      if (!t || t.name !== 'donem') return;
      usePeriod(t.value);
      if (t.form) HTMLFormElement.prototype.submit.call(t.form);
    }, true);
  }
  const f = (k) => parseFloat(String(params[k] ?? '0').replace(',', '.'));
  const incomeTax = (matrah, type = 'ucret') => {
    if (!(matrah > 0)) return 0;
    const t = params[type === 'ucret' ? 'gv_tarife_ucret' : 'gv_tarife_diger'] || [];
    let tax = 0, prev = 0;
    for (const [limit, rate] of t) {
      const upper = limit === null ? matrah : Math.min(matrah, limit);
      if (upper > prev) tax += (upper - prev) * rate / 100;
      if (limit === null || matrah <= limit) break;
      prev = limit;
    }
    return tax;
  };
  const incomeTaxCumulative = (before, matrah, type = 'ucret') => incomeTax(before + matrah, type) - incomeTax(before, type);
  const stampOnWage = (brut) => brut * f('damga_ucret_binde') / 1000;
  // Tablo hücresi (her zaman textContent; kullanıcı verisi HTML olarak basılmaz)
  const td = (text, cls) => { const el = document.createElement('td'); el.textContent = text; if (cls) el.className = cls; return el; };
  // CSV indir (Excel uyumlu: UTF-8 BOM, ; ayırıcı)
  const csv = (filename, rows) => {
    const blob = new Blob(['﻿' + rows.map((r) => r.join(';')).join('\r\n')], { type: 'text/csv;charset=utf-8' });
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = filename; a.click();
    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
  };
  const tariffBreakdown = (matrah, type = 'ucret') => {
    const t = params[type === 'ucret' ? 'gv_tarife_ucret' : 'gv_tarife_diger'] || [];
    const out = []; let prev = 0;
    for (const [limit, rate] of t) {
      const upper = limit === null ? Math.max(matrah, prev) : limit, part = Math.max(0, Math.min(matrah, upper) - prev);
      out.push({ alt: prev, ust: limit, oran: rate, matrah: part, vergi: part * rate / 100 });
      if (limit === null) break; prev = limit;
    }
    return out;
  };
  // Tarih yardımcıları (saat dilimi kaymasız): "2026-02-28" → UTC Date; Date → "28.02.2026"
  const date = (iso) => { const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || '')); if (!m) return null; const dt = new Date(Date.UTC(+m[1], +m[2] - 1, +m[3])); return dt.getUTCDate() === +m[3] ? dt : null; };
  const fd = (dt) => String(dt.getUTCDate()).padStart(2, '0') + '.' + String(dt.getUTCMonth() + 1).padStart(2, '0') + '.' + dt.getUTCFullYear();
  const days = (a, b) => Math.round((b - a) / 86400000);
  // Num::format karşılığı: en çok `digits` ondalık, sondaki sıfırlar ve gereksiz virgül atılır ("1.234,5", "15", "0,25").
  const fmt = (n, digits = 2) => { const s = tl(n, digits); return s.includes(',') ? s.replace(/0+$/, '').replace(/,$/, '') : s; };
  // Yüzde gösterimi: "%17,5", "%20", "%0,25" (Türkçe virgül, sondaki sıfırlar atılır).
  const pct = (n, digits = 2) => '%' + fmt(n, digits);
  // Hata işaretleme: formdaki [data-err] kutusuna mesajı yazar, alanlara aria-invalid + aria-describedby (hata kutusu) verir.
  // fields: alan adı, ad dizisi, öğe / öğe dizisi ya da { mesaj: [alanlar] } haritası (msg ile seçilir; ör. Calculator::HATA_ALAN).
  // "tutar[]" gibi adlar ve radyo grupları desteklenir. Hata kutusunu döndürür.
  const errBox = (form) => form.querySelector('[data-err]') || (form.closest('.tool-layout') || form).querySelector('[data-err]');
  const fieldEls = (form, x) => {
    if (!x) return [];
    if (Array.isArray(x)) return x.flatMap((y) => fieldEls(form, y));
    if (typeof x !== 'string') return [x];
    return Array.from(form.querySelectorAll('[name="' + x.replace(/["\\]/g, '\\$&') + '"]'));
  };
  let errSeq = 0;
  const markErrors = (form, fields, msg) => {
    const box = errBox(form);
    if (box) {
      if (!box.id) box.id = 'calc-hata-' + (++errSeq);
      if (msg !== undefined && msg !== null) box.textContent = msg;
      box.hidden = false;
    }
    const isMap = fields && typeof fields === 'object' && !Array.isArray(fields) && !(fields instanceof Element);
    fieldEls(form, isMap ? (fields[msg] || []) : fields).forEach((el) => {
      el.setAttribute('aria-invalid', 'true');
      if (box) {
        const ids = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter((t) => t && t !== box.id);
        el.setAttribute('aria-describedby', [box.id].concat(ids).join(' '));
      }
    });
    return box;
  };
  // Hataları temizler: JS hata kutusu ve sunucunun bastığı hata (.alert-error) gizlenir, aria-invalid kaldırılır,
  // aria-describedby'dan yalnız hata kutularının kimlikleri çıkarılır (alanın kendi yardım metni korunur).
  const clearErrors = (form) => {
    const scope = form.closest('.tool-layout') || form;
    const boxes = Array.from(scope.querySelectorAll('[data-err], .alert-error'));
    const ids = boxes.map((b) => b.id).filter(Boolean);
    boxes.forEach((b) => { b.hidden = true; if (b.hasAttribute('data-err')) b.textContent = ''; });
    form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
    [form, ...form.querySelectorAll('[aria-describedby]')].forEach((el) => {
      if (!el.hasAttribute('aria-describedby')) return;
      const rest = el.getAttribute('aria-describedby').split(/\s+/).filter((t) => t && !ids.includes(t));
      if (rest.length) el.setAttribute('aria-describedby', rest.join(' ')); else el.removeAttribute('aria-describedby');
    });
  };
  // Yüzde parametresi (Tax::percent ile aynı kural): "17.5" ondalık, diğerleri Türkçe sayı; 0–100 dışı / bozuksa fallback.
  const percent = (raw, fallback) => {
    const s = String(raw ?? '').trim(), v = /^\d+\.\d{1,2}$/.test(s) ? parseFloat(s) : num(s);
    return v !== null && Number.isFinite(v) && v >= 0 && v <= 100 ? v : fallback;
  };
  // Tax::kreditVergileri karşılığı: { kkdf, bsmv } (%); tur 'tuketici' | 'konut' | 'ticari'.
  const KREDI_VARS = { kkdf_tuketici: 15, bsmv_tuketici: 15, kkdf_konut: 0, bsmv_konut: 0, kkdf_ticari: 0, bsmv_ticari: 5 };
  const kredi = (tur) => {
    if (!['tuketici', 'konut', 'ticari'].includes(tur)) throw new Error('Bilinmeyen kredi türü: ' + tur);
    return { kkdf: percent(params['kkdf_' + tur], KREDI_VARS['kkdf_' + tur]), bsmv: percent(params['bsmv_' + tur], KREDI_VARS['bsmv_' + tur]) };
  };
  // Tax::kdvOranlari karşılığı: geçerli KDV oranları (artan, tekrarsız; ör. [1, 10, 20]).
  const kdvOranlari = () => {
    const parse = (s) => {
      const out = [];
      for (const p of String(s ?? '').trim().split(/[\s,;]+/).filter(Boolean)) {
        if (!/^\d{1,2}(\.\d{1,2})?$/.test(p) || parseFloat(p) <= 0) return [];
        out.push(parseFloat(p));
      }
      return [...new Set(out)].sort((a, b) => a - b);
    };
    const r = parse(params.kdv_oranlari);
    return r.length ? r : [1, 10, 20];
  };
  // Tax::severanceCeiling karşılığı: 'YYYY-AA-GG' tarihindeki kıdem tavanı (geçmiş yılların dönem kayıtları dahil, seçili dönemden bağımsız).
  // Veri: paketteki _kidemTavan [[başlangıç, tavan], …]; tablo yoksa (eski sayfa) null döner, araç kendi kuralına düşebilir.
  const severanceCeiling = (iso) => {
    const t = params._kidemTavan;
    if (!Array.isArray(t) || !t.length || !/^\d{4}-\d{2}-\d{2}$/.test(String(iso || ''))) return null;
    let v = t[0][1];
    for (const [from, x] of t) { if (from <= iso) v = x; else break; }
    return v;
  };
  // Türkçe ek (app/helpers.php sayi_son_sozcuk / ek ile birebir aynı kural): ek, sayının okunuşundaki son sözcüğe göre kurulur.
  // sonSozcuk(50) → 'elli' · ('12,5') → 'beş' · ('31.12.2026') → 'altı' (yıl) · ('1/4') → 'bir' (pay) · (0) → 'sıfır'
  // ek(50, 'si') → "'si" · ek('31.12.2026', 'de') → "'da"; türler: de den e i si sini sinin sidir in le ler dir.
  const sonSozcuk = (sayi) => {
    let tam, ond = '';
    if (typeof sayi === 'number') {
      if (!Number.isFinite(sayi)) return '';
      const s = Number.isInteger(sayi) ? String(Math.abs(sayi)) : Math.abs(sayi).toFixed(10).replace(/0+$/, '').replace(/\.$/, '');
      if (/e/i.test(s)) return '';
      [tam, ond = ''] = s.split('.');
    } else {
      const s = String(sayi ?? '').replace(/[\s\u00a0\u202f]+/g, '').replace(/^[%+\-\u2212]+/, '');
      let m;
      if ((m = /^\d{1,2}\.\d{1,2}\.(\d{4})$/.exec(s))) tam = m[1];
      else if ((m = /^(\d+)\/\d+$/.exec(s))) tam = m[1];
      else if (/^\d{1,3}(?:\.\d{3})+(?:,\d+)?$/.test(s) || /^\d+(?:,\d+)?$/.test(s)) [tam, ond = ''] = s.replace(/\./g, '').split(',');
      else if (/^\d+\.\d+$/.test(s)) [tam, ond] = s.split('.');
      else {
        const k = s.replace(/I/g, 'ı').replace(/İ/g, 'i').toLocaleLowerCase('tr-TR');
        return (/(\p{L}+)\P{L}*$/u.exec(k) || [])[1] || '';
      }
    }
    const rakam = (ond !== '' ? ond : tam).replace(/^0+/, '');
    if (rakam === '') return 'sıfır';
    const birler = ['', 'bir', 'iki', 'üç', 'dört', 'beş', 'altı', 'yedi', 'sekiz', 'dokuz'];
    const onlar = ['', 'on', 'yirmi', 'otuz', 'kırk', 'elli', 'altmış', 'yetmiş', 'seksen', 'doksan'];
    const buyuk = ['', 'bin', 'milyon', 'milyar', 'trilyon', 'katrilyon', 'kentilyon'];
    const dolu = rakam.padStart(Math.ceil(rakam.length / 3) * 3, '0');
    for (let i = 0, e = dolu.length; e > 0; i++, e -= 3) {
      const g = dolu.slice(e - 3, e);
      if (g === '000') continue;
      if (i > 0) return buyuk[i] || '';
      return g[2] !== '0' ? birler[+g[2]] : (g[1] !== '0' ? onlar[+g[1]] : 'yüz');
    }
    return 'sıfır';
  };
  const EK_TURLERI = ['de', 'den', 'e', 'i', 'si', 'sini', 'sinin', 'sidir', 'in', 'le', 'ler', 'dir'];
  const ek = (sayi, tur) => {
    if (!EK_TURLERI.includes(tur)) throw new Error('Bilinmeyen ek türü: ' + tur);
    const w = sonSozcuk(sayi), u = w.match(/[aeıioöuü]/g);
    if (!u) return "'" + tur;
    const v = u[u.length - 1], a = 'aıou'.includes(v) ? 'a' : 'e';
    const i = { a: 'ı', ı: 'ı', o: 'u', u: 'u', e: 'i', i: 'i', ö: 'ü', ü: 'ü' }[v];
    const unlu = /[aeıioöuü]$/.test(w), d = /[fstkçşhp]$/.test(w) ? 't' : 'd';
    return "'" + {
      de: d + a, den: d + a + 'n', e: (unlu ? 'y' : '') + a, i: (unlu ? 'y' : '') + i, si: (unlu ? 's' : '') + i,
      sini: (unlu ? 's' : '') + i + 'n' + i, sinin: (unlu ? 's' : '') + i + 'n' + i + 'n', sidir: (unlu ? 's' : '') + i + 'd' + i + 'r', in: (unlu ? 'n' : '') + i + 'n',
      le: (unlu ? 'y' : '') + 'l' + a, ler: 'l' + a + 'r', dir: d + i + 'r',
    }[tur];
  };
  const ekli = (sayi, tur) => String(sayi) + ek(sayi, tur); // ekli('%50', 'si') → "%50'si"
  window.Calc = { num, round2, tl, params, f, incomeTax, incomeTaxCumulative, tariffBreakdown, stampOnWage, td, csv, date, fd, days,
    fmt, pct, markErrors, clearErrors, kredi, kdvOranlari, severanceCeiling, sonSozcuk, ek, ekli };
})();
