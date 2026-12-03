# Değişiklik günlüğü

Bu dosya sürüm başına önemli değişiklikleri listeler. Sürümler tarihle adlandırılır (`YYYY.MM.DD`); depo, geliştirmenin yürüdüğü
özel deponun tek yönlü dışa aktarımı olduğundan her sürüm ana dalda tek commit olarak görünür.
Biçim [Keep a Changelog](https://keepachangelog.com/tr-TR/1.1.0/) yaklaşımını izler.

## [Yayımlanmadı]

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
