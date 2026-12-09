<?php
declare(strict_types=1);

/**
 * Hesap ve arama uçlarına farklı yazımla (yüzde kodlaması, çift eğik çizgi, büyük harf, kodlanmış eğik çizgi) gelen istek hesaba
 * ulaşmaz: GET/HEAD 301, diğer yöntemler 308 ile tekil adrese gider. Tekil adreste hesap uçlarının dakikalık sınırı
 * (ToolController::POST_SINIRI) istemci başınadır, yazımdan bağımsızdır: kodlanmış yazım sınırı aşmaya ya da sayacı boşa
 * harcatmaya yaramaz. Her istek index.php'yi ayrı bir süreçte çalıştırır (test veritabanı; hız sınırı testte açılır).
 * dev/test-araclar.php yükler ($eq).
 */

use App\Controllers\ToolController;
use App\Core\App;
use App\Core\Config;
use App\Core\RateLimit;

if (!Config::isTest()) {
    return;
}

$kyKok = dirname(__DIR__, 2);
$kyDir = sys_get_temp_dir() . '/kodlanmis-yol-' . getmypid();
@mkdir($kyDir, 0700);
$kyBetik = $kyDir . '/istek.php';
file_put_contents($kyBetik, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["QUERY_STRING"] = (string) parse_url("http://x" . $o["u"], PHP_URL_QUERY);
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = $o["ip"]; $_SERVER["HTTP_USER_AGENT"] = "kodlanmis-yol-testi";
parse_str($_SERVER["QUERY_STRING"], $_GET);
$_POST = $o["p"];
register_shutdown_function(static function (): void { echo "\n@@KOD:" . (int) http_response_code(); });
require ' . var_export($kyKok . '/index.php', true) . ';
');
/** @return array{0: int, 1: string} [durum kodu, gövde] */
$kyIstek = static function (string $m, string $u, string $ip, array $p = []) use ($kyBetik): array {
    $j = $kyBetik . '.' . bin2hex(random_bytes(4)) . '.json';
    file_put_contents($j, json_encode(['m' => $m, 'u' => $u, 'ip' => $ip, 'p' => (object) $p]));
    $cmd = 'MUHASEBE_TEST_HIZ_SINIRI=1 ' . escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '')
        . ' ' . escapeshellarg($kyBetik) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    $kod = preg_match('/\n@@KOD:(\d+)\s*$/', $out, $mm) ? (int) $mm[1] : 0;
    return [$kod, $mm ? substr($out, 0, (int) strrpos($out, "\n@@KOD:")) : $out];
};
$kySayac = static fn (string $ip): string => RateLimit::klasor() . '/rl_' . hash_hmac('sha256', 'arac-hesap:' . ToolController::istemciAnahtari($ip),
    (string) Config::get('app_key', 'x')) . '.json';
$kyDoldur = static function (string $ip, int $n) use ($kySayac): void {
    file_put_contents($kySayac($ip), json_encode(array_fill(0, $n, time())));
};
$kySayi = static fn (string $ip): int => is_file($kySayac($ip)) ? count((array) json_decode((string) file_get_contents($kySayac($ip)), true)) : 0;

$kyHesap = '/araclar/kdv-hesaplama';
$kyPost = ['tutar' => '1000', 'oran' => '20', 'tip' => 'haric'];
$kyYazimlar = ['/%61raclar/kdv-hesaplama', '/araclar/%6Bdv-hesaplama', '//araclar/kdv-hesaplama', '/araclar//kdv-hesaplama',
    '/ARACLAR/kdv-hesaplama', '/araclar%2Fkdv-hesaplama', '/araclar/kdv%2Dhesaplama', '/index.php/araclar/kdv-hesaplama'];

