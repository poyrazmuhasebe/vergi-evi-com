<?php
declare(strict_types=1);

/**
 * Kurum rehberinin aylık GİB kontrolü (App\Core\KurumKontrol\Kontrol): GİB "Adres ve Telefon Bilgileri" rehberini yavaşça tarar (~2.800
 * istek, ~7 saat), sitedeki kurum numaralarıyla karşılaştırır, yalnız güvenli değişiklikleri (mevcut birimin numarası/dahilisi, mevcut
 * kuruma yeni numara) eşik + tek işlem + sağlık denetimiyle uygular; gerisini panelde (Otomatik güncelleme → Notlar; Kurum Numaraları →
 * GİB kontrolü) ve yönetici e-postasıyla bildirir.
 *
 * Zamanlama: her gece bir kez çağrılır; betik ayda yalnız bir tam koşu yapar (bu ayın koşusu bittiyse hemen çıkar, süreç öldüyse kaldığı
 * yerden sürer; GİB taramayı durdurduysa kendiliğinden yeniden başlamaz). Web sunucusu kullanıcısıyla çalıştırın:
 *   0 1 * * * www-data php '/…/app/cli/kurum-rehberi-kontrol.php' >> '/…/storage/logs/kurum-rehberi.log' 2>&1
 * root ile ÇALIŞTIRMAYIN (kilit, durum ve günlük dosyaları root'a kalır).
 *
 * Seçenekler:
 *   --il=BAYBURT   yalnız bu il (GİB adı, büyük harf ASCII); her zaman kuru (siteye yazmaz), aylık koşuyu etkilemez
 *   --kuru         karşılaştır ve bildir, siteye yazma
 *   --zorla        bu ayın koşusu bitmiş olsa da yeni tam koşu başlat
 *   --devam        GİB'in durdurduğu koşuyu kaldığı yerden sürdür (nedeni giderildiyse)
 *   --geri-al=ID   koşunun uyguladığı değişiklikleri geri al (sonradan panelden değişmiş satırlara dokunmaz)
 *   --eposta-yok   e-posta gönderme (panel notu yine yazılır)
 * Günlük satırları standart çıktıya yazılır. Yalnız komut satırından çalışır.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['HTTP_HOST'] ??= 'localhost';
$_SERVER['SCRIPT_NAME'] ??= '/index.php';
require dirname(__DIR__) . '/bootstrap.php';

use App\Core\KurumKontrol\Kontrol;
use App\Core\Logger;

$o = ['il' => null, 'kuru' => false, 'zorla' => false, 'devam' => false, 'eposta' => true];
$geriAl = null;
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--il=')) {
        $o['il'] = strtoupper(substr($a, 5));
        if (!preg_match('/^[A-Z]{3,20}$/', $o['il'])) {
            fwrite(STDERR, "Geçersiz il (GİB adı, ör. BAYBURT, AFYONKARAHISAR).\n");
            exit(2);
        }
    } elseif (in_array($a, ['--kuru', '--zorla', '--devam'], true)) {
        $o[substr($a, 2)] = true;
    } elseif ($a === '--eposta-yok') {
        $o['eposta'] = false;
    } elseif (preg_match('/^--geri-al=(\d+)$/', $a, $m)) {
        $geriAl = (int) $m[1];
    } else {
        fwrite(STDERR, "Kullanım: php app/cli/kurum-rehberi-kontrol.php [--il=IL] [--kuru] [--zorla] [--devam] [--eposta-yok] | --geri-al=ID\n");
        exit($a === '--yardim' || $a === '-h' ? 0 : 2);
    }
}

$yaz = static function (string $s): void {
    echo '[' . date('Y-m-d H:i:s') . '] ' . $s . "\n";
};
@set_time_limit(0);
$gonder = $o['eposta'] ? null : static fn (): bool => true;
$k = new Kontrol(null, null, $yaz, $gonder);

try {
    if ($geriAl !== null) {
        $r = $k->geriAl($geriAl);
        $yaz($r['neden'] !== '' ? 'Geri alınmadı: ' . $r['neden'] : "Koşu #{$geriAl}: {$r['geri']} değişiklik geri alındı"
            . ($r['cakisma'] ? '; çakışma: ' . implode('; ', $r['cakisma']) : '') . '.');
        exit($r['neden'] === '' ? 0 : 1);
    }
    $r = $k->calistir($o);
} catch (Throwable $e) {
    Logger::error('kurum-rehberi-kontrol.php: ' . $e->getMessage());
    $yaz('HATA: beklenmeyen hata (' . (new ReflectionClass($e))->getShortName() . '); ayrıntı hata günlüğünde.');
    exit(1);
}

if (!$r['calisti']) {
    // Ay içindeki her gece çağrıda bu ayın koşusu bitmişse sessizce çıkılır (günlük büyümez)
    $mesaj = [
        'kilitli' => 'Başka bir kurum rehberi kontrolü sürüyor; çıkıldı.',
        'kilit_yazilamiyor' => App\Core\Guncelleme\Kilit::YAZILAMIYOR_MESAJI . ' (' . App\Core\Guncelleme\Kilit::gorunenYol(Kontrol::KILIT) . '; web sunucusu kullanıcısıyla çalıştırın).',
        'tablo_yok' => 'Veritabanı güncellemesi bekleniyor (kurum_rehberi_* tabloları yok).',
    ][$r['neden']] ?? null;
    if ($mesaj !== null) {
        $yaz($mesaj);
    } elseif ($o['zorla'] || $o['devam'] || $o['il'] !== null) {
        $yaz($r['neden'] === 'durdu' ? 'Bu ayın koşusu GİB tarafından durduruldu; sürdürmek için --devam.' : 'Bu ayın koşusu tamamlanmış (--zorla ile yeniden).');
    }
    exit(in_array($r['neden'], ['kilitli', 'bu_ay_yapildi', 'durdu'], true) ? 0 : 1);
}
$yaz(($r['durum'] ?? '') . ': ' . ($r['baslik'] ?? ''));
exit(in_array($r['durum'] ?? '', ['tamam', 'kuru'], true) ? 0 : 1);
