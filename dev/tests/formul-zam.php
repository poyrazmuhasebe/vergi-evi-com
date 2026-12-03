<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: zam (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Zam ve indirim: uygula / oran / eski tek tanımda (mod girdisi); hata alanı kodu (getCode) da karşılaştırılır.
 *  1. app/tools/zam/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/zam.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları dahil) formülle hesap = koddaki hesap, bit düzeyinde (hata metni ve kodu dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Zam\Calculator as Zm;

$fxM = 'zam';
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
        require __DIR__ . '/zam.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261203);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];

    $tutarG = static fn (): ?float => match ($R(0, 9)) {
        0 => $sec([null, 0.0, -5.0, NAN, INF, 1e13, 1e13 + 1, 0.01, 0.005, 9999999999999.99]),
        1, 2 => $R(1, 999999) / 100,
        3 => (float) $R(1, 10000000000000),
        default => $R(1, 99999999) / $sec([1, 100, 7]),
    };
    $oranG = static fn (): ?float => $R(0, 2) ? $sec([null, null, NAN, 0.0, 5.0, 12.5, 28.0, 99.99, 100.0, 100.5, 1000.0, 1000.01, -1.0, INF, -INF]) : $R(0, 20000) / 100;
    $fxGirdiler = [];
    for ($i = 0; $i < 900; $i++) {
        $mod = $sec(['zam', 'indirim', 'oran', 'eski']);
        $fxGirdiler[] = match ($mod) {
            'zam', 'indirim' => ['f' => 'uygula', 'mod' => $R(0, 15) ? $mod : 'x', 'tutar' => $tutarG(), 'oranlar' => array_map(static fn () => $oranG(), range(1, $R(1, 5)))],
            'oran' => ['f' => 'oran', 'eski' => $tutarG(), 'yeni' => $R(0, 5) ? $tutarG() : $sec([0.0, -0.01, null, NAN])],
            default => ['f' => 'eski', 'son' => $tutarG(), 'oran' => $oranG(), 'yon' => $R(0, 9) ? $sec(['zam', 'indirim']) : 'x'],
        };
    }
    $fxHesap = static fn (array $g): Closure => match ($g['f']) {
        'uygula' => static fn () => Zm::uygula($g['tutar'], $g['oranlar'], $g['mod']),
        'oran' => static fn () => Zm::oran($g['eski'], $g['yeni']),
        default => static fn () => Zm::eski($g['son'], $g['oran'], $g['yon']),
    };
    // Calculator::formul ile aynı girdi eşlemesi
    $sn = static fn (?float $x): float => $x !== null && is_finite($x) ? $x : -1.0;
    $bos = ['mod' => 'zam', 'tutar' => 0.0, 'o1' => 0.0, 'o2' => 0.0, 'o3' => 0.0, 'o4' => 0.0, 'o5' => 0.0, 'd1' => 0.0, 'd2' => 0.0, 'd3' => 0.0, 'd4' => 0.0, 'd5' => 0.0,
        'eski' => 0.0, 'yeni' => 0.0, 'son' => 0.0, 'oran' => 0.0, 'yon' => 'zam'];
    $fxFormulGirdi = array_map(static function (array $g) use ($sn, $bos): array {
        if ($g['f'] === 'oran') {
            return array_merge($bos, ['mod' => 'oran', 'eski' => $sn($g['eski']), 'yeni' => $sn($g['yeni'])]);
        }
        if ($g['f'] === 'eski') {
            return array_merge($bos, ['mod' => 'eski', 'son' => $sn($g['son']), 'oran' => $sn($g['oran']), 'yon' => $g['yon'] === 'indirim' ? 'indirim' : 'zam']);
        }
        $x = array_merge($bos, ['mod' => $g['mod'] === 'indirim' ? 'indirim' : 'zam', 'tutar' => $sn($g['tutar'])]);
        foreach (array_values($g['oranlar']) as $i => $o) {
            $x['d' . ($i + 1)] = $o === null ? 0.0 : (is_nan($o) ? 2.0 : 1.0);
            $x['o' . ($i + 1)] = $o === null || is_nan($o) ? 0.0 : (is_finite($o) ? $o : ($o > 0 ? 1e6 : -1.0));
        }
        return $x;
    }, $fxGirdiler);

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
