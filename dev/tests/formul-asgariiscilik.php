<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: asgariiscilik (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * SGK asgari işçilik: ruhsat listesi (liste girdisi + plan), birim maliyet tablosu taraması ve çok yıllı ortalama (işlev + plan), sonra-doğrulaması.
 *  1. app/tools/asgariiscilik/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Aracın testi (dev/tests/asgariiscilik.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde formülle hesap = koddaki hesap, bit düzeyinde (serialize; hata metni ve alanı dahil; yalnız −0/0 farkı yok sayılır).
 *  4. Bütçe ölçümü (en kötü girdi ≤ %60) ve node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Asgariiscilik\Calculator;


$fxM = 'asgariiscilik';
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
        require __DIR__ . '/asgariiscilik.php'; // aracın testleri, formül açıkken
    })();
    mt_srand(20261204);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $tarihG = static fn (int $y1, int $y2): string => sprintf('%04d-%02d-%02d', $R($y1, $y2), $R(1, 12), $R(1, 28));
    $sayi = static fn (float $tipik) => $R(0, 20) ? $tipik : $sec([-1.0, 0.0, 1e13, 1e13 + 1, NAN, INF, 0.01]);
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        $tur = $R(0, 4) ? 'ozel' : 'ihale';
        $bas = $R(0, 3) ? $tarihG(2026, 2026) : $tarihG($R(0, 30) ? 2018 : 1900, 2027);
        $bit = $R(0, 8) ? $tarihG((int) substr($bas, 0, 4), min(2200, (int) substr($bas, 0, 4) + $sec([0, 0, 1, 2, 3]))) : $tarihG(1990, 2200);
        $rows = [];
        if ($tur === 'ozel') {
            for ($k = $R($R(0, 15) ? 1 : 0, 3); $k > 0; $k--) {
                $rows[] = ['alan' => (float) $R(1, 50000) / $sec([1, 1, 10]), 'sinif' => $sec(Calculator::SINIFLAR),
                    'oran' => $sec([6.0, 7.0, 7.3, 9.0, 10.0, 12.0, (float) $R(1, 1000) / 10]), 'bm' => $R(0, 5) ? 0.0 : (float) $R(1, 200000)];
            }
        }
        $fxGirdiler[] = ['tur' => $R(0, 40) ? $tur : 'x', 'durum' => $R(0, 40) ? $sec(['normal', 'bildirimsiz']) : 'y', 'bas' => $bas, 'bit' => $bit,
            'ruhsatlar' => $rows, 'hakedis' => $tur === 'ihale' ? $sayi((float) $R(1, 1000000000)) : 0.0,
            'ioran' => $tur === 'ihale' ? $sayi($sec([6.0, 9.0, 12.0, 100.0, 101.0, 0.0])) : 0.0, 'bildirilen' => $sayi($R(0, 3) ? 0.0 : (float) $R(0, 100000000))];
    }
    $fxHesap = static fn (array $g): Closure => static fn () => Calculator::hesapla($g);
    $sn = static fn (float $x): float => is_finite($x) ? $x : -1.0;
    $fxFormulGirdi = array_map(static fn (array $g): array => ['tur' => $g['tur'], 'durum' => $g['durum'], 'baslangic' => $g['bas'], 'bitis' => $g['bit'],
        'ruhsatlar' => $g['ruhsatlar'], 'hakedis' => $sn($g['hakedis']), 'ihale_oran' => $sn($g['ioran']), 'bildirilen' => $sn($g['bildirilen'])], $fxGirdiler);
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
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.95), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    // Bütçe: en kötü gerçekçi girdi (3 ruhsat, 30 yıllık iş × tablo taraması) dahil
    $enKotu = ['tur' => 'ozel', 'durum' => 'normal', 'baslangic' => '1996-01-01', 'bitis' => '2026-12-31', 'hakedis' => 0.0, 'ihale_oran' => 0.0, 'bildirilen' => 0.0,
        'ruhsatlar' => [['alan' => 1.0, 'sinif' => 'V-E', 'oran' => 9.0, 'bm' => 0.0], ['alan' => 1.0, 'sinif' => 'V-E', 'oran' => 9.0, 'bm' => 0.0], ['alan' => 1.0, 'sinif' => 'V-E', 'oran' => 9.0, 'bm' => 0.0]]];
    $fxButce(array_merge($fxFormulGirdi, [$enKotu, array_merge($enKotu, ['baslangic' => '2023-01-01', 'bitis' => '2026-12-31', 'ruhsatlar' => array_fill(0, 3, ['alan' => 1.0, 'sinif' => 'III-B', 'oran' => 9.0, 'bm' => 0.0])])]));
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
