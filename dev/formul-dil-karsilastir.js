/* Formül dili dalga 3a ekleri — PHP ↔ JS eşitlik koşucusu (dev/tests/formul-dil.php çağırır; node gerekir, sunucuda gerekmez).
   Girdi (stdin): ilk satır JSON {ifadeler: [...]} (formüller), sonra her satır JSON [ifade_no, {değişkenler}, {sonuc}|{hata}] (PHP sonucu)
   ya da "u x y r" (üs: Us::us(x, y) = r, kısa gidiş-dönüş gösterimi). Çıktı: {n, fark, ornek}. */
'use strict';
const path = require('path');
const F = require(path.join(__dirname, '..', 'assets', 'js', 'formul.js'));
const ayni = (a, b) => Object.is(a, b) || (a === 0 && b === 0) || (Number.isNaN(a) && Number.isNaN(b));
const rl = require('readline').createInterface({ input: process.stdin });
let ast = null, n = 0, fark = 0;
const ornek = [];
const tab = Object.create(null);
rl.on('line', (l) => {
  if (ast === null) {
    const j = JSON.parse(l);
    ast = j.ifadeler.map((x) => F.ayristir(x));
    Object.assign(tab, j.tablolar || {});
    return;
  }
  n++;
  if (l[0] === 'u') {
    const [, x, y, r] = l.split(' ');
    const g = F.us(Number(x), Number(y)), b = r === 'INF' ? Infinity : (r === '-INF' ? -Infinity : (r === 'NAN' ? NaN : Number(r)));
    if (!ayni(g, b)) { fark++; if (ornek.length < 5) ornek.push(['us', x, y, r, g]); }
    return;
  }
  const [i, v, php] = JSON.parse(l);
  let js;
  try {
    js = { sonuc: new F.Degerlendirici(Object.assign(Object.create(null), v), tab, () => null).deger(ast[i]) };
  } catch (e) {
    js = e instanceof F.Hata ? { hata: e.message } : { beklenmeyen: String(e && e.stack) };
  }
  if (JSON.stringify(js) !== JSON.stringify(php) && !(js.sonuc !== undefined && php.sonuc !== undefined && ayni(js.sonuc, php.sonuc))) {
    fark++;
    if (ornek.length < 5) ornek.push([i, v, php, js]);
  }
});
rl.on('close', () => process.stdout.write(JSON.stringify({ n, fark, ornek })));
