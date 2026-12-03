<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: iskonto (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/iskonto/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/iskonto.php) formül yayındayken aynen geçer.
 *  3. 800 rastgele girdide (kenar durumları dahil) formülle hesap = koddaki hesap, serialize ile bit düzeyinde (hata metni ve kodu dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP; bütçe ölçümü.
 * Oran listesi ayrıştırması ve KDV oranı denetimi kodda (formülden önce, koddaki sırayla).
 */

use App\Tools\Iskonto\Calculator as IsF;

$fxM = 'iskonto';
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
        require __DIR__ . '/iskonto.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261205);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $sn = static fn (?float $x): float => $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    $hesaplar = [];
    $fgirdi = [];
    for ($i = 0; $i < 800; $i++) {
        $mod = $R(0, 15) ? $sec(['zincir', 'hedef']) : $sec(['', 'x']);
        $liste = match ($R(0, 10)) {
            0 => $sec([null, NAN, INF, -1.0, 0.0, 1e13, 1e13 + 1, 1e19, 0.01]),
            default => $R(1, 100000000) / $sec([1, 100, 7]),
        };
        $n = $R(0, 6) ? $R(0, 10) : 0;
        $oranlar = [];
        for ($k = 0; $k < $n; $k++) {
            $oranlar[] = $R(0, 10) ? $R(0, 5000) / 100 : $sec([0.0, 100.0, 99.99, 12.5]);
        }
        $hedef = $mod === 'hedef' || $R(0, 1) ? match ($R(0, 6)) {
            0 => $sec([null, NAN, -1.0, 0.0, 1e13 + 1, 1e19]),
            1 => is_float($liste) && is_finite($liste) ? $liste * $sec([1.0, 1.01, 2.0]) : 5.0,
            default => is_float($liste) && is_finite($liste) && $liste > 0 ? $liste * $R(1, 1000) / 1000 : 10.0,
        } : null;
        $kdv = $R(0, 2) ? null : ($R(0, 6) ? $sec([0, 1, 10, 20]) : $sec([8, 18, -1, 5]));
        $hesaplar[] = static fn () => IsF::hesap($mod, $liste, $oranlar, $hedef, $kdv);
        if ($kdv === null || in_array($kdv, IsF::kdvOranlari(), true) || !in_array($mod, IsF::MODLAR, true) || $sn($liste) <= 0 || $sn($liste) > 1e13) {
            $fgirdi[] = ['mod' => $mod, 'liste' => $sn($liste), 'oranlar' => array_map(static fn (float $o): array => ['oran' => $o], $oranlar), 'hedef' => $sn($hedef),
                'kdv_var' => $kdv === null ? 0.0 : 1.0, 'kdv_orani' => (float) ($kdv ?? 0)];
        }
    }
    // Form yolu (sorgu): ayrıştırma ve KDV denetimi kodda, formülle aynı sonuç
    foreach ([['mod' => 'zincir', 'liste' => '10.000', 'oranlar' => '10+5+2', 'kdv' => 'ekle', 'oran' => '20'], ['mod' => 'zincir', 'liste' => '1x', 'oranlar' => '10'],
        ['mod' => 'hedef', 'liste' => '10.000', 'oranlar' => '%10 + %5', 'hedef' => '8.000'], ['mod' => 'zincir', 'liste' => '100', 'oranlar' => '', 'kdv' => 'ekle', 'oran' => '18'],
        ['mod' => 'zincir', 'liste' => '100', 'oranlar' => '10+120'], ['mod' => 'hedef', 'liste' => '100', 'oranlar' => '', 'hedef' => '120', 'kdv' => 'ekle', 'oran' => '20']] as $q) {
        $hesaplar[] = static fn () => IsF::sorgu($q);
    }
    $fxKarsilastir($hesaplar, $fgirdi);
    $fxJs($fgirdi);
    $fxButce([['mod' => 'hedef', 'liste' => 1e9, 'oranlar' => array_fill(0, 10, ['oran' => 9.5]), 'hedef' => 1e8, 'kdv_var' => 1.0, 'kdv_orani' => 20.0]]);
} finally {
    $fxGeriAl();
}
$fxSonDurum();
