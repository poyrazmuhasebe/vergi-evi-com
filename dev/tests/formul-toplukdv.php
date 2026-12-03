<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: toplukdv (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Toplu KDV: metni kod satırlara ayırır, geçerli satırlar liste girdisi; satır hesabı plan, oran dökümü grupla (anahtar = yuvarla_tam(oran; 4)).
 *  1. app/tools/toplukdv/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/toplukdv.php) formül yayındayken aynen geçer.
 *  3. Rastgele metinlerde (başlık, hatalı satır, oran sütunu, 1.000 satır sınırı dahil) formülle hesap = koddaki hesap, bit düzeyinde
 *     (serialize; yalnız −0 = 0; hata metni dahil). Not: "-0" / "%-0" oranı kodda "0"dan ayrı grup sayılır, formülde aynı grup; kullanılmaz.
 *  4. İşlem bütçesi ölçümü (1.000 satır); node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Plan;
use App\Core\Formul\Tanim;

$fxM = 'toplukdv';
// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    if ($v instanceof Plan) {
        return ['sutunlar' => $v->sutunlar, 'satirlar' => $fxNorm($v->satirlar)];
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
// İşlem bütçesi ölçümü: en çok işlem harcayan girdi (döngülü tanımda bütçe 500 000; %60 = 300 000 aşılmamalı)
$fxButce = static function (array $girdiler) use ($fxDerli, $fxM, $eq): void {
    $en = 0;
    $sure = 0.0;
    foreach ($girdiler as $g) {
        try {
            $t = microtime(true);
            $r = Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku']);
            $sure = max($sure, microtime(true) - $t);
            $en = max($en, $r['islem']);
        } catch (App\Core\Formul\Hata|App\Core\Formul\DogrulamaHatasi) {
            // doğrulama / sınır
        }
    }
    $eq("formül-{$fxM}: en kötü girdi bütçenin %60'ını aşmaz", $en <= (int) ($fxDerli['butce'] * 0.6), true);
    echo "BİLGİ: formül-{$fxM}: bütçe ölçümü — en çok {$en} işlem / " . $fxDerli['butce'] . ' (%' . round($en / $fxDerli['butce'] * 100, 1) . '), en uzun ' . round($sure * 1000, 1) . " ms.\n";
};
// JS (node) eşitliği: aynı formül girdilerinde Formul.calistir = Tanim::calistir (bit düzeyinde) + testler
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $eq): void {
    $param = Arac::cozulmusParametreler($fxDerli['parametreler']);
    $php = array_map(static function (array $g) use ($fxDerli, $param, $fxNorm): array {
        try {
            return ['ciktilar' => $fxNorm(Tanim::calistir($fxDerli, $g, static fn (string $k): mixed => $param[$k] ?? null)['ciktilar'])];
        } catch (App\Core\Formul\DogrulamaHatasi $e) {
            return ['dogrulama' => $e->getMessage()];
        } catch (App\Core\Formul\Hata $e) {
            return ['hata' => $e->getMessage()];
        }
    }, $girdiler);
    $phpT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti'], 'ciktilar' => $fxNorm($r['ciktilar'])], Tanim::testler($fxDerli, [Arac::class, 'paramOku']));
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
$fxSifir = static function (mixed $v) use (&$fxSifir): mixed {
    return is_array($v) ? array_map($fxSifir, $v) : (is_float($v) && $v == 0.0 ? 0.0 : $v);
};
use App\Tools\Toplukdv\Calculator as Tk;

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/toplukdv.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261237);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $tl = static fn (float $x): string => number_format($x, $R(0, 1) ? 2 : 0, ',', $R(0, 1) ? '.' : '');
    $satirG = static function () use ($R, $sec, $tl): string {
        $ad = $sec(['Kalem', 'Ürün A', 'Vida M8', '1001', 'Ofis koltuğu', '']);
        $tutar = $R(0, 15) ? $tl($R(0, 4) ? $R(1, 10000000) / 100 : (float) $R(1, 1000)) : $sec(['abc', '-5', '1e15', '1000000000001', '', '0']);
        $oran = $R(0, 2) ? '' : ($R(0, 15) ? $sec(['20', '%10', '1', '8%', '18', '0', '1,5', '%20']) : $sec(['%120', 'x%', '%-0,0001', '100']));
        $ayr = $sec(["\t", ';', ' ']);
        return $ad . ($ad !== '' ? $ayr : '') . $tutar . ($R(0, 6) ? '' : ' TL') . ($oran !== '' ? $ayr . $oran : '') . ($R(0, 10) ? '' : "\t");
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 900; $i++) {
        $n = $R(0, 30) ? $R(1, 12) : $sec([0, 1001, 1005]);
        $l = [];
        if (!$R(0, 5)) {
            $l[] = $sec(["Ürün\tTutar\tOran", 'Ad;Fiyat', '']);
        }
        for ($j = 0; $j < $n; $j++) {
            $l[] = $R(0, 15) ? $satirG() : $sec(['', '   ', "\u{00A0}"]);
        }
        $fxGirdiler[] = ['metin' => implode($sec(["\n", "\r\n"]), $l), 'yon' => $sec(['haric', 'dahil', 'x']),
            'oran' => $R(0, 20) ? $sec([20.0, 10.0, 1.0, 0.0, 18.0, $R(0, 10000) / 100]) : $sec([-1.0, 100.0, 100.5]), 'sutun' => !$R(0, 4)];
    }
    $fxHesap = static fn (array $g): Closure => static fn () => Tk::hesapla($g['metin'], $g['yon'], $g['oran'], $g['sutun']);
    // Calculator::formul ile aynı formül girdisi
    $fxGirdi = static function (array $g): array {
        $metin = str_replace(["\r\n", "\r"], "\n", $g['metin']);
        $lines = array_values(array_filter(array_map([Tk::class, 'kirp'], explode("\n", $metin)), static fn ($l) => $l !== ''));
        $kalemler = [];
        foreach (array_slice($lines, 0, Tk::AZAMI_SATIR) as $i => $line) {
            $p = Tk::parseLine($line, $g['sutun']);
            if ($p['hata'] === null) {
                $kalemler[] = ['tutar' => (float) $p['tutar'], 'oran' => $p['oran']];
            }
        }
        return ['yon' => $g['yon'] === 'dahil' ? 'dahil' : 'haric', 'varsayilan_oran' => $g['oran'], 'satir_sayisi' => (float) count($lines), 'kalemler' => $kalemler];
    };
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    $fxFormulGirdi = [];
    $fxSatir = 0;
    foreach ($fxGirdiler as $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if (serialize($fxSifir($a)) !== serialize($fxSifir($b))) { // serialize: tür ve anahtar sırası dahil bit düzeyinde (yalnız −0 = 0)
            $fxFark[] = [$g, $a, $b];
        }
        $fg = $fxGirdi($g);
        $fxFormulGirdi[] = $fg;
        $fxKar += $fxKarsilar($fg) ? 1 : 0;
        $fxSatir += count($fg['kalemler']);
    }
    $eq("formül-{$fxM}: {$fxN} rastgele metinde formül = koddaki hesap", array_slice($fxFark, 0, 1), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.85), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele metin ({$fxSatir} geçerli satır), {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    $azami = ['yon' => 'dahil', 'varsayilan_oran' => 20.0, 'satir_sayisi' => 1000.0,
        'kalemler' => array_map(static fn (int $j): array => ['tutar' => 1250.5 + $j, 'oran' => $j % 7 ? (float) ($j % 101) : null], range(1, 1000))];
    $fxButce([...$fxFormulGirdi, $azami]);
    $fxJs(array_slice($fxFormulGirdi, 0, 700));
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
