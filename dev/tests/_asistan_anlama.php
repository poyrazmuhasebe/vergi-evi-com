<?php
declare(strict_types=1);

/**
 * Sohbet asistanının gerçek içerikle anlama oranı: dev/tests/asistan-ornek-cumleler.php ve asistan-bagimsiz-cumleler.php'deki her cümle
 * için sor() beklenen düğümü buluyor mu; doğru oranı en az %85, yanlış güvenli eşleşme en çok %5 olmalı (daha düşükse niyet ifadeleri ya da eşleştirme ayarı gözden geçirilir).
 * Ayrıca içerik bütünlüğü: zorunlu düğümler (baslangic, anlasilamadi), düğüm seçeneklerinin ve niyetlerin hedefi var olan düğüm,
 * araç/kategori bağlantıları etkin kayda gider.
 * İçerik dosyası (database/content/asistan.php) ya da örnek cümle dosyası yoksa ilgili bölüm atlanır.
 *
 * Örnek cümle dosyası biçimleri (hepsi kabul edilir): [['cumle' => '…', 'dugum' => 'kidem', 'baglam' => ''], …] (anahtar adları
 * soru|q|metin ve beklenen|hedef de olabilir; dugum bir dizi ise herhangi biri doğru sayılır), [['…', 'kidem'], …] ya da
 * ['…' => 'kidem', …]. Beklenen 'arama' → site araması yanıtı, 'yok' → anlaşılamadı yanıtı beklenir.
 * dev/test-araclar.php yükler ($eq).
 */

use App\Core\Asistan\Eslestirici;
use App\Core\Asistan\Tohum;
use App\Core\Asistan\Veri;
use App\Core\Config;
use App\Core\Database;

if (!Config::isTest()) {
    return;
}
$anEsik = 0.85;
$anYanlisEsik = 0.05;
$anDb = Database::instance();
$anIcerik = Tohum::oku();
if ($anIcerik === null) {
    echo "BİLGİ: asistan anlama testi atlandı (database/content/asistan.php yok)\n";
    return;
}
// Test veritabanı içerik dosyasından eski bir database.sql ile kurulduysa eksikler eklenir (var olanlar korunur)
Tohum::uygula($anDb);
Veri::gecersiz();

// ---------------------------------------------------------------- içerik bütünlüğü
$anDugum = Veri::ham()['dugumler'];
$eq('asistan içerik: zorunlu düğümler var', [isset($anDugum['baslangic']), isset($anDugum['anlasilamadi'])], [true, true]);
$anDuzen = Tohum::duzenle($anIcerik);
$eq('asistan içerik: atlanan (geçersiz) satır yok', $anDuzen['atlanan'], []);
$anOlu = [];
$anAraclar = array_flip(array_column($anDb->fetchAll('SELECT slug FROM tools WHERE is_active = 1'), 'slug'));
$anKategoriler = array_flip(array_column($anDb->fetchAll('SELECT slug FROM tool_categories WHERE is_active = 1'), 'slug'));
foreach ($anDuzen['dugumler'] as $a => $d) {
    foreach ($d['secenekler'] as $s) {
        if ($s['tur'] === 'dugum' && !isset($anDuzen['dugumler'][$s['hedef']])) {
            $anOlu[] = $a . ' → düğüm ' . $s['hedef'];
        }
        if ($s['tur'] === 'baglanti') {
            $yol = (string) preg_replace('/[?#].*$/', '', $s['hedef']);
            if (preg_match('#^/araclar/([a-z0-9-]+)$#', $yol, $m) && !isset($anAraclar[$m[1]])) {
                $anOlu[] = $a . ' → araç ' . $yol;
            } elseif (preg_match('#^/kategori/([a-z0-9-]+)$#', $yol, $m) && !isset($anKategoriler[$m[1]])) {
                $anOlu[] = $a . ' → kategori ' . $yol;
            }
        }
    }
}
foreach ($anDuzen['niyetler'] as $a => $n) {
    if (!isset($anDuzen['dugumler'][$n['dugum']])) {
        $anOlu[] = 'niyet ' . $a . ' → düğüm ' . $n['dugum'];
    }
}
$eq('asistan içerik: ölü hedef yok (düğüm, araç, kategori)', $anOlu, []);
echo 'BİLGİ: asistan içeriği ' . count($anDuzen['dugumler']) . ' düğüm, ' . count($anDuzen['niyetler']) . " niyet\n";