try {
    // Tekil biçim: yazımların hepsi aynı adrese iner (Location hedefi)
    $eq('kodlanmış yol: yazımların tekil biçimi hesap adresi', array_values(array_unique(array_map([App::class, 'canonicalPath'], $kyYazimlar))), [$kyHesap]);

    // 1) Yeni istemci: kodlanmış yazımlar hesaba ulaşmaz (POST 308, GET 301), sayaç artmaz; tekil adres hesaplar
    $ip = '198.51.100.71';
    @unlink($kySayac($ip));
    $kodlar = [];
    foreach ($kyYazimlar as $u) {
        $kodlar['POST ' . $u] = $kyIstek('POST', $u, $ip, $kyPost)[0];
        $kodlar['GET ' . $u] = $kyIstek('GET', $u . '?tutar=1000&oran=20', $ip)[0];
    }
    $kodlar['HEAD /%61rama'] = $kyIstek('HEAD', '/%61rama?q=kdv', $ip)[0];
    $kodlar['GET //arama'] = $kyIstek('GET', '//arama?q=kdv', $ip)[0];
    $kodlar['POST /g%6Fm'] = $kyIstek('POST', '/g%6Fm/kdv-hesaplama', $ip, $kyPost)[0];
    [$kTekil, $oTekil] = $kyIstek('POST', $kyHesap, $ip, $kyPost);
    $beklenen = [];
    foreach ($kyYazimlar as $u) {
        $beklenen['POST ' . $u] = 308;
        $beklenen['GET ' . $u] = 301;
    }
    $beklenen += ['HEAD /%61rama' => 301, 'GET //arama' => 301, 'POST /g%6Fm' => 308];
    $eq('kodlanmış yol: hesap/arama/gömme uçlarına farklı yazım yönlendirilir (hesap yapılmaz)', $kodlar, $beklenen);
    $eq('kodlanmış yol: yönlendirmeler sayacı harcamaz; tekil POST hesaplar ve sayılır', [$kTekil, $kySayi($ip),
        str_contains($oTekil, '1.200')], [200, 1, true]);

    // 2) Sınır dolu istemci: tekil adres 429; kodlanmış yazımlar da hesaba ulaşmaz (yönlendirilir), sınırı atlatamaz
    $ip = '198.51.100.72';
    $kyDoldur($ip, ToolController::POST_SINIRI);
    $sonuc = [
        $kyIstek('POST', $kyHesap, $ip, $kyPost)[0],
        $kyIstek('GET', $kyHesap . '?tutar=1000&oran=20', $ip)[0],
        $kyIstek('POST', '/%61raclar/kdv-hesaplama', $ip, $kyPost)[0],
        $kyIstek('POST', '//araclar/kdv-hesaplama', $ip, $kyPost)[0],
        $kyIstek('GET', '/%61raclar/kdv-hesaplama?tutar=1000&oran=20', $ip)[0],
        $kyIstek('POST', '/gom/kdv-hesaplama', $ip, $kyPost)[0],
        $kySayi($ip),
    ];
    $eq('kodlanmış yol: sınır dolunca tekil adres 429, kodlanmış yazım yönlendirilir (sınır atlanmaz)', $sonuc,
        [429, 429, 308, 308, 301, 429, ToolController::POST_SINIRI]);

    // 3) IPv6: aynı /64 içinde adres değiştirmek de sınırı aşmaz (anahtar önektir, yazımdan ve adresin son 64 bitinden bağımsız)
    $kyDoldur('2001:db8:5:6::1', ToolController::POST_SINIRI);
    $eq('kodlanmış yol: IPv6 aynı /64 başka adres de 429', $kyIstek('POST', $kyHesap, '2001:db8:5:6:abcd::99', $kyPost)[0], 429);

    // 4) Parametresiz sayfa GET'i ve kodlanmış Türkçe karakterli adres yönlendirilmez (döngü yok)
    $eq('kodlanmış yol: tekil sayfa 200, Türkçe kodlama yönlendirilmez', [$kyIstek('GET', $kyHesap, '198.51.100.73')[0],
        $kyIstek('GET', '/araclar/%C3%A7ok', '198.51.100.73')[0]], [200, 404]);
} finally {
    foreach (['198.51.100.71', '198.51.100.72', '198.51.100.73', '2001:db8:5:6::1'] as $ip) {
        @unlink($kySayac($ip));
    }
    @unlink($kyBetik);
    @rmdir($kyDir);
}
