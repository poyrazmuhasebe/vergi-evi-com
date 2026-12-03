<?php
declare(strict_types=1);

/**
 * Formül geçişi — karmarji (Kâr Marjı). dev/test-araclar.php yükler ($eq, $near, $err).
 *  1. formul.json derlenir ve test vakaları geçer.
 *  2. Formül test veritabanında yayına alınır ("Koddan içe aktar" + yayına al ile aynı Depo işlevleri);
 *     dev/tests/karmarji.php beklentilerinin tamamı formül açıkken yeniden koşar.
 *  3. 600 rastgele (kenar durumları dahil) girdide formülle hesap = koddaki hesap (bit düzeyinde, hata metinleri dahil).
 *  4. node varsa: aynı girdilerde JS yorumlayıcı = PHP yorumlayıcı (bit düzeyinde).
 *  5. Sonunda yayın durumu eski hâline döndürülür (eklenen sürüm silinir).
 */

use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;
use App\Tools\Karmarji\Calculator as KmF;

$kmRoot = dirname(__DIR__, 2);
$kmModul = 'karmarji';
$kmIz = Arac::izinliParametreler();

// --- 1. Koddaki tanım
$kmD = Tanim::derle(Arac::kodTanimi($kmModul) ?? [], $kmIz);
$kmTr = Tanim::testler($kmD, [Arac::class, 'paramOku']);
$eq('formül karmarji: tanım testleri', [count($kmTr) >= 10, array_values(array_filter(array_map(static fn ($r) => $r['gecti'] ? null : $r['ad'] . ': ' . $r['mesaj'], $kmTr)))], [true, []]);

// --- 2. Yayına al (eski durumu kaydet)
$kmDb = Database::instance();
$kmOnce = Depo::formul($kmModul);
$kmOnceYayin = $kmOnce ? Depo::yayindakiSurum((int) $kmOnce['id']) : null;
$kmNo = Depo::yeniSurum($kmModul, 'Kâr Marjı Hesaplama', $kmD['kaynak'], 'Test: koddan içe aktarıldı.', $kmTr, 'test', 0);
$kmId = (int) Depo::formul($kmModul)['id'];
Depo::yayinla($kmId, $kmNo);
$eq('formül karmarji: yayında', [Arac::etkin($kmModul), Arac::yayindakiler()[$kmModul]['surum'] ?? null], [true, $kmNo]);
$eq('formül karmarji: istemci bloğu', [str_starts_with(Arac::istemciBlogu($kmModul), '<script type="application/json" id="formul-tanim">'),
    str_contains(Arac::istemciBlogu($kmModul), '"kdv_genel":')], [true, true]);

