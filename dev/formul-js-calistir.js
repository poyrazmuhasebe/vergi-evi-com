/* Formül dili — JS yorumlayıcı eşitlik koşucusu (dev/tests/formul.php çağırır; node gerekir, sunucuda gerekmez).
   Girdi (stdin, JSON): { vektorler: [{ifade, degiskenler?, tablolar?, param?}], tanimlar: { modul: {tanim, param, girdiler: [ {…}, … ]} } }
   Çıktı (stdout, JSON): { vektorler: [{deger} | {hata}], tanimlar: { modul: { derleme?, testler: [...], sonuclar: [{ciktilar} | {dogrulama} | {hata}] } } } */
'use strict';
const path = require('path');
const F = require(path.join(__dirname, '..', 'assets', 'js', 'formul.js'));
let girdi = '';
process.stdin.setEncoding('utf8');
process.stdin.on('data', (c) => { girdi += c; });
process.stdin.on('end', () => {
  const j = JSON.parse(girdi);
  const nul = (o) => Object.assign(Object.create(null), o || {});
  const pr = (p) => (k) => (p && Object.prototype.hasOwnProperty.call(p, k) ? p[k] : null);
  const out = { vektorler: [], tanimlar: {} };
  for (const v of j.vektorler) {
    try {
      const ev = new F.Degerlendirici(nul(v.degiskenler), nul(v.tablolar), pr(v.param));
      out.vektorler.push({ deger: ev.deger(F.ayristir(v.ifade)) });
    } catch (e) {
      out.vektorler.push(e instanceof F.Hata ? { hata: e.message } : { beklenmeyen: String(e && e.stack) });
    }
  }
  for (const [m, t] of Object.entries(j.tanimlar || {})) {
    const r = { testler: [], sonuclar: [] };
    let d;
    try { d = F.derle(t.tanim, t.izinli || null); } catch (e) { r.derleme = e.message; out.tanimlar[m] = r; continue; }
    r.testler = F.testler(d, pr(t.param)).map((x) => ({ ad: x.ad, gecti: x.gecti, ciktilar: x.ciktilar }));
    for (const g of t.girdiler || []) {
      try { r.sonuclar.push({ ciktilar: Object.assign({}, F.calistir(d, g, pr(t.param)).ciktilar) }); } catch (e) {
        r.sonuclar.push(e instanceof F.DogrulamaHatasi ? { dogrulama: e.message } : (e instanceof F.Hata ? { hata: e.message } : { beklenmeyen: String(e && e.stack) }));
      }
    }
    out.tanimlar[m] = r;
  }
  // Tanım fuzz'ı: yalnız derleme sonucu (hata metni ya da 'tamam')
  out.derlemeler = (j.derlemeler || []).map((x) => { try { F.derle(x.tanim, x.izinli || null); return 'tamam'; } catch (e) { return e instanceof F.Hata ? e.message : 'beklenmeyen: ' + e; } });
  process.stdout.write(JSON.stringify(out));
});
