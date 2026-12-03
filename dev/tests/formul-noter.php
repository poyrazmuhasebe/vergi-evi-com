<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: noter (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Tüm işlem türleri tek tanımda (islem girdisi); hata alanı kodu (getCode) da karşılaştırılır.
 *  1. app/tools/noter/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/noter.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları dahil) formülle hesap = koddaki hesap, bit düzeyinde (hata metni ve kodu dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Noter\Calculator as Nt;

$fxM = 'noter';
// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
};
$fxDb = App\Core\Database::instance();
$fxOnce = Depo::formul($fxM);
$fxOnceSurum = $fxOnce !== null && $fxOnce['yayindaki_surum'] !== null ? (int) $fxOnce['yayindaki_surum'] : null;
$fxDerli = Tanim::derle(Arac::kodTanimi($fxM), Arac::izinliParametreler());
$fxTestler = Tanim::testler($fxDerli, [Arac::class, 'paramOku']);
$eq("formül-{$fxM}: formul.json testleri", [count($fxTestler) >= 8, array_values(array_filter(array_map(static fn ($r) => $r['gecti'] ? null : $r['ad'] . ': ' . $r['mesaj'], $fxTestler)))], [true, []]);
$fxNo = Depo::yeniSurum($fxM, $fxM, $fxDerli['kaynak'], 'formul-' . $fxM . ' eşitlik testi', $fxTestler, 'test', 0);
$fxId = (int) Depo::formul($fxM)['id'];
Depo::yayinla($fxId, $fxNo);
$fxGeriAl = static function () use ($fxDb, $fxM, $fxId, $fxNo, $fxOnce, $fxOnceSurum): void {
    Arac::kodYolunaZorla(false);
    if ($fxOnceSurum !== null) {
        Depo::yayinla($fxId, $fxOnceSurum);
    } else {
        Depo::kapat($fxId);
    }
    $fxDb->delete('formul_surumleri', 'formul_id = ? AND surum_no = ?', [$fxId, $fxNo]);
    if ($fxOnce === null) {
        $fxDb->delete('formuller', 'id = ?', [$fxId]);
    }
    Arac::flush();
};
// İki yol: yayındaki formül ve koddaki (yedek) hesap; hata metni (ve kodu) dahil
$fxIkiYol = static function (callable $hesap): array {
    $sonuc = static function () use ($hesap): mixed {
        try {
            return $hesap();
        } catch (InvalidArgumentException $e) {
            return 'HATA[' . $e->getCode() . ']: ' . $e->getMessage();
        }
    };
    Arac::kodYolunaZorla(false);
    $a = $sonuc();
    Arac::kodYolunaZorla(true);
    $b = $sonuc();
    Arac::kodYolunaZorla(false);
    return [$a, $b];
};
// Formül bu girdiyi kendisi mi karşıladı (sonuç ya da doğrulama hatası), yoksa yedeğe mi düştü?
$fxKarsilar = static function (array $g) use ($fxM): bool {
    try {
        return Arac::calistir($fxM, $g) !== null;
    } catch (App\Core\Formul\DogrulamaHatasi) {
        return true;
    }
};
// JS (node) eşitliği: aynı formül girdilerinde Formul.calistir = Tanim::calistir (bit düzeyinde) + testler
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $eq): void {
    $param = Arac::cozulmusParametreler($fxDerli['parametreler']);
    $php = array_map(static function (array $g) use ($fxDerli, $param): array {
        try {
            return ['ciktilar' => Tanim::calistir($fxDerli, $g, static fn (string $k): mixed => $param[$k] ?? null)['ciktilar']];
        } catch (App\Core\Formul\DogrulamaHatasi $e) {
            return ['dogrulama' => $e->getMessage()];
        } catch (App\Core\Formul\Hata $e) {
            return ['hata' => $e->getMessage()];
        }
    }, $girdiler);
    $phpT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti'], 'ciktilar' => $r['ciktilar']], Tanim::testler($fxDerli, [Arac::class, 'paramOku']));
    $proc = @proc_open(['node', dirname(__DIR__) . '/formul-js-calistir.js'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $js = null;
    if (is_resource($proc)) {
        fwrite($pipes[0], (string) json_encode(['vektorler' => [], 'tanimlar' => [$fxM => ['tanim' => $fxDerli['kaynak'], 'param' => (object) $param,
            'girdiler' => $girdiler, 'izinli' => Arac::izinliParametreler()]]], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $js = proc_close($proc) === 0 ? json_decode((string) $out, true) : null;
    }
    if (!is_array($js)) {
        echo "BİLGİ: node bulunamadı; formül-{$fxM} JS eşitlik testi atlandı.\n";
        return;
    }
    $j = $js['tanimlar'][$fxM] ?? [];
    $eq("formül-{$fxM}: JS derleme + testler = PHP", [$j['derleme'] ?? null, $fxNorm($j['testler'] ?? null)], [null, $fxNorm($phpT)]);
    $fark = [];
    foreach ($php as $i => $r) {
        if ($fxNorm($j['sonuclar'][$i] ?? null) !== $fxNorm($r)) {
            $fark[] = [$girdiler[$i], $r, $j['sonuclar'][$i] ?? null];
        }
    }
    $eq("formül-{$fxM}: JS " . count($girdiler) . ' girdi = PHP (bit düzeyinde)', array_slice($fark, 0, 2), []);
};

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/noter.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261211);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $ntP = Nt::parametreler(static fn (string $k, string $d): string => $d);
    // Değişik parametre paketi (tarife değişikliği): ücret oranı, asgari, harç sınırları, KDV, damga
    $ntP2 = $ntP;
    $ntP2['ucret'] = ['oran' => 25.0, 'asgari' => 1000.0, 'yazi' => 99.99, 'tescil' => 31.5, 'tasinmaz_binde' => 1.5, 'tasinmaz_min' => 750.0, 'tasinmaz_max' => 5000.0];
    $ntP2['harc'] = ['sozlesme_binde' => 0.95, 'sozlesme_min' => 2000.0, 'sozlesme_max' => 50000.0, 'arac_binde' => 3.0, 'arac_min' => 2500.0,
        'vekalet' => 400.1, 'imza' => 300.05, 'suret' => 45.45, 'ihtar' => 500.55];
    $ntP2['kdv'] = 10.0;
    $ntP2['damgaBinde'] = 7.59;
    $ntP2['damgaUst'] = 1000000.0;
    $bedelG = static fn (): ?float => match ($R(0, 9)) {
        0 => $sec([null, 0.0, -5.0, NAN, INF, -INF, 1e12, 1e12 + 1, 0.01, 0.005, 1e19, 500000.0, 499999.99, 1351327.43, 696103362.83]),
        1, 2 => $R(1, 999999) / 100,
        3 => (float) $R(1, 1000000000000),
        default => $R(1, 999999999) / $sec([1, 100, 7, 3]),
    };
    $adetG = static fn (int $ust): ?float => $R(0, 4) ? (float) $R(0, $ust) : $sec([null, -1.0, 0.0, 0.5, 1.5, 50.0, 51.0, 500.0, 501.0, NAN, INF, 1e20, -0.0]);
    $fxGirdiler = [];
    for ($i = 0; $i < 1400; $i++) {
        $fxGirdiler[] = [$R(0, 30) ? $sec(array_keys(Nt::ISLEMLER)) : $sec(['x', '', 'ARAC']), $bedelG(), $adetG(55), $adetG(510), $adetG(55), $R(0, 3) ? $ntP : $ntP2];
    }
    $fxHesap = static fn (array $g): Closure => static fn () => Nt::hesapla($g[0], $g[1], $g[2], $g[3], $g[4], $g[5]);
    // Calculator::formul ile aynı girdi eşlemesi
    $sn = static fn (?float $x): float => $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    $fxFormulGirdi = array_map(static function (array $g) use ($sn): array {
        [$islem, $bedel, $imza, $sayfa, $nusha, $p] = $g;
        $h = $p['harc'];
        $u = $p['ucret'];
        return ['islem' => $islem, 'bedel' => $sn($bedel), 'imza' => $sn($imza), 'sayfa' => $sn($sayfa), 'nusha' => $sn($nusha),
            'ucret_orani' => $u['oran'], 'asgari_ucret' => $u['asgari'], 'yazi_ucreti' => $u['yazi'], 'tescil_ucreti' => $u['tescil'],
            'tasinmaz_binde' => $u['tasinmaz_binde'], 'tasinmaz_alt' => $u['tasinmaz_min'], 'tasinmaz_ust' => $u['tasinmaz_max'],
            'sozlesme_harc_binde' => $h['sozlesme_binde'], 'sozlesme_harc_alt' => $h['sozlesme_min'], 'sozlesme_harc_ust' => $h['sozlesme_max'],
            'arac_harc_binde' => $h['arac_binde'], 'arac_harc_alt' => $h['arac_min'], 'vekalet_harci' => $h['vekalet'], 'imza_harci' => $h['imza'],
            'suret_harci' => $h['suret'], 'ihtar_harci' => $h['ihtar'], 'kdv_orani' => $p['kdv'], 'damga_binde' => $p['damgaBinde'], 'damga_ust' => $p['damgaUst']];
    }, $fxGirdiler);
    // sorgu() (JS kapalı form yolu) da iki yolda aynı: hata alanı dahil
    foreach ([['islem' => 'vekalet'], ['islem' => 'vaat', 'bedel' => 'abc'], ['islem' => 'ihtar', 'bedel' => '1', 'nusha' => '0'], ['islem' => 'suret', 'bedel' => '1', 'sayfa' => '0'],
        ['islem' => 'vaat', 'bedel' => '3.000.000', 'imza' => '2,5'], ['islem' => 'tasinmaz', 'bedel' => '2.500.000']] as $q) {
        [$a, $b] = $fxIkiYol(static fn () => Nt::sorgu($q, $ntP));
        $eq("formül-{$fxM}: sorgu " . json_encode($q, JSON_UNESCAPED_UNICODE) . ' iki yolda aynı', $a, $b);
    }

    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    foreach ($fxGirdiler as $i => $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if ($a !== $b) {
            $fxFark[] = [$g, $a, $b];
        }
        $fxKar += $fxKarsilar($fxFormulGirdi[$i]) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.9), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
