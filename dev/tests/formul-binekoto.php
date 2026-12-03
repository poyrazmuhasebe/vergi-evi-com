<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: binekoto (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Binek oto gider kısıtlaması: kira sınırı (aylık/günlük, KDV istisnası), ÖTV+KDV sınırı, sınırlı amortisman planı (işlev, iki plan), cari giderler ve hesap yılı özeti; form denetimi ve notlar koddan.
 *  1. app/tools/binekoto/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/binekoto.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni dahil; yalnız −0/0 farkı yok sayılır).
 *  4. Bütçe: en kötü girdide işlem sayısı ve süre (≤ %60 × 500 000).
 *  5. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Plan;
use App\Core\Formul\Tanim;

$fxM = 'binekoto';
// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
// Plan değerleri (PHP Plan nesnesi / JS {sutunlar, satirlar}) aynı diziye çevrilir; tam sayılar float.
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if ($v instanceof Plan) {
        $v = ['sutunlar' => $v->sutunlar, 'satirlar' => $v->satirlar];
    }
    if (is_int($v)) {
        return (float) $v;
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
            return 'HATA: ' . $e->getMessage();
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
// Bütçe ölçümü: formülün karşıladığı girdilerde en çok işlem ve süre (döngülü tanım bütçesi 500 000, hedef ≤ %60)
$fxButce = static function (array $girdiler) use ($fxDerli): array {
    $enCok = 0;
    $sure = 0.0;
    foreach ($girdiler as $g) {
        $t0 = microtime(true);
        try {
            $enCok = max($enCok, Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku'])['islem']);
        } catch (App\Core\Formul\Hata | App\Core\Formul\DogrulamaHatasi) {
            // doğrulama / sınır dışı: ölçüme girmez
        }
        $sure = max($sure, microtime(true) - $t0);
    }
    return [$enCok, $sure];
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

use App\Tools\Binekoto\Calculator as FxBo;

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err): void {
        require __DIR__ . '/binekoto.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261207);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $fxT = FxBo::table(FxBo::defaultJson());
    $yillar = FxBo::yillar($fxT);
    $tutar = static fn (int $a, int $b): float => (float) ($R($a, $b) / 100); // form tutarları float (Num::parse)
    // Girdiler (Calculator::form'un hesapla'ya verdiği yapı): hesap yılı (tablo + 4 yıl), muaf / kiraya, kira (aylık/günlük, sınır çevresi, KDV istisnası),
    // amortisman (edinim yılı/ayı, maliyet sınır çevresi, ÖTV+KDV maliyete/gidere, ikinci el, ömür 1–50, yöntem), cari giderler (MTV dahil), gider oranı
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        $yil = $sec($yillar);
        $g = ['yil' => $yil, 'muaf' => $R(0, 6) === 0, 'kiraya' => $R(0, 8) === 0, 'kira' => null, 'amort' => null, 'cari' => null];
        if (isset($fxT[$yil]) && $R(0, 2) > 0) {
            $gunluk = $R(0, 2) === 0;
            $kiraAy = $R(1, 12);
            $s = $fxT[$yil]['kira'];
            $g['kira'] = ['tur' => $gunluk ? 'gunluk' : 'aylik', 'tutar' => $R(0, 3) ? $tutar(100, (int) ($s * 200)) : $sec([$s, $s + 0.01, $s - 0.01, 0.0, $s / 30]),
                'ay' => $gunluk ? 0 : $R(1, 12), 'gun' => $gunluk ? $R(1, 366) : 0, 'ayGun' => FxBo::ayGun($yil, $gunluk ? $kiraAy : 1),
                'kdv' => (float) $sec([20, 20, 10, 0, 1, 18, 100]), 'kdvIstisna' => $R(0, 3) === 0];
        }
        if ($R(0, 2) > 0) {
            $ey = $sec(array_keys($fxT));
            $s = $fxT[$ey];
            $g['amort'] = ['yil' => $ey, 'ay' => $R(1, 12), 'maliyet' => $R(0, 4) ? $tutar(100000, (int) ($s['amortVergili'] * 150)) : $sec([$s['amort'], $s['amort'] + 0.01, $s['amortVergili'], 0.01]),
                'otv' => $R(0, 2) ? $tutar(0, 200000000) : 0.0, 'kdv' => $R(0, 2) ? $tutar(0, 100000000) : 0.0, 'vergi' => $R(0, 1) ? 'maliyet' : 'gider',
                'ikinciEl' => $R(0, 4) === 0, 'omur' => $R(0, 4) ? 5 : $R(1, 50), 'yontem' => $R(0, 2) ? 'normal' : 'azalan'];
        }
        if ($R(0, 2) > 0 || ($g['kira'] === null && $g['amort'] === null)) {
            $c = [];
            foreach (array_keys(FxBo::CARI) as $k) {
                $c[$k] = $R(0, 2) ? $tutar(0, 50000000) : 0.0;
            }
            $g['cari'] = $c;
        }
        $fxGirdiler[] = ['g' => $g, 'oran' => (float) $sec([70, 70, 70, 50, 100, 0, 33.5])];
    }
    $fxHesap = static fn (array $x): Closure => static fn () => FxBo::hesapla($x['g'], $fxT, $x['oran']);
    // Calculator::formul ile aynı girdi eşlemesi
    $fxGirdi = static function (array $x) use ($fxT): array {
        $g = $x['g'];
        $k = $g['kira'];
        $a = $g['amort'];
        $cg = $g['cari'];
        $s = $a !== null ? $fxT[$a['yil']] : null;
        $cl = [];
        foreach ($cg === null ? [] : array_keys(FxBo::CARI) as $key) {
            $cl[] = ['kalem' => $key, 'tutar' => (float) ($cg[$key] ?? 0.0)];
        }
        return ['hesap_yili' => (float) $g['yil'], 'muaf' => $g['muaf'] ? 1.0 : 0.0, 'kiraya' => $g['kiraya'] ? 1.0 : 0.0,
            'kira_var' => $k === null ? 0.0 : 1.0, 'kira_gunluk' => ($k['tur'] ?? '') === 'gunluk' ? 1.0 : 0.0, 'kira_tutari' => (float) ($k['tutar'] ?? 0.0),
            'kira_ay_sayisi' => (float) ($k['ay'] ?? 0), 'kira_gun' => (float) ($k['gun'] ?? 0), 'kira_ay_gunu' => (float) ($k['ayGun'] ?? 0),
            'kira_kdv' => (float) ($k['kdv'] ?? 0.0), 'kdv_istisna' => !empty($k['kdvIstisna']) ? 1.0 : 0.0, 'kira_siniri' => $k !== null ? (float) $fxT[$g['yil']]['kira'] : 0.0,
            'amort_var' => $a === null ? 0.0 : 1.0, 'edinim_yili' => (float) ($a['yil'] ?? 0), 'edinim_ayi' => (float) ($a['ay'] ?? 0),
            'maliyet' => (float) ($a['maliyet'] ?? 0.0), 'otv' => (float) ($a['otv'] ?? 0.0), 'kdv' => (float) ($a['kdv'] ?? 0.0),
            'vergi_maliyete' => ($a['vergi'] ?? 'maliyet') === 'maliyet' ? 1.0 : 0.0, 'ikinci_el' => !empty($a['ikinciEl']) ? 1.0 : 0.0,
            'omur' => (float) ($a['omur'] ?? 0), 'yontem' => ($a['yontem'] ?? 'normal') === 'azalan' ? 'azalan' : 'normal',
            'otvkdv_siniri' => (float) ($s['otvkdv'] ?? 0.0), 'amort_siniri' => (float) ($s['amort'] ?? 0.0), 'amort_vergili_siniri' => (float) ($s['amortVergili'] ?? 0.0),
            'cari_var' => $cg === null ? 0.0 : 1.0, 'cari_giderler' => $cl, 'gider_orani' => $x['oran']];
    };
    $fxFormulGirdi = array_map($fxGirdi, $fxGirdiler);
    // Gerçekçi en kötü girdi: üç bölüm birden, 50 yıllık ömür (formdaki en uzun), azalan + kıst
    $fxEnKotu = [$fxGirdi(['oran' => 70.0, 'g' => ['yil' => 2026, 'muaf' => false, 'kiraya' => false,
        'kira' => ['tur' => 'gunluk', 'tutar' => 5000.0, 'ay' => 0, 'gun' => 366, 'ayGun' => 31, 'kdv' => 20.0, 'kdvIstisna' => false],
        'amort' => ['yil' => 2026, 'ay' => 12, 'maliyet' => 9000000.0, 'otv' => 5000000.0, 'kdv' => 2800000.0, 'vergi' => 'gider', 'ikinciEl' => true, 'omur' => 50, 'yontem' => 'azalan'],
        'cari' => array_fill_keys(array_keys(FxBo::CARI), 12345.67)]])];
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    foreach ($fxGirdiler as $i => $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if ($fxAnahtar($a) !== $fxAnahtar($b)) {
            $fxFark[] = [$g, $a, $b];
        }
        $fxKar += $fxFormulGirdi[$i] !== null && $fxKarsilar($fxFormulGirdi[$i]) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.9), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    $fxFG = array_values(array_filter($fxFormulGirdi, static fn (?array $g): bool => $g !== null));
    [$fxIslem, $fxSure] = $fxButce(array_merge($fxFG, $fxEnKotu));
    $eq("formül-{$fxM}: bütçe (en kötü girdi ≤ %60 × 500 000 işlem)", $fxIslem <= 300000, true);
    echo "BİLGİ: formül-{$fxM}: bütçe en çok {$fxIslem} işlem (%" . round($fxIslem / 5000, 1) . '), en uzun ' . round($fxSure * 1000, 1) . " ms.\n";
    // JS eşitliği parçalar hâlinde (bellek: plan çıktıları büyük; tam koşuda tepe bellek düşük kalsın)
    foreach (array_chunk(array_merge($fxFG, $fxEnKotu), 100) as $fxParca) {
        $fxJs($fxParca);
    }
    unset($fxFG, $fxFormulGirdi, $fxGirdiler, $fxParca);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
