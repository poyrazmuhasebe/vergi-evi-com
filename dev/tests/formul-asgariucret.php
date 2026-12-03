<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: asgariucret — Asgari ücret dökümü (App\Tools\Asgariucret\Asgari). dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz.
 *  1. app/tools/asgariucret/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/asgariucret.php) formül yayındayken aynen geçer.
 *  3. Asgari::dokum (650 rastgele girdi: teşvik puanı sınırları, asgari ücret / tavan / oran / damga çeşitlemeleri; 12 aylık tablo dahil):
 *     formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni dahil; yalnız −0/0 eşit sayılır).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

$fxM = 'asgariucret';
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
        require __DIR__ . '/asgariucret.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261214);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $temel = ['asgari' => 33030.0, 'sgkIsci' => 14.0, 'issizlikIsci' => 1.0, 'sgkIsveren' => 21.75, 'tesvikPuani' => 5.0, 'issizlikIsveren' => 2.0,
        'tavan' => 297270.0, 'damgaBinde' => 7.59, 'yil' => '2026'];
    $pG = static function () use ($R, $sec, $temel): array {
        if ($R(0, 2) === 0) {
            return $temel;
        }
        $a = $R(0, 3) ? $R(1000000, 30000000) / 100.0 : $sec([190000 / 0.85, 400000.0, 1e6, 5e6, 0.01, 1.0]);
        return ['asgari' => $a, 'tavan' => $R(0, 4) ? $a * $sec([7.5, 9.0]) : $sec([$a * 0.5, 0.0, 1e12]),
            'sgkIsci' => $sec([14.0, 14.0, 15.5, 0.0, 9.0]), 'issizlikIsci' => $sec([1.0, 1.0, 0.0, 2.5]), 'sgkIsveren' => $sec([20.75, 21.75, 22.5, 15.5, 0.0]),
            'issizlikIsveren' => $sec([2.0, 2.0, 3.0, 0.0]), 'damgaBinde' => $sec([7.59, 7.59, 9.48, 0.0, 6.0])] + $temel;
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 650; $i++) {
        $p = $pG();
        $puan = match ($R(0, 6)) {
            0 => $sec([-0.01, 0.0, $p['sgkIsveren'], $p['sgkIsveren'] + 0.01, NAN, INF, -INF, 25.0, -1.0]),
            1 => (float) $sec([2, 5, 0]),
            default => $R(0, (int) ($p['sgkIsveren'] * 100)) / 100,
        };
        $fxGirdiler[] = [static fn () => App\Tools\Asgariucret\Asgari::dokum($p, $puan), App\Tools\Asgariucret\Asgari::formulGirdisi($p, $puan), [$puan, $p]];
    }
    $fxKos($fxGirdiler);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
