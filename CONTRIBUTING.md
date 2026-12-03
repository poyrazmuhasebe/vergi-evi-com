# Katkı rehberi

Katkınız için teşekkürler. Bu proje vergi, bordro ve SGK hesapları yapan insanlara hizmet eder: **bir hesaplama hatası gerçek
bir kişinin parasını etkiler.** Bu yüzden kurallarımız, özellikle kaynak ve test konusunda, katıdır.

## İçindekiler

1. [Nasıl katkı verebilirim?](#nasıl-katkı-verebilirim)
2. [Resmî kaynak zorunluluğu](#resmî-kaynak-zorunluluğu)
3. [Geliştirme ortamı](#geliştirme-ortamı)
4. [Testleri koşma](#testleri-koşma)
5. [Kod kuralları](#kod-kuralları)
6. [PR akışı](#pr-akışı)
7. [DCO — katkı imzası](#dco--katkı-imzası)
8. [Depo nasıl yönetiliyor?](#depo-nasıl-yönetiliyor)

## Nasıl katkı verebilirim?

| Katkı | Yol |
|---|---|
| Hesaplama hatası | "Hesaplama hatası" konu şablonu — **resmî kaynak bağlantısı zorunlu** |
| Genel hata (sayfa, panel, görünüm) | "Hata bildirimi" konu şablonu |
| Yeni araç önerisi | "Araç önerisi" konu şablonu (dayanak mevzuatla) |
| Güvenlik açığı | **Konu açmayın** — [SECURITY.md](SECURITY.md) |
| Kod | Önce bir konu açın ya da var olana yazın; küçük düzeltmeler doğrudan PR olabilir |

Büyük bir değişikliğe (yeni çekirdek özellik, şema değişikliği, yeni bağımlılık) başlamadan önce konu açıp yaklaşımı konuşalım;
reddedilecek bir PR'a emek harcamanızı istemeyiz.

## Resmî kaynak zorunluluğu

Bir oran, tutar, dilim, süre ya da hesap kuralı ekleyen veya değiştiren **her** katkı resmî bir kaynağa dayanmalıdır:

- **Kabul edilen kaynaklar:** Resmî Gazete (tarih ve sayı ile), mevzuat.gov.tr, Gelir İdaresi Başkanlığı (gib.gov.tr — tebliğ, sirküler,
  özelge), Sosyal Güvenlik Kurumu (sgk.gov.tr — genelge, duyuru), TÜİK, TCMB, Hazine ve Maliye Bakanlığı, ilgili bakanlık ve kurul kararları.
- **Tek başına kabul edilmeyenler:** haber siteleri, bloglar, forumlar, başka hesaplama siteleri, yapay zekâ çıktıları. Bunlar ipucu
  olabilir ama değer **resmî metinden** doğrulanmalıdır.
- PR/konu açıklamasında: kaynağın bağlantısı, belge adı, **madde/fıkra numarası**, yürürlük tarihi.
- Henüz kesinleşmemiş (yayımlanmamış) bir değer **tahminle girilmez**.
- Emin olunamayan bir kural varsa araç `status => 'beta'` olarak işaretlenir ve içerikte belirtilir.
- Araç içerik metinleri başka sitelerden **kopyalanmaz**; resmî metinden ve hesabın kendisinden hareketle yazılır.

## Geliştirme ortamı

Gereksinimler: **PHP 8.1+** (CI 8.3 kullanır; eklentiler `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `json`, `sodium`),
**MariaDB 10.3+ / MySQL 5.7+**, isteğe bağlı **Node.js** (yalnız formül PHP–JS eşitlik testleri için). Composer/npm/derleme yoktur.

```bash
git clone https://github.com/<kullanici-adiniz>/vergi-evi-com.git
cd vergi-evi-com
php -c dev/php-dev-linux.ini dev/setup.php            # config.php oluşturur; db.* alanlarını düzenleyin
php -c dev/php-dev-linux.ini dev/setup.php --admin yonetici 'En-Az-10-Karakter-Parola1'
php -c dev/php-dev-linux.ini -S localhost:8020 router.php
```

Ayrıntı: [docs/KURULUM.md → Yerel geliştirme](docs/KURULUM.md#yerel-geliştirme). Windows'ta `dev/php-dev.ini` kullanın.

## Testleri koşma

`app/config/config.php` içinde `db.test_name` ayrı bir test veritabanı olmalı (ör. `site_test`; kullanıcının bu veritabanında
tüm yetkileri olmalı). Testler bu veritabanını **her koşuda silip yeniden kurar**; yalnız `127.0.0.1`/`localhost` hedefe izin verilir.

```bash
php -c dev/php-dev-linux.ini dev/test-araclar.php      # tüm araç, formül, güvenlik, SEO ve panel testleri
php -c dev/php-dev-linux.ini dev/test-earsiv.php       # e-Arşiv testleri (GİB'e bağlanmaz)
find app dev -name '*.php' -print0 | xargs -0 -n1 -P4 php -l > /dev/null   # sözdizimi
```

- Tam kapsam için: `config.php` → `mail.transport => 'file'` (e-posta testleri; gönderim yapılmaz) ve testlerden önce ayrı bir
  terminalde `php -c dev/php-dev-linux.ini -S localhost:8020 router.php` (gömme, arama ve WhatsApp HTTP testleri; sunucu yoksa
  bu testler "atlandı" diye geçilir).
- **PR'ınız tüm testler geçmeden birleştirilmez** (CI aynı komutları koşar).
- Yeni araç ya da hesap değişikliği: `dev/tests/<modul>.php` içinde **en az** içerikteki örnek hesabın birebir doğrulanması,
  iki kenar durum ve bir hata durumu. Formül sistemindeki araçlarda `formul.json` içindeki `testler` vakaları da güncellenir.
- Beklenen değerleri **bağımsız** hesaplayın (resmî örnek, elle hesap) — kodun kendi çıktısını beklenen değer olarak kopyalamayın.
- Paralel koşu: `MUHASEBE_TEST_KANAL=k1 php … dev/test-araclar.php` → `<test_name>_k1` veritabanı.

## Kod kuralları

- **PHP:** PSR-12 benzeri; her dosyanın başında `declare(strict_types=1);`; parametre/dönüş/özellik tip bildirimleri. Sınıf, metot ve
  değişken adları İngilizce; alan terimleri gerektiğinde Türkçe olabilir (`kdvOrani`) ama aynı kavram her yerde aynı adla.
- **Dosyalar:** UTF-8 (BOM'suz), satır sonu LF.
- **Kullanıcıya görünen tüm metinler Türkçe**; sade ve profesyonel dil, emoji ve tanıtım dili yok.
- **Güvenlik (pazarlıksız):**
  - Tüm SQL PDO hazır ifadeleriyle; dizgi birleştirerek sorgu yazılmaz.
  - Tüm çıktılar `e()` ile kaçışlanır; ham HTML yalnız yöneticinin girdiği ve süzülen alanlarda.
  - Her POST'ta CSRF (bilinçli iki istisna: durumsuz hesap formu `POST /araclar/{slug}` ve `POST /gom/{slug}`).
  - **CSP:** satır içi `<script>…</script>` ve `on*=` olay nitelikleri yasak; araç betiği `assets/js/tools/<modul>.js`, PHP verisi
    `<script type="application/json">` blokta ya da `data-*` niteliğinde (`dev/tests/_csp.php` denetler).
  - GİB kullanıcı kodu/şifresi hiçbir yere (veritabanı, dosya, günlük, önbellek, çerez) yazılmaz.
  - Kişisel veri işleyen araçlar (VKN, TCKN, IBAN) gömülemez (`App\Core\Embed::EXCLUDED_MODULES`).
- **Bağımlılık:** harici kütüphane eklenmez; gerçekten gerekiyorsa önce konu açın (ad, sürüm, lisans, gerekçe) — kütüphaneler depoya
  dosya olarak girer, CDN kullanılmaz.
- **Yeni araç:** yalnız kendi dosyalarına yazar (`app/tools/<modul>/`, `assets/js/tools/<modul>.js`, `dev/tests/<modul>.php`);
  çekirdeğe dokunmak gerekiyorsa ayrı PR. Rehber: [docs/ARAC_GELISTIRME.md](docs/ARAC_GELISTIRME.md).
- **Veritabanı:** şema değişikliği = `database/schema.sql` + yeni `database/migrations/NNNN_ad.php`. **Yayınlanmış bir migration
  değiştirilmez**; düzeltme yeni numarayla yapılır. Başlangıç verisi değiştiyse `php dev/setup.php` ile `database/seed.sql` ve
  `database/database.sql` yeniden üretilir (elle düzenlenmez).
- Tasarım: mor/mavi gradyan, jenerik illüstrasyon, aşırı yuvarlatılmış kart yığınları kullanılmaz; erişilebilir kontrast, klavye
  kullanımı, ≥ 44 px dokunma hedefi.

## PR akışı

1. Depoyu çatallayın (fork), `main`'den konu adlı bir dal açın: `duzeltme/kidem-tavani-temmuz`, `arac/ornek-hesap`.
2. Küçük, tek amaçlı commit'ler; commit mesajları Türkçe ve emir kipinde ("Kıdem tavanını Temmuz 2026 değeriyle güncelle").
3. Her commit **DCO imzalı** olmalı (`git commit -s`, aşağıya bakın).
4. Testleri yerelde koşun; PR şablonundaki kontrol listesini doldurun (kaynak, test, ekran görüntüsü).
5. PR açın. CI (PHP 8.3 + MariaDB, sözdizimi + tam test + DCO) **yeşil** olmalı. İlk katkınızda iş akışlarının çalışması için bir
   yöneticinin onayı gerekir — bu bir güvenlik önlemidir.
6. En az **bir kod sahibi onayı** (CODEOWNERS) gerekir. İnceleme yorumlarını yeni commit'lerle yanıtlayın (force push yerine).
7. Birleştirme yöneticilerce yapılır.

## DCO — katkı imzası

Bu proje [Developer Certificate of Origin 1.1](https://developercertificate.org/) kullanır. Her commit'in sonunda gerçek adınız
(ya da GitHub'da kullandığınız ad) ve e-postanızla bir imza satırı olmalıdır:

```
Signed-off-by: Ad Soyad <eposta@ornek.com>
```

`git commit -s` bu satırı kendiliğinden ekler. İmzayla, katkıyı gönderme hakkınız olduğunu ve katkının projenin lisansıyla
(AGPL-3.0) dağıtılabileceğini beyan etmiş olursunuz. Unuttuysanız: `git commit --amend -s` (tek commit) ya da
`git rebase --signoff main` ile ekleyip dalınızı güncelleyin.

> E-posta adresinizin herkese açık görünmesini istemiyorsanız GitHub'ın `KULLANICIID+kullaniciadi@users.noreply.github.com`
> adresini kullanabilirsiniz (GitHub → Settings → Emails).

## Depo nasıl yönetiliyor?

Geliştirme özel bir depoda yürür; bu açık depo onun **tek yönlü dışa aktarımıdır**. Birleştirilen PR'ınız `main`'de kalır, özel
depoya da taşınır; bir sonraki sürüm commit'i (sürüm başına tek commit, `main`'in üstüne) sizin değişikliğinizi ve özel depodaki
diğer değişiklikleri birlikte içerir. Yazarlığınız sürüm notlarında (CHANGELOG) da anılır. `main` hiçbir zaman zorla yeniden yazılmaz.

Sorular için bir konu açabilirsiniz. Topluluk kuralları: [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md).
