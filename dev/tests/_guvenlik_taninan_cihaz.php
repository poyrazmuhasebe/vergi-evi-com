<?php
declare(strict_types=1);

/**
 * Tanınan cihaz çerezi ve yönetici giriş kilidi:
 *  - 20 farklı IP'den hatalı deneme kullanıcı adını kilitler; çerezsiz temiz adres giremez, daha önce giriş yapmış tarayıcı
 *    (geçerli tanınan cihaz çereziyle) doğru parolayla girer;
 *  - sahte imzalı, bozuk, süresi geçmiş, başka hesaba ait ya da parola değişmeden önce verilmiş çerez muaf değildir;
 *  - IP kilidi tanınan cihaz için de sürer;
 *  - çerez nitelikleri: HttpOnly, Secure, SameSite=Strict, yönetim yolu.
 * HTTP istekleri ayrı süreçte index.php üzerinden koşar; oturumlar bellekte tutulur (diske oturum dosyası yazılmaz).
 * dev/test-araclar.php yükler ($eq). Yalnız MySQL/MariaDB test veritabanında.
 */

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Session;
use App\Core\TaninanCihaz;

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}

$tcDb = Database::instance();
$tcKok = dirname(__DIR__, 2);
$tcPanel = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$tcPid = getmypid();
$tcParola = 'Taninan-Cihaz-Parola-123';
$tcAd = 'tc_adm' . $tcPid;
$tcId = $tcDb->insert('admins', ['username' => $tcAd, 'name' => 'Tanınan cihaz testi', 'email' => '', 'password_hash' => password_hash($tcParola, PASSWORD_DEFAULT),
    'role' => 'admin', 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
$tcBaska = $tcDb->insert('admins', ['username' => $tcAd . 'b', 'name' => 'Tanınan cihaz testi 2', 'email' => '', 'password_hash' => password_hash($tcParola, PASSWORD_DEFAULT),
    'role' => 'admin', 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);

$tcDir = sys_get_temp_dir() . '/taninan-cihaz-' . $tcPid;
@mkdir($tcDir, 0700);
$tcBetik = $tcDir . '/istek.php';
file_put_contents($tcBetik, '<?php
final class BellekOturum implements SessionHandlerInterface, SessionIdInterface {
    private static array $v = [];
    public function open(string $p, string $n): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false { return self::$v[$id] ?? ""; }
    public function write(string $id, string $d): bool { self::$v[$id] = $d; return true; }
    public function destroy(string $id): bool { unset(self::$v[$id]); return true; }
    public function gc(int $m): int|false { return 0; }
    public function create_sid(): string { return bin2hex(random_bytes(24)); }
}
session_set_save_handler(new BellekOturum(), true);
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = $o["ip"]; $_SERVER["HTTP_USER_AGENT"] = "taninan-cihaz-testi";
$_POST = $o["p"];
foreach ($o["c"] as $k => $v) { $_COOKIE[$k] = $v; }
session_name("MA_OTURUM");
session_start();
$_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
$_POST["_csrf"] = $_SESSION["_csrf"];
register_shutdown_function(static function (): void {
    $d = ["giris" => !empty($_SESSION["admin_id"]), "flash" => $_SESSION["_flash"] ?? [], "cerez" => $_COOKIE["VE_TC"] ?? ""];
    echo "\n@@DURUM:" . json_encode($d, JSON_UNESCAPED_UNICODE) . "\n@@KOD:" . (int) http_response_code();
});
require ' . var_export($tcKok . '/index.php', true) . ';
');
/** @return array{giris: ?bool, flash: array, cerez: string} */
$tcGiris = static function (string $ip, string $parola, array $cerez = []) use ($tcBetik, $tcPanel, $tcAd): array {
    $j = $tcBetik . '.' . bin2hex(random_bytes(4)) . '.json';
    file_put_contents($j, json_encode(['m' => 'POST', 'u' => $tcPanel . '/giris', 'p' => ['username' => $tcAd, 'password' => $parola], 'ip' => $ip, 'c' => $cerez]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($tcBetik) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    preg_match('/@@DURUM:(.*)\n@@KOD:(\d+)\s*$/', $out, $mm);
    return (array) json_decode((string) ($mm[1] ?? '{}'), true) + ['giris' => null, 'flash' => [], 'cerez' => '', 'ham' => $mm ? '' : mb_substr($out, 0, 400)];
};
$tcKilitMesaji = static fn (array $r): bool => str_contains((string) ($r['flash']['login_error'] ?? ''), 'Çok fazla hatalı deneme');
$tcCerezKoy = static function (?string $d): void {
    if ($d === null) {
        unset($_COOKIE[TaninanCihaz::CEREZ]);
    } else {
        $_COOKIE[TaninanCihaz::CEREZ] = $d;
    }
};

try {
    // 1) Temiz adresten doğru parolayla giriş: tanınan cihaz çerezi verilir
    $r1 = $tcGiris('203.0.113.10', $tcParola);
    $tcCerez = (string) $r1['cerez'];
    $eq('tanınan cihaz: başarılı girişte çerez verilir', [$r1['giris'], TaninanCihaz::coz($tcCerez)[0] ?? null, $r1['ham'] ?? ''], [true, $tcId, '']);

    // 2) 20 farklı IP'den hatalı deneme → kullanıcı adı kilidi
    for ($i = 1; $i <= 20; $i++) {
        Auth::recordAttempt($tcAd, '198.51.100.' . $i, false);
    }
    $tcCerezKoy(null);
    $eq('tanınan cihaz: 20 farklı IP sonrası çerezsiz temiz adres kilitli', Auth::isLocked($tcAd, '203.0.113.20'), true);
    $r2 = $tcGiris('203.0.113.21', $tcParola);
    $eq('tanınan cihaz: tanınmayan tarayıcı doğru parolayla da giremez', [$r2['giris'], $tcKilitMesaji($r2)], [false, true]);
    $r3 = $tcGiris('203.0.113.22', $tcParola, [TaninanCihaz::CEREZ => $tcCerez]);
    $eq('tanınan cihaz: geçerli çerezli tarayıcı girer', [$r3['giris'], $tcKilitMesaji($r3)], [true, false]);
    $r3b = $tcGiris('203.0.113.23', 'yanlis-parola-1', [TaninanCihaz::CEREZ => $tcCerez]);
    $eq('tanınan cihaz: çerez parolanın yerini tutmaz', [$r3b['giris'], str_contains((string) ($r3b['flash']['login_error'] ?? ''), 'hatalı')], [false, true]);

    // 3) Sahte / bozuk / başka hesap / süresi geçmiş çerez muaf değildir
    $tcHash = (string) $tcDb->value('SELECT password_hash FROM admins WHERE id = ?', [$tcId]);
    $p = explode('.', $tcCerez);
    $p[4] = str_repeat('0', 64);
    $tcSahteImza = implode('.', $p);
    $p = explode('.', $tcCerez);
    $p[2] = (string) ((int) $p[2] + 3600); // süreyi uzatmaya çalışmak imzayı bozar
    $tcUzatilmis = implode('.', $p);
    $tcBaskaHesap = TaninanCihaz::deger($tcBaska, (string) $tcDb->value('SELECT password_hash FROM admins WHERE id = ?', [$tcBaska]));
    $tcSuresi = TaninanCihaz::deger($tcId, $tcHash, time() - (TaninanCihaz::GECERLILIK_GUN + 1) * 86400);
    $tcYanlisAnahtar = 'v1.' . $tcId . '.' . (time() + 86400) . '.' . TaninanCihaz::iz($tcId, $tcHash) . '.'
        . hash_hmac('sha256', 'v1|' . $tcId . '|' . (time() + 86400) . '|' . TaninanCihaz::iz($tcId, $tcHash), 'tahmin-edilen-anahtar');
    $tcSonuc = [];
    foreach (['sahte imza' => $tcSahteImza, 'uzatılmış süre' => $tcUzatilmis, 'başka hesap' => $tcBaskaHesap, 'süresi geçmiş' => $tcSuresi,
        'yanlış anahtar' => $tcYanlisAnahtar, 'bozuk' => 'v1.' . $tcId . '.abc', 'boş' => '', 'satır sonlu' => 'v1.' . $tcId . "\n"] as $ad => $deger) {
        $tcCerezKoy($deger);
        $tcSonuc[$ad] = Auth::isLocked($tcAd, '203.0.113.30');
    }
    $eq('tanınan cihaz: sahte/bozuk çerezler muaf değil', $tcSonuc, array_fill_keys(array_keys($tcSonuc), true));
    $r4 = $tcGiris('203.0.113.31', $tcParola, [TaninanCihaz::CEREZ => $tcSahteImza]);
    $eq('tanınan cihaz: sahte imzalı çerezle HTTP girişi kilitli', [$r4['giris'], $tcKilitMesaji($r4)], [false, true]);
    $tcCerezKoy($tcCerez);
    $eq('tanınan cihaz: çerez başka kullanıcı adının kilidini açmaz', [Auth::isLocked($tcAd, '203.0.113.32'), TaninanCihaz::gecerli($tcAd . 'b')], [false, false]);

    // 4) IP kilidi tanınan cihaz için de sürer
    for ($i = 0; $i < 5; $i++) {
        Auth::recordAttempt($tcAd, '203.0.113.40', false);
    }
    $eq('tanınan cihaz: IP kilidi sürer', [Auth::isLocked($tcAd, '203.0.113.40'), Auth::isLocked($tcAd, '203.0.113.41')], [true, false]);
    $r5 = $tcGiris('203.0.113.40', $tcParola, [TaninanCihaz::CEREZ => $tcCerez]);
    $eq('tanınan cihaz: kilitli IP\'den çerezle de giriş yok', [$r5['giris'], $tcKilitMesaji($r5)], [false, true]);

    // 5) Parola değişince eski çerez geçersiz; pasif hesap muaf değil
    $tcDb->update('admins', ['password_hash' => password_hash('Yeni-Parola-456x', PASSWORD_DEFAULT)], 'id = :id', ['id' => $tcId]);
    $eq('tanınan cihaz: parola değişince eski çerez muaf değil', [TaninanCihaz::gecerli($tcAd, $tcCerez), Auth::isLocked($tcAd, '203.0.113.50')], [false, true]);
    $tcYeniHash = (string) $tcDb->value('SELECT password_hash FROM admins WHERE id = ?', [$tcId]);
    $tcCerezKoy(TaninanCihaz::deger($tcId, $tcYeniHash));
    $tcDb->update('admins', ['is_active' => 0], 'id = :id', ['id' => $tcId]);
    $eq('tanınan cihaz: pasif hesapta çerez muaf değil', TaninanCihaz::gecerli($tcAd), false);
    $tcDb->update('admins', ['is_active' => 1], 'id = :id', ['id' => $tcId]);

    // 6) koy(): veritabanındaki güncel parola özetiyle; nitelikler
    $tcCerezKoy(null);
    TaninanCihaz::koy($tcId);
    $tcSec = TaninanCihaz::cerezSecenekleri(1000);
    $eq('tanınan cihaz: koy güncel özetle geçerli çerez yazar', TaninanCihaz::gecerli($tcAd), true);
    $eq('tanınan cihaz: çerez nitelikleri', [$tcSec['secure'], $tcSec['httponly'], $tcSec['samesite'], $tcSec['path'], $tcSec['expires']],
        [true, true, 'Strict', Session::adminCookiePath(), 1000 + TaninanCihaz::GECERLILIK_GUN * 86400]);
    $eq('tanınan cihaz: girişte çerez konur, çıkışta silinmez', [
        str_contains((string) file_get_contents($tcKok . '/app/core/Auth.php'), 'TaninanCihaz::koy((int) $row[\'id\']);'),
        str_contains((string) file_get_contents($tcKok . '/app/core/Auth.php'), 'TaninanCihaz::sil'),
    ], [true, false]);
} finally {
    $tcCerezKoy(null);
    @unlink($tcBetik);
    @rmdir($tcDir);
    $tcDb->query('DELETE FROM login_attempts WHERE username IN (?, ?)', [$tcAd, $tcAd . 'b']);
    $tcDb->query('DELETE FROM admin_sessions WHERE admin_id IN (?, ?)', [$tcId, $tcBaska]);
    $tcDb->query('DELETE FROM audit_log WHERE admin_id IN (?, ?)', [$tcId, $tcBaska]);
    $tcDb->query('DELETE FROM admins WHERE id IN (?, ?)', [$tcId, $tcBaska]);
}
