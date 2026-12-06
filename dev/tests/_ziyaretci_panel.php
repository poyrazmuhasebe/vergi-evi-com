<?php
declare(strict_types=1);

/**
 * Ziyaretçi v2 — Z3 panel: bugünün özeti (karşılaştırma, kurallı öngörüler, az veri), dönem raporu (giriş/çıkış, kanal, günlük ziyaret),
 * süzgeçler (varsayılan yalnız insan; ?supheli=1, ?ic=1; başlıkta görünür), canlı süzgeç, ekranlar 200, boş veri, XSS (yol, referer, araç
 * yolu), 7 günden eski IP'nin ekranda maskeli görünmesi. Fikstürler yalnız belgelenmiş örnek adresler (203.0.113.x). dev/test-araclar.php yükler.
 */

use App\Controllers\Admin\ZiyaretcilerController as C;
use App\Core\Config;
use App\Core\Database;
use App\Core\Ziyaretci\Depo;
use App\Core\Ziyaretci\Ongoru;
use App\Core\Ziyaretci\Rapor;

// ---------- 1) Ongoru: fark metinleri ve kurallar (saf) ----------
$eq('panel fark: yüzde (yeterli veri), sayı (az veri / önceki 0), puan, süre, ondalık, aynı', [
    Ongoru::fark(140, 100)['metin'], Ongoru::fark(60, 100)['metin'], Ongoru::fark(8, 3, 'sayi', true)['metin'], Ongoru::fark(5, 0)['metin'],
    Ongoru::fark(0.5, 0.38, 'oran')['metin'], Ongoru::fark(75, 140, 'sure')['metin'], Ongoru::fark(2.4, 2.0, 'ondalik')['metin'], Ongoru::fark(7, 7)['metin'],
    Ongoru::fark(140, 100)['yon'], Ongoru::fark(1, 2)['yon']],
    ['+%40', '−%40', '+5', '+5', '+12 puan', '−1 dk 5 sn', '+0,4', 'aynı', 1, -1]);
$poOzet = static fn (int $n, float $hc = 0.5): array => ['ziyaret' => $n, 'goruntuleme' => $n * 2, 'sayfaZiyaret' => 2.0, 'tekSayfa' => (int) round($n * $hc),
    'hemenCikma' => $hc, 'cokSayfa' => $n - (int) round($n * $hc), 'ortSure' => 60, 'tekil' => $n];
$poCok = Ongoru::uret(['bugun' => $poOzet(140, 0.8), 'dun' => $poOzet(100), 'hafta' => $poOzet(138), 'saat' => '15:00',
    'giris' => [['yol' => '/araclar/kdv-hesaplama', 'ziyaret' => 70, 'hemenCikan' => 50, 'hemenCikma' => 0.7]], 'girisAd' => 'KDV Hesaplama',
    'kanallar' => [['kanal' => 'organik', 'ziyaret' => 35], ['kanal' => 'dogrudan', 'ziyaret' => 100], ['kanal' => 'asistan', 'ziyaret' => 5]],
    'araclar' => [['slug' => 'kdv-hesaplama', 'ad' => 'KDV Hesaplama', 'g' => 90, 'z' => 60, 'gomme' => 0]], 'supheli' => 200, 'supheliDahil' => false]);
$eq('panel öngörü (yeterli veri): dünden %40 fazla, geçen haftayla aynı, en çok giriş, organik payı, asistan, araç, hemen çıkma, şüpheli uyarısı', $poCok, [
    'Bugün ziyaret dünün aynı saatine göre %40 fazla (140 / 100).',
    'Ziyaret sayısı geçen haftanın aynı gününün aynı saatiyle hemen hemen aynı (140 / 138).',
    'En çok giriş: KDV Hesaplama (70 ziyaret, %50).',
    'Organik arama payı %25 (35 / 140 ziyaret).',
    'Yapay zekâ asistanlarından 5 ziyaret geldi.',
    'En çok görüntülenen araç: KDV Hesaplama (90 görüntüleme).',
    'Hemen çıkma oranı yüksek: ziyaretlerin %80 kadarı tek sayfada bitti.',
    'Şüpheli ziyaret (200) insan ziyaretinden (140) fazla; ayrıntı "Bot ve güvenlik" ekranında.']);
