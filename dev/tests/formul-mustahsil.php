<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: mustahsil (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Müstahsil makbuzu: kesintiler işlevi, netten brüte ±3 kuruş arama planı (ilk tutan), gider pusulası denetimleri "sonra" doğrulamalarıyla.
 *  1. app/tools/mustahsil/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/mustahsil.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları dahil) formülle hesap = koddaki hesap, bit düzeyinde (serialize; yalnız −0 = 0; hata metni dahil).
 *     Koddaki yol gider pusulası aracını çağırır; iki yolda da gider pusulası aynı yoldan (yayındaki formül / kod) geçer.
 *  4. İşlem bütçesi ölçümü; node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Plan;
use App\Core\Formul\Tanim;

$fxM = 'mustahsil';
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
use App\Tools\Mustahsil\Calculator as Ms;

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/mustahsil.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261234);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $mo = Ms::oranlar('');
    $turler = array_keys(Ms::turler());
    $tutarG = static fn (): float => match ($R(0, 9)) {
        0 => $sec([0.0, -1.0, 0.001, 0.004, 0.005, 0.01, 1e11, 1e11 + 1, 99999999999.99, 1.0]),
        1, 2 => $R(1, 99999) / 100,
        default => $R(100, 10000000000) / 100,
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 1200; $i++) {
        $o = $R(0, 4) ? $mo : Ms::oranlar(json_encode(array_map(static fn () => $R(0, 4) ? $R(0, 4000) / 100 : $R(0, 99), $mo)));
        if (!$R(0, 30)) {
            $o[$sec($turler)] = $sec([-1.0, -0.5]); // doğrudan çağrıda geçersiz oran (gider pusulası denetimi)
        }
        if (!$R(0, 30)) {
            unset($o[$sec($turler)]);
        }
        $fxGirdiler[] = ['tur' => $R(0, 20) ? $sec($turler) : $sec(['esnaf_mal', 'x']), 'yon' => $R(0, 30) ? $sec(['brut', 'net']) : 'x', 'tutar' => $tutarG(), 'o' => $o,
            'sgk' => $R(0, 2) ? $sec([0.0, 2.0]) : $R(0, 9000) / 100, 'borc' => $R(0, 2) ? null : ($R(0, 6) ? $tutarG() / $sec([1, 10, 100]) : $sec([0.0, -1.0, 0.004, 1e11 + 1])),
            'borsa' => $R(0, 2) ? 0.0 : ($R(0, 9) ? $R(0, 5000) / 1000 : $sec([50.0, 50.01, -0.1, 49.999])), 'odeyen' => $R(0, 30) ? $sec(['satici', 'alici']) : 'x'];
    }
    $fxHesap = static fn (array $g): Closure => static fn () => Ms::hesapla($g['tur'], $g['yon'], $g['tutar'], $g['o'], $g['sgk'], $g['borc'], $g['borsa'], $g['odeyen']);
    // Calculator::hesapla ile aynı formül girdisi
    $fxGirdi = static fn (array $g): array => ['tur' => $g['tur'], 'oran' => (float) ($g['o'][$g['tur']] ?? -1.0), 'oran_var' => isset($g['o'][$g['tur']]) ? 1.0 : 0.0, 'yon' => $g['yon'],
        'tutar' => $g['tutar'], 'sgk_orani' => $g['sgk'], 'borc_var' => $g['borc'] !== null ? 1.0 : 0.0, 'borc' => $g['borc'] ?? 0.0, 'borsa_binde' => $g['borsa'], 'odeyen' => $g['odeyen']];
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    $fxFormulGirdi = [];
    foreach ($fxGirdiler as $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if (serialize($fxSifir($a)) !== serialize($fxSifir($b))) { // serialize: tür ve anahtar sırası dahil bit düzeyinde (yalnız −0 = 0)
            $fxFark[] = [$g, $a, $b];
        }
        $fg = $fxGirdi($g);
        $fxFormulGirdi[] = $fg;
        $fxKar += $fxKarsilar($fg) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.85), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    $fxButce($fxFormulGirdi);
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
