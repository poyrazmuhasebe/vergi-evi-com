<?php
declare(strict_types=1);

/**
 * Beyanname takvimi üreticisi (yıl devri): son günü verilen yıla düşen yükümlülükleri kanuni sürelerden hesaplar
 * (App\Core\TakvimUretici; kapsam ve metinler database/content/beyanname-takvimi-2027.php ile aynı).
 *
 *   php app/cli/takvim-uret.php --yil=2028                 önizleme (tablo; hiçbir dosya yazılmaz)
 *   php app/cli/takvim-uret.php --yil=2028 --yaz           database/content/beyanname-takvimi-2028.php dosyasını yazar (varsa yazmaz)
 *   php app/cli/takvim-uret.php --bas=2028-01-01 --bit=2028-02-29 [--ad=2028-ocak-subat] [--yaz]   tarih aralığı
 *
 * YAYIMLAMADAN ÖNCE İNSAN KONTROLÜ ŞARTTIR: önizlemeyi GİB vergi takvimiyle (https://gib.gov.tr/vergi-takvimi) karşılaştırın; yeni
 * kanun/tebliğle değişen süreleri (ör. KDV, muhtasar günleri, geçici vergi) önce TakvimUretici'de düzeltin. Dinî bayram tarihleri
 * Takvim::bayramlar()'da (isgunu_dini_bayramlar ayarı + Takvim::BAYRAMLAR yedeği; bu betik DB'siz çalıştığı için yedek) yoksa üretim reddedilir (Diyanet Dinî Günler takviminden ekleyin). Sonra mevcut kurulumlar için
 * migration yazın (örnek: database/migrations/0072_takvim_2026_aralik.php — Takvim::importMissing) ve testleri çalıştırın.
 * Yalnız komut satırından çalışır; veritabanına dokunmaz.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 2);
require_once $root . '/app/core/Takvim.php';
require_once $root . '/app/core/TakvimUretici.php';

use App\Core\Takvim;
use App\Core\TakvimUretici;

$o = ['yil' => null, 'bas' => null, 'bit' => null, 'ad' => null, 'yaz' => false];
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--yaz') {
        $o['yaz'] = true;
    } elseif (preg_match('/^--(yil|bas|bit|ad)=(.+)$/', $a, $m)) {
        $o[$m[1]] = $m[2];
    } else {
        fwrite(STDERR, "Bilinmeyen seçenek: {$a}\nKullanım: php app/cli/takvim-uret.php --yil=YYYY [--yaz] | --bas=Y-m-d --bit=Y-m-d [--ad=AD] [--yaz]\n");
        exit(2);
    }
}
if ($o['yil'] !== null) {
    if (!preg_match('/^20\d{2}$/', $o['yil'])) {
        fwrite(STDERR, "Geçersiz yıl.\n");
        exit(2);
    }
    $o['bas'] ??= $o['yil'] . '-01-01';
    $o['bit'] ??= $o['yil'] . '-12-31';
    $o['ad'] ??= $o['yil'];
}
if ($o['bas'] === null || $o['bit'] === null || !Takvim::gecerliTarih($o['bas']) || !Takvim::gecerliTarih($o['bit']) || $o['bas'] > $o['bit']) {
    fwrite(STDERR, "--yil ya da geçerli --bas/--bit verin.\n");
    exit(2);
}
$ad = $o['ad'] ?? ($o['bas'] . '_' . $o['bit']);
if (!preg_match('/^[a-z0-9_-]{4,40}$/', $ad)) {
    fwrite(STDERR, "Geçersiz --ad (küçük harf, rakam, - ve _).\n");
    exit(2);
}

try {
    $rows = TakvimUretici::uret($o['bas'], $o['bit']);
} catch (\Throwable $e) {
    fwrite(STDERR, 'Üretilemedi: ' . $e->getMessage() . "\n");
    exit(1);
}

foreach ($rows as $r) {
    $d = new DateTimeImmutable($r['tarih']);
    $kay = str_contains($r['aciklama'], 'izleyen ilk iş gününe uzar') ? '  [kaydırıldı]' : '';
    printf("%s %-9s %s%s\n", $r['tarih'], Takvim::gunAdi($d), $r['baslik'], $kay);
}
printf("\n%d kayıt (%s – %s). Bayram tarihleri: %s\n", count($rows), $o['bas'], $o['bit'],
    implode(', ', array_map(static fn ($y) => $y . ' ' . json_encode(Takvim::bayramlar()[$y] ?? null, JSON_UNESCAPED_UNICODE),
        range((int) substr($o['bas'], 0, 4), (int) substr($o['bit'], 0, 4)))));

if (!$o['yaz']) {
    echo "Önizleme: dosya yazılmadı. GİB vergi takvimiyle karşılaştırıp onaylarsanız --yaz ekleyin.\n";
    exit(0);
}

$dosya = $root . '/database/content/beyanname-takvimi-' . $ad . '.php';
if (is_file($dosya)) {
    fwrite(STDERR, "Dosya zaten var, üzerine yazılmadı: {$dosya}\n");
    exit(1);
}
$bugun = date('d.m.Y');
$icerik = <<<PHP
<?php
declare(strict_types=1);

/*
 * Beyanname ve ödeme takvimi — son günü {$o['bas']} – {$o['bit']} arasına düşen yükümlülükler (app/cli/takvim-uret.php ile {$bugun} tarihinde üretildi).
 * Kapsam, kurallar ve dayanaklar database/content/beyanname-takvimi-2027.php başlığındaki gibidir (App\\Core\\TakvimUretici).
 *
 * İNSAN KONTROLÜ (yayımlamadan önce doldurun): GİB vergi takvimi (https://gib.gov.tr/vergi-takvimi) karşılaştırması: …;
 * resmî tatiller (2429 s.K.) ve Diyanet bayram tarihleri: …; süreleri değiştiren yeni kanun/tebliğ: ….
 * Mevcut kurulumlara migration ile eklenir (Takvim::importMissing; örnek 0072_takvim_2026_aralik.php).
 */

use App\\Core\\TakvimUretici;

if (!class_exists(TakvimUretici::class)) {
    require_once dirname(__DIR__, 2) . '/app/core/Takvim.php';
    require_once dirname(__DIR__, 2) . '/app/core/TakvimUretici.php';
}

return TakvimUretici::uret('{$o['bas']}', '{$o['bit']}');

PHP;
file_put_contents($dosya, $icerik);
echo "Yazıldı: {$dosya}\nSıradaki: başlıktaki İNSAN KONTROLÜ satırlarını doldurun, migration ekleyin (Takvim::importMissing), testleri çalıştırın.\n";
