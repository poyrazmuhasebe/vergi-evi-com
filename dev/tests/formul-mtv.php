<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: mtv — MTV (kasko kuralı, elektrikli oranı, taksitler; tarife seçimi kodda) (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/mtv/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/mtv.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde (hesapla ve form) formülle hesap = koddaki hesap, bit düzeyinde (serialize; notlar ve hata metni dahil; yalnız −0/0).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP; bütçe ölçümü (en çok işlem).
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Mtv\Calculator as Mtv;

$fxM = 'mtv';
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
};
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
$fxKarsilar = static function (array $g) use ($fxM): bool {
    try {
        return Arac::calistir($fxM, $g) !== null;
    } catch (App\Core\Formul\DogrulamaHatasi) {
        return true;
    }
};
$fxIslem = static function (array $girdiler) use ($fxDerli): int {
    $m = 0;
    foreach ($girdiler as $g) {
        try {
            $m = max($m, Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku'])['islem']);
        } catch (App\Core\Formul\Hata | App\Core\Formul\DogrulamaHatasi) {
        }
    }
    return $m;
};
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $eq): void {
    $girdiler = array_values(array_filter($girdiler, static fn (array $g): bool => json_encode($g) !== false));
    $param = Arac::cozulmusParametreler($fxDerli['parametreler']);
    $php = array_map(static function (array $g) use ($fxDerli, $param): array {
        try {
            return ['ciktilar' => json_decode((string) json_encode(Tanim::calistir($fxDerli, $g, static fn (string $k): mixed => $param[$k] ?? null)['ciktilar'], JSON_PRESERVE_ZERO_FRACTION), true)];
        } catch (App\Core\Formul\DogrulamaHatasi $e) {
            return ['dogrulama' => $e->getMessage()];
        } catch (App\Core\Formul\Hata $e) {
            return ['hata' => $e->getMessage()];
        }
    }, $girdiler);
    $phpT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti']], Tanim::testler($fxDerli, [Arac::class, 'paramOku']));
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
    $jsT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti']], $j['testler'] ?? []);
    $eq("formül-{$fxM}: JS derleme + testler = PHP", [$j['derleme'] ?? null, $jsT], [null, $phpT]);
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
        require __DIR__ . '/mtv.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261211);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    \App\Core\Tax::setDate(new DateTimeImmutable('2026-12-31'));
    $mp = Mtv::params();
    \App\Core\Tax::setDate(null);
    $tarih = static function (int $y) use ($R, $sec): string {
        $m = $R(1, 12);
        return sprintf('%04d-%02d-%02d', $y, $m, $R(0, 3) ? $R(1, 28) : min($sec([29, 30, 31]), (int) date('t', mktime(0, 0, 0, $m, 1, $y))));
    };
    // Doğrudan hesap girdileri: tüm türler, motor, ölçü sınırları (grup sınırı ±1), model/tescil yılları (2017/2018 ayrımı, vergi yılında tescil,
    // ikinci yarı), değer dilim sınırları, kasko kuralı çevresi, eksik ölçü, gelecek tescil, tanımsız sınır yılı
    $fxGirdiler = [];
    for ($i = 0; $i < 650; $i++) {
        $yil = $R(0, 15) ? 2026 : $sec([2025, 2027]);
        $tur = $sec(['otomobil', 'otomobil', 'otomobil', 'motosiklet', 'panelvan', 'minibus', 'otobus', 'kamyonet']);
        $model = $R(0, 20) ? $R(2000, $yil) : $sec([1899, 1900, $yil + 1, $yil + 2]);
        $tYil = $R(0, 20) ? max($model - 1, min($yil, $model + $R(0, 3))) : $sec([2017, 2018, $yil, $yil + 1]);
        $in = ['tur' => $tur, 'elektrik' => $R(0, 4) === 0, 'model' => $model, 'tescil' => $R(0, 40) ? $d($tarih(max(1950, $tYil))) : null,
            'cc' => $R(0, 15) ? (float) $sec([$R(50, 6000), 1300, 1301, 1600, 1601, 250, 251, 100, 99, 1900, 1901, 4000, 4001]) : null,
            'kw' => $R(0, 15) ? (float) $sec([$R(1, 400), 11, 11.01, 70, 85, 105, 116, 160]) : null,
            'deger' => $R(0, 10) ? $sec([(float) $R(50000, 5000000), 309100.0, 309100.01, 541500.0, 541500.01, 100000.0, 100001.0]) : null,
            'kasko' => $R(0, 2) ? null : (float) $R(10000, 400000),
            'koltuk' => $R(0, 10) ? (float) $R(1, 120) : null, 'kg' => $R(0, 10) ? (float) $R(500, 40000) : null];
        $fxGirdiler[] = [$in, $yil];
    }
    $fxForm = [];
    for ($i = 0; $i < 150; $i++) {
        $fxForm[] = ['tur' => $sec(['otomobil', 'motosiklet', 'kamyonet', 'traktor']), 'motor' => $sec(['icten', 'elektrik']), 'cc' => $sec(['1.598', '', '1,5,9', '0', '1300']),
            'kw' => $sec(['', '150', '0,05']), 'model' => $sec(['2024', '2015', '24', '2030']), 'tescil' => $sec(['2024-05-10', '2026-08-15', '2015-04-01', '2024-02-30', '']),
            'deger' => $sec(['450.000,00', '', '-5']), 'kasko' => $sec(['', '80.000', 'abc']), 'koltuk' => '', 'kg' => ''];
    }
    $fxN = count($fxGirdiler) + count($fxForm);
    $fxFark = [];
    foreach ($fxGirdiler as [$in, $yil]) {
        [$a, $b] = $fxIkiYol(static fn () => Mtv::hesapla($in, $mp, $yil));
        if ($fxAnahtar($a) !== $fxAnahtar($b)) {
            $fxFark[] = [$in, $a, $b];
        }
    }
    foreach ($fxForm as $q) {
        [$a, $b] = $fxIkiYol(static fn () => Mtv::formdan($q, $mp, 2026));
        if ($fxAnahtar($a) !== $fxAnahtar($b)) {
            $fxFark[] = [$q, $a, $b];
        }
    }
    // Formül girdileri (JS eşitliği ve kapsama): tarife tutarı, kasko adayı çevresi, elektrikli, tescil ayı / yılı
    $fxFormulGirdi = [];
    $fxKar = 0;
    for ($i = 0; $i < 650; $i++) {
        $tutar = (float) $sec([$R(0, 300000), 0, 2238, 4354, 64175]);
        $kasko = (float) $sec([$R(10000, 400000), $tutar * 20, $tutar * 20 + 0.01, $tutar * 20 - 0.01]);
        $yil = $sec([2025, 2026]);
        $g = Mtv::formulGirdisi($tutar, $R(0, 1) ? (float) $R(0, 200000) : null, $R(0, 3) ? $kasko : null, (bool) $R(0, 1), (float) $sec([25, 0, 100, 12.5]),
            $d($tarih($sec([$yil, $yil, $yil - 1, 2017]))), $yil, $R(0, 9) === 0);
        $fxFormulGirdi[] = $g;
        $fxKar += $fxKarsilar($g) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) (count($fxFormulGirdi) * 0.85), true);
    $fxEnCok = $fxIslem($fxFormulGirdi);
    $eq("formül-{$fxM}: bütçe (en çok işlem %60 altında)", $fxEnCok < (int) ($fxDerli['butce'] * 0.6), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, fark " . count($fxFark) . "; {$fxKar}/" . count($fxFormulGirdi) . " formül girdisi formülle; en çok {$fxEnCok} işlem / bütçe {$fxDerli['butce']}.\n";
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
