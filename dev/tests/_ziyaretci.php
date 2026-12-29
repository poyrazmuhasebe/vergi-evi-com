<?php
declare(strict_types=1);

/**
 * Çerezsiz ziyaretçi kaydı ve paneli ("Ziyaretçi paneli"; App\Core\Ziyaretci\*, migration 0074).
 * Kapsam: UA/bot/referrer çözümleme, tekil özet günlük değişir, kayıt kapsamı (HTML sayfa; panel, JSON uçları, HEAD hariç; sorgu dizesi
 * ve tam referrer yazılmaz), ayar kapalıyken kayıt yok, süre bütçesi (< 2 ms), kuyruk → veritabanı aktarımı, IPv6, konum (yerel ikili
 * dosya; yoksa bilinmiyor), toplamlar, 30 gün silme + toplamlar korunur, yetki ('ayar'), audit, XSS (UA, yol), CSV yok, aç/kapa.
 * dev/test-araclar.php yükler; $eq kullanılabilir.
 */

use App\Controllers\Admin\ZiyaretcilerController;
use App\Core\Config;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Yetki;
use App\Core\Ziyaretci\Cozumleyici;
use App\Core\Ziyaretci\Depo;
use App\Core\Ziyaretci\GeoIp;
use App\Core\Ziyaretci\Grafik;
use App\Core\Ziyaretci\Kayit;
use App\Core\Ziyaretci\Rapor;

// ---------- 1) UA ve bot çözümleme ----------
$zyUa = [
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36' => ['masaustu', 'Chrome', 'Windows', ''],
    'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1' => ['mobil', 'Safari', 'iOS', ''],
    'Mozilla/5.0 (iPad; CPU OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1' => ['tablet', 'Safari', 'iPadOS', ''],
    'Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/26.0 Chrome/122.0.0.0 Mobile Safari/537.36' => ['mobil', 'Samsung Internet', 'Android', ''],
    'Mozilla/5.0 (Linux; Android 13; SM-X710) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36' => ['tablet', 'Chrome', 'Android', ''],
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0' => ['masaustu', 'Edge', 'Windows', ''],
    'Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0' => ['masaustu', 'Firefox', 'Linux', ''],
    'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Safari/605.1.15' => ['masaustu', 'Safari', 'macOS', ''],
    'Mozilla/5.0 (Linux; Android 6.0.1; Nexus 5X Build/MMB29P) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.6778.69 Mobile Safari/537.36 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)' => ['bot', 'Chrome', 'Android', 'Googlebot'],
    'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)' => ['bot', 'Diğer', 'Diğer', 'GPTBot (OpenAI)'],
    'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; ClaudeBot/1.0; +claudebot@anthropic.com)' => ['bot', 'Diğer', 'Diğer', 'Claude (Anthropic)'],
    'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)' => ['bot', 'Diğer', 'Diğer', 'Bingbot'],
    'Mozilla/5.0 (compatible; AhrefsBot/7.0; +http://ahrefs.com/robot/)' => ['bot', 'Diğer', 'Diğer', 'AhrefsBot'],
    'curl/8.5.0' => ['bot', 'Diğer', 'Diğer', 'Betik / HTTP istemcisi'],
    'python-requests/2.31.0' => ['bot', 'Diğer', 'Diğer', 'Betik / HTTP istemcisi'],
    'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/120.0.0.0 Safari/537.36' => ['bot', 'Chrome', 'Linux', 'Başsız tarayıcı'],
    'FooCrawler/3.1 (+https://example.org)' => ['bot', 'Diğer', 'Diğer', 'Diğer bot'],
    '' => ['bot', '', '', 'Tarayıcı kimliği yok'],
];
$zyGel = [];
foreach ($zyUa as $ua => $_) {
    $zyGel[$ua] = array_values(Cozumleyici::ua($ua));
}
$eq('ziyaretçi UA: cihaz/tarayıcı/OS/bot (18 örnek)', $zyGel, $zyUa);
$eq('ziyaretçi UA: dil başlığı olmayan "tarayıcı" otomasyon sayılır; bilinen bot adı korunur', [
    Cozumleyici::ua('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', false)['bot'],
    Cozumleyici::ua('Mozilla/5.0 (compatible; bingbot/2.0)', false)['bot'],
], ['Dil başlığı yok (otomasyon)', 'Bingbot']);

// Referrer: yalnız alan adı + motor; sorgu, yol, kendi site, geçersiz
$eq('ziyaretçi kaynak: alan adı + motor, sorgu/yol atılır, iç gezinti boş, geçersiz boş', [
    Cozumleyici::kaynak('https://www.google.com.tr/search?q=kdv+hesaplama&email=ali@ornek.com', 'alanadi.com'),
    Cozumleyici::kaynak('https://alanadi.com/araclar?x=1', 'alanadi.com'),
    Cozumleyici::kaynak('https://www.alanadi.com/x', 'alanadi.com:443'),
    Cozumleyici::kaynak('android-app://com.google.android.googlequicksearchbox/', 'alanadi.com'),
    Cozumleyici::kaynak('https://chatgpt.com/c/abc', 'alanadi.com'),
    Cozumleyici::kaynak('https://yandex.com.tr/search/?text=asgari', 'alanadi.com'),
    Cozumleyici::kaynak('https://forum.ornek.org/konu/12?token=GIZLI-DEGER', 'alanadi.com'),
    Cozumleyici::kaynak('javascript:alert(1)', 'alanadi.com'),
    Cozumleyici::kaynak('https://"><script>/', 'alanadi.com'),
    Cozumleyici::kaynak('', 'alanadi.com'),
], [['google.com.tr', 'Google'], ['', ''], ['', ''], ['com.google.android.googlequicksearchbox', 'Google'], ['chatgpt.com', 'ChatGPT'],
    ['yandex.com.tr', 'Yandex'], ['forum.ornek.org', ''], ['', ''], ['', ''], ['', '']]);

