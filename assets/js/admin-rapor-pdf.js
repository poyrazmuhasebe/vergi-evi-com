/* Yönetim → PDF rapor formu (app/views/admin/ziyaretciler/_rapor_pdf.php): "Özel aralık" seçili değilken tarih alanlarını gizler.
 * JS kapalıyken alanlar hep görünür kalır (sunucu doğrular: App\Core\Rapor\Donem). Bağımlılıksız, CSP uyumlu (satır içi betik yok).
 * Özel seçilince tarih alanları zorunlu olur (odak taşınmaz: ok tuşlarıyla seçenekler arasında gezen klavye kullanıcısının odağı
 * radyo grubunda kalmalı; tarih alanları DOM sırasında hemen sonra gelir, Sekme ile ulaşılır). Aralık en az N gün (bitişin data-gun'u;
 * Donem::EN_KISA_OZEL): başlangıç değişince bitişin en küçük değeri başlangıç + (N − 1) gün, bitiş değişince başlangıcın en büyük değeri
 * bitiş − (N − 1) gün olur (ters ya da kısa aralık seçilemesin). Sunucunun verdiği üst sınırlar (bitiş: dün) aşılmaz. */
(() => {
  'use strict';
  /** 'YYYY-AA-GG' + gün → 'YYYY-AA-GG' (UTC ile; saat dilimi kayması yok). Geçersiz girdide ''. */
  const kaydir = (g, n) => {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(g || '');
    if (!m) return '';
    const t = new Date(Date.UTC(+m[1], +m[2] - 1, +m[3] + n));
    return t.toISOString().slice(0, 10);
  };
  document.querySelectorAll('form[data-rapor-pdf]').forEach((form) => {
    const ozel = form.querySelector('[data-rapor-ozel]');
    if (!ozel) return;
    const bas = form.querySelector('input[name="bas"]');
    const bit = form.querySelector('input[name="bit"]');
    const guncelle = () => {
      const secili = form.querySelector('input[name="donem"]:checked');
      const acik = !!secili && secili.value === 'ozel';
      ozel.hidden = !acik;
      [bas, bit].forEach((i) => { if (i) i.required = acik; });
    };
    form.querySelectorAll('input[name="donem"]').forEach((r) => r.addEventListener('change', guncelle));
    if (bas && bit) {
      const fark = Math.max(0, (parseInt(bit.dataset.gun || '1', 10) || 1) - 1);
      const basEnGec = bas.max;
      const sinirla = () => {
        bit.min = kaydir(bas.value, fark) || '2000-01-01';
        const ust = kaydir(bit.value, -fark);
        bas.max = ust && ust < basEnGec ? ust : basEnGec;
      };
      bas.addEventListener('change', sinirla);
      bit.addEventListener('change', sinirla);
      sinirla();
    }
    guncelle();
  });
})();
