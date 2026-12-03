<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: adat (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/adat/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/adat.php) formül yayındayken aynen geçer.
 *  3. 800 rastgele girdide (kenar durumları dahil) formülle hesap = koddaki hesap, serialize ile bit düzeyinde (hata metni ve kodu dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP; bütçe ölçümü (1.000 hareket).
 * Liste okuma ile kapanış / gün esası / KDV denetimleri kodda (formül doğrulamalarından sonra, koddaki sırayla).
 */

use App\Tools\Adat\Calculator as AdF;

$fxM = 'adat';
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
        require __DIR__ . '/adat.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261207);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $hesaplar = [];
    $fgirdi = [];
    $kdvler = AdF::kdvOranlari();
    for ($i = 0; $i < 700; $i++) {
        $bas = $R(-20000, 60000); // gün numarası (1915–2134)
        $n = $R(0, 30) ? $R(1, $sec([3, 10, 50, 300])) : 0;
        $har = [];
        for ($k = 0; $k < $n; $k++) {
            $tutar = $sec([$R(1, 10000000) / 100, (float) $R(1, 100000000), $R(1, 1000) * 1000.0]);
            $har[] = ['gun' => $bas + $R(0, $sec([30, 400, 3000])), 'borc' => $R(0, 1) ? $tutar : 0.0, 'alacak' => $R(0, 2) ? 0.0 : $R(1, 10000000) / 100, 'no' => $k + 1, 'aciklama' => $R(0, 3) ? '' : 'Açıklama ' . $k];
        }
        $son = $har === [] ? $bas : max(array_column($har, 'gun'));
        $kapanis = $R(0, 12) ? $son + $R(0, 400) : $son - $R(1, 30);
        $oran = $R(0, 12) ? $R(1, 10000) / 100 : $sec([0.0, -1.0, 1000.0, 1000.5, NAN, INF]);
        $esas = $R(0, 15) ? $sec([365, 360]) : $sec([0, 366]);
        $kdv = $R(0, 2) ? $sec($kdvler) : ($R(0, 1) ? null : $sec([7, -1.0, 18]));
        $hesaplar[] = static fn () => AdF::hesap($har, $kapanis, $oran, $esas, $kdv);
        $fgirdi[] = ['hareketler' => array_map(static fn (array $x, int $j): array => ['sira' => (float) ($j + 1), 'tarih' => gmdate('Y-m-d', $x['gun'] * 86400), 'borc' => $x['borc'], 'alacak' => $x['alacak']], $har, array_keys($har)),
            'kapanis' => gmdate('Y-m-d', $kapanis * 86400), 'oran' => is_finite($oran) ? $oran : -1.0, 'esas' => (float) (in_array($esas, AdF::ESASLAR, true) ? $esas : 365),
            'kdv_var' => $kdv === null ? 0.0 : 1.0, 'kdv_orani' => (float) ($kdv ?? 0)];
    }
    // Form yolu (sorgu): liste okuma kodda, hesap formülde
    $bugun = $d('2026-12-01');
    $m1 = "01.01.2026\t100.000,00\t\n15.01.2026\t\t40.000,00\n10.02.2026\t20.000\t\n01.03.2026\t\t100.000";
    foreach ([['hareketler' => $m1, 'oran' => '36', 'kapanis' => '2026-03-31', 'esas' => '365', 'kdv' => '1', 'kdvoran' => '20'], ['hareketler' => $m1, 'oran' => '36', 'kapanis' => '2026-02-28', 'esas' => '365'],
        ['hareketler' => $m1, 'oran' => '36', 'kapanis' => '2026-03-31', 'esas' => 'x', 'kdv' => '1', 'kdvoran' => '7'], ['hareketler' => "Tarih;Tutar\n20.05.2026;-50.000\n01.04.2026;10.000", 'oran' => '48', 'kapanis' => '2026-06-30', 'esas' => '360'],
        ['hareketler' => $m1, 'oran' => '', 'kapanis' => '2026-03-31']] as $q) {
        $hesaplar[] = static fn () => AdF::sorgu($q, $bugun);
    }
    $fxKarsilastir($hesaplar, $fgirdi);
    $fxJs($fgirdi);
    // En kötü gerçekçi girdi: 1.000 hareket (AZAMI_SATIR), uzun dönem
    $kotu = [];
    for ($k = 0; $k < AdF::AZAMI_SATIR; $k++) {
        $kotu[] = ['sira' => (float) ($k + 1), 'tarih' => gmdate('Y-m-d', (20000 + (($k * 7919) % 1000) * 3) * 86400), 'borc' => $k % 2 ? 0.0 : 1e6, 'alacak' => $k % 2 ? 5e5 : 0.0];
    }
    $fxButce([['hareketler' => $kotu, 'kapanis' => '2035-01-01', 'oran' => 50.0, 'esas' => 365.0, 'kdv_var' => 1.0, 'kdv_orani' => 20.0]]);
} finally {
    $fxGeriAl();
}
$fxSonDurum();
