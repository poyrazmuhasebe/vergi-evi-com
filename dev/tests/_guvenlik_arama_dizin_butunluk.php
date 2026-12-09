<?php
declare(strict_types=1);

/**
 * Arama dizininin PHP parçaları yalnız bu uygulamanın yazdığı haliyle include edilir:
 *  - parça, manifest ve iz defteri salt okunur yazılır; izin değişirse iz tutmaz;
 *  - parçanın üzerine yazılırsa (mtime geri alınsa bile) include edilmez, parça yeniden üretilir;
 *  - mühürsüz ya da yanlış mühürlü manifest başka bir dosyayı include ettiremez;
 *  - manifest silindikten sonra (Cache::clear) diskteki parça yalnız mühürlü iz defterindeki izi tutarsa benimsenir;
 *  - normal yol: ikinci istek parçaları yeniden üretmeden okur; iz denetiminin istek başına maliyeti ölçülür.
 * PHP biçimi yalnız OPcache açıkken kullanıldığı için senaryolar opcache.enable_cli=1 ile ayrı bir süreçte koşar.
 * dev/test-araclar.php yükler ($eq).
 */

use App\Core\Arama\Dizin;
use App\Core\Config;

if (!Config::isTest()) {
    return;
}
if (!function_exists('opcache_invalidate')) {
    echo "UYARI: _guvenlik_arama_dizin_butunluk atlandı (OPcache eklentisi yok)\n";
    return;
}

