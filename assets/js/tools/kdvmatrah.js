/* kdvmatrah aracı istemci hesabı — app/tools/kdvmatrah/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/kdvmatrah/Calculator.php ile birebir aynı hesap.
  const root = document.querySelector('[data-kdvm]'); if (!root || !window.Calc) return;
  const { num, tl, td } = window.Calc;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const outTek = root.querySelector('[data-out-tek]');
  const totBody = document.querySelector('[data-toplu-body]'), totFoot = document.querySelector('[data-toplu-foot]');
  const EPS = 0.005, r2d = (n) => Math.round((n + (n >= 0 ? 1e-9 : -1e-9)) * 100) / 100;
  const fr = (r) => '%' + String(Math.round(r * 100) / 100).replace('.', ',');
  const val = (n) => n !== null && Number.isFinite(n) && n >= 0;
  const fail = (m) => { const e = new Error(m); e.user = true; throw e; };

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulama ve hesap onunla (Calculator::formul ile aynı girdiler);
  // yoksa/bozuksa aşağıdaki yedek hesap. Tutar içeren "oluşamaz" / "fark var" iletileri formülün verdiği sayılarla burada yazılır.
  const FR = window.Formul ? window.Formul.arac('kdvmatrah') : null;
  const CIKTI = ['olusamaz', 'kdv_alt', 'kdv_ust', 'matrah1', 'kdv1', 'toplam1', 'matrah2', 'kdv2', 'toplam2', 'fark', 'genel_toplam',
    'bilinen_matrah', 'bilinen_kdv', 'bilinen_toplam', 'en_az1', 'en_cok1', 'en_az2', 'en_cok2', 'en_az3', 'en_cok3'];
  const formul = (islem, M, K, rates, idx, type, value) => {
    if (!FR || ![M, K, value, ...rates].every(Number.isFinite)) return null;
    let R;
    try {
      R = FR.hesapla({ islem, matrah: M, kdv: K, oran1: rates[0], oran2: rates[1], oran3: rates.length > 2 ? rates[2] : 0,
        bilinen_sira: idx, bilinen_tur: type, bilinen_deger: value });
    } catch (e) { fail(e.message); }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };
  const ikiSonuc = (R, M, K, r1, r2) => {
    if (R.olusamaz === 1) fail(`Bu KDV tutarı ${fr(r1)} ve ${fr(r2)} oranlarıyla oluşamaz. Bu oranlarla toplam KDV ${tl(R.kdv_alt)}\u00a0TL ile ${tl(R.kdv_ust)}\u00a0TL arasında olmalı. Oranları veya tutarları kontrol edin.`);
    return { rows: [{ oran: r1, matrah: R.matrah1, kdv: R.kdv1, toplam: R.toplam1 }, { oran: r2, matrah: R.matrah2, kdv: R.kdv2, toplam: R.toplam2 }], M, K, T: R.genel_toplam, fark: R.fark,
      uyari: Math.abs(R.fark) > 0.05 ? `${fr(r2)} grubunda KDV ile "matrah × oran" arasında ${tl(Math.abs(R.fark))}\u00a0TL fark var. Girdilerde yuvarlama dışı bir tutarsızlık olabilir.` : null };
  };

  const check = (M, K, rates) => {
    if (!(M > 0)) fail('Matrah toplamı sıfırdan büyük olmalı. Genel toplam KDV\'den büyük mü?');
    if (!(K >= 0)) fail('Toplam KDV negatif olamaz.');
    rates.forEach((r) => { if (!(r >= 0 && r <= 100)) fail('KDV oranları 0 ile 100 arasında olmalı.'); });
    if (new Set(rates.map((r) => Math.round(r * 1e4))).size !== rates.length) fail('KDV oranları birbirinden farklı olmalı.');
  };
  const totals = (mode, a, k) => { const M = r2d(mode === 'matrah' ? a : a - k); return { M, K: r2d(k), T: r2d(M + k) }; };
  const split2 = (M, K, r1, r2) => {
    const R = formul('iki', M, K, [r1, r2], 0, 'matrah', 0);
    if (R) return ikiSonuc(R, M, K, r1, r2);
    check(M, K, [r1, r2]);
    const raw1 = (K - r2 / 100 * M) / ((r1 - r2) / 100), raw2 = M - raw1;
    if (raw1 < -EPS || raw2 < -EPS) {
      const lo = Math.min(r1, r2), hi = Math.max(r1, r2);
      fail(`Bu KDV tutarı ${fr(r1)} ve ${fr(r2)} oranlarıyla oluşamaz. Bu oranlarla toplam KDV ${tl(M * lo / 100)}\u00a0TL ile ${tl(M * hi / 100)}\u00a0TL arasında olmalı. Oranları veya tutarları kontrol edin.`);
    }
    const m1 = r2d(Math.max(0, raw1)), m2 = r2d(M - m1), k1 = r2d(m1 * r1 / 100), k2 = r2d(K - k1), fark = r2d(k2 - m2 * r2 / 100);
    return { rows: [{ oran: r1, matrah: m1, kdv: k1, toplam: r2d(m1 + k1) }, { oran: r2, matrah: m2, kdv: k2, toplam: r2d(m2 + k2) }], M, K, T: r2d(M + K), fark,
      uyari: Math.abs(fark) > 0.05 ? `${fr(r2)} grubunda KDV ile "matrah × oran" arasında ${tl(Math.abs(fark))}\u00a0TL fark var. Girdilerde yuvarlama dışı bir tutarsızlık olabilir.` : null };
  };
  const split3Known = (M, K, rates, idx, type, value) => {
    const R = formul('uc_bilinen', M, K, rates, idx, type, value);
    if (R) {
      const o = rates.filter((_, i) => i !== idx), two = ikiSonuc(R, M, K, o[0], o[1]);
      let j = 0;
      return { rows: rates.map((rate, i) => i === idx ? { oran: rate, matrah: R.bilinen_matrah, kdv: R.bilinen_kdv, toplam: R.bilinen_toplam, bilinen: true } : two.rows[j++]),
        M, K, T: R.genel_toplam, fark: two.fark, uyari: two.uyari };
    }
    check(M, K, rates);
    const r = rates[idx];
    if (r <= 0 && type === 'kdv') fail('%0 oranlı grubun KDV\'si bilinen değer olarak kullanılamaz; matrahını girin.');
    const mk = r2d(type === 'matrah' ? value : type === 'kdv' ? value / (r / 100) : value / (1 + r / 100));
    const kk = type === 'kdv' ? r2d(value) : r2d(mk * r / 100);
    if (mk < 0 || mk > M + EPS || kk > K + EPS) fail('Bilinen değer toplam matrahtan veya toplam KDV\'den büyük olamaz.');
    const others = rates.filter((_, i) => i !== idx);
    const two = split2(r2d(M - mk), r2d(K - kk), others[0], others[1]);
    let j = 0;
    return { rows: rates.map((rate, i) => i === idx ? { oran: rate, matrah: mk, kdv: kk, toplam: r2d(mk + kk), bilinen: true } : two.rows[j++]), M, K, T: r2d(M + K), fark: two.fark, uyari: two.uyari };
  };
  const ranges3 = (M, K, rates) => {
    const R = formul('uc_aralik', M, K, rates, 0, 'matrah', 0);
    if (R) return rates.map((rate, i) => ({ oran: rate, min: R['en_az' + (i + 1)], max: R['en_cok' + (i + 1)] }));
    check(M, K, rates);
    const [r1, r2, r3] = rates.map((r) => r / 100);
    const a1 = (K - r2 * M) / (r1 - r2), b1 = (r2 - r3) / (r1 - r2), a2 = M - a1, b2 = -1 - b1;
    let lo = 0, hi = M;
    for (const [a, b] of [[a1, b1], [a2, b2]]) {
      if (Math.abs(b) < 1e-12) { if (a < -EPS) { lo = 1; hi = 0; } continue; }
      const t = -a / b; if (b > 0) lo = Math.max(lo, t); else hi = Math.min(hi, t);
    }
    if (lo > hi + EPS) fail('Bu KDV tutarı girilen üç oranla oluşamaz. KDV, matrahın en düşük ve en yüksek oranı arasında kalmalı.');
    const v = (t) => [a1 + b1 * t, a2 + b2 * t, t], A = v(lo), B = v(Math.max(lo, hi));
    return rates.map((rate, i) => ({ oran: rate, min: r2d(Math.max(0, Math.min(A[i], B[i]))), max: r2d(Math.max(0, Math.max(A[i], B[i]))) }));
  };

  const radio = (n) => f.querySelector(`input[name="${n}"]:checked`)?.value;
  const sync = () => {
    const mod = radio('mod'), uc = mod === 'tek' && radio('sayi') === '3';
    root.closest('.container').querySelectorAll('[data-only]').forEach((el) => {
      const w = el.dataset.only;
      el.hidden = (w === 'tek' && mod !== 'tek') || (w === 'toplu' && mod !== 'toplu') || (w === 'uc' && !uc);
    });
    root.querySelector('[data-tutar-label]').textContent = radio('giris') === 'matrah' ? 'Matrah toplamı' : 'Genel toplam (KDV dahil)';
    ['r1', 'r2', 'r3'].forEach((k, i) => { const o = f.querySelector(`[data-bg-opt="${i}"]`); if (o) o.textContent = `${i + 1}. oran (%${f[k].value || '?'})`; });
    const r = ['r1', 'r2'].map((k) => f[k].value || '?');
    const h = { h1: `%${r[0]} matrah`, h1k: `%${r[0]} KDV`, h2: `%${r[1]} matrah`, h2k: `%${r[1]} KDV` };
    Object.entries(h).forEach(([k, t]) => { const el = document.querySelector(`[data-${k}]`); if (el) el.textContent = t; });
  };

  // Sonuç tablosu dar ekranda kendi kabında kayar (sonuç kartı kaymaz).
  const wrap = (tbl) => { const d = document.createElement('div'); d.className = 'table-wrap'; d.append(tbl); return d; };
  const tableTek = (s) => {
    const tbl = document.createElement('table'); tbl.className = 'tbl'; tbl.id = 'kdvm-sonuc';
    tbl.innerHTML = '<thead><tr><th scope="col">Oran</th><th scope="col" class="r">Matrah</th><th scope="col" class="r">KDV</th><th scope="col" class="r">KDV dahil</th></tr></thead><tbody></tbody>';
    const tb = tbl.tBodies[0];
    s.rows.forEach((r) => { const tr = document.createElement('tr'); tr.append(td(fr(r.oran) + (r.bilinen ? ' (bilinen)' : '')), td(tl(r.matrah), 'r'), td(tl(r.kdv), 'r'), td(tl(r.toplam), 'r')); tb.append(tr); });
    const t = document.createElement('tr'); t.className = 'total'; t.append(td('Toplam'), td(tl(s.M), 'r'), td(tl(s.K), 'r'), td(tl(s.T), 'r')); tb.append(t);
    const note = document.createElement('p'); note.className = 'result-note'; note.textContent = `Sağlama: matrah + KDV = ${tl(s.T)}\u00a0TL (fark 0,00).`;
    const out = [wrap(tbl), note];
    if (s.uyari) { const w = document.createElement('div'); w.className = 'alert alert-warning'; w.textContent = s.uyari; out.push(w); }
    return out;
  };
  const tableRanges = (list) => {
    const info = document.createElement('div'); info.className = 'alert alert-info';
    info.textContent = 'Üç oranda yalnızca toplam ve KDV ile tek sonuç yoktur. Aşağıda her grubun matrahının alabileceği en düşük ve en yüksek değer var. Kesin sonuç için bir grubun değerini girin.';
    const tbl = document.createElement('table'); tbl.className = 'tbl'; tbl.id = 'kdvm-sonuc';
    tbl.innerHTML = '<thead><tr><th scope="col">Oran</th><th scope="col" class="r">En düşük matrah</th><th scope="col" class="r">En yüksek matrah</th></tr></thead><tbody></tbody>';
    list.forEach((r) => { const tr = document.createElement('tr'); tr.append(td(fr(r.oran)), td(tl(r.min), 'r'), td(tl(r.max), 'r')); tbl.tBodies[0].append(tr); });
    return [info, wrap(tbl)];
  };

  let lastToplu = [];
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #kdvmatrah-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('kdvmatrah-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['kdvmatrah-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const calc = () => {
    sync(); err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ valid();
    const mod = radio('mod'), giris = radio('giris'), sayi = mod === 'toplu' ? 2 : +radio('sayi');
    try {
      const rates = ['r1', 'r2', 'r3'].slice(0, sayi).map((k) => num(f[k].value));
      if (rates.some((r) => !(r >= 0 && r <= 100))) fail('KDV oranlarını 0 ile 100 arasında bir sayı olarak girin (ör. 10 veya 1,5).');
      if (mod === 'toplu') {
        const lines = f.satirlar.value.split(/\r?\n/).map((l) => l.trim()).filter(Boolean).slice(0, 200);
        const top = { M: 0, K: 0, m1: 0, k1: 0, m2: 0, k2: 0 }; lastToplu = [];
        totBody.replaceChildren(...lines.map((line, i) => {
          const tr = document.createElement('tr');
          const parts = line.split(/\t|;|\s+/).filter(Boolean).slice(0, 2).map(num);
          try {
            if (!val(parts[0]) || !val(parts[1])) fail('Satırda iki geçerli sayı yok.');
            const t = totals(giris, parts[0], parts[1]), s = split2(t.M, t.K, rates[0], rates[1]);
            const vals = [t.M, t.K, s.rows[0].matrah, s.rows[0].kdv, s.rows[1].matrah, s.rows[1].kdv];
            ['M', 'K', 'm1', 'k1', 'm2', 'k2'].forEach((k, j) => { top[k] += vals[j]; });
            lastToplu.push([i + 1, ...vals]);
            tr.append(td(i + 1), ...vals.map((v) => td(tl(v), 'r')), td('0,00', 'r'));
          } catch (e) {
            if (!e.user) throw e;
            const c = td(e.message + ' (' + line.slice(0, 60) + ')', 'err-text'); c.colSpan = 7; tr.append(td(i + 1), c);
          }
          return tr;
        }));
        const ft = document.createElement('tr'); ft.className = 'total';
        ft.append(td('Toplam'), ...['M', 'K', 'm1', 'k1', 'm2', 'k2'].map((k) => td(tl(r2d(top[k])), 'r')), td('0,00', 'r'));
        totFoot.replaceChildren(lines.length ? ft : '');
        return;
      }
      const a = num(f.tutar.value), k = num(f.kdv.value);
      if (a === null && k === null) return;
      if (!val(a) || !val(k)) fail('Tutarı ve KDV\'yi yalnızca rakam ve ondalık için virgülle girin (ör. 20.000,00).');
      const t = totals(giris, a, k);
      if (sayi === 2) { outTek.replaceChildren(...tableTek(split2(t.M, t.K, rates[0], rates[1]))); return; }
      if (f.bg.value !== '') {
        const bd = num(f.bd.value); if (!val(bd)) fail('Bilinen değeri girin.');
        outTek.replaceChildren(...tableTek(split3Known(t.M, t.K, rates, +f.bg.value, f.bt.value, bd)));
      } else outTek.replaceChildren(...tableRanges(ranges3(t.M, t.K, rates)));
    } catch (e) {
      if (!e.user) throw e;
      err.textContent = e.message; err.hidden = false;
      // Mesajdan hatalı alan(lar) (görünümdeki $hataAlan ile aynı); alanlar arası hatalarda ilgili tüm alanlar işaretlenir.
      const m = e.message, ok = (k, max) => { const v = num(f[k].value); return v !== null && v >= 0 && v <= max; };
      const oranK = ['r1', 'r2', 'r3'].slice(0, sayi), anahtar = (k) => ok(k, 100) ? String(Math.round(num(f[k].value) * 1e4)) : k;
      inv((m.startsWith('KDV oranlarını') || m.startsWith('KDV oranları 0 ile')) ? oranK.filter((k) => !ok(k, 100)).map((k) => f[k])
        : m.startsWith('KDV oranları birbirinden') ? oranK.filter((k) => oranK.filter((j) => anahtar(j) === anahtar(k)).length > 1).map((k) => f[k])
        : m.startsWith('Tutarı ve KDV') ? [!ok('tutar', 1e13) && f.tutar, !ok('kdv', 1e13) && f.kdv].filter(Boolean)
        : (m.startsWith('Matrah toplamı sıfırdan') || m.startsWith('Bu KDV tutarı')) ? [f.tutar, f.kdv]
        : m.startsWith('Toplam KDV negatif') ? f.kdv
        : m.startsWith('%0 oranlı grubun') ? [f.bg, f.bt]
        : m.startsWith('Bilinen değer') ? f.bd : null);
    }
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  document.querySelector('[data-csv]')?.addEventListener('click', () => {
    const r = ['r1', 'r2'].map((k) => f[k].value);
    window.Calc.csv('kdv-matrah-ayristirma.csv', [['#', 'Matrah', 'KDV', `%${r[0]} matrah`, `%${r[0]} KDV`, `%${r[1]} matrah`, `%${r[1]} KDV`], ...lastToplu.map((x) => [x[0], ...x.slice(1).map((v) => tl(v))])]);
  });
  sync();
  if (f.tutar.value || f.satirlar.value) calc();
});
