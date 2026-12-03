/* yasalfaiz aracı istemci hesabı — app/tools/yasalfaiz/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="yasalfaiz-js"> bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const J = JSON.parse(document.getElementById('yasalfaiz-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // app/tools/yasalfaiz/Calculator.php ile birebir aynı hesap.
  const root = document.querySelector('[data-yasalfaiz]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const body = document.querySelector('[data-plan]'), foot = document.querySelector('[data-plan-foot]'), wrap = document.querySelector('[data-plan-wrap]');
  let P = { yasal: [], avans: [], ttk: [] }; try { P = JSON.parse(document.getElementById('yf-veri').textContent); } catch (_) { /* boş tablo: hesap hata verir */ }
  const TODAY = root.dataset.bugun, YIL_7589 = J.YIL_7589, KATSAYI = J.KATSAYI, ESIK = J.ESIK;
  const TTK = {}; P.ttk.forEach((r) => { TTK[r[0]] = [r[1], r[2]]; });
  const DAY = 86400000;
  const p4 = (n) => String(n).padStart(4, '0');
  const dn = (s) => Date.UTC(+s.slice(0, 4), +s.slice(5, 7) - 1, +s.slice(8, 10)) / DAY;
  const iso = (n) => new Date(n * DAY).toISOString().slice(0, 10);
  const dmy = (s) => s.slice(8, 10) + '.' + s.slice(5, 7) + '.' + s.slice(0, 4);
  const okIso = (s) => { const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s); return !!m && +m[1] >= 1900 && +m[1] <= 2100 && iso(dn(s)) === s; };
  const r4 = (n) => Math.round((n + Number.EPSILON) * 10000) / 10000;
  const valid = (n, min, max = 1e13) => n !== null && Number.isFinite(n) && n >= min && n <= max;
  const oranAt = (t, s, col) => { let v = null; t.forEach((r) => { if (r[0] <= s) v = r[col]; }); return v; };
  const fark = (a, b) => Math.abs(a - b) >= ESIK - 1e-9;
  const ttkYil = (y) => { let v = P.ttk.length ? [P.ttk[0][1], P.ttk[0][2]] : null; P.ttk.forEach((r) => { if (r[0] <= y) v = [r[1], r[2]]; }); return v; };
  const ticariTablo = (y0, y1) => {
    const out = [];
    for (let y = y0; y <= y1; y++) {
      const r31 = p4(y - 1) + '-12-31', h1 = oranAt(P.avans, r31, 2);
      if (h1 === null) continue;
      const r30 = p4(y) + '-06-30', v30 = +oranAt(P.avans, r30, 2);
      out.push({ yil: y, h1, h2: fark(v30, h1) ? v30 : h1, t1: r31 > TODAY, t2: r30 > TODAY });
    }
    return out;
  };
  const yasalDonemler = (y1) => {
    const out = P.yasal.map((r) => [r[0], r[1], false, 'kanuni']);
    const son = +P.yasal[P.yasal.length - 1][0].slice(0, 4);
    for (let y = Math.max(son + 1, YIL_7589); y <= y1; y++) {
      const r31 = p4(y - 1) + '-12-31', b = oranAt(P.avans, r31, 1);
      if (b === null) continue;
      const r30 = p4(y) + '-06-30', v30 = +oranAt(P.avans, r30, 1);
      out.push([p4(y) + '-01-01', r4(b * KATSAYI), r31 > TODAY, 'kanuni']);
      out.push([p4(y) + '-07-01', r4((fark(v30, b) ? v30 : b) * KATSAYI), r30 > TODAY, 'kanuni']);
    }
    return out;
  };
  const birlestir = (d) => { const out = []; d.forEach((s) => { const l = out[out.length - 1]; if (l && Math.abs(l[1] - s[1]) < 1e-9 && l[2] === s[2] && l[3] === s[3]) return; out.push(s); }); return out; };
  const donemAt = (d, s) => { let v = null; d.forEach((x) => { if (x[0] <= s) v = x; }); return v; };
  const yuksek = (a, b) => {
    const pts = [...new Set(a.map((x) => x[0]).concat(b.map((x) => x[0])))].sort();
    const out = [];
    pts.forEach((p) => { const x = donemAt(a, p), y = donemAt(b, p); const s = y !== null && (x === null || y[1] > x[1] + 1e-9) ? y : x; if (s !== null) out.push([p, s[1], s[2], s[3]]); });
    return out;
  };
  const H = (m, a) => ({ m, a });
  const hesapla = (g) => {
    const a = g.anapara;
    if (a === null) throw H('Anapara tutarını girin.', ['anapara']);
    if (!valid(a, 0.01)) throw H('Anaparayı rakamla girin (ör. 100.000,00); 0\'dan büyük olmalıdır.', ['anapara']);
    const tur = g.tur, yontem = g.yontem;
    if (!['kanuni', 'ticari', 'ttk1530', 'sabit'].includes(tur)) throw H('Faiz türünü seçin.', ['tur']);
    if (tur === 'ticari' && !['kanun', 'tcmb'].includes(yontem)) throw H('Ticari temerrüt faizinde oran uygulamasını seçin.', ['yontem']);
    if (tur === 'sabit' && !valid(g.oran, 0.0001, 1000)) throw H('Yıllık faiz oranını girin (ör. 45 veya 39,75); 0\'dan büyük, en fazla 1.000 olmalıdır.', ['oran']);
    if (!['haric', 'dahil'].includes(g.gun)) throw H('Gün sayımı seçeneğini seçin.', ['gun']);
    if (!['365', 'gercek'].includes(g.yil)) throw H('Yıl esasını seçin.', ['yil']);
    const okB = okIso(g.baslangic), okE = okIso(g.bitis);
    if (!okB || !okE) throw H('Başlangıç ve bitiş tarihini seçin (1900–2100).', [!okB && 'baslangic', !okE && 'bitis'].filter(Boolean));
    const first = dn(g.baslangic) + (g.gun === 'dahil' ? 0 : 1), last = dn(g.bitis);
    if (last < first) throw H('Bitiş tarihi başlangıç tarihinden sonra olmalıdır.', ['baslangic', 'bitis']);
    const firstIso = iso(first), y1 = +g.bitis.slice(0, 4);
    if (!P.yasal.length || !P.avans.length || !P.ttk.length) throw H('Oran tabloları yüklenemedi; sayfayı yenileyin.', []);
    const alt = tur === 'kanuni' ? [P.yasal[0][0], 'Kanuni faiz oran tablosu']
      : tur === 'ticari' && yontem === 'kanun' ? [p4(+P.avans[0][0].slice(0, 4) + 1) + '-01-01', 'Ticari temerrüt faizi tablosu']
        : tur === 'ticari' ? [P.avans[0][0], 'TCMB avans oranı tablosu']
          : tur === 'ttk1530' ? [p4(P.ttk[0][0]) + '-01-01', 'TTK 1530 oran tablosu'] : null;
    if (alt !== null && firstIso < alt[0]) throw H(alt[1] + ' ' + dmy(alt[0]) + ' tarihinden başlıyor; daha eski başlangıç tarihleri için hesap yapılamaz (seçilen gün sayımında ilk faiz günü ' + dmy(firstIso) + ').', ['baslangic']);
    const uyarilar = []; let giderim = null, d;
    if (tur === 'kanuni') d = yasalDonemler(y1);
    else if (tur === 'ticari') {
      if (yontem === 'kanun') {
        d = [];
        ticariTablo(+firstIso.slice(0, 4), y1).forEach((r) => { d.push([p4(r.yil) + '-01-01', r.h1, r.t1, 'avans'], [p4(r.yil) + '-07-01', r.h2, r.t2, 'avans']); });
      } else {
        d = P.avans.map((r) => [r[0], r[2], r[0] > TODAY, 'avans']);
        const ertesi = iso(dn(TODAY) + 1);
        if (!P.avans.some((r) => r[0] === ertesi) && ertesi > P.avans[0][0]) {
          d.push([ertesi, +oranAt(P.avans, ertesi, 2), true, 'avans']);
          d.sort((x, y) => (x[0] < y[0] ? -1 : x[0] > y[0] ? 1 : 0));
        }
      }
      d = yuksek(d, yasalDonemler(y1));
    } else if (tur === 'ttk1530') {
      d = [];
      for (let y = +firstIso.slice(0, 4); y <= y1; y++) d.push([p4(y) + '-01-01', ttkYil(y)[0], !(y in TTK), 'ttk']);
      const gy = +firstIso.slice(0, 4);
      giderim = { yil: gy, tutar: ttkYil(gy)[1], tahmini: !(gy in TTK) };
    } else d = [[firstIso, g.oran, false, 'sabit']];
    d = birlestir(d);
    const gercek = g.yil === 'gercek', rows = []; let toplam = 0;
    for (let k = 0; k < d.length; k++) {
      let s = Math.max(first, dn(d[k][0]));
      const e = Math.min(last, k + 1 < d.length ? dn(d[k + 1][0]) - 1 : last);
      while (s <= e) {
        const y = +iso(s).slice(0, 4);
        const son = gercek ? Math.min(e, dn(p4(y) + '-12-31')) : e;
        const esas = gercek && new Date(Date.UTC(y, 1, 29)).getUTCMonth() === 1 ? 366 : 365;
        const gun = son - s + 1, faiz = C.round2(a * d[k][1] * gun / (100 * esas));
        toplam += faiz;
        rows.push({ baslangic: dmy(iso(s)), bitis: dmy(iso(son)), gun, esas, oran: d[k][1], faiz, tahmini: d[k][2], kaynak: d[k][3] });
        s = son + 1;
      }
    }
    toplam = C.round2(toplam);
    if (rows.some((r) => r.tahmini)) {
      uyarilar.push(tur === 'kanuni' ? '(*) işaretli dönemlerin kanuni faiz oranı hesap tarihinde henüz kesinleşmedi. 7589 sayılı Kanun\'a göre oran, önceki yılın 31 Aralık günkü TCMB reeskont oranının %80\'idir (30 Haziran\'da 5 puan veya daha çok değişirse ikinci yarıda o oranın %80\'i); bu dönemler bilinen son reeskont oranıyla tahmini hesaplandı.'
        : tur === 'ticari' ? (yontem === 'kanun' ? '(*) işaretli dönemlerin ticari temerrüt faizi oranı hesap tarihinde henüz kesinleşmedi (önceki yılın 31 Aralık veya o yılın 30 Haziran avans oranına bağlı); bilinen son avans oranıyla tahmini hesaplandı.'
          : '(*) işaretli günler hesap tarihinden sonradır; TCMB avans oranı bu sürede değişebilir, bilinen son oran kullanıldı.')
          : tur === 'ttk1530' ? '(*) işaretli yılların TTK 1530 oranı tabloda yok; bilinen son yılın oranı kullanıldı. TCMB yeni oranı her yıl ocak başında ilan eder.' : '');
    }
    if (tur === 'ticari' && yontem === 'tcmb') uyarilar.push('Bu seçenekte avans oranı TCMB\'nin her değişikliğinden itibaren uygulandı. 3095 md. 2/2 ise yılda iki dönem öngörür (önceki yılın 31 Aralık oranı; 30 Haziran\'da 5 puan veya daha çok fark varsa ikinci yarıda o oran), bu nedenle sonuç kanun kuralına göre yapılan hesaptan farklı olabilir.');
    if (tur === 'ticari' && rows.some((r) => r.kaynak === 'kanuni')) uyarilar.push('Bazı dönemlerde kanuni faiz oranı avans oranından yüksek olduğu için o dönemlerde kanuni faiz uygulandı (3095 md. 2).');
    return { rows, anapara: a, toplamGun: last - first + 1, toplamFaiz: toplam, toplam: C.round2(a + toplam), uyarilar, giderim, tur, yontem };
  };

  const TUR = { kanuni: 'Kanuni (yasal) faiz', ticari: 'Ticari temerrüt faizi (avans)', ttk1530: 'TTK 1530 geç ödeme faizi', sabit: 'Sabit oran' };
  const YONTEM = { kanun: 'kanuni 6 aylık kural', tcmb: 'TCMB değişiklik tarihleri' };
  const pct = (n) => '%' + n.toLocaleString('tr-TR', { maximumFractionDigits: 4 });
  const satir = (r, tur) => pct(r.oran) + (r.tahmini ? ' *' : '') + (tur === 'ticari' && r.kaynak === 'kanuni' ? ' (kanuni)' : '');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => { const x = f.elements[n]; return x && x[0] ? x[0].closest('[role="radiogroup"]') : x; };
  const fld = (n) => (['tur', 'yontem', 'gun', 'yil'].includes(n) ? radio(n) : f.elements[n]);
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('yasalfaiz-hata'));
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['yasalfaiz-hata-js'].concat(strip(x)).join(' ')); };
  const clearInv = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const dd = strip(x); dd.length ? x.setAttribute('aria-describedby', dd.join(' ')) : x.removeAttribute('aria-describedby'); });
  // Seçime bağlı alanlar: JS kapalıyken hepsi görünür kalır.
  const toggle = () => { const t = f.elements.tur.value; root.querySelectorAll('[data-only]').forEach((el) => { el.hidden = el.dataset.only !== t; }); };
  let last = null;
  const reset = () => {
    last = null;
    root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; });
    out('giderimEtiket', 'Asgari giderim tutarı'); root.querySelector('[data-giderim]').hidden = true;
    out('esas', f.elements.yil.value === 'gercek' ? '365 veya 366' : '365');
    root.querySelector('[data-uyari]').replaceChildren();
    body.replaceChildren(); foot.replaceChildren(); wrap.hidden = true;
  };
  const calc = (zorunlu) => {
    err.hidden = true; root.querySelectorAll('[data-ssr-err]').forEach((el) => { el.hidden = true; }); clearInv();
    if (!zorunlu && !f.anapara.value.trim()) return reset();
    const tur = f.elements.tur.value;
    const g = { anapara: C.num(f.anapara.value), tur, yontem: f.elements.yontem.value, oran: tur === 'sabit' ? C.num(f.oran.value) : null,
      baslangic: f.baslangic.value.trim(), bitis: f.bitis.value.trim(), gun: f.elements.gun.value, yil: f.elements.yil.value };
    let s;
    try { s = hesapla(g); } catch (x) {
      if (!x || !x.m) throw x;
      reset(); err.textContent = x.m; err.hidden = false; x.a.forEach((n) => inv(fld(n))); return;
    }
    out('toplamFaiz', C.tl(s.toplamFaiz) + '\u00a0TL'); out('toplamFaiz2', C.tl(s.toplamFaiz) + '\u00a0TL');
    out('tur', TUR[s.tur] + (s.tur === 'ticari' ? ' — ' + YONTEM[s.yontem] : ''));
    out('anapara', C.tl(s.anapara) + '\u00a0TL'); out('toplamGun', s.toplamGun.toLocaleString('tr-TR') + ' gün'); out('toplam', C.tl(s.toplam) + '\u00a0TL');
    out('esas', g.yil === 'gercek' ? '365 veya 366' : '365');
    const gr = root.querySelector('[data-giderim]');
    if (s.giderim) { out('giderimEtiket', 'Asgari giderim tutarı (' + s.giderim.yil + (s.giderim.tahmini ? ' *' : '') + '; toplama eklenmedi)'); out('giderim', C.tl(s.giderim.tutar) + '\u00a0TL'); gr.hidden = false; } else { out('giderimEtiket', 'Asgari giderim tutarı'); out('giderim', '—'); gr.hidden = true; }
    root.querySelector('[data-uyari]').replaceChildren(...s.uyarilar.map((u) => { const el = document.createElement('p'); el.className = 'alert alert-info'; el.setAttribute('role', 'note'); el.textContent = u; return el; }));
    body.replaceChildren(...s.rows.map((r) => { const tr = document.createElement('tr'); tr.append(C.td(r.baslangic), C.td(r.bitis), C.td(String(r.gun), 'r'), C.td(String(r.esas), 'r'), C.td(satir(r, s.tur), 'r'), C.td(C.tl(r.faiz), 'r')); return tr; }));
    const ft = document.createElement('tr'); ft.className = 'total';
    const c1 = C.td('Toplam'); c1.colSpan = 2; const c2 = C.td(''); c2.colSpan = 2;
    ft.append(c1, C.td(String(s.toplamGun), 'r'), c2, C.td(C.tl(s.toplamFaiz), 'r')); foot.replaceChildren(ft);
    wrap.hidden = false;
    last = s;
  };
  f.addEventListener('input', () => calc(false));
  f.addEventListener('change', (e) => { if (e.target.name === 'tur') toggle(); calc(false); });
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(true); });
  root.querySelector('[data-csv]').addEventListener('click', () => {
    if (!last) calc(true); if (!last) return;
    C.csv('faiz-dokumu.csv', [['Başlangıç', 'Bitiş', 'Gün', 'Yıl esası', 'Yıllık oran', 'Faiz'], ...last.rows.map((r) => [r.baslangic, r.bitis, r.gun, r.esas, satir(r, last.tur), C.tl(r.faiz)]), ['Toplam', '', last.toplamGun, '', '', C.tl(last.toplamFaiz)]]);
  });
  toggle();
  if (f.anapara.value.trim()) calc(false);
});
