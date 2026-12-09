<?php
declare(strict_types=1);

/**
 * Panel güvenliği ve roller testi (App\Core\Totp, QrKod, Yetki, Auth; Yönetim → Profilim / İşlem kaydı / Yöneticiler).
 *  - TOTP: RFC 6238 Ek B test vektörleri (SHA1/SHA256/SHA512, 8 hane), RFC 4648 Base32, ±1 adım penceresi, tekrar oynatma,
 *    sırrın şifrelenmesi (bozulmuş veri → null), kurtarma kodlarının tek kullanımı.
 *  - QR: sürüm seçimi ve matris boyutu (ayrıca geliştirmede zxing-cpp ile çözülerek doğrulandı).
 *  - Rol → izin eşlemesi, eski 'editor' → 'icerik', yol → izin, menü gizleme, parola politikası (en az 12).
 *  - Alt süreçte index.php (dev/tests/yonetim.php kalıbı): rollere göre 200 / 302 (yetkisiz) / AJAX 403, menüde gizlenen
 *    bağlantılar, 2FA'lı giriş akışı (parola → kod; hatalı kod sayımı; aynı kodun tekrarı; kurtarma koduyla giriş; 5 hatada
 *    baştan giriş), diğer oturumları kapatma, işlem kaydı süzgeci ve sayfalama.
 * Yalnız MySQL/MariaDB test veritabanında.
 */

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\QrKod;
use App\Core\Totp;
use App\Core\Yetki;

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}

$db = Database::instance();
$root = dirname(__DIR__, 2);

// ---------- 1) TOTP (RFC 6238 Ek B) ----------
$anah = ['sha1' => '12345678901234567890', 'sha256' => '12345678901234567890123456789012',
    'sha512' => '1234567890123456789012345678901234567890123456789012345678901234'];
$vektor = [
    59 => ['94287082', '46119246', '90693936'],
    1111111109 => ['07081804', '68084774', '25091201'],
    1111111111 => ['14050471', '67062674', '99943326'],
    1234567890 => ['89005924', '91819424', '93441116'],
    2000000000 => ['69279037', '90698825', '38618901'],
    20000000000 => ['65353130', '77737706', '47863826'],
];
foreach ($vektor as $t => $kodlar) {
    $gelen = [];
    foreach (array_keys($anah) as $algo) {
        $gelen[] = Totp::hotp($anah[$algo], intdiv($t, 30), 8, $algo);
    }
    $eq('totp RFC 6238 t=' . $t, $gelen, $kodlar);
}
$eq('base32 RFC 4648', [Totp::base32Encode('foobar'), Totp::base32Decode('MZXW6YTBOI'), Totp::base32Decode('mzxw 6ytb-oi'), Totp::base32Decode('1!')], ['MZXW6YTBOI', 'foobar', 'foobar', null]);
$sir = Totp::newSecret();
$eq('totp sır 32 karakter Base32 (160 bit)', [strlen($sir), strlen((string) Totp::base32Decode($sir))], [32, 20]);
$t0 = 1_800_000_000;
$kod = Totp::code($sir, $t0);
$eq('totp 6 hane', (bool) preg_match('/^\d{6}$/', $kod), true);
$eq('totp doğrulama: aynı adım, ±1 adım kabul, ±2 red', [
    Totp::verify($sir, $kod, null, $t0), Totp::verify($sir, $kod, null, $t0 + 30), Totp::verify($sir, $kod, null, $t0 - 30),
    Totp::verify($sir, $kod, null, $t0 + 61), Totp::verify($sir, substr($kod, 0, 3) . ' ' . substr($kod, 3), null, $t0),
], [Totp::step($t0), Totp::step($t0), Totp::step($t0), null, Totp::step($t0)]);
$eq('totp tekrar oynatma: kullanılmış adım reddedilir', [Totp::verify($sir, $kod, Totp::step($t0), $t0), Totp::verify($sir, '12345', null, $t0), Totp::verify($sir, 'abcdef', null, $t0)], [null, null, null]);
$sifreli = Totp::encryptSecret($sir);
$bozuk = substr($sifreli, 0, -3) . (substr($sifreli, -3, 1) === 'A' ? 'B' : 'A') . substr($sifreli, -2);
$eq('totp sırrı şifreli saklanır', [str_contains($sifreli, $sir), Totp::decryptSecret($sifreli), Totp::decryptSecret($bozuk), Totp::decryptSecret('x'), Totp::encryptSecret($sir) !== $sifreli],
    [false, $sir, null, null, true]);
$uri = Totp::uri($sir, 'ali.veli', 'Site Adı');
$eq('otpauth adresi', $uri, 'otpauth://totp/Site%20Ad%C4%B1:ali.veli?secret=' . $sir . '&issuer=Site%20Ad%C4%B1&algorithm=SHA1&digits=6&period=30');

// ---------- 2) QR ----------
$m = QrKod::matrix($uri);
$eq('qr: kare matris, sürüm 5–9 (otpauth ~120 bayt, M düzeyi)', [count($m) === count($m[0]), count($m) >= 37 && count($m) <= 53, $m[0][0], $m[0][7], $m[6][6]], [true, true, true, false, true]);
$eq('qr: küçük veri sürüm 1 (21×21), büyük veri sürüm 7+ (sürüm bilgisi)', [count(QrKod::matrix('A')), count(QrKod::matrix(str_repeat('x', 200))) >= 45], [21, true]);
$svg = QrKod::svg($uri, 'Etiket "<b>"');
$eq('qr: SVG betiksiz, etiket kaçışlı', [str_starts_with($svg, '<svg'), str_contains($svg, '<script'), str_contains($svg, '&quot;&lt;b&gt;&quot;')], [true, false, true]);

