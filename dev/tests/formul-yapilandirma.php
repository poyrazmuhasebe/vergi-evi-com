<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: yapilandirma (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Vergi / SGK borcu yapılandırma: asıl, fer'i, Yİ-ÜFE ve peşin oranları, indirim tabanı, en çok 5 taksit seçeneği, ilk iki taksit oranı.
 *  1. app/tools/yapilandirma/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/yapilandirma.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları dahil) formülle hesap = koddaki hesap, bit düzeyinde (serialize: tür ve anahtar sırası dahil, yalnız −0 = 0; hata metni ve kodu dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;

$fxM = 'yapilandirma';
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
        require __DIR__ . '/yapilandirma.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261206);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $tutarG = static fn (): float => match ($R(0, 9)) {
        0 => $sec([0.0, -5.0, NAN, INF, 1e13, 1e13 + 1, 0.01, 0.005, 2500.5, 0.015]),
        1, 2 => $R(1, 99999999) / 100,
        3 => (float) $R(1, 1000000000000),
        default => $R(100, 100000000) / $sec([1, 100, 7]),
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        $n = $R(0, 12) ? $R(0, 5) : 6;
        $s = [];
        for ($j = 0; $j < $n; $j++) {
            $s[] = [$R(0, 9) ? $R(2, 120) : $sec([0, 1, 2, 120, 121, 999]), $R(0, 9) ? $sec([1.09, 1.135, 1.18, 1.27, 1.36, 1.0, 10.0]) : $sec([0.99, 10.01, NAN, $R(100, 1000) / 100, $R(100, 100000) / 10000])];
        }
        $fxGirdiler[] = [
            'asil' => $tutarG(),
            'fer' => $R(0, 3) ? $tutarG() : $sec([0.0, -0.01]),
            'go' => $R(0, 9) ? $R(0, 10000) / 100 : $sec([0.0, 1000.0, 1000.01, -1.0, NAN, $R(0, 100000) / 100]),
            'po' => $R(0, 9) ? $sec([90.0, 0.0, 10.0, 50.0, 100.0]) : $sec([100.01, -1.0, INF, $R(0, 10000) / 100]),
            'baz' => $R(0, 15) ? $sec(['guncelleme', 'toplam']) : $sec(['', 'x']),
            'sec' => $s,
            'iki' => $R(0, 3) ? 0.0 : $sec([50.0, 25.0, 100.0, -5.0, 150.0, NAN]),
        ];
    }
    $fxHesap = static fn (array $g): Closure => static fn () => App\Tools\Yapilandirma\Calculator::hesapla($g['asil'], $g['fer'], $g['go'], $g['po'], $g['baz'], $g['sec'], $g['iki']);
    $fxGirdi = static function (array $g): ?array {
        if (count($g['sec']) > 5 || !is_finite($g['iki'])) {
            return null; // Calculator bu girdileri formüle vermez
        }
        $sn = static fn (int|float $x): float => is_finite((float) $x) ? (float) $x : -1.0;
        $o = ['asil_borc' => $sn($g['asil']), 'gecikme_tutari' => $sn($g['fer']), 'guncelleme_orani' => $sn($g['go']), 'pesin_orani' => $sn($g['po']),
            'pesin_baz' => $g['baz'], 'iki_taksit_orani' => $g['iki'], 'secenek_sayisi' => (float) count($g['sec'])];
        for ($i = 1; $i <= 5; $i++) {
            $s = $g['sec'][$i - 1] ?? [0, 0.0];
            $o["taksit_sayisi_{$i}"] = $sn($s[0]);
            $o["katsayi_{$i}"] = $sn($s[1]);
        }
        return $o;
    };

    $fxSifir = static function (mixed $v) use (&$fxSifir): mixed {
        return is_array($v) ? array_map($fxSifir, $v) : (is_float($v) && $v == 0.0 ? 0.0 : $v);
    };
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    $fxFormulGirdi = [];
    foreach ($fxGirdiler as $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if (serialize($fxSifir($a)) !== serialize($fxSifir($b))) { // serialize: tür ve anahtar sırası dahil bit düzeyinde (yalnız −0 = 0 sayılır; formül dili −0'ı 0 yapar)
            $fxFark[] = [$g, $a, $b];
        }
        $fg = $fxGirdi($g);
        if ($fg !== null) {
            $fxFormulGirdi[] = $fg;
            $fxKar += $fxKarsilar($fg) ? 1 : 0;
        }
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.85), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
