# Değişiklik günlüğü

Sürümler tarihle numaralanır: `vYYYY.AA.GG`. Oranlar ve mevzuat sık değiştiği için numara, kodun hangi günkü bilgiyi taşıdığını
gösterir. Aynı gün ikinci bir sürüm çıkarsa sonuna `.2` eklenir. Her sürüm ana dalda tek commit olarak görünür.

## [2026.12.29]

### Eklendi

- Defter tasdik ücreti hesaplama aracı; toplam 132 araç.
- 2027 rehberleri: neler değişiyor, yıl sonu işlemleri, taksi hasılat usulü, kira geliri beyannamesi, ücretlinin yıllık beyannamesi.
- 2027 asgari ücretine ve elektronik pay ile karar defterine ilişkin rehberler.
- 3–20 Aralık sürümlerinde gelenler: resmî kurum duyurularını toplayan haberler sayfası, site duyuruları, hazır yanıtlı yardım penceresi,
  PDF hesap raporu, 81 ili kapsayan kurum rehberi ve ziyaretçi istatistikleri.

### Değişti

- Yayımlanmış 2027 tutarları (asgari ücret, noter ücret tarifesi ve bunlara bağlı değerler) taslak 2027 dönemine işlendi; dönem panelden
  yayına alınınca hesaplara girer. Reeskont ve kredi kartı faiz sınırları güncellendi.
  Gelir vergisi tarifesi, harçlar, damga vergisi ve MTV'nin 2027 tutarları bu sürüm hazırlanırken yayımlanmamıştı; 2026 değerleri geçerlidir.
- Kıdem tazminatı tavanı: Temmuz tutarı girilmemiş yeni dönemde araç eski yılın tavanına dönmez.
- README yeniden yazıldı.

### Düzeltildi

- Ziyaretçi istatistiği: IPv4 eşlemeli IPv6 adresleri (`::ffff:…`) yeni PHP sürümlerinde "yerel ağ" sayılmaz.
- Testler, belge verisi ve WhatsApp numarası olmayan sıfır kurulumda da geçer.

## [2026.12.02] — ilk açık kaynak sürüm

### Eklendi

- 8 kategoride **130 hesaplama aracı**; bunların 111'i güvenli formül sisteminde (PHP + JS ikiz yorumlayıcı, panelden sürümlü düzenleme).
- e-Arşiv fatura yardımcısı (GİB kimlik bilgileri hiçbir yere yazılmaz), beyanname ve ödeme takvimi (`.ics`), resmî kurum telefon
  rehberi, oran sayfaları ve rehberler, site içi arama, gömülebilir araçlar.
- Yönetim paneli: roller ve izinler, iki adımlı doğrulama, formül düzenleyici, parametre dönemleri ve yıl devri koruması,
  otomatik güncelleme (TÜİK, TCMB, Resmî Gazete), kod ile eşitleme, yedekleme, e-posta denetimi, kurulum kontrolleri.
- cPanel kurulum sihirbazı (`/kurulum`) ve VDS kurulum belgeleri; GitHub Actions CI (PHP 8.3 + MariaDB, tam test).
- Açık kaynak belgeleri: README, KURULUM, MIMARI, ARAC_GELISTIRME, PARAMETRELER, CONTRIBUTING, SECURITY, CODE_OF_CONDUCT, TRADEMARK.

### Not

- Başlangıç verisi yer tutucu değerlerle gelir (site adı "Site Adı", örnek e-posta, boş analitik/WhatsApp/veri sorumlusu alanları)
  ve marka görselleri nötr yer tutucularla değiştirilmiştir (bkz. [TRADEMARK.md](TRADEMARK.md)).
- Parametreler 2026 yılı değerleriyle gelir; yıllık güncelleme için [docs/PARAMETRELER.md](docs/PARAMETRELER.md).