// ---------- 3) Rol → izin ----------
$eq('rol: admin tüm izinler', Yetki::izinler('admin'), array_keys(Yetki::IZINLER));
$eq('rol: icerik / seo / hesap / editor(eski) / bilinmeyen', [Yetki::izinler('icerik'), Yetki::izinler('seo'), Yetki::izinler('hesap'), Yetki::izinler('editor'), Yetki::izinler('xyz')],
    [['icerik', 'gorsel'], ['seo'], ['formul', 'parametre', 'esitle'], ['icerik', 'gorsel'], []]);
$eq('rol: "admin" izni yalnız tam yönetici (requireRole geriye uyumu)', [Yetki::rolIzinli('admin', 'admin'), Yetki::rolIzinli('icerik', 'admin'), Yetki::rolIzinli('seo', null), Yetki::rolIzinli('', null), Yetki::rolIzinli('hesap', 'bilinmeyen-izin')],
    [true, false, true, false, false]);
$eq('yol → izin', [Yetki::yolIzni(''), Yetki::yolIzni('profil/iki-adimli'), Yetki::yolIzni('araclar/5'), Yetki::yolIzni('seo/duzenle'), Yetki::yolIzni('esitle'), Yetki::yolIzni('esitle/veritabani'),
    Yetki::yolIzni('formuller/3'), Yetki::yolIzni('yedekleme/indir'), Yetki::yolIzni('islem-kaydi'), Yetki::yolIzni('bilinmeyen-modul'), Yetki::yolIzni('seox')],
    [null, null, 'icerik', 'seo', 'esitle', 'sistem', 'formul', 'yedek', 'islem_kaydi', 'admin', 'admin']);
$seoU = ['role' => 'seo'];
$eq('menü gizleme (seo rolü)', [Yetki::menuGorebilir($seoU, 'seo'), Yetki::menuGorebilir($seoU, 'sayfalar'), Yetki::menuGorebilir($seoU, ''), Yetki::menuGorebilir($seoU, 'profil', null),
    Yetki::menuGorebilir($seoU, 'yedekleme', 'admin'), Yetki::menuGorebilir(['role' => 'admin'], 'yedekleme', 'admin'), Yetki::menuGorebilir(['role' => 'hesap'], 'formuller', 'formul'), Yetki::menuGorebilir(null, '')],
    [true, false, true, true, false, true, true, false]);
$eq('parola politikası: en az 12', [Auth::validatePassword('Abcdefgh123'), Auth::validatePassword('Abcdefgh1234'), Auth::validatePassword('abcdefgh1234')],
    ['Parola en az 12 karakter olmalıdır.', null, 'Parola büyük harf, küçük harf ve rakam içermelidir.']);
$eq('migration: admins.role varsayılanı icerik, yeni sütun/tablolar', [
    (string) $db->value("SELECT COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admins' AND COLUMN_NAME = 'role'"),
    (int) $db->value("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admins' AND COLUMN_NAME IN ('totp_secret','totp_enabled','totp_last_step','totp_enabled_at','prev_login_at','prev_login_ip')"),
    (int) $db->value("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('admin_sessions','admin_recovery_codes')"),
], ["'icerik'", 6, 2]);

