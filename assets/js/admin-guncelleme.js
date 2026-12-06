/* Yönetim paneli: Otomatik güncelleme (iş "OG") — bağımlılıksız, ES2020.
   Sorgu İSTEMCİ GÜDÜMLÜDÜR: seçili kaynaklar sırayla, her istekte TEK kaynak olacak biçimde POST …/sorgula (JSON) ile gönderilir.
   Durdur = sonraki istek gönderilmez + süren istek AbortController ile iptal edilir. Pencere kapanırsa döngü doğal olarak durur
   (sunucuda arka plan işi yok); sorgu sürerken beforeunload uyarısı verilir. JS kapalıyken bu dosya hiç çalışmaz; sorgu
   denetimleri [hidden].og-js olarak gelir ve burada görünür yapılır. */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const csrf = $('meta[name="csrf-token"]')?.content || '';
  let veri = {};
  try { veri = JSON.parse($('#og-veri')?.textContent || '{}'); } catch (_) { veri = {}; }
  if (!veri.sorgula) return;

  let calisiyor = false;
  const hazir = veri.hazir !== false; // tablolar kurulmamışsa sorgu düğmeleri pasif
  const ISTEK_SURESI = 35000; // sunucu: kaynak ≤10 sn + uygulamada gölge denetimi (≤20 sn web sınırı); ağ payı ile üst sınır
  $$('.og-js').forEach((el) => { el.hidden = false; });

  // ---------- Kopyala düğmeleri
  $$('[data-og-kopyala]').forEach((b) => {
    const durum = document.createElement('span');
    durum.className = 'og-kopya-durum';
    durum.setAttribute('role', 'status');
    durum.setAttribute('aria-live', 'polite');
    b.after(durum);
    b.addEventListener('click', async () => {
      const kaynak = document.getElementById(b.dataset.ogKopyala);
      const metin = kaynak ? kaynak.textContent.trim() : '';
      let ok = false;
      try { await navigator.clipboard.writeText(metin); ok = true; } catch (_) {
        const sec = window.getSelection();
        const r = document.createRange();
        if (kaynak && sec) { r.selectNodeContents(kaynak); sec.removeAllRanges(); sec.addRange(r); }
        try { ok = document.execCommand('copy'); } catch (__) { ok = false; }
      }
      durum.textContent = ok ? 'Kopyalandı.' : 'Kopyalanamadı; metni seçip kopyalayın.';
      setTimeout(() => { durum.textContent = ''; }, 3000);
    });
  });

  // ---------- Kaynak ayarı: satır değişince yalnız o kaynağı kaydet (JS kapalıyken form düğmesi)
  const kaynakForm = $('[data-og-kaynak-form]');
  if (kaynakForm) {
    const kaydetAlan = $('[data-og-kaydet-alan] .btn', kaynakForm);
    if (kaydetAlan) kaydetAlan.hidden = true;
    kaynakForm.addEventListener('change', async (e) => {
      const el = e.target.closest('[data-og-ayar]');
      if (!el) return;
      const tr = el.closest('tr');
      const kod = tr.dataset.ogKod;
      const durum = $('[data-og-ayar-durum]', tr);
      const aktifK = $('[data-og-ayar="aktif"]', tr);
      const modS = $('[data-og-ayar="mod"]', tr);
      const fd = new FormData();
      fd.append('_csrf', csrf);
      fd.append('islem', 'kaynaklar');
      fd.append('kaynak[' + kod + '][aktif]', aktifK && aktifK.checked ? '1' : '0');
      if (modS && !modS.disabled) fd.append('kaynak[' + kod + '][otomatik_uygula]', modS.value);
      const geriAl = () => {
        if (el.type === 'checkbox') el.checked = !el.checked;
        else el.value = el.value === '1' ? '0' : '1';
      };
      if (durum) { durum.className = 'og-satir-durum'; durum.textContent = 'Kaydediliyor…'; }
      let ok = false;
      let mesaj = '';
      try {
        const r = await fetch(veri.ayar, { method: 'POST', body: fd, credentials: 'same-origin',
          headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf, Accept: 'application/json' } });
        let d = null;
        try { d = await r.clone().json(); } catch (_) { d = null; }
        if (d && typeof d === 'object') { ok = !!d.ok && r.ok; mesaj = d.message || d.mesaj || ''; } else ok = r.ok && !/\/giris(\?|$)/.test(r.url);
      } catch (_) { ok = false; mesaj = 'Bağlantı hatası.'; }
      if (ok) {
        if (modS) tr.dataset.fMod = modS.value === '1' && !modS.disabled ? 'otomatik' : 'oneri';
        if (durum) { durum.classList.add('is-ok'); durum.textContent = 'Kaydedildi.'; setTimeout(() => { if (durum.textContent === 'Kaydedildi.') durum.textContent = ''; }, 2500); }
      } else {
        geriAl();
        if (durum) { durum.classList.add('is-hata'); durum.textContent = mesaj || 'Kaydedilemedi.'; }
      }
    });
  }

  // ---------- Seçim
  const satirlar = () => $$('tr[data-og-kod]');
  const gorunur = (tr) => !tr.hidden;
  const tumu = $('[data-og-tumu]');
  const sayi = $('[data-og-secim-sayi]');
  const cokluDugmeler = $$('[data-og-coklu]');
  const secililer = () => satirlar().filter((tr) => gorunur(tr) && $('[data-og-sec]', tr)?.checked);
  const secimGuncelle = () => {
    const g = satirlar().filter(gorunur);
    const n = secililer().length;
    if (sayi) sayi.textContent = n ? n + ' kaynak seçili' : 'Seçili kaynak yok';
    if (tumu) {
      tumu.checked = n > 0 && n === g.length;
      tumu.indeterminate = n > 0 && n < g.length;
    }
    cokluDugmeler.forEach((b) => { b.disabled = !hazir || calisiyor || n === 0; });
  };
  if (tumu) tumu.addEventListener('change', () => {
    satirlar().forEach((tr) => { const c = $('[data-og-sec]', tr); if (c) c.checked = tumu.checked && gorunur(tr); });
    secimGuncelle();
  });
  document.addEventListener('change', (e) => { if (e.target.matches('[data-og-sec]')) secimGuncelle(); });
  document.addEventListener('liste:suzuldu', secimGuncelle);

  // ---------- Modal ve sorgu döngüsü
  const modal = $('[data-og-modal]');
  const liste = $('[data-og-liste]', modal);
  const progress = $('[data-og-progress]', modal);
  const sayac = $('[data-og-sayac]', modal);
  const simdi = $('[data-og-simdi]', modal);
  const ozet = $('[data-og-ozet]', modal);
  const uyari = $('[data-og-uyari]', modal);
  const durdurB = $('[data-og-durdur]', modal);
  const kapatB = $('[data-og-kapat]', modal);
  const baslik = $('#og-modal-baslik', modal);

  let durdurIstendi = false;
  let kapatIstendi = false;
  let suren = null; // { ctrl, zamanAsimi }
  let tamamlanan = 0; // sunucuya ulaşmış (iptal edilenler dahil) istek sayısı: kapanışta sayfa yenilenir
  let donus = null;

  const beforeUnload = (e) => { e.preventDefault(); e.returnValue = ''; return ''; };

  const IKON = { bekliyor: '⏳', guncel: '✓', guncellendi: '↑', guncelleme_var: '↑', onay: '⚠', hata: '✗', durdu: '–' };
  const satirOlustur = (kod, ad) => {
    const li = document.createElement('li');
    li.className = 'og-satir is-sirada';
    li.dataset.kod = kod;
    const ik = document.createElement('span'); ik.className = 'og-ikon'; ik.setAttribute('aria-hidden', 'true'); ik.textContent = '·';
    const govde = document.createElement('span'); govde.className = 'og-satir-govde';
    const a = document.createElement('strong'); a.textContent = ad;
    const d = document.createElement('span'); d.className = 'og-satir-sonuc'; d.textContent = 'sırada';
    const m = document.createElement('span'); m.className = 'og-satir-mesaj';
    const s = document.createElement('span'); s.className = 'og-sure';
    govde.append(a, ' ', d, m);
    li.append(ik, govde, s);
    return li;
  };
  const satirYaz = (li, tur, sonuc, mesaj = '', sure = null) => {
    li.className = 'og-satir is-' + tur;
    $('.og-ikon', li).textContent = IKON[tur] || '·';
    $('.og-satir-sonuc', li).textContent = sonuc;
    $('.og-satir-mesaj', li).textContent = mesaj ? ' — ' + mesaj : '';
    $('.og-sure', li).textContent = sure != null ? (sure / 1000).toLocaleString('tr-TR', { maximumFractionDigits: 1 }) + ' sn' : '';
  };

  const durumuYorumla = (d, uygula) => {
    const n = Array.isArray(d.degisiklikler) ? d.degisiklikler.length : 0;
    const mesaj = d.mesaj || d.message || '';
    if (d.ok === false || d.durum === 'hata') return ['hata', 'hata', mesaj || 'Sorgu başarısız; hiçbir şey değişmedi.'];
    if (d.durum === 'karantina') return ['hata', 'karantina (uygulanmadı)', mesaj || 'Değer güvenlik denetimini geçmedi; hiçbir şey değişmedi.'];
    if (d.durum === 'okunamadi') return ['hata', 'okunamadı', mesaj || 'Kaynak okunamadı; hiçbir şey değişmedi.'];
    if (d.durum === 'eksik') return ['hata', 'eksik', mesaj || 'Yeni dönem yayımlanmış ama değer alınamadı.'];
    if (d.uygulandi) return ['guncellendi', 'güncellendi' + (n ? ' (' + n + ' değişiklik)' : ''), mesaj];
    if (d.durum === 'guncelleme_var') {
      if (d.onay_bekliyor || d.onay_durumu === 'bekliyor' || uygula) return ['onay', 'onay bekliyor', mesaj || 'Öneri olarak kaydedildi; aşağıdan onaylayın.'];
      return ['guncelleme_var', 'güncelleme var (uygulanmadı)' + (n ? ' · ' + n + ' değişiklik' : ''), mesaj];
    }
    if (d.onay_bekliyor) return ['onay', 'onay bekliyor', mesaj || 'Öneri olarak kaydedildi; aşağıdan onaylayın.'];
    if (d.durum === 'guncel') return ['guncel', 'güncel', mesaj];
    return ['hata', 'hata', mesaj || 'Beklenmeyen yanıt.'];
  };

  const tekIstek = async (kod, uygula) => {
    const ctrl = new AbortController();
    const zamanAsimi = setTimeout(() => ctrl.abort('zaman'), ISTEK_SURESI);
    suren = { ctrl, zamanAsimi };
    const t0 = performance.now();
    try {
      const r = await fetch(veri.sorgula, {
        method: 'POST', credentials: 'same-origin', signal: ctrl.signal,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf },
        body: JSON.stringify({ kod, uygula: !!uygula, csrf }),
      });
      let d = null;
      try { d = await r.json(); } catch (_) { d = null; }
      const sure = d && Number.isFinite(d.sure_ms) ? d.sure_ms : Math.round(performance.now() - t0);
      if (r.status === 419 || r.status === 401 || r.status === 403 || r.redirected) {
        return { kritik: true, sure, d: { durum: 'hata', mesaj: (d && (d.message || d.mesaj)) || (r.status === 403 ? 'Bu işlem için yetkiniz yok.' : 'Oturum süresi dolmuş olabilir; sayfayı yenileyin.') } };
      }
      if (!d || typeof d !== 'object') return { sure, d: { durum: 'hata', mesaj: 'Sunucu yanıtı okunamadı (HTTP ' + r.status + ').' } };
      if (!r.ok && d.durum !== 'hata') d = { durum: 'hata', mesaj: d.message || d.mesaj || 'Sunucu hatası (HTTP ' + r.status + ').' };
      return { sure, d };
    } catch (e) {
      const sure = Math.round(performance.now() - t0);
      if (durdurIstendi) return { iptal: true, sure };
      return { sure, d: { durum: 'hata', mesaj: ctrl.signal.reason === 'zaman' ? 'Zaman aşımı; kaynak yanıt vermedi.' : 'Bağlantı hatası.' } };
    } finally {
      clearTimeout(zamanAsimi);
      suren = null;
    }
  };

  const durdur = () => {
    if (!calisiyor) return;
    durdurIstendi = true;
    if (suren) suren.ctrl.abort('durdur');
    durdurB.disabled = true;
    durdurB.textContent = 'Durduruluyor…';
  };
  const durdurOnayi = () => {
    if (!calisiyor) return true;
    if (!window.confirm('Sorgulama durdurulsun mu? Süren istek iptal edilir, kalan kaynaklar sorgulanmaz.')) return false;
    durdur();
    return true;
  };

  const dugmeleriKilitle = (kilit) => {
    $$('[data-og-tek], [data-og-coklu]').forEach((b) => { b.disabled = kilit || !hazir; });
    if (!kilit) secimGuncelle();
  };

  const baslat = async (isler, uygula, tetikleyen) => {
    if (calisiyor || !isler.length || !modal) return;
    calisiyor = true;
    durdurIstendi = false;
    kapatIstendi = false;
    tamamlanan = 0;
    donus = tetikleyen || document.activeElement;
    dugmeleriKilitle(true);
    liste.textContent = '';
    ozet.hidden = true;
    ozet.textContent = '';
    uyari.hidden = false;
    durdurB.hidden = false;
    durdurB.disabled = false;
    durdurB.textContent = 'Durdur';
    baslik.textContent = uygula ? 'Sorgulama ve güncelleme' : 'Sorgulama';
    progress.max = isler.length;
    progress.value = 0;
    sayac.textContent = '0 / ' + isler.length;
    const lis = isler.map(([kod, ad]) => { const li = satirOlustur(kod, ad); liste.append(li); return li; });
    window.addEventListener('beforeunload', beforeUnload);
    if (typeof modal.showModal === 'function') modal.showModal(); else modal.setAttribute('open', '');
    durdurB.focus();

    const say = { guncel: 0, guncellendi: 0, guncelleme_var: 0, onay: 0, hata: 0, durdu: 0, iptal: 0, bildirim: 0 };
    let kritikMesaj = '';
    for (let i = 0; i < isler.length; i++) {
      const [kod, ad] = isler[i];
      const li = lis[i];
      if (durdurIstendi || kritikMesaj) { satirYaz(li, 'durdu', 'gönderilmedi'); say.durdu++; continue; }
      satirYaz(li, 'bekliyor', 'sorgulanıyor…');
      simdi.textContent = 'Şu an: ' + ad + ' (' + (i + 1) + ' / ' + isler.length + ')';
      li.scrollIntoView({ block: 'nearest' });
      const s = await tekIstek(kod, uygula);
      if (s.iptal) {
        // Tarayıcı isteği bıraktı ama sunucu o kaynağı bitirir (uygula seçiliyse yazmış olabilir)
        satirYaz(li, 'durdu', 'durduruldu', 'İstek tarayıcıda iptal edildi; sunucuda tamamlanmış olabilir, geçmişi kontrol edin.', s.sure);
        say.durdu++; say.iptal++; tamamlanan++; continue;
      }
      const [tur, metin, mesaj] = durumuYorumla(s.d, uygula);
      satirYaz(li, tur, metin, mesaj, s.sure);
      say[tur] = (say[tur] || 0) + 1;
      // İzleme kaynağı (rg_izleme): yeni düzenleme bildirimi sayısı (yanıtta yalnız izleme kaynaklarında 'bildirim' alanı var)
      if (s.d && Number.isInteger(s.d.bildirim)) say.bildirim += s.d.bildirim;
      tamamlanan++;
      progress.value = i + 1;
      sayac.textContent = (i + 1) + ' / ' + isler.length;
      if (s.kritik) kritikMesaj = mesaj;
    }

    calisiyor = false;
    window.removeEventListener('beforeunload', beforeUnload);
    const parca = [];
    if (say.guncel) parca.push(say.guncel + ' güncel');
    if (say.guncellendi) parca.push(say.guncellendi + ' güncellendi');
    if (say.guncelleme_var) parca.push(say.guncelleme_var + ' güncelleme var');
    if (say.onay) parca.push(say.onay + ' onay bekliyor');
    if (say.hata) parca.push(say.hata + ' hata');
    if (say.durdu) parca.push(say.durdu + ' sorgulanmadı' + (say.iptal ? ' (iptal edilen istek sunucuda tamamlanmış olabilir; geçmişi kontrol edin)' : ''));
    if (say.bildirim) parca.push(say.bildirim + ' yeni düzenleme bildirimi (incelenmesi gereken düzenlemeler bölümünde)');
    const bas = kritikMesaj ? 'Sorgulama durdu: ' + kritikMesaj + ' ' : (durdurIstendi ? 'Sorgulama durduruldu. ' : 'Sorgulama tamamlandı. ');
    ozet.textContent = bas + (parca.length ? parca.join(', ') + '.' : '') + (tamamlanan ? ' Kapatınca sayfa yenilenir.' : '');
    ozet.hidden = false;
    simdi.textContent = '';
    uyari.hidden = true;
    durdurB.hidden = true;
    dugmeleriKilitle(false);
    if (kapatIstendi) { kapat(); return; }
    kapatB.focus();
  };

  const kapat = () => {
    if (calisiyor) {
      // Sorgu sürerken: onay → durdur; döngü süren isteği bırakınca kutu kendiliğinden kapanır
      if (durdurOnayi()) kapatIstendi = true;
      return;
    }
    if (typeof modal.close === 'function') modal.close(); else modal.removeAttribute('open');
    if (tamamlanan > 0) { location.reload(); return; }
    if (donus && typeof donus.focus === 'function') donus.focus();
  };

  if (modal) {
    durdurB.addEventListener('click', () => { durdurOnayi(); });
    kapatB.addEventListener('click', kapat);
    // Esc: dialog "cancel" olayı — sorgu sürerken durdurma onayı, bitince kapat
    modal.addEventListener('cancel', (e) => { e.preventDefault(); kapat(); });
    // Tarayıcı kutuyu yine de kapatırsa (ör. art arda Esc): işlem durur
    modal.addEventListener('close', () => { if (calisiyor) { durdur(); kapatIstendi = true; } });
    // Sekme/pencere kapanırken süren isteği bırak (sunucu tek kaynağı bitirir, sonraki istek gönderilmez)
    window.addEventListener('pagehide', () => { if (calisiyor) { durdurIstendi = true; if (suren) suren.ctrl.abort('durdur'); } });
  }

  document.addEventListener('click', (e) => {
    const tek = e.target.closest('[data-og-tek]');
    if (tek) {
      const tr = tek.closest('tr[data-og-kod]');
      if (tr) baslat([[tr.dataset.ogKod, tr.dataset.ogAd || tr.dataset.ogKod]], tek.dataset.ogTek === '1', tek);
      return;
    }
    const coklu = e.target.closest('[data-og-coklu]');
    if (coklu) {
      const isler = secililer().map((tr) => [tr.dataset.ogKod, tr.dataset.ogAd || tr.dataset.ogKod]);
      baslat(isler, coklu.dataset.ogCoklu === '1', coklu);
    }
  });

  dugmeleriKilitle(false);
})();
