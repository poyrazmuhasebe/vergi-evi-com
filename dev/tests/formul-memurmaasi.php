<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: memurmaasi (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Memur maaşı: katsayı tarihçesi (tablo_tarih), gösterge cetveli, 5434 yansıma eşik tablosu (tablo_bul_alt), kümülatif GV (dilim), asgari ücret istisnası.
 *  1. app/tools/memurmaasi/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Aracın testi (dev/tests/memurmaasi.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni ve alanı dahil; yalnız −0/0 farkı yok sayılır).
 *  4. Bütçe ölçümü (en kötü girdi ≤ %60) ve node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Memurmaasi\Calculator;


$fxM = 'memurmaasi';
// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    if ($v instanceof App\Core\Formul\Plan) {
        $v = ['sutunlar' => $v->sutunlar, 'satirlar' => $v->satirlar]; // JS Plan'ın JSON biçimi
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
};
// Bit düzeyinde karşılaştırma anahtarı: serialize (float tam gösterim, NAN/INF, tür ve anahtar sırası dahil); yalnız −0 → 0
$fxSifir = static function (mixed $v) use (&$fxSifir): mixed {
    if (is_float($v) && $v === 0.0) {
        return 0.0;
    }
    return is_array($v) ? array_map($fxSifir, $v) : $v;
};
$fxAnahtar = static fn (mixed $v): string => serialize($fxSifir($v));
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
// İki yol: yayındaki formül ve koddaki (yedek) hesap; hata metni dahil
$fxIkiYol = static function (callable $hesap): array {
    $sonuc = static function () use ($hesap): mixed {
        try {
            return $hesap();
        } catch (InvalidArgumentException $e) {
            return 'HATA[' . ($e instanceof App\Core\Formul\DogrulamaHatasi ? (string) $e->alan : '-') . ']: ' . $e->getMessage();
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
    // JSON'a yazılamayan (NaN/INF içeren) girdiler JS'e gönderilemez; PHP'de de formül bunları reddeder (yedek hesap).
    $girdiler = array_values(array_filter($girdiler, static fn (array $g): bool => json_encode($g) !== false));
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

// Bütçe: formülün karşıladığı girdilerde en çok işlem (döngülü tanım bütçesi 500.000; hedef ≤ %60) ve süre
$fxButce = static function (array $girdiler) use ($fxM, $fxDerli, $eq): void {
    $enCok = 0;
    $sure = 0.0;
    foreach ($girdiler as $g) {
        $t0 = microtime(true);
        try {
            $r = Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku']);
            $enCok = max($enCok, $r['islem']);
        } catch (App\Core\Formul\Hata | InvalidArgumentException) {
            // doğrulama / sınır dışı: ölçüme girmez
        }
        $sure = max($sure, microtime(true) - $t0);
    }
    $oran = $enCok / ($fxDerli['butce'] ?? 1);
    $eq("formül-{$fxM}: en kötü girdi bütçenin %60'ını aşmaz", $oran <= 0.6, true);
    echo "BİLGİ: formül-{$fxM}: bütçe ölçümü — en çok " . $enCok . ' işlem (bütçe ' . ($fxDerli['butce'] ?? 0) . ', %' . round($oran * 100, 1) . '), en uzun çalıştırma ' . round($sure * 1000, 1) . " ms.\n";
};

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/memurmaasi.php'; // aracın testleri, formül açıkken
    })();
    mt_srand(20261202);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    // Tipik değer çoğunlukla; arada kenar/bozuk değer (negatif, kesirli, NaN, sonsuz, çok büyük)
    $sayi = static fn (float $tipik) => $R(0, 59) ? $tipik : $sec([-1.0, 0.0, 0.5, 1.5, NAN, INF, 99.0, 1e9, 20001.0, 1e11]);
    $fxGirdiler = [];
    for ($i = 0; $i < 900; $i++) {
        $c06 = (float) ($R(0, 2) ? 0 : $R(0, 3));
        $c6 = (float) ($R(0, 2) ? 0 : $R(0, 3));
        $fxGirdiler[] = [
            'yil' => $R(0, 25) ? 2026.0 : (float) $sec([2023, 2024, 2025, 2027]), 'ay' => $sayi((float) $R(1, 12)),
            'rejim' => $R(0, 30) ? $sec(['5510', '5434']) : $sec(['', '4c', '5510 ']),
            'derece' => $sayi((float) $R(1, 15)), 'kademe' => $sayi((float) $R(1, 9)),
            'kesenek_derece' => $sayi((float) $R(1, 15)), 'kesenek_kademe' => $sayi((float) $R(1, 9)),
            'ek_gosterge' => $sayi($R(0, 2) ? 0.0 : (float) $sec([1100, 2200, 3000, 3600, 4800, 5400, 6400, 7600, 8400])),
            'hizmet_yili' => $sayi((float) $R(0, 40)), 'yan_odeme_puani' => $sayi((float) $R(0, 2500)),
            'is_riski_puani' => $sayi($R(0, 3) ? 0.0 : (float) $R(0, 600)), 'temin_guclugu_puani' => $sayi($R(0, 3) ? 0.0 : (float) $R(0, 600)),
            'mali_sorumluluk_puani' => $sayi($R(0, 3) ? 0.0 : (float) $R(0, 600)),
            'oht_orani' => $sayi((float) $sec([0, 20, 35, 40, 60, 80, 120, 155])), 'oht_ilave_puani' => $sayi($R(0, 2) ? 0.0 : (float) $sec([10, 22, 40])),
            'ek_odeme_orani' => $sayi((float) $sec([0, 50, 85, 100, 130, 165, 245])), 'makam_tazminati' => $sayi($R(0, 3) ? 0.0 : $R(0, 1000000) / 100),
            'medeni' => $R(0, 30) ? $sec(['bekar', 'evli']) : 'dul', 'es_calisiyor' => $R(0, 30) ? $sec(['hayir', 'evet']) : '',
            'cocuk_0_6' => $sayi($c06), 'cocuk_6_ustu' => $sayi($c6),
            'engelli_cocuk_0_6' => $sayi((float) ($R(0, 4) ? 0 : $R(0, (int) $c06 + 1))), 'engelli_cocuk_6_ustu' => $sayi((float) ($R(0, 4) ? 0 : $R(0, (int) $c6 + 1))),
            'sendika' => $sec(['hayir', 'evet']), 'sendika_aidati' => $sayi($R(0, 1) ? 0.0 : $R(0, 80000) / 100),
            'bes' => $sec(['hayir', 'evet']), 'bes_tutari' => $sayi($R(0, 1) ? 0.0 : $R(0, 200000) / 100),
            'engelli_derece' => $R(0, 4) ? 0.0 : $sayi((float) $R(1, 3)),
            'kumulatif_girildi' => $R(0, 1) ? 1.0 : 0.0, 'kumulatif_matrah' => $sayi($R(0, 3) ? (float) $R(0, 1200000) : $R(0, 300000000) / 100),
        ];
    }
    // Kenar girdiler: Ocak/Haziran/Temmuz/Aralık sınırı, vakalar, en yüksek kadro, 25 yıl kıdem, sıfır maaş girdileri
    $taban = $fxGirdiler[0];
    foreach ([[1, '5510'], [6, '5434'], [7, '5510'], [12, '5434']] as [$ay, $rj]) {
        foreach ([[1, 4, 8400, 40], [15, 1, 0, 0], [9, 1, 0, 1]] as [$dr, $kd, $ek, $hz]) {
            $fxGirdiler[] = ['yil' => 2026.0, 'ay' => (float) $ay, 'rejim' => $rj, 'derece' => (float) $dr, 'kademe' => (float) $kd, 'kesenek_derece' => (float) $dr,
                'kesenek_kademe' => (float) $kd, 'ek_gosterge' => (float) $ek, 'hizmet_yili' => (float) $hz, 'kumulatif_girildi' => 0.0, 'engelli_derece' => 0.0] + $taban;
        }
    }
    $fxHesap = static fn (array $g): Closure => static fn () => Calculator::hesapla($g);
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxFormulGirdi = [];
    foreach ($fxGirdiler as $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if ($fxAnahtar($a) !== $fxAnahtar($b)) {
            $fxFark[] = [$g, $a, $b];
        }
        try {
            $fxFormulGirdi[] = Calculator::formulGirdisi($g); // kodun ön doğrulamasını (ay, engellilik derecesi) geçenler formüle gider
        } catch (InvalidArgumentException) {
        }
    }
    $fxKar = count(array_filter($fxFormulGirdi, $fxKarsilar));
    $fxSonuclu = count(array_filter($fxGirdiler, static function (array $g): bool {
        try {
            Calculator::hesapla($g);
            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }));
    $eq("formül-{$fxM}: {$fxN} rastgele + kenar girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) (count($fxFormulGirdi) * 0.95), true);
    $eq("formül-{$fxM}: girdilerin en az üçte biri sonuç üretir (doğrulamaya takılmayan)", $fxSonuclu >= (int) ($fxN / 3), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} girdi ({$fxSonuclu} sonuçlu), formüle giden " . count($fxFormulGirdi) . ", {$fxKar} tanesi formülle karşılandı, fark " . count($fxFark) . ".\n";
    $fxButce($fxFormulGirdi);
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
