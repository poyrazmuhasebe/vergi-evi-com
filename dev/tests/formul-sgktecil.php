<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: sgktecil (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/sgktecil/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testleri (dev/test-araclar.php başındaki SGK tecil satırları; aracın ayrı test dosyası yok) formül yayındayken aynen geçer.
 *  3. 800 rastgele girdide (kenar durumları dahil) formülle hesap = koddaki hesap, serialize ile bit düzeyinde (plan satırları, int/float türü, hata metni).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP; bütçe ölçümü (72 taksit).
 */


use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Sgktecil\Calculator as Sgk;

$fxM = 'sgktecil';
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
// JS (node) eşitliği: aynı formül girdilerinde Formul.calistir = Tanim::calistir (bit düzeyinde) + testler
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $fxJson, $eq): void {
    $param = Arac::cozulmusParametreler($fxDerli['parametreler']);
    $php = array_map(static function (array $g) use ($fxDerli, $param, $fxJson): array {
        try {
            return ['ciktilar' => $fxJson(Tanim::calistir($fxDerli, $g, static fn (string $k): mixed => $param[$k] ?? null)['ciktilar'])];
        } catch (App\Core\Formul\DogrulamaHatasi $e) {
            return ['dogrulama' => $e->getMessage()];
        } catch (App\Core\Formul\Hata $e) {
            return ['hata' => $e->getMessage()];
        }
    }, $girdiler);
    $phpT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti'], 'ciktilar' => $fxJson($r['ciktilar'])], Tanim::testler($fxDerli, [Arac::class, 'paramOku']));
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
    $eq("formül-{$fxM}: JS " . count($girdiler) . ' girdi = PHP (bit düzeyinde)', array_slice($fark, 0, 1), []);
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
    // dev/test-araclar.php başındaki SGK tecil testleri (formül açıkken aynen)
    $p = Sgk::plan(50000, 32, 39, $d('2026-06-30'), $d('2026-07-31'), 10000000, 50, true);
    $eq('sgk 1. satır', [$p['rows'][0]['tarih'], $p['rows'][0]['gun'], $p['rows'][0]['faiz'], $p['rows'][0]['toplam']], ['31.07.2026', 32, 54.17, 1616.67]);
    $eq('sgk şubat kırpma', [$p['rows'][7]['tarih'], $p['rows'][19]['tarih']], ['28.02.2027', '29.02.2028']);
    $eq('sgk son satır', [$p['rows'][31]['gun'], $p['rows'][31]['faiz'], $p['rows'][31]['toplam']], [975, 1650.39, 3212.89]);
    $eq('sgk toplamlar', [$p['anaTaksit'], $p['toplamFaiz'], $p['toplamOdeme'], $p['ortalama'], $p['teminat']], [1562.5, 27303.4, 77303.4, 2415.73, 0.0]);
    $eq('sgk gün hariç', Sgk::plan(50000, 12, 39, $d('2026-06-30'), $d('2026-07-31'), 1e7, 50)['rows'][0]['faiz'], 139.93);
    $p = Sgk::plan(100, 3, 39, $d('2026-01-15'), $d('2026-01-31'), 1e7, 50);
    $eq('sgk kuruş', array_column($p['rows'], 'anapara'), [33.33, 33.33, 33.34]);
    $eq('sgk ana toplam', round(array_sum(array_column($p['rows'], 'anapara')), 2), 100.0);
    $p = Sgk::plan(12000000, 10, 39, $d('2026-11-22'), $d('2026-12-31'), 10000000, 50);
    $eq('sgk teminat', [$p['teminatAsan'], $p['teminat']], [2000000.0, 1000000.0]);
    $eq('sgk 73 taksit', $err(fn () => Sgk::plan(1000, 73, 39, $d('2026-01-01'), $d('2026-02-01'), 1e7, 50)), 'Taksit sayısı 1 ile 72 arasında olmalıdır.');
    $eq('sgk tarih sırası', $err(fn () => Sgk::plan(1000, 2, 39, $d('2026-02-01'), $d('2026-01-01'), 1e7, 50)), 'İlk taksit tarihi başvuru tarihinden önce olamaz.');
    mt_srand(20261209);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $hesaplar = [];
    $fgirdi = [];
    for ($i = 0; $i < 800; $i++) {
        $borc = match ($R(0, 14)) {
            0 => $sec([0.0, -1.0, 0.01, 1e12, 1e12 + 1, 100.0, 7200.0]),
            1 => $R(1, 999) * 1e9,
            default => $R(1, 5000000000) / 100,
        };
        $taksit = $R(0, 15) ? $R(1, 72) : $sec([0, 73, -1, 72, 1]);
        $oran = $R(0, 15) ? $sec([39.0, 29.0, $R(0, 6000) / 100]) : $sec([0.0, 200.0, 200.01, -0.5]);
        $bas = $d('2020-01-01')->modify('+' . $R(0, 3000) . ' days');
        $ilk = $R(0, 12) ? $bas->modify('+' . $R(0, 90) . ' days') : $bas->modify('-' . $R(1, 30) . ' days');
        if ($R(0, 6) === 0) {
            $ilk = $d($sec(['2026-01-31', '2026-03-31', '2027-01-29', '2028-01-31', '2026-08-31']));
            $bas = $ilk->modify('-' . $R(0, 40) . ' days');
        }
        $sinir = $sec([10000000.0, 1000000.0, 0.0, $R(0, 100000) * 100.0]);
        $tem = $R(0, 15) ? $sec([50.0, 0.0, 100.0, $R(0, 1000) / 10]) : $sec([-1.0, 100.5]);
        $dahil = (bool) $R(0, 1);
        $azami = $R(0, 10) ? 72 : $R(1, 72);
        $hesaplar[] = static fn () => Sgk::plan($borc, $taksit, $oran, $bas, $ilk, $sinir, $tem, $dahil, $azami);
        $fgirdi[] = ['borc' => $borc, 'taksit' => (float) $taksit, 'oran' => $oran, 'basvuru' => $bas->format('Y-m-d'), 'ilk' => $ilk->format('Y-m-d'),
            'dahil' => $dahil ? 1.0 : 0.0, 'teminatsiz_sinir' => $sinir, 'teminat_orani' => $tem, 'azami_taksit' => (float) $azami];
    }
    $fxKarsilastir($hesaplar, $fgirdi);
    $fxJs($fgirdi);
    $fxButce([['borc' => 999999999999.99, 'taksit' => 72.0, 'oran' => 39.0, 'basvuru' => '2026-01-31', 'ilk' => '2026-03-31', 'dahil' => 1.0,
        'teminatsiz_sinir' => 1e7, 'teminat_orani' => 50.0, 'azami_taksit' => 72.0]]);
} finally {
    $fxGeriAl();
}
$fxSonDurum();
