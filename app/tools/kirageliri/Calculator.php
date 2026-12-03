<?php
declare(strict_types=1);

namespace App\Tools\Kirageliri;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * Kira geliri (GMSİ) vergisi: konut istisnası (GVK 21), götürü/gerçek gider (GVK 74), beyan sınırları (GVK 86/1-c, 86/1-d),
 * ücret dışı tarife (GVK 103), stopaj mahsubu ve iki taksit (GVK 117). Kurallar GİB "Kira Geliri Elde Eden Mükellefler İçin
 * Vergi Rehberi" (Şubat 2026, 2025 gelirleri) örnekleriyle doğrulandı (dev/tests/kirageliri.php).
 * Aynı hesap views/index.php betiğinde birebir tekrarlanır.
 *
 * Yıllık değerler gelir yılının 31 Aralık tarihinde yürürlükteki parametrelerden okunur (Tax::getAt): böylece 2025 gelirleri
 * için param_values'taki 2025-01-01 dönemli değerler, 2026 için temel/2026 değerleri kullanılır. Türetilen eşikler sabit değildir:
 * istisna gelir sınırı = ücret tarifesinin 3. dilim üst sınırı, stopajlı beyan sınırı = ücret dışı tarifenin 2. dilim üst sınırı.
 */
final class Calculator
{
    /** Götürü gider oranı (GVK 74 son fıkra; yıllık parametre değildir). */
    public const GOTURU = 15.0;
    /** Aracın desteklediği ilk gelir yılı. */
    public const ILK_YIL = 2025;
    /** 2025 ve sonraki yıllar için dönemli kaydı zorunlu anahtarlar (temel yıl hariç). */
    public const YIL_ANAHTARLARI = ['gv_tarife_diger', 'gv_tarife_ucret', 'kirageliri_konut_istisna', 'kirageliri_stopajsiz_sinir'];

    /**
     * Seçilebilir gelir yılları: ILK_YIL'dan son yayındaki döneme kadar, değerleri tanımlı olan yıllar.
     * Temel yıl (Site Ayarları → parametre_yili) her zaman vardır; diğer yıllar için tüm anahtarların o yıl başlayan yayındaki
     * dönemli değeri olmalıdır (ör. 2025 için migration 0015'in eklediği 2025-01-01 kayıtları).
     * @return int[]
     */
    public static function yillar(): array
    {
        $base = Tax::baseYear();
        $max = max(array_merge([$base], Tax::periods()));
        $out = [];
        for ($y = min(self::ILK_YIL, $base); $y <= $max; $y++) {
            if ($y < self::ILK_YIL) {
                continue;
            }
            $ok = $y === $base;
            if (!$ok) {
                $ok = true;
                foreach (self::YIL_ANAHTARLARI as $k) {
                    if (!Tax::hasValueInYear($k, $y)) {
                        $ok = false;
                        break;
                    }
                }
            }
            if ($ok) {
                $out[] = $y;
            }
        }
        return $out;
    }

    /** Varsayılan gelir yılı: Ocak–Mart döneminde (beyan ayı) bir önceki yıl, diğer aylarda içinde bulunulan yıl; listede yoksa en yakın. */
    public static function varsayilanYil(?\DateTimeImmutable $bugun = null): int
    {
        $bugun ??= new \DateTimeImmutable('today');
        $y = (int) $bugun->format('Y') - ((int) $bugun->format('n') <= 3 ? 1 : 0);
        $yillar = self::yillar();
        $pick = $yillar[0];
        foreach ($yillar as $v) {
            if ($v <= $y) {
                $pick = $v;
            }
        }
        return $pick;
    }

    /** Götürü gider oranı (GVK 74 son fıkra, %15): Yıllık Parametreler → kira_goturu_gider_orani (formülle aynı, seçili dönem). */
    public static function goturuOrani(): float
    {
        return Tax::sayiParam('kira_goturu_gider_orani', self::GOTURU);
    }

