<?php
declare(strict_types=1);

/**
 * Harç aracı tek yıldan okur (Calculator::yillikParametreler): harçlardan biri eksikken sayfa 2026 tutarları ve 2026 etiketiyle kalır; harçlar
 * tam girilince 2027'ye geçer, ayrı ilan edilen ve henüz girilmemiş bedelin yanında "2026 tutarı" yazar. Harç tutarları uydurmadır.
 * Kıdem tavanı: Temmuz başlangıcı tutarsız girilirse tavan önceki yılın Temmuz tavanına düşmez.
 */

use App\Core\Cache;
use App\Core\Database;
use App\Core\RateWidgets;
use App\Core\Request;
use App\Core\Saat;
use App\Core\Tax;
use App\Core\Tools;
use App\Tools\Harc\Calculator as HtC;

$htDb = Database::instance();
$htKur = static function (array $degerler) use ($htDb): void {
    $htDb->delete('param_values', "valid_from = '2027-01-01'");
    foreach ($degerler as $k => $v) {
        $htDb->insert('param_values', ['skey' => $k, 'valid_from' => '2027-01-01', 'svalue' => $v, 'status' => 'yayinda', 'note' => '', 'updated_at' => Database::now()]);
    }
    Tax::flush();
    Cache::clear();
};
$htSayfa = static function (): string {
    $_SERVER = ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/araclar/harc-hesaplama', 'SCRIPT_NAME' => '/index.php', 'HTTP_HOST' => 'localhost'] + $_SERVER;
    ob_start();
    try {
        (new App\Controllers\ToolController())->show(new Request(), (array) Tools::bySlug('harc-hesaplama'));
    } finally {
        $html = (string) ob_get_clean();
    }
    return $html;
};
// [tablo yılı, sunucu toplamı (10 yıllık pasaport), JS paketindeki B harcı, defter, yurt dışı çıkış, satır notu sayısı, sonuç notu]
$htOlc = static function () use ($htSayfa): array {
    $h = $htSayfa();
    preg_match('~<h2>(\d{4}) harç ve bedel tablosu</h2>~u', $h, $y);
    preg_match('~data-o="toplam">([^<]+)~', $h, $t);
    preg_match('~id="harc-js">(.*?)</script>~s', $h, $m);
    preg_match('~data-ayri-yil>([^<]*)~u', $h, $n);
    $P = json_decode($m[1] ?? '', true)['P'] ?? [];
    return [(int) ($y[1] ?? 0), trim(str_replace("\u{a0}", ' ', $t[1] ?? '')), (float) ($P['surucu']['B'] ?? 0), (float) ($P['defter'] ?? 0), (float) ($P['yurtdisi'] ?? 0),
        substr_count($h, '2026 tutarı)') + substr_count($h, '2026 tutarı,') . '/' . substr_count($h, '2027 tutarı)'), $n[1] ?? null];
};
$htPasaport = ['harc_pasaport' => '{"6ay":3000,"1yil":5000,"2yil":8000,"3yil":12000,"3yilfazla":17000}'];
$htHarclar = $htPasaport + ['harc_surucu' => '{"A":2800,"B":8600,"diger":14400}', 'harc_imei' => '69000'];
$htBedeller = ['harc_pasaport_defter' => '1700', 'harc_surucu_kart' => '2100', 'harc_surucu_vakif' => '500', 'harc_kimlik' => '{"degistirme":280,"kayip":560}', 'harc_yurtdisi_cikis' => '1590'];
$htDonem = ['parametre_yili' => '2027'];
$ht2026 = [2026, '14.761,40 TL', 6754.6, 1351.0, 1250.0, '0/0', null];

