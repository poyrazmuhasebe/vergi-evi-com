/* Memur emekli ikramiyesi — yayındaki formülle (Yönetim → Hesaplama formülleri) anında hesap.
   Formül yoksa / bozuksa / sunucuya bırakıldıysa canlı hesap yapılmaz; form POST ile sunucuda hesaplanır
   (app/tools/emekliikramiye/Calculator.php, koddaki yedek hesap). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-emekliikramiye]');
  if (!root || !window.Calc || !window.Formul) return;
  const FR = window.Formul.arac('emekliikramiye');
  if (!FR) return;
  const C = window.Calc, f = root.querySelector('form');
  const ALANLAR = ['derece', 'kademe', 'ek', 'yil', 'ay', 'onceki', 'kidem'];
  const sn = (x) => (Number.isFinite(x) ? x : -1);
  const bicim = {
    tl: (v) => C.tl(C.round2(v)) + ' TL',
    k6: (v) => C.fmt(v, 6),
    k0: (v) => C.fmt(v, 0),
    tarih: (v) => v.slice(8, 10) + '.' + v.slice(5, 7) + '.' + v.slice(0, 4),
  };
  const yaz = (R) => root.querySelectorAll('[data-o]').forEach((el) => {
    const v = R ? R[el.dataset.o] : null;
    el.textContent = v === null || v === undefined ? '—' : (bicim[el.dataset.f || 'tl'] || bicim.tl)(v);
  });
  // true: tarayıcıda hesaplandı (gönderim engellenir); false: form sunucuya gider
  const calc = () => {
    C.clearErrors(f);
    if (!f.yil.value.trim()) { yaz(null); return true; }
    const n = {};
    ALANLAR.forEach((k) => { n[k] = C.num(f[k].value); });
    const bozuk = ALANLAR.filter((k) => n[k] !== null && Number.isNaN(n[k]));
    if (bozuk.length) { yaz(null); C.markErrors(f, bozuk, 'Sayıları yalnızca rakamla girin (ondalık için virgül).'); return true; }
    if (!/^\d{4}-\d{2}-\d{2}$/.test(f.tarih.value) || !C.date(f.tarih.value)) { yaz(null); C.markErrors(f, 'tarih', 'Emeklilik tarihini seçin.'); return true; }
    let R;
    try {
      R = FR.hesapla({
        tarih: f.tarih.value, derece: sn(n.derece ?? 0), kademe: sn(n.kademe ?? 0), ek_gosterge: sn(n.ek ?? 0), hizmet_yil: sn(n.yil),
        hizmet_ay: sn(n.ay ?? 0), onceki_yil: sn(n.onceki ?? 0), kidem_yil_var: n.kidem === null ? 0 : 1, kidem_yil: n.kidem === null ? 0 : sn(n.kidem),
      });
    } catch (e) {
      if (!(e instanceof window.Formul.DogrulamaHatasi)) throw e;
      // Katsayısı yayımlanmamış tarih: sunucudaki gibi kayıtlı son katsayıların geçerli olduğu son gün eklenir
      const ipucu = e.message.startsWith('Bu tarih için memur maaş katsayıları henüz yayımlanmadı') && root.dataset.katsayiIpucu ? ' ' + root.dataset.katsayiIpucu : '';
      yaz(null); C.markErrors(f, (e.alan || 'yil').split(','), e.message + ipucu); return true;
    }
    if (!R) { yaz(null); return false; }
    yaz(R);
    return true;
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { if (calc()) e.preventDefault(); });
});
