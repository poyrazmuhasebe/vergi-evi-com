<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: harcirah (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Harcırah: kamu (gece planı ≤180 satır, konaklama oranı işlev + plan, dönem dökümü sırala + grupla "son:") ve özel sektör (tablo_bul_alt).
 *  1. app/tools/harcirah/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/harcirah.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları, değişmiş/sırasız/tekrarlı oranlı parametreler dahil) formülle hesap = koddaki hesap,
 *     bit düzeyinde (serialize; yalnız −0 = 0; hata metni dahil).
 *  4. İşlem bütçesi ölçümü (180 gece); node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Plan;
use App\Core\Formul\Tanim;

$fxM = 'harcirah';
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
use App\Tools\Harcirah\Harcirah as Hr;

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/harcirah.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261235);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $hp = ['gundelik' => ['a1' => 925.0, 'a2' => 900.0, 'b1' => 890.0, 'b2' => 880.0, 'b3' => 870.0, 'b4' => 860.0, 'b5' => 850.0],
        'konaklama' => [[10, 160.0], [90, 50.0], [180, 40.0]],
        'basamaklar' => [[40762.28, 900.0], [40478.69, 890.0], [37957.87, 880.0], [33546.43, 870.0], [27236.51, 860.0], [0.0, 850.0]]];
    $fxGirdiler = [];
    for ($i = 0; $i < 1000; $i++) {
        $p = $hp;
        if (!$R(0, 3)) { // değişmiş parametreler: sırasız / tekrarlı oranlı konaklama tablosu, eksik/sıfır gündelik, farklı basamaklar
            $p['konaklama'] = array_map(static fn () => [$R(0, 200), (float) $sec([160, 50, 40, 100, 0, 33.3])], range(1, $R(0, 5)));
            $p['gundelik'][$sec(array_keys($p['gundelik']))] = $sec([0.0, 1234.56, -5.0]);
            $p['basamaklar'] = array_map(static fn () => [$R(0, 5000000) / 100, (float) $R(500, 1000)], range(1, $R(0, 6)));
            usort($p['basamaklar'], static fn (array $a, array $b): int => $b[0] <=> $a[0]);
        }
        if ($R(0, 1)) {
            $gun = $R(0, 15) ? $R(1, 180) : $sec([0, 181, 180, 90, 91, -1]);
            $fxGirdiler[] = ['mod' => 'kamu', 'grup' => $R(0, 20) ? $sec(array_keys(Hr::GRUPLAR)) : 'x', 'gun' => $gun, 'gece' => $R(0, 15) ? $R(0, max(0, $gun)) : $sec([0, $gun + 1, -1]),
                'otel' => $R(0, 9) ? $R(0, 300000) / 100 : $sec([0.0, -1.0, 1e6, 1e6 + 0.01, 425.0, 1360.0]), 'yol' => $R(0, 9) ? $R(0, 1000000) / 100 : $sec([0.0, -1.0, 1e8, 1e8 + 1]), 'p' => $p];
        } else {
            $fxGirdiler[] = ['mod' => 'ozel', 'brut' => $R(0, 9) ? $R(1, 10000000) / 100 : $sec([0.0, -1.0, 1e8, 1e8 + 1, 40762.28, 27236.51, 0.01]),
                'odenen' => $R(0, 9) ? $R(1, 300000) / 100 : $sec([0.0, 1e6, 1e6 + 1, 900.0]), 'gun' => $R(0, 15) ? $R(1, 366) : $sec([0, 367]), 'p' => $p];
        }
    }
    $fxHesap = static fn (array $g): Closure => $g['mod'] === 'kamu'
        ? static fn () => Hr::kamu($g['grup'], $g['gun'], $g['gece'], $g['otel'], $g['yol'], $g['p'])
        : static fn () => Hr::ozel($g['brut'], $g['odenen'], $g['gun'], $g['p']);
    // Harcirah::formul ile aynı formül girdisi
    $fxGirdi = static fn (array $g): array => ['mod' => $g['mod'], 'grup' => $g['grup'] ?? 'b5', 'gundelik' => (float) ($g['mod'] === 'kamu' ? ($g['p']['gundelik'][$g['grup']] ?? 0.0) : 0.0),
        'gun' => (float) $g['gun'], 'gece' => (float) ($g['gece'] ?? 0), 'otel' => $g['otel'] ?? 0.0, 'yol' => $g['yol'] ?? 0.0, 'brut' => $g['brut'] ?? 0.0, 'odenen' => $g['odenen'] ?? 0.0,
        'konaklama' => array_map(static fn (array $r): array => ['son' => $r[0], 'oran' => $r[1]], $g['p']['konaklama']),
        'basamaklar' => array_map(static fn (array $r): array => ['alt' => $r[0], 'tutar' => $r[1]], $g['p']['basamaklar'])];
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    $fxFormulGirdi = [];
    foreach ($fxGirdiler as $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if (serialize($fxSifir($a)) !== serialize($fxSifir($b))) { // serialize: tür ve anahtar sırası dahil bit düzeyinde (yalnız −0 = 0)
            $fxFark[] = [$g, $a, $b];
        }
        $fg = $fxGirdi($g);
        $fxFormulGirdi[] = $fg;
        $fxKar += $fxKarsilar($fg) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.85), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    // En kötü gerçekçi durum: 180 gün / 180 gece
    $fxButce([...$fxFormulGirdi, $fxGirdi(['mod' => 'kamu', 'grup' => 'a1', 'gun' => 180, 'gece' => 180, 'otel' => 5000.0, 'yol' => 10.0, 'p' => $hp])]);
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
