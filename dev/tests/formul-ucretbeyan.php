<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: ucretbeyan — Ücret geliri beyan kontrolü (App\Tools\Ucretbeyan\Calculator::hesapla; liste girdisi).
 *  1. app/tools/ucretbeyan/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/ucretbeyan.php) formül yayındayken aynen geçer (yürürlükteki tarifeyle çağrılar formülle çalışır).
 *  3. 650 rastgele girdi (1–10 işveren, boş satırlar, eşit matrahlar, 2./4. dilim sınırları, birinci işveren seçimi — geçersiz dahil),
 *     yürürlükteki ücret tarifesiyle: Calculator::sorgu ve ::hesapla formülle = koddaki hesap, serialize düzeyinde (hata metni dahil).
 *  4. Bütçe ölçümü (en kötü girdi: 10 işveren) ve node varsa JS = PHP.
 */

$fxM = 'ucretbeyan';
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;

// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    if (is_float($v) && $v == 0.0) {
        return 0.0; // yalnız işaretli sıfır (−0 → 0) eşitlenir
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
};
// Bit düzeyinde karşılaştırma anahtarı: serialize (tür ve tam ondalık gösterim dahil); yalnız −0/0 eşit sayılır
$fxBit = static function (mixed $v) use (&$fxBit): mixed {
    if (is_float($v) && $v == 0.0) {
        return 0.0;
    }
    return is_array($v) ? array_map($fxBit, $v) : $v;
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
// İki yol: yayındaki formül ve koddaki (yedek) hesap; serialize düzeyinde, hata metni (ve formül doğrulamasının alanı değil, yalnız metni) dahil
$fxIkiYol = static function (callable $hesap) use ($fxBit): array {
    $sonuc = static function () use ($hesap, $fxBit): string {
        try {
            return serialize($fxBit($hesap()));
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
// JS (node) eşitliği: aynı formül girdilerinde Formul.calistir = Tanim::calistir (plan/kayıt JSON biçiminde, bit düzeyinde) + testler
$fxJson = static fn (mixed $v): mixed => json_decode((string) json_encode($v, JSON_PRESERVE_ZERO_FRACTION), true);
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $fxJson, $eq): void {
    $girdiler = array_values(array_filter($girdiler, static fn (array $g): bool => json_encode($g) !== false));
    $param = Arac::cozulmusParametreler($fxDerli['parametreler']);
    $php = array_map(static function (array $g) use ($fxDerli, $param, $fxJson): array {
        try {
            return ['ciktilar' => $fxJson(Tanim::calistir($fxDerli, $g, static fn (string $k): mixed => $param[$k] ?? null)['ciktilar'])];
        } catch (App\Core\Formul\DogrulamaHatasi $e) {
            return ['dogrulama' => $e->getMessage()];
        } catch (App\Core\Formul\Hata $e) {
            return ['hata' => $e->getMessage()];
        }
    }, $girdiler);
    $phpT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti'], 'ciktilar' => $fxJson($r['ciktilar'])], Tanim::testler($fxDerli, [Arac::class, 'paramOku']));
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
    echo "BİLGİ: formül-{$fxM}: JS = PHP " . count($girdiler) . ' girdi, fark ' . count($fark) . ".\n";
};

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/ucretbeyan.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261217);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $t = App\Core\Tax::tariff('ucret');
    $s2 = (float) $t[1][0];
    $s4 = (float) $t[3][0];
    $mG = static fn (): float => match ($R(0, 9)) {
        0 => $sec([$s2, $s2 + 0.01, $s4, $s4 + 0.01, $s4 / 2, 0.01, 1e12]),
        1, 2 => $R(1, 5000000) / 100,
        3 => (float) $R(1, 8000000),
        default => $R(10000000, 200000000) / 100,
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 650; $i++) {
        $n = $R(1, 10);
        $liste = [];
        $esit = $R(0, 6) === 0 ? $mG() : null;
        for ($k = 1; $k <= $n; $k++) {
            if ($R(0, 7) === 0 && $n > 1) {
                continue; // boş satır (form numarası atlanır)
            }
            $m = $esit ?? $mG();
            $liste[] = ['no' => $k, 'matrah' => $m, 'vergi' => $R(0, 2) ? round($m * $R(0, 40) / 100, 2) : 0.0];
        }
        if ($liste === []) {
            $liste[] = ['no' => 1, 'matrah' => $mG(), 'vergi' => 0.0];
        }
        $fxGirdiler[] = ['liste' => $liste, 'birinci' => $R(0, 2) ? null : $R(0, 11)];
    }
    $fxHesap = static fn (array $x): Closure => static fn (): array => App\Tools\Ucretbeyan\Calculator::hesapla($x['liste'], $x['birinci']);
    $fxGirdi = static fn (array $x): array => ['isverenler' => array_map(static fn (array $r): array => ['no' => (float) $r['no'], 'matrah' => (float) $r['matrah'],
        'vergi' => (float) $r['vergi']], $x['liste']), 'birinci' => (float) ($x['birinci'] ?? 0), 'birinci_secili' => $x['birinci'] === null ? 0.0 : 1.0];
    $fxFormulGirdi = array_map($fxGirdi, $fxGirdiler);
    $fxEnKotu = [$fxGirdi(['liste' => array_map(static fn (int $k): array => ['no' => $k, 'matrah' => 1e12 - $k, 'vergi' => 1e11], range(1, 10)), 'birinci' => 10])];
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    foreach ($fxGirdiler as $i => $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if ($a !== $b) {
            $fxFark[] = [$g, substr($a, 0, 300), substr($b, 0, 300)];
        }
        $fxKar += $fxKarsilar($fxFormulGirdi[$i]) ? 1 : 0;
    }
    // Sorgu yolu (JS kapalı POST): metin ayrıştırma + doğrulama kodda, hesap formülle
    $fxSorguFark = [];
    foreach ([['matrah' => ['900.000', '250.000', '160.000'], 'vergi' => ['205.500', '40.500', '24.000'], 'birinci' => ''],
        ['matrah' => ['100.000', '', '50.000'], 'vergi' => [], 'birinci' => '2'], ['matrah' => ['300.000', '500.000'], 'vergi' => ['40.000', '110.000'], 'birinci' => '1'],
        ['matrah' => ['abc'], 'vergi' => []], ['matrah' => ['1.000.000'], 'vergi' => [''], 'birinci' => 'x']] as $q) {
        [$a, $b] = $fxIkiYol(static fn (): array => App\Tools\Ucretbeyan\Calculator::sorgu($q));
        if ($a !== $b) {
            $fxSorguFark[] = $q;
        }
    }
    $eq("formül-{$fxM}: sorgu yolu formül = kod", $fxSorguFark, []);
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.9), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    [$fxIslem, $fxSure] = $fxButce(array_merge(array_slice($fxFormulGirdi, 0, 150), $fxEnKotu));
    $eq("formül-{$fxM}: bütçe (en kötü girdi ≤ %60 × 500 000 işlem)", $fxIslem <= 300000, true);
    echo "BİLGİ: formül-{$fxM}: bütçe en çok {$fxIslem} işlem (%" . round($fxIslem / 5000, 1) . '), en uzun ' . round($fxSure * 1000, 1) . " ms.\n";
    $fxJs(array_merge($fxFormulGirdi, $fxEnKotu));
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
