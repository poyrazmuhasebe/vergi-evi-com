<?php
declare(strict_types=1);

/**
 * Marka: site adı "Site Adı"; eski ad "Muhasebe Araçları" (büyük/küçük harf fark etmez) ana sayfa, araçlar merkezi,
 * bir araç sayfası, gömme sayfası ve yönetim girişinde geçmez; varsayılan ayarlar ve 0029 migration'ı.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Request;
use App\Core\Settings;

$mkEski = static fn (string $h): bool => str_contains(mb_strtolower($h, 'UTF-8'), 'muhasebe araçları') || str_contains(mb_strtolower($h, 'UTF-8'), 'muhasebe araclari');
$mkKeepGet = $_GET;
$_GET = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$mkRender = static function (string $uri, callable $fn): string {
    $_SERVER['REQUEST_URI'] = $uri;
    set_error_handler(static fn () => true);
    ob_start();
    try {
        $fn();
    } catch (Throwable) {
        // yönlendirme/çıkış istisnaları: üretilen çıktı yine denetlenir
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
    }
    return $html;
};

$eq('marka: varsayılan ayarlar', [Settings::get('site_name'), Settings::get('org_name'), Settings::get('home_title')],
    ['Site Adı', 'Site Adı', 'Site Adı – Ücretsiz Vergi, Muhasebe ve Maaş Hesaplama Araçları']);

$mkSayfalar = [
    'ana sayfa' => ['/', static fn () => (new App\Controllers\HomeController())->index(new Request())],
    'araçlar merkezi' => ['/araclar', static fn () => (new App\Controllers\ToolController())->hub(new Request())],
    'araç sayfası' => ['/araclar/kdv-hesaplama', static fn () => (new App\Controllers\ToolController())->showBySlug(new Request(), 'kdv-hesaplama')],
    'gömme sayfası' => ['/gom/kdv-hesaplama', static fn () => (new App\Controllers\ToolController())->embed(new Request(), 'kdv-hesaplama')],
    'yönetim girişi' => ['/yonetim/giris', static function (): void { echo App\Core\View::render('admin/login', ['error' => null]); }],
];
foreach ($mkSayfalar as $mkAd => [$mkUri, $mkFn]) {
    $mkH = $mkRender($mkUri, $mkFn);
    $eq('marka: ' . $mkAd . ' eski adı içermez, Site Adı içerir', [strlen($mkH) > 500, $mkEski($mkH), str_contains($mkH, 'Site Adı')], [true, false, true]);
}
(new ReflectionProperty(App\Core\Embed::class, 'active'))->setValue(null, false);
$mkHome = $mkRender('/', static fn () => (new App\Controllers\HomeController())->index(new Request()));
$eq('marka: ana sayfa başlığı ve JSON-LD', [
    str_contains($mkHome, '<title>Site Adı: KDV, Maaş, Kıdem ve Vergi Hesaplama Araçları</title>'),
    str_contains($mkHome, '"@type":"WebSite","name":"Site Adı"'),
], [true, true]);
$_GET = $mkKeepGet;

// Migration 0029: yalnız eski varsayılana eşit değerler güncellenir
$mkDb = App\Core\Database::instance();
$mkMig = require ROOT_PATH . '/database/migrations/0029_marka_vergi_evi.php';
$mkVal = static fn (string $k) => $mkDb->value('SELECT svalue FROM settings WHERE skey = ?', [$k]);
$mkDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['Muhasebe Araçları', 'site_name']);
$mkDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['Benim Kurumum', 'org_name']);
$mkDb->query('UPDATE media SET alt_text = ? WHERE mkey = ?', ['Muhasebe Araçları', 'logo']);
$mkHak = (string) $mkDb->value('SELECT content FROM pages WHERE slug = ?', ['hakkimizda']);
$mkSeed = '<p>{{site_adi}}, mali müşavirlerin, ön muhasebe çalışanlarının ve işletme sahiplerinin günlük hesaplarını hızlı ve doğru yapabilmesi için hazırlanmış ücretsiz bir araç setidir.</p><p>Her aracın formülü ilgili kanun ve tebliğe dayanır; kullanılan oran ve tutarlar sayfada açıkça gösterilir ve Resmî Gazete\'de yayımlanan değişikliklerle güncellenir.</p>'; // ilk seed metni
$mkDb->query('UPDATE pages SET content = ? WHERE slug = ?', [str_replace('{{site_adi}}', 'Muhasebe Araçları', $mkSeed), 'hakkimizda']);
$mkDb->query('UPDATE seo_meta SET title = ? WHERE route_key = ?', ['Muhasebe Hesaplama Araçları: KDV, Maaş, Kıdem ve Vergi', 'home']);
$mkMig['up']($mkDb);
$eq('migration 0029: eski varsayılan güncellenir, panel değeri korunur', [
    $mkVal('site_name'), $mkVal('org_name'), $mkDb->value('SELECT alt_text FROM media WHERE mkey = ?', ['logo']),
    $mkDb->value('SELECT content FROM pages WHERE slug = ?', ['hakkimizda']) === $mkSeed,
    $mkDb->value('SELECT title FROM seo_meta WHERE route_key = ?', ['home']),
], ['Site Adı', 'Benim Kurumum', 'Site Adı', true, (require ROOT_PATH . '/database/content/seo.php')['home'][0]]);
$mkDb->query('UPDATE pages SET content = ? WHERE slug = ?', [$mkHak, 'hakkimizda']);
$mkDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['Site Adı', 'org_name']);
App\Core\Cache::clear();
Settings::flush();
