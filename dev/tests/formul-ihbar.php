<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: ihbar (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * İhbar tazminatı: hizmet süresi koddan (takvim ayı sayımı), bildirim süresi sınırları, sözleşme süresi, GV dilim geçişi, tarih sırası.
 *  1. app/tools/ihbar/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/ihbar.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni dahil; yalnız −0/0 farkı yok sayılır).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Ihbar\Calculator as Ih;

$fxM = 'ihbar';
// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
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

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/ihbar.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261214);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    // Girdiler: tarihler (ay sonu, şubat, sınır süreleri, ters sıra, dil aralığı dışı yıl), ücret, ek ödeme, kümülatif (dilim sınırları), elle hafta
    $tarihG = static function () use ($R, $sec): string {
        $y = $R(0, 40) ? $R(1995, 2030) : $sec([1850, 2250]);
        $m = $R(1, 12);
        $son = (int) date('t', mktime(0, 0, 0, $m, 1, 2001 + ($y % 4 === 0 ? 3 : 0)));
        $gun = $R(0, 3) ? $R(1, 28) : $sec([29, 30, 31, $son]);
        return sprintf('%04d-%02d-%02d', $y, $m, min($gun, $son));
    };
    $tutarG = static fn (): float => match ($R(0, 9)) {
        0 => $sec([0.0, -5.0, NAN, INF, -INF, 1e9, 1e9 + 0.01, 0.01, 1e16]),
        1, 2 => $R(1, 999999) / 100,
        default => $R(100000, 30000000) / 100,
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        $g = $tarihG();
        $c = match ($R(0, 5)) {
            0 => $tarihG(),
            1 => $d($g)->modify($sec(['+6 months', '+18 months', '+3 years', '+6 months -1 day', '+18 months -1 day', '+3 years -1 day', '+3 years -2 days', '+0 days']))->format('Y-m-d'),
            default => $d($g)->modify('+' . $R(0, 6000) . ' days')->format('Y-m-d'),
        };
        $fxGirdiler[] = ['giris' => $g, 'cikis' => $c, 'brut' => $tutarG(), 'ekler' => $R(0, 3) ? 0.0 : $sec([$R(0, 1000000) / 100, -1.0, NAN, INF, 1e9 + 1]),
            'kum' => $R(0, 2) ? 0.0 : $sec([(float) $R(0, 6000000), 190000.0, 400000.0, 1500000.0, -1.0, 1e11, 1e11 + 1, NAN]),
            'hafta' => $R(0, 2) ? null : $sec([$R(1, 52), 0, 53, 1, 52, 2, 10])];
    }
    $fxHesap = static fn (array $x): Closure => static fn () => Ih::hesapla($d($x['giris']), $d($x['cikis']), $x['brut'], $x['ekler'], $x['kum'], $x['hafta']);
    // Calculator::formul ile aynı girdi eşlemesi
    $sn = static fn (float $x): float => is_nan($x) || (is_finite($x) && abs($x) <= 1e15) ? $x : -1e6;
    $snK = static fn (float $x): float => is_finite($x) && abs($x) <= 1e15 ? $x : -1e6;
    $fxFormulGirdi = array_map(static function (array $x) use ($sn, $snK, $d): array {
        $s = $x['cikis'] >= $x['giris'] ? Ih::sure($d($x['giris']), $d($x['cikis'])) : null;
        return ['giris' => $x['giris'], 'cikis' => $x['cikis'], 'hizmet_ay' => (float) ($s['aylar'] ?? 0), 'kalan_gun' => (float) ($s['gun'] ?? 0),
            'brut_ucret' => $snK($x['brut']), 'ekler' => $sn($x['ekler']), 'kumulatif_matrah' => $sn($x['kum']),
            'hafta_elle_var' => $x['hafta'] === null ? 0.0 : 1.0, 'hafta_elle' => (float) ($x['hafta'] ?? 0)];
    }, $fxGirdiler);
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    foreach ($fxGirdiler as $i => $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if ($fxAnahtar($a) !== $fxAnahtar($b)) {
            $fxFark[] = [$g, $a, $b];
        }
        $fxKar += $fxKarsilar($fxFormulGirdi[$i]) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.85), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
