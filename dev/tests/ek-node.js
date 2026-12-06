/* assets/js/calc-kit.js → Calc.ek / Calc.sonSozcuk / Calc.ekli için node koşum düzeni (DOM taklidi, bağımlılıksız).
   dev/tests/_turkce_ek.php çağırır: stdin'den JSON [[sayı, tür], …] (sayı: number ya da string) okur,
   stdout'a [[sonSozcuk, ek, ekli] | ["HATA", mesaj], …] yazar. */
'use strict';
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const kok = path.join(__dirname, '..', '..');
const vakalar = JSON.parse(fs.readFileSync(0, 'utf8') || '[]');
const ctx = {
  window: {},
  document: { getElementById: () => null, querySelector: () => null, addEventListener: () => {}, createElement: () => ({}) },
};
vm.createContext(ctx);
vm.runInContext(fs.readFileSync(path.join(kok, 'assets', 'js', 'calc-kit.js'), 'utf8'), ctx);
const C = ctx.window.Calc;
const sonuc = vakalar.map(([sayi, tur]) => {
  try {
    return [C.sonSozcuk(sayi), C.ek(sayi, tur), C.ekli(sayi, tur)];
  } catch (e) {
    return ['HATA', String(e.message)];
  }
});
process.stdout.write(JSON.stringify(sonuc));
