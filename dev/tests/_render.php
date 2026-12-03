<?php
declare(strict_types=1);

/**
 * Duman testi: modülü olan her aktif aracın sayfası (girdisiz GET) PHP uyarısı/notu/istisnası olmadan üretilmeli.
 * Parametre adı uyuşmazlığı gibi yalnızca sayfa render edilince ortaya çıkan hataları yakalar.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Request;
use App\Core\Tools;

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$keepGet = $_GET;
$_GET = [];
foreach (Tools::active() as $tool) {
    $manifest = Tools::manifest((string) $tool['module']);
    if (!$manifest || !isset($manifest['render']) || ($tool['module'] ?? '') === 'earsiv') {
        continue; // e-Arşiv oturum/GİB gerektirir; dev/test-earsiv.php kapsar
    }
    $_SERVER['REQUEST_URI'] = '/araclar/' . $tool['slug'];
    $problems = [];
    set_error_handler(static function (int $no, string $msg, string $file, int $line) use (&$problems): bool {
        if (str_contains($msg, 'headers already sent') || str_contains($msg, 'Cannot modify header') || str_contains($msg, 'Cannot set response code')) {
            return true; // CLI: önceki test çıktısı yüzünden; sayfa hatası değil
        }
        $problems[] = $msg . ' (' . basename($file) . ':' . $line . ')';
        return true;
    });
    ob_start();
    try {
        $c = new App\Controllers\ToolController();
        $c->show(new Request(), Tools::bySlug((string) $tool['slug']) ?? $tool);
    } catch (Throwable $e) {
        $problems[] = get_class($e) . ': ' . $e->getMessage();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
    }
    $eq('sayfa uyarısız: ' . $tool['slug'], $problems, []);
    $eq('sayfa içerikli: ' . $tool['slug'], str_contains($html, '<h1') && strlen($html) > 2000, true);
}
$_GET = $keepGet;
