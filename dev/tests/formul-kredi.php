<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: kredi (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/kredi/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/kredi.php) formül yayındayken aynen geçer.
 *  3. 800 rastgele girdide (kenar durumları dahil) formülle hesap = koddaki hesap, serialize ile bit düzeyinde (hata metni ve kodu dahil).
 * *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP; bütçe ölçümü (360 ay + maliyet oranı).
 * Maliyet oranı (genişletme + 100 adım ikiye bölme) dahil; Kr::maliyetOrani kodda kalır (yedek).
 */

use App\Tools\Kredi\Calculator as KrF;

$fxM = 'kredi';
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
        require __DIR__ . '/kredi.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261203);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $sn = static fn (int|float|null $x): float => $x !== null && is_finite((float) $x) && abs((float) $x) <= 1e18 ? (float) $x : -1.0;
    $pler = [KrF::VARSAYILAN, ['kkdfTuketici' => 10.0, 'bsmvTuketici' => 10.0, 'kkdfTicari' => 0.0, 'bsmvTicari' => 1.0, 'tahsisBinde' => 3.0, 'kkdfKonut' => 0.0, 'bsmvKonut' => 0.0, 'tahsisBsmv' => 0.0]];
    $hesaplar = [];
    $fgirdi = [];
    for ($i = 0; $i < 800; $i++) {
        $p = $sec($pler);
        $tur = $R(0, 15) ? $sec(['tuketici', 'konut', 'ticari', 'ozel']) : $sec(['', 'x']);
        $tutar = match ($R(0, 12)) {
            0 => $sec([null, NAN, INF, -3.0, 0.0, 1e12, 1e12 + 1, 1e19, 0.01]),
            1 => $R(1, 999) * 1e9,
            default => $R(100000, 500000000) / 100,
        };
        $oran = $R(0, 15) ? $R(0, 900) / 100 : $sec([null, NAN, 0.0, 20.0, 20.01, -0.5]);
        $vade = $R(0, 20) ? $sec([$R(1, 60), $R(1, 360), 12, 36, 120, 240, 360]) : $sec([null, 0, 361, -1]);
        $vg = KrF::vergiler($tur, $p);
        $kk = $vg !== null ? $vg[0] : ($R(0, 8) ? $R(0, 3000) / 100 : $sec([null, NAN, -1.0, 100.0, 100.5]));
        $bs = $vg !== null ? $vg[1] : ($R(0, 8) ? $R(0, 3000) / 100 : $sec([null, NAN, -1.0, 100.0, 100.5]));
        $tahsis = $R(0, 2) === 0 ? null : (is_float($tutar) && is_finite($tutar) ? ($R(0, 10) ? round($tutar * $R(0, 2000) / 100000, 2) : $sec([$tutar, $tutar * 1.1, -1.0, NAN])) : 100.0);
        $dahil = (bool) $R(0, 1);
        // Kip (02.12.2026): ödeme planı türü; balon tutarı kenarlarıyla (0, tutara eşit/aşan, eksi, boş, NaN)
        $pt = $sec(['anuite', 'anuite', 'esit_anapara', 'esit_anapara', 'balon', 'balon', 'balon', 'x']);
        $ptN = in_array($pt, ['anuite', 'esit_anapara', 'balon'], true) ? $pt : 'anuite';
        $balon = is_float($tutar) && is_finite($tutar) && $R(0, 9) ? $sec([0.0, round($tutar * $R(1, 99) / 100, 2), round($tutar * $R(1, 9999) / 10000, 2), $tutar, $tutar - 0.01])
            : $sec([null, NAN, -1.0, 1e19, 50000.0]);
        $hesaplar[] = static fn () => KrF::plan($tutar, $oran, $vade, $kk, $bs, $tahsis, $tur, $p['tahsisBinde'], $dahil, $p['tahsisBsmv'], $pt, $balon);
        $fgirdi[] = ['tutar' => $sn($tutar), 'oran' => $sn($oran), 'vade' => $sn($vade), 'kkdf' => $sn($kk), 'bsmv' => $sn($bs),
            'tahsis' => $tahsis === null ? 0.0 : $sn($tahsis), 'tahsis_bos' => $tahsis === null ? 1.0 : 0.0, 'tur' => $tur, 'tahsis_dahil' => $dahil ? 1.0 : 0.0,
            'tahsis_binde' => $p['tahsisBinde'], 'tahsis_bsmv' => $p['tahsisBsmv'], 'plan_turu' => $ptN, 'balon_tutari' => $ptN === 'balon' ? $sn($balon) : 0.0];
    }
    // Form yolu (sorgu): hata alanı formül doğrulamasının "alan" anahtarından
    foreach ([['tutar' => '100.000,00', 'oran' => '3,5', 'vade' => '12', 'tur' => 'tuketici', 'tahsis' => '500'], ['tutar' => '1000', 'oran' => '3', 'vade' => '12', 'tur' => 'ozel', 'bsmv' => '5'],
        ['tutar' => '1000', 'oran' => '3', 'vade' => '12,5'], ['tutar' => '100.000', 'oran' => '3,5', 'vade' => '12', 'tur' => 'tuketici', 'tahsis' => '525', 'tahsis_bsmv' => 'haric'],
        ['tutar' => '5.000.000', 'oran' => '2,5', 'vade' => '360', 'tur' => 'konut', 'tahsis' => 'x'],
        ['tutar' => '100.000', 'oran' => '3', 'vade' => '12', 'tur' => 'tuketici', 'plan' => 'esit_anapara'], ['tutar' => '100.000', 'oran' => '3', 'vade' => '12', 'plan' => 'balon', 'balon' => '40.000'],
        ['tutar' => '100.000', 'oran' => '3', 'vade' => '12', 'plan' => 'balon', 'balon' => ''], ['tutar' => '100.000', 'oran' => '3', 'vade' => '1', 'plan' => 'balon', 'balon' => '10'],
        ['tutar' => '100.000', 'oran' => '3', 'vade' => '12', 'plan' => 'xyz', 'balon' => '10']] as $q) {
        $hesaplar[] = static fn () => KrF::sorgu($q, KrF::VARSAYILAN);
    }
    $fxKarsilastir($hesaplar, $fgirdi);
    $fxJs($fgirdi);
    // En kötü gerçekçi girdi: 360 ay, maliyet oranı aranır (yüksek tahsis → üst sınır genişler)
    $kotu = ['tutar' => 5000000.0, 'oran' => 3.5, 'vade' => 360.0, 'kkdf' => 15.0, 'bsmv' => 15.0, 'tahsis' => 25000.0, 'tahsis_bos' => 0.0, 'tur' => 'tuketici', 'tahsis_dahil' => 1.0, 'tahsis_binde' => 5.0, 'tahsis_bsmv' => 5.0,
        'plan_turu' => 'anuite', 'balon_tutari' => 0.0];
    $fxButce([$kotu, ['tahsis' => 4900000.0] + $kotu, ['oran' => 20.0, 'vade' => 120.0] + $kotu, ['plan_turu' => 'esit_anapara'] + $kotu, ['plan_turu' => 'balon', 'balon_tutari' => 2500000.0] + $kotu,
        ['plan_turu' => 'balon', 'balon_tutari' => 4999999.99, 'tahsis' => 4900000.0] + $kotu]);
} finally {
    $fxGeriAl();
}
$fxSonDurum();
