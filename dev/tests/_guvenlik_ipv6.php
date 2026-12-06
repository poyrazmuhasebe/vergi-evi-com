<?php
declare(strict_types=1);

/**
 * Güvenlik denetimi O1 regresyonu (docs/denetim/guvenlik-1a-uygulama.md): IP tabanlı tüm hız sınırı / kilit anahtarları IPv6'da /64
 * önekine indirilir (RateLimit::istemci). Aynı /64'ten iki farklı adres AYNI sayacı doldurmalı, başka /64 etkilenmemeli:
 *  - yönetici girişi (HTTP; login_attempts.ip_anahtar, migration 0078; ip sütunu ham adresi korur),
 *  - e-Arşiv GİB girişi (HTTP, deneme kipi + hatalı şifre → LIMIT-IP; kod anahtarları HMAC'li, günlük kod sınırı D4, site geneli 30/dk),
 *  - parola yenileme (HesapKurtarma::requestReset IP sınırı),
 *  - hata bildirimi (HTTP POST /hata-bildir),
 *  - kurum talebi (KurumTalep::ipHash + sinirIcinde),
 *  - kurulum anahtarı denemeleri (kaynak denetimi).
 * dev/test-araclar.php yükler ($eq). Yalnız MySQL/MariaDB test veritabanında.
 */

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\HesapKurtarma;
use App\Core\KurumTalep;
use App\Core\RateLimit;
use App\Tools\Earsiv\Controller as EarsivController;

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}

