/* sgktesvik aracı istemci hesabı — app/tools/sgktesvik/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // Calculator.php ile birebir aynı hesap (app/tools/sgktesvik/Calculator.php: formdan + hesapla).
  const root = document.querySelector('[data-sgktesvik]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]'), ds = root.dataset;
  const asgari = parseFloat(ds.asgari), katsayi = parseFloat(ds.katsayi), isveren = parseFloat(ds.isveren), issizlikO = parseFloat(ds.issizlik);
  const puanI = parseFloat(ds.puanImalat), puanD = parseFloat(ds.puanDiger);
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const clear = () => { root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; }); };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #sgktesvik-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('sgktesvik-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['sgktesvik-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fail = (m, x) => { err.textContent = m; err.hidden = false; inv(x); clear(); };
  const r2 = C.round2, notDestek = root.querySelector('[data-destek-not]');
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla (Calculator::hesapla ile aynı girdiler);
  // yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('sgktesvik') : null;
  const CIKTI = ['pek', 'isverenSgk', 'issizlik', 'maliyet', 'hazine', 'destek', 'sonra', 'toplamMaliyet', 'toplamHazine', 'toplamDestek', 'toplamTesvik', 'toplamSonra'];
  const ALAN = { 'Çalışan sayısı 1 ile 100.000 arasında olmalıdır.': 'kisi', "Kişi başı aylık brüt ücreti girin (0'dan büyük olmalı).": 'brut',
    'Prim gün sayısı 1 ile 30 arasında olmalıdır.': 'gun', 'Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.': 'puan', 'Asgari ücret desteği tutarı 0 veya daha büyük olmalıdır.': 'dtutar' };
  const goster = (v, puan) => {
    ['pek', 'maliyet', 'hazine', 'destek', 'sonra', 'toplamMaliyet', 'toplamHazine', 'toplamDestek', 'toplamSonra'].forEach((key) => out(key, C.tl(v[key])));
    out('toplamTesvik', C.tl(v.toplamTesvik) + '\u00a0TL'); out('puan', String(puan).replace('.', ','));
  };
  // Asgari ücret desteği bitişi (Calculator::destekSonaErdi + Tax::date ile aynı): hesap tarihi seçili dönemin yılı
  // bugünün yılıysa bugün, ileri yılsa 1 Ocak, geçmiş yılsa 31 Aralık.
  const destekBitti = () => {
    const bitis = String(C.params.sgktesvik_destek_bitis || '').trim();
    if (!/^\d{4}-\d{2}-\d{2}$/.test(bitis)) return false;
    // Sunucunun hesap tarihi (Tax::date(); dönem paketinde _tarih) — tarayıcı saati kullanılmaz
    const tarih = String(C.params._tarih || '');
    return /^\d{4}-\d{2}-\d{2}$/.test(tarih) && tarih > bitis;
  };
  const calc = () => {
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ valid(); f.dtutar.disabled = !f.destek.checked;
    const bitti = destekBitti(); if (notDestek) notDestek.hidden = !(f.destek.checked && bitti);
    const bs = f.brut.value.trim(); if (bs === '') return clear();
    const k = f.kisi.value.trim(), g = f.gun.value.trim();
    if (!/^\d{1,6}$/.test(k) || !/^\d{1,2}$/.test(g)) return fail('Çalışan sayısını ve prim gününü tam sayı olarak girin.', [!/^\d{1,6}$/.test(k) && f.kisi, !/^\d{1,2}$/.test(g) && f.gun].filter(Boolean));
    const sektor = f.sektor.value;
    if (sektor !== 'imalat' && sektor !== 'diger') return fail('Sektörü seçin (imalat veya diğer).', f.querySelector('[aria-labelledby="sgktesvik-sektor-lbl"]'));
    const brut = C.num(bs), ps = f.puan.value.trim(), puan = ps === '' ? (sektor === 'imalat' ? puanI : puanD) : C.num(ps);
    const dt = f.destek.checked ? C.num(f.dtutar.value) : 0;
    if (dt === null) return fail('Asgari ücret desteği seçiliyken destek tutarını girin.', f.dtutar);
    if (Number.isNaN(brut) || Number.isNaN(puan) || Number.isNaN(dt)) return fail('Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 33.030,00).', [Number.isNaN(brut) && f.brut, Number.isNaN(puan) && f.puan, Number.isNaN(dt) && f.dtutar].filter(Boolean));
    const kisi = parseInt(k, 10), gun = parseInt(g, 10), dtE = bitti ? 0 : dt;
    if (FR && [brut, puan, dtE, asgari, katsayi, isveren, issizlikO].every(Number.isFinite)) {
      let R;
      try {
        R = FR.hesapla({ kisi, brut, gun, puan, destek_tutari: dtE, asgari_ucret: asgari, tavan_katsayisi: katsayi, isveren_orani: isveren, issizlik_orani: issizlikO }, C.params);
      } catch (e) { return fail(e.message, ALAN[e.message] ? f[ALAN[e.message]] : null); }
      if (R && CIKTI.every((key) => typeof R[key] === 'number')) return goster(R, puan);
    }
    if (!(kisi >= 1 && kisi <= 100000)) return fail('Çalışan sayısı 1 ile 100.000 arasında olmalıdır.', f.kisi);
    if (!(brut > 0 && brut <= 1e9)) return fail("Kişi başı aylık brüt ücreti girin (0'dan büyük olmalı).", f.brut);
    if (!(gun >= 1 && gun <= 30)) return fail('Prim gün sayısı 1 ile 30 arasında olmalıdır.', f.gun);
    if (!(puan >= 0 && puan <= isveren)) return fail('Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.', f.puan);
    if (!(dt >= 0 && dt <= 1e6)) return fail('Asgari ücret desteği tutarı 0 veya daha büyük olmalıdır.', f.dtutar);
    const taban = asgari / 30 * gun, pek = r2(Math.min(Math.max(brut, taban), taban * katsayi));
    const sgk = r2(pek * isveren / 100), iss = r2(pek * issizlikO / 100), maliyet = r2(sgk + iss);
    const hazine = r2(pek * puan / 100), destek = r2(dtE * gun / 30), sonra = r2(Math.max(0, maliyet - hazine - destek));
    goster({ pek, maliyet, hazine, destek, sonra, toplamMaliyet: r2(maliyet * kisi), toplamHazine: r2(hazine * kisi), toplamDestek: r2(destek * kisi),
      toplamTesvik: r2((maliyet - sonra) * kisi), toplamSonra: r2(sonra * kisi) }, puan);
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
