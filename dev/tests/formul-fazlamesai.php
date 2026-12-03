<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: fazlamesai (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Fazla mesai: aylık brüt, %50 / %25 saatleri, kümülatif matrah (boş dahil), aylık saat ve bordro parametreleri.
 *  1. app/tools/fazlamesai/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/fazlamesai.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları dahil) formülle hesap = koddaki hesap, bit düzeyinde (hata metni ve kodu dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;

$fxM = 'fazlamesai';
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
        require __DIR__ . '/fazlamesai.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261212);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $pVars = App\Tools\Maas\Bordro::params();
    // Parametreler: çoğunlukla seçili dönem (Bordro::params); bazen rastgele tavan / oranlar
    $pG = static fn (): array => $R(0, 3) ? $pVars : ['tavan' => (float) $sec([$R(5000000, 50000000) / 100, $R(1, 100000000)]), 'sgkIsci' => $R(0, 2000) / 100,
        'issizlikIsci' => $R(0, 300) / 100, 'damgaBinde' => $R(0, 1500) / 100] + $pVars;
    $aylikG = static fn (array $p): float => match ($R(0, 9)) {
        0 => $sec([0.0, -5.0, NAN, INF, 1e8, 1e8 + 0.01, 0.01, 0.005, $p['tavan'], $p['tavan'] - 0.01, $p['tavan'] + 0.01, 33030.0]),
        1, 2 => $R(1, 9999999) / 100,
        3 => (float) $R(1, 100000000),
        default => $R(1, 99999999) / $sec([1, 100, 7]),
    };
    $saatG = static fn (): float => match ($R(0, 6)) {
        0 => $sec([0.0, -1.0, 1000.0, 1000.5, 0.25, NAN, 999.99]),
        1, 2 => 0.0,
        default => $R(1, 4000) / $sec([4, 4, 3, 100]),
    };
    $kumG = static fn (): ?float => match ($R(0, 5)) {
        0, 1 => null,
        2 => $sec([0.0, -1.0, 1e10, 1e10 + 1, NAN, 190000.0, 400000.0, 1500000.0, 5300000.0, 399999.99]),
        default => $R(0, 1000000000) / $sec([1, 100, 7]) * $sec([1, 1, 10]),
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 600; $i++) {
        $p = $pG();
        $fxGirdiler[] = ['aylik' => $aylikG($p), 's50' => $saatG(), 's25' => $saatG(), 'kum' => $kumG(), 'p' => $p,
            'aylikSaat' => $R(0, 9) ? 225.0 : $sec([0.0, -1.0, 1.0, 195.0, 240.5, NAN])];
    }
    $fxHesap = static fn (array $g): Closure => static fn () => App\Tools\Fazlamesai\FazlaMesai::hesapla($g['aylik'], $g['s50'], $g['s25'], $g['kum'], $g['p'], $g['aylikSaat']);
    $sn = static fn (float $x): float => is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    $fxFormulGirdi = array_map(static fn (array $g): array => ['aylik' => $sn($g['aylik']), 'saat50' => $sn($g['s50']), 'saat25' => $sn($g['s25']),
        'kum_var' => $g['kum'] === null ? 0.0 : 1.0, 'kumulatif' => $g['kum'] === null ? 0.0 : $sn($g['kum']), 'aylik_saat' => $sn($g['aylikSaat']),
        'tavan' => (float) $g['p']['tavan'], 'sgk_isci' => (float) $g['p']['sgkIsci'], 'issizlik_isci' => (float) $g['p']['issizlikIsci'],
        'damga_binde' => (float) $g['p']['damgaBinde']], $fxGirdiler);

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