$db = Database::instance();
$root = dirname(__DIR__, 2);
$admin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$pid = getmypid();
$g6Parola = 'Ipv6-Test-Parola-123';
$g6Ad = 'g6_adm' . $pid;
$g6Id = $db->insert('admins', ['username' => $g6Ad, 'name' => 'IPv6 testi', 'email' => '', 'password_hash' => password_hash($g6Parola, PASSWORD_DEFAULT),
    'role' => 'admin', 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
$g6Isaret = 'g6-ipv6-test-' . $pid;

$sdir = sys_get_temp_dir() . '/guv-ipv6-' . $pid;
@mkdir($sdir, 0700);
$script = $sdir . '/istek.php';
file_put_contents($script, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = $o["ip"]; $_SERVER["HTTP_USER_AGENT"] = "ipv6-testi";
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
session_save_path(' . var_export($sdir, true) . '); session_name("MA_OTURUM");
session_start();
$_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["m"] === "POST") { $_POST["_csrf"] = $_SESSION["_csrf"]; }
register_shutdown_function(static function (): void {
    $d = ["giris" => !empty($_SESSION["admin_id"]), "flash" => $_SESSION["_flash"] ?? []];
    echo "\n@@DURUM:" . json_encode($d, JSON_UNESCAPED_UNICODE) . "\n@@KOD:" . (int) http_response_code();
});
require ' . var_export($root . '/index.php', true) . ';
');
/** @return array{0:int,1:string,2:array{giris:bool,flash:array}} [kod, gövde, oturum durumu] — her istek yeni oturumla */
$istek = static function (string $m, string $u, array $p, string $ip) use ($script): array {
    $j = $script . '.' . bin2hex(random_bytes(4)) . '.json';
    file_put_contents($j, json_encode(['m' => $m, 'u' => $u, 'p' => $p, 'ip' => $ip]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    preg_match('/@@DURUM:(.*)\n@@KOD:(\d+)\s*$/', $out, $mm);
    $body = $mm ? substr($out, 0, (int) strrpos($out, "\n@@DURUM:")) : $out;
    return [(int) ($mm[2] ?? 0), $body, (array) json_decode((string) ($mm[1] ?? '{}'), true) + ['giris' => null, 'flash' => []]];
};

try {
    // ---------- RateLimit::istemci ----------
    $eq('O1 istemci: aynı /64 aynı anahtar, farklı /64 farklı, IPv4 aynen, yazım biçiminden bağımsız', [
        RateLimit::istemci('2001:db8:1:2::1') === RateLimit::istemci('2001:db8:1:2:ffff:ffff:ffff:ffff'),
        RateLimit::istemci('2001:db8:1:2::1') === RateLimit::istemci('2001:db8:1:3::1'),
        RateLimit::istemci('2001:0DB8:0001:0002:0000:0000:0000:0001') === RateLimit::istemci('2001:db8:1:2::1'),
        RateLimit::istemci('198.51.100.7'), RateLimit::istemci('2001:db8:1:2::1'), strlen(RateLimit::istemci('2001:db8:1:2::1')) <= 45,
    ], [true, false, true, '198.51.100.7', '20010db800010002::/64', true]);

    // ---------- Yönetici girişi (HTTP): IP kilidi /64 üzerinden ----------
    $g6Ip = static fn (int $n): string => '2001:db8:4a:10::' . dechex($n);
    for ($i = 1; $i <= 5; $i++) {
        $istek('POST', $admin . '/giris', ['username' => 'g6_yok' . $i . '_' . $pid, 'password' => 'yanlis-parola'], $g6Ip($i));
    }
    [$k, , $du] = $istek('POST', $admin . '/giris', ['username' => $g6Ad, 'password' => $g6Parola], '2001:db8:4a:10:abcd::99');
    [$k2, , $du2] = $istek('POST', $admin . '/giris', ['username' => $g6Ad, 'password' => $g6Parola], '2001:db8:4a:11::1');
    $eq('O1 giriş: aynı /64\'ten 5 farklı adresle hatalı deneme → 6. adres doğru parolayla da kilitli; başka /64 girer', [
        $k, $du['giris'], str_contains((string) ($du['flash']['login_error'] ?? ''), 'Çok fazla hatalı deneme'), $k2, $du2['giris'],
        Auth::isLocked('baska' . $pid, '2001:db8:4a:10:ffff::1'), Auth::isLocked('baska' . $pid, '2001:db8:4a:12::1'),
    ], [302, false, true, 302, true, true, false]);
    $g6Satir = $db->fetch('SELECT ip, ip_anahtar FROM login_attempts WHERE username = ? ORDER BY id DESC LIMIT 1', ['g6_yok3_' . $pid]);
    $eq('O1 giriş: login_attempts ham IP\'yi korur (kayıt), kilit anahtarı /64 önek', [$g6Satir['ip'] ?? null, $g6Satir['ip_anahtar'] ?? null],
        ['2001:db8:4a:10::3', RateLimit::istemci('2001:db8:4a:10::3')]);
    Auth::recordAttempt('g6_v4_' . $pid, '198.51.100.201', false);
    $eq('O1 giriş: IPv4\'te anahtar adresin kendisi (geriye uyumlu)', $db->fetch('SELECT ip, ip_anahtar FROM login_attempts WHERE username = ?', ['g6_v4_' . $pid]),
        ['ip' => '198.51.100.201', 'ip_anahtar' => '198.51.100.201']);
    // Migration 0078: eski satırlar (ip_anahtar boş) doldurulur; tekrar çalıştırmak zararsız
    $db->insert('login_attempts', ['username' => 'g6_eski_' . $pid, 'ip' => '2001:db8:4a:20::5', 'success' => 0, 'created_at' => Database::now()]);
    $db->insert('login_attempts', ['username' => 'g6_eski_' . $pid, 'ip' => '203.0.113.77', 'success' => 0, 'created_at' => Database::now()]);
    $g6Mig = require $root . '/database/migrations/0078_giris_ip_anahtari.php';
    ($g6Mig['up'])($db);
    ($g6Mig['up'])($db);
    $eq('O1 migration 0078: eski satırlar dolar (IPv6 → /64, IPv4 aynen), idempotent', array_column($db->fetchAll('SELECT ip_anahtar FROM login_attempts WHERE username = ? ORDER BY id', ['g6_eski_' . $pid]), 'ip_anahtar'),
        [RateLimit::istemci('2001:db8:4a:20::5'), '203.0.113.77']);

    // ---------- e-Arşiv GİB girişi (HTTP, deneme kipi; hatalı şifre GİB reddi gibi sayılır) ----------
    $g6Slug = (string) $db->value("SELECT slug FROM tools WHERE module = 'earsiv' LIMIT 1");
    if ($g6Slug !== '') {
        $gib = static fn (string $ip): array => $istek('POST', '/araclar/' . $g6Slug . '/giris', ['mod' => 'deneme', 'kullanici_kodu' => 'deneme', 'sifre' => 'hatali'], $ip);
        $refler = [];
        for ($i = 1; $i <= EarsivController::LIMIT_IP; $i++) {
            $refler[] = (string) ($gib('2001:db8:4b:20::' . dechex($i))[2]['flash']['earsiv_msg']['ref'] ?? '');
        }
        $ref11 = (string) ($gib('2001:db8:4b:20:1:2:3:4')[2]['flash']['earsiv_msg']['ref'] ?? '');
        $refBaska = (string) ($gib('2001:db8:4b:21::1')[2]['flash']['earsiv_msg']['ref'] ?? '');
        $eq('O1 GİB: aynı /64\'ten 10 farklı adresle hatalı giriş → 11. adres LIMIT-IP; başka /64 sınırda değil', [
            count(array_filter($refler, static fn ($r) => $r !== '' && $r !== 'LIMIT-IP')), $ref11, $refBaska !== '' && $refBaska !== 'LIMIT-IP',
        ], [EarsivController::LIMIT_IP, 'LIMIT-IP', true]);
    } else {
        echo "UYARI: _guvenlik_ipv6.php GİB HTTP testi atlandı (earsiv aracı yok)\n";
    }
    [$kIp, $kKod, $kGun] = EarsivController::limitKeys('2001:db8:4b:30::1', '1234567890');
    [$kIp2, $kKod2, $kGun2] = EarsivController::limitKeys('2001:db8:4b:30::ffff', '1234567890');
    $eq('O1/D4 GİB anahtarları: IP /64, kod HMAC\'li (düz kod yok), günlük ve 15 dk anahtarı ayrı, kod başına ortak', [
        $kIp === $kIp2, $kKod === $kKod2, $kGun === $kGun2, $kKod !== $kGun, str_contains($kKod . $kGun . $kIp, '1234567890'),
        EarsivController::limitKeys('2001:db8:4b:30::1', '1234567891')[1] === $kKod,
    ], [true, true, true, true, false, false]);
    $gibKod = (string) file_get_contents($root . '/app/tools/earsiv/Controller.php');
    $eq('D4/O1 GİB: günlük kod sınırı 10 (24 saat) denetlenir ve başarısızlıkta sayılır; site geneli 30/dk', [
        EarsivController::LIMIT_CODE_DAY, EarsivController::LIMIT_ALL, EarsivController::LIMIT_CODE, EarsivController::LIMIT_IP,
        str_contains($gibKod, "RateLimit::allowed(\$codeDayKey, self::LIMIT_CODE_DAY, 86400)"), str_contains($gibKod, "RateLimit::hit(\$codeDayKey, self::LIMIT_CODE_DAY, 86400)"),
        str_contains($gibKod, "'LIMIT-KULLANICI-GUN'"), str_contains($gibKod, "RateLimit::hit('gib-genel', self::LIMIT_ALL, 60)"),
        str_contains($gibKod, 'self::limitKeys($req->ip(), $code)'), substr_count($gibKod, "'gib-ip:' . \$req->ip()"),
    ], [10, 30, 5, 10, true, true, true, true, true, 0]);
    // D4 davranışı: 15 dk'lık pencere temizlense de (ör. 15 dk sonra) günlük sayaç dolu kalır
    for ($i = 0; $i < EarsivController::LIMIT_CODE_DAY; $i++) {
        RateLimit::hit($kGun, EarsivController::LIMIT_CODE_DAY, 86400);
    }
    $eq('D4 GİB: 10 başarısız denemeden sonra kod günlük sınırda; başka kod etkilenmez', [RateLimit::allowed($kGun, EarsivController::LIMIT_CODE_DAY, 86400),
        RateLimit::allowed($kKod, EarsivController::LIMIT_CODE, 900), RateLimit::allowed(EarsivController::limitKeys('2001:db8:4b:30::1', '1234567891')[2], EarsivController::LIMIT_CODE_DAY, 86400)],
        [false, true, true]);
    $rlDosyalar = implode('', array_map('file_get_contents', glob(STORAGE_PATH . Config::testCacheDir() . '/rl_*.json') ?: []));
    $eq('D4 GİB: kullanıcı kodu hiçbir sayaç dosyasında / adında düz yazılmaz', [str_contains($rlDosyalar, '1234567890'),
        (bool) array_filter(glob(STORAGE_PATH . Config::testCacheDir() . '/rl_*') ?: [], static fn ($f) => str_contains($f, '1234567890'))], [false, false]);

    // ---------- Parola yenileme: IP sınırı /64 ----------
    $pr = [];
    for ($i = 1; $i <= HesapKurtarma::RL_IP; $i++) {
        $pr[] = HesapKurtarma::requestReset('g6_pr' . $i . '_' . $pid, '2001:db8:4c:40::' . dechex($i))['durum'];
    }
    $pr[] = HesapKurtarma::requestReset('g6_pr6_' . $pid, '2001:db8:4c:40:9::9')['durum'];
    $pr[] = HesapKurtarma::requestReset('g6_pr7_' . $pid, '2001:db8:4c:41::1')['durum'];
    $eq('O1 parola yenileme: aynı /64\'ten 5 adres → 6. adres "limit"; başka /64 "ok"', $pr, ['ok', 'ok', 'ok', 'ok', 'ok', 'limit', 'ok']);

    // ---------- Hata bildirimi (HTTP): 5/saat /64 başına ----------
    $hb = [];
    for ($i = 1; $i <= 6; $i++) {
        [, $o] = $istek('POST', '/hata-bildir', ['sayfa' => '/', 'aciklama' => $g6Isaret . ' açıklama ' . $i, 'eposta' => ''], '2001:db8:4d:50::' . dechex($i));
        $hb[] = str_contains($o, 'çok fazla bildirim') ? 'sinir' : (str_contains($o, 'Bildiriminiz alındı') ? 'ok' : 'diger');
    }
    [, $o] = $istek('POST', '/hata-bildir', ['sayfa' => '/', 'aciklama' => $g6Isaret . ' başka ağ', 'eposta' => ''], '2001:db8:4d:51::1');
    $hb[] = str_contains($o, 'Bildiriminiz alındı') ? 'ok' : 'diger';
    $eq('O1 hata bildirimi: aynı /64\'ten 6. bildirim reddedilir, kayıt 5; başka /64 kabul', [$hb,
        (int) $db->value('SELECT COUNT(*) FROM hata_bildirimleri WHERE aciklama LIKE ?', [$g6Isaret . '%'])],
        [['ok', 'ok', 'ok', 'ok', 'ok', 'sinir', 'ok'], 6]);

    // ---------- Kurum talebi: ip_hash /64 ----------
    $eq('O1 kurum talebi: ip_hash aynı /64 için aynı, başka /64 farklı, IPv4\'te eski formülle aynı', [
        KurumTalep::ipHash('2001:db8:4e:60::1') === KurumTalep::ipHash('2001:db8:4e:60:dead:beef::2'),
        KurumTalep::ipHash('2001:db8:4e:60::1') === KurumTalep::ipHash('2001:db8:4e:61::1'),
        KurumTalep::ipHash('198.51.100.9') === hash_hmac('sha256', 'kurum-talep|198.51.100.9', (string) Config::get('app_key', 'x')),
    ], [true, false, true]);
    $ktD = ['tur' => 'yeni_numara', 'kurum_id' => null, 'numara_id' => null, 'kurum_adi' => $g6Isaret, 'il' => '', 'ilce' => '', 'birim' => '', 'telefon' => '',
        'dahili' => '', 'aciklama' => '', 'kaynak' => '', 'eposta' => ''];
    $ktSonuc = [];
    for ($i = 1; $i <= KurumTalep::SAATLIK; $i++) {
        $h = KurumTalep::ipHash('2001:db8:4e:60::' . dechex($i));
        $ktSonuc[] = KurumTalep::sinirIcinde($db, $h);
        KurumTalep::kaydet($db, $ktD, $h);
    }
    $ktSonuc[] = KurumTalep::sinirIcinde($db, KurumTalep::ipHash('2001:db8:4e:60:1::77'));
    $ktSonuc[] = KurumTalep::sinirIcinde($db, KurumTalep::ipHash('2001:db8:4e:62::1'));
    $eq('O1 kurum talebi: aynı /64\'ten 5 talep → 6. adres sınırda; başka /64 serbest', $ktSonuc, [true, true, true, true, true, false, true]);

    // ---------- Kurulum anahtarı denemeleri (kaynak denetimi) ----------
    $kurKod = (string) file_get_contents($root . '/app/controllers/KurulumController.php');
    $insKod = (string) file_get_contents($root . '/app/controllers/InstallController.php');
    $hbKod = (string) file_get_contents($root . '/app/controllers/HataBildirController.php');
    $eq('O1 kurulum/install/hata bildirimi anahtarları RateLimit::istemci ile', [
        str_contains($kurKod, '$ipKey = RateLimit::istemci($ip)'), substr_count($kurKod, "'kurulum:' . \$ip,"), substr_count($kurKod, "'kurulum:' . \$ipKey"),
        str_contains($insKod, "'install:' . RateLimit::istemci(\$req->ip())"), str_contains($hbKod, "'hata-bildir:' . RateLimit::istemci(\$req->ip())"),
    ], [true, 0, 2, true, true]);
} finally {
    foreach (glob($sdir . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($sdir);
    $db->query("DELETE FROM login_attempts WHERE username LIKE ? OR username = ? OR ip LIKE '2001:db8:4a:%'", ['g6\\_%' . $pid, $g6Ad]);
    $db->query('DELETE FROM admin_sessions WHERE admin_id = ?', [$g6Id]);
    $db->query('DELETE FROM admins WHERE id = ?', [$g6Id]);
    $db->query('DELETE FROM hata_bildirimleri WHERE aciklama LIKE ?', [$g6Isaret . '%']);
    $db->query('DELETE FROM ' . KurumTalep::TABLO . ' WHERE kurum_adi = ?', [$g6Isaret]);
}
