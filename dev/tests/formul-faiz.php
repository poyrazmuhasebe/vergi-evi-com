<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: faiz (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/faiz/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/faiz.php) formül yayındayken aynen geçer.
 *  3. 900 rastgele girdide (kenar durumları dahil) formülle hesap = koddaki hesap, serialize ile bit düzeyinde (hata metni ve kodu dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP; bütçe ölçümü.
 */

use App\Tools\Faiz\Calculator as FzF;

$fxM = 'faiz';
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
// Plan/Kayıt nesneleri JSON biçimine (JS ile aynı): {"sutunlar": […], "satirlar": […]}
$fxJson = static fn (mixed $v): mixed => json_decode((string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION), true);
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
// −0 → 0 (dil −0'ı 0 yapar; ekranda fark yok — kabul ölçütü "±0 hariç"); ayrıca sayılır
$fxZ = static function (mixed $v) use (&$fxZ): mixed {
    return is_array($v) ? array_map($fxZ, $v) : (is_float($v) && $v == 0.0 ? 0.0 : $v);
};
// Formül = kod, serialize (bit düzeyinde; float/int farkı dahil) ile; $hesaplar[i] Calculator çağrısı, $fgirdi[i] formüle giden girdi
$fxKarsilastir = static function (array $hesaplar, array $fgirdi) use ($fxM, $fxIkiYol, $fxKarsilar, $fxZ, $eq): void {
    $fark = [];
    $kar = 0;
    $sifir = 0;
    $n = count($hesaplar);
    foreach ($hesaplar as $i => $h) {
        [$a, $b] = $fxIkiYol($h);
        if (serialize($fxZ($a)) !== serialize($fxZ($b))) {
            $fark[] = [$fgirdi[$i] ?? null, $a, $b];
        } elseif (serialize($a) !== serialize($b)) {
            $sifir++;
        }
        $kar += isset($fgirdi[$i]) && $fxKarsilar($fgirdi[$i]) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$n} rastgele girdide formül = koddaki hesap", array_slice($fark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $kar >= (int) (count($fgirdi) * 0.9), true);
    echo "BİLGİ: formül-{$fxM}: {$n} rastgele girdi, " . count($fgirdi) . " tanesi formüle ulaştı, {$kar} tanesini formül karşıladı (gerisi yedek hesaba düştü), fark " . count($fark) . ", yalnız işaretli sıfır farkı {$sifir}.\n";
};
// JS (node) eşitliği: aynı formül girdilerinde Formul.calistir = Tanim::calistir (bit düzeyinde) + testler.
// Bellek için 100'lük parçalarla (plan çıktıları büyük): her parça ayrı node çağrısı, karşılaştırılıp bırakılır.
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $fxJson, $eq): void {
    $param = Arac::cozulmusParametreler($fxDerli['parametreler']);
    $node = static function (array $parca) use ($fxM, $fxDerli, $param): ?array {
        $proc = @proc_open(['node', dirname(__DIR__) . '/formul-js-calistir.js'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($proc)) {
            return null;
        }
        fwrite($pipes[0], (string) json_encode(['vektorler' => [], 'tanimlar' => [$fxM => ['tanim' => $fxDerli['kaynak'], 'param' => (object) $param,
            'girdiler' => $parca, 'izinli' => Arac::izinliParametreler()]]], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $js = proc_close($proc) === 0 ? json_decode((string) $out, true) : null;
        return is_array($js) ? ($js['tanimlar'][$fxM] ?? []) : null;
    };
    $fark = [];
    $ilk = true;
    foreach (array_chunk($girdiler, 100) as $parca) {
        $j = $node($parca);
        if ($j === null) {
            echo "BİLGİ: node bulunamadı; formül-{$fxM} JS eşitlik testi atlandı.\n";
            return;
        }
        if ($ilk) {
            $phpT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti'], 'ciktilar' => $fxJson($r['ciktilar'])], Tanim::testler($fxDerli, [Arac::class, 'paramOku']));
            $eq("formül-{$fxM}: JS derleme + testler = PHP", [$j['derleme'] ?? null, $fxNorm($j['testler'] ?? null)], [null, $fxNorm($phpT)]);
            $ilk = false;
        }
        foreach ($parca as $i => $g) {
            try {
                $r = ['ciktilar' => $fxJson(Tanim::calistir($fxDerli, $g, static fn (string $k): mixed => $param[$k] ?? null)['ciktilar'])];
            } catch (App\Core\Formul\DogrulamaHatasi $e) {
                $r = ['dogrulama' => $e->getMessage()];
            } catch (App\Core\Formul\Hata $e) {
                $r = ['hata' => $e->getMessage()];
            }
            if ($fxNorm($j['sonuclar'][$i] ?? null) !== $fxNorm($r) && count($fark) < 1) {
                $fark[] = [$g, $r, $j['sonuclar'][$i] ?? null];
            }
        }
        unset($j);
    }
    $eq("formül-{$fxM}: JS " . count($girdiler) . ' girdi = PHP (bit düzeyinde)', $fark, []);
};
// Bütçe ölçümü: verilen (gerçekçi en kötü) girdilerde işlem sayısı ve süre; bütçenin %60'ını aşmamalı
$fxButce = static function (array $girdiler) use ($fxM, $fxDerli, $eq): void {
    $enCok = 0;
    $sure = 0.0;
    foreach ($girdiler as $g) {
        $t0 = microtime(true);
        $r = Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku']);
        $sure = max($sure, microtime(true) - $t0);
        $enCok = max($enCok, $r['islem']);
    }
    $oran = $enCok / $fxDerli['butce'] * 100;
    $eq("formül-{$fxM}: en kötü girdi bütçenin %60'ı içinde", $oran <= 60, true);
    echo "BİLGİ: formül-{$fxM}: bütçe — en kötü girdi {$enCok} işlem / " . $fxDerli['butce'] . ' (%' . round($oran, 1) . '), PHP süre ' . round($sure * 1000, 1) . " ms.\n";
};
$fxSonDurum = static function () use ($fxM, $fxOnce, $fxOnceSurum, $fxDb, $eq): void {
    $fxSon = Depo::formul($fxM);
    $eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
        [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
};

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/faiz.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261202);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $sn = static function (?float $x, bool $tavan = false): float {
        if ($x === null || is_nan($x)) {
            return -1.0;
        }
        if ($tavan && $x > 1e18) {
            return 1e18;
        }
        return is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    };
    $hesaplar = [];
    $fgirdi = [];
    for ($i = 0; $i < 900; $i++) {
        $a = match ($R(0, 9)) {
            0 => $sec([null, 0.0, -5.0, NAN, INF, 1e13, 1e13 + 1, 1e19, 0.01]),
            1, 2 => $R(1, 999999) / 100,
            default => $R(1, 99999999) / $sec([1, 100, 7]),
        };
        $o = $R(0, 6) ? $R(0, 10000) / 100 : $sec([null, NAN, 0.0, -1.0, 1000.0, 1000.01, 1e20]);
        $birim = $R(0, 12) ? $sec(['gun', 'ay', 'yil']) : $sec(['', 'x']);
        $su = $R(0, 6) ? match ($birim) { 'ay' => (float) $R(1, 1200), 'yil' => $sec([(float) $R(1, 100), $R(1, 1000) / 10]), default => (float) $R(1, 36500) }
            : $sec([null, NAN, INF, 1e19, 0.0, -1.0, 36500.0, 36501.0, 1200.0, 1201.0, 100.0, 100.5, 0.5, 1e-12]);
        if ($R(0, 3) === 0 && is_float($su) && is_finite($su) && $su > 0) {
            $su = (float) $sec([30, 31, 90, 91, 92, 100, 180, 360, 365, 366, 730]); // kıst dönemli tipik süreler
        }
        $yontem = $R(0, 12) ? $sec(['basit', 'bilesik', 'bilesik']) : 'x';
        $esas = $R(0, 12) ? $sec([365, 360]) : $sec([0, 366]);
        $kap = $R(0, 12) ? $sec(['aylik', 'ucaylik', 'yillik']) : $sec(['', 'x']);
        $st = $R(0, 2) ? null : ($R(0, 6) ? $R(0, 10000) / 100 : $sec([NAN, -0.5, 100.0, 100.5, 0.0]));
        $hesaplar[] = static fn () => FzF::hesapla($a, $o, $su, $birim, $yontem, $esas, $kap, $st);
        $fgirdi[] = ['anapara' => $sn($a), 'oran' => $sn($o), 'sure' => $sn($su, true), 'birim' => $birim, 'yontem' => $yontem, 'esas' => (float) $esas, 'kap' => $kap,
            'stopaj' => $st === null ? 0.0 : $sn($st), 'stopaj_bos' => $st === null ? 1.0 : 0.0];
    }
    // Form yolu (sorgu): Türkçe sayı biçimi ve hata alanı (formül doğrulamasının "alan" anahtarından)
    foreach ([['anapara' => '100.000,00', 'oran' => '45', 'sure' => '92', 'birim' => 'gun', 'yontem' => 'basit', 'esas' => '365'], ['anapara' => '1.000', 'oran' => 'abc', 'sure' => '5'],
        ['anapara' => '1.000', 'oran' => '5', 'sure' => '101', 'birim' => 'yil'], ['anapara' => '1.000', 'oran' => '5', 'sure' => '10', 'stopaj' => '-1'],
        ['anapara' => '250.000', 'oran' => '48', 'sure' => '400', 'birim' => 'gun', 'yontem' => 'bilesik', 'esas' => '360', 'kap' => 'ucaylik', 'stopaj' => '15']] as $q) {
        $hesaplar[] = static fn () => FzF::sorgu($q);
    }
    $fxKarsilastir($hesaplar, $fgirdi);
    $fxJs($fgirdi);
    // En kötü gerçekçi girdi: 36.500 gün, aylık kapitalizasyon, 360 esası → 1.217 dönem
    $fxButce([['anapara' => 1000000.0, 'oran' => 5.0, 'sure' => 36500.0, 'birim' => 'gun', 'yontem' => 'bilesik', 'esas' => 360.0, 'kap' => 'aylik', 'stopaj' => 15.0, 'stopaj_bos' => 0.0],
        ['anapara' => 1000000.0, 'oran' => 3.0, 'sure' => 1200.0, 'birim' => 'ay', 'yontem' => 'bilesik', 'esas' => 365.0, 'kap' => 'aylik', 'stopaj' => 0.0, 'stopaj_bos' => 1.0]]);
} finally {
    $fxGeriAl();
}
$fxSonDurum();
