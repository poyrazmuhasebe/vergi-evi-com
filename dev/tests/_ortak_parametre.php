<?php
declare(strict_types=1);

/**
 * Ortak altyapı (Faz 8): kredi vergileri (Tax::kreditVergileri + eski anahtar eşlemesi), KDV oranları listesi,
 * TCMB reeskont/avans tarihçesi (App\Core\Tcmb) ve eski Yasalfaiz::avansTarihce sarmalayıcısının birebir aynılığı.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Tax;
use App\Core\Tcmb;
use App\Tools\Yasalfaiz\Calculator as YfOrtak;

// --- Kredi vergileri (2026 değerleri)
$eq('ortak: kredi vergileri', [Tax::kreditVergileri('tuketici'), Tax::kreditVergileri('konut'), Tax::kreditVergileri('ticari')],
    [['kkdf' => 15.0, 'bsmv' => 15.0], ['kkdf' => 0.0, 'bsmv' => 0.0], ['kkdf' => 0.0, 'bsmv' => 5.0]]);
$eq('ortak: eski anahtarlar ortak değeri döndürür', [Tax::get('kredi_kkdf_tuketici'), Tax::get('kredi_bsmv_tuketici'), Tax::get('kredi_kkdf_ticari'),
    Tax::get('kredi_bsmv_ticari'), Tax::get('erkenkapama_kkdf'), Tax::get('erkenkapama_bsmv')],
    [Tax::get('kkdf_tuketici'), Tax::get('bsmv_tuketici'), Tax::get('kkdf_ticari'), Tax::get('bsmv_ticari'), Tax::get('kkdf_tuketici'), Tax::get('bsmv_tuketici')]);
$ortakCp = Tax::clientParams(['kredi_bsmv_tuketici']);
$eq('ortak: istemci paketi', [$ortakCp['kkdf_tuketici'] ?? null, $ortakCp['bsmv_ticari'] ?? null, $ortakCp['kredi_bsmv_tuketici'] ?? null, $ortakCp['kdv_oranlari'] ?? null],
    [Tax::get('kkdf_tuketici'), Tax::get('bsmv_ticari'), Tax::get('bsmv_tuketici'), Tax::get('kdv_oranlari')]);
$eq('ortak: bilinmeyen kredi türü', $err(static fn () => Tax::kreditVergileri('ozel')), 'Bilinmeyen kredi türü: ozel');
// Kredi aracı ve erken kapama aynı değerleri kullanır
$ortakKr = App\Tools\Kredi\Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d));
$eq('ortak: kredi aracı = Tax', [App\Tools\Kredi\Calculator::vergiler('tuketici', $ortakKr), App\Tools\Kredi\Calculator::vergiler('konut', $ortakKr),
    App\Tools\Kredi\Calculator::vergiler('ticari', $ortakKr)], array_map(static fn (string $t): array => array_values(Tax::kreditVergileri($t)), Tax::KREDI_TURLERI));

// --- KDV oranları
$eq('ortak: KDV oranları', Tax::kdvOranlari(), [1, 10, 20]);

// --- TCMB tarihçesi
$eq('ortak: Tcmb varsayılan = yasal faiz varsayılanı', YfOrtak::DEFAULT_AVANS, Tcmb::DEFAULT);
$eq('ortak: sarmalayıcı birebir', [YfOrtak::avansTarihce(null), YfOrtak::avansTarihce('bozuk'), YfOrtak::avansTarihce('[["2020-01-01",1,2]]')],
    [Tcmb::parse(null), Tcmb::parse('bozuk'), [['2020-01-01', 1.0, 2.0]]]);
$eq('ortak: Tcmb oranlar = parametre', Tcmb::oranlar(), YfOrtak::avansTarihce(Tax::get('tcmb_reeskont_avans_tarihcesi', YfOrtak::DEFAULT_AVANS)));
$ortakT = Tcmb::parse(Tcmb::DEFAULT);
$eq('ortak: oranAt', [Tcmb::oranAt('2026-12-31', 'reeskont', $ortakT), Tcmb::oranAt('2026-12-31', 'avans', $ortakT), Tcmb::oranAt('2025-09-17', 'reeskont', $ortakT),
    Tcmb::oranAt('2025-09-16', 'avans', $ortakT), Tcmb::oranAt('2019-01-01', 'reeskont', $ortakT)], [38.75, 39.75, 41.25, 44.25, null]);
$eq('ortak: satirAt = reeskont oranSatiri', Tcmb::satirAt('2024-06-30', $ortakT), App\Tools\Reeskont\Calculator::oranSatiri($ortakT, '2024-06-30'));
$eq('ortak: oranAt bilinmeyen tür', $err(static fn () => Tcmb::oranAt('2026-01-01', 'libor', $ortakT)), 'Bilinmeyen oran türü: libor');
// Bozuk satır içeren tarihçe tümüyle reddedilir (eski davranış)
$eq('ortak: bozuk satır', Tcmb::parse('[["2020-01-01",1,2],["2020-02-30",1,2]]'), $ortakT);

// --- Kıdem tavanı geçmiş dönemleri (migration 0025; ÇSGB tavan tablosu)
$ortakSc = static fn (string $t): float => Tax::severanceCeiling(new DateTimeImmutable($t));
$eq('ortak: kıdem tavanı 2024–2026', [$ortakSc('2024-03-31'), $ortakSc('2024-07-01'), $ortakSc('2024-12-31'), $ortakSc('2025-01-01'), $ortakSc('2025-03-31'),
    $ortakSc('2025-06-30'), $ortakSc('2025-07-01'), $ortakSc('2025-12-31'), $ortakSc('2026-06-30')],
    [35058.58, 41828.42, 41828.42, 46655.43, 46655.43, 46655.43, 53919.68, 53919.68, 64948.77]);
// İstemci tablosu (Calc.severanceCeiling) her tarihte sunucuyla aynı
$ortakTb = Tax::severanceTable();
$ortakAt = static function (string $t) use ($ortakTb): float { $v = $ortakTb[0][1]; foreach ($ortakTb as [$f, $x]) { if ($f <= $t) { $v = $x; } } return $v; };
$ortakFark = [];
foreach (['2023-12-31', '2024-01-01', '2024-06-30', '2024-07-01', '2025-06-30', '2025-07-01', '2026-01-01', '2026-06-30', '2026-07-01', '2026-12-31', '2027-03-01', '2031-01-01'] as $t) {
    if ($ortakAt($t) !== $ortakSc($t)) {
        $ortakFark[] = $t;
    }
}
$eq('ortak: kıdem tavan tablosu = severanceCeiling', $ortakFark, []);
$eq('ortak: istemci paketinde kıdem tablosu', Tax::clientParams()['_kidemTavan'] ?? null, $ortakTb);
