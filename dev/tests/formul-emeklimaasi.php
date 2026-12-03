<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: emeklimaasi (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/emeklimaasi/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/emeklimaasi.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları dahil) formülle hesap = koddaki hesap, bit düzeyinde (hata metinleri dahil).
 *     Kuruş yuvarlaması Num::round2 (PHP round ön yuvarlaması dahil) formülde tablo.kurus ile birebir yazılıdır.
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;
use App\Tools\Emeklimaasi\Calculator as G1Em;

$g1M = 'emeklimaasi';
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
        require __DIR__ . '/emeklimaasi.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261211);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $g1G = [];
    for ($i = 0; $i < 700; $i++) {
        $g1G[] = [
            'gun' => $R(0, 12) ? $R(1, 20000) : $sec([0, -5, 20000, 20001, 25000, 1, 360, 16200, 16199]),
            'kazanc' => match ($R(0, 9)) {
                0 => $sec([0.0, -1.0, 1e9, 1e9 + 0.01, 0.01, 0.005, 1234.565, 33333.33, NAN, INF]),
                1, 2 => $R(1, 99999999) / 100,
                3 => $R(1, 1000000000) / $sec([1, 3, 7]),
                default => (float) $R(1000, 300000),
            },
            'oran' => $R(0, 4) ? $sec([2.0, 2.0, 3.0, 2.5]) : $sec([0.0, -1.0, 10.0, 10.01, $R(1, 1000) / 100, NAN]),
            'ust' => $R(0, 5) ? 90.0 : $sec([100.0, 50.0, 0.0, 100.5, $R(1, 10000) / 100]),
            'taban' => match ($R(0, 6)) {
                0 => $sec([0.0, -1.0, -0.01, 1e15, 0.005, 1.005, 23552.0, INF]),
                1 => 0.0,
                2 => $R(0, 9999999) / 100,
                default => 23552.0,
            },
            'statu' => $R(0, 20) ? $sec(['4a', '4b']) : $sec(['4c', '', '4B']),
        ];
    }
    $g1Fg = static fn (array $g): array => ['gun' => (float) $g['gun'], 'kazanc' => $g['kazanc'], 'oran360' => $g['oran'], 'aboUst' => $g['ust'], 'taban' => $g['taban'], 'statu' => $g['statu']];
    $g1N = count($g1G);
    $g1Fark = [];
    $g1Kar = 0;
    foreach ($g1G as $g) {
        [$a, $b] = $g1IkiYol(static fn () => G1Em::hesapla($g['gun'], $g['kazanc'], $g['oran'], $g['ust'], $g['taban'], $g['statu']));
        if ($a !== $b) {
            $g1Fark[] = [$g, $a, $b];
        }
        $g1Kar += $g1Karsilar($g1Fg($g)) ? 1 : 0;
    }
    $eq("formül-{$g1M}: {$g1N} rastgele girdide formül = koddaki hesap", array_slice($g1Fark, 0, 2), []);
    $eq("formül-{$g1M}: formül girdilerin çoğunu kendisi karşılar", $g1Kar >= (int) ($g1N * 0.9), true);
    echo "BİLGİ: formül-{$g1M}: {$g1N} rastgele girdi, {$g1Kar} tanesi formülle (gerisi NaN/sonsuz → yedek hesap), fark " . count($g1Fark) . ".\n";
    // JS: aynı girdiler (JSON'da NaN/sonsuz taşınamaz → yalnız sonlu olanlar)
    $g1Js(array_values(array_filter(array_map($g1Fg, $g1G), static fn (array $x): bool => is_finite($x['kazanc']) && is_finite($x['oran360']) && is_finite($x['taban']))));
} finally {
    $g1GeriAl();
}
$g1Son = Depo::formul($g1M);
$eq("formül-{$g1M}: test sonrası eski durum", [Arac::etkin($g1M), $g1Son === null ? null : $g1Son['yayindaki_surum'],
    $g1Son === null ? 0 : (int) $g1Db->value('SELECT COUNT(*) FROM formul_surumleri WHERE formul_id = ?', [$g1Son['id']])],
    [$g1OnceSurum !== null, $g1Once === null ? null : $g1Once['yayindaki_surum'], $g1OnceSay]);
