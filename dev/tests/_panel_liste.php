<?php
declare(strict_types=1);

/**
 * Panel kullanılabilirlik testi (2026-12): liste arama/süzgeçleri (App\Core\AdminListe), sayfalama, Türkçe karakter duyarsız arama,
 * Site Ayarları "Uygula" (tek ayar) ve "Varsayılana dön" (settings.default_value, migration 0041), parametre dönemlerinde satır
 * uygulama / temel değere dönüş, CSRF ve yetkisiz erişim. Yalnız MySQL/MariaDB test veritabanında (dev/tests/yonetim.php kalıbı:
 * her istek ayrı PHP sürecinde index.php ile). dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\AdminListe;
use App\Core\Config;
use App\Core\Database;

// ---------- 1) Birim: Türkçe karakter duyarsız eşleşme ve sayfalama ----------
$eq('liste: Türkçe karakter duyarsız arama', [
    AdminListe::eslesir('sisli', 'ŞİŞLİ Vergi Dairesi'),
    AdminListe::eslesir('ŞİŞLİ', 'sisli vergi dairesi'),
    AdminListe::eslesir('kdv-hes', 'KDV Hesaplama'),
    AdminListe::eslesir('IĞDIR', 'Iğdır Defterdarlığı'),
    AdminListe::eslesir('kıdem tazminat', 'Kıdem Tazminatı Hesaplama', 'kidem-tazminati-hesaplama'),
    AdminListe::eslesir('kıdem damga', 'Kıdem Tazminatı Hesaplama'),
    AdminListe::eslesir('', 'her şey'),
], [true, true, true, true, true, false, true]);

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}

$db = Database::instance();
$root = dirname(__DIR__, 2);
$admin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');

// ---------- 2) Migration 0041: varsayılan değer sütunu ----------
$eq('ayar varsayılanı: default_value dolu (site adı, B paleti, bool)', [
    $db->value('SELECT default_value FROM settings WHERE skey = ?', ['site_name']),
    $db->value('SELECT default_value FROM settings WHERE skey = ?', ['color_primary']),
    $db->value('SELECT default_value FROM settings WHERE skey = ?', ['embed_aktif']),
    (int) $db->value("SELECT COUNT(*) FROM settings WHERE label <> '' AND default_value IS NULL"),
], ['Site Adı', '#1F3B61', '1', 0]);

// ---------- 3) Panel istekleri ----------
$yeni = static fn (string $rol): int => $db->insert('admins', ['username' => 'test_liste_' . $rol . getmypid(), 'name' => 'Test', 'email' => 'test@example.com',
    'password_hash' => password_hash('Liste-Parola-123', PASSWORD_DEFAULT), 'role' => $rol, 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
$adminId = $yeni('admin');
$seoId = $yeni('seo');
$script = sys_get_temp_dir() . '/liste-istek-' . getmypid() . '.php';
file_put_contents($script, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "127.0.0.1"; $_SERVER["HTTP_USER_AGENT"] = "liste-testi";
if ($o["ajax"]) { $_SERVER["HTTP_X_REQUESTED_WITH"] = "fetch"; $_SERVER["HTTP_ACCEPT"] = "application/json"; }
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_start();
$_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "liste-testi"); $_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["m"] === "POST" && $o["csrf"]) { $_POST["_csrf"] = "deneme-belirteci"; }
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); session_destroy(); });
require ' . var_export($root . '/index.php', true) . ';
');
$istek = static function (string $m, string $u, array $p = [], array $o = []) use ($script, $adminId): array {
    $j = $script . '.json';
    file_put_contents($j, json_encode(['m' => $m, 'u' => $u, 'p' => $p, 'admin' => $o['kim'] ?? $adminId, 'csrf' => $o['csrf'] ?? true, 'ajax' => $o['ajax'] ?? false]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    $kod = preg_match('/@@KOD:(\d+)\s*$/', $out, $m2) ? (int) $m2[1] : 0;
    return [$kod, preg_replace('/\n@@KOD:\d+\s*$/', '', $out)];
};
$json = static fn (string $out): array => (array) json_decode(trim($out), true);
$sorun = static fn (string $out): bool => (bool) preg_match('/(Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:)/', $out);
$ayar = static fn (string $k): string => (string) $db->value('SELECT svalue FROM settings WHERE skey = ?', [$k]);
$sonKayit = static fn (string $action): string => (string) $db->value('SELECT detail FROM audit_log WHERE action = ? ORDER BY id DESC LIMIT 1', [$action]);

try {
    // --- Listeler: süzgeç + Türkçe karakter duyarsız arama + boş sonuç
    [$k, $o] = $istek('GET', $admin . '/araclar?q=KIDEM');
    $eq('liste araçlar: "KIDEM" → Kıdem tazminatı, KDV yok', [$k, $sorun($o), str_contains($o, 'Kıdem Tazminatı'), str_contains($o, '>KDV Hesaplama<'), str_contains($o, 'Süzgeci temizle')], [200, false, true, false, true]);
    [$k, $o] = $istek('GET', $admin . '/araclar?durum=beta&yayin=aktif');
    $betaAktif = (int) $db->value("SELECT COUNT(*) FROM tools WHERE status = 'beta' AND is_active = 1");
    $eq('liste araçlar: durum + yayın süzgeci sayısı', [$k, preg_match('/(\d+) araç bulundu/', $o, $m) ? (int) $m[1] : -1, str_contains($o, 'data-sortable')], [200, $betaAktif, false]);
    [$k, $o] = $istek('GET', $admin . '/araclar?q=zzqxwv');
    $eq('liste araçlar: boş sonuç iletisi', [$k, str_contains($o, 'Süzgece uyan kayıt yok')], [200, true]);
    [, $o] = $istek('GET', $admin . '/araclar');
    $eq('liste araçlar: süzgeçsiz sürükle-bırak sıralama açık', str_contains($o, 'data-sortable'), true);

    $kat = $db->fetch('SELECT id, name FROM tool_categories ORDER BY sort_order LIMIT 1');
    [$k, $o] = $istek('GET', $admin . '/araclar?kategori=' . (int) $kat['id']);
    $eq('liste araçlar: kategori süzgeci', [$k, preg_match('/(\d+) araç bulundu/', $o, $m) ? (int) $m[1] : -1],
        [200, (int) $db->value('SELECT COUNT(*) FROM tools WHERE category_id = ?', [(int) $kat['id']])]);

    $ekranlar = [
        '/sayfalar?bolum=oranlar&q=asgari' => 'sayfa bulundu',
        '/kategoriler?q=VERGI' => 'kategori bulundu',
        '/menu?konum=footer' => 'menü öğesi bulundu',
        '/kurum-numaralari?tur=vergi_dairesi&q=sisli' => 'kurum bulundu',
        '/kurum-talepleri?durum=tum&q=deneme' => 'talep',
        '/beyanname-takvimi?bas=2027-01-01&bit=2027-01-31&tur=' => 'kayıt bulundu',
        '/hata-bildirimleri?q=zzz' => 'Süzgece uyan kayıt yok',
        '/seo?tur=tool&eksik=herhangi' => 'sayfa bulundu',
        '/gorseller?q=LOGO' => 'görsel bulundu',
        '/ayarlar?q=site+adi' => 'ayar bulundu',
        '/ayarlar?degisen=1' => 'ayar bulundu',
        '/parametreler?q=asgari' => 'Parametre dönemleri',
    ];
    foreach ($ekranlar as $u => $beklenen) {
        [$k, $o] = $istek('GET', $admin . $u);
        $eq('liste süzgeci GET ' . $u, [$k, $sorun($o), str_contains($o, $beklenen), str_contains($o, 'data-liste')], [200, false, true, true]);
    }
    [, $o] = $istek('GET', $admin . '/ayarlar?q=site+adi');
    $eq('liste ayarlar: "site adi" → Site adı, diğer gruplar yok', [str_contains($o, 'name="s[site_name]"'), str_contains($o, 'name="s[color_primary]"')], [true, false]);
    [, $o] = $istek('GET', $admin . '/beyanname-takvimi?bas=2027-01-01&bit=2027-01-31');
    preg_match_all('/<td class="nowrap">(\d{2})\.(\d{2})\.(\d{4})/', $o, $tm, PREG_SET_ORDER);
    $eq('liste takvim: tarih aralığı dışında kayıt yok', [count($tm) > 0, array_filter($tm, static fn ($t) => $t[3] . $t[2] !== '202701')], [true, []]);

    // --- Sayfalama: süzgeç parametreleri korunur
    for ($i = 0; $i < 30; $i++) {
        $db->insert('hata_bildirimleri', ['sayfa' => '/araclar/kdv-hesaplama', 'aciklama' => 'Panel listesi sayfalama denemesi ' . $i, 'eposta' => '',
            'durum' => 'yeni', 'yonetici_notu' => '', 'created_at' => Database::now(), 'updated_at' => Database::now()]);
    }
    [$k, $o] = $istek('GET', $admin . '/hata-bildirimleri?q=sayfalama+denemesi&sayfa=2');
    $eq('liste sayfalama: 2. sayfa, süzgeç bağlantıda korunur', [$k, str_contains($o, '30 bildirim bulundu'), str_contains($o, 'Sayfa 2 / 2'),
        str_contains($o, 'hata-bildirimleri?q=sayfalama%20denemesi'), substr_count($o, 'class="card hb-kayit"')], [200, true, true, true, 5]);
    [$k, $o] = $istek('GET', $admin . '/hata-bildirimleri?q=SAYFALAMA&sayfa=99');
    $eq('liste sayfalama: aşan sayfa son sayfaya çekilir', [$k, str_contains($o, 'Sayfa 2 / 2')], [200, true]);
    $db->query("DELETE FROM hata_bildirimleri WHERE aciklama LIKE 'Panel listesi sayfalama denemesi%'");

    // --- Site Ayarları: tek ayar uygula
    $h1 = $ayar('home_h1');
    [$k, $o] = $istek('POST', $admin . '/ayarlar/uygula', ['_uygula' => 'site_name', 's' => ['site_name' => 'Liste Testi Sitesi', 'home_h1' => 'DEĞİŞMEMELİ']], ['ajax' => true]);
    $d = $json($o);
    $eq('ayar uygula: yalnız seçilen ayar kaydedilir (JSON)', [$k, $d['ok'] ?? null, $d['changed'] ?? null, $ayar('site_name'), $ayar('home_h1')], [200, true, true, 'Liste Testi Sitesi', $h1]);
    $eq('ayar uygula: işlem kaydı eski → yeni', str_contains($sonKayit('ayar_uygula'), 'site_name: "Site Adı" → "Liste Testi Sitesi"'), true);
    [$k, $o] = $istek('POST', $admin . '/ayarlar/uygula', ['_uygula' => 'color_primary', 's' => ['color_primary' => 'kirmizi']], ['ajax' => true]);
    $eq('ayar uygula: geçersiz renk reddedilir', [$k, $json($o)['ok'] ?? null, $ayar('color_primary')], [422, false, '#1F3B61']);
    [$k] = $istek('POST', $admin . '/ayarlar/uygula', ['_uygula' => 'home_h1', 's' => ['home_h1' => 'JS kapalı uygula']]);
    $eq('ayar uygula: JS kapalı → yönlendirme', [$k, $ayar('home_h1')], [302, 'JS kapalı uygula']);
    [$k] = $istek('POST', $admin . '/ayarlar/uygula', ['_uygula' => 'contact_email', 's' => ['contact_email' => 'gizli.kisi@example.com']], ['ajax' => true]);
    $eq('ayar uygula: hassas ayar işlem kaydında maskeli', [$k, str_contains($sonKayit('ayar_uygula'), 'gizli.kisi'), str_contains($sonKayit('ayar_uygula'), 'contact_email')], [200, false, true]);

    // --- Varsayılana dön (onay adımı)
    [$k, $o] = $istek('POST', $admin . '/ayarlar/varsayilan', ['_varsayilan' => 'site_name'], ['ajax' => true]);
    $eq('varsayılana dön: onaysız istek reddedilir', [$k, $ayar('site_name')], [422, 'Liste Testi Sitesi']);
    [$k, $o] = $istek('POST', $admin . '/ayarlar/varsayilan', ['_varsayilan' => 'site_name']);
    $eq('varsayılana dön: JS kapalı → onay sayfası', [$k, str_contains($o, 'Evet, varsayılana dön'), str_contains($o, 'Liste Testi Sitesi'), $ayar('site_name')], [200, true, true, 'Liste Testi Sitesi']);
    [$k, $o] = $istek('POST', $admin . '/ayarlar/varsayilan', ['_varsayilan' => 'site_name', 'onay' => '1'], ['ajax' => true]);
    $d = $json($o);
    $eq('varsayılana dön: onaylı → varsayılan değer', [$k, $d['ok'] ?? null, $d['value'] ?? null, $d['changed'] ?? null, $ayar('site_name')], [200, true, 'Site Adı', false, 'Site Adı']);
    $eq('varsayılana dön: işlem kaydı', str_contains($sonKayit('ayar_varsayilan'), 'site_name: "Liste Testi Sitesi" → "Site Adı"'), true);
    [, $o] = $istek('GET', $admin . '/ayarlar');
    $eq('ayarlar ekranı: varsayılan metni, Uygula ve Varsayılana dön düğmeleri', [str_contains($o, 'Varsayılan:'), substr_count($o, 'data-ayar-uygula') > 50,
        (bool) preg_match('/name="_varsayilan" value="site_name"[^>]*disabled/', $o), (bool) preg_match('/name="_varsayilan" value="home_h1"(?![^>]*disabled)[^>]*>/', $o)], [true, true, true, true]);
    $istek('POST', $admin . '/ayarlar/varsayilan', ['_varsayilan' => 'home_h1', 'onay' => '1']);
    $istek('POST', $admin . '/ayarlar/varsayilan', ['_varsayilan' => 'contact_email', 'onay' => '1']);

    // --- Toplu kayıt: gönderilmeyen (süzgeçle gizlenen) onay kutusu kapanmaz
    $embed = $ayar('embed_aktif');
    [$k] = $istek('POST', $admin . '/ayarlar', ['s' => ['site_name' => 'Site Adı']]);
    $eq('toplu kayıt: gönderilmeyen bool ayara dokunulmaz', [$k, $ayar('embed_aktif')], [302, $embed]);

    // --- CSRF ve yetki
    [$k] = $istek('POST', $admin . '/ayarlar/uygula', ['_uygula' => 'site_name', 's' => ['site_name' => 'CSRF yok']], ['csrf' => false, 'ajax' => true]);
    $eq('ayar uygula: CSRF belirteci olmadan reddedilir', [$k, $ayar('site_name')], [419, 'Site Adı']);
    [$k] = $istek('POST', $admin . '/ayarlar/uygula', ['_uygula' => 'site_name', 's' => ['site_name' => 'Yetkisiz']], ['kim' => $seoId, 'ajax' => true]);
    $eq('ayar uygula: ayar izni olmayan (SEO) reddedilir', [$k === 403 || $k === 302, $ayar('site_name')], [true, 'Site Adı']);
    [$k] = $istek('POST', $admin . '/ayarlar/varsayilan', ['_varsayilan' => 'color_primary', 'onay' => '1'], ['kim' => $seoId, 'ajax' => true]);
    $eq('varsayılana dön: yetkisiz reddedilir', $k === 403 || $k === 302, true);
    [$k] = $istek('GET', $admin . '/ayarlar', [], ['kim' => $seoId]);
    $eq('ayarlar: yetkisiz GET reddedilir', in_array($k, [302, 403], true), true);

    // --- Parametre dönemleri: satır uygula / temel değere dön
    $istek('POST', $admin . '/parametreler/donem', ['valid_from' => '2031-01-01', 'note' => 'liste testi']);
    [$k, $o] = $istek('POST', $admin . '/parametreler/uygula', ['valid_from' => '2031-01-01', '_uygula' => 'asgari_ucret_brut',
        'v' => ['asgari_ucret_brut' => '99999,5', 'asgari_ucret_net' => '1']], ['ajax' => true]);
    $d = $json($o);
    $pv = static fn (string $k): mixed => $db->value("SELECT svalue FROM param_values WHERE skey = ? AND valid_from = '2031-01-01'", [$k]);
    $eq('parametre uygula: yalnız seçilen parametre', [$k, $d['ok'] ?? null, $d['set'] ?? null, $pv('asgari_ucret_brut'), $pv('asgari_ucret_net')], [200, true, true, '99999.5', null]);
    [$k, $o] = $istek('POST', $admin . '/parametreler/uygula', ['valid_from' => '2031-01-01', '_uygula' => 'asgari_ucret_brut', 'v' => ['asgari_ucret_brut' => 'abc']], ['ajax' => true]);
    $eq('parametre uygula: hatalı değer reddedilir', [$k, $pv('asgari_ucret_brut')], [422, '99999.5']);
    [, $o] = $istek('GET', $admin . '/parametreler?dolu=1');
    $eq('parametreler: "yalnız girilenler" süzgeci', [str_contains($o, 'name="v[asgari_ucret_brut]"'), str_contains($o, 'name="v[asgari_ucret_net]"')], [true, false]);
    [$k, $o] = $istek('POST', $admin . '/parametreler/varsayilan', ['valid_from' => '2031-01-01', '_varsayilan' => 'asgari_ucret_brut']);
    $eq('parametre varsayılana dön: JS kapalı → onay sayfası', [$k, str_contains($o, 'Evet, temel değere dön'), $pv('asgari_ucret_brut')], [200, true, '99999.5']);
    [$k, $o] = $istek('POST', $admin . '/parametreler/varsayilan', ['valid_from' => '2031-01-01', '_varsayilan' => 'asgari_ucret_brut', 'onay' => '1'], ['ajax' => true]);
    $eq('parametre varsayılana dön: onaylı → dönem değeri silinir', [$k, $json($o)['set'] ?? null, $pv('asgari_ucret_brut'), str_contains($sonKayit('parametre_varsayilan'), 'asgari_ucret_brut')], [200, false, null, true]);
    [$k] = $istek('POST', $admin . '/parametreler/uygula', ['valid_from' => '2031-01-01', '_uygula' => 'asgari_ucret_brut', 'v' => ['asgari_ucret_brut' => '5']], ['kim' => $seoId, 'ajax' => true]);
    $eq('parametre uygula: yetkisiz reddedilir', [$k === 403 || $k === 302, $pv('asgari_ucret_brut')], [true, null]);
    $db->delete('param_values', 'valid_from = ?', ['2031-01-01']);
} finally {
    @unlink($script);
    $db->delete('admins', 'id IN (?, ?)', [$adminId, $seoId]);
}
