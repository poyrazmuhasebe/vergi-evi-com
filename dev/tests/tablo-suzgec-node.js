/* assets/js/tablo-suzgec.js için node koşum düzeni (DOM taklidi, bağımlılıksız). dev/tests/_arama_cekirdek.php çağırır:
   node tablo-suzgec-node.js '<json: {satirlar: [[hücre, …] | {grup: true, h: [hücre, …]}], ara: "…", sinif: "tbl-hesap-plani"}>'
   Çıktı: {gorunur: [ilk hücre, …], durum: "…", kutu: "girdi değeri"}. textmatch.js de yüklenir (window.TextMatch). */
'use strict';
const fs = require('fs');
const path = require('path');
const girdi = JSON.parse(process.argv[2] || '{}');
const kok = path.join(__dirname, '..', '..');

const sinifListesi = (dizi) => ({ contains: (c) => dizi.includes(c), add: (c) => dizi.push(c) });
const ogeYap = (tag) => {
  const o = { tagName: tag.toUpperCase(), children: [], attrs: {}, value: '', textContent: '', className: '', hidden: false, dinle: {} };
  o.setAttribute = (k, v) => { o.attrs[k] = String(v); };
  o.append = (...c) => { o.children.push(...c); };
  o.addEventListener = (ad, f) => { o.dinle[ad] = f; };
  return o;
};
const satirlar = (girdi.satirlar || []).map((s) => {
  const grup = !Array.isArray(s) && s.grup;
  const h = Array.isArray(s) ? s : s.h;
  const cells = h.map((t) => ({ textContent: String(t) }));
  return { cells, textContent: h.join(''), classList: sinifListesi(grup ? ['grup'] : []), hidden: false };
});
let kutu = null;
const wrap = { parentNode: { insertBefore: (k) => { kutu = k; } } };
const tablo = {
  tBodies: [{ rows: satirlar }],
  classList: sinifListesi(['tbl-suzgec'].concat(girdi.sinif ? [girdi.sinif] : [])),
  closest: () => wrap,
  contains: () => false,
};
global.window = {};
global.document = {
  querySelectorAll: () => [tablo],
  getElementById: () => null,
  createElement: ogeYap,
};
global.location = { search: '?ara=' + encodeURIComponent(girdi.ara || ''), hash: '' };
global.URLSearchParams = URLSearchParams;
// eslint-disable-next-line no-eval
(0, eval)(fs.readFileSync(path.join(kok, 'assets/js/textmatch.js'), 'utf8'));
global.TextMatch = window.TextMatch;
(0, eval)(fs.readFileSync(path.join(kok, 'assets/js/tablo-suzgec.js'), 'utf8'));
const inp = kutu ? kutu.children[1] : null;
const durum = kutu ? kutu.children[2] : null;
process.stdout.write(JSON.stringify({
  gorunur: satirlar.filter((r) => !r.hidden).map((r) => r.cells[0].textContent),
  durum: durum ? durum.textContent : null,
  kutu: inp ? inp.value : null,
}));