    /**
     * Gelir yılının parametreleri (31 Aralık itibarıyla yürürlükte olanlar).
     * @return array{yil:int, konutIstisna:float, stopajsizSinir:float, stopajOran:float, gelirSiniri:float, stopajliSinir:float,
     *               goturu:float, tarife: array<int, array{0:?float,1:float}>, taksit1:string, taksit2:string}
     */
    public static function params(int $yil): array
    {
        $at = new \DateTimeImmutable($yil . '-12-31');
        $num = static fn (string $k, string $def): float => (float) str_replace(',', '.', Tax::getAt($k, $at, $def));
        $diger = self::tarife(Tax::getAt('gv_tarife_diger', $at), 'gv_tarife_diger');
        $ucret = self::tarife(Tax::getAt('gv_tarife_ucret', $at), 'gv_tarife_ucret');
        [$t1, $t2] = self::taksitTarihleri($yil);
        return [
            'yil' => $yil,
            'konutIstisna' => $num('kirageliri_konut_istisna', '58000'),
            'stopajsizSinir' => $num('kirageliri_stopajsiz_sinir', '22000'),
            'stopajOran' => $num('stopaj_kira', '20'),
            'gelirSiniri' => (float) ($ucret[2][0] ?? 0),   // ücret tarifesi 3. dilim üst sınırı (GVK 21/2)
            'stopajliSinir' => (float) ($diger[1][0] ?? 0), // ücret dışı tarife 2. dilim üst sınırı (GVK 86/1-c)
            'goturu' => self::goturuOrani(),
            'tarife' => $diger,
            'taksit1' => $t1,
            'taksit2' => $t2,
        ];
    }

    /** @return array<int, array{0:?float,1:float}> */
    private static function tarife(string $raw, string $key): array
    {
        $t = json_decode($raw, true);
        if (!is_array($t) || $t === []) {
            $t = json_decode(Tax::DEFAULTS[$key], true);
        }
        return array_map(static fn ($r) => [$r[0] === null ? null : (float) $r[0], (float) $r[1]], $t);
    }

    /**
     * Taksit son günleri: izleyen yılın 31 Mart ve 31 Temmuz'u; hafta sonuna denk gelirse izleyen pazartesi (VUK 18).
     * Resmî tatiller dikkate alınmaz (sonuçta not edilir). Ör. 2026 gelirleri: 31.03.2027 ve 02.08.2027.
     * @return array{0:string,1:string} GG.AA.YYYY
     */
    public static function taksitTarihleri(int $yil): array
    {
        $f = static function (string $iso): string {
            $d = new \DateTimeImmutable($iso);
            $w = (int) $d->format('N');
            if ($w >= 6) {
                $d = $d->modify('+' . (8 - $w) . ' days');
            }
            return $d->format('d.m.Y');
        };
        return [$f(($yil + 1) . '-03-31'), $f(($yil + 1) . '-07-31')];
    }

    /** Artan oranlı tarifeye göre vergi (Tax::incomeTax ile aynı algoritma; gelir yılının tarifesiyle). */
    public static function vergi(float $matrah, array $tarife): float
    {
        if ($matrah <= 0) {
            return 0.0;
        }
        $tax = 0.0;
        $prev = 0.0;
        foreach ($tarife as [$limit, $rate]) {
            $upper = $limit === null ? $matrah : min($matrah, $limit);
            if ($upper > $prev) {
                $tax += ($upper - $prev) * $rate / 100;
            }
            if ($limit === null || $matrah <= $limit) {
                break;
            }
            $prev = $limit;
        }
        return $tax;
    }

