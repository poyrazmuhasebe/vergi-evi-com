<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: gyzarar — geçmiş yıl zararı mahsubu (liste + sırala + plan) (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/gyzarar/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/gyzarar.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde (hesapla ve form) formülle hesap = koddaki hesap, bit düzeyinde (serialize; notlar ve hata metni dahil; yalnız −0/0).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP; bütçe ölçümü (en çok işlem).
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Gyzarar\Calculator as Gyz;

$fxM = 'gyzarar';
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
};
$fxSifir = static function (mixed $v) use (&$fxSifir): mixed {
    if (is_float($v) && $v === 0.0) {
        return 0.0;
    }
    return is_array($v) ? array_map($fxSifir, $v) : $v;
};
$fxAnahtar = static fn (mixed $v): string => serialize($fxSifir($v));
$fxDb = App\Core\Database::instance();
$fxOnce = Depo::formul($fxM);
$fxOnceSurum = $fxOnce !== null && $fxOnce['yayindaki_surum'] !== null ? (int) $fxOnce['yayindaki_surum'] : null;
$fxDerli = Tanim::derle(Arac::kodTanimi($fxM), Arac::izinliParametreler());
$fxTestler = Tanim::testler($fxDerli, [Arac::class, 'paramOku']);
$eq("formül-{$fxM}: formul.json testleri", [count($fxTestler) >= 8, array_values(array_filter(array_map(static fn ($r) => $r['gecti'] ? null : $r['ad'] . ': ' . $r['mesaj'], $fxTestler)))], [true, []]);
$fxNo = Depo::yeniSurum($fxM, $fxM, $fxDerli['kaynak'], 'formul-' . $fxM . ' eşitlik testi', $fxTestler, 'test', 0);
$fxId = (int) Depo::formul($fxM)['id'];
Depo::yayinla($fxId, $fxNo);
Arac::flush();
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
            return 'HATA: ' . $e->getMessage();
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
$fxIslem = static function (array $girdiler) use ($fxDerli): int {
    $m = 0;
    foreach ($girdiler as $g) {
        try {
            $m = max($m, Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku'])['islem']);
        } catch (App\Core\Formul\Hata | App\Core\Formul\DogrulamaHatasi) {
        }
    }
    return $m;
};
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $eq): void {
    $girdiler = array_values(array_filter($girdiler, static fn (array $g): bool => json_encode($g) !== false));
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
    $phpT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti']], Tanim::testler($fxDerli, [Arac::class, 'paramOku']));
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
    $jsT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti']], $j['testler'] ?? []);
    $eq("formül-{$fxM}: JS derleme + testler = PHP", [$j['derleme'] ?? null, $jsT], [null, $phpT]);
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
        require __DIR__ . '/gyzarar.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261209);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $tutar = static fn (): float => match ($R(0, 9)) {
        0 => 0.0,
        1 => $sec([1e13, 0.01, 1e13 + 1, -1.0]),
        2, 3 => $R(1, 99999999) / 100,
        default => (float) ($R(1, 500) * 10000),
    };
    // Doğrudan hesap girdileri: yıl sınırları (1999/2000/2100/2101), satır sayısı 0–16, süre sınırı (Y+5 = cari), mükerrer yıl, hatalı tutarlar
    $fxGirdiler = [];
    for ($i = 0; $i < 650; $i++) {
        $cari = $R(0, 25) ? $R(2015, 2030) : $sec([1999, 2000, 2100, 2101]);
        $n = $R(0, 12) ? $R(0, 7) : $sec([15, 16]);
        $zl = [];
        $yillar = range($cari - 12, $cari + 1);
        shuffle($yillar);
        for ($k = 0; $k < $n; $k++) {
            $z = $tutar();
            $zl[] = ['yil' => $R(0, 30) ? ($yillar[$k % count($yillar)] ?? $cari - 1) : $sec([$cari, 1989, $cari - 1]), 'zarar' => $z,
                'kullanilan' => $R(0, 2) ? 0.0 : ($R(0, 15) ? round($z * $R(0, 100) / 100, 2) : $z + 1)];
        }
        if ($n > 0 && $R(0, 25) === 0) {
            $zl[$R(0, $n - 1)]['zarar'] = $sec([NAN, INF]);
        }
        $zarar = $R(0, 4) === 0;
        $t = $tutar();
        $fxGirdiler[] = [$cari, $zarar ? 0.0 : $t, $zl, $zarar ? $t : 0.0];
    }
    // Form (sorgu) girdileri: metin, boş satırlar, biçim hataları
    $fxForm = [];
    $metin = static fn (): string => match ($R(0, 9)) {
        0, 1 => '',
        2 => $sec(['abc', '-5', '1,2,3', '20.000.000.000.000']),
        default => number_format($R(0, 5000000), 0, ',', '.'),
    };
    for ($i = 0; $i < 150; $i++) {
        $n = $R(0, 6);
        $q = ['cari_yil' => $sec(['2026', '2025', '20x6', '1999', '']), 'sonuc_turu' => $sec(['kar', 'zarar']), 'sonuc' => $metin(), 'yil' => [], 'zarar' => [], 'kullanilan' => []];
        for ($k = 0; $k < $n; $k++) {
            $q['yil'][] = $R(0, 8) ? (string) $R(2018, 2027) : $sec(['', '23', 'abcd']);
            $q['zarar'][] = $metin();
            $q['kullanilan'][] = $R(0, 2) ? '' : $metin();
        }
        $fxForm[] = $q;
    }
    $fxN = count($fxGirdiler) + count($fxForm);
    $fxFark = [];
    $fxKar = 0;
    $fxFormulGirdi = [];
    foreach ($fxGirdiler as [$cari, $kazanc, $zl, $cz]) {
        [$a, $b] = $fxIkiYol(static fn () => Gyz::hesapla($cari, $kazanc, $zl, $cz));
        if ($fxAnahtar($a) !== $fxAnahtar($b)) {
            $fxFark[] = [[$cari, $kazanc, $zl, $cz], $a, $b];
        }
        $fg = Gyz::formulGirdisi($cari, $kazanc, $zl, $cz);
        if (json_encode($fg) !== false) {
            $fxFormulGirdi[] = $fg;
            $fxKar += $fxKarsilar($fg) ? 1 : 0;
        }
    }
    foreach ($fxForm as $q) {
        [$a, $b] = $fxIkiYol(static fn () => Gyz::sorgu($q, 2026));
        if ($fxAnahtar($a) !== $fxAnahtar($b)) {
            $fxFark[] = [$q, $a, $b];
        }
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) (count($fxGirdiler) * 0.85), true);
    $fxEnCok = $fxIslem($fxFormulGirdi);
    $eq("formül-{$fxM}: bütçe (en çok işlem %60 altında)", $fxEnCok < (int) ($fxDerli['butce'] * 0.6), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi ({$fxKar} hesap girdisi formülle), fark " . count($fxFark) . "; en çok {$fxEnCok} işlem / bütçe {$fxDerli['butce']}.\n";
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
