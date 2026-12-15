/* Memur maaşı — yayındaki formülle (Yönetim → Hesaplama formülleri) anında hesap.
   Formül yoksa / bozuksa / sunucuya bırakıldıysa canlı hesap yapılmaz; form POST ile sunucuda hesaplanır
   (app/tools/memurmaasi/Calculator.php, koddaki yedek hesap). Girdi hazırlığı Calculator::sorgu + formulGirdisi ile aynı. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-memurmaasi]');
  if (!root || !window.Calc || !window.Formul) return;
  const f = root.querySelector('form');
  const C = window.Calc;
  let veri = {};
  try { veri = JSON.parse((document.getElementById('memurmaasi-veri') || {}).textContent || '{}'); } catch (_) { veri = {}; }
  // Rejim satır etiketleri formül olmasa da seçimle değişir
  const rejimGoster = () => {
    const r = (f.querySelector('[name="rejim"]:checked') || {}).value === '5434' ? '5434' : '5510';
    root.querySelectorAll('[data-rejim]').forEach((el) => { el.hidden = el.dataset.rejim !== r; });
    return r;
  };
  f.addEventListener('change', (e) => { if (e.target && e.target.name === 'rejim') rejimGoster(); });
  const FR = window.Formul.arac('memurmaasi');
  if (!FR) return;
  const SAYI = { ay: 'ay', derece: 'derece', kademe: 'kademe', kderece: 'kesenek_derece', kkademe: 'kesenek_kademe', ek: 'ek_gosterge',
    hizmet: 'hizmet_yili', yan: 'yan_odeme_puani', risk: 'is_riski_puani', temin: 'temin_guclugu_puani', mali: 'mali_sorumluluk_puani',
    oht: 'oht_orani', oht_ilave: 'oht_ilave_puani', ekodeme: 'ek_odeme_orani', makam: 'makam_tazminati', c06: 'cocuk_0_6', c6: 'cocuk_6_ustu',
    ec06: 'engelli_cocuk_0_6', ec6: 'engelli_cocuk_6_ustu', aidat: 'sendika_aidati', bes_tutar: 'bes_tutari', engelli: 'engelli_derece',
    kumulatif: 'kumulatif_matrah' };
  const SECIM = { medeni: 'medeni', es: 'es_calisiyor', sendika: 'sendika', bes: 'bes' };
  const sn = (x) => (Number.isFinite(x) ? x : -1);
  const deger = (ad) => {
    const el = f.elements[ad];
    if (!el) return '';
    return String(el.value || '').trim();
  };
  const tarihTr = (t) => t.slice(8, 10) + '.' + t.slice(5, 7) + '.' + t.slice(0, 4);
  const yaz = (R, g) => {
    root.querySelectorAll('[data-o]').forEach((el) => {
      let v = R ? R[el.dataset.o] : null;
      if (el.dataset.f === 'girdi') v = R ? C.round2(g.makam_tazminati) : null;
      el.textContent = v === null || v === undefined ? '—' : C.tl(v) + ' TL';
    });
    root.querySelectorAll('[data-satir]').forEach((tr) => {
      const k = tr.dataset.satir;
      const v = !R ? 0 : (k === 'makam' ? C.round2(g.makam_tazminati) : R[k]);
      tr.hidden = !(v > 0);
    });
    const tah = !!R && g.kumulatif_girildi === 0 && g.ay > 1;
    root.querySelectorAll('[data-tahmini],[data-tahmini-etiket]').forEach((el) => { el.hidden = !tah; });
    const mk = root.querySelector('[data-makam5434]');
    if (mk) mk.hidden = !(R && g.rejim === '5434' && C.round2(g.makam_tazminati) > 0);
    const not = root.querySelector('[data-katsayi-not]');
    if (not && R && Array.isArray(veri.katsayilar) && veri.katsayilar.length) {
      let s = veri.katsayilar[0];
      veri.katsayilar.forEach((r) => { if (r[0] <= g.donem) s = r; });
      not.textContent = 'Uygulanan katsayılar (' + tarihTr(s[0]) + ' itibarıyla): aylık ' + C.fmt(s[1], 6) + ', taban ' + C.fmt(s[2], 6) + ', yan ödeme ' + C.fmt(s[3], 6) + '.';
    }
  };
  // true: tarayıcıda hesaplandı (gönderim engellenir); false: form sunucuya gider
  const calc = () => {
    C.clearErrors(f);
    const rejim = rejimGoster();
    if (!deger('hizmet')) { yaz(null, {}); return true; }
    const n = {};
    Object.keys(SAYI).forEach((k) => { const v = deger(k); n[k] = v === '' ? null : C.num(v); });
    const bozuk = Object.keys(SAYI).filter((k) => n[k] !== null && Number.isNaN(n[k]));
    if (bozuk.length) { yaz(null, {}); C.markErrors(f, bozuk, 'Sayıları yalnızca rakamla girin (ondalık için virgül).'); return true; }
    const ay = n.ay ?? 0, eng = n.engelli ?? 0;
    if (!(Number.isFinite(ay) && ay >= 1 && ay <= 12 && Math.floor(ay) === ay)) { yaz(null, {}); C.markErrors(f, ['ay'], 'Ayı seçin (Ocak–Aralık).'); return true; }
    if (!(Number.isFinite(eng) && eng >= 0 && eng <= 3 && Math.floor(eng) === eng)) { yaz(null, {}); C.markErrors(f, ['engelli'], 'Engellilik derecesini seçin (yok, 1, 2 ya da 3).'); return true; }
    // Yıl: formdaki yıl seçici (sunucunun sunduğu yıllar), yoksa sunucunun hesap yılı; tarayıcı saati kullanılmaz
    const yilSec = f.querySelector('[name="donem"]');
    const yil = (yilSec && /^\d{4}$/.test(yilSec.value)) ? yilSec.value : String(veri.yil || '');
    if (!/^\d{4}$/.test(yil)) return false;
    const g = { donem: yil + '-' + String(ay).padStart(2, '0') + '-01', rejim };
    Object.keys(SAYI).forEach((k) => { if (k !== 'ay' && k !== 'engelli') g[SAYI[k]] = sn(n[k] ?? 0); });
    g.kesenek_derece = n.kderece === null ? g.derece : sn(n.kderece);
    g.kesenek_kademe = n.kkademe === null ? g.kademe : sn(n.kkademe);
    Object.keys(SECIM).forEach((k) => { g[SECIM[k]] = deger(k); });
    g.engelli_indirimi = eng > 0 && veri.engelli ? Number(veri.engelli[eng]) : 0;
    g.kumulatif_girildi = n.kumulatif === null ? 0 : 1;
    let R;
    try {
      R = FR.hesapla(g);
    } catch (e) {
      if (!(e instanceof window.Formul.DogrulamaHatasi)) throw e;
      // Katsayısı yayımlanmamış ay: sunucudaki gibi kayıtlı son katsayıların kapsadığı aylar eklenir
      const ipucu = e.message.startsWith('Bu ay için memur maaş katsayıları henüz yayımlanmadı') && root.dataset.katsayiIpucu ? ' ' + root.dataset.katsayiIpucu : '';
      yaz(null, {}); C.markErrors(f, (e.alan || 'hizmet').split(','), e.message + ipucu); return true;
    }
    if (!R) { yaz(null, {}); return false; }
    g.ay = ay;
    yaz(R, g);
    return true;
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { if (calc()) e.preventDefault(); });
});
