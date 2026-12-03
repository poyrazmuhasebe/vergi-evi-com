<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: gunfarki (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Tarih ve gün farkı: gün/hafta farkı, tam takvim ayı (ay_farkı) + artan gün, gün/hafta/ay/yıl ekleme (ay sonu kırpma), haftanın günü.
 *  1. app/tools/gunfarki/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/gunfarki.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni dahil; yalnız −0/0 farkı yok sayılır).
 *  4. Bütçe ölçümü (en kötü girdi ≤ %60) ve node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Gunfarki\Calculator as Gf;

$fxM = 'gunfarki';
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
        require __DIR__ . '/gunfarki.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261203);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    // Tarihler: ay sonu, 29 Şubat, aralık uçları (1900/2200), aralık dışı, takvimde olmayan gün, bozuk metin
    $tarihG = static function () use ($R, $sec): string {
        if (!$R(0, 25)) {
            return $sec(['1899-12-31', '2201-01-01', '2026-02-30', '2025-02-29', 'abc', '', '2026-13-01', '1900-01-01', '2200-12-31', '2200-12-30']);
        }
        $y = $R(0, 6) ? $R(1990, 2040) : $R(1900, 2200);
        $m = $R(1, 12);
        $son = (int) date('t', mktime(0, 0, 0, $m, 1, ($y % 4 === 0 && ($y % 100 !== 0 || $y % 400 === 0)) ? 2004 : 2003));
        return sprintf('%04d-%02d-%02d', $y, $m, $R(0, 3) ? $R(1, 28) : min($son, $sec([29, 30, 31, $son])));
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        if ($R(0, 1)) {
            $fxGirdiler[] = ['mod' => 'fark', 'bas' => $tarihG(), 'bit' => $tarihG(), 'dahil' => (bool) $R(0, 1)];
        } else {
            $birim = $sec(['gun', 'hafta', 'ay', 'yil', 'x']);
            $az = Gf::AZAMI[$birim] ?? 110000;
            $fxGirdiler[] = ['mod' => 'ekle', 'tarih' => $tarihG(), 'yon' => $sec([1, -1, 5]), 'birim' => $birim,
                'miktar' => $R(0, 15) ? ($R(0, 2) ? $R(0, 40) : $R(0, $az)) : $sec([-1, 0, $az, $az + 1, 999999])];
        }
    }
    $fxHesap = static fn (array $x): Closure => $x['mod'] === 'fark'
        ? static fn () => Gf::fark($x['bas'], $x['bit'], $x['dahil'])
        : static fn () => Gf::ekle($x['tarih'], $x['yon'], $x['miktar'], $x['birim']);
    // Calculator::fark / ekle ile aynı girdi eşlemesi
    $yer = '2000-01-01';
    $isoG = static fn (string $s): ?string => Gf::gunNo($s) === null ? null : Gf::iso(Gf::gunNo($s));
    $fxFormulGirdi = array_map(static function (array $x) use ($yer, $isoG): array {
        if ($x['mod'] === 'fark') {
            $a = $isoG($x['bas']);
            $b = $isoG($x['bit']);
            return ['mod' => 'fark', 'bas' => $a ?? $yer, 'bas_gecerli' => $a === null ? 0.0 : 1.0, 'bit' => $b ?? $yer, 'bit_gecerli' => $b === null ? 0.0 : 1.0,
                'dahil' => $x['dahil'] ? 1.0 : 0.0, 'tarih' => $yer, 'tarih_gecerli' => 0.0, 'yon' => 1.0, 'miktar' => 0.0, 'birim' => 'gun'];
        }
        $t = $isoG($x['tarih']);
        return ['mod' => 'ekle', 'bas' => $yer, 'bas_gecerli' => 0.0, 'bit' => $yer, 'bit_gecerli' => 0.0, 'dahil' => 0.0, 'tarih' => $t ?? $yer,
            'tarih_gecerli' => $t === null ? 0.0 : 1.0, 'yon' => $x['yon'] < 0 ? -1.0 : 1.0, 'miktar' => (float) $x['miktar'],
            'birim' => isset(Gf::BIRIMLER[$x['birim']]) ? $x['birim'] : 'gun'];
    }, $fxGirdiler);
    $fxN = count($fxGirdiler);
    $fxFark = [];
    foreach ($fxGirdiler as $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if ($fxAnahtar($a) !== $fxAnahtar($b)) {
            $fxFark[] = [$g, $a, $b];
        }
    }
    $fxKar = count(array_filter($fxFormulGirdi, $fxKarsilar));
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.85), true);
    // sorgu(): formül doğrulamasının alan anahtarı hatalı alanı bildirir
    $eq("formül-{$fxM}: sorgu hata alanı", [Gf::sorgu(['mod' => 'ekle', 'tarih' => '2026-01-01', 'miktar' => '1,5', 'birim' => 'gun'])['hataAlan'],
        Gf::sorgu(['mod' => 'fark', 'bas' => '2026-01-01', 'bit' => 'x'])['hataAlan']], [['miktar'], ['bit']]);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    $fxButce($fxFormulGirdi);
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