$adKok = dirname(__DIR__, 2);
$adDir = sys_get_temp_dir() . '/arama-dizin-butunluk-' . getmypid();
@mkdir($adDir, 0700);
$adBetik = $adDir . '/senaryo.php';
file_put_contents($adBetik, <<<'PHP'
<?php
declare(strict_types=1);
require $argv[1] . '/app/bootstrap.php';

use App\Core\Arama\Dizin;

$r = new ReflectionClass(Dizin::class);
$cagir = static function (string $ad, mixed ...$a) use ($r): mixed {
    $m = $r->getMethod($ad);
    return $m->invoke(null, ...$a);
};
$man = static fn (): ?array => $cagir('manifestOku');
$yol = static fn (string $dosya): string => Dizin::klasor() . '/' . $dosya;
$inodeler = static function () use ($man, $yol): array {
    $o = [];
    foreach (($man()['parca'] ?? []) as $k => $g) {
        clearstatcache(true, $yol($g['dosya']));
        $o[$k] = @fileinode($yol($g['dosya']));
    }
    return $o;
};
$zararli = '<?php $GLOBALS["dizin_sizinti"] = ($GLOBALS["dizin_sizinti"] ?? 0) + 1; return ["belge" => [], "inv" => [], "x" => 1];';
$temiz = static fn (array $p, string $kod): bool => isset($p[$kod]) && !isset($p[$kod]['x']) && count($p[$kod]['belge']) > 0;
$o = [];

// 1) İlk üretim: tüm parçalar PHP biçiminde, izli; manifest ve iz defteri mühürlü
Dizin::sil();
@unlink(Dizin::klasor() . '/.opcache-yetersiz');
Dizin::sifirla();
$p = Dizin::parcalar();
$m = $man();
$o['ilk'] = [count($p) > 3, $m !== null, count(array_filter($m['parca'] ?? [], static fn ($g) => $g['bicim'] === 'php' && ($g['iz'] ?? '') !== '')) === count($p),
    is_file(Dizin::klasor() . '/.izler')];

// 1b) Salt okunur: parçalar, manifest ve iz defteri 0444. Sahibi (root olmayan süreç) yerinde yazamaz; izni geri açmak izi bozar.
$izinler = [];
foreach (($man()['parca'] ?? []) as $g) {
    $izinler[] = fileperms($yol($g['dosya'])) & 0777;
}
$izinler[] = fileperms($cagir('manifestYolu')) & 0777;
$izinler[] = fileperms(Dizin::klasor() . '/.izler') & 0777;
$f = $yol($man()['parca']['sayfa']['dosya']);
$kok = function_exists('posix_geteuid') && posix_geteuid() === 0;
$o['salt_okunur'] = [array_values(array_unique($izinler)), $kok ? 'root' : @file_put_contents($f, 'x') === false,
    $cagir('izTutar', $man()['parca']['sayfa'], $f)];
$iz0 = Dizin::izi($f);
chmod($f, 0644);
$o['izin_izi'] = [$iz0 !== Dizin::izi($f), $cagir('izTutar', $man()['parca']['sayfa'], $f), substr($iz0, -4)];
Dizin::sifirla();
$p1b = Dizin::parcalar();
$o['izin_izi'][] = $temiz($p1b, 'sayfa') && (fileperms($yol($man()['parca']['sayfa']['dosya'])) & 0777) === 0444
    && $cagir('izTutar', $man()['parca']['sayfa'], $yol($man()['parca']['sayfa']['dosya']));

// 2) Normal yol: ikinci istek aynı dosyaları yeniden üretmeden okur
$once = $inodeler();
Dizin::sifirla();
$p2 = Dizin::parcalar();
$o['ikinci'] = [array_keys($p2) === array_keys($p), $inodeler() === $once, $temiz($p2, 'kategori')];

// 3) Parçanın üzerine yazılır, mtime geri alınır → include yok, yeniden üretilir
$f = $yol($man()['parca']['kategori']['dosya']);
$mt = filemtime($f);
file_put_contents($f, $zararli);
touch($f, $mt);
Dizin::sifirla();
$p3 = Dizin::parcalar();
$o['degisen'] = [isset($GLOBALS['dizin_sizinti']), $temiz($p3, 'kategori'), !str_contains((string) file_get_contents($f), 'dizin_sizinti'),
    $cagir('izTutar', $man()['parca']['kategori'], $f)];

// 4) Sahte manifest başka dosyayı gösterir (yanlış anahtarla mühür; mühürsüz eski biçim)
$sahte = Dizin::klasor() . '/zq-sahte.php';
file_put_contents($sahte, $zararli);
$m = $man();
$m['kontrol'] = time();
$m['parca']['kategori'] = ['imza' => $m['parca']['kategori']['imza'], 'dosya' => 'zq-sahte.php', 'bicim' => 'php', 'belge' => 0, 'iz' => Dizin::izi($sahte)];
$govde = serialize($m);
$manYol = $cagir('manifestYolu');
$sonuc4 = [];
foreach (["<?php exit; ?>\n" . hash_hmac('sha256', $govde, 'yanlis-anahtar') . "\n" . $govde, "<?php exit; ?>\n" . $govde] as $icerik) {
    file_put_contents($manYol, $icerik);
    Dizin::sifirla();
    $p4 = Dizin::parcalar();
    $sonuc4[] = !isset($GLOBALS['dizin_sizinti']) && $temiz($p4, 'kategori');
}
$o['sahte_manifest'] = $sonuc4;
@unlink($sahte);

// 5) Manifest silinir (Cache::clear): parçalar iz defterinden benimsenir, yeniden üretilmez
Dizin::sifirla();
Dizin::parcalar();
$once = $inodeler();
Dizin::gecersiz();
Dizin::sifirla();
$p5 = Dizin::parcalar();
$o['benimseme'] = [$inodeler() === $once, $temiz($p5, 'arac')];

// 6) Manifest silinmişken parçanın üzerine yazılır → defterdeki iz tutmaz, benimsenmez
$f = $yol($man()['parca']['arac']['dosya']);
Dizin::gecersiz();
file_put_contents($f, $zararli);
Dizin::sifirla();
$p6 = Dizin::parcalar();
$o['defter_disi'] = [isset($GLOBALS['dizin_sizinti']), $temiz($p6, 'arac')];

// 7) Sahte iz defteri (yanlış mühür) değiştirilmiş parçanın izini taşır → benimsenmez
$f = $yol($man()['parca']['arac']['dosya']);
Dizin::gecersiz();
file_put_contents($f, $zararli);
$d = serialize([basename($f) => Dizin::izi($f)]);
file_put_contents(Dizin::klasor() . '/.izler', "<?php exit; ?>\n" . hash_hmac('sha256', $d, 'yanlis-anahtar') . "\n" . $d);
Dizin::sifirla();
$p7 = Dizin::parcalar();
$o['sahte_defter'] = [isset($GLOBALS['dizin_sizinti']), $temiz($p7, 'arac')];

// 8) Maliyet: iz denetimi (manifest mühürü + parça başına stat) ve tam parcalar() turu
Dizin::sifirla();
Dizin::parcalar();
$m = $man();
$manHam = (string) file_get_contents($manYol);
$govde = substr($manHam, 80);
$manMuhur = substr($manHam, 15, 64);
$n = 2000;
$t0 = hrtime(true);
for ($i = 0; $i < $n; $i++) {
    hash_equals($cagir('muhur', $govde), $manMuhur);
    foreach ($m['parca'] as $g) {
        $cagir('izTutar', $g, $yol($g['dosya']));
    }
}
$o['ms_denetim'] = (hrtime(true) - $t0) / 1e6 / $n;
$t0 = hrtime(true);
for ($i = 0; $i < 300; $i++) {
    Dizin::sifirla();
    Dizin::parcalar();
}
$o['ms_parcalar'] = (hrtime(true) - $t0) / 1e6 / 300;
$o['parca_sayisi'] = count($m['parca']);
$o['sizinti'] = $GLOBALS['dizin_sizinti'] ?? 0;

Dizin::sil();
@unlink(Dizin::klasor() . '/.opcache-yetersiz');
echo "\n@@SONUC:" . json_encode($o);
PHP);

$adCmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '')
    . ' -d opcache.enable_cli=1 -d opcache.validate_timestamps=1 -d opcache.revalidate_freq=60 -d opcache.file_update_protection=0'
    . ' -d opcache.memory_consumption=256 -d opcache.interned_strings_buffer=32 '
    . escapeshellarg($adBetik) . ' ' . escapeshellarg($adKok) . ' 2>&1';
$adCikti = (string) shell_exec($adCmd);
@unlink($adBetik);
@rmdir($adDir);
$adO = preg_match('/@@SONUC:(\{.*\})\s*$/s', $adCikti, $mm) ? (array) json_decode($mm[1], true) : [];
if ($adO === []) {
    $eq('arama dizin bütünlüğü: senaryo süreci çalıştı', trim(mb_substr($adCikti, 0, 600)), '@@SONUC');
    return;
}
$eq('arama dizin bütünlüğü: ilk üretim PHP biçiminde, izli, mühürlü manifest ve iz defteri', $adO['ilk'], [true, true, true, true]);
$eq('arama dizin bütünlüğü: parça, manifest ve iz defteri salt okunur (0444); sahibi yerinde yazamaz', $adO['salt_okunur'],
    [[0444], function_exists('posix_geteuid') && posix_geteuid() === 0 ? 'root' : true, true]);
$eq('arama dizin bütünlüğü: izin değişince iz tutmaz (iz izni içerir), parça salt okunur olarak yeniden üretilir', $adO['izin_izi'],
    [true, false, ':444', true]);
$eq('arama dizin bütünlüğü: ikinci istek parçaları yeniden üretmeden okur', $adO['ikinci'], [true, true, true]);
$eq('arama dizin bütünlüğü: üzerine yazılan parça (mtime geri alınmış) include edilmez, yeniden üretilir', $adO['degisen'], [false, true, true, true]);
$eq('arama dizin bütünlüğü: yanlış mühürlü / mühürsüz manifest başka dosya include ettiremez', $adO['sahte_manifest'], [true, true]);
$eq('arama dizin bütünlüğü: manifest silinince parçalar iz defterinden benimsenir', $adO['benimseme'], [true, true]);
$eq('arama dizin bütünlüğü: manifest yokken değiştirilen parça benimsenmez', $adO['defter_disi'], [false, true]);
$eq('arama dizin bütünlüğü: yanlış mühürlü iz defteri değiştirilmiş parçayı benimsetemez', $adO['sahte_defter'], [false, true]);
$eq('arama dizin bütünlüğü: zararlı içerik hiçbir senaryoda çalışmadı', $adO['sizinti'], 0);
$eq('arama dizin bütünlüğü: iz denetimi istek başına ≤ 0,5 ms', $adO['ms_denetim'] <= 0.5, true);
if (getenv('TEST_OLCUM')) {
    printf("arama dizin bütünlüğü: %d parça, iz denetimi %.4f ms/istek, parcalar() %.4f ms/istek\n", $adO['parca_sayisi'], $adO['ms_denetim'], $adO['ms_parcalar']);
}
Dizin::sifirla();
