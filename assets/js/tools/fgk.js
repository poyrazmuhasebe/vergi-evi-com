/* Finansman Gider Kısıtlaması — app/tools/fgk/Calculator.php (hesapla, form) ile birebir aynı hesap ve metinler. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-fgk]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  // Oran seçili dönemin parametre paketinden (calc-params, dönem değişince calc-kit günceller); yoksa sunucunun bastığı değer.
  const oranNow = () => { const v = C.params.fgk_oran; return v !== undefined && String(v).trim() !== '' ? C.f('fgk_oran') : parseFloat(root.dataset.oran); };
  const T = (n) => C.tl(C.round2(n)) + '\u00a0TL';
  const fmt4 = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 4 });
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const KEYS = ['kkeg', 'kkeg2', 'durum', 'asan', 'asimOrani', 'netGider', 'konu'];
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('fgk-hata'));
  const inv = (names) => names.forEach((n) => { const x = f.elements[n]; if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['fgk-hata-js'].concat(strip(x)).join(' ')); });
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const clear = () => KEYS.forEach((k) => out(k, '—'));
  const fail = (m, names) => { clear(); err.textContent = m; err.hidden = false; inv(names); };

  const hesapla = (yabanci, ozkaynak, gider, yatirim, oran, kapsamDisi) => {
    if (Number.isNaN(yabanci) || yabanci < 0 || yabanci > 1e13) throw new Error('Yabancı kaynak toplamını 0 veya pozitif bir tutar olarak girin.');
    if (Number.isNaN(ozkaynak) || Math.abs(ozkaynak) > 1e13) throw new Error('Öz kaynak tutarını girin (negatifse başına eksi yazın).');
    if (Number.isNaN(gider) || gider < 0 || gider > 1e13) throw new Error('Finansman giderlerini 0 veya pozitif bir tutar olarak girin.');
    if (Number.isNaN(yatirim) || yatirim < 0 || yatirim > gider) throw new Error('Yatırım maliyetine eklenen tutar 0 ile finansman giderleri arasında olmalıdır.');
    if (Number.isNaN(oran) || oran < 0 || oran > 10) throw new Error('Kısıtlama oranı 0 ile 10 arasında olmalıdır.');
    const asan = Math.max(0, yabanci - Math.max(0, ozkaynak)), asimOrani = yabanci > 0 ? asan / yabanci : 0;
    const netGider = gider - yatirim, konu = kapsamDisi ? 0 : netGider * asimOrani;
    return { asan, asimOrani, netGider, konu, kkeg: C.round2(konu * oran / 100), kapsamDisi, kisitYok: !kapsamDisi && asan <= 0 };
  };
  const alanOf = (m) => m.startsWith('Yabancı') ? ['yabanci'] : m.startsWith('Öz') ? ['ozkaynak'] : m.startsWith('Finansman') ? ['gider'] : m.startsWith('Yatırım') ? ['yatirim'] : [];

  const calc = () => {
    err.hidden = true; valid();
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    const ks = ['yabanci', 'ozkaynak', 'gider', 'yatirim'], n = {};
    ks.forEach((k) => { n[k] = C.num(f.elements[k].value); });
    if (!f.yabanci.value.trim() && !f.gider.value.trim()) return clear();
    const bad = ks.filter((k) => n[k] !== null && Number.isNaN(n[k]));
    if (bad.length) return fail('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 85.000.000,00).', bad);
    const eksik = ['yabanci', 'ozkaynak', 'gider'].filter((k) => n[k] === null);
    if (eksik.length) return fail('Yabancı kaynak, öz kaynak ve finansman gideri tutarlarını girin.', eksik);
    let r;
    try { r = hesapla(n.yabanci, n.ozkaynak, n.gider, n.yatirim ?? 0, oranNow(), radio('kapsam') === 'finans'); } catch (e) { return fail(e.message, alanOf(e.message)); }
    out('kkeg', T(r.kkeg)); out('kkeg2', T(r.kkeg)); out('asan', T(r.asan)); out('asimOrani', '%' + fmt4(r.asimOrani * 100));
    out('netGider', T(r.netGider)); out('konu', T(r.konu));
    out('durum', r.kapsamDisi ? 'Kapsam dışı (kredi ve finans kuruluşu)' : r.kisitYok ? 'Uygulanmaz: yabancı kaynak öz kaynağı aşmıyor' : 'Uygulanır: yabancı kaynak öz kaynağı aşıyor');
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.yabanci.value.trim() || f.gider.value.trim()) calc();
});
