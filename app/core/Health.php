<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Kurulum / üretim sağlık kontrolleri. Yönetim panelinin Özet ekranında gösterilir.
 * Hiçbir kontrol gizli değer (anahtar, parola) döndürmez; yalnızca durum açıklaması verir.
 */
final class Health
{
    /**
     * @return array<int, array{level: 'error'|'warning', message: string}>
     */
    public static function checks(): array
    {
        $out = [];
        $add = static function (string $level, string $message) use (&$out): void {
            $out[] = ['level' => $level, 'message' => $message];
        };

        $host = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')) ?? '');
        $local = $host === '' || in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)
            || str_ends_with($host, '.localhost') || str_ends_with($host, '.test');

        // Geliştirme kopyası (config.php 'gelistirme_kopyasi' => true; yalnız env != production iken geçerli): üretime özgü ve bu kopyada
        // BİLİNÇLİ olan durumlar (env, panel adresi, HTTPS, dizinleme kapalı, yedek klasörüne ACL ile erişimsizlik) uyarı üretmez.
        // Diğer tüm denetimler (klasör izinleri, .htaccess, eklentiler, bekleyen migration, ziyaretçi deposu, e-Arşiv kipi…) aynen çalışır.
        $kopya = Config::get('env') !== 'production' && Config::get('gelistirme_kopyasi', false) === true;

        if (Config::get('env') !== 'production' && !$kopya) {
            $add($local ? 'warning' : 'error', "Ortam (env) 'production' değil: hata ayrıntıları ziyaretçilere gösterilir. Canlıda config.php içinde env = 'production' olmalı.");
        }
        $key = (string) Config::get('app_key', '');
        if (strlen($key) < 32 || str_starts_with($key, 'BURAYA')) {
            $add('error', 'app_key tanımsız, kısa ya da örnek değerde. En az 32 karakterlik rastgele bir değer yazın.');
        }
        if (!Request::hostTrusted()) {
            $add($local ? 'warning' : 'error', 'base_url ve allowed_hosts boş: canonical, sitemap ve yönlendirme adresleri istemcinin Host başlığından üretiliyor. Birini doldurun.');
        }
        if (!$kopya && trim((string) Config::get('admin_path', 'yonetim'), '/') === 'yonetim') {
            $add('warning', "Yönetim paneli varsayılan adreste (/yonetim). config.php içinde admin_path'i tahmin edilmesi zor bir değere çevirmeniz önerilir.");
        }
        if (!$local && !$kopya && !Request::isHttps()) {
            $add('error', 'Site HTTPS üzerinden açılmıyor. Oturum çerezleri ve GİB girişleri için SSL sertifikası zorunludur.');
        }
        if (Config::get('trust_proxy', false) === true && !Request::fromTrustedProxy()) {
            // Güvenlik denetimi O2: başlıklar bu istekte yok sayıldı (IP = REMOTE_ADDR). Ya site artık vekil arkasında değil ya da liste eksik.
            $add('warning', 'trust_proxy açık ama bu isteğin geldiği adres (REMOTE_ADDR) güvenilir vekil listesinde değil: ziyaretçi IP başlıkları '
                . 'yok sayılıyor ve tüm ziyaretçiler vekilin adresiyle görünebilir. Site Cloudflare arkasında değilse config.php içinde trust_proxy = false '
                . 'yapın; başka bir vekil kullanıyorsanız adresini trusted_proxies listesine ekleyin.');
        }
        if (!$kopya && Settings::get('site_indexing', '1') !== '1') {
            $add('warning', 'Arama motoru dizinleme kapalı (robots.txt tüm siteyi engelliyor). Site Ayarları → Genel bölümünden açabilirsiniz.');
        }
        if (Settings::get('earsiv_mock', '0') === '1') {
            $add('warning', 'e-Arşiv deneme (sahte) modu zorunlu açık: kullanıcılar gerçek GİB portalına bağlanamaz.');
        }
        if (Settings::get('earsiv_test_mode', '0') === '1') {
            $add('warning', 'e-Arşiv GİB test ortamına bağlanıyor; gerçek faturalar görünmez.');
        }

        if ($missing = LegalText::missing()) {
            $add($local ? 'warning' : 'error', 'KVKK ve iletişim sayfalarında eksik bilgi: ' . implode(', ', $missing) . ' (Site Ayarları → Yasal / Veri Sorumlusu ve İletişim).');
        }
        $ga = Settings::get('ga_id', '');
        if ($ga !== '' && !preg_match('/^G-[A-Z0-9]+$/', $ga)) {
            $add('warning', 'Google Analytics ölçüm kimliği geçersiz (G-XXXXXXX biçiminde olmalı); analitik yüklenmiyor.');
        }