// ---------- 2) Çerezsiz tekil özet: aynı gün aynı, gün değişince farklı; tuz imhası ----------
$zyDizin = Kayit::dizin();
@mkdir($zyDizin, 0770, true);
$zyTemizle = static function () use ($zyDizin): void {
    foreach (array_merge(glob($zyDizin . '/kuyruk-*') ?: [], glob($zyDizin . '/tuz-*') ?: []) as $f) {
        @unlink($f);
    }
};
$zyTemizle();
$zyBugun = date('Y-m-d');
$zyDun = date('Y-m-d', strtotime('-1 day'));
// Özet UA-ailesine (tarayıcı + ana sürüm | OS | cihaz) dayanır; farklı tarayıcı farklı özet verir
$zyUa1 = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
$zyUa2 = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:133.0) Gecko/20100101 Firefox/133.0';
$zyO1 = Kayit::ozet('203.0.113.7', $zyUa1, $zyBugun);
$eq('ziyaretçi özet: 16 onaltılık; aynı gün aynı; IP/UA/gün değişince farklı; IP özetin içinde geçmez', [
    (bool) preg_match('/^[0-9a-f]{16}$/', $zyO1), $zyO1 === Kayit::ozet('203.0.113.7', $zyUa1, $zyBugun), $zyO1 === Kayit::ozet('203.0.113.8', $zyUa1, $zyBugun),
    $zyO1 === Kayit::ozet('203.0.113.7', $zyUa2, $zyBugun), $zyO1 === Kayit::ozet('203.0.113.7', $zyUa1, $zyDun),
    $zyO1 === substr(hash('sha256', '203.0.113.7|' . $zyUa1), 0, 16), is_file($zyDizin . '/tuz-' . $zyBugun), strlen((string) file_get_contents($zyDizin . '/tuz-' . $zyBugun)),
], [true, true, false, false, false, false, true, 32]);
// S4 (KVKK metni "gün bitince imha"): özet istek anında o günün tuzuyla üretilir; aktarım/özet tuza ihtiyaç duymaz → bugünden önceki
// tuzlar tutulmaz. Geçmiş güne tuz üretilirse (gece yarısını aşan istek) hemen silinir; temizlik bugünden eskileri siler.
file_put_contents($zyDizin . '/tuz-2000-01-01', random_bytes(32));
file_put_contents($zyDizin . '/tuz-' . $zyDun, random_bytes(32));
$eq('ziyaretçi tuz: bugünden eskiler (dün dahil) silinir, bugün kalır', [Depo::tuzTemizle(), is_file($zyDizin . '/tuz-2000-01-01'), is_file($zyDizin . '/tuz-' . $zyBugun), is_file($zyDizin . '/tuz-' . $zyDun)], [2, false, true, false]);
@unlink($zyDizin . '/tuz-' . $zyBugun);
file_put_contents($zyDizin . '/tuz-' . $zyDun, random_bytes(32));
Kayit::tuz(date('Y-m-d', strtotime('+1 day'))); // yeni günün ilk tuzu (bellek önbelleği olmayan gün) → öncekiler imha
$eq('ziyaretçi tuz: yeni günün tuzu üretilirken önceki günlerin tuzları silinir', [is_file($zyDizin . '/tuz-' . $zyDun)], [false]);
foreach (glob($zyDizin . '/tuz-*') ?: [] as $f) {
    @unlink($f);
}

// ---------- 3) Kapsam (birim) ----------
$zyAdmin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$eq('ziyaretçi kapsam: sayfalar evet; panel, öneri/numara JSON uçları hayır', [Kayit::kapsamda('/'), Kayit::kapsamda('/araclar/kdv-hesaplama'), Kayit::kapsamda('/olmayan'),
    Kayit::kapsamda($zyAdmin), Kayit::kapsamda($zyAdmin . '/ziyaretciler'), Kayit::kapsamda(strtoupper($zyAdmin) . '/giris'), Kayit::kapsamda('/arama/oneri'),
    Kayit::kapsamda('/kurum-numaralari/numaralar')], [true, true, true, false, false, false, false, false]);

// ---------- 4) Grafik (SVG, kaçışlı) ----------
$zySvg = Grafik::sutun(['<a>', 'b'], ['Seri "x"' => ['zg-g', [3, 10]]], 'Başlık <b>');
$eq('ziyaretçi grafik: SVG, kaçışlı etiket, betiksiz', [str_starts_with($zySvg, '<svg class="zg"'), str_contains($zySvg, '&lt;a&gt;'), str_contains($zySvg, '<a>'),
    str_contains($zySvg, 'Başlık &lt;b&gt;'), (bool) preg_match('/<script|\son\w+=/i', $zySvg), substr_count($zySvg, '<rect')], [true, true, false, true, false, 2]);

// ---------- 5) Konum: dosya yoksa bilinmiyor; küçük CSV'den dönüştürme ve arama (IPv4, IPv6, eşlemeli, özel) ----------
$zyGeoEski = GeoIp::$dizin;
GeoIp::$dizin = sys_get_temp_dir() . '/zy-geo-' . getmypid();
GeoIp::kapat();
$eq('ziyaretçi konum: dosya yoksa bilinmiyor; özel adres yerel ağ', [GeoIp::bul('203.0.113.7'), GeoIp::bul('192.168.1.5'), GeoIp::bul('bozuk'), GeoIp::bilgi()],
    [['', '', ''], ['--', '', 'Yerel ağ'], ['', '', ''], null]);
$zyCsv = GeoIp::$dizin . '-kaynak.csv';
file_put_contents($zyCsv, implode("\n", [
    '0.0.0.0,0.255.255.255,ZZ,ZZ,,,0,0',
    '1.0.0.0,1.0.0.255,OC,AU,Queensland,"South Brisbane",-27.4,153.0',
    '1.0.1.0,1.0.1.255,OC,AU,Queensland,"South Brisbane",-27.4,153.0',
    '78.160.0.0,78.191.255.255,AS,TR,"İstanbul","Kadıköy",41.0,29.0',
    '203.0.113.0,203.0.113.255,AS,TR,Ankara,"Çankaya",39.9,32.8',
    '2a01:4f8::,2a01:4f8:ffff:ffff:ffff:ffff:ffff:ffff,EU,DE,Berlin,Berlin,52.5,13.4',
    '2a02:ff0::,2a02:ff0:0:0:ffff:ffff:ffff:ffff,AS,TR,İzmir,"Karşıyaka",38.4,27.1',
]) . "\n");
$zySay = GeoIp::donustur($zyCsv, GeoIp::$dizin, '2026-12');
$eq('ziyaretçi konum: IPv4 eşlemeli özel adres yerel ağ', GeoIp::bul('::ffff:192.168.1.5'), ['--', '', 'Yerel ağ']);
$eq('ziyaretçi konum: dönüştürme (ardışık aynı konum birleşir) ve arama', [$zySay, GeoIp::bul('1.0.1.9'), GeoIp::bul('78.170.1.1'), GeoIp::bul('203.0.113.200'),
    GeoIp::bul('2a01:4f8:10::1'), GeoIp::bul('2a02:ff0::5'), GeoIp::bul('fd00::1'), GeoIp::bul('::ffff:203.0.113.4'), GeoIp::bul('9.9.9.9'), GeoIp::bul('0.0.0.1'), GeoIp::bilgi()['surum']],
    [['ip4' => 4, 'ip6' => 2, 'konum' => 6], ['AU', 'Queensland', 'South Brisbane'], ['TR', 'İstanbul', 'Kadıköy'], ['TR', 'Ankara', 'Çankaya'],
     ['DE', 'Berlin', 'Berlin'], ['TR', 'İzmir', 'Karşıyaka'], ['--', '', 'Yerel ağ'], ['TR', 'Ankara', 'Çankaya'], ['', '', ''], ['--', '', 'Yerel ağ'], '2026-12']);

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    GeoIp::$dizin = $zyGeoEski;
    GeoIp::kapat();
    return;
}

