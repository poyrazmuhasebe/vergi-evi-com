<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: sgkprimi — SGK primi (App\Tools\Sgkprimi\Prim). dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz.
 *  1. app/tools/sgkprimi/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/sgkprimi.php) formül yayındayken aynen geçer.
 *  3. Prim::hesapla (700 rastgele + 54 form girdisi: brüt, gün, işyeri, parametre çeşitlemeleri, taban/tavan sınırları):
 *     formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni dahil; yalnız −0/0 eşit sayılır).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

$fxM = 'sgkprimi';
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;

// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
};
// Bit düzeyinde karşılaştırma: serialize (tür ve tam ondalık gösterim dahil); yalnız işaretli sıfır (−0 → 0) eşitlenir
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
    echo "BİLGİ: formül-{$fxM}: JS = PHP, " . count($girdiler) . ' girdi, fark ' . count($fark) . ".\n";
};
// Rastgele girdi koşucusu: $fxGirdiler [[hesap closure, formül girdisi], …]
$fxKos = static function (array $fxGirdiler) use ($fxM, $fxIkiYol, $fxKarsilar, $fxJs, $eq): void {
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    $fxHata = 0;
    foreach ($fxGirdiler as [$hesap, $fg, $etiket]) {
        [$a, $b] = $fxIkiYol($hesap);
        if ($a !== $b) {
            $fxFark[] = [$etiket, $a, $b];
        }
        $fxHata += str_starts_with($a, 'HATA: ') ? 1 : 0;
        $fxKar += $fxKarsilar($fg) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap (bit düzeyinde, hata metni dahil)", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin tamamını kendisi karşılar", $fxKar, $fxN);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi ({$fxHata} doğrulama hatası), {$fxKar} tanesi formülle, fark " . count($fxFark) . ".\n";
    $fxJs(array_column($fxGirdiler, 1));
};
try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/sgkprimi.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261211);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $taban = static fn (array $p, int $gun): float => $p['asgari'] / 30 * $gun;
    $temel = ['asgari' => 33030.0, 'katsayi' => 9.0, 'sgkIsci' => 14.0, 'issizlikIsci' => 1.0, 'sgkIsveren' => 21.75, 'issizlikIsveren' => 2.0,
        'myoIsci' => 9.0, 'myoIsveren' => 12.0, 'gssIsveren' => 7.5, 'puanImalat' => 5.0, 'puanDiger' => 2.0, 'yil' => '2026'];
    $pG = static fn (): array => match ($R(0, 5)) {
        0 => ['asgari' => $R(1000000, 9000000) / 100.0, 'katsayi' => $sec([7.5, 9.0, 6.5, 1.0])] + $temel,
        1 => ['sgkIsveren' => $sec([20.75, 21.75, 22.5]), 'gssIsveren' => $sec([7.5, 8.0]), 'puanImalat' => $sec([5.0, 6.0, 25.0]), 'puanDiger' => $sec([2.0, 0.0, 4.0])] + $temel,
        2 => $sec([['myoIsci' => 20.0] + $temel, ['asgari' => 0.0] + $temel, ['katsayi' => 0.5] + $temel, ['gssIsveren' => 12.0] + $temel,
            ['puanDiger' => -1.0] + $temel, ['puanImalat' => 22.0] + $temel, ['myoIsveren' => 2.25, 'gssIsveren' => 7.5] + $temel]),
        default => $temel,
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        $p = $pG();
        $gun = $R(0, 9) ? $R(1, 30) : $sec([0, -1, 31, 99, 1, 30]);
        $brut = match ($R(0, 9)) {
            0 => $sec([0.0, -5.0, NAN, INF, -INF, 1e9, 1e9 + 0.01, 2e9, 0.01, 0.005, 999999999.99]),
            1 => round($taban($p, max(1, $gun)), 2) + $sec([-0.01, 0.0, 0.01, 0.004, -0.005]),
            2 => round($taban($p, max(1, $gun)) * $p['katsayi'], 2) + $sec([-0.01, 0.0, 0.01, 0.005]),
            3, 4 => $R(1, 99999999) / 100,
            5 => (float) $R(1, 1000000),
            default => $R(1, 99999999) / $sec([1, 100, 7, 3]),
        };
        $isyeri = $R(0, 15) ? $sec(['imalat', 'diger', 'yok']) : $sec(['kamu', '', 'Diger']);
        $fxGirdiler[] = [static fn () => App\Tools\Sgkprimi\Prim::hesapla($brut, $gun, $isyeri, $p), App\Tools\Sgkprimi\Prim::formulGirdisi($brut, $gun, $isyeri, $p),
            [$brut, $gun, $isyeri, $p]];
    }
    // Form yolu (metin girdileri): ayrıştırma hataları koddan, gerisi formülden
    foreach (['50.000,00', '33.030', '', 'abc', '0', '-1', '1.000.000.000,01', '297.270,00', '12,5'] as $bs) {
        foreach (['30', '15', '0', '31', 'x', ''] as $gs) {
            $q = ['brut' => $bs, 'gun' => $gs, 'isyeri' => $sec(['imalat', 'diger', 'yok', 'x'])];
            $fxGirdiler[] = [static fn () => App\Tools\Sgkprimi\Prim::formdan($q, $temel), App\Tools\Sgkprimi\Prim::formulGirdisi(1.0, 30, 'diger', $temel), $q];
        }
    }
    $fxKos($fxGirdiler);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
