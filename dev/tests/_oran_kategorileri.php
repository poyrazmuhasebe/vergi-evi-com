<?php
declare(strict_types=1);

/**
 * Oranlar mega menüsü altyapısı (migration 0067):
 *  - Menu::sectionColumns sözleşmesi: sıra, "Diğer" yedeği, kategori yoksa [], show_in_menu, önbellek temizliği
 *  - migration 0067 idempotent; panelden atanmış kategoriye dokunmaz
 *  - Yönetim → Sayfa kategorileri: ekle / yeniden adlandır / slug / sıra / sil (sayfalar kategorisiz kalır), sayfa düzenlemede
 *    kategori seçimi, yetki (icerik), CSRF, audit_log
 *  - Üst menüdeki /oranlar/… bağlantı sayısı = aktif oran sayfası sayısı
 * Yalnız MySQL test veritabanında (yazar; Config::isTest). dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Cache;
use App\Core\Config;
use App\Core\Database;
use App\Core\Menu;

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}

$okDb = Database::instance();
$okRoot = dirname(__DIR__, 2);
$okMig = require $okRoot . '/database/migrations/0067_oran_kategorileri.php';
$okData = require $okRoot . '/database/content/oran-kategorileri.php';
$okAktif = static fn (): int => (int) $okDb->value("SELECT COUNT(*) FROM pages WHERE section = 'oranlar' AND is_active = 1");
$okSlugs = static fn (array $cols): array => array_merge(...array_map(static fn ($c) => array_column($c['pages'], 'slug'), $cols ?: [['pages' => []]]));

// ---------- 1) Seed: 4 kategori, plandaki atama, sözleşme biçimi ----------
Menu::forgetSections();
$okCols = Menu::sectionColumns('oranlar');
$okBek = [];
foreach ($okData['kategoriler']['oranlar'] as [$s, $n, , $pp]) {
    $okBek[] = [$s, $n, count($pp)];
}
$eq('oran kategorileri: 4 sütun, plandaki sıra/ad/sayfa sayısı', array_map(static fn ($c) => [$c['slug'], $c['name'], count($c['pages'])], $okCols), $okBek);
$eq('oran kategorileri: sözleşme anahtarları', [array_keys($okCols[0]), array_keys($okCols[0]['pages'][0])], [['slug', 'name', 'pages'], ['slug', 'title', 'label', 'url']]);
$eq('oran kategorileri: ilk sütun sayfa sırası (sort_order, başlık)', array_column($okCols[0]['pages'], 'slug'),
    array_column($okDb->fetchAll("SELECT p.slug FROM pages p JOIN page_categories c ON c.id = p.category_id WHERE c.slug = 'ucret-sgk' AND p.is_active = 1 ORDER BY p.sort_order, p.title"), 'slug'));
$eq('oran kategorileri: etiket ":" öncesi, url bölüm yolu', [$okCols[0]['pages'][0]['label'], $okCols[0]['pages'][0]['url']],
    [trim((string) preg_replace('/\s*:.*$/su', '', $okCols[0]['pages'][0]['title'])), '/oranlar/' . $okCols[0]['pages'][0]['slug']]);
$eq('oran kategorileri: parametre-merkezi menüde/dizin sütunlarında yok, "Diğer" oluşmaz, sectionHidden\'da', [
    in_array('parametre-merkezi', $okSlugs($okCols), true),
    count($okSlugs($okCols)) + (int) $okDb->value("SELECT COUNT(*) FROM pages WHERE section = 'oranlar' AND is_active = 1 AND show_in_menu = 0"),
    array_column(Menu::sectionColumns('oranlar', true), 'slug'),
    array_column(Menu::sectionHidden('oranlar'), 'slug'),
    count($okSlugs(Menu::sectionColumns('oranlar', true))) + count(Menu::sectionHidden('oranlar')),
    array_keys(Menu::sectionHidden('oranlar')[0]), Menu::sectionHidden('rehber'), Menu::sectionHidden('yok'),
], [false, $okAktif(), ['ucret-sgk', 'vergi-harclar', 'enflasyon-endeks-faiz', 'muhasebe'], ['parametre-merkezi'], $okAktif(),
    ['slug', 'title', 'label', 'url'], [], []]);
// Kategorideki gizli sayfa: menüde yok, dizin modunda kendi sütununda; sectionHidden'da yok
$okDb->query("UPDATE pages SET show_in_menu = 0 WHERE slug = 'tek-duzen-hesap-plani'");
Menu::forgetSections();
$eq('oran kategorileri: kategorideki gizli sayfa — menüde yok, dizinde sütununda, sectionHidden\'da yok', [
    in_array('tek-duzen-hesap-plani', $okSlugs(Menu::sectionColumns('oranlar')), true),
    in_array('tek-duzen-hesap-plani', $okSlugs(Menu::sectionColumns('oranlar', true)), true),
    array_column(Menu::sectionHidden('oranlar'), 'slug')], [false, true, ['parametre-merkezi']]);
$okDb->query("UPDATE pages SET show_in_menu = 1 WHERE slug = 'tek-duzen-hesap-plani'");
// Yayın sırası: kod migration'dan önce gelirse eski önbellek ('menu_section_<bölüm>': yalnız slug, title) okunmaz (anahtar v2)
Menu::forgetSections();
Cache::set('menu_section_oranlar', [['slug' => 'eski-satir', 'title' => 'Eski: satır']], 3600);
$okUy = [];
set_error_handler(static function (int $no, string $msg) use (&$okUy): bool {
    $okUy[] = $msg;
    return true;
});
$okEskiL = Menu::sectionLinks('oranlar');
$okEskiC = Menu::sectionColumns('oranlar');
restore_error_handler();
$eq('oran kategorileri: eski biçimli önbellek satırı uyarı/boş menü üretmez', [$okUy, in_array('/oranlar/eski-satir', array_column($okEskiL, 'url'), true),
    count($okEskiL), count($okEskiC)], [[], false, $okAktif() - 1, 4]);
Menu::forgetSections();
$eq('oran kategorileri: forgetSections eski anahtarı da siler', Cache::get('menu_section_oranlar'), null);
// Rehber konuları 0071 ile (okuma listesi konu etiketi/çipleri); tanımsız bölüm → []
$eq('oran kategorileri: rehber konuları (0071); tanımsız bölüm → []', [array_column(Menu::sectionColumns('rehber'), 'slug'), Menu::sectionColumns('yok'), Menu::sectionColumns('')],
    [['e-fatura-e-arsiv', 'sirket-kurulusu', 'bordro-ve-ucret', 'takvim-ve-tatiller', 'defter-ve-muhasebe', 'vergi-ve-mevzuat', 'gelir-vergisi-beyannamesi', 'vergi-ve-sgk-borclari'], [], []]);
$eq('oran kategorileri: sectionLinks sınırsız (eski 12 sınırı yok), gizli sayfa hariç', count(Menu::sectionLinks('oranlar')),
    (int) $okDb->value("SELECT COUNT(*) FROM pages WHERE section = 'oranlar' AND is_active = 1 AND show_in_menu = 1"));

// ---------- 2) Diğer yedeği, sıra değişimi, önbellek ----------
$okTek = (int) $okDb->value("SELECT id FROM pages WHERE slug = 'tek-duzen-hesap-plani'");
$okTekCat = (int) $okDb->value('SELECT category_id FROM pages WHERE id = ?', [$okTek]);
$okDb->query('UPDATE pages SET category_id = NULL WHERE id = ?', [$okTek]);
$eq('oran kategorileri: önbellek — temizlenmeden eski değer', array_column(Menu::sectionColumns('oranlar'), 'slug'), ['ucret-sgk', 'vergi-harclar', 'enflasyon-endeks-faiz', 'muhasebe']);
Menu::forgetSections();
$okC2 = Menu::sectionColumns('oranlar');
$eq('oran kategorileri: kategorisiz sayfa en sonda "Diğer"', [array_column($okC2, 'slug'), end($okC2)['name'], array_column(end($okC2)['pages'], 'slug')],
    [['ucret-sgk', 'vergi-harclar', 'enflasyon-endeks-faiz', 'muhasebe', 'diger'], 'Diğer', ['tek-duzen-hesap-plani']]);
$okDb->query("UPDATE pages SET category_id = NULL WHERE category_id = (SELECT id FROM page_categories WHERE slug = 'muhasebe')");
$okDb->query("UPDATE page_categories SET sort_order = 1 WHERE slug = 'enflasyon-endeks-faiz'");
Menu::forgetSections();
$eq('oran kategorileri: boş kategori atlanır, sort_order sırası', array_column(Menu::sectionColumns('oranlar'), 'slug'), ['enflasyon-endeks-faiz', 'ucret-sgk', 'vergi-harclar', 'diger']);
$okDb->query("UPDATE page_categories SET sort_order = 30 WHERE slug = 'enflasyon-endeks-faiz'");
$okDb->query("UPDATE pages SET category_id = ? WHERE slug IN ('tek-duzen-hesap-plani', 'amortisman-oranlari-faydali-omur')", [$okTekCat]);
$okDb->query("UPDATE pages SET is_active = 0 WHERE slug = 'asgari-ucret'");
Menu::forgetSections();
$eq('oran kategorileri: pasif sayfa menüde yok', in_array('asgari-ucret', $okSlugs(Menu::sectionColumns('oranlar')), true), false);
$okDb->query("UPDATE pages SET is_active = 1 WHERE slug = 'asgari-ucret'");
Menu::forgetSections();
$eq('oran kategorileri: geri alındı', count($okSlugs(Menu::sectionColumns('oranlar'))), $okAktif() - 1);

// ---------- 3) Migration 0067: eski şemadan kurulum, idempotent, panel atamasına dokunmaz ----------
$okYedek = $okDb->fetchAll("SELECT slug, category_id, show_in_menu FROM pages WHERE section = 'oranlar' ORDER BY slug");
$okDb->pdo()->exec('DROP TABLE page_categories');
$okDb->pdo()->exec('ALTER TABLE pages DROP COLUMN category_id');
$okDb->pdo()->exec('ALTER TABLE pages DROP COLUMN show_in_menu');
Cache::clear();
$okUy = [];
set_error_handler(static function (int $no, string $msg) use (&$okUy): bool {
    $okUy[] = $msg;
    return true;
});
$okEski = [Menu::sectionColumns('oranlar'), count(Menu::sectionLinks('oranlar')), Menu::sectionHidden('oranlar'), Menu::sectionColumns('oranlar', true)];
restore_error_handler();
$eq('oran kategorileri: eski şemada (0067 öncesi, kod önce yayında) menü düz listeye düşer, uyarı yok', [$okEski, $okUy], [[[], $okAktif(), [], []], []]);
($okMig['up'])($okDb);
$okSonra = static fn (): array => $okDb->fetchAll("SELECT p.slug, c.slug AS cat, p.show_in_menu FROM pages p LEFT JOIN page_categories c ON c.id = p.category_id
    WHERE p.section = 'oranlar' ORDER BY p.slug");
$ok1 = $okSonra();
$okBekAtama = [];
foreach ($okData['kategoriler']['oranlar'] as [$s, , , $pp]) {
    foreach ($pp as $p) {
        $okBekAtama[$p] = $s;
    }
}
$eq('migration 0067: atamalar plandaki tabloyla aynı, parametre-merkezi kategorisiz + menüde gizli',
    array_map(static fn ($r) => [$r['slug'], $r['cat'], (int) $r['show_in_menu']], $ok1),
    array_map(static fn ($r) => [$r['slug'], $okBekAtama[$r['slug']] ?? null, $r['slug'] === 'parametre-merkezi' ? 0 : 1], $ok1));
$eq('migration 0067: seed ile aynı sonuç', array_map(static fn ($r) => [$r['slug'], $r['cat'] !== null, (int) $r['show_in_menu']], $ok1),
    array_map(static fn ($r) => [$r['slug'], $r['category_id'] !== null, (int) $r['show_in_menu']], $okYedek));
// Panelden değişiklik: sayfa başka kategoriye, kategori yeniden adlandırılmış, parametre-merkezi menüde gösterilir
$okDb->query("UPDATE pages SET category_id = (SELECT id FROM page_categories WHERE slug = 'muhasebe') WHERE slug = 'asgari-ucret'");
$okDb->query("UPDATE page_categories SET name = 'Ücret, SGK ve memur' WHERE slug = 'ucret-sgk'");
$okDb->query("UPDATE pages SET show_in_menu = 1 WHERE slug = 'parametre-merkezi'");
$ok2 = $okSonra();
($okMig['up'])($okDb);
($okMig['up'])($okDb);
$eq('migration 0067: idempotent — tekrar çalışınca panel atamasına/adına/menü tercihine dokunmaz',
    [$okSonra(), (int) $okDb->value('SELECT COUNT(*) FROM page_categories'), (string) $okDb->value("SELECT name FROM page_categories WHERE slug = 'ucret-sgk'")],
    [$ok2, 4, 'Ücret, SGK ve memur']);
$okDb->query("UPDATE pages SET category_id = (SELECT id FROM page_categories WHERE slug = 'ucret-sgk') WHERE slug = 'asgari-ucret'");
$okDb->query("UPDATE page_categories SET name = 'Ücret ve SGK' WHERE slug = 'ucret-sgk'");
$okDb->query("UPDATE pages SET show_in_menu = 0 WHERE slug = 'parametre-merkezi'");
Menu::forgetSections();
$eq('migration 0067: geri yüklendi', $okSonra(), $ok1);

// ---------- 4) Panel: CRUD, sayfa düzenlemede kategori, yetki, CSRF, audit ----------
$okPid = getmypid();
$okAdmin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$okYeni = static fn (string $rol): int => $okDb->insert('admins', ['username' => 'ok_' . $rol . '_' . $okPid, 'name' => 'Oran kategori ' . $rol,
    'email' => 'ok-' . $rol . '@example.com', 'password_hash' => password_hash('Test-Parola-123', PASSWORD_DEFAULT), 'role' => $rol, 'is_active' => 1,
    'must_change_password' => 0, 'created_at' => Database::now()]);
$okIds = ['admin' => $okYeni('admin'), 'icerik' => $okYeni('icerik'), 'seo' => $okYeni('seo'), 'hesap' => $okYeni('hesap')];
$okDir = sys_get_temp_dir() . '/ok-oturum-' . $okPid;
@mkdir($okDir, 0700);
$okScript = $okDir . '/istek.php';
file_put_contents($okScript, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "192.0.2.67"; $_SERVER["HTTP_USER_AGENT"] = "oran-kategori-testi";
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
session_save_path(' . var_export($okDir, true) . '); session_name("MA_OTURUM"); session_start();
$_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "oran-kategori-testi"); $_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["m"] === "POST") { $_POST["_csrf"] = $o["csrf"]; }
register_shutdown_function(static function (): void { echo "\n@@FLASH:" . (string) ($_SESSION["_flash"]["msg"]["text"] ?? "") . "\n@@KOD:" . http_response_code(); session_destroy(); });
require ' . var_export($okRoot . '/index.php', true) . ';
');
/** @return array{0:int,1:string,2:string} [kod, gövde, flash] */
$okIstek = static function (string $m, string $u, array $p = [], string $rol = 'admin', string $csrf = 'deneme-belirteci', bool $site = false) use ($okScript, $okIds, $okAdmin): array {
    $j = $okScript . '.' . bin2hex(random_bytes(4)) . '.json';
    file_put_contents($j, json_encode(['m' => $m, 'u' => ($site ? '' : $okAdmin) . $u, 'p' => $p, 'admin' => $okIds[$rol], 'csrf' => $csrf]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($okScript) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    preg_match('/@@FLASH:(.*)\n@@KOD:(\d+)\s*$/', $out, $mm);
    return [(int) ($mm[2] ?? 0), $out, (string) ($mm[1] ?? '')];
};
$okUyari = static fn (string $o): bool => (bool) preg_match('/Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:/', $o);
$okCat = static fn (string $slug, string $sec = 'oranlar'): ?array => $okDb->fetch('SELECT * FROM page_categories WHERE section = ? AND slug = ?', [$sec, $slug]);
$okAudit = static fn (string $act): int => (int) $okDb->value('SELECT COUNT(*) FROM audit_log WHERE action = ?', [$act]);
$okKayitAudit = $okAudit('sayfa_kategori_kaydet');

try {
    // Yetki: GET (admin, icerik açık; seo, hesap kapalı) ve menüde görünürlük
    $okG = [];
    foreach (['admin', 'icerik', 'seo', 'hesap'] as $rol) {
        [$k, $o] = $okIstek('GET', '/sayfa-kategorileri', [], $rol);
        $okG[] = $okUyari($o) ? 'uyarı' : $k;
        if ($rol === 'icerik') {
            $okHtml = $o;
        }
    }
    $eq('sayfa kategorileri: yetki GET (admin, icerik, seo, hesap)', $okG, [200, 200, 302, 302]);
    $eq('sayfa kategorileri: ekran içeriği (4 kategori, iki bölüm, yönetim menüsünde bağlantı)', [
        substr_count($okHtml, '/sayfa-kategorileri/kaydet'), str_contains($okHtml, 'Rehberler'), str_contains($okHtml, 'Vergi ve harçlar'),
        (bool) preg_match('#<nav class="adm-side".*href="' . preg_quote($okAdmin, '#') . '/sayfa-kategorileri".*</nav>#s', $okHtml),
    ], [4 + count(App\Controllers\PageController::SECTIONS), true, true, true]);

    // Ekle (icerik rolü), CSRF'siz ekleme reddedilir, seo rolü ekleyemez
    [$k] = $okIstek('POST', '/sayfa-kategorileri/kaydet', ['id' => '0', 'section' => 'oranlar', 'name' => 'CSRF denemesi', 'slug' => 'csrf-deneme', 'sort_order' => '5'], 'icerik', 'yanlis');
    $eq('sayfa kategorileri: CSRF belirteci yanlış → 419, kayıt yok', [$k, $okCat('csrf-deneme')], [419, null]);
    [$k] = $okIstek('POST', '/sayfa-kategorileri/kaydet', ['id' => '0', 'section' => 'oranlar', 'name' => 'Yetkisiz', 'slug' => 'yetkisiz', 'sort_order' => '5'], 'seo');
    $eq('sayfa kategorileri: seo rolü ekleyemez', [$k, $okCat('yetkisiz')], [302, null]);
    [$k, $o, $fl] = $okIstek('POST', '/sayfa-kategorileri/kaydet', ['id' => '0', 'section' => 'oranlar', 'name' => 'Döviz ve faiz', 'slug' => '', 'sort_order' => '35'], 'icerik');
    $okC = $okCat('doviz-ve-faiz');
    $eq('sayfa kategorileri: ekle (slug addan, Türkçe karakter)', [$k, $okUyari($o), $fl, $okC['name'] ?? null, (int) ($okC['sort_order'] ?? 0)], [302, false, 'Kategori kaydedildi.', 'Döviz ve faiz', 35]);
    $eq('sayfa kategorileri: kayıt audit_log\'a yazılır', $okAudit('sayfa_kategori_kaydet'), $okKayitAudit + 1);
    // Hatalı girdiler: ayrılmış slug, aynı bölümde yinelenen slug, boş ad, tanımsız bölüm
    $okH = [];
    foreach ([['diger', 'Diğer kopya', 'oranlar'], ['ucret-sgk', 'Kopya', 'oranlar'], ['bos-ad', '', 'oranlar'], ['tanimsiz', 'Tanımsız', 'yok']] as [$s, $n, $sec]) {
        [, , $fl] = $okIstek('POST', '/sayfa-kategorileri/kaydet', ['id' => '0', 'section' => $sec, 'name' => $n, 'slug' => $s, 'sort_order' => '1'], 'icerik');
        $okH[] = $fl !== 'Kategori kaydedildi.';
    }
    $eq('sayfa kategorileri: geçersiz girdiler reddedilir (diger, yinelenen, boş ad, bölüm)', [$okH, (int) $okDb->value('SELECT COUNT(*) FROM page_categories')], [[true, true, true, true], 5]);
    // Aynı slug başka bölümde serbest (UNIQUE(section, slug))
    $okIstek('POST', '/sayfa-kategorileri/kaydet', ['id' => '0', 'section' => 'rehber', 'name' => 'Muhasebe', 'slug' => 'muhasebe', 'sort_order' => '1'], 'icerik');
    $eq('sayfa kategorileri: aynı slug farklı bölümde eklenebilir', $okCat('muhasebe', 'rehber') !== null, true);

    // Yeniden adlandır + slug + sıra; bölüm değiştirilemez
    [$k, , $fl] = $okIstek('POST', '/sayfa-kategorileri/kaydet', ['id' => (string) $okC['id'], 'section' => 'rehber', 'name' => 'Döviz, faiz ve kur', 'slug' => 'doviz-faiz', 'sort_order' => '36'], 'icerik');
    $okR = $okDb->fetch('SELECT * FROM page_categories WHERE id = ?', [$okC['id']]);
    $eq('sayfa kategorileri: yeniden adlandır, slug, sıra (bölüm sabit)', [$k, $fl, $okR['name'], $okR['slug'], (int) $okR['sort_order'], $okR['section']],
        [302, 'Kategori kaydedildi.', 'Döviz, faiz ve kur', 'doviz-faiz', 36, 'oranlar']);

    // Sayfa düzenleme: kategori seçimi (önbellek temizlenir), başka bölümün kategorisi reddedilir
    $okSayfa = $okDb->fetch("SELECT * FROM pages WHERE slug = 'gecikme-zammi-ve-tecil-faizi-orani'");
    $okForm = static fn (array $p, array $ek): array => $ek + ['title' => $p['title'], 'slug' => $p['slug'], 'section' => $p['section'], 'content' => (string) $p['content'],
        'sort_order' => (string) $p['sort_order'], 'is_active' => '1', 'show_in_menu' => '1', 'category_id' => (string) ($p['category_id'] ?? '')];
    [$k, $o] = $okIstek('GET', '/sayfalar/' . $okSayfa['id'], [], 'icerik');
    $eq('sayfa düzenleme: kategori seçimi (oranlar optgroup, seçili kategori, menü kutusu)', [$k, $okUyari($o),
        (bool) preg_match('#<optgroup label="[^"]*\(/oranlar\)">.*Döviz, faiz ve kur.*</optgroup>#s', $o),
        (bool) preg_match('#<option value="' . (int) $okSayfa['category_id'] . '" selected>#', $o), str_contains($o, 'name="show_in_menu" value="1" checked')],
        [200, false, true, true, true]);
    Menu::sectionColumns('oranlar'); // önbelleği doldur
    [$k, $o] = $okIstek('POST', '/sayfalar/' . $okSayfa['id'], $okForm($okSayfa, ['category_id' => (string) $okC['id']]), 'icerik');
    $okCols2 = Menu::sectionColumns('oranlar');
    $eq('sayfa düzenleme: kategori atanır, menü önbelleği temizlenir (yeni sütun hemen görünür)', [$k, $okUyari($o),
        (int) $okDb->value('SELECT category_id FROM pages WHERE id = ?', [$okSayfa['id']]),
        array_column($okCols2, 'slug'), array_column(array_values(array_filter($okCols2, static fn ($c) => $c['slug'] === 'doviz-faiz'))[0]['pages'] ?? [], 'slug')],
        [302, false, (int) $okC['id'], ['ucret-sgk', 'vergi-harclar', 'enflasyon-endeks-faiz', 'doviz-faiz', 'muhasebe'], ['gecikme-zammi-ve-tecil-faizi-orani']]);
    [$k, $o] = $okIstek('POST', '/sayfalar/' . $okSayfa['id'], $okForm($okSayfa, ['category_id' => (string) $okCat('muhasebe', 'rehber')['id']]), 'icerik');
    $eq('sayfa düzenleme: başka bölümün kategorisi reddedilir', [$k, str_contains($o, 'Seçilen kategori bu bölüme ait değil.'),
        (int) $okDb->value('SELECT category_id FROM pages WHERE id = ?', [$okSayfa['id']])], [200, true, (int) $okC['id']]);
    [$k] = $okIstek('POST', '/sayfalar/' . $okSayfa['id'], $okForm($okSayfa, ['category_id' => '']), 'icerik');
    $eq('sayfa düzenleme: boş = kategorisiz', [$k, $okDb->value('SELECT category_id FROM pages WHERE id = ?', [$okSayfa['id']])], [302, null]);
    [$k] = $okIstek('POST', '/sayfalar/' . $okSayfa['id'], array_diff_key($okForm($okSayfa, ['category_id' => (string) $okC['id']]), ['show_in_menu' => 1]), 'icerik');
    $eq('sayfa düzenleme: "Bölüm menüsünde göster" kapalı → menüde yok', [$k, in_array('gecikme-zammi-ve-tecil-faizi-orani', $okSlugs(Menu::sectionColumns('oranlar')), true)], [302, false]);
    $okIstek('POST', '/sayfalar/' . $okSayfa['id'], $okForm($okSayfa, ['category_id' => (string) $okC['id']]), 'icerik');
    [$k, $o] = $okIstek('GET', '/sayfalar?kategori=' . $okC['id'], [], 'icerik');
    $eq('sayfa listesi: kategori süzgeci', [$k, substr_count($o, '<td class="actions">')], [200, 1]);

    // Sil: sayfalar kategorisiz kalır, menüde "Diğer"; seo rolü silemez; CSRF
    [$k] = $okIstek('POST', '/sayfa-kategorileri/' . $okC['id'] . '/sil', [], 'seo');
    [$k2] = $okIstek('POST', '/sayfa-kategorileri/' . $okC['id'] . '/sil', [], 'icerik', 'yanlis');
    $eq('sayfa kategorileri: silme — seo rolü ve yanlış CSRF reddedilir', [$k, $k2, $okDb->fetch('SELECT id FROM page_categories WHERE id = ?', [$okC['id']]) !== null], [302, 419, true]);
    $okSilAudit = $okAudit('sayfa_kategori_sil');
    Menu::sectionColumns('oranlar');
    [$k, $o, $fl] = $okIstek('POST', '/sayfa-kategorileri/' . $okC['id'] . '/sil', [], 'icerik');
    $okC3 = Menu::sectionColumns('oranlar');
    $eq('sayfa kategorileri: sil → sayfa kategorisiz, menüde "Diğer", audit', [$k, $okUyari($o), str_contains($fl, '1 sayfa kategorisiz'),
        $okDb->fetch('SELECT id FROM page_categories WHERE id = ?', [$okC['id']]), $okDb->value('SELECT category_id FROM pages WHERE id = ?', [$okSayfa['id']]),
        end($okC3)['slug'], array_column(end($okC3)['pages'], 'slug'), $okAudit('sayfa_kategori_sil')],
        [302, false, true, null, null, 'diger', ['gecikme-zammi-ve-tecil-faizi-orani'], $okSilAudit + 1]);
    $okIstek('POST', '/sayfa-kategorileri/' . $okCat('muhasebe', 'rehber')['id'] . '/sil', [], 'icerik');
    $okDb->query("UPDATE pages SET category_id = (SELECT id FROM page_categories WHERE section = 'oranlar' AND slug = 'enflasyon-endeks-faiz') WHERE id = ?", [$okSayfa['id']]);
    Menu::forgetSections();
    $eq('sayfa kategorileri: test verisi geri alındı', [(int) $okDb->value('SELECT COUNT(*) FROM page_categories'), $okSonra()], [4, $ok1]);

    // ---------- 5) Üst menü: /oranlar/… bağlantı sayısı = aktif oran sayfası sayısı ----------
    // Üst menü: kategori sütunlarında menüde gösterilen her aktif oran sayfası tam bir kez (eski 12 sınırı 5 sayfayı düşürüyordu);
    // gizli sayfalar (parametre-merkezi) altta "Tüm oranlar ve parametreler (n)" → /oranlar ile ulaşılır, n = tüm aktif oran sayfaları.
    Menu::forgetSections();
    [$k, $o] = $okIstek('GET', '/hakkimizda', [], 'admin', 'deneme-belirteci', true);
    preg_match('#<header\b.*?</header>#s', $o, $okHdr);
    preg_match_all('#href="[^"]*/oranlar/([a-z0-9-]+)"#', $okHdr[0] ?? '', $okHm);
    $okMenu = array_values(array_unique($okHm[1]));
    sort($okMenu);
    $okGor = array_column($okDb->fetchAll("SELECT slug FROM pages WHERE section = 'oranlar' AND is_active = 1 AND show_in_menu = 1 ORDER BY slug"), 'slug');
    $eq('üst menü: /oranlar/… bağlantıları = menüde gösterilen aktif oran sayfaları (' . count($okGor) . '), altta tümü (' . $okAktif() . ')',
        [$k, $okUyari($o), $okMenu, str_contains($okHdr[0] ?? '', 'Tüm oranlar ve parametreler (' . $okAktif() . ')')], [200, false, $okGor, true]);
} finally {
    $okDb->query('DELETE FROM admins WHERE username LIKE ?', ['ok\_%\_' . $okPid]);
    foreach (glob($okDir . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($okDir);
}
