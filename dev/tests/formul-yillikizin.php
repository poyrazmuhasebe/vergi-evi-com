<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: yillikizin (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Yıllık izin: hizmet süresi (ay_farkı), hizmet yılı planı + izin işlevi (kademe, yaş kuralı, yer altı), sonraki değişim (plan + dur), izin planı (gün gün, tatil listesi, işe dönüş).
 *  1. app/tools/yillikizin/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/yillikizin.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni dahil; yalnız −0/0 farkı yok sayılır).
 *  4. Bütçe ölçümü (en kötü girdi ≤ %60) ve node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Isgunu\Calculator as YiIg;
use App\Tools\Yillikizin\Calculator as Yi;

$fxM = 'yillikizin';
// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    if ($v instanceof App\Core\Formul\Plan) {
        $v = ['sutunlar' => $v->sutunlar, 'satirlar' => $v->satirlar]; // JS Plan'ın JSON biçimi
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
};
// Bit düzeyinde karşılaştırma anahtarı: serialize (float tam gösterim, NAN/INF, tür ve anahtar sırası dahil); yalnız −0 → 0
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
// İki yol: yayındaki formül ve koddaki (yedek) hesap; hata metni dahil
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
    // JSON'a yazılamayan (NaN/INF içeren) girdiler JS'e gönderilemez; PHP'de de formül bunları reddeder (yedek hesap).
    $girdiler = array_values(array_filter($girdiler, static fn (array $g): bool => json_encode($g) !== false));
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

