<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: issizlik (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * İşsizlik ödeneği: süre basamakları (liste), başvuru gecikmesi, ödeme tarihindeki asgari ücretle üst sınır (işlev + tablo_tam), ödeme planı.
 *  1. app/tools/issizlik/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/issizlik.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni dahil; yalnız −0/0 farkı yok sayılır).
 *  4. Bütçe ölçümü (en kötü girdi ≤ %60) ve node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Issizlik\Calculator as Iss;

$fxM = 'issizlik';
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
        require __DIR__ . '/issizlik.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261204);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $ip = ['oran' => 40.0, 'tavanOrani' => 80.0, 'tablo' => [[600, 180], [900, 240], [1080, 300]], 'kesintisizGun' => 120, 'basvuruGun' => 30,
        'damgaBinde' => 7.59, 'asgari' => ['2026-01' => 33030.0]];
    $pp = Iss::params(); // parametrelerden (temel yıl ±3 yıl asgari ücret)
    $paketG = static function () use ($R, $sec, $ip, $pp): array {
        $p = $R(0, 2) ? $pp : $ip;
        if (!$R(0, 3)) {
            $p['tablo'] = Iss::tablo($sec([[[600, 180], [900, 240]], [[500, 150], [900, 240], [1080, 300], [1080, 320]], [[0, 0], [700, 200]], [[600, 180]]]));
            $p['basvuruGun'] = $sec([30, 0, 45]);
            $p['oran'] = (float) $sec([40, 50, 0]);
            $p['tavanOrani'] = (float) $sec([80, 100]);
            $p['asgari'] = $sec([$p['asgari'], ['2026-11' => 33030.0, '2026-12' => 33030.0, '2027-01' => 40000.0], ['2025-06' => 26005.5, '2024-01' => 20002.5]]);
        }
        return $p;
    };
    $tarihG = static function () use ($R): string {
        $y = $R(0, 15) ? $R(2005, 2032) : $R(1950, 2199);
        $m = $R(1, 12);
        $son = (int) date('t', mktime(0, 0, 0, $m, 1, $y));
        return sprintf('%04d-%02d-%02d', $y, $m, $R(0, 3) ? $R(1, 28) : $son);
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        $f = $tarihG();
        $fxGirdiler[] = [
            'toplam' => match ($R(0, 9)) {
                0 => $sec([0.0, -5.0, NAN, INF, 4e9, 4e9 + 1, 0.04]),
                1, 2 => $R(4, 9999999) / 100,
                default => $R(10000000, 60000000) / 100,
            },
            'prim' => $R(0, 15) ? $R(0, 1080) : $sec([-1, 1081, 599, 600, 900, 1080]),
            'kes' => (bool) $R(0, 5),
            'neden' => $R(0, 20) ? $sec(array_keys(Iss::NEDENLER)) : 'x',
            'fesih' => $f,
            'bas' => match ($R(0, 4)) {
                0 => null,
                1 => (new DateTimeImmutable($f))->modify('-' . $R(1, 5) . ' days')->format('Y-m-d'),
                default => (new DateTimeImmutable($f))->modify('+' . $R(0, 250) . ' days')->format('Y-m-d'),
            },
            'p' => $paketG(),
        ];
    }
    // Gerçekçi en kötü girdi (bütçe): 1080 gün → 10 ödeme, parametrelerden 84 aylık asgari ücret listesi
    $fxGirdiler[] = ['toplam' => 400000.0, 'prim' => 1080, 'kes' => true, 'neden' => 'isveren', 'fesih' => '2026-12-31', 'bas' => null, 'p' => $pp];
    $fxHesap = static fn (array $x): Closure => static fn () => Iss::hesapla($x['toplam'], $x['prim'], $x['kes'], $x['neden'], $d($x['fesih']), $x['bas'] === null ? null : $d($x['bas']), $x['p']);
    // Calculator::formul ile aynı girdi eşlemesi
    $fxFormulGirdi = array_map(static function (array $x): array {
        $map = $x['p']['asgari'];
        ksort($map);
        $asg = [];
        foreach ($map as $ym => $t) {
            $asg[] = ['donem' => (float) ((int) substr($ym, 0, 4) * 100 + (int) substr($ym, 5, 2)), 'tutar' => (float) $t];
        }
        return ['toplam_kazanc' => $x['toplam'], 'prim_gun' => (float) $x['prim'], 'kesintisiz' => $x['kes'] ? 1.0 : 0.0, 'neden' => $x['neden'],
            'fesih' => $x['fesih'], 'basvuru' => $x['bas'] ?? $x['fesih'], 'oran' => (float) $x['p']['oran'], 'tavan_orani' => (float) $x['p']['tavanOrani'],
            'basvuru_gun' => (float) (int) $x['p']['basvuruGun'], 'damga_binde' => (float) $x['p']['damgaBinde'],
            'sure_tablosu' => array_map(static fn (array $r): array => ['esik' => (float) $r[0], 'gun' => (float) $r[1]], $x['p']['tablo']), 'asgari' => $asg];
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