// ---------- 6) Gerçek istekler (alt süreç, index.php) ----------
$db = Database::instance();
$db->query('DELETE FROM ' . Depo::TABLO);
$db->query('DELETE FROM ' . Depo::GUNLUK);
$db->query('DELETE FROM ' . Depo::SAATLIK);
$zyTemizle();
Settings::set('ziyaretci_kaydi', '1');
$zyRoot = dirname(__DIR__, 2);
$zyYonetici = static fn (string $rol): int => (int) $db->insert('admins', ['username' => 'test_zy_' . $rol . '_' . getmypid(), 'name' => 'Test', 'email' => 'zy@example.com',
    'password_hash' => password_hash('Ziyaretci-Parola-1', PASSWORD_DEFAULT), 'role' => $rol, 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
$zyTam = $zyYonetici('admin');
$zySeo = $zyYonetici('seo');
$zyScript = sys_get_temp_dir() . '/zy-istek-' . getmypid() . '.php';
file_put_contents($zyScript, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "vergievi.test"; $_SERVER["REMOTE_ADDR"] = $o["ip"];
foreach ($o["h"] as $k => $v) { $_SERVER[$k] = $v; }
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
if ($o["admin"]) {
    session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_start();
    $_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", (string) ($o["h"]["HTTP_USER_AGENT"] ?? "")); $_SESSION["_last"] = time();
    $_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
}
register_shutdown_function(static function () use ($o): void { echo "\n@@KOD:" . http_response_code(); if ($o["admin"]) { session_destroy(); } });
require ' . var_export($zyRoot . '/index.php', true) . ';
');
$zyChrome = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
$zyIstek = static function (string $u, array $o = []) use ($zyScript, $zyChrome): array {
    $j = $zyScript . '.' . bin2hex(random_bytes(4)) . '.json';
    $h = ($o['h'] ?? []) + ['HTTP_USER_AGENT' => $zyChrome, 'HTTP_ACCEPT_LANGUAGE' => 'tr-TR,tr;q=0.9'];
    file_put_contents($j, json_encode(['u' => $u, 'm' => $o['m'] ?? 'GET', 'ip' => $o['ip'] ?? '203.0.113.10', 'h' => array_filter($h, static fn ($v) => $v !== null),
        'p' => $o['p'] ?? [], 'admin' => $o['admin'] ?? 0]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($zyScript) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    $kod = preg_match('/@@KOD:(\d+)\s*$/', $out, $m) ? (int) $m[1] : 0;
    return [$kod, (string) preg_replace('/\n@@KOD:\d+\s*$/', '', $out)];
};
$zyKuyruk = static function () use ($zyDizin): array {
    $s = [];
    foreach (glob($zyDizin . '/kuyruk-*.jsonl') ?: [] as $f) {
        foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) {
            $s[] = json_decode($l, true);
        }
    }
    return $s;
};
$zyHam = static function () use ($zyDizin): string {
    $s = '';
    foreach (glob($zyDizin . '/kuyruk-*.jsonl') ?: [] as $f) {
        $s .= (string) file_get_contents($f);
    }
    return $s;
};
$zySorun = static fn (string $o): bool => (bool) preg_match('/(Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:)/', $o);
$zyEkle = [];

try {
    [$k1] = $zyIstek('/?utm_source=GIZLI-UTM', ['h' => ['HTTP_REFERER' => 'https://www.google.com.tr/search?q=gizli+arama+terimi&mail=ali@ornek.com']]);
    [$k2] = $zyIstek('/zy-olmayan-sayfa-' . getmypid(), ['ip' => '2a01:4f8::7']);
    [$k3] = $zyIstek('/arama/oneri?q=kdv');
    [$k4] = $zyIstek($zyAdmin . '/giris');
    [$k5] = $zyIstek('/', ['m' => 'HEAD']);
    [$k6] = $zyIstek('/', ['h' => ['HTTP_USER_AGENT' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', 'HTTP_ACCEPT_LANGUAGE' => null], 'ip' => '66.249.66.1']);
    $zyS = $zyKuyruk();
    $eq('ziyaretçi kayıt: yalnız HTML sayfalar (ana sayfa, 404, bot); öneri JSON, panel girişi, HEAD yok', [[$k1, $k2, $k3, $k4, $k6], count($zyS),
        array_column($zyS, 'y'), array_column($zyS, 'd')], [[200, 404, 200, 200, 200], 3, ['/', '/zy-olmayan-sayfa-' . getmypid(), '/'], [200, 404, 200]]);
    $zyH = $zyHam();
    $eq('ziyaretçi kayıt: sorgu dizesi ve tam referrer yazılmaz; yalnız alan adı + motor; IPv6 tam adres', [str_contains($zyH, 'GIZLI-UTM'), str_contains($zyH, 'gizli'),
        str_contains($zyH, 'ali@ornek'), [$zyS[0]['k'], $zyS[0]['s']], $zyS[1]['ip'], $zyS[0]['l'], $zyS[2]['l'], strlen((string) $zyS[0]['z'])],
        [false, false, false, ['google.com.tr', 'Google'], '2a01:4f8::7', 1, 0, 16]);

    // Panel istekleri kaydedilmez (oturum açmış tam yönetici, ziyaretçi paneli dahil)
    $zyOnce = count($zyKuyruk());
    // /ziyaretciler artık "Bugünün özeti" (kuyruğu bu dakika dahil aktarır); kuyruğa dokunmayan canlı ekranla denenir
    [$kp, $op] = $zyIstek($zyAdmin . '/ziyaretciler/canli', ['admin' => $zyTam]);
    $eq('ziyaretçi kayıt: panel kendini saymaz', [$kp, $zySorun($op), count($zyKuyruk()) - $zyOnce], [200, false, 0]);

    // Ayar kapalıyken kayıt yok
    Settings::set('ziyaretci_kaydi', '0');
    $zyOnce = count($zyKuyruk());
    [$kk] = $zyIstek('/');
    $eq('ziyaretçi kayıt: ayar kapalıyken yazılmaz', [$kk, count($zyKuyruk()) - $zyOnce, Kayit::acik()], [200, 0, false]);
    Settings::set('ziyaretci_kaydi', '1');

    // ---------- 7) Süre bütçesi (< 2 ms; kapanış: ayar okuma + kuyruk satırı) ----------
    $zySrv = $_SERVER;
    $_SERVER = array_merge($_SERVER, ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/araclar/kdv-hesaplama', 'REMOTE_ADDR' => '203.0.113.99', 'HTTP_USER_AGENT' => $zyChrome,
        'HTTP_ACCEPT_LANGUAGE' => 'tr', 'HTTP_REFERER' => 'https://www.bing.com/search?q=x', 'HTTP_HOST' => 'vergievi.test']);
    $zySure = [];
    for ($i = 0; $i < 300; $i++) {
        $t0 = hrtime(true);
        Kayit::kapanis('/araclar/kdv-hesaplama', 'GET');
        $zySure[] = (hrtime(true) - $t0) / 1e6;
    }
    $_SERVER = $zySrv;
    sort($zySure);
    $zyP95 = $zySure[(int) (count($zySure) * 0.95)];
    $eq('ziyaretçi süre bütçesi: kapanış p95 < 2 ms (ölçülen ' . number_format($zyP95, 3) . ' ms, p50 ' . number_format($zySure[150], 3) . ' ms)', $zyP95 < 2.0, true);
    $eq('ziyaretçi süre bütçesi: istek başına veritabanına yazılmaz (aktarım öncesi tablo boş)', (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO), 0);

    // ---------- 8) Canlı görünüm: aktarılmamış (bu dakikanın) kuyruğu da okur; bot ayrı ----------
    $zyC = Rapor::canli($db);
    $eq('ziyaretçi canlı: kuyruktaki ziyaretçiler, bot ayrı, sayfa listesi', [$zyC['insanSayi'] >= 3, $zyC['botSayi'] >= 1, in_array('Googlebot', array_column($zyC['bot'], 'bot'), true),
        in_array('203.0.113.99', array_column($zyC['insan'], 'ip'), true), in_array('/araclar/kdv-hesaplama', array_column($zyC['sayfalar'], 0), true)], [true, true, true, true, true]);

    // ---------- 9) Aktarım: tamamlanmış dakikalar; bu dakika beklemede kalır ----------
    $zyN = count($zyKuyruk());
    $eq('ziyaretçi aktarım: bitmemiş dakika aktarılmaz', Depo::aktar($db, time() - 120), 0);
    $zyA = Depo::aktar($db, time() + 120);
    // Süre ölçümündeki 300 istek tek IP'den (203.0.113.99): IP başına dakika sınırını aşanlar ayrıntıya değil sayaca gider (S3)
    $zyAsim = (int) $db->value('SELECT COALESCE(SUM(adet), 0) FROM ' . Depo::ASIM);
    $eq('ziyaretçi aktarım: tüm satırlar tek seferde (ayrıntı + sınır sayacı), kuyruk boşalır', [$zyA + $zyAsim, count(glob($zyDizin . '/kuyruk-*') ?: []),
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO), $zyAsim > 0, (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE ip = ?', ['203.0.113.99']) <= 2 * Depo::IP_DAKIKA_SINIR],
        [$zyN, 0, $zyA, true, true]);
    $zyR = $db->fetch('SELECT * FROM ' . Depo::TABLO . " WHERE ip = '2a01:4f8::7'");
    $zyB = $db->fetch('SELECT * FROM ' . Depo::TABLO . " WHERE ip = '66.249.66.1'");
    $zyG = $db->fetch('SELECT * FROM ' . Depo::TABLO . " WHERE kaynak = 'google.com.tr'");
    $eq('ziyaretçi aktarım: IPv6, 404, bot ayrımı, cihaz, konum (test konum dosyası), kaynak', [$zyR['durum'] ?? null, $zyR['cihaz'] ?? null,
        $zyB['bot'] ?? null, $zyB['cihaz'] ?? null, $zyG['motor'] ?? null, $zyG['tarayici'] ?? null, $zyG['os'] ?? null, $zyR['ulke'] ?? null, $zyG['ulke'] ?? null],
        [404, 'masaustu', 'Googlebot', 'bot', 'Google', 'Chrome', 'Windows', 'DE', 'TR']);

    // ---------- 10) Toplamlar, 30 gün silme, toplamlar korunur, tekil sayım ----------
    $db->query('DELETE FROM ' . Depo::TABLO);
    $zyEski = date('Y-m-d', strtotime('-40 days'));
    $zyYeni = date('Y-m-d', strtotime('-2 days'));
    $zyIns = static function (string $gun, string $saat, string $ip, string $z, string $yol, string $bot = '', int $durum = 200) use ($db): void {
        $db->insert(Depo::TABLO, ['zaman' => $gun . ' ' . $saat, 'ziyaretci' => $z, 'ip' => $ip, 'yontem' => 'G', 'yol' => $yol, 'durum' => $durum, 'cihaz' => $bot !== '' ? 'bot' : 'mobil',
            'tarayici' => 'Chrome', 'os' => 'Android', 'bot' => $bot, 'ulke' => 'TR', 'bolge' => '', 'sehir' => 'Ankara', 'kaynak' => 'google.com.tr', 'motor' => 'Google', 'ua' => 'x']);
    };
    foreach ([$zyEski, $zyYeni] as $g) {
        $zyIns($g, '10:00:00', '203.0.113.1', 'aaaaaaaaaaaaaaa1', '/araclar/kdv-hesaplama');
        $zyIns($g, '10:05:00', '203.0.113.1', 'aaaaaaaaaaaaaaa1', '/araclar/kidem-tazminati');
        $zyIns($g, '11:00:00', '203.0.113.2', 'aaaaaaaaaaaaaaa2', '/araclar/kdv-hesaplama');
        $zyIns($g, '11:30:00', '66.249.66.1', 'bbbbbbbbbbbbbbb1', '/', 'Googlebot');
        $zyIns($g, '12:00:00', '198.51.100.9', 'ccccccccccccccc1', '/wp-login.php', 'Betik / HTTP istemcisi', 404);
    }
    $zySil = Depo::temizle($db);
    $zyT = static fn (string $g, int $bot): array => array_map('intval', array_values((array) $db->fetch('SELECT goruntuleme, ziyaretci FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'toplam' AND bot = ?", [$g, $bot])));
    $eq('ziyaretçi saklama: 30 günden eski ayrıntı silinir, yenisi kalır', [$zySil, (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE zaman < ?', [$zyEski . ' 23:59:59']),
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE zaman >= ?', [$zyYeni])], [5, 0, 5]);
    $eq('ziyaretçi toplamlar korunur: silinen günün insan/bot toplamı, tekil sayım, sayfa ve saatlik', [
        $zyT($zyEski, 0), $zyT($zyEski, 1), $zyT($zyYeni, 0),
        (int) $db->value('SELECT goruntuleme FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'sayfa' AND deger = '/araclar/kdv-hesaplama' AND bot = 0", [$zyEski]),
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'sayfa' AND deger = '/wp-login.php'", [$zyEski]),
        (int) $db->value('SELECT goruntuleme FROM ' . Depo::SAATLIK . ' WHERE saat = ? AND bot = 0', [$zyEski . ' 10:00:00']),
        (int) $db->value('SELECT goruntuleme FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'bot' AND deger = 'Googlebot'", [$zyEski]),
        (int) $db->value('SELECT goruntuleme FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'durum' AND deger = '404' AND bot = 1", [$zyEski]),
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'toplam'", [date('Y-m-d')]),
    ], [[3, 2], [1, 1], [3, 2], 2, 0, 2, 1, 1, 0]); // bot toplamı: yalnız görüntüleme (404 isteği 'durum'/'istek' boyutunda)
    $eq('ziyaretçi toplamlar: kişisel veri yok (IP/özet/UA sütunu yok)', array_values(array_intersect(['ip', 'ziyaretci_ozet', 'ua'],
        array_keys((array) $db->fetch('SELECT * FROM ' . Depo::GUNLUK . ' LIMIT 1')))), []);
    $zyGc = Rapor::gecmis($zyEski, date('Y-m-d'), $db);
    $eq('ziyaretçi geçmiş: aralık toplamı (2 gün × 3 görüntüleme), sayfa sıralaması, bot ayrı', [$zyGc['toplam'][0][0] >= 6, $zyGc['boyut']['sayfa'][0][0]['d'] ?? '',
        $zyGc['boyut']['sayfa'][0][0]['g'] ?? 0, isset($zyGc['gunler'][$zyEski]), in_array('Googlebot', array_column($zyGc['boyut']['bot'][1] ?? [], 'd'), true)], [true, '/araclar/kdv-hesaplama', 4, true, true]);
    $eq('ziyaretçi temizlik yeniden: yeni silme yok (idempotent)', Depo::temizle($db), 0);

    // ---------- 10b) Denetim düzeltmeleri: IP başına sınır (S3), bozuk kuyruk (S5), uzun/eş anahtar (S7), silme her koşulda (S5) ----------
    $db->query('DELETE FROM ' . Depo::TABLO);
    $db->query('DELETE FROM ' . Depo::ASIM);
    $zyTemizle();
    $zyDk = (int) (floor((time() - 600) / 60) * 60); // 10 dk önceki tamamlanmış dakika
    $zySatir = static fn (string $ip, int $t, string $y = '/') => json_encode(['t' => $t, 'ip' => $ip, 'z' => str_repeat('a', 16), 'm' => 'G', 'y' => $y, 'd' => 200,
        'ua' => $zyChrome, 'k' => '', 's' => '', 'l' => 1]) . "\n";
    $zyIc = '';
    for ($i = 0; $i < Depo::IP_DAKIKA_SINIR + 15; $i++) {
        $zyIc .= $zySatir('198.51.100.77', $zyDk + intdiv($i, 2));
    }
    $zyIc .= $zySatir('198.51.100.78', $zyDk + 5) . $zySatir('198.51.100.78', $zyDk + 6);
    file_put_contents($zyDizin . '/kuyruk-' . date('YmdHi', $zyDk) . '.jsonl', $zyIc);
    Depo::aktar($db);
    $zyAs = $db->fetch('SELECT adet, tepe FROM ' . Depo::ASIM . ' WHERE ip = ?', ['198.51.100.77']);
    $eq('ziyaretçi IP sınırı (dakika): sınıra kadar ayrıntı, fazlası yalnız sayaç; diğer IP etkilenmez', [
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE ip = ?', ['198.51.100.77']), (int) ($zyAs['adet'] ?? 0), (int) ($zyAs['tepe'] ?? 0),
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE ip = ?', ['198.51.100.78'])], [Depo::IP_DAKIKA_SINIR, 15, Depo::IP_DAKIKA_SINIR + 15, 2]);
    $zyGv = Rapor::guvenlik(24, $db);
    $eq('ziyaretçi güvenlik ekranı: sınırı aşan IP listesi', [array_column($zyGv['asanlar'], 'ip'), (int) ($zyGv['asanlar'][0]['adet'] ?? 0)], [['198.51.100.77'], 15]);
    // Günlük sınır: aynı gün IP_GUNLUK_SINIR satırı olan IP'nin yeni isteği ayrıntıya yazılmaz
    $zyGunBas = date('Y-m-d', $zyDk) . ' 00:00:01';
    $zyDeg = [];
    for ($i = 0; $i < Depo::IP_GUNLUK_SINIR; $i++) {
        $zyDeg[] = "('{$zyGunBas}', 'aaaaaaaaaaaaaaaa', '198.51.100.79', 'G', '/', 200)";
    }
    foreach (array_chunk($zyDeg, 500) as $p) {
        $db->query('INSERT INTO ' . Depo::TABLO . ' (zaman, ziyaretci, ip, yontem, yol, durum) VALUES ' . implode(',', $p));
    }
    file_put_contents($zyDizin . '/kuyruk-' . date('YmdHi', $zyDk + 60) . '.jsonl', $zySatir('198.51.100.79', $zyDk + 61) . $zySatir('198.51.100.80', $zyDk + 62));
    Depo::aktar($db);
    $eq('ziyaretçi IP sınırı (gün): tavanı dolduran IP yalnız sayaçta, diğer IP yazılır', [(int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE ip = ?', ['198.51.100.79']),
        (int) $db->value('SELECT adet FROM ' . Depo::ASIM . ' WHERE ip = ?', ['198.51.100.79']), (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE ip = ?', ['198.51.100.80'])],
        [Depo::IP_GUNLUK_SINIR, 1, 1]);
    $db->query('DELETE FROM ' . Depo::TABLO);

    // S5: aktarılamayan (bozuk) kuyruk dosyası kenara alınır (.hata), sıradaki dosyalar ve gün özeti onu beklemez
    $zyDun2 = strtotime(date('Y-m-d', strtotime('-1 day')) . ' 10:00:00');
    file_put_contents($zyDizin . '/kuyruk-' . date('YmdHi', $zyDun2) . '.jsonl', json_encode(['t' => 99999999999999, 'ip' => '198.51.100.81', 'z' => str_repeat('b', 16), 'y' => '/']) . "\n");
    file_put_contents($zyDizin . '/kuyruk-' . date('YmdHi', $zyDun2 + 60) . '.jsonl', $zySatir('198.51.100.82', $zyDun2 + 61));
    $db->query('DELETE FROM ' . Depo::GUNLUK . ' WHERE gun = ?', [date('Y-m-d', $zyDun2)]);
    $zyHataOnce = null;
    try {
        Depo::aktar($db);
    } catch (\Throwable $e) {
        $zyHataOnce = get_class($e);
    }
    $eq('ziyaretçi bozuk kuyruk: hata fırlatmaz, dosya .hata olur, sonraki dosya aktarılır, dünün özeti üretilir', [$zyHataOnce,
        count(glob($zyDizin . '/kuyruk-*.hata') ?: []), (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE ip = ?', ['198.51.100.82']),
        (bool) $db->value('SELECT 1 FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'toplam'", [date('Y-m-d', $zyDun2)])], [null, 1, 1, true]);
    $eq('ziyaretçi bozuk kuyruk: .hata dosyası 7 gün sonra temizlenir', [Depo::temizle($db, time() + 8 * 86400) >= 0, count(glob($zyDizin . '/kuyruk-*.hata') ?: [])], [true, 0]);

    // S7: 190 karakteri aşan, ortak önekli iki yol + yalnız büyük/küçük harfi farklı iki yol → özet çakışmasız (yinelenen anahtar yok)
    $db->query('DELETE FROM ' . Depo::TABLO);
    $db->query('DELETE FROM ' . Depo::GUNLUK);
    $zyUzun = '/araclar/' . str_repeat('x', 200);
    $zyIns($zyEski, '09:00:00', '203.0.113.5', 'ddddddddddddddd1', $zyUzun . 'A');
    $zyIns($zyEski, '09:01:00', '203.0.113.5', 'ddddddddddddddd1', $zyUzun . 'B');
    $zyIns($zyEski, '09:02:00', '203.0.113.5', 'ddddddddddddddd1', '/Araclar/KDV');
    $zyIns($zyEski, '09:03:00', '203.0.113.6', 'ddddddddddddddd2', '/araclar/kdv');
    $zyHataOnce = null;
    try {
        Depo::temizle($db);
    } catch (\Throwable $e) {
        $zyHataOnce = $e->getMessage();
    }
    $zyUzunlar = $db->fetchAll('SELECT deger, goruntuleme FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'sayfa' AND deger LIKE '/araclar/xxx%'", [$zyEski]);
    $eq('ziyaretçi uzun yol: kesilen iki yol ayrı anahtar (özetli), harf farkı birleşir, gün özetlenip silinir', [$zyHataOnce, count($zyUzunlar),
        mb_strlen((string) ($zyUzunlar[0]['deger'] ?? '')) <= Depo::DEGER_UZUNLUK, Depo::deger($zyUzun . 'A') !== Depo::deger($zyUzun . 'B'),
        (int) $db->value('SELECT SUM(goruntuleme) FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'sayfa' AND deger IN ('/araclar/kdv', '/Araclar/KDV')", [$zyEski]),
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO)], [null, 2, true, true, 2, 0]);

    // S5: özet tablosu yokken (özet üretilemiyor) bile 30 günden eski ayrıntı silinir
    $zyIns($zyEski, '09:00:00', '203.0.113.7', 'ddddddddddddddd3', '/');
    $zyIns($zyYeni, '09:00:00', '203.0.113.7', 'ddddddddddddddd3', '/');
    $db->query('RENAME TABLE ' . Depo::GUNLUK . ' TO ziyaretci_gunluk_yedek_test');
    try {
        $zySil2 = Depo::temizle($db);
    } finally {
        $db->query('RENAME TABLE ziyaretci_gunluk_yedek_test TO ' . Depo::GUNLUK);
    }
    $eq('ziyaretçi saklama her koşulda: özet üretilemese de 30 günden eski ayrıntı silinir, yenisi kalır', [$zySil2,
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE zaman < ?', [$zyEski . ' 23:59:59']), (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO)], [1, 0, 1]);
    $db->query('INSERT INTO ' . Depo::ASIM . " (gun, ip, adet, tepe, son) VALUES (?, '198.51.100.90', 5, 5, ?)", [$zyEski, $zyEski . ' 10:00:00']);
    Depo::temizle($db);
    $eq('ziyaretçi saklama: sınır aşımı sayacı da 30 gün sonra silinir', (int) $db->value('SELECT COUNT(*) FROM ' . Depo::ASIM . ' WHERE ip = ?', ['198.51.100.90']), 0);
    $db->query('DELETE FROM ' . Depo::TABLO);
    $zyTemizle();

    // ---------- 11) Yetki, audit, XSS, CSV yok, aç/kapa ----------
    $eq('ziyaretçi yetki: yol izni ayar; SEO/İçerik rolü göremez; menü yalnız ayar izniyle', [Yetki::yolIzni('ziyaretciler'), Yetki::yolIzni('ziyaretciler/canli-veri'),
        Yetki::yolIzni('ziyaretciler/ip'), Yetki::rolIzinli('seo', 'ayar'), Yetki::rolIzinli('icerik', 'ayar'), Yetki::rolIzinli('hesap', 'ayar'), Yetki::rolIzinli('admin', 'ayar'),
        Yetki::menuGorebilir(['role' => 'seo'], 'ziyaretciler', 'ayar'), Yetki::menuGorebilir(['role' => 'admin'], 'ziyaretciler', 'ayar')],
        ['ayar', 'ayar', 'ayar', false, false, false, true, false, true]);
    $zyXssUa = 'Mozilla/5.0 <script>alert("ua")</script> Chrome/131';
    $zyXssYol = '/zy-<img src=x onerror=alert(1)>';
    $zyZ = Kayit::ozet('203.0.113.66', $zyXssUa, date('Y-m-d'));
    $db->insert(Depo::TABLO, ['zaman' => date('Y-m-d H:i:s', time() - 30), 'ziyaretci' => $zyZ, 'ip' => '203.0.113.66', 'yontem' => 'G', 'yol' => $zyXssYol, 'durum' => 404,
        'cihaz' => 'masaustu', 'tarayici' => 'Chrome', 'os' => '', 'bot' => '', 'ulke' => '', 'bolge' => '', 'sehir' => '<b>s</b>', 'kaynak' => 'a.example', 'motor' => '', 'ua' => $zyXssUa]);
    $zyAuditOnce = (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'ziyaretci_goruntule'");
    $zyXss = static fn (string $o): bool => str_contains($o, '<script>alert') || str_contains($o, '<img src=x') || str_contains($o, '<b>s</b>');
    $zySayfa = [];
    foreach (['' => 'özet', '/canli' => 'şu an', '/gecmis?aralik=30' => 'geçmiş', '/gecmis?aralik=7&supheli=1&ic=1' => 'geçmiş süzgeçli', '/guvenlik?saat=720' => 'güvenlik', '/ziyaretci/' . $zyZ => 'ziyaretçi', '/ip?ip=203.0.113.66' => 'ip',
        '/gecmis?aralik=ozel&bas=2026-13-45&bit=x' => 'geçersiz tarih', '/ip?ip=1.2.3' => 'geçersiz ip', '/ziyaretci/zzzz' => 'geçersiz özet'] as $yol => $ad) {
        [$k, $o] = $zyIstek($zyAdmin . '/ziyaretciler' . $yol, ['admin' => $zyTam]);
        $zySayfa[$ad] = [$k, $zySorun($o), $zyXss($o), (bool) preg_match('/<script(?![^>]*\bsrc=)(?![^>]*application\/json)[^>]*>/i', $o)];
    }
    $eq('ziyaretçi panel: tüm ekranlar 200, uyarısız, XSS kaçışlı, satır içi betik yok; geçersiz girdi güvenli', $zySayfa, [
        'özet' => [200, false, false, false], 'şu an' => [200, false, false, false], 'geçmiş' => [200, false, false, false], 'geçmiş süzgeçli' => [200, false, false, false], 'güvenlik' => [200, false, false, false], 'ziyaretçi' => [200, false, false, false],
        'ip' => [200, false, false, false], 'geçersiz tarih' => [200, false, false, false], 'geçersiz ip' => [302, false, false, false], 'geçersiz özet' => [404, false, false, false]]);
    [, $zyO] = $zyIstek($zyAdmin . '/ziyaretciler/ziyaretci/' . $zyZ, ['admin' => $zyTam]);
    $eq('ziyaretçi ayrıntı: UA ve yol kaçışlı görünür, IP bağlantısı, oturum yolu', [str_contains($zyO, e($zyXssUa)), str_contains($zyO, e($zyXssYol)), str_contains($zyO, '203.0.113.66'),
        str_contains($zyO, 'Oturum yolu')], [true, true, true, true]);
    [$k, $zyJ] = $zyIstek($zyAdmin . '/ziyaretciler/canli-veri', ['admin' => $zyTam, 'h' => ['HTTP_X_REQUESTED_WITH' => 'fetch']]);
    $zyJd = json_decode($zyJ, true);
    $eq('ziyaretçi canlı JSON: ok, ziyaretçi listesinde yol ham metin (tarayıcıda textContent), betik innerHTML kullanmaz', [$k, $zyJd['ok'] ?? null,
        in_array($zyXssYol, array_column($zyJd['insan'] ?? [], 'sayfa'), true), str_contains((string) file_get_contents($zyRoot . '/assets/js/admin-ziyaretci.js'), 'innerHTML')],
        [200, true, true, false]);
    // Canlı sunucuda nginx `\.(sql|md|ini|log|sqlite|lock|json)$` istekleri PHP'ye ulaşmadan 403 alır → veri ucu uzantısız;
    // eski canli.json rotası yok (404), sayfanın data-url'i yeni uca gider, hiçbir yönetim rotası bu uzantılarla bitmez
    [$kEski] = $zyIstek($zyAdmin . '/ziyaretciler/canli.json', ['admin' => $zyTam, 'h' => ['HTTP_X_REQUESTED_WITH' => 'fetch']]);
    [, $zyCanliSayfa] = $zyIstek($zyAdmin . '/ziyaretciler/canli', ['admin' => $zyTam]);
    preg_match_all('#\$r->(?:get|post)\(\s*\'([^\']+)\'#', implode("\n", array_map('file_get_contents', glob($zyRoot . '/app/routes/admin/*.php') ?: [])), $zyRotalar);
    $eq('ziyaretçi A2-ek: veri ucu uzantısız (canli-veri), eski canli.json 404, data-url yeni uç, nginx yasak uzantılı yönetim rotası yok', [$kEski,
        (bool) preg_match('#data-url="[^"]*/ziyaretciler/canli-veri"#', $zyCanliSayfa), str_contains($zyCanliSayfa, 'canli.json'),
        count($zyRotalar[1]) > 10, preg_grep('#\.(sql|md|ini|log|sqlite|lock|json)$#i', $zyRotalar[1])], [404, true, false, true, []]);
    $zyAudit = $db->fetchAll("SELECT detail, target FROM audit_log WHERE action = 'ziyaretci_goruntule' ORDER BY id DESC LIMIT 20");
    $eq('ziyaretçi audit: IP içeren ekran açılışları (şu an, güvenlik, ziyaretçi, IP) yazılır; geçmiş (anonim) yazılmaz', [
        (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'ziyaretci_goruntule'") - $zyAuditOnce >= 5,
        in_array('IP: ' . ZiyaretcilerController::ipIzi('203.0.113.66'), array_column($zyAudit, 'target'), true),
        !in_array('203.0.113.66', array_map(static fn ($t) => (string) $t, array_column($zyAudit, 'target')), true)
            && !array_filter(array_column($zyAudit, 'target'), static fn ($t) => str_contains((string) $t, '203.0.113.66')), in_array('ziyaretçi: ' . $zyZ, array_column($zyAudit, 'target'), true),
        count(array_filter($zyAudit, static fn ($r) => str_contains((string) $r['detail'], 'bot ve güvenlik'))) >= 1,
        count(array_filter($zyAudit, static fn ($r) => str_contains((string) $r['detail'], 'Geçmiş') || str_contains((string) $r['detail'], 'geçmiş'))),
    ], [true, true, true, true, true, 0]);
    $eq('ziyaretçi audit IP izi (S1): IPv4 son oktet, IPv6 /48 maskeli + HMAC kısa özet; aynı IP aynı iz', [
        (bool) preg_match('/^203\.0\.113\.x #[0-9a-f]{8}$/', ZiyaretcilerController::ipIzi('203.0.113.66')),
        (bool) preg_match('~^2a01:4f8:10::/48 #[0-9a-f]{8}$~', ZiyaretcilerController::ipIzi('2a01:4f8:10:abcd::1')),
        ZiyaretcilerController::ipIzi('203.0.113.66') === ZiyaretcilerController::ipIzi('203.0.113.66'),
        ZiyaretcilerController::ipIzi('203.0.113.66') !== ZiyaretcilerController::ipIzi('203.0.113.67'), ZiyaretcilerController::ipIzi('bozuk')], [true, true, true, true, '?']);

    // SEO rolü: ekran ve JSON kapalı, IP sızmaz
    [$k1, $o1] = $zyIstek($zyAdmin . '/ziyaretciler', ['admin' => $zySeo]);
    [$k2, $o2] = $zyIstek($zyAdmin . '/ziyaretciler/canli-veri', ['admin' => $zySeo, 'h' => ['HTTP_X_REQUESTED_WITH' => 'fetch']]);
    [$k3, $o3] = $zyIstek($zyAdmin . '/ziyaretciler/ip?ip=203.0.113.66', ['admin' => $zySeo]);
    [$k4] = $zyIstek($zyAdmin . '/ziyaretciler/disa-aktar', ['admin' => $zyTam]);
    [$k5] = $zyIstek($zyAdmin . '/ziyaretciler');
    $eq('ziyaretçi yetki: SEO rolü 403/yönlendirme, IP görünmez; oturumsuz giriş sayfasına; CSV ucu yok', [$k1, $k2, $k3, str_contains($o1 . $o2 . $o3, '203.0.113.66'), $k4, in_array($k5, [302, 303], true)],
        [302, 403, 302, false, 404, true]);

    // Aç/kapa: POST + CSRF, audit
    [$k1] = $zyIstek($zyAdmin . '/ziyaretciler/ayar', ['admin' => $zyTam, 'm' => 'POST', 'p' => ['acik' => '0']]);
    Settings::flush();
    $zyKapali = Settings::get('ziyaretci_kaydi');
    [$k2] = $zyIstek($zyAdmin . '/ziyaretciler/ayar', ['admin' => $zyTam, 'm' => 'POST', 'p' => ['_csrf' => 'deneme-belirteci', 'acik' => '0']]);
    Settings::flush();
    $zyK2 = Settings::get('ziyaretci_kaydi');
    [$k3] = $zyIstek($zyAdmin . '/ziyaretciler/ayar', ['admin' => $zySeo, 'm' => 'POST', 'p' => ['_csrf' => 'deneme-belirteci', 'acik' => '1']]);
    Settings::flush();
    $zyK3 = Settings::get('ziyaretci_kaydi');
    [$k4] = $zyIstek($zyAdmin . '/ziyaretciler/ayar', ['admin' => $zyTam, 'm' => 'POST', 'p' => ['_csrf' => 'deneme-belirteci', 'acik' => '1']]);
    Settings::flush();
    $eq('ziyaretçi aç/kapa: CSRF\'siz reddedilir; tam yönetici kapatır/açar; SEO rolü değiştiremez; işlem kaydı', [$k1 >= 400, $zyKapali, $k2, $zyK2, $k3, $zyK3, $k4, Settings::get('ziyaretci_kaydi'),
        (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'ayar_guncelle' AND target = 'ayar: ziyaretci_kaydi'")], [true, '1', 302, '0', 302, '0', 302, '1', 2]);

    // Migration: ayar satırı, KVKK ve Gizlilik metinleri
    $eq('ziyaretçi migration: ayar satırı (bool, analitik), KVKK satırı ve gizlilik bölümü', [
        $db->fetch("SELECT sgroup, stype FROM settings WHERE skey = 'ziyaretci_kaydi'"),
        str_contains((string) $db->value("SELECT content FROM pages WHERE slug = 'kvkk-aydinlatma-metni'"), 'Ziyaret istatistiği ve site güvenliği (çerezsiz)'),
        str_contains((string) $db->value("SELECT content FROM pages WHERE slug = 'kvkk-aydinlatma-metni'"), '30 gün; ardından otomatik silinir'),
        str_contains((string) $db->value("SELECT content FROM pages WHERE slug = 'gizlilik-politikasi'"), 'Ziyaret istatistiği (çerezsiz)'),
    ], [['sgroup' => 'analitik', 'stype' => 'bool'], true, true, true]);
} finally {
    @unlink($zyScript);
    $db->query('DELETE FROM admins WHERE id IN (?, ?)', [$zyTam, $zySeo]);
    $db->query('DELETE FROM ' . Depo::TABLO);
    Settings::set('ziyaretci_kaydi', '1');
    $zyTemizle();
    foreach (glob(GeoIp::$dizin . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir(GeoIp::$dizin);
    @unlink($zyCsv);
    GeoIp::$dizin = $zyGeoEski;
    GeoIp::kapat();
}
