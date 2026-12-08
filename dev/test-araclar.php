<?php
declare(strict_types=1);

/**
 * Hesaplama araçlarının testleri. Çalıştır: php -c dev/php-dev.ini dev/test-araclar.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
// Tüm araç testleri tek süreçte koşar; formül eşitlik testleri (ör. formul-otv: 3.600+ girdi, JS karşılaştırması) birikince 256M yetmiyor.
ini_set('memory_limit', '1024M');
// MySQL/MariaDB: ayrı test veritabanı (config.php → db.test_name), her koşuda şema + başlangıç verisiyle kurulur.
require __DIR__ . '/test-db.php';

use App\Tools\Sgktecil\Calculator as Sgk;

$ok = 0;
$fail = 0;
$eq = static function (string $n, mixed $got, mixed $exp) use (&$ok, &$fail): void {
    if ($got === $exp) {
        $ok++;
        return;
    }
    $fail++;
    echo "HATA: {$n}\n  beklenen: " . var_export($exp, true) . "\n  gelen:    " . var_export($got, true) . "\n";
};
// Sayısal karşılaştırma: int/float tür farkını yok sayar, kuruş toleransı (varsayılan 0,005) uygular. Dizileri eleman eleman karşılaştırır.
$near = static function (string $n, mixed $got, mixed $exp, float $tol = 0.005) use (&$ok, &$fail): void {
    $cmp = static function ($g, $e) use (&$cmp, $tol): bool {
        if (is_array($g) && is_array($e)) {
            if (array_keys($g) !== array_keys($e)) {
                return false;
            }
            foreach ($e as $k => $v) {
                if (!$cmp($g[$k], $v)) {
                    return false;
                }
            }
            return true;
        }
        if (is_numeric($g) && is_numeric($e)) {
            return abs((float) $g - (float) $e) <= $tol;
        }
        return $g === $e;
    };
    if ($cmp($got, $exp)) {
        $ok++;
        return;
    }
    $fail++;
    echo "HATA: {$n}\n  beklenen: " . var_export($exp, true) . "\n  gelen:    " . var_export($got, true) . "\n";
};
$tz = new DateTimeZone('Europe/Istanbul');
$d = static fn (string $s) => new DateTimeImmutable($s, $tz);

// SGK tecil — referans tabloyla (başvuru günü dahil): 50.000 TL, 32 taksit, %39, 30.06.2026 → 31.07.2026
$p = Sgk::plan(50000, 32, 39, $d('2026-06-30'), $d('2026-07-31'), 10000000, 50, true);
$eq('sgk 1. satır', [$p['rows'][0]['tarih'], $p['rows'][0]['gun'], $p['rows'][0]['faiz'], $p['rows'][0]['toplam']], ['31.07.2026', 32, 54.17, 1616.67]);
$eq('sgk şubat kırpma', [$p['rows'][7]['tarih'], $p['rows'][19]['tarih']], ['28.02.2027', '29.02.2028']);
$eq('sgk son satır', [$p['rows'][31]['gun'], $p['rows'][31]['faiz'], $p['rows'][31]['toplam']], [975, 1650.39, 3212.89]);
$eq('sgk toplamlar', [$p['anaTaksit'], $p['toplamFaiz'], $p['toplamOdeme'], $p['ortalama'], $p['teminat']], [1562.5, 27303.4, 77303.4, 2415.73, 0.0]);
// Başvuru günü hariç
$eq('sgk gün hariç', Sgk::plan(50000, 12, 39, $d('2026-06-30'), $d('2026-07-31'), 1e7, 50)['rows'][0]['faiz'], 139.93);
// Kuruş farkı son taksitte, ana borç tam korunur
$p = Sgk::plan(100, 3, 39, $d('2026-01-15'), $d('2026-01-31'), 1e7, 50);
$eq('sgk kuruş', array_column($p['rows'], 'anapara'), [33.33, 33.33, 33.34]);
$eq('sgk ana toplam', round(array_sum(array_column($p['rows'], 'anapara')), 2), 100.0);
// Teminat
$p = Sgk::plan(12000000, 10, 39, $d('2026-11-22'), $d('2026-12-31'), 10000000, 50);
$eq('sgk teminat', [$p['teminatAsan'], $p['teminat']], [2000000.0, 1000000.0]);
// Hatalar
$err = static function (callable $f): string { try { $f(); return ''; } catch (InvalidArgumentException $e) { return $e->getMessage(); } };
$eq('sgk 73 taksit', $err(fn () => Sgk::plan(1000, 73, 39, $d('2026-01-01'), $d('2026-02-01'), 1e7, 50)), 'Taksit sayısı 1 ile 72 arasında olmalıdır.');
$eq('sgk tarih sırası', $err(fn () => Sgk::plan(1000, 2, 39, $d('2026-02-01'), $d('2026-01-01'), 1e7, 50)), 'İlk taksit tarihi başvuru tarihinden önce olamaz.');

// Araç başına test dosyaları: dev/tests/<modul>.php — $eq, $near, $err, $d, $tz değişkenlerini kullanır.
// Her dosya kendi kapsamında çalışır: dosyanın değişkenleri ($ok, $fail, $p … dahil) sayaçlara ve diğer dosyalara sızmaz.
$runTestFile = static function (string $__testFile) use ($eq, $near, $err, $d, $tz): void {
    require $__testFile;
};
$bellekRapor = getenv('TEST_BELLEK') ? fopen('php://stderr', 'w') : null;
// İsteğe bağlı daraltma (geliştirme): TEST_DOSYA='formul-panel*' yalnız eşleşen dosyaları koşar; tam kabul koşusunda verilmez.
// Virgülle birden çok desen (ör. ön deneme alt kümesi, OnDeneme::TEST_ALT_KUMESI): '_guncelleme,_takvim*'.
$testDosyalari = [];
foreach (explode(',', getenv('TEST_DOSYA') ?: '*') as $testDeseni) {
    foreach (glob(__DIR__ . '/tests/' . trim($testDeseni) . '.php') ?: [] as $tf) {
        $testDosyalari[$tf] = true;
    }
}
ksort($testDosyalari);
foreach (array_keys($testDosyalari) as $tf) {
    $t0 = hrtime(true);
    memory_reset_peak_usage();
    try {
        $runTestFile($tf);
    } catch (Throwable $e) {
        // Bir dosyadaki yakalanmamış hata koşuyu sessizce kesmesin: hata sayılır, sonraki dosyalar çalışmaya devam eder
        $fail++;
        echo 'HATA: ' . basename($tf) . ' yarıda kaldı: ' . get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\n";
    }
    gc_collect_cycles();
    if ($bellekRapor) {
        fprintf($bellekRapor, "%-36s %6.1f s  tepe %6.1f MB  kalan %6.1f MB\n", basename($tf), (hrtime(true) - $t0) / 1e9, memory_get_peak_usage() / 1048576, memory_get_usage() / 1048576);
    }
}

echo "\n{$ok} başarılı, {$fail} hatalı\n";
exit($fail > 0 ? 1 : 0);