$poAz = Ongoru::uret(['bugun' => $poOzet(6), 'dun' => $poOzet(3), 'hafta' => $poOzet(40), 'saat' => '09:30', 'giris' => [['yol' => '/x', 'ziyaret' => 3]],
    'kanallar' => [['kanal' => 'organik', 'ziyaret' => 2]], 'araclar' => [], 'supheli' => 2, 'supheliDahil' => false]);
$eq('panel öngörü (az veri, < 20 ziyaret): yüzde yok, sayı + "az veri"; giriş adı yoksa yol', [count($poAz), str_contains(implode(' ', $poAz), '%'),
    $poAz[0], $poAz[1], $poAz[2], $poAz[3], $poAz[4]], [5, false,
    'Bugün şu ana kadar 6 ziyaret; dünün aynı saatine kadar 3 ziyaret vardı (az veri: yüzde verilmedi).',
    'Bugün şu ana kadar 6 ziyaret; geçen haftanın aynı gününün aynı saatine kadar 40 ziyaret vardı (az veri: yüzde verilmedi).',
    'En çok giriş: /x (3 ziyaret).', 'Arama motorlarından 2 ziyaret (toplam 6; az veri).', '2 şüpheli ziyaret ayrı tutuldu (insan sayılarına katılmadı).']);
$eq('panel öngörü (boş): ziyaret yok satırı; şüpheli dahilse uyarı yok', [Ongoru::uret(['bugun' => $poOzet(0), 'saat' => '08:00', 'supheli' => 3]),
    Ongoru::uret(['bugun' => $poOzet(0), 'saat' => '08:00', 'supheli' => 3, 'supheliDahil' => true])],
    [['Bugün saat 08:00 itibarıyla seçili süzgeçte ziyaret yok.', '3 şüpheli ziyaret ayrı tutuldu (insan sayılarına katılmadı).'],
     ['Bugün saat 08:00 itibarıyla seçili süzgeçte ziyaret yok.']]);
$eq('panel süre metni', [Ongoru::sure(0), Ongoru::sure(45), Ongoru::sure(60), Ongoru::sure(125)], ['0 sn', '45 sn', '1 dk', '2 dk 5 sn']);

// ---------- 2) Süzgeç etiketi, IP gösterimi, sayfa adı ----------
$poSimdi = time();
$eq('panel süzgeç etiketi', [C::suzgecEtiketi(false, false), C::suzgecEtiketi(true, false), C::suzgecEtiketi(false, true), C::suzgecEtiketi(true, true)],
    ['Yalnız insan', 'İnsan + şüpheli', 'İnsan + iç trafik (yönetici)', 'İnsan + şüpheli + iç trafik (yönetici)']);
$eq('panel IP: 7 günden yeni tam, eski/boş zaman maskeli (IPv4 /24, IPv6 /48)', [
    C::ipGoster('203.0.113.77', date('Y-m-d H:i:s', $poSimdi - 3600), $poSimdi), C::ipGoster('203.0.113.77', date('Y-m-d H:i:s', $poSimdi - 8 * 86400), $poSimdi),
    C::ipGoster('2001:db8:1:2::5', $poSimdi - 8 * 86400, $poSimdi), C::ipGoster('203.0.113.77', null, $poSimdi), C::ipGoster('203.0.113.0', $poSimdi - 9 * 86400, $poSimdi)],
    ['203.0.113.77', '203.0.113.0', '2001:db8:1::', '203.0.113.0', '203.0.113.0']);
$eq('panel sayfa adı ve slug çıkarımı', [Rapor::sayfaAdi('/', []), Rapor::sayfaAdi('/araclar/kdv', ['kdv' => 'KDV']), Rapor::sayfaAdi('/gom/kdv', ['kdv' => 'KDV']),
    Rapor::sayfaAdi('/araclar/kdv/pdf', ['kdv' => 'KDV']), Rapor::sayfaAdi('/hakkimizda', []), Rapor::yolSluglari(['/araclar/a', '/gom/a', '/araclar/b/x', '/', '/araclar'])],
    ['Ana sayfa', 'KDV', 'KDV (gömme)', '', '', ['a', 'b']]);

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}

