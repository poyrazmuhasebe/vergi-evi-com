<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: kdvmatrah (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * İki / üç bilinmeyenli KDV matrahı (islem: iki, uc_bilinen, uc_aralik); "oluşamaz" / "fark" iletileri kodda formülün sayılarıyla.
 *  1. app/tools/kdvmatrah/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/kdvmatrah.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları dahil) formülle hesap = koddaki hesap, bit düzeyinde (serialize; yalnız −0 = 0; hata metni dahil).
 *  4. İşlem bütçesi ölçümü; node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 * Not: −0 oranı kodda "0"dan farklı anahtar sayılır (koddaki hesap bölmede çöker); rastgele girdilerde −0 kullanılmaz.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Plan;
use App\Core\Formul\Tanim;

$fxM = 'kdvmatrah';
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
use App\Tools\Kdvmatrah\Calculator as Km;

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/kdvmatrah.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261231);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $oranG = static fn (): float|int => match ($R(0, 9)) {
        0 => $sec([0.0, 100.0, 100.01, -1.0, 0.00004, 99.99999, 1.5, 0.5]),
        1 => $R(0, 10000) / 100,
        2 => $R(0, 100),
        default => $sec([0.0, 1.0, 8.0, 10.0, 18.0, 20.0]),
    };
    $tutarG = static fn (): float => match ($R(0, 9)) {
        0 => $sec([0.0, -0.01, 0.01, 0.005, 1e13, 100.0, 1000.0]),
        1, 2 => $R(1, 99999) / 100,
        default => $R(100, 1000000000) / 100,
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 1200; $i++) {
        $islem = $sec(['iki', 'iki', 'uc_bilinen', 'uc_aralik']);
        $rates = [$oranG(), $oranG()];
        if ($islem !== 'iki') {
            $rates[] = $oranG();
        }
        $M = $tutarG();
        // Çoğunlukla tutarlı KDV (oranların karışımı), bazen rastgele / aralık dışı
        $K = match ($R(0, 5)) {
            0 => $tutarG(),
            1 => round($M * $sec($rates) / 100, 2),
            default => round($M * (min($rates) + (max($rates) - min($rates)) * $R(0, 1000) / 1000) / 100, 2),
        };
        $g = ['islem' => $islem, 'M' => (float) $M, 'K' => (float) $K, 'rates' => $rates];
        if ($islem === 'uc_bilinen') {
            $g['idx'] = $R(0, 2);
            $g['type'] = $R(0, 20) ? $sec(['matrah', 'kdv', 'toplam']) : 'xx';
            $g['value'] = match ($R(0, 6)) {
                0 => $tutarG(),
                1 => $sec([0.0, -1.0, $M, $K, $M + 1]),
                default => round($M * $R(0, 1000) / 1000 * ($g['type'] === 'kdv' ? $rates[$g['idx']] / 100 : 1), 2),
            };
        }
        $fxGirdiler[] = $g;
    }
    $fxHesap = static fn (array $g): Closure => match ($g['islem']) {
        'iki' => static fn () => Km::split2($g['M'], $g['K'], $g['rates'][0], $g['rates'][1]),
        'uc_bilinen' => static fn () => Km::split3Known($g['M'], $g['K'], $g['rates'], $g['idx'], $g['type'], $g['value']),
        default => static fn () => Km::ranges3($g['M'], $g['K'], $g['rates']),
    };
    // Calculator::formul ile aynı formül girdisi
    $fxGirdi = static fn (array $g): array => ['islem' => $g['islem'], 'matrah' => $g['M'], 'kdv' => $g['K'], 'oran1' => (float) $g['rates'][0], 'oran2' => (float) $g['rates'][1],
        'oran3' => (float) ($g['rates'][2] ?? 0.0), 'bilinen_sira' => (float) ($g['idx'] ?? 0), 'bilinen_tur' => $g['type'] ?? 'matrah', 'bilinen_deger' => (float) ($g['value'] ?? 0.0)];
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
