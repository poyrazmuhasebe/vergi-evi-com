/* Vekalet Ücreti Hesaplama (AAÜT) — app/tools/vekalet/Calculator.php ile birebir aynı hesap (calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-vekalet]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('vekalet-js').textContent); } catch (_) { J = {}; }
  const T = J.T, K = J.K;
  if (!T || !K) return;
  const out = (k, v) => { root.querySelectorAll('[data-o="' + k + '"]').forEach((el) => { el.textContent = v; }); };
  const money = (n) => C.tl(n) + ' TL';
  const hata = (msg, alan) => { const e = new Error(msg); e.alan = alan; return e; };
  const M = window.VekaletMotor ? window.VekaletMotor(J) : null;
  if (!M) return;
  const { tarifeAt, girdi, kod } = M;
  const CIKTI = ['esas', 'nispi', 'nispi_red', 'ucret', 'davali_ucret', 'ust_sinir', 'uygulanan'];

  // Yayındaki formül varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('vekalet') : null;
  const formul = (x) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(x, C.params); } catch (e) { throw hata(e.message, e.alan || 'kabul'); }
    if (!R || !CIKTI.every((k) => typeof R[k] === 'number') || !(R.dilim_dokumu instanceof window.Formul.Plan)) return null;
    const o = {}; CIKTI.forEach((k) => { o[k] = R[k]; });
    o.dilimler = R.dilim_dokumu.satirlar.map((d) => ({ alt: d.alt, ust: d.ust, oran: d.oran, tutar: d.tutar, ucret: d.dilim_ucreti }));
    return o;
  };
  const hesapla = (g, t) => { const x = girdi(g, t); return formul(x) || kod(x); };

  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value || '';
  const n = (v, d) => { v = String(v).trim(); return v === '' ? d : C.num(v); };
  const GORUNUR = { mahkeme: ['dava', 'kira', 'maktu'], dava: ['dava'], kira: ['kira'], icra: ['icra'], erken: ['dava', 'kira', 'maktu'] };
  const smm = root.querySelector('[data-smm]'), dilimKap = root.querySelector('[data-dilim]'), dilimGovde = root.querySelector('[data-o-dilim]');
  const show = (tur) => {
    root.querySelectorAll('[data-alan]').forEach((el) => {
      if (el.dataset.alan === 'tespit') { el.hidden = f.kira_tur.value !== 'tespit'; return; }
      el.hidden = !(GORUNUR[el.dataset.alan] || []).includes(tur);
    });
    root.querySelector('[data-g="maktu"]').hidden = tur === 'icra';
    root.querySelector('[data-g="ust"]').hidden = tur === 'icra';
    root.querySelector('[data-g="davali"]').hidden = tur !== 'dava';
  };
  const tarifeAd = (t) => (t ? 'AAÜT (Resmî Gazete ' + t.rg + ', yürürlük ' + t.yururluk.slice(8, 10) + '.' + t.yururluk.slice(5, 7) + '.' + t.yururluk.slice(0, 4) + ')' : '—');
  const bos = () => {
    ['esas', 'nispi', 'maktu', 'ucret', 'ucret2', 'davali_ucret', 'ust_sinir'].forEach((k) => out(k, '—')); out('not', '');
    if (smm) smm.hidden = true; if (dilimKap) dilimKap.hidden = true;
  };
  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const goster = (e) => {
    bos(); err.textContent = e.message; err.hidden = false;
    const el = typeof e.alan === 'string' ? f.elements.namedItem(e.alan) : null;
    const x = el && typeof el.setAttribute === 'function' ? el : (el && el[0]) || null;
    if (x && typeof x.setAttribute === 'function') { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'vekalet-hata-js'); }
  };
  const calc = () => {
    clear();
    const tur = radio('tur');
    show(tur);
    const et = tur === 'dava' ? 'Davacı lehine vekâlet ücreti' : (tur === 'icra' ? 'İcra takibi vekâlet ücreti' : 'Vekâlet ücreti');
    out('ucret_etiket', et); out('ucret_etiket2', et);
    const tarih = f.tarih.value.trim() || J.BUGUN;
    const t = /^\d{4}-\d{2}-\d{2}$/.test(tarih) ? tarifeAt(tarih) : null;
    out('tarife', tarifeAd(t || tarifeAt(J.BUGUN)));
    const g = { tur, mahkeme: f.mahkeme.value, kira_tur: f.kira_tur.value, kabul: n(f.kabul.value, 0), red: n(f.red.value, 0), aylik: n(f.aylik.value, null),
      eski_kira: n(f.eski_kira.value, 0), takip: n(f.takip.value, null), kesinlesen: n(f.kesinlesen.value, null),
      odeme: f.odeme.checked, tahliye: f.tahliye.checked, erken: f.erken.checked, maddi: f.maddi.checked };
    const girilmedi = (tur === 'dava' && !f.kabul.value.trim() && !f.red.value.trim()) || (tur === 'kira' && !f.aylik.value.trim())
      || (tur === 'icra' && !g.tahliye && !f.takip.value.trim());
    if (girilmedi) return bos();
    const d = C.date(tarih);
    if (!d) return goster(hata(J.E.tarih, 'tarih'));
    if (!t) return goster(hata(J.E.eski, 'tarih'));
    try {
      const r = hesapla(g, t);
      out('esas', money(r.esas)); out('nispi', money(r.nispi)); out('ucret', money(r.ucret)); out('ucret2', money(r.ucret));
      out('davali_ucret', money(r.davali_ucret)); out('ust_sinir', money(r.ust_sinir));
      out('maktu', Object.prototype.hasOwnProperty.call(t.maktu, g.mahkeme) ? money(t.maktu[g.mahkeme]) : '—');
      const u = r.uygulanan, not = [];
      if (tur === 'icra') {
        if (g.tahliye) not.push('Tahliyeye ilişkin icra takibinde maktu ücret uygulanır (md. 11/5).');
        else if (u === 4) not.push('Takip tutarı ' + C.tl(t.icra_esik) + ' TL eşiğini aşmadığı için maktu icra ücreti uygulandı (md. 11/1).');
        else if (u === 3) not.push('Maktu icra ücreti ' + (t.icra_sinir === 'asil_alacak' ? 'asıl alacağı' : 'takipte kesinleşen miktarı') + ' geçemeyeceği için bu tutarla sınırlandı (md. 11/1).');
        else not.push('Takip tutarı eşiği aştığı için nispi ücret uygulandı (md. 11/1).');
        if (g.odeme) not.push('Borçlu ödeme süresinde ödediği için ücretin dörtte üçü alındı (md. 11/4).');
      } else {
        if (u === 2) not.push('Nispi ücret (' + C.tl(r.nispi) + ' TL) mahkemenin maktu ücretinin altında kaldığı için maktu ücret uygulandı (md. ' + (tur === 'kira' ? '9/1' : '13/1') + ').');
        else if (u === 3 && r.esas > 0) not.push('Ücret, hükmedilen miktarı geçemeyeceği için bu miktarla sınırlandı (md. 13/2).');
        else if (u === 4) not.push(tur === 'maktu' ? 'Konusu para olmayan işte maktu ücret uygulanır.' : 'Seçilen iş tarifenin İkinci Kısım Birinci Bölümünde olduğundan konusu para olsa bile maktu ücret uygulanır.');
        if (g.erken) not.push('Ön inceleme tutanağı imzalanmadan sona erdiği için ücretin yarısı alındı (md. 6; idari yargıda birinci savunma süresi, md. 15/1).');
        if (r.ust_sinir > 0) not.push('Mahkeme ücreti tarifedeki miktarın üç katına (' + C.tl(r.ust_sinir) + ' TL) kadar takdir edebilir (md. 3/1).');
      }
      out('not', not.join(' '));
      if (dilimGovde) {
        dilimGovde.textContent = '';
        r.dilimler.forEach((dd) => {
          const tr = document.createElement('tr');
          [C.tl(dd.alt) + ' – ' + (dd.ust === null ? 've üzeri' : C.tl(dd.ust)), '%' + C.fmt(dd.oran), C.tl(dd.tutar), C.tl(dd.ucret)].forEach((v, i) => {
            const td = document.createElement('td'); if (i) td.className = 'r'; td.textContent = v; tr.appendChild(td);
          });
          dilimGovde.appendChild(tr);
        });
        dilimKap.hidden = !(r.dilimler.length && r.esas > 0);
      }
      if (smm) { smm.hidden = !(r.ucret > 0); smm.elements.namedItem('tutar').value = r.ucret.toFixed(2).replace('.', ','); }
    } catch (e) {
      if (!e.alan) throw e;
      goster(e);
    }
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
