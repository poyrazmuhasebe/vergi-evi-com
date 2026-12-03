<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: kurfarki (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/kurfarki/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/kurfarki.php) formül yayındayken aynen geçer.
 *  3. 900 rastgele girdide (kenar durumları dahil) formülle hesap = koddaki hesap, serialize ile bit düzeyinde
 *     (hata metni ve kodu dahil; −0/0 ayrıca sayılır).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 * Sonuç dizisinin tamamı (lehte, fatura, muhasebe kayıtları, notlar) karşılaştırılır.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Kurfarki\Calculator as KfF;

$fxM = 'kurfarki';
// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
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
// İki yol: yayındaki formül ve koddaki (yedek) hesap; hata metni (ve kodu) dahil
$fxIkiYol = static function (callable $hesap): array {
    $sonuc = static function () use ($hesap): mixed {
        try {
            return $hesap();
        } catch (InvalidArgumentException $e) {
            return 'HATA[' . $e->getCode() . ']: ' . $e->getMessage();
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
};

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/kurfarki.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261213);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $dovizG = static fn (): ?float => match ($R(0, 11)) {
        0 => $sec([null, 0.0, -1.0, NAN, INF, 1e13, 1e13 + 1, 1e19, 0.01, 0.005]),
        1, 2 => $R(1, 999999) / 100,
        3 => (float) $R(1, 1000000000),
        default => $R(1, 99999999) / $sec([1, 100, 7]),
    };
    $kurG = static fn (): ?float => $R(0, 9) ? $R(1, 9999999) / 10000 : $sec([null, 0.0, -1.0, NAN, INF, 1e6, 1e6 + 0.0001, 0.0001, 40.0]);
    $fxGirdiler = [];
    for ($i = 0; $i < 900; $i++) {
        $ek = $kurG();
        $yk = $R(0, 7) ? $kurG() : $ek; // ara sıra eşit kur (fark yok)
        $fxGirdiler[] = ['poz' => $R(0, 15) ? $sec(['alacak', 'borc']) : 'x', 'islem' => $R(0, 15) ? $sec(['tahsil', 'degerleme']) : 'x',
            'doviz' => $dovizG(), 'ek' => $ek, 'yk' => $yk, 'kapsam' => $R(0, 15) ? $sec(['haric', 'dahil', 'yok']) : 'x',
            'kdv' => $R(0, 5) ? $sec([0.0, 1.0, 8.0, 10.0, 18.0, 20.0, 20.0, 12.5]) : $sec([null, NAN, -1.0, 100.0, 100.01, INF])];
    }
    $fxHesap = static fn (array $g): Closure => static fn () => KfF::hesapla($g['poz'], $g['islem'], $g['doviz'], $g['ek'], $g['yk'], $g['kapsam'], $g['kdv']);
    // Calculator::formul ile aynı girdi eşlemesi
    $sn = static fn (?float $x): float => $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    $fxFormulGirdi = array_map(static fn (array $g): array => ['islem' => $g['islem'] === 'degerleme' ? 'degerleme' : 'tahsil',
        'kapsam' => in_array($g['kapsam'], KfF::KAPSAMLAR, true) ? $g['kapsam'] : 'haric', 'doviz' => $sn($g['doviz']), 'eski_kur' => $sn($g['ek']),
        'yeni_kur' => $sn($g['yk']), 'kdv_orani' => $sn($g['kdv'])], $fxGirdiler);
    // Sorgu (JS kapalı yol): hata alanı (kod) formülde de aynı
    foreach ([['tutar' => '10.000', 'eskiKur' => '38,50', 'yeniKur' => ''], ['tutar' => '10.000', 'eskiKur' => 'x', 'yeniKur' => '1'], ['tutar' => '10.000', 'eskiKur' => '38,5', 'yeniKur' => '41,2', 'kdv' => '150'],
        ['tutar' => '0', 'eskiKur' => '1', 'yeniKur' => '1'], ['tutar' => '10.000', 'eskiKur' => '38,5', 'yeniKur' => '', 'islem' => 'degerleme']] as $q) {
        [$a, $b] = $fxIkiYol(static fn () => KfF::sorgu($q, '20'));
        $eq("formül-{$fxM}: sorgu hata alanı formül = kod (" . json_encode($q, JSON_UNESCAPED_UNICODE) . ')', serialize($a), serialize($b));
    }

    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    $fxSifir = 0;
    // −0 → 0 (dil −0'ı 0 yapar; ekranda fark yok — kabul ölçütü "±0 hariç"); ayrıca sayılır
    $fxZ = static function (mixed $v) use (&$fxZ): mixed {
        return is_array($v) ? array_map($fxZ, $v) : (is_float($v) && $v == 0.0 ? 0.0 : $v);
    };
    foreach ($fxGirdiler as $i => $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        // serialize: float/int farkı dahil bit düzeyinde karşılaştırma
        if (serialize($fxZ($a)) !== serialize($fxZ($b))) {
            $fxFark[] = [$g, $a, $b];
        } elseif (serialize($a) !== serialize($b)) {
            $fxSifir++;
        }
        $fxKar += $fxKarsilar($fxFormulGirdi[$i]) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.9), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ", yalnız işaretli sıfır farkı {$fxSifir}.\n";
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
