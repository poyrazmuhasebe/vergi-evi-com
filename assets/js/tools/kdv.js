/* kdv aracı istemci hesabı — app/tools/kdv/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
(() => {
  const root = document.querySelector('[data-kdv]'); if (!root) return;
  const f = root.querySelector('form');
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap onunla; yoksa/bozuksa aşağıdaki yedek formül.
  const FR = window.Formul ? window.Formul.arac('kdv') : null;
  const fmt = (n) => n.toLocaleString('tr-TR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '\u00a0TL';
  const parse = (s) => { s = String(s).trim(); if (!s) return null; const n = s.includes(',') ? s.replace(/\./g, '').replace(',', '.') : (/^\d{1,3}(\.\d{3})+$/.test(s) ? s.replace(/\./g, '') : s); return /^\d+(\.\d+)?$/.test(n) ? parseFloat(n) : NaN; };
  const out = (k, v) => { const el = root.querySelector('[data-out="' + k + '"]'); if (el) el.textContent = v; };
  const calc = () => {
    const t = parse(f.tutar.value), o = parseInt(f.oran.value, 10), dahil = f.tip.value === 'dahil';
    const help = root.querySelector('#tutar-help');
    if (Number.isNaN(t)) { f.tutar.setAttribute('aria-invalid', 'true'); help.textContent = 'Tutarı yalnızca rakam ve ondalık için virgülle girin (ör. 1.250,50).'; return; }
    f.tutar.removeAttribute('aria-invalid'); help.textContent = 'Binlik ayırıcı nokta, ondalık virgül: 1.250,50';
    let r = null;
    if (FR && t != null) {
      try { r = FR.hesapla({ tutar: t, oran: o, tip: dahil ? 'dahil' : 'haric' }); } catch (e) { f.tutar.setAttribute('aria-invalid', 'true'); help.textContent = e.message; return; }
      if (r && !['matrah', 'kdv', 'toplam'].every((k) => typeof r[k] === 'number')) r = null;
    }
    if (!r) { const m = t == null ? 0 : (dahil ? t / (1 + o / 100) : t), k = m * o / 100; r = { matrah: m, kdv: k, toplam: m + k }; }
    out('matrah', fmt(r.matrah)); out('kdv', fmt(r.kdv)); out('toplam', fmt(r.toplam)); out('toplam2', fmt(r.toplam)); out('oran', '%' + o);
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); const q = new URLSearchParams(new FormData(f));  });
})();
