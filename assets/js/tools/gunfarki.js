/* Tarih ve Gün Farkı Hesaplama — app/tools/gunfarki/Calculator.php ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-gunfarki]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const YIL_ALT = 1900, YIL_UST = 2200;
  const BIRIM = { gun: 'gün', hafta: 'hafta', ay: 'ay', yil: 'yıl' };
  const AZAMI = { gun: 110000, hafta: 15700, ay: 3600, yil: 300 };
  const GUNLER = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const n0 = (n) => C.tl(n, 0);
  const idiv = (a, b) => Math.trunc(a / b);

  // Calculator::gunNoYmd / tarih (H. Hinnant) karşılığı
  const gunNoYmd = (y, m, d) => {
    y -= m <= 2 ? 1 : 0;
    const era = idiv(y >= 0 ? y : y - 399, 400), yoe = y - era * 400;
    const doy = idiv(153 * (m + (m > 2 ? -3 : 9)) + 2, 5) + d - 1;
    const doe = yoe * 365 + idiv(yoe, 4) - idiv(yoe, 100) + doy;
    return era * 146097 + doe - 719468;
  };
  const tarih = (z) => {
    z += 719468;
    const era = idiv(z >= 0 ? z : z - 146096, 146097), doe = z - era * 146097;
    const yoe = idiv(doe - idiv(doe, 1460) + idiv(doe, 36524) - idiv(doe, 146096), 365);
    const doy = doe - (365 * yoe + idiv(yoe, 4) - idiv(yoe, 100)), mp = idiv(5 * doy + 2, 153);
    const d = doy - idiv(153 * mp + 2, 5) + 1, m = mp < 10 ? mp + 3 : mp - 9;
    return [yoe + era * 400 + (m <= 2 ? 1 : 0), m, d];
  };
  const ayGunu = (y, m) => (m === 2 ? (((y % 4 === 0 && y % 100 !== 0) || y % 400 === 0) ? 29 : 28) : ([4, 6, 9, 11].includes(m) ? 30 : 31));
  const ayEkle = (y, m, d, k) => { const t = y * 12 + (m - 1) + k, ny = Math.floor(t / 12), nm = ((t % 12) + 12) % 12 + 1; return [ny, nm, Math.min(d, ayGunu(ny, nm))]; };
  const haftaGunu = (z) => (((z + 4) % 7) + 7) % 7;
  const gunNo = (iso) => {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || '')); if (!m) return null;
    const y = +m[1], mo = +m[2], d = +m[3];
    if (y < YIL_ALT || y > YIL_UST || mo < 1 || mo > 12 || d < 1 || d > ayGunu(y, mo)) return null;
    return gunNoYmd(y, mo, d);
  };
  const tr = (z) => { const [y, m, d] = tarih(z); return String(d).padStart(2, '0') + '.' + String(m).padStart(2, '0') + '.' + y; };
  const hata = (msg, alan) => { const e = new Error(msg); e.alan = alan; return e; };

  // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/gunfarki/formul.json); yoksa ya da hata verirse aşağıdaki yedek hesap.
  // Doğrulama hatası (Formul.DogrulamaHatasi, e.alan) olduğu gibi fırlar; formül kusurunda null.
  const FR = window.Formul ? window.Formul.arac('gunfarki') : null, YER = '2000-01-01';
  const iso = (z) => { const [y, m, d] = tarih(z); return String(y).padStart(4, '0') + '-' + String(m).padStart(2, '0') + '-' + String(d).padStart(2, '0'); };
  const formul = (g) => {
    if (!FR) return null;
    const R = FR.hesapla(g, {});
    if (!R || !['gun', 'hafta', 'haftaGun', 'ayToplam', 'ayGun', 'yil', 'ay', 'basHaftaGunu', 'bitHaftaGunu', 'sonucHaftaGunu', 'fark'].every((k) => typeof R[k] === 'number')
      || !['bas', 'bit', 'sonuc'].every((k) => typeof R[k] === 'string') || typeof R.ters !== 'boolean' || typeof R.kirpildi !== 'boolean') return null;
    return R;
  };
  const fark = (bas, bit, dahil) => {
    const fa = gunNo(bas), fb = gunNo(bit);
    const R = formul({ mod: 'fark', bas: fa === null ? YER : iso(fa), bas_gecerli: fa === null ? 0 : 1, bit: fb === null ? YER : iso(fb), bit_gecerli: fb === null ? 0 : 1,
      dahil: dahil ? 1 : 0, tarih: YER, tarih_gecerli: 0, yon: 1, miktar: 0, birim: 'gun' });
    if (R && gunNo(R.bas) !== null && gunNo(R.bit) !== null) {
      return { a: gunNo(R.bas), b: gunNo(R.bit), ters: R.ters, dahil, gun: R.gun, hafta: R.hafta, haftaGun: R.haftaGun, ayToplam: R.ayToplam, ayGun: R.ayGun, yil: R.yil, ay: R.ay };
    }
    if (FR && FR.sunucuda) return null; // süre sınırı aşıldı: canlı hesap bırakılır, form sunucuya gider
    let a = gunNo(bas); if (a === null) throw hata('Başlangıç tarihini seçin (' + YIL_ALT + '–' + YIL_UST + ' arası).', 'bas');
    let b = gunNo(bit); if (b === null) throw hata('Bitiş tarihini seçin (' + YIL_ALT + '–' + YIL_UST + ' arası).', 'bit');
    const ters = b < a; if (ters) [a, b] = [b, a];
    const son = dahil ? b + 1 : b, gun = son - a;
    const [y0, m0, d0] = tarih(a), [by, bm] = tarih(son);
    let k = (by - y0) * 12 + (bm - m0);
    while (k > 0 && gunNoYmd(...ayEkle(y0, m0, d0, k)) > son) k--;
    const kalan = son - gunNoYmd(...ayEkle(y0, m0, d0, k));
    return { a, b, ters, dahil, gun, hafta: idiv(gun, 7), haftaGun: gun % 7, ayToplam: k, ayGun: kalan, yil: idiv(k, 12), ay: k % 12 };
  };
  const ekle = (t, yon, miktar, birim) => {
    const ft = gunNo(t), fbr = BIRIM[birim] ? birim : 'gun';
    const R = formul({ mod: 'ekle', bas: YER, bas_gecerli: 0, bit: YER, bit_gecerli: 0, dahil: 0, tarih: ft === null ? YER : iso(ft), tarih_gecerli: ft === null ? 0 : 1,
      yon, miktar, birim: fbr });
    if (R && ft !== null && gunNo(R.sonuc) !== null) return { a: ft, z: gunNo(R.sonuc), fark: R.fark, kirpildi: R.kirpildi, yon, miktar, birim: fbr };
    if (FR && FR.sunucuda) return null;
    const a = gunNo(t); if (a === null) throw hata('Tarihi seçin (' + YIL_ALT + '–' + YIL_UST + ' arası).', 'tarih');
    if (!BIRIM[birim]) birim = 'gun';
    if (miktar < 0 || miktar > AZAMI[birim]) throw hata('Miktarı 0 ile ' + n0(AZAMI[birim]) + ' ' + BIRIM[birim] + ' arasında tam sayı olarak girin.', 'miktar');
    let z, kirpildi = false;
    if (birim === 'gun' || birim === 'hafta') z = a + yon * miktar * (birim === 'hafta' ? 7 : 1);
    else {
      const [y, m, d] = tarih(a), r = ayEkle(y, m, d, yon * miktar * (birim === 'yil' ? 12 : 1));
      kirpildi = r[2] !== d; z = gunNoYmd(...r);
    }
    const zy = tarih(z)[0];
    if (zy < YIL_ALT || zy > YIL_UST) throw hata('Sonuç tarihi ' + YIL_ALT + '–' + YIL_UST + ' aralığının dışında kalıyor; miktarı küçültün.', 'miktar');
    return { a, z, fark: z - a, kirpildi, yon, miktar, birim };
  };

  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const fail = (e) => {
    err.textContent = e.message; err.hidden = false; out('ana', '—');
    const x = e.alan && f.elements[e.alan];
    if (x) { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'gunfarki-hata-js'); }
  };
  const bos = () => { out('ana', '—'); ['bas', 'bit', 'gun', 'hafta', 'ayGun', 'ymd', 'eTarih', 'eIslem', 'eSonuc', 'eFark'].forEach((k) => out(k, '—')); };

  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: form sunucuya gönderilir (formul.js)
    clear();
    const mod = radio('mod') === 'ekle' ? 'ekle' : 'fark';
    root.querySelectorAll('[data-only]').forEach((el) => { el.hidden = el.dataset.only !== mod; });
    const cp = root.querySelector('[data-copy-table]'); if (cp) cp.dataset.copyTable = mod === 'ekle' ? '#gunfarki-ekle' : '#gunfarki-sonuc';
    out('anaEtiket', mod === 'ekle' ? 'Sonuç tarihi' : 'İki tarih arasındaki gün');
    try {
      if (mod === 'fark') {
        if (!f.bas.value && !f.bit.value) { bos(); out('not', 'Takvim günü esas alınır; hafta sonu ve resmî tatiller düşülmez.'); return; }
        if (!f.bas.value || !f.bit.value) { bos(); return; }
        const r = fark(f.bas.value, f.bit.value, f.dahil.checked);
        if (!r) return; // formül süre sınırını aştı: sonuç sunucudan gelir
        out('ana', n0(r.gun) + ' gün');
        out('bas', tr(r.a) + ' ' + GUNLER[haftaGunu(r.a)]); out('bit', tr(r.b) + ' ' + GUNLER[haftaGunu(r.b)]);
        out('gun', n0(r.gun) + ' gün'); out('hafta', n0(r.hafta) + ' hafta ' + r.haftaGun + ' gün');
        out('ayGun', n0(r.ayToplam) + ' ay ' + r.ayGun + ' gün'); out('ymd', n0(r.yil) + ' yıl ' + r.ay + ' ay ' + r.ayGun + ' gün');
        out('not', (r.dahil ? 'Başlangıç ve bitiş günü dahil sayıldı.' : 'Başlangıç günü sayılmadı, bitiş günü sayıldı (takvim farkı).')
          + (r.ters ? ' Bitiş tarihi başlangıçtan önce olduğu için tarihler yer değiştirilerek hesaplandı.' : ''));
      } else {
        const ms = f.miktar.value.trim();
        if (!f.tarih.value && !ms) { bos(); out('not', 'Ay ve yıl eklemede gün numarası korunur; hedef ayda o gün yoksa ayın son günü alınır.'); return; }
        if (!ms) { bos(); return; }
        const m = /^\d{1,6}$/.test(ms) ? parseInt(ms, 10) : -1;
        const r = ekle(f.tarih.value, radio('yon') === 'cikar' ? -1 : 1, m, f.birim.value);
        if (!r) return;
        out('ana', tr(r.z) + ' ' + GUNLER[haftaGunu(r.z)]);
        out('eTarih', tr(r.a)); out('eIslem', (r.yon > 0 ? '+ ' : '− ') + n0(r.miktar) + ' ' + BIRIM[r.birim]);
        out('eSonuc', tr(r.z) + ' ' + GUNLER[haftaGunu(r.z)]); out('eFark', n0(Math.abs(r.fark)) + ' gün');
        out('not', r.kirpildi ? 'Hedef ayda bu gün bulunmadığı için sonuç ayın son gününe çekildi.' : 'Ay ve yıl eklemede gün numarası korunur; hedef ayda o gün yoksa ayın son günü alınır.');
      }
    } catch (e) { if (e.alan) fail(e); else throw e; }
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  // Sunucu kipe özgü alanların hepsini görünür basar (JS kapalıyken tek gönderim); JS açılışta seçili kip dışındakini gizler.
  { const mod0 = radio('mod') === 'ekle' ? 'ekle' : 'fark'; root.querySelectorAll('[data-only]').forEach((el) => { el.hidden = el.dataset.only !== mod0; }); }
  if (f.bas.value || f.bit.value || f.tarih.value || f.miktar.value) calc();
});
