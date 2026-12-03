<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: gecikmezammi (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/gecikmezammi/formul.json derlenir ve testleri geçer (27.11.2026 öncesi / aynı gün / sonrası ve tarihçe vakaları dahil);
 *     test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/gecikmezammi.php) formül yayındayken aynen geçer.
 *  3. 900 rastgele girdide (kenar durumları, tarihçe varyantları, 12028 s. CK sınır günleri dahil) + 6 form girdisinde formülle hesap =
 *     koddaki hesap, serialize ile bit düzeyinde (dönem satırları ve hata metni dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP; bütçe ölçümü (tarihçenin tamamını kesen süre).
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Gecikmezammi\Calculator as GzF;

$fxM = 'gecikmezammi';
// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
};
// Plan/Kayıt nesneleri JSON biçimine (JS ile aynı): {"sutunlar": […], "satirlar": […]}
$fxJson = static fn (mixed $v): mixed => json_decode((string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION), true);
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
// −0 → 0 (dil −0'ı 0 yapar; ekranda fark yok — kabul ölçütü "±0 hariç"); ayrıca sayılır
$fxZ = static function (mixed $v) use (&$fxZ): mixed {
    return is_array($v) ? array_map($fxZ, $v) : (is_float($v) && $v == 0.0 ? 0.0 : $v);
};
// Formül = kod, serialize (bit düzeyinde; float/int farkı dahil) ile; $hesaplar[i] Calculator çağrısı, $fgirdi[i] formüle giden girdi
$fxKarsilastir = static function (array $hesaplar, array $fgirdi) use ($fxM, $fxIkiYol, $fxKarsilar, $fxZ, $eq): void {
    $fark = [];
    $kar = 0;
    $sifir = 0;
    $n = count($hesaplar);
    foreach ($hesaplar as $i => $h) {
        [$a, $b] = $fxIkiYol($h);
        if (serialize($fxZ($a)) !== serialize($fxZ($b))) {
            $fark[] = [$fgirdi[$i] ?? null, $a, $b];
        } elseif (serialize($a) !== serialize($b)) {
            $sifir++;
        }
        $kar += isset($fgirdi[$i]) && $fxKarsilar($fgirdi[$i]) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$n} rastgele girdide formül = koddaki hesap", array_slice($fark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $kar >= (int) (count($fgirdi) * 0.9), true);
    echo "BİLGİ: formül-{$fxM}: {$n} rastgele girdi, " . count($fgirdi) . " tanesi formüle ulaştı, {$kar} tanesini formül karşıladı (gerisi yedek hesaba düştü), fark " . count($fark) . ", yalnız işaretli sıfır farkı {$sifir}.\n";
};
// JS (node) eşitliği: aynı formül girdilerinde Formul.calistir = Tanim::calistir (bit düzeyinde) + testler
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $fxJson, $eq): void {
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
    $eq("formül-{$fxM}: JS " . count($girdiler) . ' girdi = PHP (bit düzeyinde)', array_slice($fark, 0, 1), []);
};
// Bütçe ölçümü: verilen (gerçekçi en kötü) girdilerde işlem sayısı ve süre; bütçenin %60'ını aşmamalı
$fxButce = static function (array $girdiler) use ($fxM, $fxDerli, $eq): void {
    $enCok = 0;
    $sure = 0.0;
    foreach ($girdiler as $g) {
        $t0 = microtime(true);
        $r = Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku']);
        $sure = max($sure, microtime(true) - $t0);
        $enCok = max($enCok, $r['islem']);
    }
    $oran = $enCok / $fxDerli['butce'] * 100;
    $eq("formül-{$fxM}: en kötü girdi bütçenin %60'ı içinde", $oran <= 60, true);
    echo "BİLGİ: formül-{$fxM}: bütçe — en kötü girdi {$enCok} işlem / " . $fxDerli['butce'] . ' (%' . round($oran, 1) . '), PHP süre ' . round($sure * 1000, 1) . " ms.\n";
};
$fxSonDurum = static function () use ($fxM, $fxOnce, $fxOnceSurum, $fxDb, $eq): void {
    $fxSon = Depo::formul($fxM);
    $eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
        [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
};


try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/gecikmezammi.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261207);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $gzR = GzF::rates();
    $gzEski = array_slice($gzR, 0, -1); // 12028 s. CK satırı eklenmeden önceki tarihçe
    $gzSonra = array_merge($gzR, [['2027-03-01', 2.9]]); // ileride eklenecek bir oran (tarihçe genişler)
    $gzSik = array_merge($gzR, [['2026-12-05', 3.0], ['2026-12-20', 2.8], ['2027-01-03', 2.7], ['2027-03-01', 2.9]]); // bir ay içinde birden çok değişiklik
    $taban = $d('2009-11-17');
    $hesaplar = [];
    $fgirdi = [];
    for ($i = 0; $i < 900; $i++) {
        $rates = $sec([$gzR, $gzR, $gzR, $gzEski, $gzSonra, $gzSik]);
        $tutar = match ($R(0, 14)) {
            0 => $sec([0.0, -5.0, 0.01, 1e13, 1e13 + 0.01, NAN, INF, 0.004]),
            1 => $R(1, 999) * 1e9,
            default => $R(1, 100000000) / 100,
        };
        $vade = match ($R(0, 6)) {
            0 => $d($sec(['2009-11-17', '2009-11-18', '2009-11-19', '2010-10-18', '2010-10-19', '2025-11-12', '2025-11-13', '2026-11-25', '2026-11-26', '2026-11-27', '2026-01-31', '2024-02-29'])),
            1 => $taban->modify('-' . $R(1, 4000) . ' days'),
            default => $taban->modify('+' . $R(0, 6600) . ' days'),
        };
        $odeme = match ($R(0, 8)) {
            0 => $vade->modify('-' . $R(0, 40) . ' days'),
            1 => $vade->modify('+' . $R(1, 3) . ' days'),
            2 => $d($sec(['2026-11-26', '2026-11-27', '2026-11-28', '2026-12-26', '2026-12-27', '2027-02-28', '2027-03-01'])),
            3 => $vade->modify('+' . $R(1, 120) . ' months'),
            default => $vade->modify('+' . $R(1, 2500) . ' days'),
        };
        // Kip (02.12.2026): alacak türü katsayısı ve tek seferlik oran (varsayılanlar ve parametreden gelebilecek değerler)
        [$kat, $tek] = $sec([[1.0, 0.0], [1.0, 0.0], [1.0, 0.0], [0.5, 0.0], [0.0, 0.0], [1.0, 10.0], [$R(0, 100) / 100, 0.0], [1.0, $R(1, 2000) / 100]]);
        $hesaplar[] = static fn () => GzF::hesapla($tutar, $vade, $odeme, $rates, $kat, $tek);
        $fgirdi[] = ['tutar' => $tutar, 'vade' => $vade->format('Y-m-d'), 'odeme' => $odeme->format('Y-m-d'),
            'oranlar' => array_map(static fn (array $r): array => ['baslangic' => $r[0], 'oran' => (float) $r[1]], $rates), 'katsayi' => $kat, 'tek_sefer_orani' => $tek];
    }
    // Form yolu (sorgu): eksik / geçersiz alanlar koddaki ön denetimde, geçerliler formülde
    $gzT = $d('2026-12-01');
    foreach ([['tutar' => '10.000,00', 'vade' => '2026-10-15', 'odeme' => '2026-12-15'], ['tutar' => '1.000', 'vade' => '2026-11-26', 'odeme' => null],
        ['tutar' => 'abc', 'vade' => '2026-01-01', 'odeme' => '2026-02-01'], ['tutar' => '500', 'vade' => '2026-02-30', 'odeme' => '2026-03-01'],
        ['tutar' => '500', 'vade' => '2026-03-01', 'odeme' => '2026-03-01'], ['tutar' => '500', 'vade' => '2001-03-01', 'odeme' => '2026-03-01']] as $q) {
        $hesaplar[] = static fn () => GzF::sorgu($q, $gzT, $gzR);
    }
    // Form yolu: alacak türleri (varsayılan ve parametreden değişmiş katsayılar)
    foreach (['vergi', 'belediye', 'vergi_ziyai', 'mahkeme_ceza', 'diger_ceza', 'ecrimisil', 'koy', 'xyz'] as $tur) {
        $q = ['tutar' => '10.000,00', 'vade' => '2026-10-31', 'odeme' => '2026-12-15', 'tur' => $tur];
        $hesaplar[] = static fn () => GzF::sorgu($q, $gzT, $gzR);
        $hesaplar[] = static fn () => GzF::sorgu($q, $gzT, $gzR, GzF::turAyarlari(0.25, 12.5));
    }
    $fxKarsilastir($hesaplar, $fgirdi);
    $fxJs(array_values(array_filter($fgirdi, static fn (array $g): bool => is_finite($g['tutar'])))); // NaN/sonsuz JSON'a yazılamaz (PHP'de sessiz yedek)
    // En kötü gerçekçi girdi: tarihçenin ilk gününden bugüne (11 oran dönemi), çok uzun süre
    $tumu = array_map(static fn (array $r): array => ['baslangic' => $r[0], 'oran' => (float) $r[1]], $gzSonra);
    $fxButce([['tutar' => 1e13, 'vade' => '2009-11-18', 'odeme' => '2030-12-31', 'oranlar' => $tumu, 'katsayi' => 1.0, 'tek_sefer_orani' => 0.0],
        ['tutar' => 12345.67, 'vade' => '2010-01-31', 'odeme' => '2199-12-31', 'oranlar' => $tumu, 'katsayi' => 0.5, 'tek_sefer_orani' => 0.0]]);
} finally {
    $fxGeriAl();
}
$fxSonDurum();
