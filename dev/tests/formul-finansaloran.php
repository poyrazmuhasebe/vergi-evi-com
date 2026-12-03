<?php
declare(strict_types=1);

/**
 * Formül eşitlik testi: finansaloran (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/finansaloran/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Araç testi (dev/tests/finansaloran.php) formül yayındayken aynen geçer.
 *  3. ≥ 900 rastgele + kenar girdide formülle hesap = koddaki hesap (Calculator::kod), serialize ile bit düzeyinde (hata metni ve alanı dahil).
 *  4. node varsa aynı girdilerde JS (assets/js/formul.js) = PHP; bütçe ölçümü.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Finansaloran\Calculator;
use App\Tools\Finansaloran\Calculator as FoF;

$fxM = 'finansaloran';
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
$fxIkiYol = static function (callable $hesap): array {
    $sonuc = static function () use ($hesap): mixed {
        try {
            return $hesap();
        } catch (InvalidArgumentException $e) {
            return 'HATA[' . ($e->alan ?? $e->getCode()) . ']: ' . $e->getMessage();
        }
    };
    Arac::kodYolunaZorla(false);
    $a = $sonuc();
    Arac::kodYolunaZorla(true);
    $b = $sonuc();
    Arac::kodYolunaZorla(false);
    return [$a, $b];
};
$fxKarsilar = static function (array $g) use ($fxM): bool {
    try {
        return Arac::calistir($fxM, $g) !== null;
    } catch (App\Core\Formul\DogrulamaHatasi) {
        return true;
    }
};
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $eq): void {
    $param = Arac::cozulmusParametreler($fxDerli['parametreler']);
    $php = array_map(static function (array $g) use ($fxDerli, $param): array {
        try {
            return ['ciktilar' => json_decode((string) json_encode(Tanim::calistir($fxDerli, $g, static fn (string $k): mixed => $param[$k] ?? null)['ciktilar'], JSON_PRESERVE_ZERO_FRACTION), true)];
        } catch (App\Core\Formul\DogrulamaHatasi $e) {
            return ['dogrulama' => $e->getMessage()];
        } catch (App\Core\Formul\Hata $e) {
            return ['hata' => $e->getMessage()];
        }
    }, $girdiler);
    $phpT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti'], 'ciktilar' => json_decode((string) json_encode($r['ciktilar'], JSON_PRESERVE_ZERO_FRACTION), true)], Tanim::testler($fxDerli, [Arac::class, 'paramOku']));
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
        require __DIR__ . '/finansaloran.php'; // araç testleri, formül açıkken
    })();
    mt_srand(20261204);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    // Form sorguları (girdi() eşlemesi dahil): üç kip, boş/geçersiz/negatif/sınır değerler
    $tut = static fn (): string => match ($R(0, 14)) {
        0 => $sec(['', 'x', '-1', '0', '0,01', '1e5']),
        1 => $sec(['-5.000', '10.000.000.000.000.000.000']),
        2, 3 => (string) $R(1, 9999),
        default => number_format($R(1, 999999999) / $sec([1, 100]), 2, ',', '.'),
    };
    $fxSorgu = [];
    for ($i = 0; $i < 1100; $i++) {
        $kip = $sec(['kik', 'kik', 'tecil', 'genel']);
        $q = ['kip' => $kip, 'is_turu' => $sec(['yapim', 'mal', 'hizmet']), 'ihale_tarihi' => $sec(['2027-03-20', '2027-04-30', '2027-05-01', '2026-12-31', '', 'x']),
            'usul' => $sec(['acik', 'acik', 'belli']), 'yaygin_yil' => (string) $R(0, 4), 'yalniz_b' => $sec(['', '1']), 'defter' => $sec(['bilanco', 'isletme']),
            'gun' => $sec(['365', '360'])];
        if ($kip === 'kik') {
            $yil = $R(1, 3);
            for ($y = 1; $y <= $yil; $y++) {
                $dv = $R(1000, 9000000);
                $q['k' . $y . '_dv'] = $R(0, 20) ? (string) $dv : $tut();
                $q['k' . $y . '_kvyk'] = $R(0, 20) ? (string) $R(1000, 9000000) : $tut();
                $q['k' . $y . '_ta'] = $R(0, 20) ? (string) ($dv + $R(0, 9000000)) : $tut();
                $q['k' . $y . '_ok'] = $R(0, 15) ? (string) $R(-500000, 5000000) : $tut();
                $q['k' . $y . '_kvbb'] = $R(0, 2) ? (string) $R(0, 3000000) : '';
                $q['k' . $y . '_yyi_maliyet'] = $R(0, 2) ? '' : ($R(0, 9) ? (string) $R(0, $dv) : $tut());
                $q['k' . $y . '_yyi_hakedis'] = $R(0, 2) ? '' : (string) $R(0, 9000000);
            }
            if ($R(0, 1)) {
                foreach (['teklif', 'toplam_ciro', 'is_ciro', 'asgari_toplam_idare', 'asgari_is_idare'] as $k) {
                    $q[$k] = $R(0, 9) ? (string) $R(0, 50000000) : $tut();
                }
            }
            if ($R(0, 1)) {
                $q['ciro_yili'] = $sec(['', '2024', '2025', '2026', '2027', '1980', 'x']);
                $q['fatura_tarihi'] = $sec(['', '2025-06-15', '2026-01-31', '2026-11-05', '2027-01-01', 'x']);
                $q['ilan_tarihi'] = $sec(['', '2026-11-20', '2026-05-01', '2026-12-20', 'x']);
            }
        } else {
            foreach (Calculator::GENEL_ALANLAR as $c) {
                $q[$c] = $R(0, 3) ? (string) $R(0, 9000000) : ($R(0, 1) ? '' : $tut());
            }
            if ($kip === 'tecil' && $R(0, 2)) {
                $q['stok'] = (string) $R(0, (int) max(0, (float) $q['dv']));
            }
            foreach (Calculator::BAS_ALANLAR as $c) {
                $q[$c . '_bas'] = $R(0, 1) ? '' : ($R(0, 6) ? (string) $R(0, 9000000) : $tut());
            }
            if ($R(0, 4) === 0) {
                foreach (Calculator::GIB_VARSAYILAN as $k => $v) {
                    $q[$k] = $R(0, 1) ? $v : $sec(['0,3', '2', '0', '', '48', '200', '1,5']);
                }
            }
            if ($R(0, 10) === 0) {
                $q['dv'] = '10.095'; $q['stok'] = '0'; $q['kvyk'] = '10.000';
            }
        }
        $fxSorgu[] = $q;
    }
    $fxGirdiler = array_map(static fn (array $q): array => FoF::girdi($q, '2026-12-02'), $fxSorgu);
    // Sorgu (JS kapalı yol): hata alanı formülde de aynı
    foreach (array_slice($fxSorgu, 0, 40) as $q) {
        [$a, $b] = $fxIkiYol(static fn () => FoF::sorgu($q));
        $eq("formül-{$fxM}: sorgu formül = kod (" . json_encode($q, JSON_UNESCAPED_UNICODE) . ')', serialize($a), serialize($b));
    }
    $fxGirdiler = array_map(static fn (array $g): array => array_map(static fn ($v) => is_int($v) ? (float) $v : $v, $g), $fxGirdiler);
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    $fxSifir = 0;
    $fxHata = 0;
    $fxZ = static function (mixed $v) use (&$fxZ): mixed {
        return is_array($v) ? array_map($fxZ, $v) : (is_float($v) && $v == 0.0 ? 0.0 : $v);
    };
    foreach ($fxGirdiler as $g) {
        [$a, $b] = $fxIkiYol(static fn () => FoF::hesapla($g));
        $fxHata += is_string($a) ? 1 : 0;
        if (serialize($fxZ($a)) !== serialize($fxZ($b))) {
            $fxFark[] = [$g, $a, $b];
        } elseif (serialize($a) !== serialize($b)) {
            $fxSifir++;
        }
        $fxKar += $fxKarsilar($g) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.9), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi ({$fxHata} doğrulama hatası), {$fxKar} tanesi formülle, fark " . count($fxFark) . ", yalnız işaretli sıfır farkı {$fxSifir}.\n";
    // Bütçe: en kötü girdi
    $enCok = 0;
    $t0 = microtime(true);
    foreach ($fxGirdiler as $g) {
        try {
            $enCok = max($enCok, Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku'])['islem']);
        } catch (App\Core\Formul\Hata | InvalidArgumentException) {
        }
    }
    $sure = (microtime(true) - $t0) / max(1, $fxN);
    $oranB = $enCok / $fxDerli['butce'] * 100;
    $eq("formül-{$fxM}: bütçe ≤ %60", $oranB <= 60, true);
    echo "BİLGİ: formül-{$fxM}: bütçe — en kötü girdi {$enCok} işlem / " . $fxDerli['butce'] . ' (%' . round($oranB, 1) . '), PHP ortalama süre ' . round($sure * 1000, 2) . " ms.\n";
    $fxJs($fxGirdiler);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum']],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum']]);
