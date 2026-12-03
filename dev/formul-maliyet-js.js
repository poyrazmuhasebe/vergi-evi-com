/* Formül dili maliyet regresyonu — JS tarafı (dev/tests/formul-dil-maliyet.php çağırır; node gerekir).
   Girdi (stdin): {ad: [tanım, girdi]}. Çıktı: {ad: {sure_ms, sonuc}} — sonuc "tamam:<işlem>" ya da hata metni. */
'use strict';
const path = require('path');
const F = require(path.join(__dirname, '..', 'assets', 'js', 'formul.js'));
let girdi = '';
process.stdin.setEncoding('utf8');
process.stdin.on('data', (c) => { girdi += c; });
process.stdin.on('end', () => {
  const j = JSON.parse(girdi), out = {};
  for (const [ad, [t, g]] of Object.entries(j)) {
    const d = F.derle(t);
    const t0 = process.hrtime.bigint();
    let s;
    try { s = 'tamam:' + F.calistir(d, g, () => null).islem; } catch (e) { s = e instanceof F.Hata || e instanceof F.DogrulamaHatasi ? e.message : 'beklenmeyen: ' + e; }
    out[ad] = { sure_ms: Number(process.hrtime.bigint() - t0) / 1e6, sonuc: s };
  }
  process.stdout.write(JSON.stringify(out));
});
