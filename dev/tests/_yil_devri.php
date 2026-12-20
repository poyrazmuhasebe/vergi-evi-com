<?php
declare(strict_types=1);

/**
 * Yıl devri koruması (App\Core\YilDevri) ve otomatik güncellemenin
 * yazım yeri: 2026 → 2027 benzetiminde 2026'da yürürlüğe giren dönemli değerler (0049/0062 kayıtları, OG'nin yazdıkları) kaybolmaz,
 * geçmiş tarihli hesaplar değişmez; yıla bağlı anahtarlar (…_YYYY_1) Site Ayarları'na yazılır. AĞ YOK.
 * Uygulayici kendi veritabanı işlemini açtığı için bölümler değiştirdikleri satırları sonunda elle geri yükler (gerçek controller
 * bölümü ayrı süreçte Site Ayarları → Uygula çağırır). dev/test-araclar.php tarafından yüklenir ($eq kullanılır).
 */

use App\Core\Database;
use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Uygulayici;
use App\Core\Settings;
use App\Core\Tax;
use App\Core\YilDevri;

$ydDb = Database::instance();
$ydAt = static fn (string $s): DateTimeImmutable => new DateTimeImmutable($s);
$ydTemizle = static function (): void {
    Settings::flush();
    Tax::flush();
};
$ydTaban = Tax::baseYear();
// Başlangıç verisinde gerçek 2027 taslak dönemi (ve ilgili satırlar) bulunabilir; test aynı anahtarlara yazdığı için bunları
// kenara alır, her bölümün sonunda geri koyar (tek başına koşuda yinelenen anahtar hatası, tam koşuda sonraki testlere veri kaybı olmasın).
$ydKosul = "valid_from IN ('2026-12-01', '2027-01-01') OR skey IN ('emeklizam_tufe_2026_1', 'kdv_genel')";
$ydSeedAl = static function () use ($ydDb, $ydKosul): array {
    $rows = $ydDb->fetchAll('SELECT * FROM param_values WHERE ' . $ydKosul);
    $ydDb->delete('param_values', $ydKosul);
    return $rows;
};
$ydSeedGeri = static function (array $rows) use ($ydDb, $ydKosul): void {
    $ydDb->delete('param_values', $ydKosul);
    foreach ($rows as $r) {
        $ydDb->insert('param_values', $r);
    }
};
$eq('yıl devri: test temel yılı 2026', $ydTaban, 2026);
if ($ydTaban !== 2026) {
    return;
}

