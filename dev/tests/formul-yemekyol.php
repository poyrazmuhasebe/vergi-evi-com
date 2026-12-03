<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: yemekyol — Yemek ve yol istisnası (App\Tools\Yemekyol\Calculator). dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz.
 *  1. app/tools/yemekyol/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/yemekyol.php) formül yayındayken aynen geçer.
 *  3. Calculator::hesapla (700 rastgele) + Calculator::form (28 metin girdisi): gün, ödeme şekilleri, tutar sınır komşulukları, anahtarlar, parametre çeşitlemeleri:
 *     formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni dahil; yalnız −0/0 eşit sayılır).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

$fxM = 'yemekyol';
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
        require __DIR__ . '/yemekyol.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261213);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $Yy = App\Tools\Yemekyol\Calculator::class;
    $temel = $Yy::VARSAYILAN;
    $pG = static fn (): array => match ($R(0, 4)) {
        0 => ['yemek' => $R(10000, 50000) / 100, 'kdv' => $sec([0.0, 1.0, 10.0, 20.0, 8.5]), 'sgkYemek' => $R(10000, 50000) / 100,
            'sgkYemekEski' => $R(10000, 30000) / 100, 'yol' => $R(5000, 30000) / 100, 'damga' => $sec([7.59, 6.0, 9.48, 0.0])] + $temel,
        default => $temel,
    };
    $tutarG = static fn (): float => match ($R(0, 9)) {
        0 => $sec([0.0, -5.0, NAN, INF, -INF, 1e7, 1e7 + 0.01, 0.01, 0.005, 0.009, 9999999.99, 1e13]),
        1 => $sec([300.0, 330.0, 158.0, 300.01, 329.99, 330.01, 157.99, 158.01, 299.995, 330.005]),
        2, 3 => $R(1, 100000) / 100,
        4 => (float) $R(1, 2000),
        default => $R(1, 99999999) / $sec([100, 1000, 7, 3]),
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        $p = $pG();
        $gun = $R(0, 9) ? $R(1, 31) : $sec([0, -1, 32, 1, 31]);
        $yt = $R(0, 15) ? $sec(['yok', 'isyeri', 'kart', 'nakit']) : $sec(['kupon', '']);
        $ot = $R(0, 15) ? $sec(['yok', 'servis', 'kart', 'nakit']) : $sec(['taksi', '']);
        $ye = $R(0, 6) ? $tutarG() : 0.0;
        $yo = $R(0, 6) ? $tutarG() : 0.0;
        $eski = (bool) $R(0, 1);
        $ysgk = (bool) $R(0, 1);
        $kdv = (bool) $R(0, 2);
        $fxGirdiler[] = [static fn () => $Yy::hesapla($gun, $yt, $ye, $ot, $yo, $eski, $p, $ysgk, $kdv),
            $Yy::formulGirdisi($gun, $yt, $ye, $ot, $yo, $eski, $p, $ysgk, $kdv), [$gun, $yt, $ye, $ot, $yo, $eski, $ysgk, $kdv, $p]];
    }
    // Form yolu (metin girdileri): ayrıştırma hataları koddan, gerisi formülden
    foreach (['400', '', '4x0', '300,01', '0', '-1', '10.000.000,01'] as $ys) {
        foreach (['200', '', 'a', '158'] as $os) {
            $q = ['gun' => $sec(['22', '2.5', '0', '31', '']), 'yemekTur' => $sec(['kart', 'nakit', 'isyeri', 'yok']), 'yemek' => $ys,
                'yolTur' => $sec(['kart', 'nakit', 'servis', 'yok']), 'yol' => $os, 'yolSgk' => $sec(['', '1']), 'kartKdv' => $sec(['dahil', 'haric'])];
            $fxGirdiler[] = [static fn () => $Yy::form($q, $temel), $Yy::formulGirdisi(22, 'yok', 0.0, 'yok', 0.0, false, $temel), $q];
        }
    }
    $fxKos($fxGirdiler);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
