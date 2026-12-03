/* Site Ayarları ve Parametre dönemleri: satır başına "Uygula" ve "Varsayılana dön" — bağımlılıksız, ES2020.
   JS kapalıyken düğmeler formaction ile tüm formu gönderir; sunucu yalnız düğmenin adını verdiği ayarı işler
   (varsayılana dönüşte önce onay sayfası gelir). Bu betik aynı isteği fetch ile yalnız o satırın değeriyle gönderir,
   sayfayı yenilemeden satırı günceller; "Varsayılana dön" öncesinde onay sorar. */
(() => {
  'use strict';
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  // Varsayılan renk örnekleri (satır içi style yerine CSSOM; CSP)
  document.querySelectorAll('[data-renk]').forEach((s) => { s.style.backgroundColor = s.dataset.renk; });

  document.querySelectorAll('form[data-ayar-form]').forEach((form) => {
    const parametre = form.dataset.ayarTur === 'parametre';

    const alanlar = (satir) => Array.from(satir.querySelectorAll('input[name], select[name], textarea[name]'))
      .filter((el) => !el.disabled && el.type !== 'submit' && el.name.startsWith(parametre ? 'v[' : 's['));

    const durum = (satir, mesaj, ok) => {
      const d = satir.querySelector('[data-ayar-durum]');
      if (!d) return;
      d.textContent = mesaj;
      d.classList.toggle('is-hata', !ok);
      d.classList.toggle('is-ok', ok);
      clearTimeout(d._t);
      d._t = setTimeout(() => { d.textContent = ''; }, 6000);
    };

    const degerYaz = (satir, deger) => {
      alanlar(satir).forEach((el) => {
        if (el.type === 'hidden') return;
        if (el.type === 'checkbox') el.checked = deger === '1';
        else el.value = deger;
        const renk = el.previousElementSibling;
        if (renk && renk.matches('[data-color-sync]') && /^#[0-9a-f]{6}$/i.test(deger)) renk.value = deger;
      });
    };

    const guncelle = (satir, d) => {
      const rozet = satir.querySelector('[data-ayar-rozet]');
      const geri = satir.querySelector('[data-ayar-varsayilan]');
      const isaretli = parametre ? !!d.set : !!d.changed;
      if (rozet) rozet.hidden = !isaretli;
      satir.classList.toggle(parametre ? 'is-set' : 'is-degisti', isaretli);
      satir.setAttribute(parametre ? 'data-f-dolu' : 'data-f-degisen', isaretli ? '1' : '0');
      if (geri) geri.disabled = !isaretli || (!parametre && (d.default === null || d.default === undefined));
      satir.classList.remove('is-kirli');
    };

    form.addEventListener('input', (e) => { e.target.closest('[data-ayar]')?.classList.add('is-kirli'); });

    form.addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-ayar-uygula], [data-ayar-varsayilan]');
      if (!btn || btn.disabled) return;
      const satir = btn.closest('[data-ayar]');
      if (!satir) return;
      e.preventDefault();
      const geriDon = btn.hasAttribute('data-ayar-varsayilan');
      const etiket = (btn.getAttribute('aria-label') || '').replace(/^[^:]*:\s*/, '');
      if (geriDon && !window.confirm('"' + etiket + '" varsayılan değerine döndürülsün mü? Şu anki değer kaybolur.')) return;
      const fd = new FormData();
      fd.append('_csrf', csrf);
      fd.append(btn.name, btn.value);
      const donem = form.querySelector('input[name=valid_from]');
      if (donem) fd.append('valid_from', donem.value);
      if (geriDon) fd.append('onay', '1');
      else alanlar(satir).forEach((el) => { if (el.type !== 'checkbox' || el.checked) fd.append(el.name, el.value); });
      btn.disabled = true;
      let d;
      try {
        const r = await fetch(btn.formAction, { method: 'POST', body: fd, credentials: 'same-origin',
          headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf, Accept: 'application/json' } });
        d = await r.json();
      } catch (_) {
        d = { ok: false, message: 'Sunucu yanıtı okunamadı; sayfayı yenileyip tekrar deneyin.' };
      }
      btn.disabled = false;
      if (d.ok && 'value' in d) {
        if (geriDon || parametre) degerYaz(satir, d.value);
        guncelle(satir, d);
      }
      durum(satir, d.message || (d.ok ? 'Kaydedildi.' : 'İşlem başarısız.'), !!d.ok);
    });
  });

  // Site Ayarları: arama/süzgeç etkinken sekmeler gizlenir, eşleşen tüm gruplar başlıklarıyla görünür.
  const sekmeler = document.querySelector('[data-ayar-sekmeler]');
  const ayarForm = document.querySelector('form[data-ayar-form]:not([data-ayar-tur])');
  if (sekmeler && ayarForm) {
    document.addEventListener('liste:suzuldu', (e) => {
      const etkin = !!e.detail?.etkin;
      sekmeler.hidden = etkin;
      ayarForm.classList.toggle('is-arama', etkin);
      const paneller = ayarForm.querySelectorAll('[data-panel]');
      if (etkin) paneller.forEach((p) => { p.hidden = false; });
      else (sekmeler.querySelector('.is-active') || sekmeler.querySelector('[data-tab]'))?.click();
    });
  }
})();
