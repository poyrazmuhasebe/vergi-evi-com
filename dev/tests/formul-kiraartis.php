<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: kiraartis (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Kira artışı (TBK md. 344): yasal sınır / kararlaştırılan oran, yenileme günü (ay sonu kırpma), tam kira yılı (ay_farkı), 29 Şubat.
 *  1. app/tools/kiraartis/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/kiraartis.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni dahil; yalnız −0/0 farkı yok sayılır).
 *  4. Bütçe ölçümü (en kötü girdi ≤ %60) ve node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Kiraartis\Calculator as Ka;

$fxM = 'kiraartis';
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
        require __DIR__ . '/kiraartis.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261202);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $tarihG = static function () use ($R, $sec): string {
        $y = $R(0, 40) ? $R(1995, 2030) : $sec([1850, 2250]);
        $m = $R(1, 12);
        $son = (int) date('t', mktime(0, 0, 0, $m, 1, $y % 4 === 0 ? 2004 : 2003));
        $gun = $R(0, 3) ? $R(1, 28) : $sec([29, 30, 31, $son]);
        return $R(0, 30) ? sprintf('%04d-%02d-%02d', $y, $m, min($gun, $son)) : $sec(['2021-02-30', '2023-02-29', '2024-13-01', 'abc']);
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        $ym = $R(0, 40) ? sprintf('%04d-%02d', $R(2020, 2032), $R(1, 12)) : $sec(['1850-05', '2250-01', '2200-12', '1900-01']);
        $fxGirdiler[] = [
            'kira' => match ($R(0, 9)) {
                0 => $sec([0.0, -5.0, NAN, INF, 1e11, 1e11 + 1, 0.01, 1e15]),
                1, 2 => $R(1, 999999) / 100,
                default => $R(100000, 20000000) / 100,
            },
            'ym' => $ym,
            'yasal' => $R(0, 10) ? $R(0, 7000) / 100 : $sec([0.0, 1000.0, 58.51]),
            'karar' => $R(0, 1) ? null : ($R(0, 12) ? $sec([$R(0, 10000) / 100, $R(0, 100000) / 100, -1.0, 1000.0, 1000.01, 31.23]) : $sec([NAN, INF])),
            'bas' => $R(0, 1) ? null : ($R(0, 2) ? substr($ym, 0, 4) - $R(0, 8) . substr($ym, 4) . '-' . sprintf('%02d', $R(1, 31)) : $tarihG()),
        ];
    }
    foreach ($fxGirdiler as &$x) {
        if ($x['bas'] !== null && !preg_match('/^\d{4}-(0[1-9]|1[0-2])-\d{2}$/', $x['bas'])) {
            $x['bas'] = '2021-02-30'; // takvimde olmayan gün: formüle verilmez, kod hesaplar (form zaten reddeder)
        }
    }
    unset($x);
    $fxHesap = static fn (array $x): Closure => static fn () => Ka::calc($x['kira'], $x['ym'], $x['yasal'], $x['karar'], $x['bas']);
    // Calculator::formul ile aynı girdi eşlemesi (biçimi bozuk ay/tarih formüle hiç verilmez)
    $fxFormulGirdi = [];
    foreach ($fxGirdiler as $x) {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $x['ym']) || ($x['bas'] !== null && !Ka::validDate($x['bas']))) {
            continue;
        }
        $fxFormulGirdi[] = ['kira' => $x['kira'], 'yil' => (float) substr($x['ym'], 0, 4), 'ay' => (float) substr($x['ym'], 5, 2), 'yasal' => $x['yasal'],
            'karar_var' => $x['karar'] === null ? 0.0 : 1.0, 'karar' => $x['karar'] ?? 0.0, 'baslangic_var' => $x['bas'] === null ? 0.0 : 1.0, 'baslangic' => $x['bas'] ?? '2000-01-01'];
    }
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
    $eq("formül-{$fxM}: formül, kendisine verilen girdilerin çoğunu karşılar", $fxKar >= (int) (count($fxFormulGirdi) * 0.85), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    $fxButce($fxFormulGirdi);
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
