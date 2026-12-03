<?php
declare(strict_types=1);

/**
 * Yönetim paneli yolu (config admin_path) robots.txt'de ilan edilmez; panelin tüm yanıtları X-Robots-Tag: noindex, nofollow
 * (App::run → App::isAdminPath) ve HTML'de meta robots noindex taşır. CLI'da header() kaydı okunamadığı (headers_list boş)
 * ve web isteği test veritabanını kullanmadığı için başlık, yol kararı + App::run kaynağı üzerinden denetlenir.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Settings;

$ryAdmin = '/' . trim((string) App\Core\Config::get('admin_path', 'yonetim'), '/');
$ryDb = App\Core\Database::instance();
$ryKeep = [Settings::get('site_indexing', '1'), Settings::get('robots_txt')];
$ryDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['1', 'site_indexing']);
$ryDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['', 'robots_txt']);
Settings::flush();
$ryRob = App\Controllers\SeoController::robotsText();
$ryDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ["User-agent: *\nDisallow: {$ryAdmin}/\nDisallow: {$ryAdmin}\nDisallow: /ozel", 'robots_txt']);
Settings::flush();
$ryRob2 = App\Controllers\SeoController::robotsText();
$ryDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$ryKeep[0], 'site_indexing']);
$ryDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$ryKeep[1], 'robots_txt']);
Settings::flush();
$eq('robots.txt: yönetim yolu (admin_path) geçmez (varsayılan ve panel metni)', [
    str_contains($ryRob, "Allow: /\n"), str_contains($ryRob, 'Disallow: /hata-bildir?'), str_contains($ryRob, $ryAdmin),
    str_contains($ryRob2, $ryAdmin), str_contains($ryRob2, 'Disallow: /ozel'),
    // /arama noindex'tir; robots.txt'de ayrıca engellenmez (engellenen sayfanın noindex'i görülemez)
    str_contains($ryRob, 'Disallow: /arama'),
], [true, true, false, false, true, false]);

$ryApp = (string) file_get_contents(ROOT_PATH . '/app/core/App.php');
$ryGiris = App\Core\View::render('admin/login', ['error' => null]);
$eq('yönetim paneli: tüm yanıtlarda X-Robots-Tag noindex, giriş sayfasında meta noindex', [
    App\Core\App::isAdminPath($ryAdmin), App\Core\App::isAdminPath($ryAdmin . '/giris'), App\Core\App::isAdminPath('/'),
    App\Core\App::isAdminPath($ryAdmin . 'x'), App\Core\App::isAdminPath('/araclar/kdv-hesaplama'),
    (bool) preg_match("#if \\(self::isAdminPath\\(\\\$path\\)\\) \\{\\s*(//[^\\n]*\\n\\s*)?header\\('X-Robots-Tag: noindex, nofollow'\\);#", $ryApp),
    str_contains((string) file_get_contents(ROOT_PATH . '/app/controllers/admin/AdminController.php'), "header('X-Robots-Tag: noindex, nofollow');"),
    str_contains($ryGiris, '<meta name="robots" content="noindex,nofollow">'),
], [true, true, false, false, false, true, true, true]);
