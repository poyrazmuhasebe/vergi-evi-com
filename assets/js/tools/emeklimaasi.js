/* emeklimaasi aracı istemci hesabı — app/tools/emeklimaasi/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // Calculator.php ile birebir aynı hesap (app/tools/emeklimaasi/Calculator.php).
  const root = document.querySelector('[data-emeklimaasi]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]'), ust = parseFloat(root.dataset.ust), gun4b = parseFloat(root.dataset.gun4b);
  const STATU_HATA = 'Sigortalılık statüsünü seçin (4/a veya 4/b).', statuEl = f.querySelector('[aria-labelledby="emeklimaasi-statu-lbl"]');
  const uyari = root.querySelector('[data-gun-uyari]'), not4b = root.querySelector('[data-4b-not]'), satir4b = root.querySelector('[data-gunsart-satir]');
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('emeklimaasi') : null;
  // Yayındaki formül statü kipinden önceki sürümse 4/b yedek hesapla, 4/a eski formülle (Calculator::formulKipli ile aynı)
  const KIPLI = (() => { try { return JSON.parse(document.getElementById('formul-tanim').textContent).tanim.girdiler.some((g) => g.ad === 'statu'); } catch (_) { return false; } })();
  const ALAN = ['abo', 'aylik', 'odenecek', 'tamamlama', 'yil', 'gunSarti', 'gunSartUyari'];
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const clear = () => { root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; }); uyari.hidden = true; };
  // Statü seçimi (boş = 4/a; Calculator::statu ile aynı) ve 4/b bilgi kutusu
  const statu = () => { const v = f.statu.value; return v === '' ? '4a' : v; };
  const sync = () => { const b = statu() === '4b'; not4b.hidden = !b; satir4b.hidden = !b; };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #emeklimaasi-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('emeklimaasi-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['emeklimaasi-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fail = (m, x) => { err.textContent = m; err.hidden = false; inv(x); clear(); };
  const calc = () => {
    sync(); err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ valid();
    // Calculator::girdi() ile aynı doğrulama sırası.
    const g = f.gun.value.trim(), kazanc = C.num(f.kazanc.value), oran = C.num(f.oran.value), ts = f.taban.value.trim(), taban = C.num(ts);
    if (!g && kazanc === null) return clear();
    if (!/^\d{1,5}$/.test(g)) return fail('Prim gün sayısını tam sayı olarak girin (ör. 7200).', f.gun);
    if (kazanc === null) return fail('Ortalama aylık kazancı girin.', f.kazanc);
    if (ts === '') return fail('En düşük emekli aylığını girin (uygulamamak için 0 yazın).', f.taban);
    if (Number.isNaN(kazanc) || oran === null || Number.isNaN(oran) || taban === null || Number.isNaN(taban)) return fail('Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).', [Number.isNaN(kazanc) && f.kazanc, (oran === null || Number.isNaN(oran)) && f.oran, (taban === null || Number.isNaN(taban)) && f.taban].filter(Boolean));
    const st = statu();
    if (st !== '4a' && st !== '4b') return fail(STATU_HATA, statuEl);
    const gun = parseInt(g, 10);
    if (FR && (KIPLI || st === '4a')) {
      let R;
      try { R = FR.hesapla({ gun, kazanc, oran360: oran, aboUst: ust, taban, statu: st }, C.params); } catch (e) {
        const m = e.message;
        return fail(m, m.startsWith('Prim gün') ? f.gun : m.startsWith('Ortalama aylık') ? f.kazanc : m.startsWith('Her 360') ? f.oran : m.startsWith('En düşük') ? f.taban : m === STATU_HATA ? statuEl : null);
      }
      if (R && !KIPLI) R = Object.assign({ gunSarti: 0, gunSartUyari: 0 }, R);
      if (R && ALAN.every((k) => typeof R[k] === 'number')) return goster(R);
    }
    if (!(gun >= 1 && gun <= 20000)) return fail('Prim gün sayısı 1 ile 20.000 arasında olmalıdır.', f.gun);
    if (!(kazanc > 0 && kazanc <= 1e9)) return fail("Ortalama aylık kazancı girin (0'dan büyük olmalı).", f.kazanc);
    if (!(oran > 0 && oran <= 10)) return fail('Her 360 gün için bağlama oranı 0 ile 10 arasında olmalıdır.', f.oran);
    if (!(taban >= 0)) return fail('En düşük aylık tutarı 0 veya daha büyük olmalıdır.', f.taban);
    const abo = Math.min(ust, gun / 360 * oran), aylik = C.round2(kazanc * abo / 100), odenecek = Math.max(aylik, C.round2(taban));
    const gunSarti = st === '4b' ? gun4b : 0;
    goster({ yil: C.round2(gun / 360), abo: C.round2(abo), aylik, tamamlama: C.round2(odenecek - aylik), odenecek, gunSarti, gunSartUyari: st === '4b' && gun < gunSarti ? 1 : 0 });
  };
  const goster = (R) => {
    out('yil', C.tl(R.yil) + ' yıl'); out('abo', '%' + C.tl(R.abo));
    out('aylik', C.tl(R.aylik) + '\u00a0TL'); out('tamamlama', C.tl(R.tamamlama) + '\u00a0TL');
    out('odenecek', C.tl(R.odenecek) + '\u00a0TL'); out('odenecek2', C.tl(R.odenecek) + '\u00a0TL');
    out('gunSarti', R.gunSarti > 0 ? C.tl(R.gunSarti, 0) + ' gün' + (R.gunSartUyari > 0 ? ' (karşılanmıyor)' : ' (karşılanıyor)') : '—');
    uyari.hidden = !(R.gunSartUyari > 0);
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  sync(); if (f.gun.value) calc();
});
