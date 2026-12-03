/* Toplu KDV Hesaplama — app/tools/toplukdv/Calculator.php ile birebir aynı hesap (views/index.php, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-toplukdv]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('toplukdv-js').textContent); } catch (_) { J = {}; }
  const AZAMI = J.AZAMI || 1000, AZAMI_KARAKTER = J.AZAMI_KARAKTER || 200000, TANINAN = J.TANINAN || [0, 1, 8, 10, 18, 20];
  const q = (k) => document.querySelector('[data-o="' + k + '"]');
  const cut = (s, n) => Array.from(s).slice(0, n).join('');
  const fr = (r) => '%' + String(Math.round(r * 100) / 100).replace('.', ',');
  const userErr = (m) => { const e = new Error(m); e.user = true; return e; };

  const amount = (s) => {
    s = String(s).replace(/(TL|TRY|₺)/gi, '').replace(/[\s  ]+/g, '');
    return s === '' ? null : C.num(s);
  };
  const rate = (s) => {
    s = String(s).replace(/%/g, '').trim();
    if (s === '') return null;
    const v = C.num(s);
    return v !== null && Number.isFinite(v) && v >= 0 && v <= 100 ? v : null;
  };
  const splitSpace = (line) => {
    const tok = line.trim().split(/\s+/).filter((t) => t !== '');
    if (tok.length <= 1) return tok;
    let last = tok.pop();
    if (tok.length && /^(TL|TRY|₺)$/i.test(last)) last = tok.pop() + last; // "1.250,50\u00a0TL"
    if (last.includes('%') && tok.length >= 1) { const t = tok.pop(); return [tok.join(' '), t, last]; }
    return [tok.join(' '), last];
  };
  const parseLine = (line, oranSutunu) => {
    const ham = cut(line, 80);
    let parts = (/[\t;]/.test(line) ? line.split(/[\t;]/) : splitSpace(line)).map((p) => p.trim());
    while (parts.length && parts[parts.length - 1] === '') parts.pop();
    const out = { ad: '', tutar: null, oran: null, hata: null, ham };
    if (!parts.length) { out.hata = 'Satırda tutar yok.'; return out; }
    const son = parts[parts.length - 1], yuzde = son.includes('%'), aday = rate(son);
    const oranVar = oranSutunu ? parts.length >= 2
      : aday !== null && parts.length >= 2 && (yuzde || (parts.length >= 3 && TANINAN.includes(aday)));
    if (oranVar) {
      parts.pop();
      if (aday === null) out.hata = 'KDV oranı okunamadı (0 ile 100 arasında olmalı, ör. 20 veya %10).';
      out.oran = aday;
    } else if (oranSutunu) out.hata = 'Oran sütunu seçili, ama satırda tutar ve oran için iki sütun yok.';
    const tutarHam = parts.pop();
    out.ad = cut(parts.join(' ').trim(), 120);
    const t = amount(tutarHam);
    if (out.hata === null) {
      if (t === null || Number.isNaN(t)) out.hata = 'Tutar okunamadı (ör. 1.250,50).';
      else if (t < 0) out.hata = 'Tutar negatif olamaz.';
      else if (t > 1e12) out.hata = 'Tutar çok büyük.';
    }
    out.tutar = out.hata === null ? t : null;
    return out;
  };
  const satir = (tutar, oran, yon) => {
    const t = C.round2(tutar);
    if (yon === 'dahil') { const m = C.round2(t / (1 + oran / 100)); return { matrah: m, kdv: C.round2(t - m), toplam: t }; }
    const k = C.round2(t * oran / 100);
    return { matrah: t, kdv: k, toplam: C.round2(t + k) };
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulama ve hesap onunla (Calculator::formul ile aynı girdiler: metin burada
  // satırlara ayrılır, geçerli satırlar liste olarak verilir); yoksa/bozuksa aşağıdaki yedek hesap. Süre sınırında form sunucuya gider.
  const FR = window.Formul ? window.Formul.arac('toplukdv') : null;
  const formul = (lines, yon, vars, oranSutunu, kisaltildi) => {
    if (!FR || !Number.isFinite(vars)) return null;
    const sayi = lines.length, kesildi = lines.length > AZAMI, rows = [], kalemler = [];
    let hatali = 0, baslik = false;
    lines.slice(0, AZAMI).forEach((line, i) => {
      const p = parseLine(line, oranSutunu);
      if (i === 0 && p.hata !== null && !/\d/.test(line)) { baslik = true; return; }
      const row = { no: rows.length + 1, ad: p.ad, ham: p.ham };
      if (p.hata !== null) { row.hata = p.hata; hatali++; } else kalemler.push({ tutar: p.tutar, oran: p.oran });
      rows.push(row);
    });
    let R;
    try { R = FR.hesapla({ yon, varsayilan_oran: vars, satir_sayisi: sayi, kalemler }); } catch (e) { const u = userErr(e.message); u.alan = e.alan ? e.alan.split(',')[0] : null; throw u; }
    const P = window.Formul.Plan;
    if (!R || !['matrah', 'kdv', 'toplam', 'gecerli'].every((k) => typeof R[k] === 'number') || !(R.satirlar instanceof P) || !(R.oran_dokumu instanceof P)) return null;
    let j = 0;
    rows.forEach((row) => { if (!row.hata) { const x = R.satirlar.satirlar[j++]; Object.assign(row, { oran: x.oran, matrah: x.matrah, kdv: x.kdv, toplam: x.toplam }); } });
    return { rows, toplam: { matrah: R.matrah, kdv: R.kdv, toplam: R.toplam }, gecerli: R.gecerli, hatali, baslik, kesildi, kisaltildi,
      gruplar: R.oran_dokumu.satirlar.map((g) => ({ oran: g.oran, adet: g.adet, matrah: g.matrah, kdv: g.kdv, toplam: g.toplam })) };
  };
  const hesapla = (metin, yon, vars, oranSutunu) => {
    // PHP ile aynı: satır sonları LF; AZAMI_KARAKTER aşılırsa sınırdaki yarım satır atılır.
    metin = metin.replace(/\r\n|\r/g, '\n');
    let kisaltildi = false;
    const chars = Array.from(metin);
    if (chars.length > AZAMI_KARAKTER) { const m = chars.slice(0, AZAMI_KARAKTER).join(''), i = m.lastIndexOf('\n'); metin = i < 0 ? '' : m.slice(0, i); kisaltildi = true; }
    let lines = metin.split('\n').map((l) => l.trim()).filter((l) => l !== '');
    const FS = formul(lines, yon, vars, oranSutunu, kisaltildi);
    if (FS) return FS;
    if (!lines.length) throw userErr('En az bir satır girin (her satırda ürün adı ve tutar).');
    const kesildi = lines.length > AZAMI; lines = lines.slice(0, AZAMI);
    const rows = [], top = { matrah: 0, kdv: 0, toplam: 0 }, gruplar = new Map();
    let gecerli = 0, hatali = 0, baslik = false;
    lines.forEach((line, i) => {
      const p = parseLine(line, oranSutunu);
      if (i === 0 && p.hata !== null && !/\d/.test(line)) { baslik = true; return; }
      const row = { no: rows.length + 1, ad: p.ad, ham: p.ham };
      if (p.hata !== null) { row.hata = p.hata; hatali++; rows.push(row); return; }
      const oran = p.oran ?? vars, s = satir(p.tutar, oran, yon);
      Object.assign(row, { oran }, s);
      ['matrah', 'kdv', 'toplam'].forEach((k) => { top[k] += s[k]; });
      const key = String(Math.round(oran * 1e4) / 1e4);
      if (!gruplar.has(key)) gruplar.set(key, { oran, adet: 0, matrah: 0, kdv: 0, toplam: 0 });
      const g = gruplar.get(key); g.adet++; ['matrah', 'kdv', 'toplam'].forEach((k) => { g[k] += s[k]; });
      gecerli++; rows.push(row);
    });
    if (!gecerli) throw userErr('Hiçbir satırda geçerli bir tutar bulunamadı. Her satırda ürün adı ve tutar olmalı (ör. Kalem 1;1.250,50).');
    ['matrah', 'kdv', 'toplam'].forEach((k) => { top[k] = C.round2(top[k]); });
    const gl = [...gruplar.values()].map((g) => ({ ...g, matrah: C.round2(g.matrah), kdv: C.round2(g.kdv), toplam: C.round2(g.toplam) })).sort((a, b) => a.oran - b.oran);
    return { rows, toplam: top, gruplar: gl, gecerli, hatali, baslik, kesildi, kisaltildi };
  };

  let last = null;
  const radio = (n) => f.querySelector('input[name="' + n + '"]:checked')?.value;
  const mk = (tag, text, cls) => { const el = document.createElement(tag); if (text !== undefined) el.textContent = text; if (cls) el.className = cls; return el; };
  const ozet = (s) => {
    const out = [];
    const tbl = mk('table', undefined, 'tbl'); tbl.id = 'toplukdv-ozet';
    tbl.innerHTML = '<caption class="sr-only">Oranlara göre toplamlar</caption><thead><tr><th scope="col">Oran</th><th scope="col" class="r">Satır</th><th scope="col" class="r">KDV hariç</th><th scope="col" class="r">KDV</th><th scope="col" class="r">KDV dahil</th></tr></thead><tbody></tbody>';
    s.gruplar.forEach((g) => { const tr = mk('tr'); tr.append(C.td(fr(g.oran)), C.td(String(g.adet), 'r'), C.td(C.tl(g.matrah), 'r'), C.td(C.tl(g.kdv), 'r'), C.td(C.tl(g.toplam), 'r')); tbl.tBodies[0].append(tr); });
    const t = mk('tr', undefined, 'total'); t.append(C.td('Toplam'), C.td(String(s.gecerli), 'r'), C.td(C.tl(s.toplam.matrah), 'r'), C.td(C.tl(s.toplam.kdv), 'r'), C.td(C.tl(s.toplam.toplam), 'r')); tbl.tBodies[0].append(t);
    out.push(tbl);
    if (s.hatali) out.push(mk('div', s.hatali + ' satır okunamadı; ayrıntı tabloda. Bu satırlar toplamlara katılmadı.', 'alert alert-warning'));
    if (s.kisaltildi) out.push(mk('div', 'Liste kısaltıldı: metin ' + AZAMI_KARAKTER.toLocaleString('tr-TR') + ' karakteri aştığı için sınırdan sonraki satırlar (yarım kalan satır dahil) hesaplanmadı.', 'alert alert-warning'));
    if (s.kesildi) out.push(mk('div', 'Yalnızca ilk ' + AZAMI + ' satır hesaplandı.', 'alert alert-warning'));
    if (s.baslik) out.push(mk('p', 'İlk satır başlık olarak atlandı.', 'result-note'));
    return out;
  };
  const bos = () => {
    q('ana').textContent = '—';
    q('ozet').replaceChildren(mk('p', 'Listeyi yapıştırın; her satırın KDV hariç, KDV ve KDV dahil tutarı ile oranlara göre toplamlar hesaplanır.', 'muted'));
    q('satirlar').replaceChildren(); q('tfoot').replaceChildren(); q('detay').hidden = true; last = null;
  };
  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül tarayıcıda süre sınırını aştı: hesap sunucuda (form gönderilir)
    clear();
    const yon = radio('yon') === 'dahil' ? 'dahil' : 'haric';
    q('baslik').textContent = yon === 'dahil' ? 'KDV hariç toplam' : 'KDV dahil toplam';
    const metin = f.satirlar.value;
    if (!metin.trim()) return bos();
    try {
      const vars = rate(f.oran.value);
      if (vars === null) { const e = userErr('Varsayılan KDV oranı 0 ile 100 arasında olmalı.'); e.alan = 'oran'; throw e; }
      const s = hesapla(metin, yon, vars, f.sutun.value === 'oran');
      last = s;
      q('ana').textContent = C.tl(yon === 'dahil' ? s.toplam.matrah : s.toplam.toplam) + '\u00a0TL';
      q('ozet').replaceChildren(...ozet(s));
      q('satirlar').replaceChildren(...s.rows.map((r) => {
        const tr = mk('tr');
        if (r.hata) { const c = C.td(r.hata + ' (' + r.ham + ')', 'err-text'); c.colSpan = 5; tr.append(C.td(String(r.no)), c); return tr; }
        tr.append(C.td(String(r.no)), C.td(r.ad), C.td(fr(r.oran), 'r'), C.td(C.tl(r.matrah), 'r'), C.td(C.tl(r.kdv), 'r'), C.td(C.tl(r.toplam), 'r'));
        return tr;
      }));
      const ft = mk('tr', undefined, 'total'); ft.append(C.td(''), C.td('Toplam'), C.td(''), C.td(C.tl(s.toplam.matrah), 'r'), C.td(C.tl(s.toplam.kdv), 'r'), C.td(C.tl(s.toplam.toplam), 'r'));
      q('tfoot').replaceChildren(ft);
      q('detay').hidden = false;
    } catch (e) {
      if (!e.user) throw e;
      bos(); err.textContent = e.message; err.hidden = false;
      const x = f.elements[e.alan || 'satirlar']; if (x) { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'toplukdv-hata-js'); }
    }
  };
  let tmr = 0;
  f.addEventListener('input', () => { clearTimeout(tmr); tmr = setTimeout(calc, 150); });
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  // Metin hücreleri: =, +, -, @ ile başlayan ad Excel'de formül sayılmasın diye ' ile öneklenir (CSV ve kopyalama).
  const guvenli = (t) => (/^[=+\-@]/.test(t) ? "'" + t : t);
  const cell = (t) => '"' + guvenli(t).replace(/"/g, '""') + '"';
  document.querySelector('[data-tkdv-kopyala]')?.addEventListener('click', async (e) => {
    if (!last) return;
    const TAB = '\t';
    const temiz = (t) => guvenli(String(t)).replace(/[\t\r\n]+/g, ' ');
    const rows = [['#', 'Ürün', 'Oran', 'KDV hariç', 'KDV', 'KDV dahil'].join(TAB)];
    last.rows.forEach((r) => rows.push((r.hata ? [r.no, temiz(r.hata + ' ' + r.ham), '', '', '', ''] : [r.no, temiz(r.ad), fr(r.oran), C.tl(r.matrah), C.tl(r.kdv), C.tl(r.toplam)]).join(TAB)));
    rows.push(['', 'Toplam', '', C.tl(last.toplam.matrah), C.tl(last.toplam.kdv), C.tl(last.toplam.toplam)].join(TAB));
    const b = e.currentTarget, eski = b.textContent;
    let ok = false; try { await navigator.clipboard.writeText(rows.join('\r\n')); ok = true; } catch (_) { ok = false; }
    b.textContent = ok ? 'Kopyalandı' : 'Kopyalanamadı'; setTimeout(() => { b.textContent = eski; }, 1500);
  });
  document.querySelector('[data-csv]')?.addEventListener('click', () => {
    if (!last) return;
    const rows = [['#', 'Ürün', 'Oran', 'KDV hariç', 'KDV', 'KDV dahil']];
    last.rows.forEach((r) => rows.push(r.hata ? [r.no, cell(r.hata + ' ' + r.ham), '', '', '', '']
      : [r.no, cell(r.ad), fr(r.oran), C.tl(r.matrah), C.tl(r.kdv), C.tl(r.toplam)]));
    rows.push(['', 'Toplam', '', C.tl(last.toplam.matrah), C.tl(last.toplam.kdv), C.tl(last.toplam.toplam)]);
    C.csv('toplu-kdv.csv', rows);
  });
  if (f.satirlar.value.trim()) calc();
});
