# Mimari ve veritabanı

Saf PHP 8, hafif MVC, PDO ile MySQL/MariaDB; harici kütüphane ve derleme adımı yoktur. Tüm içerik (araçlar, sayfalar, menüler,
görseller, SEO, parametreler, formüller) veritabanında durur ve yönetim panelinden yönetilir; kod yalnız davranışı ve başlangıç verisini taşır.

## İçindekiler

- [Klasör yapısı](#klasör-yapısı) · [İstek akışı](#i̇stek-akışı) · [Dinamik kök](#dinamik-kök)
- [Araç eklenti sistemi](#araç-eklenti-sistemi) · [Formül sistemi](#formül-sistemi) · [Parametreler](#parametreler-ve-dönemler)
- [Veritabanı tabloları](#veritabanı-tabloları) · [Başlangıç verisi ve migration'lar](#başlangıç-verisi-ve-migrationlar)
- [Güvenlik katmanları](#güvenlik-katmanları) · [e-Arşiv güvenlik modeli](#e-arşiv-güvenlik-modeli) · [Oturum politikası](#oturum-politikası)
- [Gömme ve yazdırma](#gömülebilir-araçlar-ve-yazdırma) · [Otomatik güncelleme](#otomatik-güncelleme) · [SEO](#seo)

## Klasör yapısı

```
/ (web kökü; cPanel'de public_html)
├─ index.php              Ön denetleyici
├─ router.php             Yalnız PHP yerleşik sunucusu için (.htaccess davranışını taklit eder; üretimde erişime kapalı)
├─ .htaccess              HTTPS, temiz URL, klasör koruması, sıkıştırma, önbellek
├─ app/                   (web'den erişilemez)
│  ├─ bootstrap.php       Sabitler, otomatik yükleyici, config, hata yönetimi
│  ├─ helpers.php         e(), url(), path(), asset(), media_url(), icon(), safe_html(), slugify() …
│  ├─ config/             config.sample.php (izlenir) · config.php (git dışı)
│  ├─ core/               App, Router, Request, Response, View, Database, Session, Csrf, Auth, Crypto, Cache, Settings,
│  │                      Media, Upload, Seo, Tools, Menu, Logger, Audit, Tax, Tcmb, Yiufe, Takvim, Migrator, CodeSync …
│  │  ├─ formul/          Güvenli formül dili (PHP yorumlayıcı; ikizi assets/js/formul.js)
│  │  ├─ guncelleme/      Otomatik güncelleme çekirdeği + kaynaklar/ (resmî kaynak adaptörleri)
│  │  └─ arama/           Site içi arama dizini ve kaynakları
│  ├─ cli/                bakim.php, guncelle.php, yedek.php, esitle.php (web'den 404)
│  ├─ controllers/        Ön yüz denetleyicileri · admin/ yönetim paneli
│  ├─ routes/             admin/ (rota parçaları) · admin-nav/ (menü parçaları)
│  ├─ data/               Büyük sabit veri (hesap planı, damga tablosu, parametre dayanakları …)
│  ├─ tools/<modul>/      Araç eklentileri (araç başına bir klasör)
│  └─ views/              layouts/ · partials/ · pages/ · admin/ · kurulum/
├─ assets/                css/ · js/ (site.js, calc-kit.js, formul.js, tools/<modul>.js) · img/ · fonts/onest/
├─ database/              schema.sql · seed.sql + database.sql (üretilen) · migrations/ · content/
├─ dev/                   setup.php · seed-data.php · test-araclar.php · test-earsiv.php · tests/ · php-dev*.ini · paket.php
├─ docs/                  Bu belgeler
├─ storage/               cache/ · logs/ · sessions/ (yazılabilir)
└─ uploads/               Yönetici yüklemeleri (yazılabilir; PHP çalıştırma kapalı)
```

`app/`, `storage/`, `database/`, `dev/`, `docs/` klasörleri web'den erişime kapalıdır (her birinde `Require all denied` içeren
`.htaccess` + kök `.htaccess` kuralı; Nginx için [KURULUM.md](KURULUM.md)'deki örnek).

## İstek akışı

`index.php` → `app/bootstrap.php` (otomatik yükleyici, config, hata yönetimi) → `App::run()` → (gerekirse) `Session::start()` →
rotalar → ara katmanlar (CSRF, yönetici kimliği, izin) → denetleyici → `View::display()` (iç içe düzen: sayfa → `pages/tool` → `layouts/main`).

Rota sırası: `/`, `/araclar`, `/kategori/{slug}`, `/sitemap.xml`, `/robots.txt`, `/arama`, `/{admin_path}/…`, araç eklentilerinin
rotaları (`/araclar/{slug}/…`), `/araclar/{slug}`, `/gom/{slug}` (gömme), en sonda `/{slug}` (statik sayfa) ve bölüm sayfaları
(`/oranlar/…`, `/rehber/…`).

Otomatik yükleyici `App\Core\X` → `app/core/X.php`, `App\Tools\Modul\Sinif` → `app/tools/modul/Sinif.php` eşler; alt ad alanı
klasörleri küçük harfle aranır (`App\Core\Formul\Tanim` → `app/core/formul/Tanim.php`).

## Dinamik kök

Proje bir alt klasörde ve Türkçe karakterli bir yolda çalışabilir. Bu yüzden yol **asla sabit yazılmaz**: `BASE_PATH` `__DIR__`'den,
`BASE_URL` ise `config.php` → `base_url` (yoksa `SCRIPT_NAME`, `HTTP_HOST` ve HTTPS durumundan; `allowed_hosts` ile sınırlı) üretilir.
Tüm bağlantı ve dosya adresleri `url()`, `path()`, `asset()` yardımcılarıyla oluşturulur.

## Araç eklenti sistemi

Her araç kendi klasöründedir; yeni araç çekirdeği değiştirmez:

```
app/tools/<modul>/tool.php          manifest: ['module' => …, 'routes' => fn(Router, array $tool), 'render' => fn(Request, array $tool, array $data)]
app/tools/<modul>/meta.php          kayıt bilgisi: slug, durum, ad, kategori, içerik (HTML), SSS, araca özgü parametreler, arama sözcükleri
app/tools/<modul>/Calculator.php    hesap sınıfı (namespace App\Tools\<Modul>)
app/tools/<modul>/formul.json       (formül sistemindeki araçlarda) koddaki ilk formül tanımı + test vakaları
app/tools/<modul>/views/index.php   görünüm (ortak iskelet app/views/pages/tool.php)
assets/js/tools/<modul>.js          istemci betiği (CSP gereği satır içi betik yok)
dev/tests/<modul>.php               testler
```

Aracın adı, slug'ı, kategorisi, yayın durumu, sırası, içeriği ve SSS'si `tools` tablosundadır (`module` sütunu klasörü eşler).
Modülü olmayan aktif bir araç "hazırlanıyor" sayfası gösterir. Geliştirme rehberi: [ARAC_GELISTIRME.md](ARAC_GELISTIRME.md).

## Formül sistemi

Araçların oran, dilim ve formülleri panelden değiştirilebilsin, ama **panel parolası çalınsa bile sunucuda kod çalıştırılamasın** diye
formüller PHP/JS kodu değil, sınırlı bir hesap dilinde yazılır:

- **Dil:** döngüsüz (yalnız statik üst sınırlı "plan" adımları), yan etkisiz; sayı, metin, mantıksal, tablo, plan değerleri; Türkçe işlev
  adları (`eğer`, `min`, `max`, `kuruş`, `yuvarla_tam`, `dilim`, `tablo_bul`, `tablo_tarih`, `gün_farkı`, `ay_ekle` …), `param.x` (parametre),
  `tablo.x` (tanım içi tablo).
- **İkiz yorumlayıcı:** `app/core/formul/*.php` ve `assets/js/formul.js` aynı AST'yi aynı işlem sırasıyla değerlendirir (IEEE 754);
  sonuçlar bit düzeyinde aynıdır. JS kapalıyken sunucu, açıkken tarayıcı hesaplar.
- **Sınırlar:** 2000 karakter/ifade, 500 belirteç, 30 düzey, çalıştırma başına 20 000 işlem, tablo 500×10, tanım 100 KB, |sayı| ≤ 1e18.
- **Sürümler:** `formuller` + `formul_surumleri`; akış *düzenle → dene (test vakaları + yayındakiyle fark) → taslak → yayına al → geri al*.
  Sürümler silinmez, tek sürüm yayındadır, her işlem işlem kaydına (`audit_log`) yazılır.
- **Geri dönüş güvenli:** yayında sürüm yoksa ya da formül hata verirse `Calculator` koddaki yedek hesabı kullanır.

132 aracın 113'ü formül sistemindedir; kişisel veri işleyen doğrulama araçları, e-Arşiv ve birkaç özel araç kodda kalır.

## Parametreler ve dönemler

- **Temel değer:** `settings` tablosu (grup `parametreler`) — *Site Ayarları → Yıllık Parametreler*.
- **Dönemli değer:** `param_values` (anahtar, yürürlük tarihi, değer, durum `taslak`/`yayinda`) — *Yönetim → Parametre dönemleri*.
- `Tax::get(k)` seçili dönemde yürürlükteki yayındaki dönemli değeri, yoksa temel değeri, yoksa `Tax::DEFAULTS`'u döndürür;
  `Tax::getAt(k, tarih)` olay tarihine göre okur (ör. kıdem tavanı çıkış tarihine göre). Taslak değer hiçbir yerde kullanılmaz.
- Araçlarda dönem seçimi (`?donem=YYYY`) yalnız birden fazla dönem varken görünür; oran sayfalarındaki yıllık tablolar
  (`{{tablo:ad}}`, `{{deger:anahtar}}`) yayındaki dönemlerle dolar.
- **Yıl devri koruması** (`App\Core\YilDevri`): temel yıl ilerletilirken eski yıl içinde başlayan son dönemli değerler yeni yılın
  1 Ocak dönemine taşınır; geçmiş tarihli hesaplar değişmez.

Yıllık güncelleme süreci: [PARAMETRELER.md](PARAMETRELER.md).

## Veritabanı tabloları

| Tablo | Amaç |
|---|---|
| `admins`, `admin_recovery_codes`, `admin_sessions`, `login_attempts` | Yöneticiler (bcrypt parola, rol, şifreli TOTP sırrı), 2FA kurtarma kodları (yalnız HMAC özeti), açık oturumlar (belirteç özeti), kaba kuvvet koruması |
| `audit_log` | Yönetim işlemleri kaydı (hassas ayarlar maskeli; saklama süresi ayarlı) |
| `settings` | Site ayarları ve temel parametreler (anahtar/değer, grup, etiket, tür, varsayılan) |
| `tool_categories`, `tools` | Araç kategorileri ve araç kayıtları (içerik, SSS, durum, arama sözcükleri, içerik tarihi) |
| `formuller`, `formul_surumleri` | Formül tanımları ve sürümleri |
| `param_values` | Yürürlük tarihli parametre değerleri |
| `pages`, `page_categories` | Statik sayfalar, oran sayfaları ve rehberler; bölüm kategorileri |
| `menu_items` | Üst ve alt menü |
| `seo_meta` | Sayfa başına başlık, açıklama, canonical, robots, Open Graph, şema |
| `media` | Değiştirilebilir görseller (varsayılan yol + yüklenen dosya) |
| `kurumlar`, `kurum_numaralari`, `kurum_numara_talepleri` | Kurum telefon rehberi; ziyaretçi numara önerileri (IP yalnız HMAC özeti, e-posta isteğe bağlı) |
| `takvim` | Beyanname ve ödeme takvimi |
| `hata_bildirimleri` | Ziyaretçi hata bildirimleri (IP saklanmaz) |
| `guncelleme_kaynak`, `guncelleme_gecmis` | Otomatik güncelleme kaynak durumu, geçmiş, öneriler ve geri alma bilgisi |
| `code_sync` | Kod ile eşitleme geçmişi (panelde değiştirilmiş alanların tespiti) |
| `schema_migrations` | Uygulanmış migration'lar |

GİB kullanıcı kodu, şifre, GİB oturum belirteci ve fatura içerikleri için **hiçbir tablo yoktur**. Şemanın tamamı: `database/schema.sql`.

## Başlangıç verisi ve migration'lar

- `dev/seed-data.php` + `app/tools/*/meta.php` + `app/tools/*/formul.json` + `database/content/*.php` → `dev/setup.php` →
  `database/seed.sql` ve `database/database.sql` (şema + veri). Üretilen dosyalar elle düzenlenmez; çıktı deterministiktir.
- **Yeni kurulum** `database.sql`'i içe aktarır (kurulum sihirbazı ve `dev/setup.php` aynı `Installer::import` yolunu kullanır);
  bu dosya tüm migration'ları "uygulandı" olarak işaretler.
- **Mevcut kurulum** yeni sürümde `database/migrations/NNNN_ad.php` dosyalarını *Kod ile eşitle* (ya da `app/cli/esitle.php`) ile
  uygular (`App\Core\Migrator`). Migration'lar panelden değiştirilmiş içeriğe dokunmaz (çoğu yalnız "önceki varsayılanla birebir aynıysa"
  günceller). Yayınlanmış migration değiştirilmez; düzeltme yeni numarayla yapılır.
- `App\Core\CodeSync`: araçların `meta.php` içeriklerini alan bazında aktarır; panelde elle değiştirilmiş alanları seçili getirmez.

## Güvenlik katmanları

- **SQL:** yalnız PDO hazır ifadeleri, `ATTR_EMULATE_PREPARES = false`.
- **Çıktı:** `e()` (`htmlspecialchars` + `ENT_QUOTES | ENT_SUBSTITUTE`); yönetici HTML'i DOM tabanlı izin listesiyle süzülür (`HtmlSanitizer`).
- **CSRF:** her POST'ta; bilinçli iki istisna durumsuz hesap formları (`POST /araclar/{slug}`, `POST /gom/{slug}`) — bunlara ve hesap
  parametreli GET'e IP başına dakikada 60 hız sınırı (IPv6'da /64).
- **CSP:** tüm HTML yanıtlarında `script-src 'self'`; satır içi betik ve `on*=` yok (`dev/tests/_csp.php` denetler). `X-Frame-Options: SAMEORIGIN`
  (gömme sayfaları hariç; onlarda `frame-ancestors`). `uploads/` yanıtlarında CSP `sandbox`.
- **Yönetim:** `password_hash`, girişte oturum kimliği yenileme, IP ve kullanıcı adı başına deneme sınırı, roller ve ayrıntılı izinler
  (`App\Core\Yetki`), TOTP iki adımlı doğrulama, açık oturumların listelenip kapatılması, işlem kaydı.
- **Yüklemeler:** MIME + uzantı izin listesi, rastgele dosya adı, boyut sınırı, SVG XML olarak ayrıştırılıp izin listesiyle denetlenir
  (yalnız tam yönetici), `uploads/` içinde betik çalışmaz.
- **Host başlığı:** mutlak adresler `base_url`/`allowed_hosts`'tan; `X-Forwarded-*` yalnız `trust_proxy` açıkken.
- **Hata yönetimi:** üretimde ayrıntı ekrana basılmaz, `storage/logs/`'a (hassas veri olmadan) yazılır; yığın izlerinde argümanlar kapalı.
- **Ağ çıkışı** (otomatik güncelleme): yalnız https/443, izinli alan adları, özel/ayrılmış IP'ye çözülen adres reddi ve DNS sabitleme,
  boyut ve süre sınırı, XXE kapalı XML.

## e-Arşiv güvenlik modeli

- GİB şifresi yalnız giriş isteğinin gövdesinde kullanılır, hemen silinir; hiçbir yere yazılmaz.
- GİB oturum belirteci oturumda AES-256-GCM ile şifreli; anahtar = HMAC(`app_key`, tarayıcıdaki ayrı çerez yarısı) — oturum dosyası
  tek başına ele geçse çözülemez. Kullanıcı kodunun yalnız HMAC özeti tutulur.
- GİB çerez kabı `storage/sessions/` altında şifreli, 0600; çıkışta ve hareketsizlikte silinir.
- Fatura HTML'i yalnız `sandbox` iframe'de (allow-same-origin yok) gösterilir; yazma işlemlerinde satır GİB'den yeniden okunur.
- Form başına tek kullanımlık nonce, oturum başına dakikada 40 GİB isteği; girişte IP, kullanıcı kodu ve site geneli hız sınırları.
- Günlüğe yalnız komut adı, HTTP kodu ve süre yazılır.

## Oturum politikası

- Oturum yalnız gerektiğinde açılır (oturum çerezi varsa, GET dışı isteklerde — durumsuz hesap formu hariç —, yönetim panelinde ve
  oturum isteyen araçlarda). Gömme sayfaları ve arama öneri ucu hiçbir koşulda oturum açmaz.
- Yönetim çerezi ön yüz çerezinden ayrıdır: aynı ad, farklı yol; yönetimde `SameSite=Strict`, ön yüzde `Lax`; her ikisi `HttpOnly`,
  HTTPS'te `Secure`.
- Oturumsuz, sorgu parametresiz GET yanıtları `Cache-Control: public, max-age=300` alır (yalnız `base_url`/`allowed_hosts` tanımlıysa).

## Gömülebilir araçlar ve yazdırma

- `/gom/{slug}` aynı araç görünümünü sade bir düzende basar (menü, alt bilgi, analitik, JSON-LD yok; `noindex`; canonical araç sayfası).
  Kişisel veri işleyen araçlar ve e-Arşiv gömülmez (tek liste: `App\Core\Embed::EXCLUDED_MODULES`). İzinli alan adları ayarlanabilir.
- Yazdır/PDF: tarayıcının yazdırma penceresi; ortak baskı düzeni site adı, araç adı, tarih, kanonik adres ve girdi özetini basar.

## Otomatik güncelleme

- Resmî kaynaklardan (TÜİK Veri Portalı, TCMB tabloları ve EVDS, Resmî Gazete fihristi) yapılandırılmış veri okunur. Yalnız
  **doğrulamadan geçen** (biçim, aralık, süreklilik) değişiklik otomatik uygulanır; diğerleri "onay bekliyor" önerisidir. Kaynak
  hatasında hiçbir şey değişmez.
- Yeni kaynak = `app/core/guncelleme/kaynaklar/` altında tek dosya (`Kaynak` arayüzü).
- Yazma yolu panelle aynıdır (`settings` / `param_values`), her uygulama geri alınabilir; cron günlük bir kez çalışır, panel ayarı
  kapalıyken hiçbir şey yapmaz. EVDS API anahtarı `app_key`'den türetilen anahtarla şifreli saklanır.

## SEO

Sunucu tarafında render; semantik HTML5; sayfa başına başlık, açıklama, canonical, Open Graph (`seo_meta` + varsayılanlar); JSON-LD
(WebSite, Organization, BreadcrumbList, araçlar için WebApplication, SSS için FAQPage, oran sayfaları için Article); temiz URL'ler;
otomatik `sitemap.xml` ve `robots.txt`; beta araçlar otomatik `noindex` ve site haritası dışı.

## Bağımlılıklar

Harici PHP/JS kütüphanesi yoktur. Tek dosya bağımlılığı **Onest** yazı tipidir (SIL Open Font License 1.1; `assets/fonts/onest/`,
alt kümelenmiş değişken woff2; `dev/fonts/onest/` yalnız paylaşım görseli üretimi için sabit ağırlıklı TTF'ler). CSP gereği her şey
aynı sunucudan sunulur; CDN kullanılmaz.
