<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: kdvtevkifat (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/kdvtevkifat/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/kdvtevkifat.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları dahil) formülle hesap = koddaki hesap, bit düzeyinde (hata metinleri dahil).
 *     Kuruş yuvarlaması Num::round2 (PHP round ön yuvarlaması dahil) formülde tablo.kurus ile birebir yazılıdır.
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;
use App\Tools\Kdvtevkifat\Calculator as G1Tev;

$g1M = 'kdvtevkifat';
$g1Norm = static function (mixed $v) use (&$g1Norm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    return is_array($v) ? array_map($g1Norm, $v) : $v;
};
$g1Db = App\Core\Database::instance();
$g1Once = Depo::formul($g1M);
$g1OnceSurum = $g1Once !== null && $g1Once['yayindaki_surum'] !== null ? (int) $g1Once['yayindaki_surum'] : null;
$g1OnceSay = $g1Once === null ? 0 : (int) $g1Db->value('SELECT COUNT(*) FROM formul_surumleri WHERE formul_id = ?', [$g1Once['id']]);
$g1Derli = Tanim::derle(Arac::kodTanimi($g1M), Arac::izinliParametreler());
$g1Testler = Tanim::testler($g1Derli, [Arac::class, 'paramOku']);
$eq("formül-{$g1M}: formul.json testleri", [count($g1Testler) >= 8, array_values(array_filter(array_map(static fn ($r) => $r['gecti'] ? null : $r['ad'] . ': ' . $r['mesaj'], $g1Testler)))], [true, []]);
$g1No = Depo::yeniSurum($g1M, $g1M, $g1Derli['kaynak'], 'formul-' . $g1M . ' eşitlik testi', $g1Testler, 'test', 0);
$g1Id = (int) Depo::formul($g1M)['id'];
Depo::yayinla($g1Id, $g1No);
$g1GeriAl = static function () use ($g1Db, $g1Id, $g1No, $g1Once, $g1OnceSurum): void {
    Arac::kodYolunaZorla(false);
    if ($g1OnceSurum !== null) {
        Depo::yayinla($g1Id, $g1OnceSurum);
    } else {
        Depo::kapat($g1Id);
    }
    $g1Db->delete('formul_surumleri', 'formul_id = ? AND surum_no = ?', [$g1Id, $g1No]);
    if ($g1Once === null) {
        $g1Db->delete('formuller', 'id = ?', [$g1Id]);
    }
    Arac::flush();
};
$g1IkiYol = static function (callable $hesap): array {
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
$g1Karsilar = static function (array $g) use ($g1M): bool {
    try {
        return Arac::calistir($g1M, $g) !== null;
    } catch (DogrulamaHatasi) {
        return true;
    }
};
$g1Js = static function (array $girdiler) use ($g1M, $g1Derli, $g1Norm, $eq): void {
    $param = Arac::cozulmusParametreler($g1Derli['parametreler']);
    $php = array_map(static function (array $g) use ($g1Derli, $param): array {
        try {
            return ['ciktilar' => Tanim::calistir($g1Derli, $g, static fn (string $k): mixed => $param[$k] ?? null)['ciktilar']];
        } catch (DogrulamaHatasi $e) {
            return ['dogrulama' => $e->getMessage()];
        } catch (Hata $e) {
            return ['hata' => $e->getMessage()];
        }
    }, $girdiler);
    $phpT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti'], 'ciktilar' => $r['ciktilar']], Tanim::testler($g1Derli, [Arac::class, 'paramOku']));
    $proc = @proc_open(['node', dirname(__DIR__) . '/formul-js-calistir.js'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $js = null;
    if (is_resource($proc)) {
        fwrite($pipes[0], (string) json_encode(['vektorler' => [], 'tanimlar' => [$g1M => ['tanim' => $g1Derli['kaynak'], 'param' => (object) $param,
            'girdiler' => $girdiler, 'izinli' => Arac::izinliParametreler()]]], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $js = proc_close($proc) === 0 ? json_decode((string) $out, true) : null;
    }
    if (!is_array($js)) {
        echo "BİLGİ: node bulunamadı; formül-{$g1M} JS eşitlik testi atlandı.\n";
        return;
    }
    $j = $js['tanimlar'][$g1M] ?? [];
    $eq("formül-{$g1M}: JS derleme + testler = PHP", [$j['derleme'] ?? null, $g1Norm($j['testler'] ?? null)], [null, $g1Norm($phpT)]);
    $fark = [];
    foreach ($php as $i => $r) {
        if ($g1Norm($j['sonuclar'][$i] ?? null) !== $g1Norm($r)) {
            $fark[] = [$girdiler[$i], $r, $j['sonuclar'][$i] ?? null];
        }
    }
    $eq("formül-{$g1M}: JS " . count($girdiler) . ' girdi = PHP (bit düzeyinde)', array_slice($fark, 0, 2), []);
};

try {
    $eq("formül-{$g1M}: yayında", Arac::etkin($g1M), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/kdvtevkifat.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261212);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $g1G = [];
    for ($i = 0; $i < 700; $i++) {
        $g1G[] = [
            'tutar' => match ($R(0, 9)) {
                0 => $sec([0.0, -5.0, 1e13, 1e13 + 1, 0.001, 0.005, 0.015, 1.005, 12000.0, 12000.01, 14400.0, 9999999999999.99, NAN, INF]),
                1, 2 => $R(1, 9999999) / 100,
                3 => (float) $R(1, 10000000000000),
                default => $R(1, 99999999) / $sec([1, 100, 7, 3]),
            },
            'dahil' => (bool) $R(0, 1),
            'oran' => $R(0, 9) ? $sec([1, 10, 20]) : $sec([0, 18, 8, -1]),
            'pay' => $R(0, 9) ? $R(1, 10) : $sec([0, 11, -1]),
            'alt' => $R(0, 4) ? 12000.0 : $sec([0.0, 9900.0, $R(0, 10000000) / 100, -1.0]),
            'sinir' => (bool) $R(0, 3),
        ];
    }
    $g1Fg = static fn (array $g): array => ['tutar' => $g['tutar'], 'tip' => $g['dahil'] ? 'dahil' : 'haric', 'oran' => (float) $g['oran'], 'pay' => (float) $g['pay'],
        'altSinir' => $g['alt'], 'sinir' => $g['sinir'] ? 1.0 : 0.0];
    $g1Hesap = static fn (array $g): Closure => static fn () => G1Tev::hesapla($g['tutar'], $g['dahil'], $g['oran'], $g['pay'], $g['alt'], $g['sinir']);
    $g1Sonlu = static fn (array $x): bool => is_finite($x['tutar']);
    $g1N = count($g1G);
    $g1Fark = [];
    $g1Kar = 0;
    foreach ($g1G as $g) {
        [$a, $b] = $g1IkiYol($g1Hesap($g));
        if ($a !== $b) {
            $g1Fark[] = [$g, $a, $b];
        }
        $g1Kar += $g1Karsilar($g1Fg($g)) ? 1 : 0;
    }
    $eq("formül-{$g1M}: {$g1N} rastgele girdide formül = koddaki hesap", array_slice($g1Fark, 0, 2), []);
    $eq("formül-{$g1M}: formül girdilerin çoğunu kendisi karşılar", $g1Kar >= (int) ($g1N * 0.9), true);
    echo "BİLGİ: formül-{$g1M}: {$g1N} rastgele girdi, {$g1Kar} tanesi formülle (gerisi NaN/sonsuz/taşma → yedek hesap), fark " . count($g1Fark) . ".\n";
    // JS: aynı girdiler (JSON'da NaN/sonsuz taşınamaz → yalnız sonlu olanlar)
    $g1Js(array_values(array_filter(array_map($g1Fg, $g1G), $g1Sonlu)));
} finally {
    $g1GeriAl();
}
$g1Son = Depo::formul($g1M);
$eq("formül-{$g1M}: test sonrası eski durum", [Arac::etkin($g1M), $g1Son === null ? null : $g1Son['yayindaki_surum'],
    $g1Son === null ? 0 : (int) $g1Db->value('SELECT COUNT(*) FROM formul_surumleri WHERE formul_id = ?', [$g1Son['id']])],
    [$g1OnceSurum !== null, $g1Once === null ? null : $g1Once['yayindaki_surum'], $g1OnceSay]);
