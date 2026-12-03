<?php
declare(strict_types=1);

/**
 * Formül eşitlik testi: dovizcevirici (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/dovizcevirici/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Araç testi (dev/tests/dovizcevirici.php) formül yayındayken aynen geçer.
 *  3. ≥ 900 rastgele + kenar girdide formülle hesap = koddaki hesap (Calculator::kod), serialize ile bit düzeyinde (hata metni ve alanı dahil).
 *  4. node varsa aynı girdilerde JS (assets/js/formul.js) = PHP; bütçe ölçümü.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Dovizcevirici\Calculator as DcF;
use App\Tools\Dovizcevirici\TcmbKur as DcK;

$fxM = 'dovizcevirici';
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    if ($v instanceof App\Core\Formul\Plan) {
        return $fxNorm(['sutunlar' => $v->sutunlar, 'satirlar' => $v->satirlar]);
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
        require __DIR__ . '/dovizcevirici.php'; // araç testleri, formül açıkken
    })();
    mt_srand(20261202);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $tutar = static fn (): float => match ($R(0, 12)) {
        0 => $sec([-1.0, 0.0, 0.005, 0.01, 1e12, 1e12 + 1, 999999999999.99, 0.004]),
        1, 2 => $R(1, 150000) / 100,
        3 => (float) $R(1, 1000000000),
        default => $R(1, 99999999) / $sec([1, 100, 7]),
    };
    $kur = static fn (): float => match ($R(0, 14)) {
        0 => $sec([-1.0, 0.0, 1e6, 1e6 + 1, 0.0001, 1.0]),
        1 => 1.0, // TL
        2 => $R(1, 999999) / 1000000, // 2005 öncesi (TRL ÷ 1.000.000) ya da küçük kur
        default => $R(10000, 2000000) / 10000,
    };
    $birim = static fn (): float => $R(0, 20) ? $sec([1.0, 1.0, 1.0, 100.0]) : $sec([0.0, 0.5, 10000.0, 10001.0]);
    $fxGirdiler = [];
    for ($i = 0; $i < 1000; $i++) {
        $fxGirdiler[] = ['tutar' => $tutar(), 'kaynak_kur' => $kur(), 'kaynak_birim' => $birim(), 'hedef_kur' => $kur(), 'hedef_birim' => $birim()];
    }
    // Sorgu (JS kapalı yol; kurlar fikstürden, ağ yok): sonuç ve hata alanı formülde de aynı
    DcK::simdiAyarla((new DateTimeImmutable('2026-12-02 16:00', new DateTimeZone('Europe/Istanbul')))->getTimestamp());
    foreach ([['tutar' => '1.000'], ['tutar' => '0'], ['tutar' => '500', 'kaynak' => 'EUR', 'hedef' => 'USD', 'tarih' => '2025-12-31'], ['tutar' => '10.000', 'kaynak' => 'JPY', 'hedef' => 'GBP'],
        ['tutar' => '1.000', 'tarih' => '2025-12-31', 'esas' => 'gecerli', 'tur' => 'efektif_alis'], ['tutar' => '2.000.000.000.000'], ['tutar' => '5', 'kaynak' => 'TRY', 'hedef' => 'TRY'],
        ['tutar' => '1.000.000', 'tarih' => '2004-12-31', 'hedef' => 'EUR']] as $q) {
        [$a, $b] = $fxIkiYol(static fn () => DcF::sorgu($q + ['tarih' => '2026-12-02'], '2026-12-02'));
        $eq("formül-{$fxM}: sorgu formül = kod (" . json_encode($q, JSON_UNESCAPED_UNICODE) . ')', serialize($a), serialize($b));
    }
    DcK::simdiAyarla(null);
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
        [$a, $b] = $fxIkiYol(static fn () => DcF::hesapla($g));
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
