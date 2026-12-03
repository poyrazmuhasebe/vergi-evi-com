<?php
declare(strict_types=1);

/**
 * Yönetim paneli duman testi (yalnız MySQL/MariaDB test veritabanında; dev/test-db.php → Config::isTest()).
 * Her yönetim sayfası index.php ile ayrı PHP sürecinde, oturum açmış tam yetkili test yöneticisiyle istenir: 200 ve PHP
 * uyarısı / SQL hatası yok. Ardından sayfadaki kayıt formları DEĞİŞTİRİLMEDEN geri gönderilir (silme/durum/yükleme hariç);
 * "yeni" formları yalnız zorunlu alanlar doldurularak gönderilir (302 beklenir). Böylece
 * katı sql_mode'da boş metnin INT/DATETIME sütununa yazılması, uzunluk aşımı, eksik varsayılan değer gibi canlıda
 * (cPanel MariaDB) ortaya çıkacak hatalar burada yakalanır. Test veritabanı her koşuda yeniden kurulduğu için yazmalar
 * geliştirme verisine dokunmaz. SQLite yapılandırmasında atlanır (yazmalar geliştirme dosyasına gideceği için).
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Config;
use App\Core\Database;

if (!Config::isTest()) {
    return;
}

$db = Database::instance();
$root = dirname(__DIR__, 2);
$admin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$adminId = $db->insert('admins', ['username' => 'test_yonetici_' . getmypid(), 'name' => 'Test Yönetici', 'email' => 'test@example.com',
    'password_hash' => password_hash('Test-Parola-123', PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1, 'must_change_password' => 0,
    'created_at' => Database::now()]);

// Numara talepleri: yeni numara + dahili (detay sayfasındaki ilk düğme "Onayla ve yayımla": onay akışı web üzerinden MySQL'de çalışır)
$tKurum = (int) $db->value('SELECT MIN(k.id) FROM kurumlar k JOIN kurum_numaralari n ON n.kurum_id = k.id WHERE n.gizli = 0');
$tNumara = (int) $db->value('SELECT MIN(id) FROM kurum_numaralari WHERE kurum_id = ? AND gizli = 0', [$tKurum]);
$talepler = [];
foreach ([['tur' => 'yeni_numara', 'birim' => 'Test birimi', 'telefon' => '0212 999 55 44', 'dahili' => '', 'numara_id' => ''],
    ['tur' => 'dahili', 'birim' => '', 'telefon' => '', 'dahili' => '987654', 'numara_id' => (string) $tNumara]] as $tv) {
    [$td, $te] = App\Core\KurumTalep::dogrula($tv + ['kurum_id' => (string) $tKurum, 'kurum_adi' => '', 'il' => '', 'ilce' => '',
        'aciklama' => 'Yönetim duman testi talebi', 'kaynak' => '', 'eposta' => ''], $db);
    $eq('yönetim: test talebi geçerli (' . $tv['tur'] . ')', $te, []);
    $talepler[] = App\Core\KurumTalep::kaydet($db, $td, App\Core\KurumTalep::ipHash('192.0.2.10'));
}

$script = sys_get_temp_dir() . '/yonetim-istek-' . getmypid() . '.php';
file_put_contents($script, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "127.0.0.1"; $_SERVER["HTTP_USER_AGENT"] = "yonetim-testi";
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_start();
$_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "yonetim-testi"); $_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["m"] === "POST") { $_POST["_csrf"] = "deneme-belirteci"; }
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); session_destroy(); });
require ' . var_export($root . '/index.php', true) . ';
');
$istek = static function (string $m, string $u, array $p = []) use ($script, $root, $adminId): array {
    $j = $script . '.json';
    file_put_contents($j, json_encode(['m' => $m, 'u' => $u, 'p' => $p, 'admin' => $adminId]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    $kod = preg_match('/@@KOD:(\d+)\s*$/', $out, $m2) ? (int) $m2[1] : 0;
    return [$kod, $out];
};
// PHP uyarısı, yakalanmamış istisna ya da SQL hatası izi
$sorun = static function (string $out): string {
    if (preg_match('/(?:<b>)?(Warning|Notice|Deprecated|Fatal error)(?:<\/b>)?:\s*(.{0,160})/', $out, $m)) {
        return $m[1] . ': ' . strip_tags($m[2]);
    }
    if (preg_match('/(SQLSTATE\[[^\]]*\][^<\n]{0,160}|\w*Exception: [^<\n]{0,160})/', $out, $m)) {
        return html_entity_decode($m[1]);
    }
    return '';
};
/** Sayfadaki POST formları: [action, alanlar] (değerler sayfada göründüğü gibi). */
$formlar = static function (string $html, string $sayfa, bool $doldur = false): array {
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    $out = [];
    foreach ($dom->getElementsByTagName('form') as $f) {
        if (strtolower($f->getAttribute('method')) !== 'post' || $f->getAttribute('enctype') === 'multipart/form-data') {
            continue;
        }
        $action = $f->getAttribute('action') ?: $sayfa;
        $alan = [];
        $xp = new DOMXPath($dom);
        $dugme = false;
        foreach ($xp->query('.//input|.//select|.//textarea|.//button', $f) as $el) {
            $ad = $el->getAttribute('name');
            $tag = strtolower($el->nodeName);
            $tur = strtolower($el->getAttribute('type'));
            if (($tag === 'button' && $tur !== 'button') || in_array($tur, ['submit', 'image'], true)) {
                // Tarayıcıdaki gibi ilk gönder düğmesi (çoğunlukla adsız "Kaydet"); adı varsa değeri eklenir. Silme düğmesine basılmaz.
                if (!$dugme && $ad !== '' && !preg_match('/sil|delete|remove/i', $el->getAttribute('value'))) {
                    $alan[] = [$ad, $el->getAttribute('value')];
                }
                $dugme = true;
                continue;
            }
            if ($ad === '' || $el->hasAttribute('disabled')) {
                continue;
            }
            if ($tur === 'file' || (in_array($tur, ['checkbox', 'radio'], true) && !$el->hasAttribute('checked'))) {
                continue;
            }
            if ($doldur && $el->hasAttribute('required') && trim($tag === 'textarea' ? $el->textContent : $el->getAttribute('value')) === '') {
                // Yeni kayıt formu: yalnız zorunlu alanlar örnek değerle doldurulur, isteğe bağlılar boş kalır (boş metin → INT/DATETIME vakası).
                $alan[] = [$ad, match (true) {
                    $tur === 'date' => '2027-01-15',
                    $tur === 'number' => '1',
                    $tur === 'email' => 'test@example.com',
                    $tur === 'url' => 'https://example.com',
                    $tur === 'password' => 'Test-Parola-123x',
                    $ad === 'username' => 'testkayit' . getmypid(),
                    default => 'Test kaydı ' . getmypid() . ' ' . substr(md5($sayfa), 0, 6), // sayfaya özgü (slug çakışmasın)
                }];
                continue;
            }
            if ($tag === 'textarea') {
                $alan[] = [$ad, $el->textContent];
            } elseif ($tag === 'select') {
                $sec = null;
                foreach ($xp->query('.//option', $el) as $op) {
                    if ($sec === null || $op->hasAttribute('selected')) {
                        $sec = $op->hasAttribute('value') ? $op->getAttribute('value') : $op->textContent;
                        if ($op->hasAttribute('selected')) {
                            break;
                        }
                    }
                }
                if ($sec !== null) {
                    $alan[] = [$ad, $sec];
                }
            } else {
                $alan[] = [$ad, $el->getAttribute('value')];
            }
        }
        $out[] = [$action, $alan];
    }
    return $out;
};
// name="a[]" / name="a[b]" alanlarını PHP'nin $_POST biçimine çevirir
$postDizisi = static function (array $alan): array {
    $q = implode('&', array_map(static fn ($a) => rawurlencode($a[0]) . '=' . rawurlencode($a[1]), $alan));
    parse_str($q, $p);
    unset($p['_csrf']);
    return $p;
};