// ---------- 3) Veri: özet ve dönem sorguları (sabit "şimdi": 2026-11-20 15:00) ----------
$db = Database::instance();
$poSil = static function () use ($db): void {
    $db->query('DELETE FROM ' . Depo::ZIYARET);
    $db->query('DELETE FROM ' . Depo::TABLO);
    $db->query('DELETE FROM ' . Depo::GUNLUK);
    $db->query('DELETE FROM ' . Depo::SAATLIK);
};
$poSil();
$poZiyaret = static function (string $bas, int $sn, int $gor, string $kimlik, string $giris, string $kanal = 'dogrudan', string $sinif = 'i', int $ic = 0, string $cikis = '') use ($db): void {
    $db->insert(Depo::ZIYARET, ['gun' => substr($bas, 0, 10), 'kimlik' => $kimlik, 'bas' => $bas, 'son' => date('Y-m-d H:i:s', strtotime($bas) + $sn), 'goruntuleme' => $gor,
        'istek' => $gor, 'giris_yol' => $giris, 'cikis_yol' => $cikis !== '' ? $cikis : $giris, 'kanal' => $kanal, 'motor' => $kanal === 'organik' ? 'Google' : '',
        'kaynak_alan' => '', 'cihaz' => 'masaustu', 'ulke' => 'TR', 'sinif' => $sinif, 'bot_puan' => 0, 'ic' => $ic, 'sure' => $sn]);
};
$poKayit = static function (string $zaman, string $z, string $yol, string $bot = '', string $sinif = 'i', string $ip = '203.0.113.20', string $kaynak = '') use ($db): void {
    $db->insert(Depo::TABLO, ['zaman' => $zaman, 'ziyaretci' => $z, 'ip' => $ip, 'yontem' => 'G', 'yol' => $yol, 'durum' => 200, 'cihaz' => $bot !== '' ? 'bot' : 'masaustu',
        'tarayici' => 'Chrome', 'os' => 'Windows', 'bot' => $bot, 'ulke' => 'TR', 'bolge' => '', 'sehir' => '', 'kaynak' => $kaynak, 'motor' => '', 'ua' => 'Mozilla/5.0 Chrome/131',
        'sinif' => $bot !== '' ? 'b' : $sinif]);
};
$poD = '2026-11-20';
$poDun = '2026-11-19';
$poHafta = '2026-11-13';
$poAn = strtotime($poD . ' 15:00:00');
try {
    $poZiyaret("$poD 10:00:00", 300, 3, 'aaaaaaaaaaaaaaa1', '/araclar/kdv-hesaplama', 'organik', 'i', 0, '/araclar/kdv-hesaplama');
    $poZiyaret("$poD 11:00:00", 0, 1, 'aaaaaaaaaaaaaaa2', '/');
    $poZiyaret("$poD 14:00:00", 600, 2, 'aaaaaaaaaaaaaaa1', '/araclar/kdv-hesaplama', 'organik', 'i', 0, '/iletisim');
    $poZiyaret("$poD 12:00:00", 0, 1, 'aaaaaaaaaaaaaaa3', '/supheli', 'dogrudan', 's');
    $poZiyaret("$poD 13:00:00", 0, 1, 'aaaaaaaaaaaaaaa4', '/ic', 'dogrudan', 'i', 1);
    $poZiyaret("$poD 13:30:00", 0, 1, 'aaaaaaaaaaaaaaa9', '/bot', 'dogrudan', 'b');
    $poZiyaret("$poDun 09:00:00", 0, 1, 'aaaaaaaaaaaaaaa5', '/');
    $poZiyaret("$poDun 16:00:00", 0, 1, 'aaaaaaaaaaaaaaa6', '/');
    $poZiyaret("$poHafta 12:00:00", 0, 1, 'aaaaaaaaaaaaaaa7', '/');
    foreach (['10:00:00', '10:02:00', '10:05:00'] as $s) {
        $poKayit("$poD $s", 'aaaaaaaaaaaaaaa1', '/araclar/kdv-hesaplama');
    }
    $poKayit("$poD 11:00:00", 'aaaaaaaaaaaaaaa2', '/gom/kdv-hesaplama');
    $poKayit("$poD 11:30:00", 'bbbbbbbbbbbbbbb1', '/araclar/kdv-hesaplama', 'Googlebot');
    $poKayit("$poD 12:00:00", 'aaaaaaaaaaaaaaa3', '/araclar/kdv-hesaplama', '', 's');
    $poKdvAd = (string) $db->value("SELECT name FROM tools WHERE slug = 'kdv-hesaplama'");
    $poV = C::ozetVerisi(['supheli' => false, 'ic' => false, 'kovalar' => [0]], $db, $poAn);
    $poVs = C::ozetVerisi(['supheli' => true, 'ic' => true, 'kovalar' => [0, 2, 3]], $db, $poAn);
    $eq('panel özet: bugün (insan) ziyaret/tekil/görüntüleme/hemen çıkma/ort. süre; dün ve geçen hafta AYNI SAATE KADAR', [
        [$poV['bugun']['ziyaret'], $poV['bugun']['tekil'], $poV['bugun']['goruntuleme'], $poV['bugun']['tekSayfa'], $poV['bugun']['cokSayfa'], $poV['bugun']['ortSure']],
        $poV['dun']['ziyaret'], $poV['hafta']['ziyaret'], Rapor::ziyaretOzeti($poDun, $poDun, [0], $db)['ziyaret']],
        [[3, 2, 6, 1, 2, 450], 1, 1, 2]);
    $eq('panel özet süzgeç: şüpheli + iç dahil 5 ziyaret; kova sayıları; bot hiçbir süzgeçte yok', [$poVs['bugun']['ziyaret'], $poV['kova'], $poVs['kova'][1]],
        [5, [0 => 3, 1 => 1, 2 => 1, 3 => 1], 1]);
    $eq('panel özet: giriş sayfası adıyla, kanallar, saatlik ziyaret (bugün/dün), gelecek saat işaretli', [
        array_column($poV['giris'], 'ziyaret', 'yol'), Rapor::sayfaAdi($poV['giris'][0]['yol'], $poV['adlar']) === $poKdvAd && $poKdvAd !== '',
        array_column($poV['kanallar'], 'ziyaret', 'kanal'), [$poV['saatler']['10']['v'], $poV['saatler']['14']['v'], $poV['saatler']['09']['vd'], $poV['saatler']['16']['vd']],
        [$poV['saatler']['15']['gelecek'], $poV['saatler']['16']['gelecek']]],
        [['/araclar/kdv-hesaplama' => 2, '/' => 1], true, ['organik' => 2, 'dogrudan' => 1], [1, 1, 1, 1], [false, true]]);
    $eq('panel araçlar: araç yolları toplanır, gömme ayrı, bot ve (süzgeçsiz) şüpheli hariç; ad tools tablosundan', [
        $poV['araclar'], C::ozetVerisi(['supheli' => true, 'ic' => false, 'kovalar' => [0, 2]], $db, $poAn)['araclar'][0]['g']],
        [[['slug' => 'kdv-hesaplama', 'ad' => $poKdvAd, 'g' => 3, 'z' => 1, 'gomme' => 1]], 4]);
    $eq('panel öngörü (veriden): az veri, yüzde yok, en çok giriş araç adıyla, şüpheli ayrı', [
        str_contains(implode(' ', $poV['ongoru']), '%'), $poV['ongoru'][0], in_array('En çok giriş: ' . $poKdvAd . ' (2 ziyaret).', $poV['ongoru'], true),
        in_array('1 şüpheli ziyaret ayrı tutuldu (insan sayılarına katılmadı).', $poV['ongoru'], true)],
        [false, 'Bugün şu ana kadar 3 ziyaret; dünün aynı saatine kadar 1 ziyaret vardı (az veri: yüzde verilmedi).', true, true]);
    $eq('panel dönem: saatlik ziyaret serisi, çıkış sayfaları, boş aralıkta araç listesi boş', [Rapor::saatlikZiyaret($poDun, $poD, [0], $db),
        array_column(Rapor::cikisSayfalari($poD, $poD, [0], 5, $db), 'ziyaret', 'yol'), Rapor::araclar('2001-01-01', '2001-01-02', [0], 10, $db, $poAn)],
        [["$poDun 09" => 1, "$poDun 16" => 1, "$poD 10" => 1, "$poD 11" => 1, "$poD 14" => 1], ['/' => 1, '/araclar/kdv-hesaplama' => 1, '/iletisim' => 1], []]);
} finally {
    $poSil();
}

