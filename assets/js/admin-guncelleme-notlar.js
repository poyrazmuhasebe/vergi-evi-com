/* Yönetim paneli: Güncelleme notları (OG v2 İP-7) — bağımlılıksız, ES2020. Ekran JS olmadan da tam çalışır (form gönderimi);
   bu dosya yalnız "bu sayfadaki okunmamışların tümünü seç" kutusunu açar ve seçim sayısını duyurur (yalnız textContent). */
(() => {
  'use strict';
  const form = document.querySelector('[data-og-not-form]');
  if (!form) return;
  const tumu = form.querySelector('[data-og-not-tumu]');
  const kutular = () => Array.from(form.querySelectorAll('[data-og-not-sec]'));
  const sayi = form.querySelector('[data-og-not-sayi]');
  const seciliDugme = form.querySelector('[data-og-not-secili]');
  const guncelle = () => {
    const k = kutular();
    const n = k.filter((x) => x.checked).length;
    if (sayi) sayi.textContent = n > 0 ? n + ' not seçili' : '';
    if (seciliDugme) seciliDugme.disabled = n === 0;
    if (tumu) {
      tumu.checked = k.length > 0 && n === k.length;
      tumu.indeterminate = n > 0 && n < k.length;
    }
  };
  form.querySelectorAll('.og-js').forEach((el) => { el.hidden = false; });
  if (tumu) {
    tumu.disabled = kutular().length === 0;
    tumu.addEventListener('change', () => {
      kutular().forEach((x) => { x.checked = tumu.checked; });
      guncelle();
    });
  }
  form.addEventListener('change', (ev) => {
    if (ev.target && ev.target.matches && ev.target.matches('[data-og-not-sec]')) guncelle();
  });
  guncelle();
})();