// ---------------------------------------------------------------- önek tuzakları
// Kısa ifadeler ("kur", "harç", "gib", "ücret", "bes", "ceza", "kira", "belge", "ito") başka sözcüklerin başında da geçer; bu sorular
// o ifadenin düğümüne GİTMEMELİ (soru => gidilmemesi gereken düğüm).
$anTuzak = [
    'harcamalarımı gider gösterebilir miyim' => 'harc_yargi', 'harcama' => 'harc_yargi', 'harçlık' => 'harc_yargi',
    'kurum' => 'doviz_enflasyon', 'kuruluş' => 'doviz_enflasyon', 'kurumsal kimlik' => 'doviz_enflasyon', 'kurul toplantısı' => 'doviz_enflasyon',
    'kurallar' => 'doviz_enflasyon', 'kuran kursu' => 'doviz_enflasyon', 'kurşun' => 'doviz_enflasyon', 'kurye' => 'doviz_enflasyon',
    'ev hanımı gibi çalışıyorum' => 'gib_kurum', 'gibi' => 'gib_kurum',
    'ücretsiz mi' => 'maas_bordro', 'site ücretsiz mi' => 'maas_bordro', 'ücretsiz danışmanlık var mı' => 'maas_bordro',
    'beşiktaş barbaros bulvarı' => 'sgk_emeklilik', 'besin' => 'sgk_emeklilik',
    'trafik cezası' => 'vergi_cezasi', 'hgs kaçak geçiş cezası' => 'vergi_cezasi', 'cezayir' => 'vergi_cezasi',
    'kiraz' => 'kira', 'belgesel' => 'belge_fatura', 'itopya' => 'kurum_telefon',
    'yurt dışından telefon harcı' => 'kurum_telefon', 'ofisiniz nerede' => 'kurum_telefon', 'adresiniz nerede' => 'kurum_telefon',
];
$anTuzakYanlis = [];
foreach ($anTuzak as $q => $yasak) {
    $r = Eslestirici::sor($q, '', false);
    if ($r['kaynak'] === 'niyet' && $r['dugum'] === $yasak) {
        $anTuzakYanlis[] = $q . ' → ' . $yasak . ' (niyet ' . ($r['niyet'] ?? '') . ')';
    }
}
$eq('asistan anlama: önek tuzakları yanlış düğüme gitmez', $anTuzakYanlis, []);
// Kısa ifadenin aynen ve çekimli hâli yine eşleşir
$anCekim = ['kur' => 'doviz_enflasyon', 'kurlar' => 'doviz_enflasyon', 'harç' => 'harc_yargi', 'harcı' => 'harc_yargi', 'kiramı' => 'kira',
    'kiraya' => 'kira', 'ücretim' => 'maas_bordro', 'arabamın mtvsi' => 'mtv', 'cezam' => 'vergi_cezasi', 'gib' => 'gib_kurum'];
$anCekimSonuc = [];
foreach ($anCekim as $q => $beklenen) {
    $anCekimSonuc[$q] = Eslestirici::sor($q, '', false)['dugum'];
}
$eq('asistan anlama: kısa ifade aynen ve çekim ekiyle eşleşir', $anCekimSonuc, $anCekim);

// ---------------------------------------------------------------- anlama oranı
/*
 * İki ölçüm: içerik yazarının örnek cümleleri (asistan-ornek-cumleler.php) ve niyet tablosu okunmadan, yalnız düğüm ağacına bakılarak
 * yazılmış bağımsız set (asistan-bagimsiz-cumleler.php). Bağımsız sette ayrıca "yanlış güvenli" oranı ölçülür: soru bir niyetle
 * eşleşip beklenmeyen düğüme gidiyor (ziyaretçi alakasız yanıtı kesin cevap sanır). Beklenen "anlasilamadi" (konu dışı) için arama
 * yedeği de doğrudur; niyete gitmesi yanlış güvenlidir.
 */