$ilkId = static fn (string $t): int => (int) $db->value('SELECT MIN(id) FROM ' . $t);
$sayfalar = ['', '/parola', '/araclar', '/araclar/yeni', '/araclar/' . $ilkId('tools'), '/kategoriler', '/kategoriler/yeni', '/kategoriler/' . $ilkId('tool_categories'),
    '/menu', '/sayfalar', '/sayfalar/yeni', '/sayfalar/' . $ilkId('pages'), '/sayfa-kategorileri', '/seo', '/seo/duzenle?key=home', '/seo/duzenle?key=tool:kdv-hesaplama', '/seo/robots',
    '/gorseller', '/ayarlar', '/hata-bildirimleri', '/kurum-talepleri', '/kurum-talepleri?durum=bekliyor&tur=dahili', '/kurum-talepleri/' . $talepler[0], '/kurum-talepleri/' . $talepler[1], '/kurum-numaralari', '/kurum-numaralari/yeni', '/kurum-numaralari/' . $ilkId('kurumlar'),
    '/beyanname-takvimi', '/beyanname-takvimi/yeni', '/beyanname-takvimi/' . $ilkId('takvim'), '/parametreler', '/esitle', '/gunluk', '/yoneticiler',
    '/yoneticiler/yeni', '/yoneticiler/' . $adminId];