$htSunucu = $_SERVER;
$htGet = $_GET;
$_GET = [];
$htDb->pdo()->beginTransaction();
try {
    Saat::sabitle(new DateTimeImmutable('2026-12-28'));
    $htKur([]);
    $eq('harç tek yıl: bugün, 2027 dönemi yok', $htOlc(), $ht2026);
    Saat::sabitle(new DateTimeImmutable('2027-01-05'));
    foreach ([
        'dönem yayında, harç yok' => [$htDonem, $ht2026],
        'yalnız pasaport harcı' => [$htDonem + $htPasaport, $ht2026],
        'pasaport harcı ve defter bedeli' => [$htDonem + $htPasaport + ['harc_pasaport_defter' => '1700'], $ht2026],
        'yalnız yurt dışı çıkış harcı' => [$htDonem + ['harc_yurtdisi_cikis' => '1590'], [2026, '14.761,40 TL', 6754.6, 1351.0, 1590.0, '0/1', 'Yurt dışı çıkış harcı 2027 tutarıdır.']],
        // 5 pasaport + 3 sürücü (kart ve vakıf) + 1 yenileme + 2 kimlik + 1 çıkış satırı; kart notu virgülle biter
        'harçlar tam, bedeller yok' => [$htDonem + $htHarclar, [2027, '18.351,00 TL', 8600.0, 1351.0, 1250.0, '16/0', 'Pasaport defter bedeli 2026 tutarıdır; Sürücü belgesi kart bedeli 2026 tutarıdır; '
            . 'Vakıf hizmet bedeli 2026 tutarıdır; Kimlik kartı bedeli 2026 tutarıdır; Yurt dışı çıkış harcı 2026 tutarıdır.']],
        'hepsi' => [$htDonem + $htHarclar + $htBedeller, [2027, '18.700,00 TL', 8600.0, 1700.0, 1590.0, '0/0', null]],
    ] as $ad => [$deger, $bekle]) {
        $htKur($deger);
        $eq('harç tek yıl: ' . $ad, $htOlc(), $bekle);
    }

    // Kıdem tavanı
    $htTavan = static fn (): array => array_map(static fn (string $g): float => Tax::severanceCeiling(new DateTimeImmutable($g)),
        ['2026-06-30', '2026-12-31', '2027-01-15', '2027-07-01', '2028-02-01']);
    $htKur($htDonem + ['kidem_tavani_1' => '80000']);
    $eq('kıdem 2027: yalnız Ocak tavanı', $htTavan(), [64948.77, 73729.87, 80000.0, 80000.0, 80000.0]);
    $htKur($htDonem + ['kidem_tavani_1' => '80000', 'kidem_tavani_2_baslangic' => '2027-07-01']);
    $eq('kıdem 2027: Ocak tavanı + tutarsız Temmuz başlangıcı eski tavana düşmez', $htTavan(), [64948.77, 73729.87, 80000.0, 80000.0, 80000.0]);
    $eq('kıdem 2027: tutarsız başlangıçta istemci tablosu', array_slice(Tax::severanceTable(), -2), [['2026-07-01', 73729.87], ['2027-01-01', 80000.0]]);
    Saat::sabitle(new DateTimeImmutable('2027-07-05'));
    $htTablo = strip_tags((string) RateWidgets::apply('{{tablo:kidem-tavani}}'));
    $eq('kıdem 2027: tutarsız başlangıçta oran tablosunun 2027 Temmuz hücresi bekler', [str_contains($htTablo, 'Temmuz 2027 itibarıyla'), str_contains($htTablo, 'Bekleniyor')], [false, true]);
    $htKur($htDonem + ['kidem_tavani_2_baslangic' => '2027-07-01']);
    $eq('kıdem 2027: yalnız başlangıç girilirse son bilinen tavan sürer', $htTavan(), [64948.77, 73729.87, 73729.87, 73729.87, 73729.87]);
    $htKur($htDonem + ['kidem_tavani_1' => '80000', 'kidem_tavani_2' => '90000', 'kidem_tavani_2_baslangic' => '2027-07-01']);
    $eq('kıdem 2027: Ocak ve Temmuz tavanı', $htTavan(), [64948.77, 73729.87, 80000.0, 90000.0, 90000.0]);
} finally {
    $htDb->pdo()->rollBack();
    Saat::sabitle(null);
    $_SERVER = $htSunucu;
    $_GET = $htGet;
    Tax::flush();
    Cache::clear();
}