// ---------- Birim (değişen satırlar sonunda geri yüklenir)
$ydSakla = $ydDb->fetchAll("SELECT skey, svalue FROM settings WHERE skey IN ('parametre_yili', 'emeklizam_tufe_2026_1', 'kdv_genel')");
$ydSeed = $ydSeedAl();
try {
    $ydTemizle();
    $ydDepo = new Depo();
    $ydUyg = new Uygulayici($ydDepo, '2026-12-02');
    $ydUygula = static function (array $d) use ($ydUyg): array {
        $d['uygulandi'] = false;
        return $ydUyg->uygula([$d]);
    };

    // (a) Yıla bağlı anahtar → Site Ayarları temel değeri (dönemli kayıt YOK); geri al aynı hedefle
    $ydEmekliOnce = (string) Settings::get('emeklizam_tufe_2026_1');
    $y = $ydUygula(Sonuc::deger('emeklizam_tufe_2026_1', '18.50', '2026-07-03', 'test', true));
    $ydTemizle();
    $eq('yıl devri (a): emeklizam_tufe_2026_1 settings\'e yazılır', [$y[0]['hedef']['tablo'] ?? null, Settings::get('emeklizam_tufe_2026_1'),
        (int) $ydDb->value("SELECT COUNT(*) FROM param_values WHERE skey = 'emeklizam_tufe_2026_1'"), Depo::yilaBagliMi('memurzam_enflasyon_2027_2'), Depo::yilaBagliMi('kidem_tavani_2')],
        ['settings', '18.50', 0, true, false]);
    $ydUyg->geriAl($y);
    $ydTemizle();
    $eq('yıl devri (a): geri al temel değeri döndürür', Settings::get('emeklizam_tufe_2026_1'), $ydEmekliOnce);
    $ydUygula(Sonuc::deger('emeklizam_tufe_2026_1', '18.50', '2026-07-03', 'test', true));

    // MINOR-1: OG'nin dönemli yazımı dönem satırını (parametre_yili) da açar; geri al boş kalan satırı kaldırır
    $y = $ydUygula(Sonuc::deger('kdv_genel', '21', '2026-12-01', 'test', true));
    $eq('yıl devri: OG dönemli yazımı dönem satırı açar (Parametre dönemleri düzenleyebilir)', [$y[0]['hedef']['tablo'] ?? null,
        $ydDb->value("SELECT status FROM param_values WHERE skey = 'parametre_yili' AND valid_from = '2026-12-01'"),
        $ydDb->value("SELECT note FROM param_values WHERE skey = 'parametre_yili' AND valid_from = '2026-12-01'")], ['param_values', 'yayinda', Depo::DONEM_NOTU]);
    $ydUyg->geriAl($y);
    $eq('yıl devri: geri al OG dönem satırını da kaldırır', (int) $ydDb->value("SELECT COUNT(*) FROM param_values WHERE valid_from = '2026-12-01'"), 0);
    $ydUygula(Sonuc::deger('kdv_genel', '21', '2026-12-01', 'test', true));
    $ydTemizle();

    // Yıl devri öncesi durum (temel 2026)
    $ydAnahtarlar = ['gecikme_zammi_aylik', 'vergi_tecil_faizi', 'sgk_tecil_faizi', 'kdv_genel', 'emeklizam_tufe_2026_1'];
    $ydOnce = array_map(static fn (string $k): string => Tax::getAt($k, $ydAt('2027-02-01')), $ydAnahtarlar);
    $ydGecmis = array_map(static fn (string $k): array => [Tax::getAt($k, $ydAt('2026-06-01')), Tax::getAt($k, $ydAt('2026-11-30'))], $ydAnahtarlar);
    $ydZaman = Tax::timeline('vergi_tecil_faizi');
    $eq('yıl devri: 2026 temelinde 2027 tarihindeki değerler', $ydOnce, ['3.2', '29', '29', '21', '18.50']);

    // Korumasız devir: değerler kaybolur (sorunun kanıtı)
    Settings::set('parametre_yili', '2027');
    $ydTemizle();
    $eq('yıl devri: korumasız devirde 2026 dönem değerleri 2027\'de görünmez', [Tax::getAt('gecikme_zammi_aylik', $ydAt('2027-02-01')), Tax::getAt('sgk_tecil_faizi', $ydAt('2027-02-01'))],
        [Settings::get('gecikme_zammi_aylik'), Settings::get('sgk_tecil_faizi')]);
    Settings::set('parametre_yili', '2026');
    $ydTemizle();

    // Engel: yeni yılın 1 Ocak'ında taslak dönem
    $ydDb->insert('param_values', ['skey' => 'parametre_yili', 'valid_from' => '2027-01-01', 'svalue' => '2027', 'status' => 'taslak', 'note' => 'test', 'updated_at' => Database::now()]);
    $ydEngel = YilDevri::engel(2026, 2027);
    $eq('yıl devri: 2027-01-01 taslak dönem varsa engel + liste', [$ydEngel !== null, str_contains((string) $ydEngel, 'gecikme_zammi_aylik'),
        str_contains((string) $ydEngel, 'sgk_tecil_faizi'), YilDevri::engel(2026, 2026), YilDevri::engel(2027, 2026)], [true, true, true, null, null]);
    $ydDb->delete('param_values', 'valid_from = ?', ['2027-01-01']);
    $eq('yıl devri: taslak yokken engel yok', YilDevri::engel(2026, 2027), null);

    $ydListe = array_column(YilDevri::tasinacaklar(2026, 2027, ['vergi_tecil_faizi']), 'skey');
    $eq('yıl devri: aynı istekte temel değeri değişen anahtar atlanır; yıla bağlı anahtar listede yok', [in_array('vergi_tecil_faizi', $ydListe, true),
        in_array('gecikme_zammi_aylik', $ydListe, true), in_array('emeklizam_tufe_2026_1', $ydListe, true)], [false, true, false]);

    // Korumalı devir: 2026 → 2027
    Settings::set('parametre_yili', '2027');
    $ydTasinan = YilDevri::tasi(2026, 2027);
    $ydTemizle();
    $ydTasinanK = array_column($ydTasinan, 'skey');
    sort($ydTasinanK);
    $eq('yıl devri: taşınan anahtarlar', $ydTasinanK, ['gecikme_zammi_aylik', 'kdv_genel', 'sgk_tecil_faizi', 'vergi_tecil_faizi']);
    $eq('yıl devri: 2027 tarihinde değerler kaybolmaz', array_map(static fn (string $k): string => Tax::getAt($k, $ydAt('2027-02-01')), $ydAnahtarlar), $ydOnce);
    $eq('yıl devri: geçmiş tarihli değerler değişmez', array_map(static fn (string $k): array => [Tax::getAt($k, $ydAt('2026-06-01')), Tax::getAt($k, $ydAt('2026-11-30'))], $ydAnahtarlar), $ydGecmis);
    $ydZaman2 = Tax::timeline('vergi_tecil_faizi');
    $eq('yıl devri: tecil faizi zaman çizelgesi 2027 öncesinde aynı', array_values(array_filter($ydZaman2, static fn ($r) => $r[0] < '2027-01-01')),
        array_values(array_filter($ydZaman, static fn ($r) => $r[0] < '2027-01-01')));
    $eq('yıl devri: 2027-01-01 dönem satırı yayında; temel değerler değişmedi; işlem kaydı', [
        $ydDb->value("SELECT status FROM param_values WHERE skey = 'parametre_yili' AND valid_from = '2027-01-01'"),
        Settings::get('gecikme_zammi_aylik') !== '3.2', (bool) $ydDb->value("SELECT 1 FROM audit_log WHERE action = 'parametre_yil_devri'")], ['yayinda', true, true]);
    $eq('yıl devri: ikinci kez çalışınca bir şey taşımaz', YilDevri::tasi(2026, 2027), []);
    $eq('yıl devri: OG geçmiş notu (dönemli / yıla bağlı)', [str_contains(Depo::hedefNotu(['tur' => 'deger', 'param' => 'gecikme_zammi_aylik']), 'yeni yılın 1 Ocak'),
        str_contains(Depo::hedefNotu(['tur' => 'deger', 'param' => 'emeklizam_tufe_2027_1']), 'Site Ayarları'), Depo::hedefNotu(['tur' => 'tablo_satir', 'param' => 'kira_artis_tablosu'])],
        [true, true, '']);
} finally {
    foreach ($ydSakla as $r) {
        $ydDb->update('settings', ['svalue' => $r['svalue']], 'skey = :k', ['k' => $r['skey']]);
    }
    $ydSeedGeri($ydSeed);
    $ydDb->delete('audit_log', "action = 'parametre_yil_devri'");
    Settings::flush();
    Tax::flush();
    App\Core\Cache::clear();
}

