/* İcra Masrafı Hesaplama — app/tools/icramasrafi/Calculator.php ile birebir aynı hesap (calc-kit.js ve vekalet-motor.js'den sonra, defer).
   İcra vekâlet ücreti vekalet aracının ortak motorundan (window.VekaletMotor; Calculator::vekaletUcreti ile aynı). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-icramasrafi]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('icramasrafi-js').textContent); } catch (_) { J = {}; }
  const P = J.P;
  if (!P) return;
  const VM = window.VekaletMotor && J.V ? window.VekaletMotor(J.V) : null;
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const money = (n) => C.tl(n) + ' TL';
  const r2 = C.round2;
  const hata = (msg, alan) => { const e = new Error(msg); e.alan = alan; return e; };
  const sn = (x) => (x === null || x === undefined ? -1 : (Number.isFinite(x) && Math.abs(x) <= 1e15 ? x : -2));
  const CIKTI = ['basvurma', 'mts_harci', 'pesin', 'vekalet_suret', 'vekalet_pulu_toplam', 'tebligat_toplam', 'avans_tutari', 'acilis_toplam',
    'tahsil_harci', 'mahsup', 'odenecek_tahsil', 'cezaevi', 'vekalet', 'borcluya_yuklenen', 'alacakliya_kalan'];

  // Calculator::vekaletUcreti: avukatlı takipte AAÜT md. 11 (bugünkü tarife, kesinleşen = takip tutarı); aksi hâlde 0
  const vekaletUcreti = (tutar, vekaletname, odeme) => {
    if (!VM || tutar === null || !Number.isFinite(tutar) || !(tutar > 0) || tutar > 1e12 || vekaletname === null || !(vekaletname >= 1)) return [0, null];
    const t = VM.tarifeAt(J.BUGUN);
    if (!t) return [0, null];
    try { return [VM.kod(VM.girdi({ tur: 'icra', takip: tutar, kesinlesen: null, odeme }, t)).ucret, t]; } catch (_) { return [0, null]; }
  };
  const girdi = (g, vu) => ({
    takip_turu: g.takip_turu, asama: g.asama, tutar: sn(g.tutar), borclu: sn(g.borclu), vekaletname: sn(g.vekaletname), tebligat: sn(g.tebligat),
    avans: sn(g.avans), tahsil: sn(g.tahsil), vekalet_ucreti: vu,
    basvurma_harci: P.basvurma, pesin_binde: P.pesin_binde, oran_haciz_oncesi: P.tahsil_haciz_oncesi, oran_haciz_sonrasi: P.tahsil_haciz_sonrasi,
    oran_satis: P.tahsil_satis, oran_maas: P.tahsil_maas, mts_yuzde: P.mts_yuzde, cezaevi_yuzde: P.cezaevi_yuzde,
    vekalet_suret_harci: P.vekalet_suret, vekalet_pulu: P.vekalet_pulu,
  });
  const FR = window.Formul ? window.Formul.arac('icramasrafi') : null;
  const formul = (x) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(x, C.params); } catch (e) { throw hata(e.message, e.alan || 'tutar'); }
    if (!R || !CIKTI.every((k) => typeof R[k] === 'number')) return null;
    return R;
  };
  const kod = (x) => {
    const tam = (v, a, b) => Math.floor(v) === v && v >= a && v <= b;
    if (!J.TURLER.includes(x.takip_turu)) throw hata('Takip türünü seçin.', 'takip_turu');
    if (!(x.tutar > 0 && x.tutar <= 1e12)) throw hata('Takip tutarını girin (0\'dan büyük, ör. 100.000,00).', 'tutar');
    if (!tam(x.borclu, 1, 100)) throw hata('Borçlu sayısı 1 ile 100 arasında tam sayı olmalı.', 'borclu');
    if (!tam(x.vekaletname, 0, 50)) throw hata('Vekâletname sayısı 0 ile 50 arasında tam sayı olmalı.', 'vekaletname');
    if (!(x.tebligat >= 0 && x.tebligat <= 100000)) throw hata('Tebligat ücreti 0 ile 100.000 TL arasında olmalı.', 'tebligat');
    if (!(x.avans >= 0 && x.avans <= 1e9)) throw hata('Gider avansı 0 ile 1 milyar TL arasında olmalı.', 'avans');
    if (!J.ASAMALAR.includes(x.asama)) throw hata('Tahsil aşamasını seçin.', 'asama');
    if (!(x.tahsil > 0 && x.tahsil <= 1e12)) throw hata('Tahsil edilen tutarı girin (0\'dan büyük).', 'tahsil');
    const mts = x.takip_turu === 'mts';
    const mtsHarci = mts ? Math.max(r2(x.tutar * x.mts_yuzde / 100), x.basvurma_harci) : 0;
    const basvurma = mts ? 0 : x.basvurma_harci;
    const pesin = x.takip_turu === 'ilamsiz' ? r2(x.tutar * x.pesin_binde / 1000) : 0;
    const suret = r2(x.vekaletname * x.vekalet_suret_harci), pulu = r2(x.vekaletname * x.vekalet_pulu);
    const tebligat = r2(x.borclu * x.tebligat), avans = x.avans;
    const acilis = r2(basvurma + mtsHarci + pesin + suret + pulu + tebligat + avans);
    const oran = { haciz_oncesi: x.oran_haciz_oncesi, haciz_sonrasi: x.oran_haciz_sonrasi, satis: x.oran_satis }[x.asama] ?? x.oran_maas;
    const tahsilHarci = mts && x.asama === 'haciz_oncesi' ? 0 : r2(x.tahsil * oran / 100);
    const mahsup = mts ? Math.max(0, mtsHarci - x.basvurma_harci) : pesin;
    const odenecek = Math.max(0, r2(tahsilHarci - mahsup));
    const cezaevi = r2(x.tahsil * x.cezaevi_yuzde / 100);
    const vekalet = x.vekalet_ucreti;
    return { basvurma, mts_harci: mtsHarci, pesin, vekalet_suret: suret, vekalet_pulu_toplam: pulu, tebligat_toplam: tebligat, avans_tutari: avans,
      acilis_toplam: acilis, tahsil_harci: tahsilHarci, mahsup, odenecek_tahsil: odenecek, cezaevi, vekalet,
      borcluya_yuklenen: r2(acilis + odenecek + vekalet), alacakliya_kalan: r2(x.tahsil - cezaevi) };
  };

  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value || '';
  const n = (v, d) => { v = String(v).trim(); return v === '' ? d : C.num(v); };
  const bos = () => { CIKTI.forEach((k) => out(k, '—')); out('ana', '—'); out('not', ''); };
  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const calc = () => {
    clear();
    const tur = radio('takip_turu'), mts = tur === 'mts';
    root.querySelector('[data-g="mts"]').hidden = !mts;
    root.querySelector('[data-g="basvurma"]').hidden = mts;
    if (!f.tutar.value.trim()) return bos();
    const g = { takip_turu: tur, asama: f.asama.value, tutar: n(f.tutar.value, null), borclu: n(f.borclu.value, 1), vekaletname: n(f.vekaletname.value, 1),
      tebligat: n(f.tebligat.value, P.tebligat), avans: n(f.avans.value, 0), tahsil: null };
    g.tahsil = f.tahsil.value.trim() === '' ? g.tutar : n(f.tahsil.value, null);
    const odeme = f.odeme.checked;
    const [vu, t] = vekaletUcreti(g.tutar, g.vekaletname, odeme);
    try {
      const x = girdi(g, vu);
      const r = formul(x) || kod(x);
      CIKTI.forEach((k) => out(k, money(r[k])));
      out('ana', money(r.acilis_toplam));
      const not = [];
      if (mts && g.asama === 'haciz_oncesi') not.push('MTS\'de haciz aşamasına geçmeden sonuçlanan takipte ayrıca başvurma ve tahsil harcı alınmaz.');
      if (r.vekalet > 0 && t) not.push('Vekâlet ücreti AAÜT (RG ' + t.rg + ') md. 11\'e göre, takip tutarı kesinleşen miktar sayılarak hesaplandı' + (odeme ? '; ödeme süresinde ödendiği için dörtte üçü alındı.' : '.'));
      not.push('Takipten sonra işleyen faiz tahsil harcının matrahına girmez (HK md. 20). Cezaevi harcı borçluya yükletilemez; alacaklının tahsilatından kesilir.');
      out('not', not.join(' '));
    } catch (e) {
      if (!e.alan) throw e;
      bos(); err.textContent = e.message; err.hidden = false;
      const el = typeof e.alan === 'string' ? f.elements.namedItem(e.alan) : null;
      const x = el && typeof el.setAttribute === 'function' ? el : (el && el[0]) || null;
      if (x && typeof x.setAttribute === 'function') { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'icramasrafi-hata-js'); }
    }
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
