<?php
declare(strict_types=1);

/**
 * Dizi/skaler karışıklığı taraması: her aktif aracın formundaki her alan adı ?ad[]=1 (dizi) olarak gönderildiğinde,
 * dizi bekleyen alanlar (ad[]) ise ?ad=1 (skaler) olarak gönderildiğinde sayfa PHP uyarısı/istisnası üretmemeli
 * ("Array to string conversion" vb.). dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Request;
use App\Core\Tools;

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$keepGet = $_GET;

$render = static function (array $tool, array $get): array {
    $_GET = $get;
    $problems = [];
    set_error_handler(static function (int $no, string $msg, string $file, int $line) use (&$problems): bool {
        if (str_contains($msg, 'headers already sent') || str_contains($msg, 'Cannot modify header') || str_contains($msg, 'Cannot set response code')) {
            return true;
        }
        $problems[] = $msg . ' (' . basename($file) . ':' . $line . ')';
        return true;
    });
    ob_start();
    try {
        (new App\Controllers\ToolController())->show(new Request(), $tool);
    } catch (Throwable $e) {
        $problems[] = get_class($e) . ': ' . $e->getMessage();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
    }
    return [$html, array_values(array_unique($problems))];
};

foreach (Tools::active() as $tool) {
    $manifest = Tools::manifest((string) $tool['module']);
    if (!$manifest || !isset($manifest['render']) || ($tool['module'] ?? '') === 'earsiv') {
        continue;
    }
    $tool = Tools::bySlug((string) $tool['slug']) ?? $tool;
    $_SERVER['REQUEST_URI'] = '/araclar/' . $tool['slug'];
    [$html] = $render($tool, []);
    preg_match_all('/\bname="([A-Za-z0-9_]+)(\[\])?"/', $html, $m, PREG_SET_ORDER);
    $names = [];
    foreach ($m as $x) {
        if ($x[1] !== 'q' && !str_starts_with($x[1], '_')) {
            $names[$x[1]] = isset($x[2]) && $x[2] === '[]';
        }
    }
    $names['donem'] ??= false;
    $all = [];
    $found = [];
    foreach ($names as $name => $isList) {
        $get = [$name => $isList ? '1' : ['1']];
        $all += $get;
        [, $p] = $render($tool, $get);
        foreach ($p as $msg) {
            $found[] = $name . ': ' . $msg;
        }
    }
    [, $p] = $render($tool, $all);
    foreach ($p as $msg) {
        $found[] = '(hepsi): ' . $msg;
    }
    $eq('dizi parametre uyarısız: ' . $tool['slug'], array_values(array_unique($found)), []);
}
$_GET = $keepGet;
