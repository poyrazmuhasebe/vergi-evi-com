/* PHP round() / Num::round2 ↔ formul.js phpRound / round2 eşitlik koşucusu (dev/tests/formul.php çağırır; node gerekir).
   Girdi (stdin): her satır "x n round(x,n) Num::round2(x)" (PHP kısa gidiş-dönüş gösterimi). Çıktı: {n, fark, ornek}. */
'use strict';
const path = require('path');
const F = require(path.join(__dirname, '..', 'assets', 'js', 'formul.js'));
const ayni = (a, b) => Object.is(a, b) || (a === 0 && b === 0);
const rl = require('readline').createInterface({ input: process.stdin });
let n = 0, fark = 0; const ornek = [];
rl.on('line', (l) => {
  const [x, p, r, r2] = l.split(' ').map(Number);
  n++;
  const g = F.phpRound(x, p), g2 = F.round2(x);
  if (!ayni(g, r) || !ayni(g2, r2)) { fark++; if (ornek.length < 5) ornek.push([x, p, r, g, r2, g2]); }
});
rl.on('close', () => process.stdout.write(JSON.stringify({ n, fark, ornek })));
