<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: tapuharci (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Harç: belge/süre/sınıf/neden seçimleri (geçersizler dahil), adet (sınır dışı dahil) ve ≥3 ondalıklı parametreler (PHP round ön yuvarlaması).
 *  1. app/tools/harc/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/harc.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları dahil) formülle hesap = koddaki hesap, bit düzeyinde (hata metni ve kodu dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;

$fxM = 'harc';
// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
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
// JS (node) eşitliği: aynı formül girdilerinde Formul.calistir = Tanim::calistir (bit düzeyinde) + testler
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $eq): void {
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

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/harc.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261216);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $V = App\Tools\Harc\Calculator::VARSAYILAN;
    $tutar = static fn (): float => (float) $sec([0.0, $R(0, 99999999) / 100, $R(0, 999999999) / 1000, $R(0, 99999999) / 7, $R(0, 99999) / 10000 + 0.005, 1e7]);
    $pG = static function () use ($R, $V, $tutar): array {
        if ($R(0, 2) === 0) {
            return $V;
        }
        $p = $V;
        foreach (['pasaport', 'surucu', 'kimlik'] as $k) {
            foreach ($p[$k] as $kk => $v) {
                $p[$k][$kk] = $tutar();
            }
        }
        foreach (['defter', 'kart', 'vakif', 'imei', 'yurtdisi'] as $k) {
            $p[$k] = $tutar();
        }
        return $p;
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 800; $i++) {
        $fxGirdiler[] = ['g' => ['belge' => $sec(['pasaport', 'pasaport', 'surucu', 'surucu', 'kimlik', 'imei', 'imei', 'yurtdisi', 'yurtdisi', 'x', '']), 'sure' => $sec(['6ay', '1yil', '2yil', '3yil', '3yilfazla', '', 'x']),
            'muaf' => $R(0, 3) === 0, 'islem' => $sec(['ilk', 'ilk', 'yenileme', '']), 'sinif' => $sec(['A', 'B', 'diger', '', 'C']), 'neden' => $sec(['degistirme', 'kayip', '']),
            'adet' => $sec([1, 1, 2, 3, $R(1, 20), 20, 0, 21, -1, $R(1, 20)])], 'p' => $pG()];
    }
    // Form yolu (sorgu): yurt dışı çıkışta muafiyet ayrı kutudan (cmuaf)
    $fxSorgu = [];
    foreach ([['belge' => 'yurtdisi', 'cmuaf' => '1', 'adet' => '4'], ['belge' => 'yurtdisi', 'muaf' => '1', 'adet' => '4'], ['belge' => 'imei', 'adet' => '2'], ['belge' => 'imei', 'adet' => '0'],
        ['belge' => 'yurtdisi', 'adet' => 'abc'], ['belge' => 'pasaport', 'sure' => '1yil', 'cmuaf' => '1']] as $q) {
        [$a, $b] = $fxIkiYol(static fn () => App\Tools\Harc\Calculator::sorgu($q, $V));
        $fxSorgu[] = $a === $b ? null : [$q, $a, $b];
    }
    $eq("formül-{$fxM}: sorgu yolu (cmuaf) formül = kod", array_values(array_filter($fxSorgu)), []);
    $fxHesap = static fn (array $x): Closure => static fn () => App\Tools\Harc\Calculator::hesapla($x['g'], $x['p']);
    $fxFormulGirdi = array_map(static fn (array $x): array => App\Tools\Harc\Calculator::formulGirdisi($x['g'], $x['p'], $x['g']['adet']), $fxGirdiler);
    // PHP round ön yuvarlamasının gerçekten devrede olduğu kenar: 3 ondalıklı tutar × adet
    $fxP3 = $V;
    $fxP3['kimlik']['degistirme'] = 0.285;
    $fxP3['defter'] = 1.005;
    $near('formül-harc: ≥3 ondalıklı parametre (round ön yuvarlaması)', [App\Tools\Harc\Calculator::hesapla(['belge' => 'kimlik', 'neden' => 'degistirme'], $fxP3)['toplam'],
        App\Tools\Harc\Calculator::hesapla(['belge' => 'pasaport', 'sure' => '1yil', 'muaf' => true], $fxP3)['toplam']], [0.29, 1.01], 0.0);
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    foreach ($fxGirdiler as $i => $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if ($a !== $b) {
            $fxFark[] = [$g, $a, $b];
        }
        $fxKar += $fxKarsilar($fxFormulGirdi[$i]) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.9), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
