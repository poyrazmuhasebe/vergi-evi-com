<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: kidemkarsilik (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Kıdem tazminatı karşılığı: hizmet süresi (ay_farkı), değerleme günü tavanı, TMS 19 çarpanı (üs), toplamlar ve kayıt farkı; çalışan satırı denetimleri koddan.
 *  1. app/tools/kidemkarsilik/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/kidemkarsilik.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni dahil; yalnız −0/0 farkı yok sayılır).
 *  4. Bütçe: en kötü girdide işlem sayısı ve süre (≤ %60 × 500 000).
 *  5. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Plan;
use App\Core\Formul\Tanim;

$fxM = 'kidemkarsilik';
// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
// Plan değerleri (PHP Plan nesnesi / JS {sutunlar, satirlar}) aynı diziye çevrilir; tam sayılar float.
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if ($v instanceof Plan) {
        $v = ['sutunlar' => $v->sutunlar, 'satirlar' => $v->satirlar];
    }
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
// Bütçe ölçümü: formülün karşıladığı girdilerde en çok işlem ve süre (döngülü tanım bütçesi 500 000, hedef ≤ %60)
$fxButce = static function (array $girdiler) use ($fxDerli): array {
    $enCok = 0;
    $sure = 0.0;
    foreach ($girdiler as $g) {
        $t0 = microtime(true);
        try {
            $enCok = max($enCok, Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku'])['islem']);
        } catch (App\Core\Formul\Hata | App\Core\Formul\DogrulamaHatasi) {
            // doğrulama / sınır dışı: ölçüme girmez
        }
        $sure = max($sure, microtime(true) - $t0);
    }
    return [$enCok, $sure];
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

use App\Tools\Kidemkarsilik\Calculator as FxKk;

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d): void {
        require __DIR__ . '/kidemkarsilik.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261204);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $tarih = static function (int $y1, int $y2) use ($R, $sec): DateTimeImmutable {
        $y = $R($y1, $y2);
        $m = $R(1, 12);
        $son = (int) date('t', mktime(0, 0, 0, $m, 1, $y));
        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $R(0, 3) ? $R(1, 28) : min($sec([29, 30, 31]), $son)), new DateTimeZone('Europe/Istanbul'));
    };
    // Girdiler: değerleme günü (ay sonu, tavan dönemleri, kayıtsız yıllar, dil aralığı dışı), 0–52 çalışan (giriş tarihi boş/sonra/çok eski,
    // brüt ve ek ödeme sınırları, NaN), elle tavan (geçersiz dahil), TMS (sınırlar, NaN), bir yıldan az, önceki bakiye
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        $deg = $R(0, 6) ? $tarih(2025, 2027) : ($R(0, 3) ? $tarih(2000, 2030) : $tarih(2201, 2210));
        if ($R(0, 2) === 0) {
            $deg = $deg->modify('last day of this month');
        }
        $n = $R(0, 40) ? $R(1, 6) : $sec([0, 49, 50, 51]);
        $c = [];
        for ($j = 0; $j < $n; $j++) {
            $g = $R(0, 40) ? $deg->modify('-' . $R(0, 12000) . ' days') : $sec([null, $deg->modify('+1 day'), $deg, $deg->modify('-1 year +1 day'), $deg->modify('-1 year'), new DateTimeImmutable('1890-05-05')]);
            if ($g !== null && $R(0, 4) === 0) {
                $g = $deg->modify('-' . $R(1, 30) . ' years')->modify('+' . $R(0, 2) . ' days');
            }
            $c[] = ['giris' => $g, 'brut' => $R(0, 40) ? $R(2000000, 30000000) / 100 : $sec([0.0, -1.0, NAN, 1e9, 1e9 + 1, 73729.87]),
                'ek' => $R(0, 2) ? 0.0 : ($R(0, 20) ? $R(0, 2000000) / 100 : $sec([-1.0, NAN, 1e9 + 1])), 'satir' => $j + 1];
        }
        $tms = $R(0, 2) ? null : ($R(0, 10)
            ? ['iskonto' => $R(0, 4000) / 100, 'artis' => $R(0, 4000) / 100, 'sure' => $R(0, 1) ? (float) $R(0, 50) : $R(0, 5000) / 100, 'olasilik' => $R(0, 10000) / 100]
            : ['iskonto' => $sec([0.0, 100.0, 100.01, NAN]), 'artis' => $sec([0.0, 100.0, -1.0]), 'sure' => $sec([0.0, 50.0, 50.5, NAN]), 'olasilik' => $sec([0.0, 100.0, 101.0])]);
        $fxGirdiler[] = ['c' => $c, 'deg' => $deg, 'tavan' => $R(0, 4) ? null : $sec([50000.0, 64948.77, 0.0, -1.0, NAN, 1e9, 1e9 + 1, $R(100000, 10000000) / 100]),
            'tms' => $tms, 'az' => $R(0, 3) === 0, 'mevcut' => $R(0, 3) ? $R(0, 500000000) / 100 : $sec([0.0, -1.0, NAN, 1e13, 1e13 + 1])];
    }
    $fxHesap = static fn (array $x): Closure => static fn () => FxKk::hesapla($x['c'], $x['deg'], $x['tavan'], $x['tms'], $x['az'], $x['mevcut']);
    // Calculator::formul ile aynı girdi eşlemesi (geçersiz çalışan satırında formül çağrılmaz → null)
    $fxGirdi = static function (array $x): ?array {
        $deg = $x['deg']->setTime(0, 0);
        $liste = [];
        foreach ($x['c'] as $c) {
            if ($c['giris'] === null || is_nan($c['brut']) || !($c['brut'] > 0) || $c['brut'] > 1e9 || is_nan($c['ek']) || $c['ek'] < 0 || $c['ek'] > 1e9
                || $c['giris']->setTime(0, 0) > $deg) {
                return null;
            }
            $liste[] = ['giris' => $c['giris']->format('Y-m-d'), 'brut' => $c['brut'], 'ek' => $c['ek']];
        }
        $kayitli = FxKk::tavanKayitli($deg);
        $t = $x['tms'];
        return ['calisanlar' => $liste, 'degerleme' => $deg->format('Y-m-d'), 'tavan_elle_var' => $x['tavan'] === null ? 0.0 : 1.0, 'tavan_elle' => $x['tavan'] ?? 0.0,
            'tavan_kayitli' => $kayitli ? 1.0 : 0.0, 'degerleme_tavani' => $x['tavan'] === null && $kayitli ? App\Core\Tax::severanceCeiling($deg) : 0.0, 'mevcut' => $x['mevcut'],
            'yildan_az' => $x['az'] ? 1.0 : 0.0, 'tms_var' => $t === null ? 0.0 : 1.0, 'iskonto' => (float) ($t['iskonto'] ?? 0.0), 'artis' => (float) ($t['artis'] ?? 0.0),
            'sure' => (float) ($t['sure'] ?? 0.0), 'olasilik' => (float) ($t['olasilik'] ?? 0.0)];
    };
    $fxFormulGirdi = array_map($fxGirdi, $fxGirdiler);
    // Gerçekçi en kötü girdi: 50 çalışan (formdaki en çok), uzun kıdem, TMS açık
    $fxD = new DateTimeImmutable('2026-12-31');
    $fxEnKotu = [$fxGirdi(['c' => array_map(static fn (int $j): array => ['giris' => $fxD->modify('-' . (400 * $j + 17) . ' days'), 'brut' => 50000.0 + $j, 'ek' => 1000.0],
        range(1, 50)), 'deg' => $fxD, 'tavan' => null, 'tms' => ['iskonto' => 28.0, 'artis' => 24.0, 'sure' => 8.5, 'olasilik' => 60.0], 'az' => true, 'mevcut' => 1000.0])];
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    foreach ($fxGirdiler as $i => $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if ($fxAnahtar($a) !== $fxAnahtar($b)) {
            $fxFark[] = [$g, $a, $b];
        }
        $fxKar += $fxFormulGirdi[$i] !== null && $fxKarsilar($fxFormulGirdi[$i]) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.6), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    $fxFG = array_values(array_filter($fxFormulGirdi, static fn (?array $g): bool => $g !== null));
    [$fxIslem, $fxSure] = $fxButce(array_merge($fxFG, $fxEnKotu));
    $eq("formül-{$fxM}: bütçe (en kötü girdi ≤ %60 × 500 000 işlem)", $fxIslem <= 300000, true);
    echo "BİLGİ: formül-{$fxM}: bütçe en çok {$fxIslem} işlem (%" . round($fxIslem / 5000, 1) . '), en uzun ' . round($fxSure * 1000, 1) . " ms.\n";
    // JS eşitliği parçalar hâlinde (bellek: plan çıktıları büyük; tam koşuda tepe bellek düşük kalsın)
    foreach (array_chunk(array_merge($fxFG, $fxEnKotu), 100) as $fxParca) {
        $fxJs($fxParca);
    }
    unset($fxFG, $fxFormulGirdi, $fxGirdiler, $fxParca);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