// ---------- Gerçek controller: Site Ayarları → Uygula (parametre_yili 2027) yıl devrini yapar; taslak dönemde 409 (ayrı süreç; _og_panel kalıbı)
if (!App\Core\Config::isTest() || $ydDb->driver() !== 'mysql') {
    return;
}
$ydPanel = '/' . trim((string) App\Core\Config::get('admin_path', 'yonetim'), '/');
$ydAdmin = $ydDb->insert('admins', ['username' => 'test_yd_' . getmypid(), 'name' => 'Test', 'email' => 'test@example.com',
    'password_hash' => password_hash('Yd-Parola-123', PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
$ydBetik = sys_get_temp_dir() . '/yd-istek-' . getmypid() . '.php';
file_put_contents($ydBetik, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = "POST"; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "127.0.0.1"; $_SERVER["HTTP_USER_AGENT"] = "yd-testi";
$_SERVER["HTTP_X_REQUESTED_WITH"] = "fetch"; $_SERVER["HTTP_ACCEPT"] = "application/json";
$_POST = $o["p"];
session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_start();
$_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "yd-testi"); $_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id(); $_POST["_csrf"] = "deneme-belirteci";
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); session_destroy(); });
require ' . var_export(ROOT_PATH . '/index.php', true) . ';
');
$ydIstek = static function (string $yil) use ($ydBetik, $ydAdmin, $ydPanel): array {
    $j = $ydBetik . '.json';
    file_put_contents($j, json_encode(['u' => $ydPanel . '/ayarlar/uygula', 'p' => ['_uygula' => 'parametre_yili', 's' => ['parametre_yili' => $yil]], 'admin' => $ydAdmin]));
    $out = (string) shell_exec(escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($ydBetik) . ' ' . escapeshellarg($j) . ' 2>&1');
    @unlink($j);
    $kod = preg_match('/@@KOD:(\d+)\s*$/', $out, $m) ? (int) $m[1] : 0;
    return [$kod, (array) json_decode(trim((string) preg_replace('/\n@@KOD:\d+\s*$/', '', $out)), true)];
};
$ydSeed2 = $ydSeedAl();
try {
    $ydDb->insert('param_values', ['skey' => 'parametre_yili', 'valid_from' => '2027-01-01', 'svalue' => '2027', 'status' => 'taslak', 'note' => 'test', 'updated_at' => Database::now()]);
    [$k, $j] = $ydIstek('2027');
    Settings::flush();
    $eq('yıl devri (controller): taslak 2027 dönemi varken 409, yıl değişmez', [$k, str_contains((string) ($j['message'] ?? ''), 'sgk_tecil_faizi'), Settings::get('parametre_yili')], [409, true, '2026']);
    $ydDb->delete('param_values', 'valid_from = ?', ['2027-01-01']);
    [$k, $j] = $ydIstek('2027');
    Settings::flush();
    Tax::flush();
    $eq('yıl devri (controller): Uygula → yıl 2027, değerler taşındı, mesajda liste', [$k, Settings::get('parametre_yili'), str_contains((string) ($j['message'] ?? ''), 'Yıl devri'),
        Tax::getAt('gecikme_zammi_aylik', $ydAt('2027-03-01')), Tax::getAt('sgk_tecil_faizi', $ydAt('2027-03-01')), Tax::getAt('vergi_tecil_faizi', $ydAt('2026-11-20'))],
        [200, '2027', true, '3.2', '29', '39']);
} finally {
    $ydDb->update('settings', ['svalue' => '2026'], 'skey = :k', ['k' => 'parametre_yili']);
    $ydSeedGeri($ydSeed2);
    $ydDb->delete('admins', 'id = ?', [$ydAdmin]);
    @unlink($ydBetik);
    Settings::flush();
    Tax::flush();
    App\Core\Cache::clear();
}
