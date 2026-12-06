<?php
declare(strict_types=1);

/**
 * Hesap kurtarma ve ayrıntılı işlem kaydı testi (App\Core\HesapKurtarma, IslemKaydi; Yönetim → Parolamı unuttum /
 * Profilim → E-posta adresi / İşlem kaydı):
 *  - maskeleme, belirteç (32 bayt, yalnız SHA-256 özeti, tek kullanım, 30 dk, yeni istek eskisini geçersiz kılar),
 *  - aynı yanıt (e-postayla istekte hesap olsun olmasın aynı maske; HTTP yanıtı en az ~0,7 sn), hız sınırı (IP, kimlik, hesap),
 *  - e-posta içeriği (kullanıcı adı, doğru bağlantı, IP özeti, "siz istemediyseniz" notu; file taşıması),
 *  - yenileme sonrası tüm oturumlar kapalı, 2FA korunur, bildirim e-postası, işlem kaydı,
 *  - e-posta değişikliği yalnız MEVCUT adres (ve yeni adres) onayıyla; adres yoksa yalnız tam yönetici,
 *  - işlem kaydı süzgeçleri (hızlı aralıklar, özel aralık, yönetici, hedefte arama), saklama silmesi, CSV yalnız tam yönetici.
 * Gerçek e-posta GÖNDERİLMEZ: Mailer file taşımasında değilse test atlanır. Yalnız MySQL/MariaDB test veritabanında.
 */

use App\Controllers\Admin\AuditController;
use App\Core\Config;
use App\Core\Database;
use App\Core\HesapKurtarma;
use App\Core\IslemKaydi;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Settings;
use App\Core\Totp;

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}
if (Mailer::transport() !== 'file') {
    echo "UYARI: _hesap.php atlandı (Mailer file taşımasında değil; testler gerçek e-posta göndermez)\n";
    return;
}

