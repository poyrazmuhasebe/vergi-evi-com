# Vergi Evi — açık kaynak vergi, muhasebe ve bordro hesaplama platformu

Türkiye mevzuatına göre çalışan, **ücretsiz ve reklamsız** bir hesaplama platformunun kaynak kodu: 130 hesaplama aracı, e-Arşiv fatura
yardımcısı, beyanname ve ödeme takvimi, resmî kurum telefon rehberi, oran sayfaları ve bunların tamamını yöneten bir yönetim paneli.
Saf PHP ile yazılmıştır; Composer, Node.js ya da derleme adımı gerektirmez, paylaşımlı hostinge (cPanel) dosya yükleyerek kurulur.

**Canlı örnek:** bu kodun özgün kurulumu [vergievi.com](https://vergievi.com) adresinde çalışır.

> **Uyarı — mali danışmanlık değildir.** Bu yazılımın ürettiği hesaplamalar **bilgilendirme amaçlıdır**; vergi, muhasebe, hukuk
> ya da mali müşavirlik danışmanlığı yerine geçmez. Oranlar ve kurallar değişir; sonuçları resmî işlemlerde kullanmadan önce güncel
> mevzuatla ve bir meslek mensubuyla kontrol edin. Yazılım "OLDUĞU GİBİ", hiçbir garanti olmaksızın sunulur (bkz. [LICENSE](LICENSE), md. 15–16).

> **Ad ve logo:** "Vergi Evi" adı ve logosu bu lisansın kapsamında **değildir**. Kendi kurulumunuzda farklı bir ad ve logo kullanın —
> ayrıntılar [TRADEMARK.md](TRADEMARK.md). Depodaki başlangıç verisi bu yüzden yer tutucu ad ("Site Adı") ve yer tutucu görsellerle gelir.

## İçindekiler

- [Özellikler](#özellikler)
- [Ekran görüntüleri](#ekran-görüntüleri)
- [Teknoloji](#teknoloji)
- [Hızlı kurulum](#hızlı-kurulum)
- [Dizin yapısı](#dizin-yapısı)
- [Testler](#testler)
- [Katkı](#katkı)
- [Güvenlik](#güvenlik)
- [Lisans](#lisans)

## Özellikler

### Hesaplama araçları (130 araç, 8 kategori)

Sayılar başlangıç verisinden (`dev/seed-data.php` + `app/tools/*/meta.php`) hesaplanmıştır:

| Kategori | Araç | Örnekler |
|---|---:|---|
| Vergi Hesaplamaları | 37 | KDV, KDV tevkifatı, gelir vergisi dilimleri, serbest meslek makbuzu, stopaj, damga vergisi, kira geliri, MTV, ÖTV, veraset, geçici vergi |
| Bordro, SGK ve Tazminat | 32 | Brütten nete / netten brüte maaş, işveren maliyeti, kıdem ve ihbar tazminatı, SGK primi, Bağ-Kur, fazla mesai |
| Ticari Hesaplamalar | 21 | Kâr marjı, başabaş noktası, iskonto, vade farkı, şirket kuruluş masrafı, pazaryeri kârı, noter ücreti |
| Faiz ve Gecikme | 14 | Gecikme zammı, yasal ve ticari faiz, kredi, kredi kartı gecikme faizi, adat, tecil faizi, leasing mi kredi mi |
| Dönem Sonu ve Değerleme | 12 | Amortisman, reeskont, yeniden değerleme, kur farkı, döviz değerleme, kıdem karşılığı |
| Fatura ve Belge | 7 | e-Arşiv fatura yardımcısı, tutarı yazıya çevirme, e-Fatura zorunluluğu, proforma, gider pusulası, müstahsil makbuzu |
| Doğrulama Araçları | 4 | VKN, TC kimlik numarası ve IBAN biçim doğrulaması, vergi dairesi kodları |
| Harç ve Yargı Giderleri | 3 | Dava harcı, vekalet ücreti, icra masrafı |

- **Formül sistemi:** 130 aracın 111'i hesabını güvenli, döngüsüz bir **formül dilinde** tanımlar. Oran, dilim ve formüller yönetim
  panelinden sürümlü olarak değiştirilebilir; panel parolası ele geçirilse bile sunucuda kod çalıştırılamaz. PHP ve JavaScript ikiz
  yorumlayıcıları bit düzeyinde aynı sonucu verir. Ayrıntı: [docs/ARAC_GELISTIRME.md](docs/ARAC_GELISTIRME.md).
- **Yürürlük tarihli parametreler:** asgari ücret, gelir vergisi tarifesi, SGK tavanı, kıdem tavanı gibi değerler dönemleriyle tutulur;
  geçmiş bir tarih için hesap, o tarihteki değerle yapılır. Yıllık güncelleme: [docs/PARAMETRELER.md](docs/PARAMETRELER.md).
- **JavaScript kapalıyken de çalışır:** her araç sunucuda da hesaplar (SSR); girdiler adres satırına yazılmaz.
- **Gömülebilir araçlar:** hesap araçları başka sitelere `<iframe>` ile eklenebilir (kişisel veri işleyen araçlar hariç).

### Diğer bölümler

- **e-Arşiv fatura yardımcısı:** kullanıcının kendi GİB e-Arşiv Portal hesabıyla fatura düzenlemesine yardımcı olur. GİB kullanıcı kodu
  ve şifresi veritabanına, dosyaya, günlüğe ya da çereze **yazılmaz**; yalnız şifreli oturumda tutulur.
- **Beyanname ve ödeme takvimi** (takvim dosyası `.ics` olarak da indirilebilir).
- **Resmî kurum telefon rehberi:** vergi daireleri, SGK müdürlükleri ve diğer kurumların kamuya açık santral numaraları; ziyaretçi
  numara önerisi (yönetici onaylı).
- **Oran sayfaları ve rehberler:** dönemlere göre tablolar (vergi dilimleri, asgari ücret, Yİ-ÜFE endeksi …).
- **Site içi arama**, otomatik `sitemap.xml` / `robots.txt`, JSON-LD yapılandırılmış veri, Open Graph.

### Yönetim paneli

- Araç, kategori, sayfa, menü, SEO ve görsel yönetimi; site ayarları (renkler, yazı tipi, iletişim, KVKK veri sorumlusu bilgileri).
- **Roller ve izinler** (tam yönetici, içerik, SEO, hesap), **iki adımlı doğrulama** (TOTP) ve kurtarma kodları, işlem kaydı.
- **Formül düzenleyici:** dene → test → taslak → yayına al → geri al.
- **Parametre dönemleri**, yıl devri koruması.
- **Otomatik güncelleme:** resmî kaynaklardan (TÜİK, TCMB, Resmî Gazete) oran/endeks sorgusu; yalnız doğrulamadan geçen değişiklik
  otomatik uygulanır, diğerleri onay bekler.
- **Kod ile eşitle:** yeni sürümdeki veritabanı güncellemelerini ve araç içeriklerini, panelde yapılmış düzenlemeleri ezmeden aktarır.
- **Yedekleme** (veritabanı / dosyalar / tam), e-posta (SPF/DKIM denetimi), kurulum kontrolleri ve hata günlüğü.

## Ekran görüntüleri

Görüntüler **yer tutucu verili sıfır kurulumdan** alınmıştır (kişisel veri içermez).

| Ana sayfa | Araç sayfası (KDV) | Araç sayfası (maaş) |
|---|---|---|
| ![Ana sayfa](docs/ekran/ana-sayfa.png) | ![KDV hesaplama](docs/ekran/kdv-hesaplama.png) | ![Maaş hesaplama](docs/ekran/maas-hesaplama.png) |

| Tüm araçlar | Yönetim girişi |
|---|---|
| ![Araçlar](docs/ekran/araclar.png) | ![Yönetim girişi](docs/ekran/yonetim-giris.png) |

## Teknoloji

| Katman | Seçim |
|---|---|
| Sunucu | **PHP 8.1+** (8.3 önerilir; CI 8.3 ile koşar), saf PHP, hafif MVC, `declare(strict_types=1)` |
| Veritabanı | **MySQL 5.7+ / MariaDB 10.3+** (PDO, hazır ifadeler; `utf8mb4_turkish_ci`) |
| Ön yüz | HTML5, modern CSS (custom properties, grid/flex), Vanilla JS (ES6+, transpile yok) |
| Bağımlılık | **Harici kütüphane yok.** PHP eklentileri: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `json` (isteğe bağlı `intl`, `gd`, `sodium`) |
| Yazı tipi | [Onest](https://github.com/simpals/onest) — SIL Open Font License 1.1 (`assets/fonts/onest/OFL.txt`) |
| Güvenlik | CSP (`script-src 'self'`, satır içi betik yok), CSRF, hız sınırları, oturum sertleştirme, yükleme izin listeleri |

Derleme adımı yoktur: depodaki dosyalar olduğu gibi sunucuya yüklenir.

## Hızlı kurulum

Ayrıntılı, adım adım kurulum (VDS ve paylaşımlı hosting/cPanel, cron'lar, ilk yönetici): **[docs/KURULUM.md](docs/KURULUM.md)**.

Yerel geliştirme için en kısa yol (PHP 8.1+ ve çalışan bir MariaDB/MySQL gerekir):

```bash
git clone https://github.com/poyrazmuhasebe/vergi-evi-com.git
cd vergi-evi-com

# 1) Boş bir veritabanı ve kullanıcı oluşturun (örnek)
mysql -u root -e "CREATE DATABASE site CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
  CREATE USER 'site'@'localhost' IDENTIFIED BY 'guclu-bir-parola';
  GRANT ALL PRIVILEGES ON site.* TO 'site'@'localhost';"

# 2) Yapılandırma: config.sample.php → config.php (setup.php ilk çalıştırmada kopyalar)
php -c dev/php-dev-linux.ini dev/setup.php
#    app/config/config.php içinde db.host/port/name/user/pass değerlerini düzenleyin, sonra:
php -c dev/php-dev-linux.ini dev/setup.php --admin yonetici 'En-Az-10-Karakter-Parola1'

# 3) Yerleşik sunucu
php -c dev/php-dev-linux.ini -S localhost:8020 router.php
# Site:   http://localhost:8020/
# Panel:  http://localhost:8020/yonetim   (config.php → admin_path)
```

Windows'ta `dev/php-dev-linux.ini` yerine `dev/php-dev.ini` kullanın.

İlk girişten sonra **Yönetim → Site Ayarları**'ndan site adı, logo, iletişim ve KVKK veri sorumlusu bilgilerini doldurun;
**Yönetim → Özet → Kurulum kontrolleri** kutusu boş olmalıdır.

## Dizin yapısı

```
/                      Web kökü (cPanel: public_html) — index.php ön denetleyici, .htaccess, router.php (yalnız yerel sunucu)
app/                   Uygulama (web'den erişilemez)
  core/                Çekirdek: Router, Request, Response, View, Database, Session, Csrf, Auth, Settings, Seo, Tax, Media …
    formul/            Güvenli formül dili (PHP yorumlayıcı; ikizi assets/js/formul.js)
    guncelleme/        Otomatik güncelleme (resmî kaynak adaptörleri)
  controllers/         Ön yüz denetleyicileri; admin/ yönetim paneli
  tools/<modul>/       Her araç kendi klasöründe: tool.php, meta.php, Calculator.php, formul.json, views/
  views/               layouts/, partials/, pages/, admin/
  routes/              Yönetim rotaları ve menü parçaları
  cli/                 Komut satırı: bakim.php, guncelle.php, yedek.php, esitle.php
  config/              config.sample.php (izlenir) · config.php (git dışı)
assets/                css/, js/ (js/tools/<modul>.js), img/, fonts/
database/              schema.sql, seed.sql + database.sql (üretilen), migrations/, content/ (sayfa ve rehber içerikleri)
dev/                   setup.php, seed-data.php, testler (test-araclar.php, test-earsiv.php, tests/), php-dev*.ini
docs/                  Kurulum, mimari, araç geliştirme ve parametre güncelleme belgeleri
storage/               cache/, logs/, sessions/ (yazılabilir, git dışı)
uploads/               Yönetici yüklemeleri (yazılabilir, PHP çalıştırma kapalı)
```

Mimari ve veritabanı: **[docs/MIMARI.md](docs/MIMARI.md)**.

## Testler

```bash
php -c dev/php-dev-linux.ini dev/test-araclar.php     # ~10.600 denetim: araçlar, formüller, güvenlik, SEO, panel
php -c dev/php-dev-linux.ini dev/test-earsiv.php      # e-Arşiv (GİB'e bağlanmaz; sahte taşıyıcı)
```

Testler `config.php` → `db.test_name` veritabanını **her koşuda sıfırdan kurar** (geliştirme verisine dokunmaz; yalnız `127.0.0.1` /
`localhost` hedefe izin verilir). Paralel koşu: `MUHASEBE_TEST_KANAL=k1` → `<test_name>_k1`. Formüllerin PHP–JS eşitlik testleri için
`node` gerekir (yoksa o bölüm atlanır). Her PR'da GitHub Actions aynı testleri PHP 8.3 + MariaDB ile çalıştırır.

## Katkı

Katkılar memnuniyetle karşılanır — özellikle **hesaplama hatası bildirimleri** (resmî kaynakla). Başlamadan önce
**[CONTRIBUTING.md](CONTRIBUTING.md)**'yi okuyun: PR akışı, test koşma, kod kuralları, **resmî kaynak zorunluluğu** ve DCO imzası.
Topluluk kuralları: [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md).

Bu depo, geliştirmenin yürüdüğü özel deponun **tek yönlü dışa aktarımıdır**. Birleştirilen PR'lar özel depoya taşınır ve bir sonraki
sürümde buraya yansır; bu yüzden ana dalın geçmişi sürüm başına tek commit olarak görünür.

## Güvenlik

Güvenlik açıklarını **herkese açık issue olarak bildirmeyin**; [SECURITY.md](SECURITY.md)'deki özel bildirim yolunu kullanın.

## Lisans

Kaynak kod **GNU Affero Genel Kamu Lisansı sürüm 3 (AGPL-3.0)** ile lisanslanmıştır — tam metin [LICENSE](LICENSE).
Özetle (bağlayıcı olan lisans metnidir): değiştirilmiş bir sürümü **ağ üzerinden kullanıcılara sunuyorsanız** (ör. kendi sitenizde
yayınlıyorsanız), o sürümün kaynak kodunu da aynı lisansla kullanıcılarınıza sunmanız gerekir (AGPL md. 13).

- "Vergi Evi" adı, logosu ve marka görselleri lisans dışıdır: [TRADEMARK.md](TRADEMARK.md).
- Onest yazı tipi SIL OFL 1.1 ile lisanslıdır (`assets/fonts/onest/OFL.txt`, `dev/fonts/onest/OFL.txt`).
- Mevzuat metinlerinden aktarılan oran, tutar ve tablolar kamuya açık resmî kaynaklara dayanır; kaynakları ilgili araç ve sayfalarda belirtilir.

Telif © 2026 Vergi Evi geliştiricileri ve katkıcıları.