$anOku = static function (string $dosya): array {
    $ham = require $dosya;
    $out = [];
    foreach (is_array($ham) ? $ham : [] as $k => $o) {
        if (is_string($k) && (is_string($o) || is_array($o) && array_is_list($o))) {
            $out[] = [$k, (array) $o, ''];
        } elseif (is_array($o) && array_is_list($o) && isset($o[0], $o[1])) {
            $out[] = [(string) $o[0], (array) $o[1], (string) ($o[2] ?? '')];
        } elseif (is_array($o)) {
            $c = $o['cumle'] ?? $o['cümle'] ?? $o['soru'] ?? $o['q'] ?? $o['metin'] ?? null;
            $b = $o['dugum'] ?? $o['beklenen'] ?? $o['hedef'] ?? null;
            if (is_string($c) && $b !== null) {
                $b = is_string($b) ? explode('|', $b) : (array) $b;
                $out[] = [$c, $b, (string) ($o['baglam'] ?? $o['d'] ?? '')];
            }
        }
    }
    return $out;
};
$anOlc = static function (array $ornek): array {
    $dogru = 0;
    $guvenliYanlis = 0;
    $yanlis = [];
    foreach ($ornek as [$cumle, $beklenen, $baglam]) {
        $r = Eslestirici::sor($cumle, $baglam, false);
        $bulunan = match ($r['kaynak']) {
            'niyet' => $r['dugum'],
            'arama' => 'arama',
            default => 'yok',
        };
        $beklenen = array_map('strval', $beklenen);
        $ok = in_array($bulunan, $beklenen, true) || ($r['kaynak'] !== 'niyet' && in_array('anlasilamadi', $beklenen, true));
        if ($ok) {
            $dogru++;
            continue;
        }
        if ($r['kaynak'] === 'niyet') {
            $guvenliYanlis++;
        }
        $yanlis[] = '"' . $cumle . '" → ' . $bulunan . (isset($r['niyet']) ? ' (niyet ' . $r['niyet'] . ')' : '') . ', beklenen ' . implode('|', $beklenen);
    }
    $n = max(1, count($ornek));
    return ['oran' => $dogru / $n, 'dogru' => $dogru, 'n' => count($ornek), 'guvenli_yanlis' => $guvenliYanlis / $n, 'yanlis' => $yanlis];
};
foreach (['asistan-ornek-cumleler.php' => 'örnek', 'asistan-bagimsiz-cumleler.php' => 'bağımsız'] as $anAd => $anEtiket) {
    $anDosya = __DIR__ . '/' . $anAd;
    if (!is_file($anDosya)) {
        echo "BİLGİ: asistan anlama ölçümü atlandı (dev/tests/{$anAd} yok)\n";
        continue;
    }
    $anOrnek = $anOku($anDosya);
    $eq('asistan anlama (' . $anEtiket . '): cümle dosyası okunur', $anOrnek !== [], true);
    if ($anOrnek === []) {
        continue;
    }
    $anS = $anOlc($anOrnek);
    printf("BİLGİ: asistan anlama oranı (%s) %%%.1f (%d/%d), yanlış güvenli %%%.1f\n", $anEtiket, $anS['oran'] * 100, $anS['dogru'], $anS['n'],
        $anS['guvenli_yanlis'] * 100);
    if ($anS['yanlis']) {
        echo '  yanlış eşleşenler (ilk 40):' . "\n  - " . implode("\n  - ", array_slice($anS['yanlis'], 0, 40)) . "\n";
    }
    $eq('asistan anlama (' . $anEtiket . '): doğru düğüm oranı ≥ %' . (int) round($anEsik * 100), $anS['oran'] >= $anEsik, true);
    $eq('asistan anlama (' . $anEtiket . '): yanlış güvenli eşleşme ≤ %' . (int) round($anYanlisEsik * 100), $anS['guvenli_yanlis'] <= $anYanlisEsik, true);
}
