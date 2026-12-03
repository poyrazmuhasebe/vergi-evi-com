<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: mevduat (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/mevduat/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/mevduat.php) formül yayındayken aynen geçer.
 *  3. 800 rastgele girdide (kenar durumları dahil) formülle hesap = koddaki hesap, serialize ile bit düzeyinde (hata metni ve kodu dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP; bütçe ölçümü.
 */

use App\Tools\Mevduat\Calculator as MvF;

$fxM = 'mevduat';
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
        require __DIR__ . '/mevduat.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261201);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $pler = [MvF::VARSAYILAN, ['6ay' => 15.0, '1yil' => 12.5, 'uzun' => 7.5, 'doviz' => 20.0], ['6ay' => 0.0, '1yil' => 100.0, 'uzun' => 33.33, 'doviz' => 0.0]];
    $hesaplar = [];
    $fgirdi = [];
    $sn = static fn (?float $x): float => $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    for ($i = 0; $i < 800; $i++) {
        $tutar = match ($R(0, 9)) {
            0 => $sec([null, 0.0, -5.0, NAN, INF, 1e13, 1e13 + 1, 1e19, 0.01, 0.005]),
            1, 2 => $R(1, 999999) / 100,
            default => $R(1, 99999999) / $sec([1, 100, 7]),
        };
        $oran = $R(0, 6) ? $R(0, 10000) / 100 : $sec([null, NAN, 0.0, -1.0, 1000.0, 1000.01, 1e20, 999.99]);
        $gun = $R(0, 6) ? (float) $sec([$R(1, 3650), $R(175, 190), $R(360, 370), 32, 92, 181, 182, 183, 365, 366]) : $sec([null, NAN, 0.0, 1.0, 3650.0, 3651.0, 32.5, -3.0]);
        $tur = $R(0, 12) ? $sec(['tl', 'doviz', 'diger']) : $sec(['', 'x', 'TL']);
        $dilim = $R(0, 12) ? $sec(['oto', 'oto', '6ay', '1yil', 'uzun']) : $sec(['', 'x']);
        $stopaj = $R(0, 2) ? null : ($R(0, 6) ? $R(0, 10000) / 100 : $sec([NAN, -0.5, 100.0, 100.5, 0.0]));
        $p = $sec($pler);
        $hesaplar[] = static fn () => MvF::hesapla($tutar, $oran, $gun, $tur, $dilim, $stopaj, $p);
        $fgirdi[] = ['tutar' => $sn($tutar), 'oran' => $sn($oran), 'gun' => $sn($gun), 'tur' => $tur, 'dilim' => $dilim,
            'stopaj' => $stopaj === null ? 0.0 : $sn($stopaj), 'stopaj_bos' => $stopaj === null ? 1.0 : 0.0,
            'oran_6ay' => $p['6ay'], 'oran_1yil' => $p['1yil'], 'oran_uzun' => $p['uzun'], 'oran_doviz' => $p['doviz']];
    }
    // Form yolu (sorgu) da formülle aynı sonucu verir; hata alanı formül doğrulamasının "alan" anahtarından
    foreach ([['tutar' => '500.000,00', 'oran' => '40', 'gun' => '32', 'tur' => 'tl'], ['tutar' => '1000', 'oran' => '40', 'gun' => '32,5'], ['tutar' => '1000', 'oran' => '40', 'gun' => '30', 'tur' => 'diger'],
        ['tutar' => '1000', 'oran' => 'x', 'gun' => '30'], ['tutar' => '1000', 'oran' => '40', 'gun' => '30', 'stopaj' => '120']] as $q) {
        $hesaplar[] = static fn () => MvF::sorgu($q, MvF::VARSAYILAN);
    }
    $fxKarsilastir($hesaplar, $fgirdi);
    $fxJs($fgirdi);
    $fxButce([$fgirdi[0], ['tutar' => 1e12, 'oran' => 100.0, 'gun' => 3650.0, 'tur' => 'tl', 'dilim' => 'oto', 'stopaj' => 0.0, 'stopaj_bos' => 1.0, 'oran_6ay' => 17.5, 'oran_1yil' => 15.0, 'oran_uzun' => 10.0, 'oran_doviz' => 25.0]]);
} finally {
    $fxGeriAl();
}
$fxSonDurum();
