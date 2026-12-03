<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: smmmucret (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * SMMM ücret tarifesi: il/satır tabloları tanımda, tarife ücreti + KDV + stopaj oranı koddan girdi; ilave/indirim seçimleri 1/0.
 *  1. app/tools/smmmucret/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/smmmucret.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları dahil) formülle hesap = koddaki hesap, bit düzeyinde (serialize; yalnız −0 = 0; hata metni dahil).
 *  4. İşlem bütçesi ölçümü; node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Plan;
use App\Core\Formul\Tanim;

$fxM = 'smmmucret';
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
use App\Tools\Smmmucret\Calculator as Sm;

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/smmmucret.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261232);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $T0 = json_decode(require dirname(__DIR__, 2) . '/app/tools/smmmucret/tarife.php', true);
    $iller = array_keys(Sm::iller());
    $satirlar = array_keys(Sm::SATIRLAR);
    $fxGirdiler = [];
    for ($i = 0; $i < 1000; $i++) {
        $T = $T0;
        if (!$R(0, 9)) { // panelden değişmiş / bozuk tarife
            $T[$sec($satirlar)] = $R(0, 1) ? [[1]] : array_fill(0, 4, array_fill(0, 5, $R(100, 999999) / 100));
        }
        $fxGirdiler[] = [
            'il' => $R(0, 25) ? $sec($iller) : $sec(['Atlantis', '', 'istanbul']),
            'satir' => $R(0, 25) ? $sec($satirlar) : $sec(['xx', '']),
            'isci' => $R(0, 15) ? $R(0, 4) : $sec([-1, 5, 9]),
            'sube' => $R(0, 2) ? 0 : ($R(0, 9) ? $R(1, 6) : $sec([-1, 99, 100])),
            'nufus' => $R(0, 2) ? 0 : ($R(0, 9) ? $sec([5, 10, 20, 35]) : $sec([7, -1, 1])),
            'ilave' => array_values(array_filter(array_merge(array_keys(Sm::ILAVELER), ['xx']), static fn ($k) => $k === 'xx' ? !$R(0, 40) : !$R(0, 3))),
            'indirim' => array_values(array_filter(array_merge(array_keys(Sm::INDIRIMLER), ['yy']), static fn ($k) => $k === 'yy' ? !$R(0, 40) : !$R(0, 4))),
            'stopaj' => (bool) $R(0, 1), 'T' => $T, 'kdv' => $R(0, 4) ? 20.0 : $R(0, 9999) / 100, 'so' => $R(0, 4) ? 20.0 : $R(0, 9999) / 100,
            'uye' => $R(0, 3) ? $R(0, 400) : $sec([-1, 0, 50, 51, 1000000, 1000001]),
        ];
    }
    $fxHesap = static fn (array $g): Closure => static fn () => Sm::hesap($g['il'], $g['satir'], $g['isci'], $g['sube'], $g['nufus'], $g['ilave'], $g['indirim'], $g['stopaj'], $g['T'], $g['kdv'], $g['so'], $g['uye']);
    // Calculator::formul ile aynı formül girdisi
    $fxGirdi = static function (array $g): array {
        $grup = Sm::iller()[$g['il']] ?? null;
        $taban = null;
        if ($grup !== null && isset(Sm::SATIRLAR[$g['satir']])) {
            $taban = str_starts_with($g['satir'], 'basit_') ? $g['T'][$g['satir']][$grup - 1] ?? null : $g['T'][$g['satir']][$grup - 1][$g['isci']] ?? null;
        }
        $tv = is_int($taban) || is_float($taban);
        $o = ['il' => $g['il'], 'satir' => $g['satir'], 'isci' => (float) $g['isci'], 'sube' => (float) $g['sube'], 'nufus' => (float) $g['nufus'], 'uye' => (float) $g['uye']];
        foreach (array_keys(Sm::ILAVELER) as $k) {
            $o['ilave_' . $k] = in_array($k, $g['ilave'], true) ? 1.0 : 0.0;
        }
        foreach (array_keys(Sm::INDIRIMLER) as $k) {
            $o['indirim_' . $k] = in_array($k, $g['indirim'], true) ? 1.0 : 0.0;
        }
        return $o + ['ilave_gecersiz' => in_array('xx', $g['ilave'], true) ? 1.0 : 0.0, 'indirim_gecersiz' => in_array('yy', $g['indirim'], true) ? 1.0 : 0.0,
            'stopaj_istendi' => $g['stopaj'] ? 1.0 : 0.0, 'taban' => $tv ? (float) $taban : 0.0, 'taban_var' => $tv ? 1.0 : 0.0, 'kdv_orani' => $g['kdv'], 'stopaj_orani' => $g['so']]
            + Sm::ISLEM_BOS;
    };
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    $fxFormulGirdi = [];
    foreach ($fxGirdiler as $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if (serialize($fxSifir($a)) !== serialize($fxSifir($b))) { // serialize: tür ve anahtar sırası dahil bit düzeyinde (yalnız −0 = 0)
            $fxFark[] = [$g['il'], $g['satir'], $a, $b];
        }
        $fg = $fxGirdi($g);
        $fxFormulGirdi[] = $fg;
        $fxKar += $fxKarsilar($fg) ? 1 : 0;
    }
    // İşlem kipi (Tablo II, III, Ek-2): ≥ 800 rastgele + kenar girdide formül = Calculator::islemKod (hata metni dahil); JS'e de eklenir
    $smKalem = array_keys(Sm::islemVeri()['kalemler']);
    $smIpar = Sm::islemParams();
    $smTutar = static fn (): float => match ($R(0, 12)) {
        0 => $sec([-1.0, 0.0, 0.01, 1e15, 1e15 + 1, 33017341.0, 33017340.99, 660496659.0, 25969438.0, 155854485.0, 44026698.0, 6533414.0]),
        1, 2 => $R(1, 5000000) / 100,
        3, 4 => (float) $R(1, 900000000),
        default => $R(1, 999999999) / $sec([1, 7, 100]),
    };
    $smIslemFark = [];
    $smIslemKar = 0;
    for ($i = 0; $i < 900; $i++) {
        $kal = $R(0, 30) ? $sec($smKalem) : $sec(['XX', '']);
        $ig = Sm::islemGirdi($R(0, 30) ? $sec($iller) : 'Atlantis', $R(0, 3) ? $sec($satirlar) : $sec(['', 'xx', 'basit_iscili', 'serbest_meslek']), $kal,
            $R(0, 4) ? (float) $R(1, 200) : $sec([0.0, -1.0, 0.5, 96.0, 97.0, 100000.0, 100001.0]), $smTutar(), $R(0, 3) ? $smTutar() : -1.0, (bool) $R(0, 1),
            (bool) $R(0, 1), array_values(array_filter(['ilce', 'ilkiki', 'engelli', 'yolcu', 'gayrifaal'], static fn ($k) => $k === 'gayrifaal' ? !$R(0, 40) : !$R(0, 3))),
            (bool) $R(0, 1), $R(0, 4) ? 20.0 : $R(0, 9999) / 100, $R(0, 4) ? 20.0 : $R(0, 9999) / 100);
        if (!$R(0, 4)) {
            $ig['indirim_yolcu'] = 1.0; // ham girdi: bilanço dışı satırda Not 4.6'yı formül ve islemKod da süzmeli (denetim Y2-B M1)
        }
        [$a, $b] = $fxIkiYol(static fn () => Sm::islemHesap($ig, $smIpar));
        if (serialize($fxSifir($a)) !== serialize($fxSifir($b))) {
            $smIslemFark[] = [$ig, $a, $b];
        }
        $smIslemKar += $fxKarsilar($ig) ? 1 : 0;
        $fxFormulGirdi[] = $ig;
    }
    $eq("formül-{$fxM}: işlem kipi 900 rastgele girdide formül = koddaki hesap", array_slice($smIslemFark, 0, 2), []);
    $eq("formül-{$fxM}: işlem kipi girdilerinin çoğunu formül karşılar", $smIslemKar >= 800, true);
    foreach ([['kip' => 'islem', 'il' => 'Hakkari', 'kalem' => 'III-2-D-b', 'ayni' => '1', 'stopaj' => '1'], ['kip' => 'islem', 'il' => 'Bursa', 'kalem' => 'EK2-11', 'matrah' => '60.000.000', 'matrah2' => '10.000.000'],
        ['kip' => 'islem', 'il' => 'Bursa', 'kalem' => 'III-5', 'matrah' => 'x'], ['kip' => 'islem', 'il' => 'Van', 'kalem' => 'III-1-D', 'iind' => ['ilce', 'yolcu']]] as $q) {
        [$a, $b] = $fxIkiYol(static fn () => Sm::islemSorgu($q, true));
        $eq("formül-{$fxM}: işlem sorgusu formül = kod (" . ($q['kalem'] ?? '') . ')', serialize($a), serialize($b));
    }
    echo "BİLGİ: formül-{$fxM}: işlem kipi 900 rastgele girdi, {$smIslemKar} tanesi formülle, fark " . count($smIslemFark) . ".\n";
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
