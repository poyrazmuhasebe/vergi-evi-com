<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: vergicezasi (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 * Vergi cezası: vergi ziyaı, genel ve özel usulsüzlük (mod girdisi); cetvel ve sınır tutarları (varsayılan ve rastgele) girdi olarak.
 *  1. app/tools/vergicezasi/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/vergicezasi.php) formül yayındayken aynen geçer.
 *  3. Rastgele girdilerde (kenar durumları dahil) formülle hesap = koddaki hesap, bit düzeyinde (serialize: tür ve anahtar sırası dahil, yalnız −0 = 0; hata metni ve kodu dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Vergicezasi\Calculator as Vc;

$fxM = 'vergicezasi';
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
        require __DIR__ . '/vergicezasi.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261207);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $cp = Vc::params(static fn (string $k, string $dv): string => $dv);
    $tutarG = static fn (): float => match ($R(0, 9)) {
        0 => $sec([0.0, -5.0, NAN, INF, 1e13, 1e13 + 1, 0.01, 0.005, 250.0, 299.99, 300.0, 600.0, 100.0, 149.99, 26666.67, 80000.0]),
        1, 2 => $R(1, 999999) / 100,
        3 => (float) $R(1, 10000000000000),
        default => $R(100, 100000000) / $sec([1, 100, 7]),
    };
    $oncekiG = static fn (): ?float => $R(0, 2) ? null : ($R(0, 4) ? $tutarG() : $sec([0.0, NAN, -1.0, 0.01]));
    $fxGirdiler = [];
    for ($i = 0; $i < 900; $i++) {
        // Çoğunlukla varsayılan tutarlar; %10 rastgele tutarlar (panelden değişmiş parametre)
        $p = $R(0, 9) ? $cp : ['usul' => array_map(static fn (array $u): array => [$R(100, 9000000) / 100, $R(100, 9000000) / 100], $cp['usul']),
            'cetvel' => array_map(static fn (): float => $R(100, 50000000) / 100, $cp['cetvel'])]
            + array_map(static fn (): float => (float) $R(0, 20000000), array_diff_key($cp, ['usul' => 0, 'cetvel' => 0]));
        $mod = $sec(['vz', 'usul', 'ozel']);
        $g = ['mod' => $mod, 'p' => $p];
        if ($mod === 'vz') {
            $g += ['vergi' => $tutarG(), 'fiil' => $R(0, 15) ? $sec(array_keys(Vc::FIILLER)) : $sec(['', 'x']), 'gec' => (bool) $R(0, 1), 'kayit' => (bool) $R(0, 1),
                'tek' => (bool) $R(0, 1), 'onceki' => $oncekiG(), 'damga' => !$R(0, 3)];
        } elseif ($mod === 'usul') {
            $g += ['grup' => $R(0, 15) ? $sec(array_keys(Vc::GRUPLAR)) : $sec(['', 'x']), 'derece' => $R(0, 9) ? $R(1, 2) : $sec([0, 3, -1]),
                'adet' => $R(0, 9) ? $R(1, 50) : $sec([0, -1, 100000, 100001, 99999]), 'resen' => (bool) $R(0, 1), 'tek' => (bool) $R(0, 1), 'onceki' => $oncekiG()];
        } else {
            $g += ['bent' => $R(0, 15) ? $sec(['1', '2', '3', '4']) : $sec(['5', '', '01']), 'adet' => $R(0, 9) ? $R(1, 200) : $sec([0, -1, 100000, 100001]),
                'meblag' => $tutarG(), 'tespit' => $R(0, 9) ? $R(1, 6) : $sec([0, 7, -1]), 'katsayi' => $R(0, 9) ? $sec([1, 2, 3, 6]) : $sec([0, 4, 5, -1])];
        }
        $fxGirdiler[] = $g;
    }
    $fxHesap = static fn (array $g): Closure => match ($g['mod']) {
        'vz' => static fn () => Vc::vergiZiyai($g['vergi'], $g['fiil'], $g['gec'], $g['kayit'], $g['tek'], $g['onceki'], $g['damga'], $g['p']),
        'usul' => static fn () => Vc::usulsuzluk($g['grup'], $g['derece'], $g['adet'], $g['resen'], $g['tek'], $g['onceki'], $g['p']),
        default => static fn () => Vc::ozel($g['bent'], $g['adet'], $g['meblag'], $g['tespit'], $g['katsayi'], $g['p']),
    };
    // Calculator::formul ile aynı formül girdisi (JS eşitliği için)
    $fxGirdi = static function (array $g): array {
        $sn = static fn (?float $x): float => $x !== null && is_finite($x) ? $x : -1.0;
        $p = $g['p'];
        $o = ['mod' => $g['mod'], 'vergi' => 0.0, 'fiil' => 'normal', 'gec_beyan' => 0.0, 'kayit_disi' => 0.0, 'damga' => 0.0, 'tekerrur' => 0.0, 'onceki_ceza_var' => 0.0,
            'onceki_ceza' => 0.0, 'grup' => 'sermaye', 'derece' => 1.0, 'resen' => 0.0, 'cetvel_tutari' => 0.0, 'adet' => 0.0, 'bent' => '1', 'meblag' => 0.0, 'tespit' => 0.0,
            'katsayi' => 0.0, 'tespit_asgari' => 0.0, 'en_az_ceza' => $p['enAz'], 'en_az_damga' => $p['enAzDamga'], 'uzlasma_siniri' => $p['uzlasma'], 'ozel_yillik_ust' => $p['ozelYillik'],
            'ozel_tespit_ust' => $p['ozelTespit'], 'ozel3_tutari' => $p['ozel3'], 'ozel3_yillik_ust' => $p['ozel3Yillik'], 'ozel4_tutari' => $p['ozel4']];
        if ($g['mod'] !== 'ozel') {
            $o = ['tekerrur' => $g['tek'] ? 1.0 : 0.0, 'onceki_ceza_var' => $g['onceki'] !== null ? 1.0 : 0.0, 'onceki_ceza' => $g['onceki'] !== null ? $sn($g['onceki']) : 0.0] + $o;
        }
        if ($g['mod'] === 'vz') {
            return ['vergi' => $sn($g['vergi']), 'fiil' => $g['fiil'], 'gec_beyan' => $g['gec'] ? 1.0 : 0.0, 'kayit_disi' => $g['kayit'] ? 1.0 : 0.0, 'damga' => $g['damga'] ? 1.0 : 0.0] + $o;
        }
        if ($g['mod'] === 'usul') {
            $ok = isset(Vc::GRUPLAR[$g['grup']]) && ($g['derece'] === 1 || $g['derece'] === 2);
            return ['grup' => $g['grup'], 'derece' => (float) $g['derece'], 'adet' => (float) $g['adet'], 'resen' => $g['resen'] ? 1.0 : 0.0,
                'cetvel_tutari' => $ok ? $p['usul'][$g['grup']][$g['derece'] - 1] : 0.0] + $o;
        }
        return ['bent' => $g['bent'], 'adet' => (float) $g['adet'], 'meblag' => $sn($g['meblag']), 'tespit' => (float) $g['tespit'], 'katsayi' => (float) $g['katsayi'],
            'tespit_asgari' => $g['tespit'] >= 1 && $g['tespit'] <= 6 ? $p['cetvel'][$g['tespit'] - 1] : 0.0] + $o;
    };

    $fxSifir = static function (mixed $v) use (&$fxSifir): mixed {
        return is_array($v) ? array_map($fxSifir, $v) : (is_float($v) && $v == 0.0 ? 0.0 : $v);
    };
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    $fxFormulGirdi = [];
    foreach ($fxGirdiler as $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if (serialize($fxSifir($a)) !== serialize($fxSifir($b))) { // serialize: tür ve anahtar sırası dahil bit düzeyinde (yalnız −0 = 0 sayılır; formül dili −0'ı 0 yapar)
            $fxFark[] = [$g, $a, $b];
        }
        $fg = $fxGirdi($g);
        if ($fg !== null) {
            $fxFormulGirdi[] = $fg;
            $fxKar += $fxKarsilar($fg) ? 1 : 0;
        }
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.85), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