$db = Database::instance();
$root = dirname(__DIR__, 2);
$admin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$pid = getmypid();
$parola = 'Hesap-Parola-123';
$yeni = static fn (string $rol, string $ad, string $eposta) => $db->insert('admins', ['username' => 'hk_' . $ad . $pid, 'name' => 'Test ' . $ad, 'email' => $eposta,
    'password_hash' => password_hash($parola, PASSWORD_DEFAULT), 'role' => $rol, 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
$ids = [
    'a' => $yeni('admin', 'a', 'hka' . $pid . '@example.com'),
    'b' => $yeni('icerik', 'b', ''),
    'c' => $yeni('seo', 'c', 'hkc' . $pid . '@example.com'),
    'd' => $yeni('hesap', 'd', 'hkd' . $pid . '@example.org'),
    'e' => $yeni('admin', 'e', ''),
];
$ad = static fn (string $k): string => 'hk_' . $k . $pid;
$posta = Mailer::fileDir();
@mkdir($posta, 0770, true);
$onceki = glob($posta . '/*.eml') ?: [];
/** Son çağrıdan beri yazılan e-postalar: [[alıcı, konu, düz metin], …] */
$gorulen = $onceki;
$yeniPostalar = static function () use ($posta, &$gorulen): array {
    $hepsi = glob($posta . '/*.eml') ?: [];
    $out = [];
    foreach (array_diff($hepsi, $gorulen) as $f) {
        $raw = (string) file_get_contents($f);
        preg_match('/^X-Envelope-To: <([^>]+)>/m', $raw, $to);
        $h = iconv_mime_decode_headers(explode("\r\n\r\n", $raw, 2)[0], ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') ?: [];
        $out[] = [$to[1] ?? '', (string) ($h['Subject'] ?? ''), quoted_printable_decode(str_replace("=\r\n", '', $raw))];
    }
    $gorulen = $hepsi;
    return $out;
};
$linkT = static fn (string $metin, string $yol): string => preg_match('#https?://[^\s"<]+/' . preg_quote(trim($GLOBALS['__hk_admin'] ?? 'yonetim', '/'), '#') . '/' . $yol . '\?t=([0-9a-f]{64})#', $metin, $m) ? $m[1] : '';
$GLOBALS['__hk_admin'] = $admin;

$ip = '192.0.2.150';
$sdir = sys_get_temp_dir() . '/hesap-test-' . $pid;
@mkdir($sdir, 0700);
$script = $sdir . '/istek.php';
file_put_contents($script, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = ' . var_export($ip, true) . '; $_SERVER["HTTP_USER_AGENT"] = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0 Safari/537.36";
foreach ($o["h"] as $k => $v) { $_SERVER[$k] = $v; }
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
session_save_path(' . var_export($sdir, true) . '); session_name("MA_OTURUM");
if ($o["sid"] !== "") { session_id($o["sid"]); }
session_start();
if ($o["admin"]) { $_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", $_SERVER["HTTP_USER_AGENT"]); }
$_SESSION["_last"] = time();
$_SESSION["_csrf"] = $_SESSION["_csrf"] ?? "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["m"] === "POST") { $_POST["_csrf"] = $_SESSION["_csrf"]; }
$GLOBALS["__t0"] = microtime(true);
register_shutdown_function(static function (): void {
    $d = ["giris" => !empty($_SESSION["admin_id"]), "bekleyen" => !empty($_SESSION["2fa_bekleyen"]), "flash" => (string) ($_SESSION["_flash"]["msg"]["text"] ?? ($_SESSION["_flash"]["login_error"] ?? "")), "sure" => microtime(true) - $GLOBALS["__t0"]];
    if (session_status() === PHP_SESSION_ACTIVE) { $_SESSION["_csrf"] = $_SESSION["_csrf"] ?? "deneme-belirteci"; }
    echo "\n@@DURUM:" . json_encode($d, JSON_UNESCAPED_UNICODE) . "\n@@SID:" . session_id() . "\n@@KOD:" . (int) http_response_code();
});
require ' . var_export($root . '/index.php', true) . ';
');
/** @return array{0:int,1:string,2:array,3:string} [kod, gövde, oturum durumu, sid] */
$istek = static function (string $m, string $u, array $p = [], int $kim = 0, string $sid = '', array $h = []) use ($script): array {
    $j = $script . '.' . bin2hex(random_bytes(4)) . '.json';
    file_put_contents($j, json_encode(['m' => $m, 'u' => $u, 'p' => $p, 'admin' => $kim, 'sid' => $sid, 'h' => (object) $h]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    preg_match('/@@DURUM:(.*)\n@@SID:(.*)\n@@KOD:(\d+)\s*$/', $out, $mm);
    $body = $mm ? substr($out, 0, (int) strrpos($out, "\n@@DURUM:")) : $out;
    return [(int) ($mm[3] ?? 0), $body, (array) json_decode((string) ($mm[1] ?? '{}'), true) + ['giris' => null, 'bekleyen' => null, 'flash' => '', 'sure' => 0.0], (string) ($mm[2] ?? '')];
};
$uyari = static fn (string $o): bool => (bool) preg_match('/Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:/', $o);
$alert = static fn (string $html): string => preg_match('#<div class="alert alert-success" role="status">(.*?)</div>#s', $html, $m) ? trim((string) preg_replace('/\s+/', ' ', strip_tags($m[1]))) : '';

try {
    // ---------- Maskeleme ve özet yardımcıları ----------
    $eq('hesap: maskeleme (sabit uzunluk, uzantı korunur)', [
        HesapKurtarma::maskEmail('deniz@ornek.com'), HesapKurtarma::maskEmail('ab@x.com.tr'), HesapKurtarma::maskEmail('a@bc.co'),
        HesapKurtarma::maskEmail('cok.uzun.adres@cokuzunalanadi.net'), HesapKurtarma::maskEmail('gecersiz'), HesapKurtarma::maskEmail('@x.com'),
    ], ['de****@or*****.com', 'a****@x*****.com.tr', 'a****@b*****.co', 'co****@co*****.net', '****', '****']);
    $eq('işlem kaydı: tarayıcı ve IP özeti', [
        IslemKaydi::uaOzet('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0 Safari/537.36'),
        IslemKaydi::uaOzet('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1'), IslemKaydi::uaOzet('curl/8.0'), IslemKaydi::uaOzet(''),
        IslemKaydi::ipOzet('203.0.113.45'), IslemKaydi::ipOzet('2001:db8:85a3::8a2e:370:7334'), IslemKaydi::ipOzet('x'),
    ], ['Chrome · Windows', 'Safari · iOS', 'Otomatik istemci', '', '203.0.113.x', '2001:db8:85a3:…', '']);
    $eq('işlem kaydı: değişiklik özeti (e-posta maskeli, gizli alan yazılmaz, aynı değer atlanır)', IslemKaydi::degisiklik(
        ['email' => 'ali@ornek.com', 'parola' => 'x', 'ad' => 'Ali', 'totp_secret' => 'S1'],
        ['email' => 'veli@ornek.com', 'parola' => 'y', 'ad' => 'Ali', 'totp_secret' => 'S2', 'rol' => 'seo']
    ), [['email', 'al****@or*****.com', 've****@or*****.com'], ['parola', '••••', '••••'], ['totp_secret', '••••', '••••'], ['rol', '—', 'seo']]);
    $eq('işlem kaydı: CSV hücresi (formül enjeksiyonu, tırnak)', [IslemKaydi::csvHucre('=1+1'), IslemKaydi::csvHucre('a"b'), IslemKaydi::csvHucre('-x'), IslemKaydi::csvHucre('ok')],
        ['"\'=1+1"', '"a""b"', '"\'-x"', '"ok"']);

    // ---------- Parola yenileme isteği (kullanıcı adıyla) ----------
    $yeniPostalar();
    $r1 = HesapKurtarma::requestReset($ad('a'), '198.51.100.1');
    $m1 = $yeniPostalar();
    $t1 = $linkT($m1[0][2] ?? '', 'parola-yenile');
    $eq('yenileme isteği (kullanıcı adı): kayıtlı adrese tek e-posta, maske yok (denetim D2: kullanıcı adı varlığı sızmasın)', [$r1['durum'], $r1['yol'], $r1['maske'], $r1['gonderilen'], count($m1), $m1[0][0] ?? ''],
        ['ok', 'kullanici', null, 1, 1, 'hka' . $pid . '@example.com']);
    $satir = $db->fetch('SELECT * FROM admin_password_resets WHERE admin_id = ? ORDER BY id DESC LIMIT 1', [$ids['a']]);
    $eq('belirteç: 64 onaltılık (32 bayt), veritabanında yalnız SHA-256 özeti, 30 dk', [
        strlen($t1), $satir['token_hash'] === hash('sha256', $t1), $satir['token_hash'] !== $t1,
        (int) $db->value('SELECT COUNT(*) FROM admin_password_resets WHERE token_hash = ?', [$t1]),
        abs(strtotime((string) $satir['expires_at']) - strtotime((string) $satir['created_at']) - 1800) <= 2,
    ], [64, true, true, 0, true]);
    $metin = $m1[0][2] ?? '';
    $eq('e-posta içeriği: konu, kullanıcı adı, bağlantı, IP özeti, istek zamanı, "siz yapmadıysanız", HTML parça', [
        str_contains($m1[0][1] ?? '', 'Parola yenileme'), str_contains($metin, 'Kullanıcı adınız: ' . $ad('a')),
        (bool) preg_match('#https?://[^/\s]+' . preg_quote($admin, '#') . '/parola-yenile\?t=' . $t1 . '#', $metin),
        str_contains($metin, '198.51.100.x'), !str_contains($metin, '198.51.100.1'), str_contains($metin, 'İstek zamanı: '),
        str_contains($metin, 'siz yapmadıysanız'), str_contains($metin, 'text/html'), str_contains($metin, '30 dakika'),
    ], [true, true, true, true, true, true, true, true, true]);
    $eq('belirteç: geçerli', (int) (HesapKurtarma::resetTokenAdmin($t1)['id'] ?? 0), $ids['a']);

    // E-postayla yeni istek → eski belirteç geçersiz; maske yazılan adresin maskesi
    $r2 = HesapKurtarma::requestReset('HKA' . $pid . '@Example.com', '198.51.100.2');
    $m2 = $yeniPostalar();
    $t2 = $linkT($m2[0][2] ?? '', 'parola-yenile');
    $eq('yeni istek (e-posta, büyük/küçük harf duyarsız) eski belirteci geçersiz kılar', [$r2['yol'], $r2['gonderilen'], HesapKurtarma::resetTokenAdmin($t1), (int) (HesapKurtarma::resetTokenAdmin($t2)['id'] ?? 0),
        $r2['maske'], str_contains($m2[0][2] ?? '', 'Kullanıcı adınız: ' . $ad('a'))], ['eposta', 1, null, $ids['a'], HesapKurtarma::maskEmail('HKA' . $pid . '@Example.com'), true]);

    // Aynı yanıt: var olmayan e-posta / kullanıcı adı
    $r3 = HesapKurtarma::requestReset('yok' . $pid . '@example.com', '198.51.100.3');
    $r4 = HesapKurtarma::requestReset('hk_yok' . $pid, '198.51.100.3');
    $r5 = HesapKurtarma::requestReset($ad('b'), '198.51.100.3'); // hesap var, e-posta yok → yok gibi
    $eq('aynı yanıt: e-postayla istekte hesap olsun olmasın yazılan adresin maskesi; yok/adressiz hesap kullanıcı adında maske yok', [
        array_keys($r3) === array_keys($r2), $r3['durum'], $r3['maske'], $r3['gonderilen'], $r4['durum'], $r4['maske'], $r5['maske'], $r5['gonderilen'], count($yeniPostalar()),
    ], [true, 'ok', HesapKurtarma::maskEmail('yok' . $pid . '@example.com'), 0, 'ok', null, null, 0, 0]);

    // Süre dolumu
    $db->query('UPDATE admin_password_resets SET expires_at = ? WHERE token_hash = ?', [date('Y-m-d H:i:s', time() - 5), hash('sha256', $t2)]);
    $eq('belirteç: süresi dolunca geçersiz', [HesapKurtarma::resetTokenAdmin($t2), HesapKurtarma::resetPassword($t2, 'Yeni-Parola-9876', 'Yeni-Parola-9876', $ip)['error']], [null, 'gecersiz']);

    // ---------- Yenileme akışı (HTTP): oturumlar kapanır, 2FA korunur ----------
    $sirA = Totp::newSecret();
    $db->update('admins', ['totp_secret' => Totp::encryptSecret($sirA), 'totp_enabled' => 1, 'totp_enabled_at' => Database::now()], 'id = :id', ['id' => $ids['a']]);
    foreach ([1, 2] as $i) {
        $db->insert('admin_sessions', ['admin_id' => $ids['a'], 'token_hash' => hash('sha256', 'hk-oturum-' . $pid . '-' . $i), 'ip' => $ip, 'user_agent' => 'x',
            'created_at' => Database::now(), 'last_seen_at' => Database::now()]);
    }
    HesapKurtarma::requestReset($ad('a'), '198.51.100.4');
    $t3 = $linkT($yeniPostalar()[0][2] ?? '', 'parola-yenile');
    [$k, $o, , $sid] = $istek('GET', $admin . '/parola-yenile?t=' . $t3);
    $eq('yenileme sayfası: geçerli bağlantı formu (kullanıcı adı görünür)', [$k, str_contains($o, $ad('a')), str_contains($o, 'name="t" value="' . $t3 . '"'), str_contains($o, '<script>'), $uyari($o)], [200, true, true, false, false]);
    [$k, $o, , $sid] = $istek('POST', $admin . '/parola-yenile', ['t' => $t3, 'password' => 'kisa', 'password2' => 'kisa'], 0, $sid);
    $eq('yenileme: zayıf parola reddedilir, belirteç tüketilmez', [$k, str_contains($o, 'en az 12'), HesapKurtarma::resetTokenAdmin($t3) !== null], [200, true, true]);
    $yeniParola = 'Yenilenen-Parola-42';
    [$k, , $du] = $istek('POST', $admin . '/parola-yenile', ['t' => $t3, 'password' => $yeniParola, 'password2' => $yeniParola], 0, $sid);
    $rowA = $db->fetch('SELECT password_hash, totp_enabled, totp_secret FROM admins WHERE id = ?', [$ids['a']]);
    $bild = $yeniPostalar();
    $eq('yenileme: parola değişti, tüm oturumlar kapalı, 2FA korunur, bildirim e-postası', [
        $k, str_contains($du['flash'], 'yenilendi'), password_verify($yeniParola, (string) $rowA['password_hash']),
        (int) $db->value('SELECT COUNT(*) FROM admin_sessions WHERE admin_id = ? AND revoked_at IS NULL', [$ids['a']]),
        (int) $rowA['totp_enabled'], Totp::decryptSecret((string) $rowA['totp_secret']) === $sirA,
        count($bild), str_contains($bild[0][1] ?? '', 'Parolanız değiştirildi'), str_contains($bild[0][2] ?? '', $ad('a')),
    ], [302, true, true, 0, 1, true, 1, true, true]);
    [$k, $o] = $istek('GET', $admin . '/parola-yenile?t=' . $t3);
    $eq('yenileme: belirteç tek kullanımlık (ikinci kullanım geçersiz sayfası)', [$k, str_contains($o, 'geçersiz, kullanılmış'), HesapKurtarma::resetPassword($t3, 'Baska-Parola-777', 'Baska-Parola-777', $ip)['ok']], [410, true, false]);
    [, , , $sidG] = $istek('GET', $admin . '/giris', [], 0, '', ['REMOTE_ADDR' => '198.51.100.40']);
    [$k, , $du] = $istek('POST', $admin . '/giris', ['username' => $ad('a'), 'password' => $yeniParola], 0, $sidG, ['REMOTE_ADDR' => '198.51.100.40']);
    $eq('yenileme sonrası giriş: yeni parola + 2FA yine istenir', [$k, $du['giris'], $du['bekleyen']], [302, false, true]);
    $eq('işlem kaydı: parola_yenilendi (hedef, ua; parola yazılmaz)', [
        (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'parola_yenilendi' AND admin_id = ? AND target = ? AND ua = 'Chrome · Windows'", [$ids['a'], 'yönetici: ' . $ad('a')]),
        (int) $db->value('SELECT COUNT(*) FROM audit_log WHERE detail LIKE ? OR changes LIKE ? OR detail LIKE ?', ['%' . $yeniParola . '%', '%' . $yeniParola . '%', '%' . $t3 . '%']),
    ], [1, 0]);

    // ---------- HTTP: giriş ekranı bağlantısı, aynı yanıt ve süre ----------
    [$k, $o] = $istek('GET', $admin . '/giris');
    [$k2, $o2] = $istek('GET', $admin . '/parola-unuttum');
    $eq('giriş ekranında "Parolamı unuttum"; form oturumsuz açılır', [$k, str_contains($o, $admin . '/parola-unuttum'), $k2, str_contains($o2, 'name="kimlik"'), $uyari($o2)], [200, true, 200, true, false]);
    [$kV, $oV, $dV] = $istek('POST', $admin . '/parola-unuttum', ['kimlik' => 'hkd' . $pid . '@example.org'], 0, '', ['REMOTE_ADDR' => '198.51.100.60']);
    [$kY, $oY, $dY] = $istek('POST', $admin . '/parola-unuttum', ['kimlik' => 'hkyok' . $pid . '@example.org'], 0, '', ['REMOTE_ADDR' => '198.51.100.61']);
    $yV = str_replace(HesapKurtarma::maskEmail('hkd' . $pid . '@example.org'), 'MASKE', $alert($oV));
    $yY = str_replace(HesapKurtarma::maskEmail('hkyok' . $pid . '@example.org'), 'MASKE', $alert($oY));
    $eq('HTTP aynı yanıt (e-posta var/yok): metin aynı, ikisi de ≥ 0,7 sn', [$kV, $kY, $yV !== '' && $yV === $yY, str_contains($yV, 'MASKE'), $dV['sure'] >= 0.7, $dY['sure'] >= 0.7, count($yeniPostalar())],
        [200, 200, true, true, true, true, 1]);
    [, $oK] = $istek('POST', $admin . '/parola-unuttum', ['kimlik' => $ad('d')], 0, '', ['REMOTE_ADDR' => '198.51.100.62']);
    [, $oKy] = $istek('POST', $admin . '/parola-unuttum', ['kimlik' => 'hk_yokhttp' . $pid], 0, '', ['REMOTE_ADDR' => '198.51.100.63']);
    $yeniPostalar();
    $eq('HTTP kullanıcı adıyla (D2): maske gösterilmez, genel mesaj; var olan ve olmayan kullanıcı adında metin aynı', [
        str_contains($alert($oK), HesapKurtarma::maskEmail('hkd' . $pid . '@example.org')), str_contains($alert($oK), 'Bu kullanıcı adıyla kayıtlı'),
        $alert($oK) !== '' && $alert($oK) === $alert($oKy)], [false, true, true]);

    // ---------- Hız sınırı ----------
    // Hesap başına (c): 3 e-posta, 4. istek sessizce gönderilmez (yanıt aynı); aynı kimlikle 4. istek "limit".
    $sonuclar = [];
    foreach (['198.51.100.70', '198.51.100.71', '198.51.100.72'] as $i => $ipx) {
        $sonuclar[] = HesapKurtarma::requestReset($ad('c'), $ipx)['gonderilen'];
    }
    $r = HesapKurtarma::requestReset('hkc' . $pid . '@example.com', '198.51.100.73');
    $eq('hız sınırı: hesap başına 15 dk\'da 3 e-posta; aşınca yanıt aynı, gönderim yok', [$sonuclar, $r['durum'], $r['gonderilen'], $r['maske'], count($yeniPostalar())],
        [[1, 1, 1], 'ok', 0, HesapKurtarma::maskEmail('hkc' . $pid . '@example.com'), 3]);
    // D2: kimlik başına sınır aşılınca da yanıt normal yanıtla aynı ("ok", aynı anahtarlar, aynı maske kuralı); e-posta sessizce gönderilmez.
    $rC4 = HesapKurtarma::requestReset($ad('c'), '198.51.100.74');
    $rHic = [];
    foreach (['198.51.100.75', '198.51.100.76', '198.51.100.77', '198.51.100.78'] as $ipx) {
        $rHic[] = HesapKurtarma::requestReset('hk_hic' . $pid, $ipx);
    }
    $rE = [];
    foreach (['198.51.100.79', '198.51.100.80', '198.51.100.81', '198.51.100.82'] as $ipx) {
        $rE[] = HesapKurtarma::requestReset('hkc' . $pid . '@example.com', $ipx); // c: 1 (yukarıda) + 4 → 3. istekten sonrası kimlik sınırı
    }
    $eq('hız sınırı (D2): aynı kimlikle 4. istek de "ok" yanıtı (gönderim yok); var olan/olmayan kimlikte aynı', [
        [$rC4['durum'], $rC4['maske'], $rC4['gonderilen'], array_keys($rC4) === array_keys($r1)],
        array_map(static fn ($x) => [$x['durum'], $x['maske'], $x['gonderilen']], $rHic),
        array_map(static fn ($x) => [$x['durum'], $x['maske']], $rE), count($yeniPostalar()),
        (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'parola_yenileme_sinir' AND detail LIKE ?", ['%kimlik başına%']) >= 4,
    ], [
        ['ok', null, 0, true],
        array_fill(0, 4, ['ok', null, 0]),
        array_fill(0, 4, ['ok', HesapKurtarma::maskEmail('hkc' . $pid . '@example.com')]), 0, true,
    ]);
    $ipSonuc = [];
    for ($i = 0; $i < 6; $i++) {
        $ipSonuc[] = HesapKurtarma::requestReset('hk_ipdeneme' . $i . '_' . $pid, '198.51.100.90')['durum'];
    }
    $eq('hız sınırı: IP başına 15 dk\'da 5 istek', $ipSonuc, ['ok', 'ok', 'ok', 'ok', 'ok', 'limit']);
    [$k, $o] = $istek('POST', $admin . '/parola-unuttum', ['kimlik' => 'hk_baska' . $pid], 0, '', ['REMOTE_ADDR' => '198.51.100.90']);
    $eq('hız sınırı: HTTP uyarısı', [$k, str_contains($o, 'çok fazla istek')], [200, true]);

    // ---------- E-posta değişikliği ----------
    $cEski = 'hkc' . $pid . '@example.com';
    $cYeni = 'hkc-yeni' . $pid . '@example.net';
    [$k, , $du] = $istek('POST', $admin . '/profil/eposta', ['yeni_eposta' => $cYeni, 'parola' => 'yanlis-parola'], $ids['c'], '', ['REMOTE_ADDR' => '198.51.100.100']);
    $eq('e-posta değişikliği: hatalı parolayla istek yok', [$k, str_contains($du['flash'], 'Parola hatalı'), (int) $db->value('SELECT COUNT(*) FROM admin_email_changes WHERE admin_id = ?', [$ids['c']])], [302, true, 0]);
    [$k, , $du] = $istek('POST', $admin . '/profil/eposta', ['yeni_eposta' => $cYeni, 'parola' => $parola], $ids['c'], '', ['REMOTE_ADDR' => '198.51.100.100']);
    $pm = $yeniPostalar();
    $alicilar = array_column($pm, 0);
    sort($alicilar);
    $eski = array_values(array_filter($pm, static fn ($p) => $p[0] === $cEski))[0] ?? ['', '', ''];
    $yeniP = array_values(array_filter($pm, static fn ($p) => $p[0] === $cYeni))[0] ?? ['', '', ''];
    $tEski = $linkT($eski[2], 'eposta-onay');
    $tYeni = $linkT($yeniP[2], 'eposta-onay');
    $sorted = [$cEski, $cYeni];
    sort($sorted);
    $eq('e-posta değişikliği: onay MEVCUT adrese + doğrulama yeni adrese; adres henüz değişmedi', [
        $k, str_contains($du['flash'], 'mevcut adresinize'), $alicilar, strlen($tEski), strlen($tYeni), str_contains($eski[2], $ad('c')),
        str_contains($eski[2], HesapKurtarma::maskEmail($cYeni)), !str_contains($eski[2], $cYeni), (string) $db->value('SELECT email FROM admins WHERE id = ?', [$ids['c']]),
    ], [302, true, $sorted, 64, 64, true, true, true, $cEski]);
    [$k, $o] = $istek('GET', $admin . '/eposta-onay?t=' . $tYeni);
    $eq('onay sayfası (GET) yalnız özet gösterir, onay vermez', [$k, str_contains($o, 'Onaylıyorum'), str_contains($o, HesapKurtarma::maskEmail($cYeni)),
        $db->value('SELECT new_confirmed_at FROM admin_email_changes WHERE admin_id = ? AND cancelled_at IS NULL', [$ids['c']])], [200, true, true, null]);
    [$k, $o] = $istek('POST', $admin . '/eposta-onay', ['t' => $tYeni, 'islem' => 'onayla']);
    $eq('yalnız yeni adres onayı yetmez (mevcut adres onayı gerekir)', [$k, str_contains($o, 'mevcut adresinize gönderilen'), (string) $db->value('SELECT email FROM admins WHERE id = ?', [$ids['c']])], [200, true, $cEski]);
    [$k, $o] = $istek('POST', $admin . '/eposta-onay', ['t' => $tEski, 'islem' => 'onayla']);
    $bild = $yeniPostalar();
    $eq('mevcut adres da onaylayınca adres değişir; eski adrese bildirim; kayıtta adresler maskeli', [
        $k, str_contains($o, 'E-posta adresiniz değiştirildi'), (string) $db->value('SELECT email FROM admins WHERE id = ?', [$ids['c']]),
        array_column($bild, 0), str_contains($bild[0][1] ?? '', 'değiştirildi'),
        (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'eposta_degisti' AND admin_id = ? AND changes LIKE ?", [$ids['c'], '%' . HesapKurtarma::maskEmail($cYeni) . '%']),
        (int) $db->value('SELECT COUNT(*) FROM audit_log WHERE changes LIKE ? OR detail LIKE ?', ['%' . $cYeni . '%', '%' . $cYeni . '%']),
    ], [200, true, $cYeni, [$cEski], true, 1, 0]);
    [$k, $o] = $istek('POST', $admin . '/eposta-onay', ['t' => $tEski, 'islem' => 'onayla']);
    $eq('onay bağlantısı tek kullanımlık', [$k, str_contains($o, 'geçersiz')], [410, true]);

    // Bağlantıdan iptal (mevcut adres sahibi "ben yapmadım")
    $r = HesapKurtarma::requestEmailChange(['id' => $ids['d'], 'username' => $ad('d'), 'email' => 'hkd' . $pid . '@example.org', 'role' => 'hesap'], 'saldirgan' . $pid . '@example.com', '198.51.100.101');
    $pm = $yeniPostalar();
    $tD = $linkT((array_values(array_filter($pm, static fn ($p) => $p[0] === 'hkd' . $pid . '@example.org'))[0] ?? ['', '', ''])[2], 'eposta-onay');
    $tDy = $linkT((array_values(array_filter($pm, static fn ($p) => $p[0] === 'saldirgan' . $pid . '@example.com'))[0] ?? ['', '', ''])[2], 'eposta-onay');
    [$k, $o] = $istek('POST', $admin . '/eposta-onay', ['t' => $tD, 'islem' => 'iptal']);
    $eq('mevcut adres sahibi iptal eder; yeni adres onayı artık geçersiz', [$r['ok'], $k, str_contains($o, 'iptal edildi'), HesapKurtarma::confirmEmailChange($tDy)['ok'],
        (string) $db->value('SELECT email FROM admins WHERE id = ?', [$ids['d']])], [true, 200, true, false, 'hkd' . $pid . '@example.org']);

    // Mevcut adres yok: içerik editörü başlatamaz; tam yönetici başlatır (yalnız yeni adres doğrulanır)
    [$k, , $du] = $istek('POST', $admin . '/profil/eposta', ['yeni_eposta' => 'hkb' . $pid . '@example.com', 'parola' => $parola], $ids['b'], '', ['REMOTE_ADDR' => '198.51.100.102']);
    $eq('adres yoksa içerik editörü değiştiremez', [$k, str_contains($du['flash'], 'tam yönetici'), (int) $db->value('SELECT COUNT(*) FROM admin_email_changes WHERE admin_id = ?', [$ids['b']]), count($yeniPostalar())], [302, true, 0, 0]);
    [$k, $o] = $istek('GET', $admin . '/profil', [], $ids['b'], '', ['REMOTE_ADDR' => '198.51.100.102']);
    $eq('profil (adressiz içerik editörü): form yerine bilgi', [$k, str_contains($o, 'name="yeni_eposta"'), str_contains($o, 'Yöneticiler'), $uyari($o)], [200, false, true, false]);
    $r = HesapKurtarma::requestEmailChange(['id' => $ids['e'], 'username' => $ad('e'), 'email' => '', 'role' => 'admin'], 'hke' . $pid . '@example.com', '198.51.100.103');
    $pm = $yeniPostalar();
    $tE = $linkT($pm[0][2] ?? '', 'eposta-onay');
    $c = HesapKurtarma::confirmEmailChange($tE);
    $eq('adres yoksa tam yönetici: yalnız yeni adres doğrulamasıyla kaydedilir', [$r['ok'], $r['onayEski'], count($pm), $c['tamam'], (string) $db->value('SELECT email FROM admins WHERE id = ?', [$ids['e']])],
        [true, false, 1, true, 'hke' . $pid . '@example.com']);
    [$k, $o] = $istek('GET', $admin . '/profil', [], $ids['a'], '', ['REMOTE_ADDR' => '198.51.100.104']);
    $eq('profil: e-posta bölümü (2FA açık → kod alanı)', [$k, str_contains($o, 'name="yeni_eposta"'), str_contains($o, 'name="kod"'), $uyari($o)], [200, true, true, false]);

    // ---------- Adres değişince eski adrese gitmiş yenileme bağlantısı geçersiz ----------
    $db->query('DELETE FROM admin_email_changes WHERE admin_id = ?', [$ids['d']]);
    HesapKurtarma::requestReset('hkd' . $pid . '@example.org', '198.51.100.120');
    $tR = $linkT($yeniPostalar()[0][2] ?? '', 'parola-yenile');
    HesapKurtarma::requestEmailChange(['id' => $ids['d'], 'username' => $ad('d'), 'email' => 'hkd' . $pid . '@example.org', 'role' => 'hesap'], 'hkd2' . $pid . '@example.org', '198.51.100.121');
    $pm = $yeniPostalar();
    foreach ($pm as $p) {
        HesapKurtarma::confirmEmailChange($linkT($p[2], 'eposta-onay'));
    }
    $yeniPostalar();
    $eq('e-posta değişince eski adrese gitmiş parola bağlantısı geçersiz', [strlen($tR), (string) $db->value('SELECT email FROM admins WHERE id = ?', [$ids['d']]), HesapKurtarma::resetTokenAdmin($tR)],
        [64, 'hkd2' . $pid . '@example.org', null]);

    // ---------- Yöneticiler ekranı: kendi adresi salt okunur; başkasının adresi doğrulanır, kaydedilir, bildirilir ----------
    $db->update('admins', ['email' => 'hka' . $pid . '@example.com'], 'id = :id', ['id' => $ids['a']]);
    [$k, $o] = $istek('GET', $admin . '/yoneticiler/' . $ids['a'], [], $ids['a'], '', ['REMOTE_ADDR' => '198.51.100.130']);
    $eq('yöneticiler: kendi satırında e-posta salt okunur + Profilim bağlantısı', [$k, (bool) preg_match('/<input type="email"[^>]*readonly/', $o), str_contains($o, 'name="email"'), str_contains($o, '#guv-eposta'), $uyari($o)],
        [200, true, false, true, false]);
    [$k] = $istek('POST', $admin . '/yoneticiler/' . $ids['a'], ['username' => $ad('a'), 'name' => 'Test a', 'email' => 'sizma' . $pid . '@example.com', 'password' => '', 'role' => 'admin', 'is_active' => '1'], $ids['a'], '', ['REMOTE_ADDR' => '198.51.100.130']);
    $eq('yöneticiler: kendi adresi bu ekrandan değişmez', [$k, (string) $db->value('SELECT email FROM admins WHERE id = ?', [$ids['a']])], [302, 'hka' . $pid . '@example.com']);
    $cAdr = (string) $db->value('SELECT email FROM admins WHERE id = ?', [$ids['c']]);
    $gonderC = static fn (string $eposta) => $istek('POST', $admin . '/yoneticiler/' . $ids['c'], ['username' => $ad('c'), 'name' => 'Test c', 'email' => $eposta, 'password' => '', 'role' => 'seo', 'is_active' => '1'], $ids['a'], '', ['REMOTE_ADDR' => '198.51.100.130']);
    [$k, $o] = $gonderC('gecersiz-adres');
    $eq('yöneticiler: geçersiz adres reddedilir', [$k, str_contains($o, 'Geçerli bir e-posta'), (string) $db->value('SELECT email FROM admins WHERE id = ?', [$ids['c']])], [200, true, $cAdr]);
    $db->insert('admin_password_resets', ['admin_id' => $ids['c'], 'token_hash' => hash('sha256', 'hk-c-' . $pid), 'ip' => $ip, 'created_at' => Database::now(), 'expires_at' => date('Y-m-d H:i:s', time() + 600)]);
    HesapKurtarma::requestEmailChange(['id' => $ids['c'], 'username' => $ad('c'), 'email' => $cAdr, 'role' => 'seo'], 'hkc3' . $pid . '@example.net', '198.51.100.132');
    $yeniPostalar();
    $cYeni2 = 'hkc4' . $pid . '@example.net';
    [$k] = $gonderC($cYeni2);
    $bild = $yeniPostalar();
    $eq('yöneticiler: başkasının adresi değişir; eski adrese bildirim; bekleyen belirteçler iptal; kayıtta maskeli eski→yeni', [
        $k, (string) $db->value('SELECT email FROM admins WHERE id = ?', [$ids['c']]), array_column($bild, 0),
        (int) $db->value('SELECT COUNT(*) FROM admin_password_resets WHERE admin_id = ? AND used_at IS NULL', [$ids['c']]),
        HesapKurtarma::pendingEmailChange($ids['c']),
        (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'yonetici_kaydet' AND target = ? AND changes LIKE ? AND changes NOT LIKE ?",
            ['yönetici: ' . $ad('c'), '%' . HesapKurtarma::maskEmail($cYeni2) . '%', '%' . $cYeni2 . '%']),
    ], [302, $cYeni2, [$cAdr], 0, null, 1]);

    // ---------- Belirteçli sayfalar: Referrer-Policy korunur ----------
    [, $o] = $istek('GET', $admin . '/parola-yenile?t=' . str_repeat('0', 64));
    $eq('belirteçli sayfa: <meta name="referrer" content="no-referrer">', str_contains($o, '<meta name="referrer" content="no-referrer">'), true);
    [, $o] = $istek('GET', $admin . '/giris');
    $eq('diğer sayfalarda referrer meta yok', str_contains($o, 'name="referrer"'), false);

    // ---------- İşlem kaydı: süzgeçler, saklama, CSV ----------
    $db->query("DELETE FROM audit_log WHERE action = 'hk_test'");
    $simdi = time();
    foreach ([0 => 0, 1 => 3, 2 => 20, 3 => 60, 4 => 200] as $i => $gun) {
        $db->insert('audit_log', ['admin_id' => $i < 2 ? $ids['a'] : $ids['c'], 'action' => 'hk_test', 'detail' => $i === 4 ? '=HYPERLINK("http://x")' : 'deneme ' . $i,
            'target' => $i === 2 ? 'sayfa: hakkimizda' : '', 'ip' => '203.0.113.' . $i, 'ua' => 'Chrome · Windows', 'created_at' => date('Y-m-d H:i:s', $simdi - $gun * 86400 - 60 * ($gun > 0 ? 1 : 0))]);
    }
    $say = static function (array $get) use ($db): int {
        $eskiGet = $_GET;
        $_GET = $get + ['islem' => 'hk_test'];
        $f = AuditController::filters(new Request());
        $_GET = $eskiGet;
        [$w, $p] = AuditController::where($f);
        return (int) $db->value('SELECT COUNT(*) FROM audit_log l' . $w, $p);
    };
    $eq('işlem kaydı: hızlı aralıklar (bugün, 1 hafta, 1 ay, 3 ay, tümü), özel aralık, yönetici, hedefte arama', [
        $say(['aralik' => 'bugun']), $say(['aralik' => '1h']), $say(['aralik' => '1a']), $say(['aralik' => '3a']), $say(['aralik' => 'tumu']), $say([]),
        $say(['bas' => date('Y-m-d', $simdi - 70 * 86400), 'bit' => date('Y-m-d', $simdi - 10 * 86400)]), $say(['yonetici' => (string) $ids['a']]),
        $say(['ara' => 'hakkimizda']), $say(['aralik' => 'gecersiz', 'bas' => '2026-13-40']),
    ], [1, 2, 3, 4, 5, 5, 2, 2, 1, 5]);
    [$k, $o] = $istek('GET', $admin . '/islem-kaydi?islem=hk_test&aralik=1a', [], $ids['a'], '', ['REMOTE_ADDR' => '198.51.100.110']);
    $eq('işlem kaydı ekranı: aralık düğmeleri, hedef, tarayıcı, CSV ve saklama (tam yönetici)', [$k, substr_count($o, '<code>hk_test</code>'), str_contains($o, 'aria-current="true">Son 1 ay'),
        str_contains($o, 'sayfa: hakkimizda'), str_contains($o, 'Chrome · Windows'), str_contains($o, 'islem-kaydi/disa-aktar'), str_contains($o, 'name="saklama"'), $uyari($o)],
        [200, 3, true, true, true, true, true, false]);

    // CSV: yalnız tam yönetici
    [$k, $o] = $istek('GET', $admin . '/islem-kaydi/disa-aktar?islem=hk_test', [], $ids['a'], '', ['REMOTE_ADDR' => '198.51.100.110']);
    $satirlar = array_values(array_filter(explode("\r\n", $o), static fn ($s) => $s !== ''));
    $eq('CSV (tam yönetici): BOM, başlık, 5 satır, formül kaçışı', [in_array($k, [0, 200], true), str_starts_with($o, "\xEF\xBB\xBF"), str_contains($satirlar[0] ?? '', '"Tarih";"Yönetici";"İşlem"'), count($satirlar) - 1,
        str_contains($o, '"\'=HYPERLINK(""http://x"")"')], [true, true, true, 5, true]);
    $db->update('admins', ['role' => 'seo'], 'id = :id', ['id' => $ids['e']]);
    [$k, $o, $du] = $istek('GET', $admin . '/islem-kaydi/disa-aktar?islem=hk_test', [], $ids['e'], '', ['REMOTE_ADDR' => '198.51.100.111']);
    $eq('CSV: tam yönetici olmayan indiremez', [$k, str_contains($o, 'hk_test'), str_contains($du['flash'], 'yetkiniz yok')], [302, false, true]);

    // Saklama süresi: ayar + silme
    [$k] = $istek('POST', $admin . '/islem-kaydi/saklama', ['saklama' => '30'], $ids['e'], '', ['REMOTE_ADDR' => '198.51.100.111']);
    Settings::flush();
    $eq('saklama: tam yönetici olmayan değiştiremez', [$k, IslemKaydi::saklamaGun()], [302, 730]);
    [$k, , $du] = $istek('POST', $admin . '/islem-kaydi/saklama', ['saklama' => '90'], $ids['a'], '', ['REMOTE_ADDR' => '198.51.100.110']);
    Settings::flush();
    $eq('saklama: tam yönetici 90 gün seçer; değişiklik kaydı eski→yeni', [$k, IslemKaydi::saklamaGun(),
        (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'ayar' AND target = 'ayar: audit_saklama_gun' AND changes LIKE ?", ['%730 gün%90 gün%'])], [302, 90, 1]);
    [$k] = $istek('POST', $admin . '/islem-kaydi/saklama', ['saklama' => '45'], $ids['a'], '', ['REMOTE_ADDR' => '198.51.100.110']);
    Settings::flush();
    $eq('saklama: geçersiz değer reddedilir', IslemKaydi::saklamaGun(), 90);
    $silinen = IslemKaydi::temizle($db);
    $eq('saklama silmesi: 90 günden eski kayıt silinir, yenileri kalır', [$silinen >= 1, (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'hk_test'")], [true, 4]);
    $eq('saklama: 30 gün → 60 günlük kayıt da silinir; süresiz (0) hiçbir şey silmez', [IslemKaydi::temizle($db, 30) >= 1, IslemKaydi::temizle($db, 0), (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'hk_test'")],
        [true, 0, 3]);
    Settings::set('audit_saklama_gun', '730');
    $eq('migration 0043: ayar ve sütunlar', [Settings::get('audit_saklama_gun'), (int) $db->value("SELECT COUNT(*) FROM settings WHERE skey = 'audit_saklama_gun' AND label = ''")], ['730', 1]);

    // Yetki: giriş öncesi yollar herkese açık, dışa aktarma/saklama yalnız tam yönetici
    $eq('yetki: yol izinleri', [App\Core\Yetki::yolIzni('parola-unuttum'), App\Core\Yetki::yolIzni('parola-yenile'), App\Core\Yetki::yolIzni('eposta-onay'),
        App\Core\Yetki::yolIzni('islem-kaydi/disa-aktar'), App\Core\Yetki::yolIzni('islem-kaydi/saklama'), App\Core\Yetki::yolIzni('profil/eposta')], [null, null, null, 'admin', 'admin', null]);
} finally {
    foreach (glob($sdir . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($sdir);
    foreach (array_diff(glob($posta . '/*.eml') ?: [], $onceki) as $f) {
        @unlink($f);
    }
    $in = implode(',', array_map('intval', $ids));
    $db->query("DELETE FROM audit_log WHERE action = 'hk_test'");
    $db->query('DELETE FROM admin_sessions WHERE admin_id IN (' . $in . ')');
    $db->query('DELETE FROM admin_password_resets WHERE admin_id IN (' . $in . ')');
    $db->query('DELETE FROM admin_email_changes WHERE admin_id IN (' . $in . ')');
    $db->query('DELETE FROM admins WHERE id IN (' . $in . ')');
    $db->query("DELETE FROM login_attempts WHERE ip LIKE '198.51.100.%' OR ip = ?", [$ip]);
    unset($GLOBALS['__hk_admin']);
}
