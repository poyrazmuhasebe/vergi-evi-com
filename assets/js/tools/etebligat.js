/* e-Tebligat süre hesabı — app/tools/etebligat/Calculator.php ile birebir aynı kurallar (tatil listesi: isgunu aracıyla aynı). */
(() => {
  'use strict';
  const root = document.querySelector('[data-etebligat]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), notlar = root.querySelector('[data-notlar]'), govde = root.querySelector('[data-satirlar]');
  let J = {}; try { J = JSON.parse(document.getElementById('etebligat-js').textContent || '{}') || {}; } catch (_) { J = {}; }
  const B = J.bayramlar || {}, P = J.params || { gun: 5, sureler: [], ara: [7, 20, 8, 31, 7], mali: [7, 1, 7, 20, 7, 5] }, ADLAR = J.adlar || {};
  const GUN = ['', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const RE = /^(\d{4})-(\d{2})-(\d{2})$/;
  const dnum = (s) => { const m = RE.exec(s || ''); if (!m) return null; const y = +m[1], mo = +m[2], g = +m[3], d = new Date(Date.UTC(y, mo - 1, g)); if (d.getUTCFullYear() !== y || d.getUTCMonth() !== mo - 1 || d.getUTCDate() !== g || y < 1950 || y > 2100) return null; return Date.UTC(y, mo - 1, g) / 86400000; };
  const iso = (n) => new Date(n * 86400000).toISOString().slice(0, 10);
  const ekle = (t, n) => iso(dnum(t) + n);
  const dow = (t) => { const w = new Date(dnum(t) * 86400000).getUTCDay(); return w === 0 ? 7 : w; };
  const kur = (y, a, g) => new Date(Date.UTC(y, a - 1, g)).toISOString().slice(0, 10); // mktime gibi taşar
  const metin = (t) => t.slice(8, 10) + '.' + t.slice(5, 7) + '.' + t.slice(0, 4) + ' ' + GUN[dow(t)];
  // Isgunu\Calculator::tatiller (isgunu.js ile aynı)
  const tatiller = (yil) => {
    const t = {}, y = String(yil).padStart(4, '0');
    const e = (d, ad, v) => { t[d] = t[d] ? [t[d][0] + ' / ' + ad, Math.min(t[d][1], v)] : [ad, v]; };
    e(y + '-01-01', 'Yılbaşı', 0); e(y + '-04-23', 'Ulusal Egemenlik ve Çocuk Bayramı', 0); e(y + '-05-01', 'Emek ve Dayanışma Günü', 0);
    e(y + '-05-19', 'Atatürk\'ü Anma, Gençlik ve Spor Bayramı', 0);
    if (yil >= 2017) e(y + '-07-15', 'Demokrasi ve Millî Birlik Günü', 0);
    e(y + '-08-30', 'Zafer Bayramı', 0); e(y + '-10-28', 'Cumhuriyet Bayramı arifesi (öğleden sonra)', 0.5); e(y + '-10-29', 'Cumhuriyet Bayramı', 0);
    const b = B[yil] || {};
    [['ramazan', 'Ramazan Bayramı', 3], ['kurban', 'Kurban Bayramı', 4]].forEach(([k, ad, sure]) => {
      const ilk = dnum(b[k]); if (ilk === null) return;
      e(iso(ilk - 1), ad + ' arifesi (öğleden sonra)', 0.5);
      for (let i = 0; i < sure; i++) e(iso(ilk + i), ad + ' ' + (i + 1) + '. gün', 0);
    });
    return t;
  };
  const isGunu = (t, tatil, cmt) => {
    let g = t;
    for (let i = 1; i <= 20; i++) { g = ekle(t, i - 1); const w = dow(g); if (!(w === 7 || (w === 6 && cmt) || tatil.has(g))) break; }
    return g;
  };
  // Calculator::kod
  const kod = (g) => {
    const y = +g.iletim.slice(0, 4);
    if (!(y >= 2010 && y <= 2098)) { throw new Error('İletim tarihi 2010 ile 2098 arasında olmalı.'); }
    const tatil = new Set(g.tatiller.map((r) => r.tarih)), cmt = g.cumartesi_tatil === 'evet', teblig = ekle(g.iletim, Math.floor(P.gun));
    const mt = g.mali_tatil === 'evet', ty = +teblig.slice(0, 4), M = P.mali, mtYasal = kur(ty, Math.trunc(M[0]), Math.trunc(M[1])), onceki = ekle(mtYasal, -1);
    const mtBas = isGunu(onceki, tatil, cmt) !== onceki ? ekle(isGunu(mtYasal, tatil, cmt), 1) : mtYasal, mtBit = kur(ty, Math.trunc(M[2]), Math.trunc(M[3]));
    const tebligTatilde = mt && mtBas <= teblig && teblig <= mtBit, gf = (a, b) => dnum(b) - dnum(a);
    const rows = []; let ilk = null;
    P.sureler.forEach(([k, gun0, ara, belge, mtTur]) => {
      const gun = Math.floor(gun0), ilgili = belge === g.belge, ham = ekle(teblig, gun), mtVar = mt && mtTur !== 'yok';
      let mtHam = ham;
      if (mtVar && tebligTatilde) mtHam = ekle(mtBit, gun);
      else if (mtVar && mtTur === 'dava' && teblig < mtBas && mtBas <= ham) mtHam = ekle(ham, gf(mtBas, mtBit) + 1);
      else if (mtVar && mtTur === 'basvuru' && mtBas <= ham && ham <= mtBit) mtHam = ekle(mtBit, Math.floor(M[4]));
      const son6 = ekle(mtBit, Math.floor(M[5])), mtSon = mtVar && mtBit < mtHam && mtHam <= son6 ? son6 : mtHam, hy = +mtSon.slice(0, 4);
      const bas = kur(hy, Math.trunc(P.ara[0]), Math.trunc(P.ara[1])), bit = kur(hy, Math.trunc(P.ara[2]), Math.trunc(P.ara[3]));
      const icinde = ara === 1 && bas <= mtSon && mtSon <= bit, araSon = icinde ? ekle(bit, Math.floor(P.ara[4])) : mtSon;
      const son = ilgili ? isGunu(araSon, tatil, cmt) : araSon;
      rows.push({ kod: k, gun_sayisi: gun, ilgili, ham_son: ham, mt_son: mtSon, ara_icinde: icinde, ara_son: araSon, son_gun: son });
      if (ilgili && ilk === null) ilk = son;
    });
    return { teblig_tarihi: teblig, teblig_tatil: isGunu(teblig, tatil, cmt) !== teblig ? 1 : 0, ilk_son_gun: ilk, sureler: rows };
  };
  const FR = window.Formul ? window.Formul.arac('etebligat') : null;
  const formul = (g) => {
    if (!FR) return null;
    const c = FR.hesapla(g, C.params); // DogrulamaHatasi fırlatır
    if (!c || typeof c.teblig_tarihi !== 'string' || typeof c.teblig_tatil !== 'number' || !(c.sureler instanceof window.Formul.Plan)
      || !(c.ilk_son_gun === null || typeof c.ilk_son_gun === 'string')) return null;
    const rows = [];
    for (const s of c.sureler.satirlar) {
      const r = { kod: s.kod, gun_sayisi: s.gun_sayisi, ilgili: s.ilgili, ham_son: s.ham_son, mt_son: s.mt_son, ara_icinde: s.ara_icinde, ara_son: s.ara_son, son_gun: s.son_gun };
      if (typeof r.kod !== 'string' || typeof r.gun_sayisi !== 'number' || typeof r.ilgili !== 'boolean' || typeof r.ham_son !== 'string' || typeof r.mt_son !== 'string'
        || typeof r.ara_icinde !== 'boolean' || typeof r.ara_son !== 'string' || typeof r.son_gun !== 'string') return null;
      rows.push(r);
    }
    return { teblig_tarihi: c.teblig_tarihi, teblig_tatil: c.teblig_tatil, ilk_son_gun: c.ilk_son_gun, sureler: rows };
  };
  const td = (parcalar) => { const el = document.createElement('td'); parcalar.forEach((p, i) => { if (p === null) return; if (i) el.append(document.createElement('br')); el.append(p); }); return el; };
  const etiket = (tag, txt, cls) => { const e = document.createElement(tag); e.textContent = txt; if (cls) e.className = cls; return e; };
  const temizle = () => { out('teblig', '—'); notlar.replaceChildren(); const tr = document.createElement('tr'); const c = etiket('td', '—'); c.colSpan = 3; tr.append(c); govde.replaceChildren(tr); };

  const calc = () => {
    C.clearErrors(f);
    temizle();
    const iletim = f.iletim.value.trim();
    if (dnum(iletim) === null) { C.markErrors(f, 'iletim', 'İletim tarihini geçerli biçimde seçin.'); return; }
    const y = +iletim.slice(0, 4), yillar = [y, y + 1].map((yy) => [yy, tatiller(yy)]);
    const g = { iletim, belge: ['ihbarname', 'odeme_emri', 'idari'].includes(f.belge.value) ? f.belge.value : 'ihbarname', cumartesi_tatil: f.cumartesi.checked ? 'evet' : 'hayir',
      mali_tatil: f.mali_yok.checked ? 'hayir' : 'evet',
      tatiller: yillar.flatMap(([, t]) => Object.keys(t).sort().filter((k) => t[k][1] < 0.5).map((k) => ({ tarih: k }))) };
    let r;
    try { r = formul(g) || kod(g); } catch (e) { C.markErrors(f, 'iletim', e.message); return; }
    out('teblig', metin(r.teblig_tarihi));
    // Calculator::sunum
    const yarim = new Set(); yillar.forEach(([, t]) => Object.keys(t).forEach((k) => { if (t[k][1] >= 0.5) yarim.add(k); }));
    let arifeli = false; const trs = [];
    r.sureler.filter((s) => s.ilgili).forEach((s) => {
      const [ad, dayanak] = ADLAR[s.kod] || [s.kod, ''], ac = [];
      if (s.mt_son !== s.ham_son) ac.push('mali tatil nedeniyle ' + metin(s.ham_son) + ' yerine (5604 s. K. md. 1)');
      if (s.ara_icinde) ac.push('adli ara verme nedeniyle uzadı (İYUK md. 8/3)');
      if (s.son_gun !== s.ara_son) ac.push(metin(s.ara_son) + ' tatil olduğundan izleyen iş günü');
      arifeli = arifeli || yarim.has(s.son_gun);
      const tr = document.createElement('tr');
      tr.append(td([ad, dayanak !== '' ? etiket('small', dayanak, 'muted') : null]), td([C.fmt(s.gun_sayisi) + ' gün']), td([etiket('b', metin(s.son_gun)), ac.length ? etiket('small', ac.join('; '), 'muted') : null]));
      trs.push(tr);
    });
    if (trs.length) govde.replaceChildren(...trs);
    const n = [];
    if (r.teblig_tatil > 0) n.push('Tebliğ sayılan gün hafta sonuna ya da resmî tatile rastlıyor. Kanun "beşinci günün sonunda" dediği için araç bu günü uzatmadı; tartışmalı durumda erken davranın.');
    if (arifeli) n.push('Son günlerden biri arife ya da 28 Ekim (yarım gün). Araç bu günü iş günü saydı; süre o gün mesai bitiminde sona erebilir.');
    const eksik = [y, y + 1].filter((yy) => !(B[yy] && B[yy].ramazan && B[yy].kurban));
    if (eksik.length) n.push(eksik.join(', ') + ' yılı için dinî bayram tarihleri tanımlı değil; bu yıllarda yalnız sabit tarihli tatiller dikkate alındı.');
    if (g.belge === 'odeme_emri') n.push('6183 sayılı Kanundaki sürelere adli ara verme ve mali tatil uygulanıp uygulanmayacağı tartışmalıdır; araç bu süreleri uzatmaz, son güne bırakmayın.');
    if (g.mali_tatil === 'hayir') n.push('ÖTV, BSMV, ÖİV, şans oyunları vergisi ile gümrük, il özel idaresi ve belediyelerin vergi, resim ve harçlarında mali tatil uygulanmaz (5604 s. K. md. 1/7).');
    notlar.replaceChildren(...n.map((t) => etiket('li', t)));
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
})();
