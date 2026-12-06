<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Config;
use App\Core\Database;
use App\Core\Installer;
use App\Core\Logger;
use App\Core\Migrator;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Settings;

/**
 * Web kurulum sihirbazı. Yalnız app/config/config.php YOKKEN App::run tarafından çağrılır; o durumda sitenin her isteği
 * buraya düşer (/kurulum dışındaki adresler /kurulum'a yönlenir). config.php yazıldığı anda sihirbaz kalıcı olarak kapanır.
 *
 * Bu aşamada oturum, Settings ve Router kullanılmaz (config ve veritabanı yok). CSRF: çift gönderim (çerez + gizli alan),
 * SameSite=Strict çerez. Kurulum anahtarı denemeleri IP başına ve genel olarak dosya tabanlı hız sınırına tabidir.
 * Parolalar hiçbir yere yazılmaz; veritabanı parolası yalnız config.php'ye girer.
 */
final class KurulumController
{
    private const CSRF_COOKIE = 'ma_kurulum';
    private const KEY_MAX_IP = 5;       // IP başına 15 dakikada hatalı anahtar
    private const KEY_MAX_ALL = 30;     // tüm istemciler için saatte hatalı anahtar

    public function handle(Request $req): void
    {
        $raw = rawurldecode(explode('?', (string) ($_SERVER['REQUEST_URI'] ?? '/'), 2)[0]);
        $base = Request::basePath();
        if ($base !== '' && str_starts_with($raw, $base)) {
            $raw = substr($raw, strlen($base));
        }
        $raw = '/' . trim($raw, '/');

        if ($raw === '/kurulum/rewrite-test') {
            $this->headers('application/json');
            echo '{"ok":true}';
            return;
        }
        // /index.php ile açıldıysa (mod_rewrite çalışmıyorsa) sihirbaz aynı adreste gösterilir.
        $entries = ['/kurulum' => true, '/index.php' => false, '/index.php/kurulum' => false];
        if (!isset($entries[$raw])) {
            if ($req->method() === 'GET' || $req->method() === 'HEAD') {
                header('Cache-Control: no-store');
                header('Location: ' . Request::basePath() . '/kurulum', true, 302);
                return;
            }
            $this->headers('text/plain', 503);
            echo 'Site henüz kurulmadı.';
            return;
        }
        $rewriteOk = $entries[$raw];
        $action = Request::basePath() . $raw;

        $csrf = (string) ($_COOKIE[self::CSRF_COOKIE] ?? '');
        if (!preg_match('/^[a-f0-9]{48}$/', $csrf)) {
            $csrf = bin2hex(random_bytes(24));
        }
        setcookie(self::CSRF_COOKIE, $csrf, [
            'expires' => 0, 'path' => (Request::basePath() ?: '') . '/', 'secure' => Request::isHttps(),
            'httponly' => true, 'samesite' => 'Strict',
        ]);

        $checks = Installer::checks($rewriteOk);
        $blocking = Installer::hasBlocking($checks);
        $data = [
            'checks' => $checks, 'blocking' => $blocking, 'action' => $action, 'csrf' => $csrf,
            'errors' => [], 'existing' => false, 'done' => null, 'v' => $this->defaults(),
        ];

        if ($req->isPost()) {
            if (!is_string($_POST['_kurulum'] ?? null) || !hash_equals($csrf, (string) $_POST['_kurulum'])
                || !isset($_COOKIE[self::CSRF_COOKIE])) {
                $data['errors'][] = 'Form süresi doldu ya da çerezler kapalı. Sayfayı yenileyip tekrar deneyin.';
                $this->render($data, 419);
                return;
            }
            $data['v'] = $this->input();
            if ($blocking) {
                $data['errors'][] = 'Ön kontrolde kırmızı işaretli eksikler var. Önce onları giderin, sonra sayfayı yenileyin.';
            } else {
                $this->install($req, $data);
            }
            $status = $data['done'] !== null ? 200 : ($data['status'] ?? 422);
            $this->render($data, $status);
            return;
        }
        $this->render($data, 200);
    }

