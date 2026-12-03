/* Geçmiş Yıl Zararı Mahsubu — app/tools/gyzarar/Calculator.php (sorgu, hesapla) ile birebir aynı hesap ve metinler. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-gyzarar]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const SURE = parseInt(root.dataset.sure, 10) || 5, AZAMI = parseInt(root.dataset.azami, 10) || 15;
  const tbody = root.querySelector('[data-body]'), ekle = root.querySelector('[data-ekle]');
  const wrap = document.querySelector('[data-plan-wrap]'), body = document.querySelector('[data-plan]'), foot = document.querySelector('[data-plan-foot]');
  const notEl = root.querySelector('[data-o-not]');
  const T = (n) => C.tl(n) + '\u00a0TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const KEYS = ['mahsup', 'kazanc', 'mahsup2', 'matrah', 'devreden', 'buYilDolan', 'dolan'];
  const reset = () => { KEYS.forEach((k) => out(k, '—')); body.replaceChildren(); foot.replaceChildren(); wrap.hidden = true; notEl.hidden = true; notEl.textContent = ''; };
  const fail = (m) => { reset(); err.textContent = m; err.hidden = false; };
  const durumMetni = (r, cari) => r.durum === 'suresi_doldu' ? 'Süresi doldu (' + r.sonYil + ')'
    : r.durum === 'son_yil' ? 'Son mahsup yılı ' + cari : r.durum === 'cari' ? 'Cari dönem zararı, son ' + r.sonYil : 'Son mahsup yılı ' + r.sonYil;

  // Zarar satırlarının denetimi (mesajlar satır numarası / yıl içerir; formül yayındayken de kodda, formülün doğrulamalarından sonra)
  const satirDenetimi = (cari, zararlar) => {
    const gorulen = {};
    for (const z of zararlar) {
      if (z.yil < 1990 || z.yil >= cari) throw new Error(z.satir + '. satırın zarar yılı cari dönemden (' + cari + ') önce olmalıdır.');
      if (gorulen[z.yil]) throw new Error(z.yil + ' yılı birden fazla satırda girildi; aynı yılın zararını tek satırda toplayın.');
      gorulen[z.yil] = true;
      if (Number.isNaN(z.zarar) || !(z.zarar > 0) || z.zarar > 1e13) throw new Error(z.satir + '. satırın zarar tutarını girin (0\'dan büyük, ör. 1.250.000,00).');
      if (Number.isNaN(z.kullanilan) || z.kullanilan < 0 || z.kullanilan > z.zarar) throw new Error(z.satir + '. satırda önceki yıllarda mahsup edilen tutar 0 ile zarar tutarı arasında olmalıdır.');
    }
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/gyzarar/formul.json); yoksa ya da hata verirse aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('gyzarar') : null;
  const SUTUN = ['yil', 'zarar', 'kullanilan', 'mahsup', 'dolan', 'devreden', 'son_yil'], TOPLAM = ['mahsup', 'matrah', 'dolan', 'buYilDolan', 'devreden', 'toplamZarar'];
  const formulden = (cari, kazanc, zararlar, cariZarar) => {
    if (!FR || zararlar.some((z) => !Number.isFinite(z.zarar) || !Number.isFinite(z.kullanilan) || Math.abs(z.zarar) > 1e15 || Math.abs(z.kullanilan) > 1e15)) return null;
    const r = FR.hesapla({ cari_yil: cari, kazanc, cari_zarar: cariZarar, zararlar: zararlar.map((z) => ({ yil: z.yil, zarar: z.zarar, kullanilan: z.kullanilan })) }, C.params);
    const sat = r && r.satirlar && Array.isArray(r.satirlar.satirlar) ? r.satirlar.satirlar : null;
    if (!sat || sat.length !== zararlar.length || !TOPLAM.every((k) => typeof r[k] === 'number')
      || !sat.every((x) => SUTUN.every((k) => typeof x[k] === 'number') && ['suresi_doldu', 'son_yil', 'devam'].includes(x.durum))) return null;
    satirDenetimi(cari, zararlar);
    const rows = sat.map((x) => ({ yil: x.yil, zarar: x.zarar, kullanilan: x.kullanilan, mahsup: x.mahsup, dolan: x.dolan, devreden: x.devreden, sonYil: x.son_yil, durum: x.durum }));
    if (cariZarar > 0) rows.push({ yil: cari, zarar: cariZarar, kullanilan: 0, mahsup: 0, dolan: 0, devreden: cariZarar, sonYil: cari + SURE, durum: 'cari' });
    return { rows, kazanc, cariZarar, matrah: r.matrah, mahsup: r.mahsup, dolan: r.dolan, buYilDolan: r.buYilDolan, devreden: r.devreden, toplamZarar: r.toplamZarar };
  };

  const hesapla = (cari, kazanc, zararlar, cariZarar) => {
    const F = formulden(cari, kazanc, zararlar, cariZarar);
    if (F) return F;
    if (cari < 2000 || cari > 2100) throw new Error('Cari hesap dönemini 2000 ile 2100 arasında bir yıl olarak girin.');
    if (Number.isNaN(kazanc) || kazanc < 0 || kazanc > 1e13 || Number.isNaN(cariZarar) || cariZarar < 0 || cariZarar > 1e13) throw new Error('Cari dönem sonucunu 0 veya pozitif bir tutar olarak girin (en fazla 10.000.000.000.000\u00a0TL).');
    if (zararlar.length > AZAMI) throw new Error('En fazla ' + AZAMI + ' zarar yılı girilebilir.');
    satirDenetimi(cari, zararlar);
    const sirali = zararlar.slice().sort((a, b) => a.yil - b.yil);
    let kalanKazanc = kazanc; const rows = []; const t = { mahsup: 0, dolan: 0, buYilDolan: 0, devreden: 0, toplamZarar: 0 };
    for (const z of sirali) {
      const sonYil = z.yil + SURE, acik = z.zarar - z.kullanilan;
      let mahsup = 0, dolan = 0, buYilDolan = 0, devreden = 0;
      if (sonYil < cari) dolan = acik;
      else {
        mahsup = Math.min(acik, kalanKazanc); kalanKazanc -= mahsup;
        const kalan = acik - mahsup;
        if (sonYil === cari) buYilDolan = kalan; else devreden = kalan;
      }
      rows.push({ yil: z.yil, zarar: z.zarar, kullanilan: z.kullanilan, mahsup, dolan: dolan + buYilDolan, devreden, sonYil,
        durum: sonYil < cari ? 'suresi_doldu' : (sonYil === cari ? 'son_yil' : 'devam') });
      t.mahsup += mahsup; t.dolan += dolan; t.buYilDolan += buYilDolan; t.devreden += devreden; t.toplamZarar += z.zarar;
    }
    if (cariZarar > 0) {
      rows.push({ yil: cari, zarar: cariZarar, kullanilan: 0, mahsup: 0, dolan: 0, devreden: cariZarar, sonYil: cari + SURE, durum: 'cari' });
      t.devreden += cariZarar; t.toplamZarar += cariZarar;
    }
    return Object.assign({ rows, kazanc, cariZarar, matrah: kazanc - t.mahsup }, t);
  };

  const calc = () => {
    if (FR && FR.sunucuda) return; // süre sınırı: hesap sunucuda (form gönderilir)
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    reset();
    const sonucStr = f.sonuc.value.trim();
    if (sonucStr === '') {
      const satirDolu = [...tbody.querySelectorAll('[data-satir] input')].some((x) => x.value.trim() !== '');
      return satirDolu ? fail('Zarar mahsubundan önceki kazancı (veya dönem zararını) girin.') : undefined;
    }
    const cariStr = f.cari_yil.value.trim(), cari = /^\d{4}$/.test(cariStr) ? parseInt(cariStr, 10) : 0;
    const tutar = C.num(sonucStr);
    if (tutar === null || Number.isNaN(tutar)) return fail('Cari dönem sonucunu yalnızca rakam ve ondalık için virgülle girin (ör. 3.000.000,00).');
    const liste = [];
    const trs = tbody.querySelectorAll('[data-satir]');
    for (let i = 0; i < trs.length; i++) {
      const v = (n) => trs[i].querySelector('[name="' + n + '[]"]').value.trim();
      const x = { yil: v('yil'), zarar: v('zarar'), kullanilan: v('kullanilan') }, no = i + 1;
      if (x.yil === '' && x.zarar === '' && x.kullanilan === '') continue;
      if (!/^\d{4}$/.test(x.yil)) return fail(no + '. satırın zarar yılını dört haneli yazın (ör. 2023).');
      const z = C.num(x.zarar), k = C.num(x.kullanilan);
      if (z === null || Number.isNaN(z) || (k !== null && Number.isNaN(k))) return fail(no + '. satırın tutarlarını yalnızca rakam ve ondalık için virgülle girin.');
      liste.push({ yil: parseInt(x.yil, 10), zarar: z, kullanilan: k ?? 0, satir: no });
    }
    const zarar = radio('sonuc_turu') === 'zarar';
    let s;
    try { s = hesapla(cari, zarar ? 0 : tutar, liste, zarar ? tutar : 0); } catch (e) { return fail(e.message); }
    out('mahsup', T(s.mahsup)); out('kazanc', T(s.kazanc)); out('mahsup2', (s.mahsup > 0 ? '−' : '') + T(s.mahsup)); out('matrah', T(s.matrah));
    out('devreden', T(s.devreden)); out('buYilDolan', T(s.buYilDolan)); out('dolan', T(s.dolan));
    if (s.cariZarar > 0) { notEl.textContent = 'Cari dönem zarar olduğu için bu yıl mahsup yapılmaz; ' + C.tl(s.cariZarar) + '\u00a0TL dönem zararı ' + (cari + SURE) + ' yılına kadar devreder.'; notEl.hidden = false; }
    body.replaceChildren(...s.rows.map((r) => {
      const tr = document.createElement('tr');
      tr.append(C.td(String(r.yil)), C.td(C.tl(r.zarar), 'r'), C.td(C.tl(r.kullanilan), 'r'), C.td(C.tl(r.mahsup), 'r'), C.td(C.tl(r.dolan), 'r'), C.td(C.tl(r.devreden), 'r'), C.td(durumMetni(r, cari)));
      return tr;
    }));
    const ft = document.createElement('tr'); ft.className = 'total';
    ft.append(C.td('Toplam'), C.td(C.tl(s.toplamZarar), 'r'), C.td(C.tl(s.rows.reduce((a, r) => a + r.kullanilan, 0)), 'r'), C.td(C.tl(s.mahsup), 'r'),
      C.td(C.tl(s.dolan + s.buYilDolan), 'r'), C.td(C.tl(s.devreden), 'r'), C.td(''));
    foot.replaceChildren(ft);
    wrap.hidden = false;
  };

  const renumber = () => {
    const rows = tbody.querySelectorAll('[data-satir]');
    rows.forEach((tr, i) => {
      const n = i + 1;
      tr.querySelector('[name="yil[]"]').setAttribute('aria-label', n + '. satır zarar yılı');
      tr.querySelector('[name="zarar[]"]').setAttribute('aria-label', n + '. satır zarar tutarı');
      tr.querySelector('[name="kullanilan[]"]').setAttribute('aria-label', n + '. satır önceki yıllarda mahsup edilen');
      const b = tr.querySelector('[data-sil]'); b.hidden = rows.length <= 1; b.setAttribute('aria-label', n + '. satırı sil');
    });
    ekle.hidden = rows.length >= AZAMI;
  };
  ekle.addEventListener('click', () => {
    const rows = tbody.querySelectorAll('[data-satir]'); if (rows.length >= AZAMI) return;
    const tr = rows[rows.length - 1].cloneNode(true);
    tr.querySelectorAll('input').forEach((x) => { x.value = ''; });
    tbody.append(tr); renumber(); tr.querySelector('input').focus();
  });
  tbody.addEventListener('click', (e) => {
    const b = e.target.closest('[data-sil]'); if (!b || tbody.querySelectorAll('[data-satir]').length <= 1) return;
    b.closest('[data-satir]').remove(); renumber(); calc();
  });
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  renumber();
  if (f.sonuc.value.trim()) calc();
});