    /**
     * @param array{konut:float, isyeri:float, stopajli:bool, stopaj:?float, gider:string, gercekGider:float, ticari:bool,
     *              digerGayrisafi:float, digerBeyan:float, digerKesinti:float, stopajsiz?:float, msi?:float} $g
     *        isyeri: stopajlı işyeri brüt kirası (stopajli=false ise eski kullanım: stopajsız işyeri); stopajsiz: stopaj kesilmeyen
     *        işyeri kirası (isteğe bağlı; stopajlı işyeriyle birlikte girilebilir); msi: stopaj kesilmeyen menkul sermaye iradı
     *        (isteğe bağlı; 86/1-d toplamına girer, sınır aşılırsa gider düşülmeden matraha eklenir).
     * @param array $p self::params()
     * @return array<string, mixed>
     */
    public static function hesapla(array $g, array $p): array
    {
        $konut = $g['konut'];
        $isyeri = $g['isyeri'];
        $stopajli = $g['stopajli'];
        $stopaj = $stopajli ? ($g['stopaj'] ?? $isyeri * $p['stopajOran'] / 100) : 0.0;
        $stopajliKira = $stopajli ? $isyeri : 0.0;
        $stopajsizIsyeri = ($stopajli ? 0.0 : $isyeri) + ($g['stopajsiz'] ?? 0.0);
        $digerBeyan = $g['digerBeyan'];
        $msi = $g['msi'] ?? 0.0;

        // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/kirageliri/formul.json); yoksa koddaki hesap (1–4).
        $f = self::formul($g, $p);
        if ($f !== null) {
            [$toplamGayrisafi, $istisna, $konutAsan, $stopajsizToplam, $kontrol, $hasilat] = [$f['toplamGayrisafi'], $f['konutIstisnasi'], $f['konutAsan'],
                $f['stopajsizToplam'], $f['kontrol'], $f['hasilat']];
            [$sinirAsildi, $stopajsizIsyeriDahil, $isyeriDahil, $beyan] = [$f['sinirAsildi'] === 1.0, $f['stopajsizBeyan'] === 1.0, $f['isyeriBeyan'] === 1.0, $f['beyanVar'] === 1.0];
            [$stopaj, $giderFazlasi, $iade, $uygulananIstisna] = [$f['stopaj'], $f['giderFazlasi'], $f['iade'], $f['istisna']];
            $ticariBelirsiz = $g['ticari'] && $konut > 0
                && ($konut + $stopajsizToplam <= $p['stopajsizSinir'] || ($stopajsizToplam > 0 && !$stopajsizIsyeriDahil));
            $oranlamaKarma = $g['gider'] === 'gercek' && $uygulananIstisna > 0 && $hasilat > $konut;
            $istisnaYokF = $f['istisnaYok'] === 1.0;
        } else {
            // 1) Konut istisnası (GVK 21): ticari/zirai/mesleki kazanç beyanı zorunluluğu ya da gayrisafi gelir toplamının
            //    ücret tarifesi 3. dilimini aşması istisnayı kaldırır. Toplama kira gelirlerinin kendisi de girer. Gelir sınırı yalnız
            //    konut kirası istisna tutarını aşıyorsa aranır (GİB rehberi örnek 1: 45.000 TL konut kirası, gelir toplamı sınırın üstünde,
            //    yine de beyan edilmez). Stopajsız menkul sermaye iradı kira dışı gelirdir ve "kira dışındaki gelirlerin gayrisafi
            //    toplamı" alanına da dahildir; çift sayılmaması için beyan edilen diğer gelirle birlikte alt sınır olarak alınır.
            $toplamGayrisafi = $konut + $stopajliKira + $stopajsizIsyeri + max($g['digerGayrisafi'], $digerBeyan + $msi);
            $sinirAsildi = $konut > $p['konutIstisna'] && $toplamGayrisafi > $p['gelirSiniri'];
            $istisnaYok = $g['ticari'] || $sinirAsildi;
            $istisna = $istisnaYok ? 0.0 : min($konut, $p['konutIstisna']);
            $konutAsan = $konut - $istisna;

            // 2) Beyan kontrolü (GVK 86/1 giriş cümlesi: 86 kapsamındaki gelirler için beyanname verilmez; başka gelir nedeniyle
            //    beyanname verilse bile bu gelirler beyannameye dahil edilmez).
            //    a) Konutun istisnayı aşan kısmı GVK 21 gereği her zaman beyan edilir. Konut kirası istisnaya konu olduğundan 86/1-d
            //       toplamına girmez. İstisna uygulanmayan (ticari kazançlı) kişide konutun 86/1-d'ye girip girmediği belirsizdir:
            //       konut beyana dahil edilir ve sonuçta not verilir.
            //    b) 86/1-d: tevkifata ve istisnaya konu olmayan menkul ve gayrimenkul sermaye iratlarının toplamı (stopajsız işyeri
            //       kirası + stopajsız menkul sermaye iradı) sınırla karşılaştırılır; toplam aşmıyorsa ikisi de beyana girmez ve 86/1-c
            //       kontrol toplamına da eklenmez, aşarsa ikisi de beyana ve kontrol toplamına girer.
            //    c) Stopajlı işyeri kirası (86/1-c): brüt tutar + beyana dahil edilen diğer gelirler (konutun istisnayı aşan kısmı,
            //       sınırı aşan 86/1-d toplamı, beyan edilecek diğer gelir) 2. dilimi aşıyorsa beyana dahil (GİB örnek 3 ve 5).
            $konutDahil = $konutAsan > 0;
            $stopajsizToplam = $stopajsizIsyeri + $msi;
            $stopajsizIsyeriDahil = $stopajsizToplam > $p['stopajsizSinir'];
            $msiDahil = $stopajsizIsyeriDahil ? $msi : 0.0;
            $kontrol = $stopajliKira + ($konutDahil ? $konutAsan : 0.0) + ($stopajsizIsyeriDahil ? $stopajsizToplam : 0.0) + $digerBeyan;
            $isyeriDahil = $stopajliKira > 0 && $kontrol > $p['stopajliSinir'];
            $beyan = $konutDahil || $stopajsizIsyeriDahil || $isyeriDahil;
            // Ticari kazançlıda konutun 86/1-d ile birlikte değerlendirildiği okumada sonucun değişeceği durumlar
            $ticariBelirsiz = $g['ticari'] && $konut > 0
                && ($konut + $stopajsizToplam <= $p['stopajsizSinir'] || ($stopajsizToplam > 0 && !$stopajsizIsyeriDahil));

            // 3) Hasılat, istisna ve gider
            $hasilat = ($konutDahil ? $konut : 0.0) + ($stopajsizIsyeriDahil ? $stopajsizIsyeri : 0.0) + ($isyeriDahil ? $stopajliKira : 0.0);
            $uygulananIstisna = $konutDahil ? $istisna : 0.0;
            $vergiyeTabi = $hasilat - $uygulananIstisna;
            $oranlamaKarma = false;
            if ($g['gider'] === 'gercek') {
                // GVK 21/3: istisnaya isabet eden gider indirilemez → indirilebilir = gider × vergiye tabi hasılat / toplam hasılat.
                // Konut ve işyeri birlikte beyan edildiğinde de payda toplam hasılattır (lafız); bu durumda sonuçta uyarı verilir.
                $gider = $hasilat > 0 ? $g['gercekGider'] * $vergiyeTabi / $hasilat : 0.0;
                $oranlamaKarma = $uygulananIstisna > 0 && $hasilat > $konut;
            } else {
                $gider = $vergiyeTabi * $p['goturu'] / 100;
            }
            $safi = max(0.0, $vergiyeTabi - $gider);
            $giderFazlasi = max(0.0, $gider - $vergiyeTabi);

            // 4) Matrah, vergi, mahsup (stopajsız menkul sermaye iradında gider indirimi yoktur)
            $matrah = $beyan ? $safi + $msiDahil + $digerBeyan : 0.0;
            $hesaplanan = $beyan ? self::vergi($matrah, $p['tarife']) : 0.0;
            $mahsupStopaj = $isyeriDahil ? $stopaj : 0.0;
            $mahsupDiger = $beyan ? $g['digerKesinti'] : 0.0;
            $fark = $hesaplanan - $mahsupStopaj - $mahsupDiger;
            $odenecek = max(0.0, $fark);
            $iade = max(0.0, -$fark);
            $taksit1 = Num::round2($odenecek / 2);
            $taksit2 = Num::round2($odenecek) - $taksit1;
        }

        // 5) Açıklamalar (görünüm betiğiyle aynı metinler)
        $y = (string) $p['yil'];
        $tl = static fn (float $n): string => Num::tl($n) . ' TL';
        $notlar = [];
        if ($konut > 0) {
            if ($g['ticari']) {
                $notlar[] = 'Ticari, zirai veya mesleki kazanç beyan etme zorunluluğu olduğu için konut kira istisnası uygulanmadı.';
            } elseif ($sinirAsildi) {
                $notlar[] = 'Gelirlerinizin gayrisafi toplamı (' . $tl($toplamGayrisafi) . ') ' . $y . ' için ' . $tl($p['gelirSiniri']) . ' sınırını aştığı için konut kira istisnası uygulanmadı.';
            } elseif ($konutAsan <= 0) {
                $notlar[] = 'Konut kira geliriniz ' . $y . ' istisna tutarı olan ' . $tl($p['konutIstisna']) . ' altında kaldığı için beyan edilmez.';
            } else {
                $notlar[] = 'Konut kira gelirinin ' . $tl($istisna) . ' tutarındaki kısmı istisnadır; istisnayı aşan ' . $tl($konutAsan) . ' beyan edilir.';
            }
        }
        if ($ticariBelirsiz) {
            $notlar[] = 'İstisna uygulanmayan konut kirasının stopajsız kira gelirleri için ' . $tl($p['stopajsizSinir']) . ' beyan sınırı (GVK 86/1-d) kapsamında değerlendirilip değerlendirilmeyeceği belirsizdir; araç konut kirasını beyana dahil eder. Beyandan önce kontrol edin.';
        }
        if ($stopajliKira > 0) {
            $notlar[] = $isyeriDahil
                ? 'Stopajlı işyeri kirası ile beyana dahil edilen diğer gelirlerin toplamı (' . $tl($kontrol) . ') ' . $tl($p['stopajliSinir']) . ' sınırını aştığı için işyeri kirası beyana dahil edildi; kesilen ' . $tl($stopaj) . ' stopaj mahsup edildi.'
                : 'Stopajlı işyeri kirası ile beyana dahil edilen diğer gelirlerin toplamı (' . $tl($kontrol) . ') ' . $tl($p['stopajliSinir']) . ' sınırını aşmadığı için işyeri kirası beyan edilmez; kesilen ' . $tl($stopaj) . ' stopaj nihai vergidir.';
        }
        if ($stopajsizToplam > 0) {
            $ad = $msi > 0
                ? ($stopajsizIsyeri > 0 ? 'Stopaj kesilmeyen işyeri kirası ile menkul sermaye iradının toplamı' : 'Stopaj kesilmeyen menkul sermaye iradı')
                : 'Stopaj kesilmeyen işyeri kirası';
            $notlar[] = $stopajsizIsyeriDahil
                ? $ad . ' (' . $tl($stopajsizToplam) . ') ' . $y . ' beyan sınırı olan ' . $tl($p['stopajsizSinir']) . ' tutarını aştığı için beyana dahil edildi'
                    . ($msi > 0 ? '; menkul sermaye iradı gider düşülmeden matraha eklendi.' : '.')
                : $ad . ' (' . $tl($stopajsizToplam) . ') ' . $tl($p['stopajsizSinir']) . ' beyan sınırını aşmadığı için beyan edilmez; başka gelir nedeniyle beyanname verilse de beyannameye ve stopajlı kira sınırı kontrolüne dahil edilmez (GVK 86/1-d).'
                    . ($msi > 0 ? '' : ' Stopaj kesilmeyen menkul sermaye iradınız varsa sınır kira ile bu gelirin toplamına uygulanır.');
        }
        if ($oranlamaKarma) {
            $notlar[] = 'Konut ve işyeri kirası birlikte beyan edildiği için gerçek gider toplam hasılata göre oranlandı. GİB\'in resmî örneği yalnız konut içerir; işyerine özgü giderler de oranlamaya girdiği için indirilebilir gider düşük çıkabilir. Beyandan önce kontrol edin.';
        }
        if ($giderFazlasi > 0) {
            $notlar[] = 'Gerçek giderler vergiye tabi hasılatı ' . $tl($giderFazlasi) . ' aşıyor; bu fazla izleyen 5 yılın kira gelirinden düşülebilir (konut iktisap bedelinin %5\'i ve kirada oturulan konut bedelinden doğan kısım hariç).';
        }
        if ($iade > 0) {
            $notlar[] = 'Mahsup edilen kesintiler hesaplanan vergiyi aştığı için ' . $tl($iade) . ' iade veya mahsup yoluyla geri alınabilir.';
        }
        if (!$beyan) {
            $mesaj = 'Beyan gerekmez: girdiğiniz bilgilere göre ' . $y . ' kira gelirleriniz için yıllık beyanname vermeniz gerekmez.';
        } elseif ($hasilat > 0) {
            $mesaj = 'Beyan gerekir: ' . $y . ' kira gelirinizi ' . ($p['yil'] + 1) . ' yılı Mart ayında yıllık gelir vergisi beyannamesiyle beyan etmeniz gerekir.';
        } else {
            $mesaj = 'Beyan gerekir: ' . $y . ' kira gelirleriniz beyan dışında kalır, ancak stopaj kesilmeyen menkul sermaye iradınızı ' . ($p['yil'] + 1) . ' yılı Mart ayında yıllık gelir vergisi beyannamesiyle beyan etmeniz gerekir.';
        }

        if ($f !== null) {
            unset($f['beyanVar'], $f['istisnaYok'], $f['sinirAsildi'], $f['konutIstisnasi'], $f['konutAsan'], $f['stopajsizToplam'], $f['stopajsizBeyan'], $f['isyeriBeyan']);
            return ['beyan' => $beyan, 'mesaj' => $mesaj, 'notlar' => $notlar, 'stopaj' => $f['stopaj'], 'toplamGayrisafi' => $f['toplamGayrisafi'], 'kontrol' => $f['kontrol'],
                'stopajsizDahil' => $f['stopajsizDahil'], 'msiDahil' => $f['msiDahil'], 'istisnaYok' => $istisnaYokF] + $f;
        }
        return [
            'beyan' => $beyan,
            'mesaj' => $mesaj,
            'notlar' => $notlar,
            'stopaj' => $stopaj,
            'toplamGayrisafi' => $toplamGayrisafi,
            'kontrol' => $kontrol,
            'stopajsizDahil' => $stopajsizIsyeriDahil ? $stopajsizIsyeri : 0.0,
            'msiDahil' => $msiDahil,
            'istisnaYok' => $istisnaYok,
            'istisna' => $uygulananIstisna,
            'konutDahil' => $konutDahil ? $konut : 0.0,
            'isyeriDahil' => ($isyeriDahil ? $stopajliKira : 0.0) + ($stopajsizIsyeriDahil ? $stopajsizIsyeri : 0.0),
            'hasilat' => $hasilat,
            'vergiyeTabi' => $vergiyeTabi,
            'gider' => $gider,
            'giderFazlasi' => $giderFazlasi,
            'safi' => $safi,
            'digerBeyan' => $beyan ? $digerBeyan : 0.0,
            'matrah' => $matrah,
            'hesaplanan' => $hesaplanan,
            'mahsup' => $mahsupStopaj + $mahsupDiger,
            'odenecek' => $odenecek,
            'iade' => $iade,
            'taksit1' => $taksit1,
            'taksit2' => $taksit2,
        ];
    }

