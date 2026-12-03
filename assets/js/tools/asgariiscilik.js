/* SGK asgari işçilik — yayındaki formülle anında hesap. Ruhsat satırlarının ayrıştırılması ve doğrulaması
   app/tools/asgariiscilik/Calculator.php girdi() ile aynıdır. Formül yoksa / bozuksa / sunucuya bırakıldıysa form POST ile
   sunucuda hesaplanır (koddaki yedek hesap). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-asgariiscilik]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form');
  const J = JSON.parse(document.getElementById('asgariiscilik-js').textContent);
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const goster = () => {
    const tur = radio('tur') === 'ihale' ? 'ihale' : 'ozel';
    root.querySelectorAll('[data-only]').forEach((el) => { el.hidden = el.dataset.only !== tur; });
    return tur;
  };
  f.addEventListener('change', goster);
  const FR = window.Formul ? window.Formul.arac('asgariiscilik') : null;
  if (!FR) return;
  const DH = window.Formul.DogrulamaHatasi;
  const hata = (m, alan) => new DH(m, alan);
  const tarih = (s) => /^\d{4}-\d{2}-\d{2}$/.test(s) && C.date(s) !== null && +s.slice(0, 4) >= 1900 && +s.slice(0, 4) <= 2200;
  const sn = (x) => (Number.isFinite(x) ? x : -1);
  const sayi = (v, alan) => { const n = C.num(v); if (n !== null && Number.isNaN(n)) throw hata('Sayıları yalnızca rakamla girin (ondalık için virgül).', alan); return n; };
  const girdi = (tur) => {
    const g = { tur, durum: radio('durum') === 'bildirimsiz' ? 'bildirimsiz' : 'normal', baslangic: '2000-01-01', bitis: '2000-01-01', ruhsatlar: [],
      hakedis: 0, ihale_oran: 0, bildirilen: sayi(f.bildirilen.value, 'bildirilen') ?? 0 };
    if (tur === 'ihale') {
      g.hakedis = sayi(f.hakedis.value, 'hakedis') ?? 0;
      const o = sayi(f.ioran.value, 'ioran');
      const i = J.isler[parseInt(f.iis.value, 10)];
      g.ihale_oran = o ?? (/^\d{1,3}$/.test(f.iis.value) && i ? i[1] : 0);
    } else {
      for (let i = 1; i <= J.satir; i++) {
        const v = (k) => f[k + i].value.trim();
        if (v('alan') === '') continue;
        const alan = sayi(v('alan'), 'alan' + i);
        if (alan === null || !(alan > 0 && alan <= 10000000)) throw hata(i + ". ruhsat: yapı alanını m² olarak girin (0'dan büyük, en çok 10.000.000).", 'alan' + i);
        if (!J.siniflar.includes(f['sinif' + i].value)) throw hata(i + '. ruhsat: yapı sınıfını seçin.', 'sinif' + i);
        let oran = sayi(v('oran'), 'oran' + i);
        if (oran === null) {
          const k = f['is' + i].value, x = /^\d{1,3}$/.test(k) ? J.isler[parseInt(k, 10)] : null;
          if (!x) throw hata(i + '. ruhsat: iş türünü seçin ya da oranı girin.', 'is' + i);
          oran = x[1];
        } else if (!(oran > 0 && oran <= 100)) throw hata(i + '. ruhsat: asgari işçilik oranı 0 ile 100 arasında olmalıdır.', 'oran' + i);
        const bm = sayi(v('bm'), 'bm' + i) ?? 0;
        if (!(bm >= 0 && bm <= 10000000)) throw hata(i + '. ruhsat: birim maliyet 0 ile 10.000.000 TL/m² arasında olmalıdır.', 'bm' + i);
        g.ruhsatlar.push({ alan, sinif: f['sinif' + i].value, oran, bm });
      }
      if (g.ruhsatlar.length && (!tarih(f.bas.value) || !tarih(f.bit.value))) {
        throw hata('İnşaata başlama ve iş bitim tarihlerini seçin.', [!tarih(f.bas.value) ? 'bas' : '', !tarih(f.bit.value) ? 'bit' : ''].filter(Boolean).join(','));
      }
      if (tarih(f.bas.value)) g.baslangic = f.bas.value;
      if (tarih(f.bit.value)) g.bitis = f.bit.value;
    }
    g.hakedis = sn(g.hakedis); g.ihale_oran = sn(g.ihale_oran); g.bildirilen = sn(g.bildirilen);
    return g;
  };
  const tl = (v) => C.tl(v) + ' TL';
  const yaz = (R) => {
    root.querySelectorAll('[data-o]').forEach((el) => {
      const v = R ? R[el.dataset.o] : null;
      el.textContent = typeof v !== 'number' ? '—' : (el.dataset.f === 'pct' ? C.pct(v, 4) : tl(v));
    });
    const body = root.querySelector('[data-ruhsat]');
    body.replaceChildren(...(R ? R.ruhsatlar.satirlar : []).map((r) => {
      const tr = document.createElement('tr');
      tr.append(C.td(r.sinif), C.td(C.fmt(r.alan, 2), 'r'), C.td(C.tl(r.bm), 'r'), C.td(C.tl(r.maliyet), 'r'), C.td(C.pct(r.uygulanan_oran, 4), 'r'), C.td(C.tl(r.gereken), 'r'));
      return tr;
    }));
  };
  const calc = () => {
    C.clearErrors(f);
    const tur = goster();
    const dolu = tur === 'ihale' ? f.hakedis.value.trim() !== '' : [1, 2, 3].some((i) => f['alan' + i].value.trim() !== '');
    if (!dolu) { yaz(null); return true; }
    let R;
    try { R = FR.hesapla(girdi(tur)); } catch (e) {
      if (!(e instanceof DH)) throw e;
      yaz(null); C.markErrors(f, (e.alan || '').split(',').filter(Boolean), e.message); return true;
    }
    if (!R) { yaz(null); return false; }
    yaz(R);
    return true;
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { if (calc()) e.preventDefault(); });
});