// Bütçe: formülün karşıladığı girdilerde en çok işlem (döngülü tanım bütçesi 500.000; hedef ≤ %60) ve süre
$fxButce = static function (array $girdiler) use ($fxM, $fxDerli, $eq): void {
    $enCok = 0;
    $sure = 0.0;
    foreach ($girdiler as $g) {
        $t0 = microtime(true);
        try {
            $r = Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku']);
            $enCok = max($enCok, $r['islem']);
        } catch (App\Core\Formul\Hata | InvalidArgumentException) {
            // doğrulama / sınır dışı: ölçüme girmez
        }
        $sure = max($sure, microtime(true) - $t0);
    }
    $oran = $enCok / ($fxDerli['butce'] ?? 1);
    $eq("formül-{$fxM}: en kötü girdi bütçenin %60'ını aşmaz", $oran <= 0.6, true);
    echo "BİLGİ: formül-{$fxM}: bütçe ölçümü — en çok " . $enCok . ' işlem (bütçe ' . ($fxDerli['butce'] ?? 0) . ', %' . round($oran * 100, 1) . '), en uzun çalıştırma ' . round($sure * 1000, 1) . " ms.\n";
};

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/yillikizin.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261206);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $yD = static fn (string $s): DateTimeImmutable => new DateTimeImmutable($s, new DateTimeZone('Europe/Istanbul'));
    $bVars = YiIg::bayramlar(YiIg::VARSAYILAN_BAYRAMLAR);
    $bKurgu = YiIg::bayramlar('{"2025":{"ramazan":"2025-03-30","kurban":"2025-06-06"},"2026":{"ramazan":"2026-03-20","kurban":"2026-05-27"},"2027":{"ramazan":"2027-03-09","kurban":"2027-05-16"},"2028":{"ramazan":"2028-02-26","kurban":"2028-05-04"}}');
    $tarihG = static function (int $a, int $b) use ($R): string {
        $y = $R($a, $b);
        $m = $R(1, 12);
        $son = (int) date('t', mktime(0, 0, 0, $m, 1, $y));
        return sprintf('%04d-%02d-%02d', $y, $m, $R(0, 3) ? $R(1, 28) : $son);
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        if ($R(0, 1)) {
            $g = $R(0, 20) ? $tarihG(1960, 2030) : $sec(['2024-02-29', '2020-02-29', '1900-01-01', '2100-12-31']);
            $h = match ($R(0, 6)) {
                0 => $tarihG(1950, 2100),
                1 => $yD($g)->modify('-' . $R(1, 400) . ' days')->format('Y-m-d'),
                2 => $yD($g)->modify($sec(['+5 years -1 day', '+5 years', '+15 years -1 day', '+15 years -2 days', '+1 year -1 day', '+60 years', '+61 years -1 day', '+61 years']))->format('Y-m-d'),
                default => $yD($g)->modify('+' . $R(0, 20000) . ' days')->format('Y-m-d'),
            };
            if ((int) substr($h, 0, 4) > 2100 || (int) substr($h, 0, 4) < 1900) {
                $h = '2100-12-31';
            }
            $dg = match ($R(0, 3)) {
                0 => null,
                1 => $yD($g)->modify('-' . $sec([18, 19, 49, 50, 51, 17]) . ' years')->modify('+' . $R(-400, 400) . ' days')->format('Y-m-d'),
                2 => $tarihG(1900, 2010),
                default => $yD($g)->modify('-' . $R(0, 70) . ' years')->format('Y-m-d'),
            };
            if ($dg !== null && (int) substr($dg, 0, 4) < 1900) {
                $dg = '1900-03-01';
            }
            $fxGirdiler[] = ['islem' => 'hak', 'giris' => $g, 'hesap' => $h, 'dogum' => $dg, 'yeralti' => !$R(0, 5),
                'kul' => $R(0, 1) ? null : $sec([(float) $R(0, 400), $R(0, 4000) / 10, -1.0, 10000.0, 10000.5, NAN, 0.0])];
        } else {
            $fxGirdiler[] = ['islem' => 'plan', 'bas' => $R(0, 3) ? $tarihG(2025, 2028) : $tarihG(1990, 2099), 'gun' => $R(0, 15) ? $R(1, 120) : $sec([0, 121, 1, 120, -1]),
                'calisma' => $R(0, 20) ? $sec([5, 6]) : $sec([4, 7]), 'cmt' => (bool) $R(0, 1), 'b' => $sec([$bVars, $bKurgu, []])];
        }
    }
    // Gerçekçi en kötü girdiler (bütçe): 60 yıllık hizmet + 120 günlük izin planı
    $fxGirdiler[] = ['islem' => 'hak', 'giris' => '1966-06-01', 'hesap' => '2026-05-31', 'dogum' => '1950-01-15', 'yeralti' => true, 'kul' => 10.0];
    $fxGirdiler[] = ['islem' => 'plan', 'bas' => '2026-03-02', 'gun' => 120, 'calisma' => 5, 'cmt' => false, 'b' => $bKurgu];
    $fxHesap = static fn (array $x): Closure => $x['islem'] === 'hak'
        ? static fn () => Yi::hak($yD($x['giris']), $yD($x['hesap']), $x['dogum'] === null ? null : $yD($x['dogum']), $x['yeralti'], $x['kul'])
        : static fn () => Yi::plan($yD($x['bas']), $x['gun'], $x['calisma'], $x['cmt'], $x['b']);
    // Calculator::formulHak / formulPlan ile aynı girdi eşlemesi
    $yer = '2000-01-01';
    $taban = ['islem' => 'hak', 'giris' => $yer, 'hesap' => $yer, 'dogum_var' => 0.0, 'dogum' => $yer, 'yeralti' => 0.0, 'kullanilan_var' => 0.0, 'kullanilan' => 0.0,
        'bas' => $yer, 'gun' => 1.0, 'calisma' => 5.0, 'cumartesi' => 0.0, 'tatiller' => []];
    $fxFormulGirdi = array_map(static function (array $x) use ($taban, $yer): array {
        if ($x['islem'] === 'hak') {
            return ['giris' => $x['giris'], 'hesap' => $x['hesap'], 'dogum_var' => $x['dogum'] === null ? 0.0 : 1.0, 'dogum' => $x['dogum'] ?? $yer,
                'yeralti' => $x['yeralti'] ? 1.0 : 0.0, 'kullanilan_var' => $x['kul'] === null ? 0.0 : 1.0, 'kullanilan' => $x['kul'] ?? 0.0] + $taban;
        }
        $y0 = (int) substr($x['bas'], 0, 4);
        $l = [];
        foreach ([$y0, $y0 + 1] as $y) {
            foreach (YiIg::tatiller($y, $x['b']) as $t => $h) {
                $l[] = ['tarih' => $t, 'deger' => (float) $h[1]];
            }
        }
        return ['islem' => 'plan', 'bas' => $x['bas'], 'gun' => (float) $x['gun'], 'calisma' => (float) $x['calisma'], 'cumartesi' => $x['cmt'] ? 1.0 : 0.0, 'tatiller' => $l] + $taban;
    }, $fxGirdiler);
    $fxN = count($fxGirdiler);
    $fxFark = [];
    foreach ($fxGirdiler as $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if ($fxAnahtar($a) !== $fxAnahtar($b)) {
            $fxFark[] = [$g, $a, $b];
        }
    }
    $fxKar = count(array_filter($fxFormulGirdi, $fxKarsilar));
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.85), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    $fxButce($fxFormulGirdi);
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