try {
    // Mevcut araç testleri formül açıkken (aynı $eq ile; geçmezse hata sayılır)
    (static function () use ($eq, $near, $err): void {
        require __DIR__ . '/karmarji.php';
    })();

    // --- 3. Rastgele girdiler: formül = kod (bit düzeyinde)
    $kmBit = static function (mixed $v) use (&$kmBit): mixed {
        if (is_float($v)) {
            return 'f:' . bin2hex(pack('E', $v));
        }
        return is_array($v) ? array_map($kmBit, $v) : $v;
    };
    $kmIki = static function (array $g) use ($kmBit): array {
        $s = static function () use ($g): mixed {
            try {
                return KmF::hesap($g[0], $g[1], $g[2], $g[3], $g[4], $g[5]);
            } catch (InvalidArgumentException $e) {
                return 'HATA: ' . $e->getMessage();
            }
        };
        Arac::kodYolunaZorla(true);
        $a = $s();
        Arac::kodYolunaZorla(false);
        $b = $s();
        return [$kmBit($a), $kmBit($b), $a, $b];
    };
    mt_srand(20261204);
    $kmR = static fn (int $a, int $b): int => mt_rand($a, $b);
    $kmTutar = static function () use ($kmR): ?float {
        return match ($kmR(0, 40)) {
            0 => null, 1 => NAN, 2 => [INF, -INF][$kmR(0, 1)], 3 => 0.0, 4 => -$kmR(1, 99999) / 100, 5 => [1e13, 1e13 + 0.01, 9.99e12, 1e19, 0.01][$kmR(0, 4)],
            default => $kmR(1, 99999999) / [1, 100, 7, 3][$kmR(0, 3)] * [1, 1, 1000, 100000][$kmR(0, 3)],
        };
    };
    $kmYuzde = static function () use ($kmR): ?float {
        return match ($kmR(0, 40)) {
            0 => null, 1 => NAN, 2 => [INF, -INF][$kmR(0, 1)], 3 => 0.0, 4 => -$kmR(1, 500) / 10,
            5 => [99.99, 99.9999999, 100.0, 100000.0, 100000.01, 1e19, -1e19, 50.0, 1e-9][$kmR(0, 8)],
            default => $kmR(0, 99999) / [100, 1000, 10, 3][$kmR(0, 3)],
        };
    };
    $kmGirdi = [];
    for ($i = 0; $i < 600; $i++) {
        $kmGirdi[] = [
            $kmR(0, 15) ? KmF::MODLAR[$kmR(0, 3)] : ['', 'x', 'Fiyat'][$kmR(0, 2)],
            $kmTutar(), $kmTutar(), $kmYuzde(), (bool) $kmR(0, 1),
            $kmR(0, 9) ? [0, 1, 10, 20, null, null][$kmR(0, 5)] : [18, -1, 100, 8][$kmR(0, 3)],
        ];
    }
    // Kenar durumları (sabit)
    foreach ([
        ['fiyat', 800.0, 1000.0, null, false, 20], ['marj', 800.0, null, 99.9999999999999, true, 10], ['markup', 1e13, null, 100000.0, true, 1],
        ['maliyet', null, 1e13, 0.0, true, 0], ['fiyat', 1e13, 0.01, null, false, null], ['marj', 1e13, null, 99.99999, false, 20],
        ['maliyet', 5.0, 1000.0, 100.0, false, 20], ['markup', 1.0, null, -0.0, false, 20], ['fiyat', 1.0, 1.0, null, true, 18], ['x', null, null, null, false, 18],
    ] as $g) {
        $kmGirdi[] = $g;
    }
    $kmFark = [];
    $kmHata = 0;
    foreach ($kmGirdi as $g) {
        [$a, $b, $ham] = $kmIki($g);
        if ($a !== $b) {
            $kmFark[] = [$g, $a, $b];
        }
        $kmHata += is_string($ham) ? 1 : 0;
    }
    $eq('formül karmarji: ' . count($kmGirdi) . ' rastgele/kenar girdide formül = kod (bit düzeyinde)', array_slice($kmFark, 0, 2), []);
    echo 'BİLGİ: karmarji ' . count($kmGirdi) . ' girdi: ' . (count($kmGirdi) - $kmHata) . ' sonuç, ' . $kmHata . " hata.\n";
    $eq('formül karmarji: rastgele girdilerde hem sonuç hem hata var', [$kmHata > 100, count($kmGirdi) - $kmHata > 150], [true, true]);

    // --- 4. JS eşitliği: Calculator'ın formüle verdiği girdilerle (aynı eşleme) yorumlayıcı çıktıları
    $kmTt = static fn (?float $n): float => $n !== null && is_finite($n) && abs($n) <= 1e18 ? $n : 0.0;
    $kmFG = [];
    foreach ($kmGirdi as $g) {
        $o = $g[5] ?? KmF::genelOran();
        if (!in_array($o, KmF::kdvOranlari(), true)) {
            continue; // Calculator bu girdide formülü çağırmaz (koddaki hesap)
        }
        $kmFG[] = ['mod' => $g[0], 'maliyet' => $kmTt($g[1]), 'satis' => $kmTt($g[2]),
            'yuzde' => $g[3] === null || !is_finite($g[3]) || $g[3] < -1e18 ? -1.0 : min($g[3], 1e18), 'kdv' => $g[4] ? 'dahil' : 'haric', 'oran' => (float) $o];
    }
    $kmParam = Arac::cozulmusParametreler($kmD['parametreler']);
    $kmPhp = array_map(static function (array $g) use ($kmD, $kmParam): array {
        try {
            return ['ciktilar' => Tanim::calistir($kmD, $g, static fn (string $k): mixed => $kmParam[$k] ?? null)['ciktilar']];
        } catch (DogrulamaHatasi $e) {
            return ['dogrulama' => $e->getMessage()];
        } catch (Hata $e) {
            return ['hata' => $e->getMessage()];
        }
    }, $kmFG);
    $kmSay = array_count_values(array_map(static fn (array $r): string => (string) array_key_first($r), $kmPhp));
    echo 'BİLGİ: karmarji formül yolu ' . count($kmFG) . ' girdi: ' . json_encode($kmSay) . " (hata = formül kusuru → koddaki hesap).\n";
    $kmJs = null;
    $kmProc = @proc_open(['node', $kmRoot . '/dev/formul-js-calistir.js'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $kmPipes);
    if (is_resource($kmProc)) {
        fwrite($kmPipes[0], (string) json_encode(['vektorler' => [], 'tanimlar' => [$kmModul => ['tanim' => $kmD['kaynak'], 'param' => (object) $kmParam,
            'girdiler' => $kmFG, 'izinli' => $kmIz]]], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
        fclose($kmPipes[0]);
        $kmOut = stream_get_contents($kmPipes[1]);
        fclose($kmPipes[1]);
        fclose($kmPipes[2]);
        $kmJs = proc_close($kmProc) === 0 ? json_decode((string) $kmOut, true) : null;
    }
    if (is_array($kmJs)) {
        $j = $kmJs['tanimlar'][$kmModul] ?? [];
        // JSON gidiş-dönüşü float'ı kayıpsız taşır (PHP serialize_precision −1, JS en kısa gösterim); tam sayılar float'a çevrilir.
        $kmN = static function (mixed $v) use (&$kmN): mixed {
            return is_int($v) ? (float) $v : (is_array($v) ? array_map($kmN, $v) : $v);
        };
        $kmSF = [];
        foreach ($kmPhp as $i => $r) {
            if ($kmBit($kmN($j['sonuclar'][$i] ?? null)) !== $kmBit($kmN($r))) {
                $kmSF[] = [$kmFG[$i], $r, $j['sonuclar'][$i] ?? null];
            }
        }
        $eq('formül karmarji: JS derleme + testler = PHP', [$j['derleme'] ?? null, $kmN(array_column($j['testler'] ?? [], 'gecti'))], [null, array_column($kmTr, 'gecti')]);
        $eq('formül karmarji: JS ' . count($kmFG) . ' girdide = PHP (bit düzeyinde)', array_slice($kmSF, 0, 2), []);
    } else {
        echo "BİLGİ: node bulunamadı; karmarji formül JS eşitlik testi atlandı.\n";
    }
} finally {
    // --- 5. Eski duruma dön: eklenen sürümü sil; önceki yayın (varsa) geri, formül kaydı yeni açıldıysa sil
    $kmDb->query('DELETE FROM formul_surumleri WHERE formul_id = ? AND surum_no = ?', [$kmId, $kmNo]);
    if ($kmOnce === null) {
        $kmDb->query('DELETE FROM formuller WHERE id = ?', [$kmId]);
        Arac::flush();
    } elseif ($kmOnceYayin !== null) {
        Depo::yayinla($kmId, (int) $kmOnceYayin['surum_no']);
    } else {
        Depo::kapat($kmId);
    }
}
$eq('formül karmarji: yayın durumu eski hâlinde', [Arac::etkin($kmModul), Depo::formul($kmModul) === null ? null : (Depo::yayindakiSurum($kmId)['surum_no'] ?? null)],
    [$kmOnceYayin !== null, $kmOnce === null ? null : ($kmOnceYayin['surum_no'] ?? null)]);
