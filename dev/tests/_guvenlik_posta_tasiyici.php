<?php
declare(strict_types=1);

/**
 * Posta taşıyıcısı: test koşusu ve üretim dışı ortam gerçek posta göndermez.
 *  - test kipi: config ve izin ne olursa olsun 'file';
 *  - env ≠ production: açık izin (posta_gercek_gonder_gelistirme === true) yoksa 'file'; izin varsa config değeri;
 *  - env = production: config değeri aynen (bugünkü davranış), izin anahtarı etkisiz;
 *  - izin yalnız gerçek true ile verilir ("1", "true", 1 izin sayılmaz).
 * dev/test-araclar.php yükler ($eq).
 */

use App\Core\Config;
use App\Core\Mailer;

if (!Config::isTest()) {
    return;
}

$ptSec = static fn (string $c, bool $t, string $env, bool $izin): string => Mailer::tasiyiciSec($c, $t, $env, $izin);
$eq('posta taşıyıcı: test kipinde her zaman dosya', [
    $ptSec('smtp', true, 'production', false), $ptSec('smtp', true, 'production', true), $ptSec('smtp', true, 'development', true), $ptSec('', true, 'production', false),
], ['file', 'file', 'file', 'file']);
$eq('posta taşıyıcı: üretim dışında izin yoksa dosya', [
    $ptSec('smtp', false, 'development', false), $ptSec('smtp', false, 'staging', false), $ptSec('smtp', false, '', false), $ptSec('', false, 'development', false),
], ['file', 'file', 'file', 'file']);
$eq('posta taşıyıcı: üretim dışında açık izinle config değeri', [$ptSec('smtp', false, 'development', true), $ptSec('file', false, 'development', true)], ['smtp', 'file']);
$eq('posta taşıyıcı: üretimde davranış değişmez', [
    $ptSec('smtp', false, 'production', false), $ptSec('file', false, 'production', false), $ptSec('', false, 'production', false),
    $ptSec('bilinmeyen', false, 'production', false), $ptSec('smtp', false, 'production', true),
], ['smtp', 'file', 'smtp', 'smtp', 'smtp']);

// Gerçek yapılandırmayla: test kipinde izin ve env ne olursa olsun dosya; izin yalnız true ile
$ptRef = new ReflectionProperty(Config::class, 'items');
$ptEski = $ptRef->getValue();
try {
    $ptSonuc = [];
    foreach ([['production', true], ['development', true], ['production', false]] as [$env, $izin]) {
        $ptRef->setValue(null, array_merge($ptEski, ['env' => $env, Mailer::GELISTIRMEDE_GONDER => $izin, 'mail' => ['transport' => 'smtp']]));
        $ptSonuc[] = Mailer::transport();
    }
    $eq('posta taşıyıcı: test kipinde transport() her yapılandırmada dosya', $ptSonuc, ['file', 'file', 'file']);
} finally {
    $ptRef->setValue(null, $ptEski);
}
$eq('posta taşıyıcı: izin anahtarı yalnız true kabul eder (kaynak)', str_contains((string) file_get_contents(dirname(__DIR__, 2) . '/app/core/Mailer.php'),
    'Config::get(self::GELISTIRMEDE_GONDER) === true'), true);