    /** @param array<string, mixed> $data */
    private function install(Request $req, array &$data): void
    {
        $v = $data['v'];
        $ip = $req->ip();
        $ipKey = RateLimit::istemci($ip); // IPv6 /64 önek: adres döndürerek anahtar denemesi sınırı atlatılamasın

        // 1) Kurulum anahtarı (veritabanına dokunmadan önce; hız sınırlı)
        if (!RateLimit::allowed('kurulum:' . $ipKey, self::KEY_MAX_IP, 900) || !RateLimit::allowed('kurulum:genel', self::KEY_MAX_ALL, 3600)) {
            $data['errors'][] = 'Çok fazla hatalı kurulum anahtarı denemesi. 15 dakika bekleyip tekrar deneyin.';
            $data['status'] = 429;
            return;
        }
        if (!Installer::verifyKey((string) ($_POST['install_key'] ?? ''))) {
            RateLimit::hit('kurulum:' . $ipKey, self::KEY_MAX_IP, 900);
            RateLimit::hit('kurulum:genel', self::KEY_MAX_ALL, 3600);
            Logger::info('Kurulum: hatalı anahtar denemesi', ['ip' => $ip]);
            $data['errors'][] = 'Kurulum anahtarı hatalı. Anahtar, paketi hazırlayan kişide <code>KURULUM-ANAHTARI.txt</code> dosyasındadır (ör. ABCD-EFGH-JKMN-PQRS).';
            $data['status'] = 403;
            return;
        }

        // 2) Form doğrulama
        $err = [];
        [$urlErr, $baseUrl] = Installer::normalizeBaseUrl($v['base_url']);
        if ($urlErr !== null) {
            $err[] = $urlErr;
        }
        if ($v['db_name'] === '' || $v['db_user'] === '') {
            $err[] = 'Veritabanı adı ve kullanıcı adı zorunludur.';
        }
        if (!preg_match('/^[A-Za-z0-9.\-_]{1,190}$/', $v['db_host'])) {
            $err[] = 'Veritabanı sunucusu geçersiz (çoğunlukla <code>localhost</code>).';
        }
        if ($v['db_port'] < 1 || $v['db_port'] > 65535) {
            $err[] = 'Veritabanı bağlantı noktası geçersiz (çoğunlukla 3306).';
        }
        if ($v['site_name'] === '' || mb_strlen($v['site_name']) > 120) {
            $err[] = 'Site adı 1–120 karakter olmalı.';
        }
        if (!filter_var($v['contact_email'], FILTER_VALIDATE_EMAIL)) {
            $err[] = 'İletişim e-postası geçersiz.';
        }
        if (($pe = Installer::validateAdminPath($v['admin_path'])) !== null) {
            $err[] = e($pe);
        }
        if (!preg_match('/^[a-z0-9._-]{3,60}$/i', $v['admin_user'])) {
            $err[] = 'Yönetici kullanıcı adı 3–60 karakter; harf (Türkçe karakter olmadan), rakam, nokta, tire içerebilir.';
        }
        $pass = (string) ($_POST['admin_pass'] ?? '');
        if (($pe = Auth::validatePassword($pass)) !== null) {
            $err[] = 'Yönetici parolası: ' . e($pe);
        } elseif (!hash_equals($pass, (string) ($_POST['admin_pass2'] ?? ''))) {
            $err[] = 'Yönetici parolaları eşleşmiyor.';
        }
        if ($err) {
            $data['errors'] = $err;
            return;
        }

        // Aynı anda iki kurulum çalışmasın.
        $lockFh = @fopen(STORAGE_PATH . '/cache/kurulum.lock', 'c');
        if (!$lockFh || !flock($lockFh, LOCK_EX | LOCK_NB)) {
            $data['errors'][] = 'Başka bir kurulum işlemi şu anda sürüyor. Bir dakika sonra sayfayı yenileyin.';
            return;
        }
        try {
            $this->runInstall($v, $baseUrl, $pass, $data);
        } finally {
            flock($lockFh, LOCK_UN);
            fclose($lockFh);
        }
    }

