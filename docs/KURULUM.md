# Kurulum

Bu belge siteyi **sıfırdan** kurmayı anlatır: gereksinimler, üç kurulum yolu (yerel geliştirme, VDS/sanal sunucu, paylaşımlı
hosting/cPanel), ilk yönetici, zamanlanmış işler (cron), ilk ayarlar ve güncelleme.

- [Gereksinimler](#gereksinimler)
- [Yerel geliştirme](#yerel-geliştirme)
- [VDS / sanal sunucu (Nginx + PHP-FPM)](#vds--sanal-sunucu-nginx--php-fpm)
- [Paylaşımlı hosting / cPanel](#paylaşımlı-hosting--cpanel)
- [Zamanlanmış işler (cron)](#zamanlanmış-işler-cron)
- [İlk ayarlar ve yayın öncesi kontrol listesi](#i̇lk-ayarlar-ve-yayın-öncesi-kontrol-listesi)
- [Güncelleme](#güncelleme)
- [Sorun giderme](#sorun-giderme)

## Gereksinimler

| Bileşen | Sürüm / not |
|---|---|
| PHP | **8.1 veya üzeri** (8.3 önerilir). Eklentiler: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `json`, `sodium`; önerilen `intl`; isteğe bağlı `gd` (paylaşım görseli üretimi), `zip` (cPanel paketi ve panel yedekleri) |
| Veritabanı | **MySQL 5.7+ veya MariaDB 10.3+**. Tablolar her zaman `utf8mb4_turkish_ci` ile oluşturulur; sunucunun varsayılan karakter kümesi ve katı `sql_mode` sorun değildir |
| Web sunucusu | Apache/LiteSpeed (`mod_rewrite` + `.htaccess`) ya da Nginx (örnek yapılandırma aşağıda). **HTTPS zorunlu** önerilir |
| Disk | ~45 MB kod + veritabanı (~10 MB) + yedekler |
| Node.js | Yalnız geliştirmede, formül PHP–JS eşitlik testleri için (isteğe bağlı) |

Composer, npm ya da derleme adımı **yoktur**.

**Veritabanı kullanıcısının yetkileri:** `SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX` (cPanel'de "TÜM AYRICALIKLAR").

## Yerel geliştirme

```bash
git clone https://github.com/poyrazmuhasebe/vergi-evi-com.git site && cd site
```

1. **Veritabanları** (geliştirme + test; testler kendi veritabanını her koşuda silip yeniden kurar):

   ```sql
   CREATE DATABASE site      CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
   CREATE DATABASE site_test CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
   CREATE USER 'site'@'localhost' IDENTIFIED BY 'guclu-bir-parola';
   GRANT ALL PRIVILEGES ON site.*      TO 'site'@'localhost';
   GRANT ALL PRIVILEGES ON site_test.* TO 'site'@'localhost';
   ```

2. **Yapılandırma.** İlk çalıştırma `app/config/config.sample.php`'yi `app/config/config.php` olarak kopyalar (geliştirme kipi,
   rastgele `app_key`) ve durur:

   ```bash
   php -c dev/php-dev-linux.ini dev/setup.php
   ```

   `app/config/config.php` içinde `db` bölümünü düzenleyin: `host` (`127.0.0.1`), `port` (varsayılan MariaDB/MySQL `3306`; üretilen
   dosya `3307` yazar), `name` (`site`), `test_name` (`site_test`), `user`, `pass`. Bu dosya git dışıdır; **asla commit etmeyin**.

3. **Şema + başlangıç verisi + ilk yönetici:**

   ```bash
   php -c dev/php-dev-linux.ini dev/setup.php --admin yonetici 'En-Az-10-Karakter-Parola1'
   ```

   Veritabanı boşsa `database/database.sql` canlıdaki kurulum sihirbazıyla aynı yoldan (`Installer::import`) içe aktarılır,
   bekleyen migration'lar uygulanır. `--fresh` tüm tabloları silip baştan kurar (yalnız `127.0.0.1`/`localhost` hedefe izin verir).

4. **Sunucu:**

   ```bash
   php -c dev/php-dev-linux.ini -S localhost:8020 router.php
   ```

   Site `http://localhost:8020/`, panel `http://localhost:8020/yonetim` (`config.php` → `admin_path`). `router.php`, `.htaccess`
   davranışını taklit eder (korumalı klasörler 403, statik dosyalar doğrudan, diğer her şey `index.php`).

`dev/php-dev-linux.ini` / `dev/php-dev.ini` (Windows) gerekli eklentileri yalnız bu süreç için açar; sistem `php.ini`'si değişmez.
Geliştirme kipinde (`env => development`) e-postalar gönderilmez, istenirse `mail.transport => 'file'` ile `storage/mail-out/`'a yazılır.

## VDS / sanal sunucu (Nginx + PHP-FPM)

Örnek: Ubuntu 24.04, Nginx, PHP 8.3-FPM, MariaDB 10.11; uygulama `/var/www/site`, alan adı `alanadi.com`.

```bash
sudo apt install nginx mariadb-server php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-curl php8.3-intl php8.3-gd php8.3-zip php8.3-xml certbot python3-certbot-nginx
sudo git clone https://github.com/poyrazmuhasebe/vergi-evi-com.git /var/www/site
```

1. **Veritabanı:** yukarıdaki SQL ile (test veritabanı gerekmez) — kullanıcı yalnız `localhost`'tan bağlansın.
2. **Yapılandırma:** `cp app/config/config.sample.php app/config/config.php` ve doldurun:

   | Anahtar | Üretim değeri |
   |---|---|
   | `env` | `production` (hata ayrıntısı ekrana basılmaz, `storage/logs/`'a yazılır) |
   | `base_url` | `https://alanadi.com` (ya da `allowed_hosts`: `['alanadi.com', 'www.alanadi.com']`) — Host başlığı zehirlenmesine karşı **zorunlu** |
   | `app_key` | `php -r "echo bin2hex(random_bytes(32));"` çıktısı. Değişirse şifreli değerler (2FA sırları, EVDS anahtarı) çözülemez |
   | `install_key` | Rastgele uzun bir değer (kurulumdan sonra kullanılmaz) |
   | `db.*` | Veritabanı bilgileri |
   | `admin_path` | Tahmin edilmesi zor bir yol (ör. `ofis-7k2q`); varsayılan `yonetim` |
   | `trust_proxy` | Yalnız Cloudflare gibi bir vekilin arkasındaysanız `true` |
   | `mail.*` | `from`, `domain`, `server_ip`, DKIM (aşağıda "E-posta") |

3. **Şema ve ilk yönetici:**

   ```bash
   cd /var/www/site
   sudo php dev/setup.php --admin yonetici 'En-Az-10-Karakter-Parola1'    # izinler 4. adımda düzeltilir
   ```

   Ya da `dev/` klasörünü sunucuya koymak istemiyorsanız `database/database.sql`'i içe aktarıp (`mariadb site < database/database.sql`)
   ilk yöneticiyi panelin `/{admin_path}/kurulum` ekranında `install_key` ile oluşturun.

4. **İzinler:**

   ```bash
   sudo chown -R root:www-data /var/www/site && sudo find /var/www/site -type d -exec chmod 750 {} + && sudo find /var/www/site -type f -exec chmod 640 {} +
   sudo chown -R www-data:www-data /var/www/site/storage /var/www/site/uploads
   sudo chmod 640 /var/www/site/app/config/config.php
   ```

5. **Nginx** (`.htaccess` kurallarının karşılığı; yalnız `index.php` çalışır):

   ```nginx
   server {
       server_name alanadi.com www.alanadi.com;
       root /var/www/site;
       index index.php;
       charset utf-8;
       server_tokens off;
       client_max_body_size 10m;

       # Uygulama klasörleri, gizli dosyalar ve proje dosyaları kapalı
       location ~ ^/(app|storage|database|docs|dev)(/|$) { return 403; }
       location ~ (^|/)\. { return 403; }
       location ~ ^/(README\.md|router\.php)$ { return 403; }
       location ~* \.(sql|md|ini|log|sqlite|lock|json)$ { return 403; }

       # Yüklemeler: betik çalışmaz, sıkı CSP
       location ^~ /uploads/ {
           location ~* \.(php\d?|phtml|phar|pl|py|cgi|sh)$ { return 403; }
           add_header Content-Security-Policy "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox" always;
           add_header X-Content-Type-Options "nosniff" always;
           try_files $uri =404;
       }

       location ~* \.(css|js|svg|png|jpe?g|webp|woff2|ico)$ {
           add_header Cache-Control "public, max-age=31536000, immutable";
           try_files $uri /index.php?$query_string;
       }

       location / { try_files $uri /index.php?$query_string; }

       location = /index.php {
           include fastcgi_params;
           fastcgi_param SCRIPT_FILENAME $document_root/index.php;
           fastcgi_param SCRIPT_NAME /index.php;
           fastcgi_pass unix:/run/php/php8.3-fpm.sock;
           fastcgi_read_timeout 120s;
       }
       location ~ \.php$ { return 404; }
   }
   ```

   Ardından `sudo certbot --nginx -d alanadi.com -d www.alanadi.com` (HTTPS) ve `sudo nginx -t && sudo systemctl reload nginx`.

   **KVKK notu:** hesap araçlarının girdileri ve parola sıfırlama belirteçleri sorgu dizesinde taşınabilir. Nginx erişim günlüğüne sorgu
   dizesini yazmamak için `log_format gizli '$remote_addr - [$time_local] "$request_method $uri $server_protocol" $status $body_bytes_sent';`
   tanımlayıp `access_log /var/log/nginx/access.log gizli;` kullanın.

6. **PHP-FPM önerileri:** `display_errors=Off`, `expose_php=Off`, opcache açık, isterseniz ayrı havuz ve `open_basedir=/var/www/site:/tmp`.

7. **E-posta (isteğe bağlı; parola sıfırlama vb.):** uygulama yerel SMTP'ye (`127.0.0.1:25`) gönderir; harici kütüphane yoktur.
   Postfix'i yalnız `loopback-only` dinleyecek şekilde kurun, OpenDKIM ile imzalayın ve DNS'e SPF, DKIM, DMARC ve PTR kayıtlarını ekleyin.
   **Yönetim → E-posta** ekranı DNS kayıtlarını denetler ve beklenen değerleri gösterir (`config.php` → `mail.domain`, `mail.server_ip`,
   `mail.dkim_selector`, `mail.dkim_public_key`).

## Paylaşımlı hosting / cPanel

cPanel kurulumu bir **zip paketi** ve paketle birlikte üretilen **kurulum anahtarı** ile yapılır. Paketi kendi bilgisayarınızda
üretirsiniz (PHP CLI + `zip` eklentisi gerekir):

```bash
php -c dev/php-dev-linux.ini dev/paket.php      # dist/…-cpanel-YYYYMMDD.zip ve dist/KURULUM-ANAHTARI.txt
```

Her pakette anahtar yenidir; zip'e yalnız anahtarın özeti girer. `KURULUM-ANAHTARI.txt` dosyasını sunucuya **yüklemeyin**.

1. **PHP sürümü:** cPanel → *MultiPHP Yöneticisi* → PHP 8.1+ (8.3 önerilir). *PHP Sürümünü Seç → Uzantılar*: `pdo_mysql`, `mbstring`,
   `openssl`, `curl`, `fileinfo`, `intl`, `sodium`.
2. **SSL:** cPanel → *SSL/TLS Durumu* → *AutoSSL Çalıştır*.
3. **Veritabanı:** cPanel → *MySQL Veritabanı Sihirbazı* → veritabanı + kullanıcı + **TÜM AYRICALIKLAR**. Ad ve kullanıcı cPanel hesap
   adıyla öneklenir (ör. `hesap_site`, `hesap_dbkul`); bunları ve parolayı not edin.
4. **Dosyalar:** *Dosya Yöneticisi* → `public_html` → zip'i yükleyin → *Ayıkla*. (`.htaccess` görünmüyorsa *Ayarlar → Gizli dosyaları göster*.)
5. **Kurulum sihirbazı:** `https://alanadiniz/kurulum` adresini açın.
   - Ön kontrol satırları "Tamam" olmalı ("Uyarı" engellemez).
   - Kurulum anahtarı (`ABCD-EFGH-…`), veritabanı bilgileri, site adresi, site adı ve iletişim e-postası, **yönetici kullanıcı adı ve
     parolası** (en az 10 karakter; büyük harf, küçük harf, rakam) ve yönetim paneli yolu.
   - *Kurulumu başlat*. Bitince sihirbaz kalıcı olarak kapanır, anahtar dosyası silinir.
   - Sunucu `config.php`'yi yazamazsa bitiş ekranı içeriğini gösterir: `public_html/app/config/config.php` olarak kaydedip aynı
     klasördeki `install.lock.php`'yi silin.
6. **Cron'lar:** aşağıdaki bölüm (cPanel → *Cron İşleri*).

> Sihirbaz içe aktarmadan önce veritabanı yetkilerini bir deneme tablosuyla sınar; eksik yetki varsa hiçbir şey yazmadan söyler.
> Yarıda kalan bir denemenin tabloları otomatik silinir.

## Zamanlanmış işler (cron)

| İş | Sıklık | Komut (VDS örneği, `www-data` kullanıcısıyla) | Not |
|---|---|---|---|
| Bakım | Saatte bir | `php /var/www/site/app/cli/bakim.php` | Süresi dolmuş oturumlar, sayaçlar, eski günlükler, saklama süreleri dolan kayıtlar. **Zorunlu** |
| Otomatik güncelleme | Saatte bir | `php /var/www/site/app/cli/guncelle.php` | Betik Türkiye saatiyle 03:00 sonrası günde bir kez çalışır; panelde ayar kapalıysa hiçbir şey yapmaz |
| Yedek kuyruğu | Dakikada bir | `php /var/www/site/app/cli/yedek.php` | Panelden başlatılan büyük yedekler için (kuyruk boşsa hemen çıkar) |

VDS'te `/etc/cron.d/site`:

```cron
SHELL=/bin/sh
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
17 * * * * www-data php /var/www/site/app/cli/bakim.php    >> /var/www/site/storage/logs/bakim.log 2>&1
0  * * * * www-data php /var/www/site/app/cli/guncelle.php >> /var/www/site/storage/logs/guncelleme-cron.log 2>&1
*  * * * * www-data php /var/www/site/app/cli/yedek.php    >> /var/www/site/storage/logs/yedek-kuyruk.log 2>&1
```

cPanel'de *Cron İşleri → Yeni Cron İşi*: zaman alanları ayrı kutulardadır; **Komut** kutusuna yalnız komutu yazın, ör.
`/usr/local/bin/php '/home/KULLANICI/public_html/app/cli/bakim.php' >/dev/null 2>&1`. PHP CLI yolu sağlayıcıya göre değişir
(`/usr/local/bin/php`, `/opt/cpanel/ea-php83/root/usr/bin/php` …); kurulum bitiş ekranı ve *Yönetim → Otomatik güncelleme* ekranı
sunucunun gerçek yolunu gösterir.

**Cron betiklerini root ile elle çalıştırmayın:** kilit ve günlük dosyaları root'a ait kalır, sonraki cron koşuları yazamaz.
Elle deneme: `sudo -u www-data php app/cli/guncelle.php --zorla`.

## İlk ayarlar ve yayın öncesi kontrol listesi

Başlangıç verisi **yer tutucu** değerlerle gelir. Yayına almadan önce:

- [ ] **Yönetim → Site Ayarları → Genel:** site adı (`Site Adı` yerine), kurum adı, ana sayfa başlık ve açıklamaları
      (içinde geçen `alanadi.com` yer tutucusu dahil).
- [ ] **İletişim:** iletişim e-postası (`ornek@alanadi.com` yer tutucusunu değiştirin), adres; WhatsApp düğmesi numara girilene kadar görünmez.
- [ ] **Yasal / Veri sorumlusu:** KVKK veri sorumlusu adı, adres, e-posta (boşken yasal sayfalarda "eksik" işareti görünür ve
      *Kurulum kontrolleri* uyarır). Yasal metinleri (`database/content/yasal-metinler.php` kaynaklı) **kendi işleyişinize göre bir
      hukukçuya gözden geçirtin** — hazır metinler bir başlangıçtır, sizin yerinize hukuki uygunluk sağlamaz.
- [ ] **Görseller:** logo, koyu tema logosu, simge, 1200×630 paylaşım görseli (depodakiler nötr yer tutucudur; bkz. [TRADEMARK.md](../TRADEMARK.md)).
- [ ] **Analitik:** GA4 ölçüm kimliği, Search Console / Bing / Yandex doğrulama kodları boş gelir; doldurursanız çerez onay bandı
      kendiliğinden açılır.
- [ ] **E-posta göndericisi:** *Yönetim → E-posta* (`noreply@alanadi.com` yer tutucusu).
- [ ] **Kodda kalan yer tutucular:** `app/core/Seo.php` → `ALTERNATE_NAMES`; `config.php` → `mail` bölümü.
- [ ] **Yönetim → Özet → Kurulum kontrolleri** boş; **Hata günlüğü** temiz.
- [ ] Yöneticiler için **iki adımlı doğrulamayı** açın; `admin_path`'i tahmin edilmesi zor bir değer yapın.
- [ ] Parametrelerin güncelliğini kontrol edin ([PARAMETRELER.md](PARAMETRELER.md)).
- [ ] Yedekleme: veritabanı + `uploads/` + `app/config/config.php` düzenli ve **sunucu dışına** yedeklenmeli.

## Güncelleme

1. Yedek alın (veritabanı + `uploads/` + `config.php`).
2. Yeni kodu alın: VDS'te `git pull` (ya da yeni sürümün dosyaları), cPanel'de yeni paketi `public_html`'e ayıklayın ("üzerine yaz").
   `config.php`, `storage/` ve `uploads/` korunur.
3. **Yönetim → Kod ile eşitle → Veritabanını güncelle** (komut satırı: `php app/cli/esitle.php`; `--kuru` yalnız listeler).
   Bekleyen migration'lar uygulanır; araç içerikleri, panelde elle değiştirilmiş alanlar ezilmeden aktarılır.
4. **Yönetim → Özet:** kurulum kontrolleri boş, hata günlüğünde yeni kayıt yok.

Kural: yayınlanmış migration dosyaları değiştirilmez; yeni kurulumda `database.sql` tüm migration'ları "uygulandı" olarak işaretler.

## Sorun giderme

| Belirti | Çözüm |
|---|---|
| 500 hatası, beyaz sayfa | PHP sürümü 8.1+ mı? `storage/logs/` ve sunucu hata günlüğüne bakın. Apache'de `.htaccess`/`mod_rewrite` etkin mi? |
| `/kurulum` "sayfa bulunamadı" (sunucunun 404'ü) | `mod_rewrite` çalışmıyor: `https://alanadiniz/index.php` deneyin; hostingden "AllowOverride All" isteyin |
| "Kullanıcı … veritabanına erişemiyor" (1044) | Veritabanı adı yanlış ya da kullanıcı veritabanına eklenmemiş; adı önekle yazın, TÜM AYRICALIKLAR verin |
| "Veritabanı kullanıcısı için şu yetkiler eksik" | Kullanıcıya TÜM AYRICALIKLAR verin; veritabanına hiçbir şey yazılmamıştır, tekrar deneyin |
| "Yazılabilir klasör … yazılamıyor" | `storage/` ve `uploads/` web sunucusu kullanıcısına yazılabilir olmalı (cPanel: 755, olmazsa 775) |
| "Korumalı klasörler dışarıya kapalı" eksik | `app/`, `database/`, `storage/`, `dev/`, `docs/` web'den erişilebiliyor: `.htaccess` dosyalarını ya da Nginx kurallarını kontrol edin. **Düzelmeden yayına almayın** |
| Cron "No input file specified" | Komuttaki PHP yolu CLI değil; hostingden PHP 8 CLI yolunu öğrenin |
| Otomatik güncelleme "kilit dosyası yazılamıyor" | `storage/cache/guncelleme-cron.lock` ve `storage/logs/guncelleme*.log` başka kullanıcıya ait (çoğunlukla root): silin ya da sahibini düzeltin |
| `app_key` değişti, 2FA/EVDS çalışmıyor | Şifreli değerler eski anahtarla şifrelendi: 2FA'yı sıfırlayın, EVDS anahtarını panelden yeniden girin |
