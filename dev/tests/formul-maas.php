<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: maas — Brütten nete 12 aylık bordro (App\Tools\Maas\Formulden::maas / Bordro::yil). dev/test-araclar.php yükler.
 *  1. app/tools/maas/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/maas.php) formül yayındayken aynen geçer.
 *  3. 700 rastgele girdi (brüt/zam/puan kenarları, parametre çeşitlemeleri): tool.php akışı formülle = koddaki Bordro::yil, serialize düzeyinde
 *     (12 satır + toplamlar; hata metni dahil; yalnız −0/0 eşit sayılır).
 *  4. Bütçe ölçümü (en kötü girdi) ve node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

$fxM = 'maas';
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;

// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    if (is_float($v) && $v == 0.0) {
        return 0.0; // yalnız işaretli sıfır (−0 → 0) eşitlenir
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
};
// Bit düzeyinde karşılaştırma anahtarı: serialize (tür ve tam ondalık gösterim dahil); yalnız −0/0 eşit sayılır
$fxBit = static function (mixed $v) use (&$fxBit): mixed {
    if (is_float($v) && $v == 0.0) {
        return 0.0;
    }
    return is_array($v) ? array_map($fxBit, $v) : $v;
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
Arac::flush();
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
// İki yol: yayındaki formül ve koddaki (yedek) hesap; serialize düzeyinde, hata metni (ve formül doğrulamasının alanı değil, yalnız metni) dahil
$fxIkiYol = static function (callable $hesap) use ($fxBit): array {
    $sonuc = static function () use ($hesap, $fxBit): string {
        try {
            return serialize($fxBit($hesap()));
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
// JS (node) eşitliği: aynı formül girdilerinde Formul.calistir = Tanim::calistir (plan/kayıt JSON biçiminde, bit düzeyinde) + testler
$fxJson = static fn (mixed $v): mixed => json_decode((string) json_encode($v, JSON_PRESERVE_ZERO_FRACTION), true);
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $fxJson, $eq): void {
    $girdiler = array_values(array_filter($girdiler, static fn (array $g): bool => json_encode($g) !== false));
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
    $eq("formül-{$fxM}: JS " . count($girdiler) . ' girdi = PHP (bit düzeyinde)', array_slice($fark, 0, 2), []);
    echo "BİLGİ: formül-{$fxM}: JS = PHP " . count($girdiler) . ' girdi, fark ' . count($fark) . ".\n";
};

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/maas.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261211);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $bp = App\Tools\Maas\Bordro::params();
    // Parametre çeşitlemeleri: yerel ayar, doğrulanmış 2026 işveren oranları, farklı asgari ücret / tavan / damga
    $pG = static fn (): array => match ($R(0, 5)) {
        0 => ['sgkIsveren' => 21.75, 'issizlikIsveren' => 2.0] + $bp,
        1 => ['asgari' => $R(2000000, 6000000) / 100, 'tavan' => $R(0, 3) ? $R(10000000, 60000000) / 100 : 0.0, 'damgaBinde' => $sec([7.59, 0.0, 10.0])] + $bp,
        default => $bp,
    };
    $tutarG = static fn (): float => match ($R(0, 9)) {
        0 => $sec([0.0, -5.0, 0.01, 0.005, 1e8, 1e8 + 0.01, 99999999.99, 33030.0, 33029.99, 297270.0, 297270.01, 1e9]),
        1, 2 => $R(1, 3500000) / 100,
        3 => (float) $R(300000, 100000000),
        default => $R(2000000, 40000000) / 100,
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 700; $i++) {
        $p = $pG();
        $zamAy = $R(0, 2) ? 0 : $R(0, 12);
        $fxGirdiler[] = ['brut' => $tutarG(), 'zam_ay' => $zamAy, 'zam_brut' => $zamAy >= 2 && $R(0, 5) ? $tutarG() : null,
            'puan' => $R(0, 4) ? $sec([0.0, 5.0, 2.0, (float) $p['tesvikPuani']]) : $R(0, (int) ($p['sgkIsveren'] * 100)) / 100, 'p' => $p];
    }
    // tool.php ile aynı akış: formül (Formulden::maas) ya da koddaki Bordro::yil
    $fxHesap = static fn (array $x): Closure => static function () use ($x): array {
        $brutler = array_fill(0, 12, $x['brut']);
        if ($x['zam_brut'] !== null) {
            for ($i = $x['zam_ay'] - 1; $i < 12; $i++) {
                $brutler[$i] = $x['zam_brut'];
            }
        }
        return App\Tools\Maas\Formulden::maas($x['brut'], $x['zam_ay'], $x['zam_brut'], $x['puan'], $x['p'])
            ?? App\Tools\Maas\Bordro::yil($brutler, $x['p'], $x['puan']);
    };
    $fxGirdi = static fn (array $x): array => ['aylik_brut' => $x['brut'], 'zam_ay' => (float) $x['zam_ay'], 'zamli_brut' => $x['zam_brut'] ?? 0.0,
        'zam_girildi' => $x['zam_brut'] === null ? 0.0 : 1.0, 'puan' => $x['puan']] + App\Tools\Maas\Formulden::parametreler($x['p'])
        + ['karsilastir' => 0.0, 'zam_tipi' => 'brut', 'zam_orani' => 0.0, 'zam_tutari' => 0.0];
    $fxFormulGirdi = array_map($fxGirdi, $fxGirdiler);
    // Gerçekçi en kötü girdi: Şubat zammı, tavan üstü (12 satır plan; arama yok)
    $fxEnKotu = [$fxGirdi(['brut' => 99999999.99, 'zam_ay' => 2, 'zam_brut' => 99999999.99, 'puan' => 5.0, 'p' => $bp])];
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    foreach ($fxGirdiler as $i => $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if ($a !== $b) {
            $fxFark[] = [$g, substr($a, 0, 300), substr($b, 0, 300)];
        }
        $fxKar += $fxKarsilar($fxFormulGirdi[$i]) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.9), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    // Kip: maaş zammı karşılaştırması (App\Tools\Maas\Zam::hesapla) — formül (karsilastir = 1) = koddaki hesap (iki Bordro::yil)
    $zkGirdiler = [];
    for ($i = 0; $i < 400; $i++) {
        $tip = $R(0, 25) ? $sec(['oran', 'oran', 'tutar', 'brut']) : $sec(['yuzde', '']);
        $brut = $tutarG();
        $deger = match ($tip) {
            'oran' => $R(0, 9) ? $R(1, 10000) / 100 : $sec([0.0, -1.0, 1000.0, 1000.01, 0.005, 999.99]),
            'tutar' => $R(0, 9) ? $R(1, 5000000) / 100 : $sec([0.0, -5.0, 1e8, 0.01]),
            'brut' => $R(0, 9) ? $brut + $R(0, 5000000) / 100 : $sec([$brut, $brut - 0.01, 0.0, 1e8, 1e8 + 0.01]),
            default => 10.0,
        };
        $zkGirdiler[] = ['brut' => $brut, 'ay' => $R(0, 12) ? $R(1, 12) : $sec([0, 13, -1]), 'tip' => $tip, 'deger' => $deger,
            'puan' => $R(0, 4) ? $sec([0.0, 5.0, 2.0]) : $R(0, 2175) / 100, 'p' => $pG()];
    }
    $zkFormulGirdi = array_map(static fn (array $x): array => ['aylik_brut' => $x['brut'], 'zam_ay' => (float) $x['ay'], 'zamli_brut' => $x['tip'] === 'brut' ? $x['deger'] : 0.0,
        'zam_girildi' => 0.0, 'puan' => $x['puan']] + App\Tools\Maas\Formulden::parametreler($x['p'])
        + ['karsilastir' => 1.0, 'zam_tipi' => $x['tip'], 'zam_orani' => $x['tip'] === 'oran' ? $x['deger'] : 0.0, 'zam_tutari' => $x['tip'] === 'tutar' ? $x['deger'] : 0.0], $zkGirdiler);
    $zkFark = [];
    $zkKar = 0;
    foreach ($zkGirdiler as $i => $x) {
        [$a, $b] = $fxIkiYol(static fn () => App\Tools\Maas\Zam::hesapla($x['brut'], $x['ay'], $x['tip'], $x['deger'], $x['puan'], $x['p']));
        if ($a !== $b) {
            $zkFark[] = [array_diff_key($x, ['p' => 1]), substr($a, 0, 300), substr($b, 0, 300)];
        }
        $zkKar += $fxKarsilar($zkFormulGirdi[$i]) ? 1 : 0;
    }
    $eq("formül-{$fxM}: zam kipi " . count($zkGirdiler) . ' rastgele girdide formül = koddaki hesap', array_slice($zkFark, 0, 2), []);
    $eq("formül-{$fxM}: zam kipi girdilerinin çoğunu formül karşılar", $zkKar >= (int) (count($zkGirdiler) * 0.9), true);
    echo "BİLGİ: formül-{$fxM}: zam kipi " . count($zkGirdiler) . " rastgele girdi, {$zkKar} tanesi formülle, fark " . count($zkFark) . ".\n";
    // Gerçekçi en kötü zam girdisi: Ocak zammı, tavan üstü (iki 12 satırlık plan)
    $fxEnKotu[] = ['aylik_brut' => 90000000.0, 'zam_ay' => 1.0, 'zamli_brut' => 0.0, 'zam_girildi' => 0.0, 'puan' => 5.0] + App\Tools\Maas\Formulden::parametreler($bp)
        + ['karsilastir' => 1.0, 'zam_tipi' => 'oran', 'zam_orani' => 10.0, 'zam_tutari' => 0.0];
    $fxFormulGirdi = array_merge($fxFormulGirdi, $zkFormulGirdi);
    [$fxIslem, $fxSure] = $fxButce(array_merge(array_slice($fxFormulGirdi, 0, 150), $fxEnKotu));
    $eq("formül-{$fxM}: bütçe (en kötü girdi ≤ %60 × 500 000 işlem)", $fxIslem <= 300000, true);
    echo "BİLGİ: formül-{$fxM}: bütçe en çok {$fxIslem} işlem (%" . round($fxIslem / 5000, 1) . '), en uzun ' . round($fxSure * 1000, 1) . " ms.\n";
    $fxJs(array_merge($fxFormulGirdi, $fxEnKotu));
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