    /** @param array<string, mixed> $data */
    private function runInstall(array $v, string $baseUrl, string $adminPass, array &$data): void
    {
        $db = ['host' => $v['db_host'], 'port' => $v['db_port'], 'name' => $v['db_name'], 'user' => $v['db_user'], 'pass' => (string) ($_POST['db_pass'] ?? '')];

        // 3) Bağlantı ve mevcut durum
        try {
            $pdo = Installer::connect($db);
            $tables = Installer::existingTables($pdo);
        } catch (\Throwable $e) {
            $data['errors'][] = $e instanceof \RuntimeException ? $e->getMessage() : 'Veritabanına bağlanılamadı.';
            return;
        }
        $sqlFile = Installer::sqlPath();
        try {
            $statements = Installer::splitSql((string) file_get_contents($sqlFile));
        } catch (\Throwable $e) {
            $data['errors'][] = 'database/database.sql okunamadı: ' . e($e->getMessage());
            return;
        }
        $ours = Installer::createdTables($statements);
        $lower = array_map('strtolower', $tables);
        $installed = in_array('tools', $lower, true);
        $clash = array_values(array_intersect(array_map('strtolower', $ours), $lower));
        $useExisting = !empty($_POST['use_existing']);

        $result = ['mode' => 'new', 'import' => null, 'migrations' => [], 'admin' => 'created'];
        if ($installed && !$useExisting) {
            $data['existing'] = true;
            $data['errors'][] = 'Bu veritabanında site zaten kurulu görünüyor (<code>tools</code> tablosu var). Verilerin üzerine yazılmaz. '
                . 'Mevcut veritabanını kullanmak için aşağıdaki "Mevcut veritabanını kullan" kutusunu işaretleyip tekrar gönderin; '
                . 'yeni kurulum istiyorsanız boş bir veritabanı oluşturun.';
            return;
        }
        if (!$installed && $clash) {
            $data['errors'][] = 'Veritabanında bu uygulamaya ait yarım kalmış tablolar var (' . e(implode(', ', array_slice($clash, 0, 8))) . (count($clash) > 8 ? '…' : '')
                . '). Ya boş bir veritabanı seçin ya da phpMyAdmin\'de bu tabloları silip tekrar deneyin.';
            return;
        }

        // Yetki ön sınaması: eksik yetkiyle içe aktarma yarıda kalmasın / kurulum sonrası güncellemeler başarısız olmasın.
        $missing = Installer::missingPrivileges($pdo);
        if ($missing) {
            $data['errors'][] = 'Veritabanı kullanıcısı <b>' . e($v['db_user']) . '</b> için şu yetkiler eksik: <b>' . e(implode(', ', $missing)) . '</b>. '
                . 'cPanel → "MySQL Veritabanları" → "Geçerli Veritabanları" tablosunda kullanıcı adına tıklayın (ya da "Veritabanına Kullanıcı Ekle" ile yeniden ekleyin), '
                . '"TÜM AYRICALIKLAR" kutusunu işaretleyip "Değişiklik Yap" deyin, sonra tekrar deneyin. Veritabanında değişiklik yapılmadı.';
            return;
        }

        // 4) İçe aktarma (yeni kurulum)
        if (!$installed) {
            try {
                $result['import'] = Installer::import($pdo, $statements);
            } catch (\Throwable $e) {
                Logger::error('Kurulum: içe aktarma başarısız', ['hata' => mb_substr($e->getMessage(), 0, 300)]);
                $data['errors'][] = $e->getMessage();
                return;
            }
        } else {
            $result['mode'] = 'existing';
        }
        unset($pdo);

        // 5) Uygulama yapılandırması (bellekte) → migration, yönetici, ayarlar
        $host = (string) parse_url($baseUrl, PHP_URL_HOST);
        $config = [
            'env' => 'production',
            'base_url' => $baseUrl,
            'allowed_hosts' => [$host],
            'trust_proxy' => $v['trust_proxy'],
            // Boş liste = Cloudflare'in resmî IP aralıkları (Request::CLOUDFLARE_PROXIES): başlıklar yalnız Cloudflare'den gelen bağlantıda okunur.
            'trusted_proxies' => [],
            'app_key' => bin2hex(random_bytes(32)),
            'install_key' => bin2hex(random_bytes(16)),
            'admin_path' => $v['admin_path'],
            'db' => $db,
        ];
        $sample = (array) (include APP_PATH . '/config/config.sample.php');
        Config::useForInstall(array_replace_recursive($sample, $config, ['allowed_hosts' => [$host]]));
        try {
            $mig = Migrator::run();
            $result['migrations'] = $mig['applied'];
            if ($mig['error'] !== null) {
                $data['errors'][] = 'Veritabanı güncellemesi ' . e($mig['error']) . ' uygulanamadı. Kurulum tamamlandıktan sonra Yönetim → Kod ile eşitle → "Veritabanını güncelle" ile tekrar deneyin.';
            }
            $dbi = Database::instance();
            $exists = $dbi->value('SELECT id FROM admins WHERE username = ?', [$v['admin_user']]);
            if ($exists) {
                $result['admin'] = 'kept';
            } else {
                $id = $dbi->insert('admins', [
                    'username' => $v['admin_user'], 'name' => $v['admin_user'], 'email' => $v['contact_email'],
                    'password_hash' => password_hash($adminPass, PASSWORD_DEFAULT), 'role' => 'admin',
                    'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now(),
                ]);
                \App\Core\Audit::log('kurulum', 'Web kurulum sihirbazı: yönetici oluşturuldu', $id);
            }
            Settings::set('installed', '1');
            if ($result['mode'] === 'new') {
                Settings::set('site_name', $v['site_name']);
                Settings::set('contact_email', $v['contact_email']);
                Settings::set('site_indexing', '1');
            }
        } catch (\Throwable $e) {
            Logger::error('Kurulum: yapılandırma adımı başarısız', ['hata' => mb_substr($e->getMessage(), 0, 300)]);
            $data['errors'][] = 'Veritabanı içe aktarıldı ancak yönetici/ayar kaydı yapılamadı. Sayfayı yenileyip "Mevcut veritabanını kullan" seçeneğiyle tekrar deneyin.';
            return;
        }
        Cache::clear();

        // 6) config.php (en son: varlığı "kuruldu" demektir)
        $content = Installer::renderConfig($config);
        $written = Installer::writeConfig($content);
        if ($written) {
            Installer::consumeLock();
        }
        $data['done'] = $result + [
            'written' => $written,
            'config' => $written ? '' : $content,
            'site' => $baseUrl,
            'admin_url' => $baseUrl . '/' . $v['admin_path'] . '/giris',
            'admin_user' => $v['admin_user'],
            'cron' => Installer::cronCommand(),
            'http' => !str_starts_with($baseUrl, 'https://'),
        ];
    }

