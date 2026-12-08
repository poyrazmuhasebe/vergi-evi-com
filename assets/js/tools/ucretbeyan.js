/* ucretbeyan aracı istemci hesabı — app/tools/ucretbeyan/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/ucretbeyan/Calculator.php ile birebir aynı hesap ve hata metinleri.
  const root = document.querySelector('[data-ucretbeyan]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), AZAMI = +root.dataset.azami;
  const list = root.querySelector('[data-rows]'), addBtn = root.querySelector('[data-add]'), sel = root.querySelector('[data-birinci]');
  const o = (k) => root.querySelector('[data-o="' + k + '"]');
  const out = (k, t) => { const el = o(k); if (el) el.textContent = t; };
  const rows = () => [...list.querySelectorAll('[data-row]')];
  const fail = (m) => { const e = new Error(m); e.user = true; throw e; };
  const tl0 = (n) => C.tl(n, 0);

  const sinirlar = () => {
    const t = C.params.gv_tarife_ucret || [];
    if (!(t[1] && t[1][0] !== null && t[3] && t[3][0] !== null)) fail('Gelir vergisi tarifesinin dilim sınırları eksik olduğu için beyan sınırı kontrol edilemedi; Hata bildirin bağlantısından haber verin.');
    return { s2: +t[1][0], s4: +t[3][0] };
  };

  const renumber = () => {
    const cur = sel.value, n = rows().length;
    rows().forEach((r, i) => {
      r.querySelector('[data-no]').textContent = i + 1;
      r.querySelector('[name="matrah[]"]').setAttribute('aria-label', (i + 1) + '. işveren yıllık gelir vergisi matrahı');
      r.querySelector('[name="vergi[]"]').setAttribute('aria-label', (i + 1) + '. işveren istisna öncesi hesaplanan gelir vergisi');
      const d = r.querySelector('[data-del]'); d.hidden = n <= 1; d.setAttribute('aria-label', (i + 1) + '. işvereni sil');
    });
    const opts = [new Option('En yüksek matrahlı işveren (önerilen)', '')];
    for (let i = 1; i <= n; i++) opts.push(new Option(i + '. işveren', String(i)));
    sel.replaceChildren(...opts);
    sel.value = cur && +cur <= n ? cur : '';
    addBtn.hidden = n >= AZAMI;
  };

  const satirlar = () => {
    const liste = [];
    rows().forEach((r, i) => {
      const m = r.querySelector('[name="matrah[]"]').value.trim(), v = r.querySelector('[name="vergi[]"]').value.trim(), no = i + 1;
      if (!m && !v) return;
      if (!m) fail(no + '. işveren: matrah eksik.');
      const mn = C.num(m);
      if (!(mn !== null && Number.isFinite(mn) && mn >= 0.01 && mn <= 1e13)) fail(no + ". işveren: matrahı 0'dan büyük, rakam ve ondalık için virgülle girin (ör. 850.000,00).");
      const vn = v === '' ? 0 : C.num(v);
      if (!(vn !== null && Number.isFinite(vn) && vn >= 0 && vn <= 1e13)) fail(no + '. işveren: vergiyi rakam ve ondalık için virgülle girin (ör. 150.000,00).');
      if (vn > mn) fail(no + '. işveren: vergi matrahtan büyük olamaz.');
      liste.push({ no, matrah: mn, vergi: vn });
    });
    if (!liste.length) fail('En az bir işverenin yıllık matrahını girin.');
    return liste;
  };

  // Calculator::gerekce ile aynı metinler.
  const gerekceYaz = (tek, toplam, diger, s2, s4, asim2, asim4) => (tek
    ? [`Tek işverenden alınan ücret matrahı ${C.tl(toplam)} TL, 4. gelir dilimi tutarı olan ${tl0(s4)} TL'yi ${asim4 ? 'aşıyor' : 'aşmıyor'}.`]
    : [`Birinci işveren dışındakilerden alınan ücret matrahı ${C.tl(diger)} TL; 2. gelir dilimi tutarı olan ${tl0(s2)} TL'yi ${asim2 ? 'aşıyor' : 'aşmıyor'}.`,
      `Birinci işveren dahil toplam ücret matrahı ${C.tl(toplam)} TL; 4. gelir dilimi tutarı olan ${tl0(s4)} TL'yi ${asim4 ? 'aşıyor' : 'aşmıyor'}.`]);
  // Yayındaki formül (Yönetim → Hesaplama formülleri; Calculator::formul ile aynı girdiler) varsa sınır denetimi ve hesap onunla; yoksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('ucretbeyan') : null;
  const SAYI = ['birinci', 'enYuksek', 'toplam', 'diger', 's2', 's4', 'vergi', 'mahsup', 'fark'], MANTIK = ['tek', 'asim2', 'asim4', 'beyan'];
  const hesapla = (liste, birinci) => {
    if (FR) {
      let R;
      try { R = FR.hesapla({ isverenler: liste.map((r) => ({ no: r.no, matrah: r.matrah, vergi: r.vergi })), birinci: birinci === null ? 0 : birinci, birinci_secili: birinci === null ? 0 : 1 }, C.params); } catch (e) { fail(e.message); }
      if (R === null && FR.sunucuda) return null; // süre sınırı: hesap sunucuda (form gönderilir)
      if (R && SAYI.every((k) => typeof R[k] === 'number') && MANTIK.every((k) => typeof R[k] === 'boolean') && (R.enYuksekleBeyan === null || typeof R.enYuksekleBeyan === 'boolean')) {
        return { tek: R.tek, birinci: R.birinci, enYuksek: R.enYuksek, toplam: R.toplam, diger: R.diger, s2: R.s2, s4: R.s4, beyan: R.beyan,
          gerekce: gerekceYaz(R.tek, R.toplam, R.diger, R.s2, R.s4, R.asim2, R.asim4), vergi: R.vergi, mahsup: R.mahsup, fark: R.fark, enYuksekleBeyan: R.enYuksekleBeyan };
      }
    }
    const { s2, s4 } = sinirlar();
    let enYuksek = liste[0].no, max = liste[0].matrah;
    liste.forEach((r) => { if (r.matrah > max) { max = r.matrah; enYuksek = r.no; } });
    if (birinci !== null && !liste.some((r) => r.no === birinci)) fail('Birinci işveren olarak matrahı girilmiş bir satır seçin.');
    const b = birinci ?? enYuksek;
    let toplam = 0, mahsup = 0;
    liste.forEach((r) => { toplam += r.matrah; mahsup += r.vergi; });
    const tek = liste.length === 1;
    const digerHesap = (bir) => liste.reduce((s, r) => s + (r.no !== bir ? r.matrah : 0), 0);
    const diger = tek ? 0 : digerHesap(b);
    const asim2 = !tek && diger > s2, asim4 = toplam > s4, beyan = asim2 || asim4;
    const gerekce = gerekceYaz(tek, toplam, diger, s2, s4, asim2, asim4);
    const enYuksekleBeyan = !tek && b !== enYuksek ? (digerHesap(enYuksek) > s2 || asim4) : null;
    const vergi = C.incomeTax(toplam, 'ucret');
    return { tek, birinci: b, enYuksek, toplam, diger, s2, s4, beyan, gerekce, vergi, mahsup, fark: vergi - mahsup, enYuksekleBeyan };
  };

  const temizle = () => {
    out('karar', '—'); o('karar').className = '';
    o('gerekce').replaceChildren(); o('oneri').hidden = true;
    ['toplam', 'diger', 'vergi', 'mahsup', 'fark'].forEach((k) => out(k, '—'));
    out('farkEtiket', 'Ödenecek / iade edilecek vergi (tahmini)');
  };
  const goster = (v) => {
    out('karar', v.beyan ? 'Evet, beyan gerekir' : 'Hayır, beyan gerekmez'); o('karar').className = v.beyan ? 'ub-evet' : 'ub-hayir';
    o('gerekce').replaceChildren(...v.gerekce.map((g) => { const li = document.createElement('li'); li.textContent = g; return li; }));
    const on = o('oneri'); on.hidden = v.enYuksekleBeyan !== false;
    if (!on.hidden) on.textContent = `En yüksek matrahlı işvereni (${v.enYuksek}. işveren) birinci seçerseniz sınırlar aşılmıyor ve beyan gerekmiyor.`;
    out('toplam', C.tl(v.toplam) + ' TL'); out('diger', v.tek ? 'Tek işveren' : C.tl(v.diger) + ' TL');
    out('vergi', C.tl(v.vergi) + ' TL'); out('mahsup', C.tl(v.mahsup) + ' TL');
    out('farkEtiket', v.fark >= 0 ? 'Ödenecek gelir vergisi (tahmini)' : 'İade edilecek gelir vergisi (tahmini)');
    out('fark', C.tl(Math.abs(v.fark)) + ' TL');
    out('not', v.beyan ? 'Tahmindir: beyannamede eğitim, sağlık, bağış ve hayat sigortası gibi indirimler matrahı azaltabilir; damga vergisi dahil değildir.'
      : 'Beyan gerekmediği için yıl içinde kesilen vergiler nihai vergidir; tablodaki fark yalnız bilgi amaçlıdır.');
  };
  // Mesajdan hatalı alan (görünümdeki $hataAlan ile aynı kural).
  const alanBul = (m) => {
    const x = /^(\d+)\. işveren: (matrah|vergi)/.exec(m);
    if (x) { const r = rows()[+x[1] - 1]; return r ? r.querySelector(x[2] === 'vergi' ? '[name="vergi[]"]' : '[name="matrah[]"]') : null; }
    if (m.startsWith('Birinci işveren')) return sel;
    if (m.startsWith('En az bir')) return rows()[0]?.querySelector('[name="matrah[]"]') || null;
    return null;
  };

  const calc = () => {
    C.clearErrors(f);
    const dolu = rows().some((r) => r.querySelector('[name="matrah[]"]').value.trim() || r.querySelector('[name="vergi[]"]').value.trim());
    if (!dolu) { temizle(); return; }
    try {
      const liste = satirlar();
      const v = hesapla(liste, sel.value === '' ? null : +sel.value);
      if (v) goster(v);
    } catch (e) {
      if (!e.user) throw e;
      temizle();
      const el = alanBul(e.message);
      C.markErrors(f, el ? [el] : [], e.message);
    }
  };

  addBtn.addEventListener('click', () => {
    if (rows().length >= AZAMI) return;
    const n = rows()[rows().length - 1].cloneNode(true);
    n.querySelectorAll('input').forEach((i) => { i.value = ''; i.removeAttribute('aria-invalid'); i.removeAttribute('aria-describedby'); });
    list.append(n); renumber(); n.querySelector('input').focus();
  });
  list.addEventListener('click', (e) => {
    const b = e.target.closest('[data-del]'); if (!b || rows().length <= 1) return;
    const i = rows().indexOf(b.closest('[data-row]')) + 1;
    b.closest('[data-row]').remove();
    if (sel.value !== '' && +sel.value === i) sel.value = ''; else if (sel.value !== '' && +sel.value > i) sel.value = String(+sel.value - 1);
    renumber(); calc();
  });
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  renumber();
  if (rows().some((r) => r.querySelector('[name="matrah[]"]').value.trim())) calc();
});
