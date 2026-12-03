<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: engelli — Engellilik indirimi (App\Tools\Engelli\Calculator::hesapla; formül Formulden::engelli, liste girdisi).
 *  1. app/tools/engelli/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/engelli.php) formül yayındayken aynen geçer (Calculator::hesapla ve ::form formülle çalışır).
 *  3. 650 rastgele girdi (12 ay ya da eksik/fazla ay, 0 / negatif / 1 milyar sınırı, derece ve başlangıç kenarları, derece tutarı ve parametre
 *     çeşitlemeleri): formülle = koddaki hesap, serialize düzeyinde (hata metni dahil; yalnız −0/0 eşit sayılır).
 *  4. Bütçe ölçümü (en kötü girdi: 12 ay, en yüksek dilimler) ve node varsa JS = PHP.
 */

$fxM = 'engelli';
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
        require __DIR__ . '/engelli.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261215);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $ep = App\Tools\Engelli\Calculator::params();
    $pG = static fn (): array => match ($R(0, 5)) {
        0 => ['asgari' => 33030.0, 'sgkIsci' => 14.0, 'issizlikIsci' => 1.0, 'tavan' => 297270.0, 'tutarlar' => App\Tools\Engelli\Calculator::VARSAYILAN_TUTARLAR] + $ep,
        1 => ['asgari' => $R(2000000, 6000000) / 100, 'tavan' => $R(0, 3) ? $R(10000000, 60000000) / 100 : 0.0,
            'tutarlar' => ['1' => (float) $R(0, 30000), '2' => $R(0, 2000000) / 100, '3' => 0.0]] + $ep,
        default => $ep,
    };
    $ayG = static fn (): float => match ($R(0, 12)) {
        0 => $sec([0.0, -0.01, 0.01, 999999999.99, 1e9, 33030.0, 297270.0]),
        1, 2, 3 => 0.0,
        4 => (float) $R(1, 999999999),
        default => $R(100000, 60000000) / 100,
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 650; $i++) {
        $n = $R(0, 25) ? 12 : $sec([11, 13, 0]);
        $tek = $R(0, 1) === 1;
        $b = $ayG();
        $brutler = $tek ? array_fill(0, $n, $b > 0 ? $b : 50000.0) : array_map(static fn () => $ayG(), range(1, max(1, $n)));
        if ($n === 0) {
            $brutler = [];
        }
        $fxGirdiler[] = ['brutler' => $brutler, 'derece' => $R(0, 20) ? $R(1, 3) : $sec([0, 4]), 'baslangic' => $R(0, 20) ? $R(1, 12) : $sec([0, 13]), 'p' => $pG()];
    }
    $fxHesap = static fn (array $x): Closure => static fn (): array => App\Tools\Engelli\Calculator::hesapla($x['brutler'], $x['derece'], $x['baslangic'], $x['p']);
    $fxGirdi = static fn (array $x): array => ['aylik_brutler' => array_map(static fn (float $b): array => ['brut' => $b], $x['brutler']), 'derece' => (float) $x['derece'],
        'baslangic' => (float) $x['baslangic'], 'tutar_1' => (float) $x['p']['tutarlar']['1'], 'tutar_2' => (float) $x['p']['tutarlar']['2'], 'tutar_3' => (float) $x['p']['tutarlar']['3'],
        'asgari' => (float) $x['p']['asgari'], 'sgk_isci_orani' => (float) $x['p']['sgkIsci'], 'issizlik_isci_orani' => (float) $x['p']['issizlikIsci'], 'sgk_tavani' => (float) $x['p']['tavan']];
    $fxFormulGirdi = array_map($fxGirdi, $fxGirdiler);
    // Gerçekçi en kötü girdi: 12 ay, en yüksek dilim (%40) ve SGK tavanı üstü
    $fxEnKotu = [$fxGirdi(['brutler' => array_fill(0, 12, 999999999.99), 'derece' => 1, 'baslangic' => 1, 'p' => $ep])];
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
    // Form yolu (JS kapalı): Calculator::form da formülle aynı
    $fxFormFark = [];
    foreach ([['brut' => '50.000,00'], ['mod' => 'aylik', 'b7' => '50.000', 'b12' => '1.000,5'], ['brut' => '0'], ['brut' => '5x'], ['brut' => '40000', 'derece' => '3', 'baslangic' => '6']] as $q) {
        [$a, $b] = $fxIkiYol(static fn (): array => App\Tools\Engelli\Calculator::form($q, $ep));
        if ($a !== $b) {
            $fxFormFark[] = $q;
        }
    }
    $eq("formül-{$fxM}: form yolu formül = kod", $fxFormFark, []);
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.9), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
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