        foreach (['storage/logs', 'storage/sessions', 'storage/cache', 'uploads'] as $d) {
            if (!is_dir(ROOT_PATH . '/' . $d) || !is_writable(ROOT_PATH . '/' . $d)) {
                $add('error', "{$d} klasörü yazılabilir değil (cPanel Dosya Yöneticisi'nde izinleri 755 yapın).");
            }
        }
        // Panel yedekleri (Yönetim → Yedekleme): klasör yazılabilir mi, son yedek kaç gün önce
        $bdir = Backup::dir();
        if ($kopya && is_dir($bdir) && !is_readable($bdir)) {
            // Geliştirme kopyası: storage/backups'a erişim bilinçli olarak kapalı (güvenlik G3); panel yedeği bu kopyada kullanılmaz.
        } elseif (is_dir($bdir) && !is_writable($bdir)) {
            $add('error', 'storage/backups klasörü yazılabilir değil: panelden yedek alınamaz (sahibi web kullanıcısı, izin 700 olmalı).');
        } elseif (!is_dir($bdir) && !is_writable(STORAGE_PATH)) {
            $add('warning', 'storage/backups klasörü yok ve storage yazılabilir değil: panelden yedek alınamaz.');
        }
        if ($left = Backup::leftovers()) {
            $add('warning', 'Yarıda kalmış bir panel yedeğinin ' . count($left) . ' geçici dosyası storage/backups içinde duruyor (düz SQL dökümü içerebilir). Yönetim → Yedekleme sayfasını açınca silinir.');
        }
        if ($bw = Backup::storageWarning()) {
            $add('warning', $bw);
        }
        if (Backup::queued() && !Backup::isRunning()) {
            $q = Backup::queued()[0];
            if (strtotime((string) ($q['queued_at'] ?? '')) < time() - 600) {
                $add('warning', 'Kuyruktaki panel yedeği 10 dakikadan uzun süredir bekliyor: sunucuda app/cli/yedek.php zamanlanmış görevi (dakikada bir) kurulu olmayabilir.');
            }
        }
        if (($lastBackup = Backup::lastBackupAt()) !== null) {
            $days = (int) floor((time() - (int) strtotime($lastBackup)) / 86400);
            if ($days > 30) {
                $add('warning', "Son panel yedeği {$days} gün önce alındı (Yönetim → Yedekleme).");
            }
        }

        foreach (['app', 'storage', 'database', 'docs', 'uploads'] as $d) {
            if (is_dir(ROOT_PATH . '/' . $d) && !is_file(ROOT_PATH . '/' . $d . '/.htaccess')) {
                $add('error', "{$d}/.htaccess dosyası eksik: klasör içeriği dışarıdan erişilebilir olabilir.");
            }
        }
        if (!is_file(ROOT_PATH . '/.htaccess')) {
            $add('error', 'Kök dizinde .htaccess yok: temiz adresler ve güvenlik başlıkları çalışmaz.');
        }

        if (PHP_VERSION_ID < 80100) {
            $add('error', 'PHP sürümü ' . PHP_VERSION . '. En az PHP 8.1 gerekir (cPanel → PHP Sürümü Seç).');
        }
        $driver = (string) Config::get('db.driver', 'mysql');
        $need = ['mbstring', 'openssl', 'curl', 'json', $driver === 'sqlite' ? 'pdo_sqlite' : 'pdo_mysql'];
        $missing = array_values(array_filter($need, static fn ($e) => !extension_loaded($e)));
        if ($missing) {
            $add('error', 'Eksik PHP eklentileri: ' . implode(', ', $missing) . '.');
        }
        if (!$local && $driver === 'sqlite') {
            $add('warning', 'Veritabanı olarak SQLite kullanılıyor; canlı ortamda MySQL/MariaDB önerilir.');
        }

        try {
            $pending = Migrator::pending();
            if ($pending) {
                $add('error', count($pending) . ' bekleyen veritabanı güncellemesi var: Yönetim → Kod ile eşitle ekranından uygulayın.');
            } elseif (($n = CodeSync::pendingCount()) > 0) {
                $add('warning', "Kodda veritabanına aktarılmamış {$n} güvenli değişiklik var (araç içeriği, SSS, parametre): Yönetim → Kod ile eşitle.");
            }
        } catch (\Throwable $e) {
            Logger::error('Kurulum kontrolü: veritabanı sürümü okunamadı', ['hata' => $e->getMessage()]);
            $add('error', 'Veritabanı sürümü okunamadı (ayrıntı Hata günlüğünde).');
        }
        if (($z = \App\Core\Ziyaretci\Depo::uyari()) !== null) {
            $add('error', $z);
        }

        return $out;
    }

    /** Son 7 gündeki ERROR kaydı sayısı. */
    public static function recentErrorCount(): int
    {
        $since = date('Y-m-d H:i:s', strtotime('-7 days'));
        $n = 0;
        foreach (Logger::recent(500, 'ERROR') as $row) {
            if ($row['time'] >= $since) {
                $n++;
            }
        }
        return $n;
    }
}