    /** @return array<string, mixed> */
    private function defaults(): array
    {
        $https = Request::isHttps();
        $host = strtolower((string) preg_replace('/[^a-z0-9.\-:\[\]]/i', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
        $local = (bool) preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/', $host);
        return [
            'db_host' => 'localhost', 'db_port' => 3306, 'db_name' => '', 'db_user' => '',
            'base_url' => ($https || !$local ? 'https' : 'http') . '://' . $host . Request::basePath(),
            'trust_proxy' => false, 'site_name' => 'Site Adı', 'contact_email' => '',
            'admin_user' => '', 'admin_path' => 'yonetim', 'install_key' => '', 'db_pass' => '',
        ];
    }

    /** @return array<string, mixed> Formdan gelen değerler (yönetici parolaları hariç; yeniden gösterilmez). */
    private function input(): array
    {
        $s = static fn (string $k, int $max = 190): string => mb_substr(trim(is_string($_POST[$k] ?? null) ? $_POST[$k] : ''), 0, $max);
        $hostIn = $s('db_host') ?: 'localhost';
        $port = (int) ($s('db_port') ?: 3306);
        if (preg_match('/^(.+):(\d{1,5})$/', $hostIn, $m)) {
            [$hostIn, $port] = [$m[1], (int) $m[2]];
        }
        return [
            'db_host' => $hostIn, 'db_port' => $port, 'db_name' => $s('db_name', 64), 'db_user' => $s('db_user', 80),
            'db_pass' => is_string($_POST['db_pass'] ?? null) ? $_POST['db_pass'] : '',
            'base_url' => $s('base_url', 300), 'trust_proxy' => !empty($_POST['trust_proxy']),
            'site_name' => $s('site_name', 120), 'contact_email' => $s('contact_email'),
            'admin_user' => $s('admin_user', 60), 'admin_path' => strtolower($s('admin_path', 40)),
            'install_key' => $s('install_key', 40),
        ];
    }

    private function headers(string $type, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: ' . $type . '; charset=UTF-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; "
            . "connect-src 'self'; font-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    }

    /** @param array<string, mixed> $data */
    private function render(array $data, int $status): void
    {
        $this->headers('text/html', $status);
        extract($data, EXTR_SKIP);
        include APP_PATH . '/views/kurulum/sihirbaz.php';
    }
}