// ---------- 4) Alt süreç: oturum korunur (sabit oturum kimliği), isteğe bağlı önceden açılmış yönetici ----------
$admin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$pid = getmypid();
$parola = 'Guvenlik-Parola-123';
$yeni = static fn (string $rol, string $ad) => $db->insert('admins', ['username' => 'tg_' . $ad . $pid, 'name' => 'Test ' . $ad, 'email' => '',
    'password_hash' => password_hash($parola, PASSWORD_DEFAULT), 'role' => $rol, 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
$ids = ['admin' => $yeni('admin', 'adm'), 'icerik' => $yeni('icerik', 'ic'), 'seo' => $yeni('seo', 'seo'), 'hesap' => $yeni('hesap', 'hs'), 'editor' => $yeni('editor', 'ed'),
    'tfa' => $yeni('seo', 'tfa')];
$ip = '192.0.2.88';
$sdir = sys_get_temp_dir() . '/guv-oturum-' . $pid;
@mkdir($sdir, 0700);
$script = $sdir . '/istek.php';
file_put_contents($script, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = ' . var_export($ip, true) . '; $_SERVER["HTTP_USER_AGENT"] = "guvenlik-testi";
foreach ($o["h"] as $k => $v) { $_SERVER[$k] = $v; }
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
session_save_path(' . var_export($sdir, true) . '); session_name("MA_OTURUM");
if ($o["sid"] !== "") { session_id($o["sid"]); }
session_start();
if ($o["admin"]) { $_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "guvenlik-testi"); }
$_SESSION["_last"] = time();
$_SESSION["_csrf"] = $_SESSION["_csrf"] ?? "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["m"] === "POST") { $_POST["_csrf"] = $_SESSION["_csrf"]; }
register_shutdown_function(static function (): void {
    // Komut satırında headers_list() boştur: yönlendirme hedefi yerine oturum durumu (giriş, bekleyen 2FA, flash) raporlanır.
    $d = ["giris" => !empty($_SESSION["admin_id"]), "bekleyen" => !empty($_SESSION["2fa_bekleyen"]), "flash" => (string) ($_SESSION["_flash"]["msg"]["text"] ?? ($_SESSION["_flash"]["login_error"] ?? ""))];
    if (session_status() === PHP_SESSION_ACTIVE) { $_SESSION["_csrf"] = $_SESSION["_csrf"] ?? "deneme-belirteci"; }
    echo "\n@@DURUM:" . json_encode($d, JSON_UNESCAPED_UNICODE) . "\n@@SID:" . session_id() . "\n@@KOD:" . (int) http_response_code();
});
require ' . var_export($root . '/index.php', true) . ';
');
/** @return array{0:int,1:string,2:array{giris:bool,bekleyen:bool,flash:string},3:string} [kod, gövde, oturum durumu, yeni sid] */
$istek = static function (string $m, string $u, array $p = [], int $kim = 0, string $sid = '', array $h = []) use ($script): array {
    $j = $script . '.' . bin2hex(random_bytes(4)) . '.json';
    file_put_contents($j, json_encode(['m' => $m, 'u' => $u, 'p' => $p, 'admin' => $kim, 'sid' => $sid, 'h' => (object) $h]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    preg_match('/@@DURUM:(.*)\n@@SID:(.*)\n@@KOD:(\d+)\s*$/', $out, $mm);
    $body = $mm ? substr($out, 0, (int) strrpos($out, "\n@@DURUM:")) : $out;
    return [(int) ($mm[3] ?? 0), $body, (array) json_decode((string) ($mm[1] ?? '{}'), true) + ['giris' => null, 'bekleyen' => null, 'flash' => ''], (string) ($mm[2] ?? '')];
};
$uyari = static fn (string $o): bool => (bool) preg_match('/Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:/', $o);

try {
    // --- Yetki: rol başına erişim (200 = açık, 302 → Özet = yetkisiz) ---
    $tablo = [
        // yol => [admin, icerik, seo, hesap, editor(eski)]
        '/sayfalar' => [200, 200, 302, 302, 200],
        '/sayfa-kategorileri' => [200, 200, 302, 302, 200],
        '/araclar' => [200, 200, 302, 302, 200],
        '/gorseller' => [200, 200, 302, 302, 200],
        '/seo' => [200, 302, 200, 302, 302],
        '/seo/duzenle?key=tool:kdv-hesaplama' => [200, 302, 200, 302, 302],
        '/seo/robots' => [200, 302, 200, 302, 302],
        '/parametreler' => [200, 302, 302, 200, 302],
        '/esitle' => [200, 302, 302, 200, 302],
        '/ayarlar' => [200, 302, 302, 302, 302],
        '/yoneticiler' => [200, 302, 302, 302, 302],
        '/gunluk' => [200, 302, 302, 302, 302],
        '/islem-kaydi' => [200, 302, 302, 302, 302],
        '/profil' => [200, 200, 200, 200, 200],
        '' => [200, 200, 200, 200, 200],
    ];
    $roller = ['admin', 'icerik', 'seo', 'hesap', 'editor'];
    foreach ($tablo as $yol => $bek) {
        $gelen = [];
        foreach ($roller as $i => $rol) {
            [$k, $o, $du] = $istek('GET', $admin . $yol, [], $ids[$rol]);
            $gelen[] = $k;
            if ($k === 302 && !str_contains($du['flash'], 'yetkiniz yok')) {
                $gelen[count($gelen) - 1] = 'yönlendirme (yetki dışı): ' . $du['flash'];
            }
            if ($yol !== '/gunluk' && $uyari($o)) { // günlük ekranı eski hata metinlerini gösterir
                $gelen[count($gelen) - 1] = 'uyarı';
            }
        }
        $eq('yetki GET ' . ($yol ?: '/') . ' (admin, icerik, seo, hesap, editor)', $gelen, $bek);
    }
    [$k, $o] = $istek('POST', $admin . '/parametreler/durum', ['x' => '1'], $ids['seo'], '', ['HTTP_X_REQUESTED_WITH' => 'fetch']);
    $eq('yetki: AJAX yetkisiz istek 403 JSON', [$k, str_contains($o, 'yetkiniz yok')], [403, true]);
    [$k] = $istek('POST', $admin . '/yoneticiler/yeni', ['username' => 'tg_sizma' . $pid, 'password' => 'Sizma-Parola-12345', 'role' => 'admin', 'is_active' => '1'], $ids['icerik']);
    $eq('yetki: içerik editörü yönetici ekleyemez', [$k, (int) $db->value('SELECT COUNT(*) FROM admins WHERE username = ?', ['tg_sizma' . $pid])], [302, 0]);
    $eq('yetki: yetkisiz erişim işlem kaydına yazılır', (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'yetkisiz_erisim' AND admin_id = ?", [$ids['icerik']]) > 0, true);

    // --- Menü gizleme ---
    $menu = static function (string $html) use ($admin): array {
        preg_match('#<nav class="adm-side".*?</nav>#s', $html, $mm);
        preg_match_all('#href="' . preg_quote($admin, '#') . '/?([a-z0-9-]*)"#', $mm[0] ?? '', $h);
        return array_values(array_unique($h[1]));
    };
    [, $o] = $istek('GET', $admin, [], $ids['seo']);
    $eq('menü (seo): yalnız Özet, SEO, Arama kayıtları, Profilim, Parolam', $menu($o), ['', 'seo', 'arama-kayitlari', 'profil', 'parola']);
    [, $o] = $istek('GET', $admin, [], $ids['hesap']);
    $mh = $menu($o);
    $eq('menü (hesap): parametre ve eşitle var; sayfalar, ayarlar, yöneticiler, günlük yok', [in_array('parametreler', $mh, true), in_array('esitle', $mh, true),
        in_array('sayfalar', $mh, true), in_array('ayarlar', $mh, true), in_array('yoneticiler', $mh, true), in_array('gunluk', $mh, true)], [true, true, false, false, false, false]);
    [, $o] = $istek('GET', $admin, [], $ids['icerik']);
    $mi = $menu($o);
    $eq('menü (icerik): sayfalar/görseller var; seo, yedekleme, işlem kaydı yok', [in_array('sayfalar', $mi, true), in_array('gorseller', $mi, true), in_array('seo', $mi, true),
        in_array('yedekleme', $mi, true), in_array('islem-kaydi', $mi, true)], [true, true, false, false, false]);
    [, $o] = $istek('GET', $admin, [], $ids['admin']);
    $ma = $menu($o);
    $eq('menü (admin): yöneticiler, ayarlar, işlem kaydı, profil', [in_array('yoneticiler', $ma, true), in_array('ayarlar', $ma, true), in_array('islem-kaydi', $ma, true), in_array('profil', $ma, true)], [true, true, true, true]);

    // --- Yöneticiler: rol seçimi, son tam yönetici koruması ---
    [$k, $o] = $istek('GET', $admin . '/yoneticiler/' . $ids['seo'], [], $ids['admin']);
    $eq('yöneticiler: dört rol seçeneği, seo seçili', [$k, substr_count($o, 'name="role"'), (bool) preg_match('/value="seo" checked/', $o)], [200, 4, true]);
    [$k] = $istek('POST', $admin . '/yoneticiler/' . $ids['hesap'], ['username' => 'tg_hs' . $pid, 'name' => 'Test hs', 'email' => '', 'password' => '', 'role' => 'icerik', 'is_active' => '1'], $ids['admin']);
    $eq('yöneticiler: rol değişir', [$k, $db->value('SELECT role FROM admins WHERE id = ?', [$ids['hesap']])], [302, 'icerik']);
    $db->query("UPDATE admins SET role = 'hesap' WHERE id = ?", [$ids['hesap']]);
    [$k] = $istek('POST', $admin . '/yoneticiler/' . $ids['hesap'], ['username' => 'tg_hs' . $pid, 'password' => 'kisa1A', 'role' => 'hesap', 'is_active' => '1'], $ids['admin']);
    $eq('yöneticiler: kısa parola reddedilir (200, değişmez)', $k, 200);

    // --- 2FA'lı giriş akışı (tfa kullanıcısı; yerel yöneticilere dokunulmaz) ---
    $tfa = $ids['tfa'];
    $tfaAd = 'tg_tfa' . $pid;
    $sirT = Totp::newSecret();
    $db->update('admins', ['totp_secret' => Totp::encryptSecret($sirT), 'totp_enabled' => 1, 'totp_enabled_at' => Database::now(), 'last_login_at' => '2026-11-30 10:00:00', 'last_login_ip' => '198.51.100.9'], 'id = :id', ['id' => $tfa]);
    $kurtarma = Totp::regenerateRecovery($db, $tfa);
    $eq('kurtarma: 10 benzersiz kod, yalnız özetleri saklanır', [count(array_unique($kurtarma)), (bool) preg_match('/^[a-z2-9]{5}-[a-z2-9]{5}$/', $kurtarma[0]),
        (int) $db->value('SELECT COUNT(*) FROM admin_recovery_codes WHERE admin_id = ? AND code_hash = ?', [$tfa, Totp::recoveryHash($kurtarma[0])]),
        (int) $db->value('SELECT COUNT(*) FROM admin_recovery_codes WHERE admin_id = ? AND code_hash = ?', [$tfa, $kurtarma[0]])], [10, true, 1, 0]);

    $db->query('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
    [$k, , , $sid] = $istek('GET', $admin . '/giris');
    [$k, , $du, $sid] = $istek('POST', $admin . '/giris', ['username' => $tfaAd, 'password' => $parola], 0, $sid);
    $eq('2fa giriş: parola sonrası doğrulama adımı (oturum açılmaz)', [$k, $du['giris'], $du['bekleyen']], [302, false, true]);
    [$k, $o] = $istek('GET', $admin, [], 0, $sid);
    $eq('2fa giriş: kod girilmeden panel açılmaz', $k, 302);
    [$k, $o, , $sid] = $istek('GET', $admin . '/giris/dogrulama', [], 0, $sid);
    $eq('2fa giriş: doğrulama sayfası', [$k, str_contains($o, 'name="kod"'), str_contains($o, 'name="kurtarma"'), $uyari($o)], [200, true, true, false]);
    $yanlis = Totp::code($sirT) === '000000' ? '111111' : '000000';
    [$k, $o, , $sid] = $istek('POST', $admin . '/giris/dogrulama', ['kod' => $yanlis], 0, $sid);
    $eq('2fa giriş: hatalı kod (kalan deneme bildirilir, sayılır)', [$k, str_contains($o, 'Kalan deneme: 4'), (int) $db->value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0', [$ip])], [200, true, 1]);
    $dogru = Totp::code($sirT);
    [$k, , $du, $sid] = $istek('POST', $admin . '/giris/dogrulama', ['kod' => $dogru], 0, $sid);
    $eq('2fa giriş: doğru kodla oturum açılır', [$k, $du['giris'], $du['bekleyen']], [302, true, false]);
    [$k, $o, , $sid] = $istek('GET', $admin, [], 0, $sid);
    $eq('2fa giriş: oturum açık, önceki giriş bildirimi', [$k, str_contains($o, '30.11.2026 10:00'), str_contains($o, '198.51.100.9')], [200, true, true]);
    $eq('2fa giriş: oturum kaydı ve son giriş', [(int) $db->value('SELECT COUNT(*) FROM admin_sessions WHERE admin_id = ? AND revoked_at IS NULL', [$tfa]),
        (string) $db->value('SELECT prev_login_ip FROM admins WHERE id = ?', [$tfa]), (string) $db->value('SELECT last_login_ip FROM admins WHERE id = ?', [$tfa])], [1, '198.51.100.9', $ip]);
    $sidA = $sid;

    // Aynı kod ikinci girişte kabul edilmez (tekrar oynatma); kurtarma koduyla giriş; kod ikinci kez kullanılamaz.
    [, , , $sidB] = $istek('GET', $admin . '/giris');
    [, , , $sidB] = $istek('POST', $admin . '/giris', ['username' => $tfaAd, 'password' => $parola], 0, $sidB);
    [$k, $o, , $sidB] = $istek('POST', $admin . '/giris/dogrulama', ['kod' => $dogru], 0, $sidB);
    $eq('2fa giriş: kullanılmış kod tekrar kabul edilmez', [$k, str_contains($o, 'Kod hatalı')], [200, true]);
    [$k, , $du, $sidB] = $istek('POST', $admin . '/giris/dogrulama', ['kurtarma' => strtoupper(str_replace('-', ' ', $kurtarma[3]))], 0, $sidB);
    $eq('2fa giriş: kurtarma koduyla (büyük harf/boşluklu yazım da)', [$k, $du['giris'], Totp::recoveryLeft($db, $tfa), str_contains($du['flash'], 'Kalan kurtarma kodu: 9')], [302, true, 9, true]);
    [, , , $sidC] = $istek('GET', $admin . '/giris');
    [, , , $sidC] = $istek('POST', $admin . '/giris', ['username' => $tfaAd, 'password' => $parola], 0, $sidC);
    [$k, $o, , $sidC] = $istek('POST', $admin . '/giris/dogrulama', ['kurtarma' => $kurtarma[3]], 0, $sidC);
    $eq('2fa giriş: kurtarma kodu tek kullanımlık', [$k, str_contains($o, 'Kod hatalı')], [200, true]);
    $db->query('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
    $db->query("DELETE FROM audit_log WHERE admin_id = ? AND action IN ('giris_2fa_hatali', '2fa_dogrulama_hatali')", [$tfa]);
    for ($i = 0; $i < 4; $i++) {
        [$k, $o, $du, $sidC] = $istek('POST', $admin . '/giris/dogrulama', ['kod' => $yanlis], 0, $sidC);
    }
    $eq('2fa giriş: 5. hatada bekleyen giriş iptal, baştan giriş istenir', [$k, $du['giris'], $du['bekleyen'], str_contains($du['flash'], 'yeniden giriş')], [302, false, false, true]);
    [$k, , $du] = $istek('GET', $admin . '/giris/dogrulama', [], 0, $sidC);
    $eq('2fa giriş: doğrulama sayfası artık açılmaz', [$k, $du['giris']], [302, false]);
    $db->query('DELETE FROM login_attempts WHERE ip = ?', [$ip]);

    // Hesap başına 2FA sınırı (IP'den bağımsız): 15 dk'da 5 hatalı kod → doğru kod da reddedilir, baştan giriş
    $db->query("DELETE FROM audit_log WHERE admin_id = ? AND action IN ('giris_2fa_hatali', '2fa_dogrulama_hatali')", [$tfa]);
    for ($i = 0; $i < 5; $i++) {
        $db->insert('audit_log', ['admin_id' => $tfa, 'action' => 'giris_2fa_hatali', 'detail' => 'test', 'ip' => '203.0.113.' . $i, 'created_at' => Database::now()]);
    }
    [, , , $sidD] = $istek('GET', $admin . '/giris');
    [, , , $sidD] = $istek('POST', $admin . '/giris', ['username' => $tfaAd, 'password' => $parola], 0, $sidD);
    [$k, , $du] = $istek('POST', $admin . '/giris/dogrulama', ['kod' => Totp::code($sirT, time() + 30)], 0, $sidD);
    $eq('2fa: hesap başına sınır (5/15 dk) doğru kodu da reddeder', [$k, $du['giris'], str_contains($du['flash'], '15 dakika')], [302, false, true]);
    $eq('2fa: artan bekleme eşikleri', [Auth::twoFactorLocked($tfa), Auth::twoFactorLocked($ids['seo'])], ['15 dakika', null]);
    $db->query("DELETE FROM audit_log WHERE admin_id = ? AND action IN ('giris_2fa_hatali', '2fa_dogrulama_hatali')", [$tfa]);
    $db->query('DELETE FROM login_attempts WHERE ip = ?', [$ip]);

    // --- Açık oturumlar: diğerlerini kapat ---
    $eq('oturumlar: iki açık oturum (A, B)', (int) $db->value('SELECT COUNT(*) FROM admin_sessions WHERE admin_id = ? AND revoked_at IS NULL', [$tfa]), 2);
    [$k, $o, , $sidA] = $istek('GET', $admin . '/profil', [], 0, $sidA);
    $eq('profil: 2FA açık, oturum listesi', [$k, str_contains($o, 'Bu oturum'), substr_count($o, '/kapat"'), $uyari($o)], [200, true, 2, false]);
    [$k, , , $sidA] = $istek('POST', $admin . '/profil/oturumlar/digerleri', [], 0, $sidA);
    [$kB, , $duB] = $istek('GET', $admin . '/seo', [], 0, $sidB);
    [$kA] = $istek('GET', $admin . '/seo', [], 0, $sidA);
    $eq('oturumlar: diğerleri kapatıldı (B düşer, A açık)', [$k, $kB, $duB['giris'], $kA], [302, 302, false, 200]);

    // --- Profil: 2FA kapat (parola + kod) ---
    [$k] = $istek('POST', $admin . '/profil/iki-adimli/kapat', ['parola' => 'yanlis', 'kod' => Totp::code($sirT, time() + 30)], 0, $sidA);
    $eq('profil: hatalı parolayla 2FA kapanmaz', [$k, (int) $db->value('SELECT totp_enabled FROM admins WHERE id = ?', [$tfa])], [302, 1]);
    [$k] = $istek('POST', $admin . '/profil/iki-adimli/kapat', ['parola' => $parola, 'kod' => $kurtarma[5]], 0, $sidA);
    $eq('profil: parola + kurtarma koduyla 2FA kapanır, kodlar silinir', [$k, (int) $db->value('SELECT totp_enabled FROM admins WHERE id = ?', [$tfa]),
        $db->value('SELECT totp_secret FROM admins WHERE id = ?', [$tfa]), Totp::recoveryLeft($db, $tfa)], [302, 0, null, 0]);
    // Kurulum sayfası: QR + elle anahtar; doğru kodla açılır, kurtarma kodları bir kez gösterilir
    [$k, $o, , $sidA] = $istek('GET', $admin . '/profil/iki-adimli', [], 0, $sidA);
    preg_match('#<code class="guv-anahtar">([A-Z2-7 ]+)</code>#', $o, $an);
    $sirY = str_replace(' ', '', $an[1] ?? '');
    $eq('profil: kurulum sayfası (QR SVG, 32 karakter anahtar)', [$k, str_contains($o, '<svg'), strlen($sirY), $uyari($o)], [200, true, 32, false]);
    [$k, , , $sidA] = $istek('POST', $admin . '/profil/iki-adimli/ac', ['kod' => Totp::code($sirY), 'parola' => $parola], 0, $sidA);
    $eq('profil: doğru kod + parola → 2FA açık, 10 kurtarma kodu', [$k, (int) $db->value('SELECT totp_enabled FROM admins WHERE id = ?', [$tfa]), Totp::recoveryLeft($db, $tfa),
        Totp::decryptSecret((string) $db->value('SELECT totp_secret FROM admins WHERE id = ?', [$tfa]))], [302, 1, 10, $sirY]);
    [$k, $o, , $sidA] = $istek('GET', $admin . '/profil/kurtarma-kodlari', [], 0, $sidA);
    [$k1, $o1, , $sidA] = $istek('GET', $admin . '/profil/kurtarma-kodlari', [], 0, $sidA);
    [$kt] = $istek('POST', $admin . '/profil/kurtarma-kodlari/tamam', [], 0, $sidA);
    [$k2, , $du2] = $istek('GET', $admin . '/profil/kurtarma-kodlari', [], 0, $sidA);
    $eq('profil: kurtarma kodları GET ile tükenmez, "Kaydettim" (POST) sonrası gösterilmez', [$k, preg_match_all('#<li><code>[a-z2-9]{5}-[a-z2-9]{5}</code></li>#', $o), $k1, $o1 === $o || preg_match_all('#<li><code>#', $o1) === 10, $kt, $k2, str_contains($du2['flash'], 'bir kez')],
        [200, 10, 200, true, 302, 302, true]);
    [$k, $o] = $istek('GET', $admin . '/profil/iki-adimli?yeni=1', [], 0, $sidA);
    $eq('profil: 2FA açıkken kurulum sayfası açılmaz; ?yeni=1 GET yan etkisiz', [$k, Totp::decryptSecret((string) $db->value('SELECT totp_secret FROM admins WHERE id = ?', [$tfa]))], [302, $sirY]);

    // --- İşlem kaydı: süzgeç ve sayfalama ---
    $db->query('DELETE FROM audit_log WHERE action = ?', ['guv_test']);
    for ($i = 0; $i < 55; $i++) {
        $db->insert('audit_log', ['admin_id' => $ids['seo'], 'action' => 'guv_test', 'detail' => 'deneme ' . $i . ($i === 7 ? ' özel%_iz' : ''), 'ip' => $ip,
            'created_at' => $i < 5 ? '2026-01-10 12:00:00' : '2026-02-10 12:00:00']);
    }
    $sorgu = static function (array $f) use ($db): int {
        [$w, $p] = App\Controllers\Admin\AuditController::where($f + ['yonetici' => 0, 'islem' => '', 'bas' => '', 'bit' => '', 'ara' => '']);
        return (int) $db->value('SELECT COUNT(*) FROM audit_log l' . $w, $p);
    };
    // Ayrıntı araması: where() akıllı aramanın SQL ön süzgecini (parametreli LIKE, katlanmış [a-z0-9] desen) ekler;
    // yalnız noktalamadan oluşan sorgu ("_") aranacak sözcük içermez → metin koşulu yok (55).
    $eq('işlem kaydı süzgeci: işlem / yönetici / tarih / ayrıntı (LIKE parametreli)', [
        $sorgu(['islem' => 'guv_test']), $sorgu(['islem' => 'guv_test', 'yonetici' => $ids['seo']]), $sorgu(['islem' => 'guv_test', 'yonetici' => $ids['icerik']]),
        $sorgu(['islem' => 'guv_test', 'bas' => '2026-01-01', 'bit' => '2026-01-31']), $sorgu(['islem' => 'guv_test', 'bas' => '2026-02-10', 'bit' => '2026-02-10']),
        $sorgu(['islem' => 'guv_test', 'ara' => '%_iz']), $sorgu(['islem' => 'guv_test', 'ara' => '_']),
    ], [55, 55, 0, 5, 50, 1, 55]);
    [$k, $o] = $istek('GET', $admin . '/islem-kaydi?islem=guv_test&yonetici=' . $ids['seo'] . '&sayfa=2', [], $ids['admin']);
    $eq('işlem kaydı ekranı: 2. sayfa 5 satır, sayfa bilgisi', [$k, substr_count($o, '<code>guv_test</code>'), str_contains($o, 'Sayfa 2 / 2'), $uyari($o)], [200, 5, true, false]);
    [$k, $o] = $istek('GET', $admin . '/islem-kaydi?islem=x%27%20OR%201=1--&bas=2026-13-45', [], $ids['admin']);
    $eq('işlem kaydı ekranı: geçersiz süzgeç yok sayılır', [$k, $uyari($o)], [200, false]);
    $eq('işlem kaydında parola/kod yok', (int) $db->value('SELECT COUNT(*) FROM audit_log WHERE detail LIKE ? OR detail LIKE ? OR detail LIKE ?', ['%' . $parola . '%', '%' . $sirT . '%', '%' . $kurtarma[0] . '%']), 0);

    // --- Oturum çerezi: yönetim Strict + yönetim yolu, ön yüz Lax ---
    $cerez = static function (string $u) use ($root): string {
        $s = sys_get_temp_dir() . '/guv-cerez-' . getmypid() . '.php';
        file_put_contents($s, '<?php $_SERVER["REQUEST_METHOD"]="GET"; $_SERVER["REQUEST_URI"]=' . var_export($u, true) . '; $_SERVER["SCRIPT_NAME"]="/index.php"; $_SERVER["HTTP_HOST"]="localhost";
require ' . var_export($root . '/app/bootstrap.php', true) . '; App\Core\Session::start(); $p = session_get_cookie_params(); echo $p["path"] . "|" . $p["samesite"]; session_destroy();');
        $o = (string) shell_exec(escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($s) . ' 2>&1');
        @unlink($s);
        return trim($o);
    };
    $eq('oturum çerezi: yönetim Strict (yol /yonetim), ön yüz Lax (yol /)', [$cerez($admin . '/giris'), $cerez('/araclar/e-arsiv-fatura')], [$admin . '|Strict', '/|Lax']);
    [$k, $o] = $istek('GET', $admin . '/sayfalar', [], 0, '', ['HTTP_SEC_FETCH_SITE' => 'cross-site']);
    $eq('başka siteden gelen bağlantı: betiksiz aynı-site yenileme (güvenli liste sayfası)', [$k !== 302, str_contains($o, 'url=' . $admin . '/sayfalar?_y=1'), str_contains($o, '<script')], [true, true, false]);
    [$k, $o] = $istek('GET', $admin . '/profil/kurtarma-kodlari?x=1', [], 0, '', ['HTTP_SEC_FETCH_SITE' => 'cross-site']);
    $eq('başka siteden gelen bağlantı: diğer adresler yalnız Özet\'e yeniden yüklenir', [str_contains($o, 'url=' . $admin . '?_y=1'), str_contains($o, 'kurtarma-kodlari')], [true, false]);

    // --- Yol normalleştirme (HIGH-1): büyük/karışık harf, sondaki ve çift eğik çizgi, URL kodlu yol — GET ve POST, her rol ---
    $buyuk = strtoupper($admin);
    $karisik = '/' . ucfirst(ltrim($admin, '/'));
    $kodlu = $admin . '/%73ayfalar';
    $varyant = [$buyuk . '/sayfalar', $karisik . '/Sayfalar/', $admin . '//sayfalar', $kodlu, $admin . '/SAYFALAR'];
    foreach (['admin' => 200, 'icerik' => 200, 'seo' => 302, 'hesap' => 302, 'editor' => 200] as $rol => $bek) {
        $gelen = [];
        foreach ($varyant as $v) {
            [$k, $o, $du] = $istek('GET', $v, [], $ids[$rol]);
            // 301 = App::canonicalRedirect küçük harfli/tekil adrese yönlendirir (orada yeniden denetlenir); 200 yalnız izinli role.
            // Gereksiz yüzde kodlaması (%73 → s) da tekil adrese yönlendirilir: kodlu yol uygulamaya hiç ulaşmaz.
            $gelen[] = match (true) {
                $k === 301 => 'kanonik', $k === 200 => 'açık', $k === 302 && str_contains($du['flash'], 'yetkiniz yok') => 'ret', default => 'beklenmeyen ' . $k,
            };
        }
        $eq('normal yol GET (sayfalar varyantları) rol ' . $rol . ': ' . ($bek === 200 ? 'reddedilmez' : 'hiçbiri açılmaz'),
            [in_array($bek === 200 ? 'ret' : 'açık', $gelen, true), count(array_filter($gelen, static fn ($g) => str_starts_with($g, 'beklenmeyen'))), $gelen[3]],
            [false, 0, 'kanonik']);
    }
    foreach (['seo', 'hesap'] as $rol) {
        foreach ([$buyuk . '/kategoriler/yeni', $karisik . '/Kategoriler/Yeni/', $admin . '//kategoriler//yeni', $admin . '/%6Bategoriler/yeni'] as $v) {
            $ad = 'Sızma ' . $rol . ' ' . substr(md5($v), 0, 6);
            [$k, , $du] = $istek('POST', $v, ['name' => $ad, 'slug' => slugify($ad), 'is_active' => '1'], $ids[$rol]);
            // 308: tekil olmayan yazım işlenmeden tekil adrese yönlendirilir (yöntem ve gövde korunur; orada yeniden denetlenir)
            $eq('normal yol POST ' . $v . ' rol ' . $rol . ' reddedilir (308 tekil adres, 302 yetki ya da 404)', [$k === 308 || ($k === 302 && str_contains($du['flash'], 'yetkiniz yok')) || $k === 404, (int) $db->value('SELECT COUNT(*) FROM tool_categories WHERE name = ?', [$ad])], [true, 0]);
        }
        [$k, , $du] = $istek('POST', $buyuk . '/seo/duzenle?key=home', ['title' => 'x'], $ids['hesap']);
        $eq('normal yol POST SEO (hesap rolü) işlenmez (308 tekil adres)', [$k, (string) $du['flash']], [308, '']);
        [$k, , $du] = $istek('POST', $admin . '/seo/duzenle?key=home', ['title' => 'x'], $ids['hesap']);
        $eq('normal yol POST SEO (hesap rolü) tekil adreste reddedilir', [$k, str_contains($du['flash'], 'yetkiniz yok')], [302, true]);
    }
    [$k, , $du] = $istek('POST', $buyuk . '/YONETICILER/yeni', ['username' => 'tg_buyuk' . $pid, 'password' => 'Sizma-Parola-12345', 'role' => 'admin', 'is_active' => '1'], $ids['icerik']);
    $eq('normal yol: büyük harfle yönetici eklenemez', [$k, (int) $db->value('SELECT COUNT(*) FROM admins WHERE username = ?', ['tg_buyuk' . $pid])], [308, 0]);
    $eq('Yetki::altYol normalleştirme', [Yetki::altYol('/YONETIM/Seo/'), Yetki::altYol($admin . '//a//b/'), Yetki::altYol($admin . '/./seo'), Yetki::altYol($admin . '/seo/../ayarlar'), Yetki::altYol($admin . 'x/seo'), Yetki::altYol('/')],
        ['seo', 'a/b', 'seo', null, null, null]);
    // --- yönetim oturumunun mutlak üst süresi (12 saat, admin_sessions.created_at; etkinlikten bağımsız) ---
    [, , , $sidM] = $istek('GET', $admin . '/giris');
    [$k, , $du, $sidM] = $istek('POST', $admin . '/giris', ['username' => 'tg_seo' . $pid, 'password' => $parola], 0, $sidM);
    $mId = (int) $db->value('SELECT id FROM admin_sessions WHERE admin_id = ? AND revoked_at IS NULL ORDER BY id DESC LIMIT 1', [$ids['seo']]);
    $db->query('UPDATE admin_sessions SET created_at = ?, last_seen_at = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 11 * 3600), Database::now(), $mId]);
    [$k11, , , $sidM] = $istek('GET', $admin . '/seo', [], 0, $sidM);
    $db->query('UPDATE admin_sessions SET created_at = ?, last_seen_at = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 12 * 3600 - 5), Database::now(), $mId]);
    [$k13, , $du13, $sidM] = $istek('GET', $admin . '/seo', [], 0, $sidM);
    [$kG, $oG] = $istek('GET', $admin . '/giris', [], 0, $sidM);
    [$kS] = $istek('GET', $admin . '/seo', [], 0, $sidM);
    $eq('D3: 11 saatlik etkin oturum açık; 12 saati aşınca kapanır (kayıt kapatılır), girişte "oturum süresi doldu", yeniden açılmaz', [
        $du['giris'], $mId > 0, $k11, $k13, $du13['giris'], $db->value('SELECT revoked_at FROM admin_sessions WHERE id = ?', [$mId]) !== null,
        $kG, str_contains($oG, 'Oturum süresi doldu'), $kS, Auth::ABSOLUTE_TTL,
    ], [true, true, 200, 302, false, true, 200, true, 302, 43200]);
    $eq('D3: profil/yönetici listelerinde süresi dolmuş oturum sayılmaz', [
        str_contains((string) file_get_contents($root . '/app/controllers/admin/ProfileController.php'), 'Auth::absoluteCutoff()'),
        str_contains((string) file_get_contents($root . '/app/controllers/admin/AdminsController.php'), 'Auth::absoluteCutoff()'),
    ], [true, true]);

    // Savunma derinliği: ara katman atlansa bile controller izin denetler (doğrudan çağrı, seo rolü)
    $kontrol = [];
    foreach (['Categories' => 'icerik', 'Pages' => 'icerik', 'PageCategories' => 'icerik', 'Tools' => 'icerik', 'Menu' => 'icerik', 'Media' => 'gorsel', 'Takvim' => 'icerik', 'Kurumlar' => 'icerik',
        'KurumTalepleri' => 'icerik', 'HataBildirimleri' => 'icerik', 'Seo' => 'seo'] as $c => $izin) {
        $kod = (string) file_get_contents($root . '/app/controllers/admin/' . $c . 'Controller.php');
        preg_match_all('/public function (\w+)\(Request[^)]*\): void\n    \{\n        \$this->(requirePermission|requireRole)\(/', $kod, $mm);
        $kontrol[$c] = [preg_match_all('/public function \w+\(Request/', $kod), count($mm[1])];
    }
    $eq('savunma derinliği: içerik/SEO controller\'larının tüm eylemleri izin denetler', array_filter($kontrol, static fn ($x) => $x[0] !== $x[1]), []);
} finally {
    foreach (glob($sdir . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($sdir);
    $db->query('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
    $db->query('DELETE FROM audit_log WHERE action = ?', ['guv_test']);
    $in = implode(',', array_map('intval', $ids));
    $db->query('DELETE FROM admin_sessions WHERE admin_id IN (' . $in . ')');
    $db->query('DELETE FROM admin_recovery_codes WHERE admin_id IN (' . $in . ')');
    $db->query('DELETE FROM admins WHERE id IN (' . $in . ')');
    $db->query("DELETE FROM tool_categories WHERE name LIKE 'Sızma %'");
}
