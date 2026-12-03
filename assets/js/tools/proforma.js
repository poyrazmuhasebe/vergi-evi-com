/* proforma aracı istemci betiği — app/tools/proforma/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   Hesap kuralları app/tools/proforma/Calculator.php ile birebir aynıdır. Firma/kişi bilgileri yalnız bu sayfada kullanılır:
   alanların name niteliği yoktur, hiçbir istek gönderilmez, belge textContent ile çizilir. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-proforma]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const J = JSON.parse(document.getElementById('proforma-js').textContent);
  const rowsBox = root.querySelector('[data-rows]'), addBtn = root.querySelector('[data-ekle]');
  const docWrap = document.querySelector('[data-pf-wrap]'), doc = document.querySelector('[data-pf-doc]');
  const r2 = C.round2;
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const P = (k) => { const el = f.querySelector('[data-p="' + k + '"]'); return el ? el.value.trim() : ''; };

  // Tutarı yazıyla — app/tools/yaziyla/Converter.php (kelimeler, yaz) ile aynı kurallar.
  const BIRLER = ['', 'bir', 'iki', 'üç', 'dört', 'beş', 'altı', 'yedi', 'sekiz', 'dokuz'];
  const ONLAR = ['', 'on', 'yirmi', 'otuz', 'kırk', 'elli', 'altmış', 'yetmiş', 'seksen', 'doksan'];
  const OLCEK = ['', 'bin', 'milyon', 'milyar', 'trilyon'];
  const uclu = (g) => {
    const o = [], y = Math.floor(g / 100), on = Math.floor((g % 100) / 10), b = g % 10;
    if (y > 0) { if (y > 1) o.push(BIRLER[y]); o.push('yüz'); }
    if (on > 0) o.push(ONLAR[on]);
    if (b > 0) o.push(BIRLER[b]);
    return o;
  };
  const kelimeler = (n) => {
    if (n === 0) return ['sıfır'];
    const gr = []; while (n > 0) { gr.push(n % 1000); n = Math.floor(n / 1000); }
    const o = [];
    for (let i = gr.length - 1; i >= 0; i--) { const g = gr[i]; if (g === 0) continue; if (!(i === 1 && g === 1)) o.push(...uclu(g)); if (i > 0) o.push(OLCEK[i]); }
    return o;
  };
  const yaziyla = (tutar, pb) => {
    const kt = Math.round(tutar * 100), lira = Math.floor(kt / 100), kurus = kt % 100;
    const [, ad, alt] = J.PB[pb] || J.PB.TRY, t = ['Yalnız'];
    if (lira > 0 || kurus === 0) { t.push(...kelimeler(lira)); t.push(...(pb === 'TRY' ? ['Türk', 'lirası'] : [ad])); }
    if (kurus > 0) { t.push(...kelimeler(kurus)); t.push(pb === 'TRY' ? 'kuruş' : alt); }
    return t.join(' ');
  };

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa satır ve toplam hesabı onunla (Calculator::formul ile aynı liste girdisi);
  // yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('proforma') : null;
  const CIKTI = ['ara_toplam', 'iskonto_toplami', 'matrah', 'kdv_toplami', 'genel_toplam'];
  const formul = (kalemler) => {
    if (!FR || !kalemler.every((k) => k.every(Number.isFinite))) return null;
    const R = FR.hesapla({ kalemler: kalemler.map(([miktar, fiyat, iskonto_orani, kdv_orani]) => ({ miktar, fiyat, iskonto_orani, kdv_orani })) });
    const P = window.Formul.Plan;
    return R && CIKTI.every((k) => typeof R[k] === 'number') && R.satirlar instanceof P && R.kdv_dokumu instanceof P ? R : null;
  };
  // Calculator::satir / toplam
  const satir = (miktar, fiyat, isk, kdv) => {
    const R = formul([[miktar, fiyat, isk, kdv]]);
    if (R) {
      const x = R.satirlar.satirlar[0];
      return { miktar, fiyat, iskontoOrani: isk, kdvOrani: kdv, tutar: x.tutar, iskonto: x.iskonto_tutari, net: x.net, kdv: x.kdv_tutari, toplam: x.toplam };
    }
    const tutar = r2(miktar * fiyat), iskonto = r2(tutar * isk / 100), net = r2(tutar - iskonto), kdvT = r2(net * kdv / 100);
    return { miktar, fiyat, iskontoOrani: isk, kdvOrani: kdv, tutar, iskonto, net, kdv: kdvT, toplam: r2(net + kdvT) };
  };
  const toplam = (ss) => {
    const R = formul(ss.map((x) => [x.miktar, x.fiyat, x.iskontoOrani, x.kdvOrani]));
    if (R) {
      return { araToplam: R.ara_toplam, iskonto: R.iskonto_toplami, matrah: R.matrah, kdv: R.kdv_toplami, genelToplam: R.genel_toplam,
        kdvDokum: R.kdv_dokumu.satirlar.map((d) => ({ oran: d.oran, matrah: d.matrah, kdv: d.kdv })) };
    }
    let ara = 0, isk = 0, matrah = 0, kdv = 0; const dk = {};
    ss.forEach((s) => {
      ara += s.tutar; isk += s.iskonto; matrah += s.net; kdv += s.kdv;
      dk[s.kdvOrani] = dk[s.kdvOrani] || { matrah: 0, kdv: 0 }; dk[s.kdvOrani].matrah += s.net; dk[s.kdvOrani].kdv += s.kdv;
    });
    const dokum = Object.keys(dk).map(Number).sort((a, b) => a - b).map((o) => ({ oran: o, matrah: r2(dk[o].matrah), kdv: r2(dk[o].kdv) }));
    matrah = r2(matrah); kdv = r2(kdv);
    return { araToplam: r2(ara), iskonto: r2(isk), matrah, kdvDokum: dokum, kdv, genelToplam: r2(matrah + kdv) };
  };
  class RowError extends Error { constructor(msg, row) { super(msg); this.row = row; } }
  // Calculator::oku — strict=false iken (yazarken) miktarı veya fiyatı boş satırlar sessizce atlanır.
  const oku = (strict) => {
    const rows = Array.from(rowsBox.querySelectorAll('[data-row]')), ss = [];
    if (rows.length > J.AZAMI) throw new Error('En fazla ' + J.AZAMI + ' kalem girilebilir.');
    rows.forEach((row, i) => {
      const no = i + 1, g = (n) => row.querySelector('[name="' + n + '[]"]').value.trim();
      const m = g('m'), fy = g('f'), is = g('i');
      if (m === '' && fy === '' && is === '') return;
      if (!strict && (m === '' || fy === '')) return;
      const miktar = C.num(m);
      if (miktar === null || Number.isNaN(miktar) || miktar <= 0) throw new RowError(no + '. kalem: miktarı girin (0\'dan büyük bir sayı, ör. 2 ya da 1,5).', row);
      const fiyat = C.num(fy);
      if (fiyat !== null && !Number.isNaN(fiyat) && fiyat < 0) throw new RowError(no + '. kalem: birim fiyat negatif olamaz; indirim için iskonto oranını kullanın.', row);
      if (fiyat === null || Number.isNaN(fiyat)) throw new RowError(no + '. kalem: birim fiyatı girin (ör. 1.250,00).', row);
      const isk = is === '' ? 0 : C.num(is);
      if (isk === null || Number.isNaN(isk) || isk < 0 || isk > 100) throw new RowError(no + '. kalem: iskonto oranı 0 ile 100 arasında olmalıdır.', row);
      const kdv = parseInt(row.querySelector('[name="k[]"]').value, 10);
      if (!J.ORANLAR.includes(kdv)) throw new RowError(no + '. kalem: KDV oranını listeden seçin.', row);
      if (miktar * fiyat > J.AZAMI_TUTAR) throw new RowError(no + '. kalem: tutar en fazla 1 trilyon olabilir.', row);
      ss.push(Object.assign({ no, ad: row.querySelector('[data-k="ad"]').value.trim(), birim: row.querySelector('[data-k="birim"]').value }, satir(miktar, fiyat, isk, kdv)));
    });
    if (strict && ss.length === 0) throw new Error('En az bir kalem için miktar ve birim fiyat girin.');
    return ss;
  };

  // Satır ekleme / silme (numaralar ve erişilebilir adlar yeniden yazılır)
  const renumber = () => {
    const rows = rowsBox.querySelectorAll('[data-row]');
    rows.forEach((row, i) => {
      row.setAttribute('aria-label', (i + 1) + '. kalem');
      row.querySelector('[data-row-no]').textContent = (i + 1) + '. kalem';
      const del = row.querySelector('[data-sil]'); del.hidden = rows.length < 2; del.setAttribute('aria-label', (i + 1) + '. kalemi sil');
    });
    addBtn.hidden = rows.length >= J.AZAMI;
  };
  const template = rowsBox.querySelector('[data-row]').cloneNode(true);
  addBtn.addEventListener('click', () => {
    const row = template.cloneNode(true);
    row.querySelectorAll('input').forEach((x) => { x.value = ''; x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
    row.querySelector('[name="k[]"]').value = String(J.KDV);
    rowsBox.append(row); renumber(); calc(false);
    row.querySelector('[data-k="ad"]').focus();
  });
  rowsBox.addEventListener('click', (e) => {
    const b = e.target.closest('[data-sil]'); if (!b) return;
    const row = b.closest('[data-row]'), next = row.nextElementSibling || row.previousElementSibling;
    row.remove(); renumber(); calc(false);
    if (next) next.querySelector('[data-k="ad"]').focus();
  });

  // Belge önizlemesi (yalnız textContent; kullanıcı verisi HTML olarak basılmaz)
  const el = (tag, cls, text) => { const x = document.createElement(tag); if (cls) x.className = cls; if (text !== undefined) x.textContent = text; return x; };
  const line = (parent, text, cls) => { if (text) parent.append(el('p', cls, text)); };
  const fmtDate = (iso) => { const d = C.date(iso); return d ? C.fd(d) : ''; };
  const addDays = (iso, n) => { const d = C.date(iso); if (!d) return ''; d.setUTCDate(d.getUTCDate() + n); return C.fd(d); };
  const miktarFmt = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 3 });
  const fiyatFmt = (n) => n.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 4 });
  const draw = (ss, t, pb) => {
    const kisa = (J.PB[pb] || J.PB.TRY)[0], para = (n) => C.tl(n) + ' ' + kisa;
    const ust = el('div', 'pf-ust'), sat = el('div'), bas = el('div');
    line(sat, P('satUnvan') || 'Satıcı unvanı', P('satUnvan') ? 'pf-k' : 'pf-k pf-bos');
    P('satAdres').split('\n').forEach((s) => line(sat, s.trim()));
    line(sat, [P('satVd') && 'Vergi dairesi: ' + P('satVd'), P('satVkn') && 'VKN/TCKN: ' + P('satVkn')].filter(Boolean).join(' · '));
    line(sat, [P('satTel') && 'Tel: ' + P('satTel'), P('satEposta')].filter(Boolean).join(' · '));
    bas.append(el('h3', '', 'PROFORMA FATURA'));
    line(bas, P('no') && 'Belge no: ' + P('no'));
    const tarih = fmtDate(P('tarih')); line(bas, tarih && 'Düzenleme tarihi: ' + tarih);
    const gun = parseInt(P('gecerlilik'), 10), gecerli = Number.isFinite(gun) && gun >= 0 && gun <= 365 ? addDays(P('tarih'), gun) : '';
    line(bas, gecerli && 'Geçerlilik tarihi: ' + gecerli);
    line(bas, 'Para birimi: ' + kisa);
    ust.append(sat, bas);
    const ali = el('div', 'pf-blok');
    ali.append(el('p', 'pf-k', 'Alıcı'));
    line(ali, P('aliUnvan') || 'Alıcı unvanı', P('aliUnvan') ? '' : 'pf-bos');
    P('aliAdres').split('\n').forEach((s) => line(ali, s.trim()));
    line(ali, [P('aliVd') && 'Vergi dairesi: ' + P('aliVd'), P('aliVkn') && 'VKN/TCKN: ' + P('aliVkn')].filter(Boolean).join(' · '));
    const tbl = el('table'), th = el('thead'), hr = el('tr'), tb = el('tbody');
    [['Sıra', ''], ['Mal / hizmet', ''], ['Miktar', 'r'], ['Birim', ''], ['Birim fiyat', 'r'], ['İskonto', 'r'], ['KDV', 'r'], ['Tutar (KDV hariç)', 'r']].forEach(([h, c]) => { const x = el('th', c, h); x.scope = 'col'; hr.append(x); });
    th.append(hr); tbl.append(th, tb);
    if (ss.length === 0) { const tr = el('tr'), td = el('td', 'pf-bos', 'Kalem girilmedi.'); td.colSpan = 8; tr.append(td); tb.append(tr); }
    ss.forEach((s, i) => {
      const tr = el('tr');
      tr.append(el('td', '', String(i + 1)), el('td', s.ad ? '' : 'pf-bos', s.ad || 'Mal veya hizmet adı'), el('td', 'r', miktarFmt(s.miktar)), el('td', '', s.birim),
        el('td', 'r', fiyatFmt(s.fiyat)), el('td', 'r', s.iskontoOrani ? '%' + s.iskontoOrani.toLocaleString('tr-TR') + ' (' + C.tl(s.iskonto) + ')' : '—'),
        el('td', 'r', '%' + s.kdvOrani), el('td', 'r', C.tl(s.net)));
      tb.append(tr);
    });
    const tt = el('table', 'pf-toplam'), tt2 = el('tbody');
    const tr2 = (a, b) => { const r = el('tr'); r.append(el('td', '', a), el('td', 'r', b)); tt2.append(r); };
    tr2('Ara toplam', para(t.araToplam));
    if (t.iskonto > 0) tr2('Toplam iskonto', para(t.iskonto));
    tr2('KDV matrahı', para(t.matrah));
    t.kdvDokum.forEach((d) => tr2('Hesaplanan KDV (%' + d.oran + ', matrah ' + C.tl(d.matrah) + ')', para(d.kdv)));
    tr2('Genel toplam', para(t.genelToplam));
    tt.append(tt2);
    const kap = el('div');
    line(kap, ss.length ? yaziyla(t.genelToplam, pb) : '', 'pf-k');
    if (P('kosul')) { kap.append(el('p', 'pf-k', 'Ödeme ve teslim koşulları')); P('kosul').split('\n').forEach((s) => line(kap, s.trim())); }
    if (P('not')) { kap.append(el('p', 'pf-k', 'Notlar')); P('not').split('\n').forEach((s) => line(kap, s.trim())); }
    const dip = el('p', 'pf-dipnot', 'Bu belge proforma faturadır; satış teklifi niteliğindedir, fatura yerine geçmez ve vergisel belge olarak kullanılamaz.' + (gecerli ? ' Teklif ' + gecerli + ' tarihine kadar geçerlidir.' : ''));
    const kw = el('div', 'pf-kalemler'); kw.append(tbl);   // dar ekranda kalem tablosu kendi içinde kayar
    doc.replaceChildren(ust, ali, kw, tt, kap, dip);
  };

  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('proforma-hata'));
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const temizle = () => {
    ['genel', 'genel2', 'ara', 'iskonto', 'matrah'].forEach((k) => out(k, '—')); out('yazi', '');
    root.querySelectorAll('[data-dokum]').forEach((x) => x.remove());
  };
  const calc = (strict) => {
    if (FR && FR.sunucuda) return; // formül tarayıcıda süre sınırını aştı: hesap sunucuda (form gönderilir)
    err.hidden = true; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.remove(); f.removeAttribute('aria-describedby'); }
    const pb = f.pb.value, kisa = (J.PB[pb] || J.PB.TRY)[0], para = (n) => C.tl(n) + ' ' + kisa;
    let ss;
    try { ss = oku(strict); } catch (e) {
      temizle(); err.textContent = e.message; err.hidden = false;
      if (e.row) e.row.querySelectorAll('input[name]').forEach((x) => { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['proforma-hata-js'].concat(strip(x)).join(' ')); });
      return;
    }
    const t = toplam(ss);
    out('genel', para(t.genelToplam)); out('genel2', para(t.genelToplam)); out('ara', para(t.araToplam)); out('iskonto', para(t.iskonto)); out('matrah', para(t.matrah));
    root.querySelectorAll('[data-dokum]').forEach((x) => x.remove());
    const last = root.querySelector('[data-o-ozet] tr.total');
    t.kdvDokum.forEach((d) => { const tr = document.createElement('tr'); tr.dataset.dokum = ''; tr.append(C.td('KDV %' + d.oran + ' (matrah ' + para(d.matrah) + ')'), C.td(para(d.kdv), 'r')); last.before(tr); });
    out('yazi', ss.length ? yaziyla(t.genelToplam, pb) : '');
    draw(ss, t, pb);
  };

  docWrap.hidden = false; root.classList.add('pf-hazir');
  const pr = root.querySelector('[data-print]'); if (pr) pr.hidden = false;
  renumber();
  f.addEventListener('input', () => calc(false));
  f.addEventListener('change', () => calc(false));
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(true); });
  // Yazdırmadan önce yarım satır kalmışsa uyarı ver (belge yine basılır).
  window.addEventListener('beforeprint', () => calc(false));
  calc(false);
});