// ---------- 4) Ekranlar (alt süreç, index.php): 200, süzgeç başlıkta, boş veri, az veri notu, XSS, eski IP maskeli ----------
$poRoot = dirname(__DIR__, 2);
$poAdmin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$poYon = (int) $db->insert('admins', ['username' => 'test_zp_' . getmypid(), 'name' => 'Test', 'email' => 'zp@example.com',
    'password_hash' => password_hash('Ziyaretci-Panel-1', PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
$poScript = sys_get_temp_dir() . '/zp-istek-' . getmypid() . '.php';
file_put_contents($poScript, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "vergievi.test"; $_SERVER["REMOTE_ADDR"] = "203.0.113.250";
$_SERVER["HTTP_USER_AGENT"] = $o["ua"]; $_SERVER["HTTP_ACCEPT_LANGUAGE"] = "tr-TR";
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_start();
$_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", $o["ua"]); $_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); session_destroy(); });
require ' . var_export($poRoot . '/index.php', true) . ';
');
$poIstek = static function (string $u) use ($poScript, $poYon, $poAdmin): array {
    $j = $poScript . '.' . bin2hex(random_bytes(4)) . '.json';
    file_put_contents($j, json_encode(['u' => $poAdmin . '/ziyaretciler' . $u, 'admin' => $poYon,
        'ua' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36']));
    $out = (string) shell_exec(escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($poScript) . ' ' . escapeshellarg($j) . ' 2>&1');
    @unlink($j);
    return [preg_match('/@@KOD:(\d+)\s*$/', $out, $m) ? (int) $m[1] : 0, (string) preg_replace('/\n@@KOD:\d+\s*$/', '', $out)];
};
$poSorun = static fn (string $o): bool => (bool) preg_match('/(Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:|Uncaught)/', $o);
$poXss = static fn (string $o): bool => str_contains($o, '<img src=x') || str_contains($o, '<script>alert') || str_contains($o, '<b>xss</b>');
$poSatirIci = static fn (string $o): bool => (bool) preg_match('/<script(?![^>]*\bsrc=)(?![^>]*application\/json)[^>]*>/i', $o);
try {
    // Boş veri
    $poSil();
    [$k1, $o1] = $poIstek('');
    [$k2, $o2] = $poIstek('/gecmis?aralik=30');
    $eq('panel boş veri: özet ve dönem 200, uyarısız; "ziyaret yok" öngörüsü, az veri notu, varsayılan süzgeç başlıkta', [$k1, $poSorun($o1), str_contains($o1, 'seçili süzgeçte ziyaret yok'),
        str_contains($o1, 'Az veri'), str_contains($o1, 'Süzgeç: Yalnız insan'), $k2, $poSorun($o2), str_contains($o2, 'Giriş sayfaları'), str_contains($o2, 'Süzgeç: Yalnız insan')],
        [200, false, true, true, true, 200, false, true, true]);

    // Bugünkü veri: XSS'li yol, referer ve araç yolu; şüpheli ve iç ziyaret; 10 gün önceki tam IP (bakım henüz maskelemedi)
    $poBugun = date('Y-m-d');
    $poSaat = date('Y-m-d H:i:s', max(strtotime($poBugun . ' 00:00:05'), time() - 60));
    $poXssYol = '/zy-<img src=x onerror=alert(1)>';
    $poXssArac = '/araclar/<script>alert(2)</script>';
    $poZiyaret($poSaat, 0, 1, 'cccccccccccccc01', $poXssYol);
    $poZiyaret($poSaat, 0, 1, 'cccccccccccccc02', $poXssArac, 'yonlendiren');
    $poZiyaret($poSaat, 0, 1, 'cccccccccccccc03', '/s', 'dogrudan', 's');
    $poZiyaret($poSaat, 0, 1, 'cccccccccccccc04', '/i', 'dogrudan', 'i', 1);
    $poKayit($poSaat, 'cccccccccccccc01', $poXssYol, '', 'i', '203.0.113.21', '<b>xss</b>.example');
    $poKayit($poSaat, 'cccccccccccccc02', $poXssArac, '', 'i', '203.0.113.22', 'a.example');
    $poEskiZ = 'ddddddddddddddd1';
    $poKayit(date('Y-m-d H:i:s', time() - 10 * 86400), $poEskiZ, '/eski', '', 'i', '203.0.113.77');
    $poSayfa = [];
    foreach (['' => 'özet', '?supheli=1&ic=1' => 'özet süzgeçli', '/canli' => 'canlı', '/canli?supheli=1' => 'canlı süzgeçli', '/gecmis?aralik=7' => 'dönem 7',
        '/gecmis?aralik=30&supheli=1' => 'dönem 30 şüpheli', '/gecmis?aralik=bugun' => 'dönem bugün', '/gecmis?aralik=ozel&bas=' . date('Y-m-d', strtotime('-3 days')) . '&bit=' . $poBugun . '&ic=1' => 'dönem özel',
        '/guvenlik?saat=720' => 'güvenlik', '/ziyaretci/' . $poEskiZ => 'eski ziyaretçi'] as $yol => $ad) {
        [$k, $o] = $poIstek($yol);
        $poSayfa[$ad] = [$k, $poSorun($o), $poXss($o), $poSatirIci($o)];
        $poCikti[$ad] = $o;
    }
    $eq('panel ekranlar: hepsi 200, uyarısız, XSS kaçışlı (yol, referer, araç yolu), satır içi betik yok', $poSayfa, array_fill_keys(array_keys($poSayfa), [200, false, false, false]));
    $eq('panel süzgeç başlıkta ve sayımda: varsayılan yalnız insan (2 ziyaret), süzgeçli 4; sekmeler süzgeci taşır; dönem gizli alanları korur', [
        str_contains($poCikti['özet'], 'Süzgeç: Yalnız insan'), str_contains($poCikti['özet süzgeçli'], 'Süzgeç: İnsan + şüpheli + iç trafik (yönetici)'),
        str_contains($poCikti['özet'], 'Bugün şu ana kadar 2 ziyaret'), str_contains($poCikti['özet süzgeçli'], 'Bugün şu ana kadar 4 ziyaret'),
        str_contains($poCikti['özet süzgeçli'], 'gecmis?supheli=1&amp;ic=1'), str_contains($poCikti['dönem özel'], 'name="aralik" value="ozel"'),
        str_contains($poCikti['dönem özel'], 'Süzgeç: İnsan + iç trafik (yönetici)'), str_contains($poCikti['canlı süzgeçli'], 'canli-veri?supheli=1')],
        [true, true, true, true, true, true, true, true]);
    $eq('panel az veri notu ve yöntem açıklaması (çerezsiz, yaklaşık, 30 dk)', [str_contains($poCikti['özet'], 'Az veri: bugün 2 ziyaret'),
        str_contains($poCikti['özet'], 'yüzde verilmedi'), str_contains($poCikti['özet'], 'Tekil ziyaretçi çerezsiz ve yaklaşık sayılır (IP + tarayıcı + dil, günlük'),
        str_contains($poCikti['dönem 7'], 'Ziyaret: 30 dakika hareketsizlikle biter')], [true, true, true, true]);
    $eq('panel XSS: kaçışlı biçimde görünür (giriş yolu, araç yolu, referer alan adı)', [str_contains($poCikti['özet'], e($poXssYol)), str_contains($poCikti['özet'], e('<script>alert(2)</script>')),
        str_contains($poCikti['dönem bugün'], e('<b>xss</b>.example'))], [true, true, true]);
    $eq('panel IP: 7 günden eski kayıt ayrıntı ve güvenlik ekranında maskeli; özet/dönem IP göstermez', [str_contains($poCikti['eski ziyaretçi'], '203.0.113.0'),
        str_contains($poCikti['eski ziyaretçi'] . $poCikti['güvenlik'], '203.0.113.77'), str_contains($poCikti['özet'] . $poCikti['dönem 7'], '203.0.113.2')], [true, false, false]);
    [$kj, $oj] = $poIstek('/canli-veri?supheli=1');
    $eq('panel canlı JSON süzgeçli: ok, seciliSayi alanı', [$kj, json_decode($oj, true)['ok'] ?? null, array_key_exists('seciliSayi', json_decode($oj, true) ?? [])], [200, true, true]);
} finally {
    @unlink($poScript);
    $db->query('DELETE FROM admins WHERE id = ?', [$poYon]);
    $poSil();
}