    /** Formül çıktıları (app/tools/kirageliri/formul.json; sonu not için yardımcı değerler). */
    public const CIKTILAR = ['stopaj', 'toplamGayrisafi', 'kontrol', 'stopajsizDahil', 'msiDahil', 'istisna', 'konutDahil', 'isyeriDahil', 'hasilat',
        'vergiyeTabi', 'gider', 'giderFazlasi', 'safi', 'digerBeyan', 'matrah', 'hesaplanan', 'mahsup', 'odenecek', 'iade', 'taksit1', 'taksit2',
        'beyanVar', 'istisnaYok', 'sinirAsildi', 'konutIstisnasi', 'konutAsan', 'stopajsizToplam', 'stopajsizBeyan', 'isyeriBeyan'];

    /** Formül girdileri: hesapla() girdisi + gelir yılının parametreleri (kaynak: parametre; tarife liste olarak). */
    public static function formulGirdisi(array $g, array $p): array
    {
        $f = static fn (mixed $x): float => (float) $x;
        return [
            'konut' => $f($g['konut']), 'isyeri' => $f($g['isyeri']), 'stopajli' => $g['stopajli'] ? 1.0 : 0.0, 'stopajsiz' => $f($g['stopajsiz'] ?? 0.0),
            'stopaj_girildi' => ($g['stopaj'] ?? null) === null ? 0.0 : 1.0, 'stopaj' => $f($g['stopaj'] ?? 0.0),
            'gider' => $g['gider'] === 'gercek' ? 'gercek' : 'goturu', 'gercek_gider' => $f($g['gercekGider']), 'ticari' => $g['ticari'] ? 1.0 : 0.0,
            'diger_gayrisafi' => $f($g['digerGayrisafi']), 'msi' => $f($g['msi'] ?? 0.0), 'diger_beyan' => $f($g['digerBeyan']), 'diger_kesinti' => $f($g['digerKesinti']),
            'konut_istisna' => $f($p['konutIstisna']), 'stopajsiz_sinir' => $f($p['stopajsizSinir']), 'stopaj_orani' => $f($p['stopajOran']),
            'gelir_siniri' => $f($p['gelirSiniri']), 'stopajli_sinir' => $f($p['stopajliSinir']),
            'tarife' => array_map(static fn (array $r): array => ['ust' => $r[0] === null ? null : (float) $r[0], 'oran' => (float) $r[1]], array_values($p['tarife'])),
        ];
    }

