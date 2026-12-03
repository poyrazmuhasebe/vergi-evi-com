<?php
declare(strict_types=1);

/** SGK asgari işçilik testleri — dev/test-araclar.php yükler. Örnekler: docs/arastirma/yeni-araclar/asgari-iscilik-hesaplama.md §4 (SGK Genelgesi 2026/16). */

use App\Tools\Asgariiscilik\Calculator as Ai;

$ai = static fn (array $q): array => Ai::sorgu($q);
$oz = static function (string $bas, string $bit, array $rows, string $bild = '', string $durum = 'normal') use ($ai): array {
    $q = ['tur' => 'ozel', 'durum' => $durum, 'bas' => $bas, 'bit' => $bit, 'bildirilen' => $bild];
    foreach ($rows as $i => $r) {
        $n = $i + 1;
        [$q['alan' . $n], $q['sinif' . $n], $q['oran' . $n]] = $r;
        $q['bm' . $n] = $r[3] ?? '';
        $q['is' . $n] = $r[4] ?? '0';
    }
    return $ai($q);
};
// Örnek 1 (resmî): iki ruhsat; 2026'da başlayıp 2027'de biten iş → yalnız 2026 bedeli
$r = $oz('2026-03-01', '2027-04-22', [['500', 'II-A', '6'], ['4.000', 'III-C', '9']], '6.000.000');
$eq('asgariiscilik genelge 1', [$r['hata'], $r['sonuc']['ruhsatlar'][0]['gereken'] ?? null, $r['sonuc']['ruhsatlar'][1]['gereken'] ?? null, $r['sonuc']['gereken'] ?? null, $r['sonuc']['fark'] ?? null, $r['sonuc']['farkPrim'] ?? null],
    [null, 182250.0, 6318000.0, 6500250.0, 500250.0, 193846.88]);
// Örnek 2 (resmî)
$r = $oz('2026-01-15', '2026-11-30', [['30000', 'IV-C', '9'], ['1000', 'III-B', '9']], '83000000');
$eq('asgariiscilik genelge 2', [$r['sonuc']['gereken'], $r['sonuc']['fark'], $r['sonuc']['farkPrim']], [83433375.0, 433375.0, 167932.81]);
// Örnek 3 (resmî): çok yıllı ortalama (bitiş yılı hariç), 2 haneye kesme
$r = $oz('2023-12-01', '2026-05-20', [['9000', 'III-B', '9']], '12000000');
$eq('asgariiscilik genelge çok yıllı', [$r['sonuc']['ruhsatlar'][0]['bm'], $r['sonuc']['gereken'], $r['sonuc']['fark'], $r['sonuc']['fazla']], [13866.66, 8423995.95, 0.0, 3576004.05]);
// Örnek 4 (resmî): ihale
$r = $ai(['tur' => 'ihale', 'hakedis' => '10.000.000', 'iis' => '0']);
$eq('asgariiscilik ihale', [$r['sonuc']['ihaleOran'], $r['sonuc']['gereken'], $r['sonuc']['fark']], [6.75, 675000.0, 675000.0]);
$eq('asgariiscilik ihale elle oran', $ai(['tur' => 'ihale', 'hakedis' => '1000000', 'ioran' => '9'])['sonuc']['gereken'], 67500.0);
// Örnek 5: müstakil ev, yığma (iş türü listesinden %12)
$r = $oz('2026-02-01', '2026-10-01', [['180', 'III-B', '', '', '11']], '250.000');
$eq('asgariiscilik müstakil', [$r['sonuc']['maliyet'], $r['sonuc']['gereken'], $r['sonuc']['fark'], $r['sonuc']['farkPrim'], $r['sonuc']['primOrani']], [3789000.0, 341010.0, 91010.0, 35266.38, 38.75]);
$eq('asgariiscilik tescilsiz', $oz('2026-02-01', '2026-10-01', [['180', 'III-B', '12']], '250000', 'bildirimsiz')['sonuc']['gereken'], 454680.0);
// Elle birim maliyet, boş form
$eq('asgariiscilik elle bm', $oz('2027-01-10', '2027-03-01', [['100', 'III-B', '9', '25.000']])['sonuc']['gereken'], 168750.0);
$eq('asgariiscilik boş', $ai([])['dolu'], false);
// Örnek 6 ve hatalar
$r = $oz('2027-01-10', '2027-03-01', [['9000', 'III-B', '9']]);
$eq('asgariiscilik 2027 yok', [$r['hata'], $r['hataAlan']], ['Bu yıllar için yapı yaklaşık birim maliyeti kayıtlı değil (yayımlanmamış ya da eklenmemiş). Birim maliyeti satırda elle girin.', ['bit']]);
$eq('asgariiscilik tarih sırası', $oz('2026-05-01', '2026-04-01', [['100', 'III-B', '9']])['hataAlan'], ['bas', 'bit']);
$eq('asgariiscilik tarih yok', $oz('', '2026-04-01', [['100', 'III-B', '9']])['hata'], 'İnşaata başlama ve iş bitim tarihlerini seçin.');
$eq('asgariiscilik alan', $oz('2026-01-01', '2026-04-01', [['-5', 'III-B', '9']])['hataAlan'], ['alan1']);
$eq('asgariiscilik oran', $oz('2026-01-01', '2026-04-01', [['5', 'III-B', '150']])['hata'], '1. ruhsat: asgari işçilik oranı 0 ile 100 arasında olmalıdır.');
$eq('asgariiscilik sınıf', $oz('2026-01-01', '2026-04-01', [['5', 'VI-A', '9']])['hataAlan'], ['sinif1']);
$eq('asgariiscilik biçim', $oz('2026-01-01', '2026-04-01', [['5', 'III-B', '9']], 'abc')['hata'], 'Sayıları yalnızca rakamla girin (ondalık için virgül).');
$eq('asgariiscilik ihale oran yok', $ai(['tur' => 'ihale', 'hakedis' => '5', 'iis' => 'x'])['hataAlan'], ['ioran']);
$eq('asgariiscilik 30 yıl', $oz('1990-01-01', '2026-04-01', [['100', 'III-B', '9']])['hata'], 'İnşaata başlama ile iş bitim yılı arasında en çok 30 yıl olabilir.');
// Denetim M2: 2021–2025 tebliğlerinin tüm sınıfları (yılın son tebliği)
$eq('asgariiscilik 2025 başlangıç', [$oz('2025-03-01', '2026-06-01', [['1000', 'II-A', '9']])['sonuc']['ruhsatlar'][0]['bm'] ?? null], [6600.0]);
$eq('asgariiscilik 2025 tüm sınıflar', array_values(array_filter(Ai::SINIFLAR, static fn (string $s): bool => $oz('2025-03-01', '2026-06-01', [['100', $s, '9']])['hata'] !== null)), []);
$eq('asgariiscilik 2021–2024 ortalama', $oz('2021-01-01', '2025-05-01', [['100', 'III-B', '9']])['sonuc']['gereken'] ?? null, 50371.88);
$eq('asgariiscilik 2024 III-C yok', $oz('2024-06-01', '2026-01-01', [['100', 'III-C', '9']])['hataAlan'], ['bit']);
$eq('asgariiscilik tablo 92 satır', count(Ai::birimMaliyetler()), 92);
