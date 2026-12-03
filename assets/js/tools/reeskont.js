/* Reeskont Hesaplama — app/tools/reeskont/Calculator.php ile birebir aynı hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-reeskont]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let data = { tarihce: [], azami: 50 };
  try { data = JSON.parse(document.getElementById('reeskont-data').textContent); } catch (_) { /* varsayılan */ }
  const tbody = root.querySelector('[data-senet-body]'), ekle = root.querySelector('[data-ekle]');
  const wrap = document.querySelector('[data-plan-wrap]'), body = document.querySelector('[data-plan]'), foot = document.querySelector('[data-plan-foot]');
  const kayitBody = root.querySelector('[data-kayit]'), uzunEl = root.querySelector('[data-uzun]');
  const TUR_AD = { alacak: 'Alacak senetleri (VUK 281)', borc: 'Borç senetleri (VUK 285)' };
  const ORAN_AD = { reeskont: 'TCMB reeskont (iskonto) oranı', avans: 'TCMB avans faiz oranı', ozel: 'Senetteki / özel oran' };
  const money = (n) => C.tl(C.round2(n)) + '\u00a0TL';
  const pct = (n) => '%' + C.tl(n, 4).replace(/0+$/, '').replace(/,$/, '');
  const dmy = (iso) => iso.slice(8, 10) + '.' + iso.slice(5, 7) + '.' + iso.slice(0, 4);
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const oranSatiri = (t) => { let s = null; data.tarihce.forEach((r) => { if (r[0] <= t) s = r; }); return s; };

  const fail = (msg) => { err.textContent = msg; err.hidden = false; };
  const reset = () => {
    ['reeskont', 'reeskont2', 'nominal', 'deger', 'oran', 'yontem', 'ortGun'].forEach((k) => out(k, '—'));
    body.replaceChildren(); foot.replaceChildren(); kayitBody.replaceChildren(); wrap.hidden = true; uzunEl.hidden = true; uzunEl.textContent = '';
  };
  const renumber = () => {
    const rows = tbody.querySelectorAll('[data-senet]');
    rows.forEach((tr, i) => {
      const n = i + 1;
      tr.querySelector('[data-no]').textContent = n;
      tr.querySelector('[name="tutar[]"]').setAttribute('aria-label', n + '. senet nominal tutarı');
      tr.querySelector('[name="vade[]"]').setAttribute('aria-label', n + '. senet vade tarihi');
      const b = tr.querySelector('[data-sil]'); b.hidden = rows.length <= 1; b.setAttribute('aria-label', n + '. senedi sil');
    });
    ekle.hidden = rows.length >= data.azami;
  };

  const kayitlar = (tur, tutar, deg) => {
    const nd = C.date(deg); nd.setUTCDate(nd.getUTCDate() + 1); const ertesi = C.fd(nd);
    return tur === 'borc'
      ? [['Değerleme günü (' + dmy(deg) + ')', '322 Borç Senetleri Reeskontu', '647 Reeskont Faiz Gelirleri', tutar],
        ['İzleyen dönem başı ters kayıt (' + ertesi + ')', '657 Reeskont Faiz Giderleri', '322 Borç Senetleri Reeskontu', tutar]]
      : [['Değerleme günü (' + dmy(deg) + ')', '657 Reeskont Faiz Giderleri', '122 Alacak Senetleri Reeskontu', tutar],
        ['İzleyen dönem başı ters kayıt (' + ertesi + ')', '122 Alacak Senetleri Reeskontu', '647 Reeskont Faiz Gelirleri', tutar]];
  };

  const calc = () => {
    root.querySelectorAll('[data-only="ozel"]').forEach((el) => { el.hidden = radio('oranTuru') !== 'ozel'; });
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    const deg = f.degerleme.value, degD = C.date(deg), tur = radio('tur') === 'borc' ? 'borc' : 'alacak';
    const yontem = radio('yontem') === 'ic' ? 'ic' : 'dis', oranTuru = radio('oranTuru') || 'reeskont', esas = radio('esas') === '365' ? 365 : 360;
    const satir = degD ? oranSatiri(deg) : null, son = data.tarihce[data.tarihce.length - 1];
    out('tur', TUR_AD[tur]);
    if (satir) out('oranBilgi', 'Değerleme gününde geçerli TCMB oranları (' + dmy(satir[0]) + ' yürürlüklü): reeskont ' + pct(satir[1]) + ', avans ' + pct(satir[2]) + '.');
    else if (son) out('oranBilgi', 'Tablodaki son TCMB oranları (' + dmy(son[0]) + '): reeskont ' + pct(son[1]) + ', avans ' + pct(son[2]) + '.');
    const dolu = [];
    tbody.querySelectorAll('[data-senet]').forEach((tr, i) => {
      const t = tr.querySelector('[name="tutar[]"]').value.trim(), v = tr.querySelector('[name="vade[]"]').value;
      if (t !== '' || v !== '') dolu.push({ no: i + 1, t, v });
    });
    reset();
    if (!dolu.length) return;
    let oran;
    if (oranTuru === 'ozel') {
      oran = C.num(f.oran.value);
      if (oran === null || Number.isNaN(oran)) return fail('Senetteki faiz oranını girin (ör. 42,5).');
    } else {
      if (!degD) return fail('Değerleme gününü seçin.');
      if (!satir) return fail('Değerleme günü için TCMB oran tablosunda kayıt yok; "Senetteki / özel oran" seçeneğiyle oranı girin.');
      oran = oranTuru === 'avans' ? satir[2] : satir[1];
    }
    if (!degD) return fail('Değerleme gününü seçin.');
    if (!(oran > 0) || oran > 1000) return fail('Yıllık iskonto oranı 0\'dan büyük ve en fazla 1.000 olmalıdır.');
    if (dolu.length > data.azami) return fail('En fazla ' + data.azami + ' senet girilebilir.');
    const rows = [];
    for (const x of dolu) {
      const a = C.num(x.t), vd = C.date(x.v);
      if (a === null || Number.isNaN(a) || !(a > 0) || a > 1e13) return fail(x.no + '. senedin tutarını girin (0\'dan büyük, ör. 250.000,00).');
      if (!vd) return fail(x.no + '. senedin vade tarihini seçin.');
      const t = C.days(degD, vd);
      if (t <= 0) return fail(x.no + '. senedin vadesi değerleme gününden sonra olmalıdır; vadesi gelmiş senet reeskonta konu olmaz.');
      const pay = a * oran * t, r = C.round2(yontem === 'ic' ? pay / (esas * 100 + oran * t) : pay / (esas * 100));
      rows.push({ no: x.no, tutar: a, vade: x.v, gun: t, reeskont: r, deger: C.round2(a - r) });
    }
    const nom = rows.reduce((s, r) => s + r.tutar, 0), re = C.round2(rows.reduce((s, r) => s + r.reeskont, 0));
    const ort = nom > 0 ? rows.reduce((s, r) => s + r.tutar * r.gun, 0) / nom : 0;
    out('reeskont', money(re)); out('reeskont2', money(re)); out('nominal', money(nom)); out('deger', money(C.round2(nom - re)));
    out('oran', pct(oran) + ' (' + ORAN_AD[oranTuru] + ')'); out('yontem', (yontem === 'ic' ? 'İç iskonto' : 'Dış iskonto') + ' / ' + esas);
    out('ortGun', C.tl(ort, 1).replace(/,0$/, '') + ' gün');
    body.replaceChildren(...rows.map((r) => { const tr = document.createElement('tr'); tr.append(C.td(String(r.no)), C.td(dmy(r.vade)), C.td(String(r.gun), 'r'), C.td(C.tl(r.tutar), 'r'), C.td(C.tl(r.reeskont), 'r'), C.td(C.tl(r.deger), 'r')); return tr; }));
    const ft = document.createElement('tr'); ft.className = 'total'; const c = C.td('Toplam'); c.colSpan = 3;
    ft.append(c, C.td(C.tl(nom), 'r'), C.td(C.tl(re), 'r'), C.td(C.tl(C.round2(nom - re)), 'r')); foot.replaceChildren(ft);
    kayitBody.replaceChildren(...kayitlar(tur, re, deg).map((k) => { const tr = document.createElement('tr'); tr.append(C.td(k[0]), C.td(k[1]), C.td(k[2]), C.td(C.tl(k[3]), 'r')); return tr; }));
    // Vadesi değerleme gününden itibaren 365 günü aşan senetlerin reeskontu (uzun vadeli: 222 / 422 hesaplar)
    const uzun = C.round2(rows.reduce((s, r) => s + (r.gun > 365 ? r.reeskont : 0), 0));
    if (uzun > 0) { uzunEl.textContent = 'Bu tutarın ' + C.tl(uzun) + '\u00a0TL\'lik kısmı vadesi değerleme gününden itibaren bir yılı aşan senetlere aittir; bu kısım ' + (tur === 'borc' ? '422 Borç Senetleri Reeskontu' : '222 Alacak Senetleri Reeskontu') + ' hesabında izlenir.'; uzunEl.hidden = false; }
    wrap.hidden = false;
  };

  ekle.addEventListener('click', () => {
    const rows = tbody.querySelectorAll('[data-senet]'); if (rows.length >= data.azami) return;
    const tr = rows[rows.length - 1].cloneNode(true);
    tr.querySelectorAll('input').forEach((x) => { x.value = ''; });
    tbody.append(tr); renumber(); tr.querySelector('input').focus();
  });
  tbody.addEventListener('click', (e) => {
    const b = e.target.closest('[data-sil]'); if (!b) return;
    if (tbody.querySelectorAll('[data-senet]').length <= 1) return;
    b.closest('[data-senet]').remove(); renumber(); calc();
  });
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  ekle.hidden = false; renumber();
  root.querySelectorAll('[data-only="ozel"]').forEach((el) => { el.hidden = radio('oranTuru') !== 'ozel'; });
  if (f.querySelector('[name="tutar[]"]').value) calc();
})();
