<?php
declare(strict_types=1);

/**
 * Arama günlüğünün hız sınırı sayaçları diske sınırsız dosya ekleyemez:
 *  - aynı istemciden 40 farklı sonuçsuz öneri sorgusu → en çok ISTEMCI_SAAT kayıt ve ISTEMCI_SAAT + 1 yeni sayaç dosyası
 *    (kota dolduktan sonraki sorgular dosya açmaz; site geneli sayaç dosyası henüz yoksa bir tane daha);
 *  - site geneli saatlik tavan doluyken farklı istemciler de dosya açmaz;
 *  - RateLimit::allowed salt okur (yoksa dosya oluşturmaz);
 *  - istek yolundaki RateLimit::gc sınırlıdır: binlerce eski dosyada bile tek tur kısa sürer ve yeni dosyalara dokunmaz.
 * dev/test-araclar.php yükler ($eq).
 */

use App\Core\Arama\Gunluk;
use App\Core\Config;
use App\Core\Database;
use App\Core\RateLimit;

if (!Config::isTest()) {
    return;
}

$asKlasor = RateLimit::klasor();
@mkdir($asKlasor, 0775, true);
$asSay = static fn (): int => count(glob($asKlasor . '/rl_*.json') ?: []);
$asPid = getmypid();
$asIstemci = '198.51.100.' . (($asPid % 200) + 20);
$asHarf = static function (int $i) use ($asPid): string {
    // Yalnız harflerden oluşan, sonuçsuz kalacak sorgu (kişisel veri biçimine benzemez)
    $s = '';
    foreach (str_split(substr(md5($asPid . '-' . $i), 0, 10)) as $c) {
        $s .= chr(ord('j') + hexdec($c) % 16);
    }
    return 'qx' . $s;
};

$asDosya = static fn (string $anahtar): string => $asKlasor . '/rl_' . hash_hmac('sha256', $anahtar, (string) Config::get('app_key', 'x')) . '.json';
$asGenelVar = is_file($asDosya(Gunluk::GENEL_ANAHTAR));
$asOnce = $asSay();
$asKayit = 0;
for ($i = 0; $i < 40; $i++) {
    $asKayit += Gunluk::kaydet($asHarf($i), 0, 'oneri', $asIstemci) ? 1 : 0;
}
$asSonra = $asSay();
$eq('arama sayaç: 40 farklı sorguda en çok ISTEMCI_SAAT kayıt ve ISTEMCI_SAAT + 1 yeni sayaç dosyası',
    [$asKayit, $asSonra - $asOnce], [Gunluk::ISTEMCI_SAAT, Gunluk::ISTEMCI_SAAT + 1 + ($asGenelVar ? 0 : 1)]);

for ($i = 40; $i < 60; $i++) {
    Gunluk::kaydet($asHarf($i), 0, 'oneri', $asIstemci);
}
$eq('arama sayaç: kota doluyken yeni sorgular dosya açmaz', $asSay(), $asSonra);

// Başka istemci etkilenmez; aynı sorgunun tekrarı kotayı tüketmez
$asIkinci = '198.51.100.' . (($asPid % 200) + 21);
$eq('arama sayaç: başka istemci kaydedebilir, aynı sorgu ikinci kez sayılmaz',
    [Gunluk::kaydet($asHarf(0), 0, 'oneri', $asIkinci), Gunluk::kaydet($asHarf(0), 0, 'oneri', $asIkinci)], [true, false]);

// Site geneli tavan: saatlik kayıt sayısı doluysa yeni istemci ne kayıt yapar ne de sayaç dosyası açar
$asGenel = $asDosya(Gunluk::GENEL_ANAHTAR);
$asGenelEski = (string) file_get_contents($asGenel);
file_put_contents($asGenel, json_encode(array_fill(0, Gunluk::GENEL_SAAT, time())));
$asTavanOnce = $asSay();
$asTavan = [];
for ($i = 0; $i < 20; $i++) {
    $asTavan[] = Gunluk::kaydet($asHarf(100 + $i), 0, 'oneri', '203.0.113.' . (($asPid + $i) % 250));
}
$eq('arama sayaç: site geneli saatlik tavan doluyken kayıt yok, yeni dosya yok', [array_unique($asTavan), $asSay() - $asTavanOnce], [[false], 0]);
file_put_contents($asGenel, $asGenelEski);

$asAllowedOnce = $asSay();
$eq('arama sayaç: allowed() dosya oluşturmaz', [RateLimit::allowed('yok-anahtar-' . $asPid, 5, 60), $asSay() - $asAllowedOnce], [true, 0]);
RateLimit::hit('dolu-anahtar-' . $asPid, 1, 60);
$eq('arama sayaç: allowed() dolu sayacı görür', RateLimit::allowed('dolu-anahtar-' . $asPid, 1, 60), false);

// Sınırlı temizlik: 5.000 eski sahte sayaç dosyası
$asSahte = [];
$asEski = time() - 2 * 86400;
for ($i = 0; $i < 5000; $i++) {
    $f = $asKlasor . '/rl_sahte' . $asPid . '_' . $i . '.json';
    file_put_contents($f, '[]');
    touch($f, $asEski);
    $asSahte[] = $f;
}
$asYeni = $asKlasor . '/rl_sahte' . $asPid . '_yeni.json';
file_put_contents($asYeni, '[]');
$t0 = hrtime(true);
$asSilinen = RateLimit::gc(86400, true);
$asMs = (hrtime(true) - $t0) / 1e6;
$eq('arama sayaç: gc tek turda sınırlı (≤ GC_DOSYA silme, < 100 ms)', [$asSilinen > 0, $asSilinen <= RateLimit::GC_DOSYA, $asMs < 100], [true, true, true]);
$eq('arama sayaç: gc yeni dosyaya dokunmaz', is_file($asYeni), true);
$eq('arama sayaç: gc olasılıklı (zorlanmadan çoğu istekte çalışmaz)', (static function (): bool {
    $calisan = 0;
    for ($i = 0; $i < 20; $i++) {
        $calisan += RateLimit::gc(86400) > 0 ? 1 : 0;
    }
    return $calisan < 20;
})(), true);
foreach ($asSahte as $f) {
    @unlink($f);
}
@unlink($asYeni);

try {
    Database::instance()->query('DELETE FROM ' . Gunluk::TABLO . " WHERE sorgu LIKE 'qx%'");
} catch (\Throwable) {
}
