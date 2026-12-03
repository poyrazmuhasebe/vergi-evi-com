/* Defter Tutma Usulü ve Sınıf Tespiti — app/tools/defterusulu/Calculator.php ile birebir aynı karar. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-defterusulu]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('defterusulu-js').textContent); } catch (_) { J = {}; }
  const HAD = J.hadler || {}, KARAR = J.karar || {}, MESAJ = J.mesaj || {}, HATA_ALAN = J.hataAlan || {};
  const AZAMI = 1e13, ALANLAR = ['alis', 'satis', 'hasilat'];
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const show = (k, on) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.hidden = !on; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const hata = (k) => { const e = new Error(MESAJ[k]); e.alan = HATA_ALAN[k]; return e; };
  const tutar = (s) => { if (s === '') return 0; const v = C.num(s); return v !== null && Number.isFinite(v) && Math.abs(v) <= 1e18 ? v : -1; };

  // Calculator::formulGirdisi karşılığı
  const girdi = (tur, sinif, faaliyet, yil, yillar) => {
    const g = { tur, sinif, faaliyet, yil };
    for (let i = 0; i < 3; i++) {
      const y = yillar[i], h = HAD[String(yil - i)] || null;
      g['girildi_' + i] = y.girildi ? 1 : 0; g['alis_' + i] = y.alis; g['satis_' + i] = y.satis; g['hasilat_' + i] = y.hasilat;
      g['had_alis_' + i] = h ? h.alis : 0; g['had_satis_' + i] = h ? h.satis : 0; g['had_hasilat_' + i] = h ? h.hasilat : 0; g['had_karma_' + i] = h ? h.karma : 0;
    }
    return g;
  };
  const oran = (fa, g, i) => (fa === 'alimsatim' ? Math.max(g['alis_' + i] / g['had_alis_' + i], g['satis_' + i] / g['had_satis_' + i])
    : (fa === 'hizmet' ? g['hasilat_' + i] / g['had_hasilat_' + i] : (5 * g['hasilat_' + i] + g['satis_' + i]) / g['had_karma_' + i]));
  // Calculator::kod karşılığı (yedek)
  const kod = (g) => {
    const gercek = g.tur === 'gercek';
    const ok = (i) => g['alis_' + i] >= 0 && g['satis_' + i] >= 0 && g['hasilat_' + i] >= 0 && Math.max(g['alis_' + i], g['satis_' + i], g['hasilat_' + i]) <= AZAMI;
    if (gercek && g.girildi_0 !== 1) throw hata(1);
    [[2, 0], [3, 1], [4, 2]].forEach(([k, i]) => { if (gercek && g['girildi_' + i] === 1 && !ok(i)) throw hata(k); });
    [[5, 0], [6, 1], [7, 2]].forEach(([k, i]) => { if (gercek && g['girildi_' + i] === 1 && !(g['had_alis_' + i] > 0)) throw hata(k); });
    const q = [0, 1, 2].map((i) => (gercek && g['girildi_' + i] === 1 ? oran(g.faaliyet, g, i) : 0));
    const iki = g.girildi_1 === 1, uc = iki && g.girildi_2 === 1;
    let karar;
    if (g.tur === 'sirket') karar = 1; else if (g.tur === 'serbest') karar = 5; else if (g.tur === 'basit') karar = 6;
    else if (g.sinif === 'isletme') karar = q[0] > 1.2 ? 2 : (q[0] > 1 && iki && q[1] > 1 ? 3 : 4);
    else karar = q[0] < 0.8 ? 7 : (q[0] < 1 && uc && q[1] < 1 && q[2] < 1 ? 8 : 9);
    return { karar, oran0: q[0], oran1: q[1], oran2: q[2], uygulamaYili: g.yil + 1 };
  };
  const FR = window.Formul ? window.Formul.arac('defterusulu') : null;
  const hesapla = (g) => {
    if (FR) {
      let R;
      try { R = FR.hesapla(g); } catch (e) {
        const k = Object.keys(MESAJ).find((x) => MESAJ[x] === e.message);
        const x = new Error(e.message); x.alan = e.alan || (k ? HATA_ALAN[k] : 'alis_0'); throw x;
      }
      if (R && ['karar', 'oran0', 'oran1', 'oran2', 'uygulamaYili'].every((k) => typeof R[k] === 'number') && KARAR[R.karar] && Number.isInteger(R.karar)) return R;
    }
    return kod(g);
  };
  const baslik = (r) => {
    const u = String(r.uygulamaYili);
    return ({ 1: 'Bilanço esası (zorunlu)', 2: u + ' yılından itibaren bilanço esası (zorunlu)', 3: u + ' yılından itibaren bilanço esası (zorunlu)',
      4: 'İşletme hesabı devam eder', 5: 'Kapsam dışı', 6: 'Kapsam dışı', 7: u + ' yılından itibaren işletme hesabına geçebilirsiniz',
      8: u + ' yılından itibaren işletme hesabına geçebilirsiniz' })[r.karar] || 'Bilanço esası devam eder';
  };
  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const fail = (e) => {
    err.textContent = e.message; err.hidden = false;
    const x = f.elements[e.alan];
    if (x) { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'defterusulu-hata-js'); }
  };
  const tbody = root.querySelector('[data-o="dokum"]');
  const bos = (metin) => {
    out('baslik', '—'); out('gerekce', metin); tbody.textContent = ''; ['dokumKap', 'ilkAsim', 'teyit', 'bitmedi'].forEach((k) => show(k, false));
  };

  const calc = () => {
    if (FR && FR.sunucuda) return;
    clear();
    const tur = radio('tur') || 'gercek', sinif = radio('sinif') || 'isletme', faaliyet = radio('faaliyet') || 'alimsatim';
    const yil = parseInt(f.yil.value, 10);
    f.querySelectorAll('[data-gercek]').forEach((x) => { x.hidden = tur !== 'gercek'; });
    f.querySelectorAll('[data-yil]').forEach((x) => { x.textContent = String(yil - parseInt(x.dataset.yil, 10)); });
    const ham = [0, 1, 2].map((i) => ALANLAR.map((k) => f.elements[k + '_' + i].value.trim()));
    if (tur === 'gercek' && !ham.some((r) => r.some((v) => v !== ''))) return bos('Mükellef türünü ve iş hacmini girin.');
    const yillar = ham.map((r) => ({ girildi: r.some((v) => v !== ''), alis: tutar(r[0]), satis: tutar(r[1]), hasilat: tutar(r[2]) }));
    const g = girdi(tur, sinif, faaliyet, yil, yillar);
    let r;
    try { r = hesapla(g); } catch (e) { if (!e.alan) throw e; bos('—'); fail(e); return; }
    out('baslik', baslik(r)); out('gerekce', KARAR[r.karar]);
    tbody.textContent = '';
    const teyitsiz = [];
    if (tur === 'gercek') {
      for (let i = 0; i < 3; i++) {
        const h = HAD[String(yil - i)];
        if (!yillar[i].girildi || !h) continue;
        if (!h.teyit) teyitsiz.push(yil - i);
        const y = yillar[i], satirlar = faaliyet === 'alimsatim' ? [['Alış', y.alis, h.alis], ['Satış', y.satis, h.satis]]
          : (faaliyet === 'hizmet' ? [['Hasılat', y.hasilat, h.hasilat]] : [['Karma', 5 * y.hasilat + y.satis, h.karma]]);
        satirlar.forEach(([olcut, t, had]) => {
          const tr = document.createElement('tr');
          [String(yil - i), olcut, C.tl(t), C.tl(had), '%' + C.fmt(t / had * 100, 2)].forEach((v, j) => {
            const td = document.createElement('td'); if (j > 1) td.className = 'r'; td.textContent = v; tr.appendChild(td);
          });
          tbody.appendChild(tr);
        });
      }
    }
    show('dokumKap', tbody.children.length > 0);
    show('ilkAsim', r.karar === 4 && r.oran0 > 1); out('ilkAsimYil', String(r.uygulamaYili));
    show('teyit', teyitsiz.length > 0); out('teyitYil', teyitsiz.join(', '));
    show('bitmedi', tur === 'gercek' && (root.dataset.bugun || '') <= yil + '-12-31');
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