// Değiştirmeden geri gönderilmeyecek eylemler (silme, durum, yükleme, oturum, toplu eşitleme)
$atla = '#/(sil|temizle|cikis|durum|yukle|varsayilan|sirala|onbellek-temizle|esitle(/veritabani)?|parola)$#';
$gonderilen = 0;
try {
    // Ziyaretçi yazmaları: hata bildirimi (sonra yönetimde listelenip durum formu geri gönderilir) ve hatalı giriş denemesi
    [$kod, $out] = $istek('POST', '/hata-bildir', ['sayfa' => '/araclar/kdv-hesaplama', 'aciklama' => 'Yönetim duman testi hata bildirimi', 'eposta' => '', 'web_adresi' => '']);
    $eq('hata bildirimi kaydedilir', [$kod, $sorun($out), (int) $db->value("SELECT COUNT(*) FROM hata_bildirimleri WHERE aciklama = 'Yönetim duman testi hata bildirimi'")], [200, '', 1]);
    $eq('hatalı giriş denemesi kaydedilir', [App\Core\Auth::attempt('test_yonetici_' . getmypid(), 'yanlis-parola', '192.0.2.20'),
        (int) $db->value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0', ['192.0.2.20'])], [false, 1]);
    foreach ($sayfalar as $s) {
        [$kod, $out] = $istek('GET', $admin . $s);
        // Günlük ekranı kayıt dosyalarını gösterir; içindeki eski hata metinleri bu sayfanın hatası değildir.
        $eq('yönetim GET ' . ($s === '' ? '/' : $s), [$kod, $s === '/gunluk' ? '' : $sorun($out)], [200, '']);
        if ($kod !== 200) {
            continue;
        }
        $yeni = str_ends_with($s, '/yeni');
        foreach ($formlar($out, $admin . $s, $yeni) as [$action, $alan]) {
            $yol = (string) parse_url($action, PHP_URL_PATH);
            if (!str_starts_with($yol, $admin . '/') || preg_match($atla, $yol)) {
                continue;
            }
            [$kod2, $out2] = $istek('POST', $action, $postDizisi($alan));
            $gonderilen++;
            if (getenv('YONETIM_TEST_AYRINTI') === '1') {
                echo "  POST {$action} → {$kod2}
";
            }
            $eq(($yeni ? 'yönetim POST (yeni kayıt, yalnız zorunlu alanlar) ' : 'yönetim POST (değiştirmeden) ') . substr($action, strlen($admin)) . ' ← ' . ($s === '' ? '/' : $s), [$yeni ? $kod2 === 302 : in_array($kod2, [200, 302, 303, 422], true), $sorun($out2)], [true, '']);
        }
    }
    $eq('yönetim: en az 8 kayıt formu geri gönderildi', $gonderilen >= 8, true);
} finally {
    @unlink($script);
}
