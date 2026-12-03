<?php
declare(strict_types=1);

/**
 * Formül eşitlik testi: pazaryeri (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/pazaryeri/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Araç testi (dev/tests/pazaryeri.php) formül yayındayken aynen geçer.
 *  3. ≥ 900 rastgele + kenar girdide formülle hesap = koddaki hesap (Calculator::kod), serialize ile bit düzeyinde (hata metni ve alanı dahil).
 *  4. node varsa aynı girdilerde JS (assets/js/formul.js) = PHP; bütçe ölçümü.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Pazaryeri\Calculator as PyF;

$fxM = 'pazaryeri';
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
        require __DIR__ . '/pazaryeri.php'; // araç testleri, formül açıkken
    })();
    mt_srand(20261203);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $tutar = static fn (): float => match ($R(0, 12)) {
        0 => $sec([-1.0, 0.0, 0.005, 0.01, 1e13, 1e13 + 1, 99.99]),
        1, 2 => $R(1, 150000) / 100,
        3 => (float) $R(1, 1000000000),
        default => $R(1, 9999999) / $sec([1, 100, 7]),
    };
    $kdvS = static fn (): float => $sec([1.0, 10.0, 20.0, 20.0, 20.0, -1.0]);
    $kdvG = static fn (): float => $sec([0.0, 1.0, 10.0, 20.0, 20.0, -1.0]);
    $fxGirdiler = [];
    for ($i = 0; $i < 1000; $i++) {
        $kip = $sec(['kar', 'kar', 'fiyat']);
        $hedefTur = $sec(['tutar', 'marj']);
        $fxGirdiler[] = ['kip' => $kip, 'satici' => $sec(['gercek', 'gercek', 'basit', 'muaf']), 'satis' => $tutar(), 'hedef_tur' => $hedefTur,
            'hedef' => $hedefTur === 'marj' ? ($R(0, 9) ? $R(0, 6000) / 100 : $sec([-1.0, 99.99, 100.0, 95.0])) : ($R(0, 9) ? $R(0, 500000) / 100 : $tutar()),
            'satis_kdv' => $kdvS(), 'alis' => $R(0, 9) ? $R(0, 100000) / 100 : $tutar(), 'alis_kdv_durumu' => $sec(['dahil', 'haric']), 'alis_kdv' => $kdvG(),
            'komisyon' => $R(0, 9) ? $R(0, 3500) / 100 : $sec([-1.0, 0.0, 99.99, 100.0, 70.0]), 'komisyon_baz' => $sec(['dahil', 'haric']),
            'kargo' => $R(0, 2) ? $R(0, 15000) / 100 : 0.0, 'hizmet' => $R(0, 2) ? $R(0, 3000) / 100 : ($R(0, 9) ? 0.0 : -1.0),
            'diger' => $R(0, 2) ? 0.0 : $R(0, 20000) / 100, 'diger_kdv' => $kdvG()];
    }
    // Sorgu (JS kapalı yol): hata alanı formülde de aynı
    $o = ['kip' => 'kar', 'satici' => 'gercek', 'satis' => '1.200', 'alis' => '600', 'komisyon' => '15', 'kargo' => '50', 'hizmet' => '10', 'satis_kdv' => '20', 'alis_kdv' => '20', 'diger_kdv' => '20'];
    foreach ([$o, ['komisyon' => '100'] + $o, ['satis_kdv' => '18'] + $o, ['kip' => 'fiyat', 'hedef_tur' => 'marj', 'hedef' => '90'] + $o, ['alis' => 'x'] + $o,
        ['kargo' => '-1'] + $o, ['kip' => 'fiyat', 'hedef' => '160'] + $o] as $q) {
        [$a, $b] = $fxIkiYol(static fn () => PyF::sorgu($q));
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
        [$a, $b] = $fxIkiYol(static fn () => PyF::hesapla($g));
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
