<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: emlak (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Vergi değeri ya da m² × birim değer yolu tek tanımda (yontem girdisi); form() yolu da karşılaştırılır.
 *  1. app/tools/emlak/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/emlak.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları dahil) formülle hesap = koddaki hesap, bit düzeyinde (hata metni ve kodu dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Emlak\Calculator as Em;

$fxM = 'emlak';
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
        require __DIR__ . '/emlak.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261212);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $ep = Em::VARSAYILAN;
    $ep2 = ['konut' => 1.5, 'isyeri' => 2.25, 'arsa' => 3.3, 'arazi' => 0.7, 'artirim' => 50.0, 'sinirKat' => 2.5];
    $ep0 = ['sinirKat' => 0.0] + $ep;
    $tutarG = static fn (float $ust): ?float => match ($R(0, 9)) {
        0 => $sec([null, 0.0, -5.0, NAN, INF, -INF, $ust, $ust * 1.0000001, 1e-9, 1e-10, 0.5, 999.99, 1000.0, 1e19, -0.0]),
        1, 2 => $R(1, 999999) / 100,
        3 => (float) $R(1, (int) min($ust, 1e12)),
        default => $R(1, 999999999) / $sec([1, 100, 7, 3]),
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 1400; $i++) {
        $birimYolu = $R(0, 2) === 0;
        $fxGirdiler[] = [
            $R(0, 30) ? $sec(['konut', 'isyeri', 'arsa', 'arazi']) : $sec(['villa', '', 'artirim', 'sinirKat']),
            (bool) $R(0, 1),
            $birimYolu ? null : $tutarG(1e12),
            $R(0, 4) ? $sec([100.0, 50.0, 33.33, 25.0, 12.5, (float) $R(1, 100)]) : $sec([0.0, -1.0, 100.01, 120.0, 1e-9, NAN, INF, 0.0001]),
            (bool) $R(0, 1),
            $R(0, 1) ? null : $tutarG(1e12),
            $sec([$ep, $ep, $ep2, $ep0]),
            $birimYolu || $R(0, 5) === 0 ? $tutarG(1e9) : null,
            $birimYolu || $R(0, 5) === 0 ? $tutarG(1e9) : null,
        ];
    }
    $fxHesap = static fn (array $g): Closure => static fn () => Em::hesapla($g[0], $g[1], $g[2], $g[3], $g[4], $g[5], $g[6], $g[7], $g[8]);
    // Calculator::hesapla ile aynı girdi eşlemesi
    $sn = static fn (?float $x): float => $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    $fxFormulGirdi = array_map(static function (array $g) use ($sn): array {
        [$tur, $bs, $deger, $hisse, $muaf, $onceki, $p, $m2, $birim] = $g;
        return ['tur' => $tur, 'buyuksehir' => $bs ? 1 : 0, 'yontem' => $deger === null ? 'birim' : 'deger', 'deger' => $sn($deger),
            'm2' => $sn($m2), 'birim_deger' => $sn($birim), 'hisse' => $sn($hisse), 'muaf' => $muaf ? 1 : 0,
            'onceki_var' => $onceki === null ? 0 : 1, 'onceki' => $sn($onceki),
            'oran_konut' => $p['konut'], 'oran_isyeri' => $p['isyeri'], 'oran_arsa' => $p['arsa'], 'oran_arazi' => $p['arazi'],
            'buyuksehir_artirim' => $p['artirim'], 'sinir_kat' => $p['sinirKat']];
    }, $fxGirdiler);
    // form() (JS kapalı form yolu) da iki yolda aynı
    foreach ([['tur' => 'konut', 'bs' => '1', 'deger' => '3.250.000', 'hisse' => '50'], ['tur' => 'arsa', 'yontem' => 'birim', 'm2' => '600', 'birim' => '4250'],
        ['tur' => 'arsa', 'yontem' => 'birim', 'm2' => '0,5', 'birim' => '1000'], ['tur' => 'konut', 'deger' => '1000000', 'onceki' => '0'],
        ['tur' => 'arazi', 'bs' => '0', 'yontem' => 'birim', 'm2' => '1500', 'birim' => '4000', 'onceki' => '900000', 'muaf' => '1']] as $q) {
        [$a, $b] = $fxIkiYol(static fn () => Em::form($q, $ep));
        $eq("formül-{$fxM}: form " . json_encode($q, JSON_UNESCAPED_UNICODE) . ' iki yolda aynı', $a, $b);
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