    /** Yayındaki formülle sayısal sonuçlar; yoksa/bozuksa ya da götürü oranı farklıysa null (koddaki hesap). */
    private static function formul(array $g, array $p): ?array
    {
        if ((float) ($p['goturu'] ?? self::goturuOrani()) !== self::goturuOrani()) {
            return null; // formül götürü oranı param.kira_goturu_gider_orani'den (seçili dönem) okur; farklı oran verilmişse koddaki hesap
        }
        return Arac::sayilar('kirageliri', self::formulGirdisi($g, $p), self::CIKTILAR);
    }

    /** Form tutar alanları (tool.php ve görünüm betiğiyle aynı sıra). */
    public const ALANLAR = ['konut', 'isyeri', 'isyeri_stopajsiz', 'stopaj', 'gercek_gider', 'diger_gayrisafi', 'msi_stopajsiz', 'diger_beyan', 'diger_kesinti'];

    /**
     * Eski paylaşım bağlantıları (stopaj_durum=yok): tek işyeri alanı stopaj kesilmeyen işyeri kirası alanına taşınır, stopaj
     * silinir. Yeni alan zaten doluysa girdiler değişmez (tool.php).
     * @param array<string, mixed> $in
     * @return array<string, mixed>
     */
    public static function eskiBaglanti(array $in, string $stopajDurum): array
    {
        if ($stopajDurum === 'yok' && ($in['isyeri_stopajsiz'] ?? '') === '') {
            [$in['isyeri_stopajsiz'], $in['isyeri'], $in['stopaj']] = [$in['isyeri'] ?? '', '', ''];
        }
        return $in;
    }

