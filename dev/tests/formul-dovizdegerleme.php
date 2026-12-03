<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: dovizdegerleme (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Döviz değerleme (VUK md. 280): satır başına kur farkı, varlık/kaynak yönü, aynı hesap çiftinin kayıtta toplanması (ilk görülme sırası); satır denetimleri koddan.
 *  1. app/tools/dovizdegerleme/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/dovizdegerleme.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni dahil; yalnız −0/0 farkı yok sayılır).
 *  4. Bütçe: en kötü girdide işlem sayısı ve süre (≤ %60 × 500 000).
 *  5. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Plan;
use App\Core\Formul\Tanim;

$fxM = 'dovizdegerleme';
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

use App\Tools\Dovizdegerleme\Calculator as FxDd;

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err): void {
        require __DIR__ . '/dovizdegerleme.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261203);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $turler = array_keys(FxDd::TURLER);
    // Girdiler: 0–32 satır (sınır 30), hesap türü ve döviz (geçersiz dahil), tutar/kayıt/kur (kuruş yarımları, sınırlar, NaN/INF, 0),
    // kayıt kuru ya da kayıtlı TL değer; aynı hesap çiftinin tekrarı (kayıt toplama ve sırası)
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        $kayitKur = $R(0, 1) === 1;
        $n = $R(0, 25) ? $R(1, 8) : $sec([0, 29, 30, 31, 32]);
        $rows = [];
        for ($j = 0; $j < $n; $j++) {
            $tutar = $R(0, 90) ? $R(1, 10000000) / 100 : $sec([0.0, -1.0, NAN, 1e12, 1e12 + 1, 0.005]);
            $kur = $R(0, 90) ? $R(10000, 600000) / 10000 : $sec([0.0, -1.0, NAN, INF, 1e6, 1e6 + 1]);
            $kayit = $kayitKur
                ? ($R(0, 90) ? ($R(0, 3) ? $kur : $R(10000, 600000) / 10000) : $sec([0.0, -1.0, NAN, 1e13 + 1]))
                : ($R(0, 90) ? ($R(0, 3) ? round($tutar * $kur, 2) + $sec([0.0, 0.01, -0.01]) : $R(0, 1000000000) / 100) : $sec([0.0, -1.0, NAN, 1e13, 1e13 + 1]));
            $rows[] = ['tur' => $R(0, 150) ? $sec($turler) : $sec(['x', '', 'constructor']), 'doviz' => $R(0, 150) ? $sec(FxDd::DOVIZLER) : 'XYZ',
                'tutar' => $tutar, 'kayit' => $kayit, 'kur' => $kur, 'satir' => $j + 1];
        }
        $fxGirdiler[] = ['s' => $rows, 'kur' => $kayitKur];
    }
    $fxHesap = static fn (array $x): Closure => static fn () => FxDd::hesapla($x['s'], $x['kur']);
    // Calculator::formul ile aynı girdi eşlemesi (geçersiz satırda formül çağrılmaz → null)
    $fxGecerli = static function (array $s, bool $kur): bool {
        return isset(FxDd::TURLER[$s['tur']]) && in_array($s['doviz'], FxDd::DOVIZLER, true) && !is_nan($s['tutar']) && $s['tutar'] > 0 && $s['tutar'] <= 1e12
            && !is_nan($s['kayit']) && $s['kayit'] >= 0 && $s['kayit'] <= 1e13 && (!$kur || $s['kayit'] > 0) && !is_nan($s['kur']) && $s['kur'] > 0 && $s['kur'] <= 1e6;
    };
    $fxGirdi = static function (array $x) use ($fxGecerli): ?array {
        $liste = [];
        foreach ($x['s'] as $s) {
            if (!$fxGecerli($s, $x['kur'])) {
                return null;
            }
            $liste[] = ['tur' => $s['tur'], 'kaynak' => FxDd::TURLER[$s['tur']][2] ? 1.0 : 0.0, 'tutar' => $s['tutar'], 'kayit' => $s['kayit'], 'kur' => $s['kur']];
        }
        return ['satirlar' => $liste, 'kayit_kur' => $x['kur'] ? 1.0 : 0.0];
    };
    $fxFormulGirdi = array_map($fxGirdi, $fxGirdiler);
    // Gerçekçi en kötü girdi: 30 satır (formdaki en çok), hepsinde kayıt doğar, hesap çiftleri dağınık
    $fxEnKotu = [$fxGirdi(['kur' => true, 's' => array_map(static fn (int $j): array => ['tur' => $turler[$j % 5], 'doviz' => 'USD', 'tutar' => 1000.0 + $j,
        'kayit' => 40.0 + ($j % 3), 'kur' => 41.0], range(0, 29))])];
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
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.65), true);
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