    /**
     * Form girdilerini doğrular ve hesaplar (tool.php; görünüm betiğiyle aynı sıra ve aynı hata metinleri).
     * @param array<string, string> $in
     * @return array{sonuc: ?array, hata: ?string, hataAlan: string[]}
     */
    public static function form(array $in, array $p): array
    {
        $n = [];
        foreach (self::ALANLAR as $k) {
            $n[$k] = Num::parse($in[$k] ?? '');
        }
        $gercek = ($in['gider'] ?? 'goturu') === 'gercek';
        $hata = static fn (string $m, array $alan): array => ['sonuc' => null, 'hata' => $m, 'hataAlan' => $alan];
        $bad = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
        if ($bad) {
            return $hata('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 240.000,00).', $bad);
        }
        $neg = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && $x < 0));
        if ($neg) {
            return $hata('Tutarlar negatif olamaz.', $neg);
        }
        $big = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && $x > 1e12));
        if ($big) {
            return $hata('Tutar en fazla 1.000.000.000.000 TL olabilir.', $big);
        }
        if (!(($n['konut'] ?? 0.0) > 0) && !(($n['isyeri'] ?? 0.0) > 0) && !(($n['isyeri_stopajsiz'] ?? 0.0) > 0)) {
            return $hata('Konut veya işyeri kira gelirini girin (0\'dan büyük olmalı).', ['konut', 'isyeri', 'isyeri_stopajsiz']);
        }
        if ($n['stopaj'] !== null && $n['stopaj'] > 0 && !(($n['isyeri'] ?? 0.0) > 0)) {
            return $hata('Kesilen stopaj yalnız stopajlı işyeri kirası için girilir.', ['stopaj']);
        }
        if ($n['stopaj'] !== null && $n['stopaj'] > ($n['isyeri'] ?? 0.0)) {
            return $hata('Kesilen stopaj, işyeri brüt kirasından büyük olamaz.', ['stopaj']);
        }
        if ($gercek && $n['gercek_gider'] === null) {
            return $hata('Gerçek gider yönteminde gider toplamını girin (gider yoksa 0 yazın).', ['gercek_gider']);
        }
        try {
            $sonuc = self::hesapla([
                'konut' => $n['konut'] ?? 0.0,
                'isyeri' => $n['isyeri'] ?? 0.0,
                'stopajsiz' => $n['isyeri_stopajsiz'] ?? 0.0,
                'stopajli' => true,
                'stopaj' => $n['stopaj'],
                'gider' => $gercek ? 'gercek' : 'goturu',
                'gercekGider' => $n['gercek_gider'] ?? 0.0,
                'ticari' => ($in['ticari'] ?? '') === '1',
                'digerGayrisafi' => $n['diger_gayrisafi'] ?? 0.0,
                'msi' => $n['msi_stopajsiz'] ?? 0.0,
                'digerBeyan' => $n['diger_beyan'] ?? 0.0,
                'digerKesinti' => $n['diger_kesinti'] ?? 0.0,
            ], $p);
        } catch (\App\Core\Formul\DogrulamaHatasi $e) {   // yayındaki formülün doğrulaması (alan: formülün "alan" anahtarı)
            return $hata($e->getMessage(), $e->alan !== null ? explode(',', $e->alan) : []);
        }
        return ['sonuc' => $sonuc, 'hata' => null, 'hataAlan' => []];
    }
}
