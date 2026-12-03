<?php
declare(strict_types=1);

namespace App\Tools\Yenidendegerleme;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;

/**
 * Amortismana tabi iktisadi kıymetlerin yeniden değerlemesi (VUK mük. 298/Ç; 7338 s.K., 537 Sıra No. VUK GT).
 *
 * - Oran: (B) fıkrasına göre ilan edilen yeniden değerleme oranı (yıl sonu) ya da geçici vergi dönemi oranı
 *   (Yİ-ÜFE 3, 6, 9 aylık değişim, KVK sirküleri). İktisap ayına göre endeks ya da kıst oran yoktur.
 * - Esas: değerleme döneminin başındaki yasal kayıtlı değerler (cari dönem amortismanı ayrılmadan önce).
 *   Ayrılmamış amortisman ayrılmış sayılır: aktife giriş yılı ve amortisman oranı girilirse birikmiş amortisman
 *   en az brüt × oran × (değerleme yılı − giriş yılı) kabul edilir (normal yöntem, tam yıl varsayımı).
 * - Yeni brüt = brüt × (1 + o); yeni birikmiş amortisman = birikmiş × (1 + o); değer artışı = net × o (537, 1. örnek).
 * - Aynı yıl önceki geçici dönemde değerleme yapıldıysa yeni oran yine yıl başı değerine uygulanır, yalnız fark
 *   kaydedilir: net × (o − o_önceki) (537, 3. örnek).
 * - Amortisman yeni değer üzerinden: yıllık = yeni brüt × oran; geçici dönemde kümülatif = yeni brüt × oran × k/4,
 *   bu dönem = kümülatif − önceki dönemlerin kümülatifi (önceki değerlemenin brütü × oran × (k−1)/4). Net değerle sınırlı.
 * Aynı hesap ve aynı hata metinleri görünüm betiğinde birebir tekrarlanır (views/index.php).
 *
 * Formül sistemi: hesapla() önce yayındaki formülle (Yönetim → Hesaplama formülleri; ilk hâli app/tools/yenidendegerleme/formul.json)
 * çalışır. Kıymet satırı denetimi (kontrol; satır numaralı mesajlar), oran tablosundan seçim ve notlar burada kalır: kontrol hata
 * verirse formül çağrılmaz, aşağıdaki kod aynı sırayla aynı hatayı verir. Yayında sürüm yoksa ya da formül hata verirse kod (yedek) çalışır.
 */
final class Calculator
{
    public const KEY = 'yeniden_degerleme_oranlari';
    public const VARSAYILAN = '{"2025": {"g1": 3.30, "g2": 9.23, "g3": 16.60, "yil": 25.49}, "2026": {"g1": 4.19, "g2": 11.51, "g3": 19.64, "yil": 27.83}}';
    public const SATIR_MIN = 5;
    public const SATIR_MAX = 10;

    /** Değerleme dönemi → geçici vergi dönemi sırası (yıl sonu = 4). */
    public const DONEMLER = ['g1' => 1, 'g2' => 2, 'g3' => 3, 'yil' => 4];
    public const DONEM_AD = [
        'g1' => '1. geçici dönem (Ocak–Mart)',
        'g2' => '2. geçici dönem (Nisan–Haziran)',
        'g3' => '3. geçici dönem (Temmuz–Eylül)',
        'yil' => 'Hesap dönemi sonu (4. dönem)',
    ];

    /** Hata ve not metinlerinde kullanılan kısa ad. */
    public const DONEM_KISA = ['g1' => '1. geçici dönem', 'g2' => '2. geçici dönem', 'g3' => '3. geçici dönem', 'yil' => 'yıl sonu'];

    public const TURLER = [
        'amortismana' => 'Amortismana tabi kıymet',
        'arsa' => 'Arsa / arazi',
        'stok' => 'Stok (emtia)',
        'satkirala' => 'Sat-kirala-geri al / kira sertifikası konusu',
        'yeni' => 'Bu hesap döneminde aktife girdi',
        'yatirim' => 'Yapılmakta olan yatırım',
    ];

    /** Yeniden değerlenemeyen kıymet türlerinin hata metinleri (537 Sıra No. VUK GT). */
    public const TUR_HATA = [
        'arsa' => 'arsa ve araziler amortismana tabi olmadığı için yeniden değerlenemez.',
        'stok' => 'stoklar (emtia niteliğindeki kıymetler) yeniden değerlemeye konu edilemez.',
        'satkirala' => 'sat-kirala-geri al işlemine veya kira sertifikası ihracına konu kıymetler yeniden değerlenemez.',
        'yeni' => 'değerlemenin yapıldığı hesap döneminde aktife giren kıymetler o dönemde yeniden değerlenemez; izleyen dönemden itibaren değerlenebilir.',
        'yatirim' => 'yapılmakta olan yatırımlar aktifleştirilmeden yeniden değerlenemez; aktifleştirildikleri dönemden sonra değerlenebilir.',
    ];

    /**
     * Oran tablosu (Site Ayarları JSON'u). Geçersiz değerler atlanır; tablo boşsa varsayılan kullanılır.
     * @return array<int, array{g1:?float, g2:?float, g3:?float, yil:?float, yilDurum:?string}> yıla göre artan
     */
    public static function oranlar(?string $json = null): array
    {
        $out = self::parseOranlar($json ?? self::VARSAYILAN);
        return $out ?: self::parseOranlar(self::VARSAYILAN);
    }

    /** @return array<int, array{g1:?float, g2:?float, g3:?float, yil:?float, yilDurum:?string}> */
    private static function parseOranlar(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }
        $out = [];
        foreach ($data as $y => $v) {
            if (!preg_match('/^\d{4}$/', (string) $y) || !is_array($v)) {
                continue;
            }
            $row = ['g1' => null, 'g2' => null, 'g3' => null, 'yil' => null, 'yilDurum' => null];
            foreach (['g1', 'g2', 'g3', 'yil'] as $k) {
                $r = $v[$k] ?? null;
                $r = is_string($r) ? str_replace(',', '.', trim($r)) : $r;
                if (is_numeric($r) && (float) $r >= 0 && (float) $r <= 1000) {
                    $row[$k] = (float) $r;
                }
            }
            $row['yilDurum'] = isset($v['yilDurum']) && is_string($v['yilDurum']) && $v['yilDurum'] !== '' ? $v['yilDurum'] : null;
            if ($row['g1'] !== null || $row['g2'] !== null || $row['g3'] !== null || $row['yil'] !== null) {
                $out[(int) $y] = $row;
            }
        }
        ksort($out);
        return $out;
    }

    /** İçinde bulunulan yıl tabloda varsa o, yoksa ondan önceki son yıl, o da yoksa tablodaki ilk yıl. */
    public static function varsayilanYil(array $oranlar, ?\DateTimeImmutable $bugun = null): int
    {
        $buYil = (int) ($bugun ?? new \DateTimeImmutable('now', new \DateTimeZone('Europe/Istanbul')))->format('Y');
        $sec = null;
        foreach (array_keys($oranlar) as $y) {
            if ($y <= $buYil) {
                $sec = $y;
            }
        }
        return $sec ?? (int) array_key_first($oranlar);
    }

    /**
     * Yıl ve dönem seçimlerini doğrular (tool.php). Boş değer varsayılana döner; tabloda olmayan yıl (ör. 2024, 2030) ya da
     * geçersiz dönem sessizce varsayılana dönmez: Türkçe hata ve işaretlenecek alanlar döner (hesap yapılmaz).
     * @param array<string, string> $in yil, ddonem, onceki
     * @return array{hata:string, hataAlan:string[]}|null
     */
    public static function secimHatasi(array $in, array $oranlar): ?array
    {
        $s = static fn (string $k): string => trim((string) ($in[$k] ?? ''));
        $hata = [];
        $alan = [];
        $yil = $s('yil');
        if ($yil !== '' && !(preg_match('/^\d{4}$/', $yil) && isset($oranlar[(int) $yil]))) {
            $hata[] = 'Seçilen yıl (' . mb_substr($yil, 0, 12) . ') için yeniden değerleme oranı tablosu yok; ' . implode(' veya ', array_keys($oranlar)) . ' yılını seçin.';
            $alan[] = 'yil';
        }
        if ($s('ddonem') !== '' && !array_key_exists($s('ddonem'), self::DONEMLER)) {
            $hata[] = 'Geçersiz değerleme dönemi; 1., 2., 3. geçici dönem ya da hesap dönemi sonunu seçin.';
            $alan[] = 'ddonem';
        }
        if ($s('onceki') !== '' && !in_array($s('onceki'), ['yok', 'g1', 'g2', 'g3'], true)) {
            $hata[] = 'Geçersiz önceki değerleme seçimi; "Hayır" ya da bir geçici dönem seçin.';
            $alan[] = 'onceki';
        }
        return $hata ? ['hata' => implode(' ', $hata), 'hataAlan' => $alan] : null;
    }

    /**
     * Form girdilerinden hesap (sunucu tarafı; görünüm betiğindeki calc() ile aynı sıra ve metinler).
     * @param array<string, string> $in yil, ddonem, onceki, oran, onceki_oran, ad1..10, tur1..10, brut1..10, bir1..10, aor1..10, giris1..10
     * @return array{sonuc:?array, hata:?string, hataAlan:string[]}
     */
    public static function form(array $in, array $oranlar): array
    {
        $fail = static fn (string $m, array $alan): array => ['sonuc' => null, 'hata' => $m, 'hataAlan' => $alan];
        $s = static fn (string $k): string => trim((string) ($in[$k] ?? ''));
        $yil = (int) $s('yil');
        $donem = array_key_exists($s('ddonem'), self::DONEMLER) ? $s('ddonem') : 'yil';
        $onceki = in_array($s('onceki'), ['g1', 'g2', 'g3'], true) ? $s('onceki') : 'yok';

        $n = [];
        foreach (['oran', 'onceki_oran'] as $k) {
            $n[$k] = \App\Core\Num::parse($s($k));
        }
        for ($i = 1; $i <= self::SATIR_MAX; $i++) {
            foreach (['brut', 'bir', 'aor'] as $k) {
                $n[$k . $i] = \App\Core\Num::parse($s($k . $i));
            }
        }
        $bad = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
        if ($bad) {
            return $fail('Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 200.000,00).', $bad);
        }
        $badYil = [];
        for ($i = 1; $i <= self::SATIR_MAX; $i++) {
            if ($s('giris' . $i) !== '' && !preg_match('/^\d{4}$/', $s('giris' . $i))) {
                $badYil[] = 'giris' . $i;
            }
        }
        if ($badYil) {
            return $fail('Aktife giriş yılını dört haneli yazın (ör. 2019).', $badYil);
        }
        $neg = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && $x < 0));
        if ($neg) {
            return $fail('Tutar ve oranlar negatif olamaz.', $neg);
        }
        $big = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && $x > 1e13));
        if ($big) {
            return $fail('Tutar en fazla 10.000.000.000.000 TL olabilir.', $big);
        }

        $kiymetler = [];
        for ($i = 1; $i <= self::SATIR_MAX; $i++) {
            if ($n['brut' . $i] === null && $n['bir' . $i] === null && $n['aor' . $i] === null && $s('giris' . $i) === '') {
                continue;
            }
            $tur = $s('tur' . $i);
            $kiymetler[] = [
                'satir' => $i,
                'ad' => mb_substr($s('ad' . $i), 0, 80),
                'tur' => array_key_exists($tur, self::TURLER) ? $tur : 'amortismana',
                'brut' => $n['brut' . $i] ?? 0.0,
                'birikmis' => $n['bir' . $i] ?? 0.0,
                'amortOran' => $n['aor' . $i],
                'girisYili' => $s('giris' . $i) !== '' ? (int) $s('giris' . $i) : null,
            ];
        }
        if ($kiymetler === []) {
            return $fail('En az bir kıymetin brüt değerini (maliyet bedelini) girin.', ['brut1']);
        }
        if ($n['oran'] !== null && $n['oran'] > 1000) {
            return $fail('Yeniden değerleme oranı en fazla %1.000 olabilir.', ['oran']);
        }
        if ($n['onceki_oran'] !== null && $n['onceki_oran'] > 1000) {
            return $fail('Yeniden değerleme oranı en fazla %1.000 olabilir.', ['onceki_oran']);
        }
        if ($onceki !== 'yok' && self::DONEMLER[$onceki] >= self::DONEMLER[$donem]) {
            return $fail('Önceki değerleme dönemi, uygulanacak dönemden önce olmalıdır.', ['onceki']);
        }
        $tablo = $oranlar[$yil] ?? null;
        $oran = $n['oran'] ?? ($tablo[$donem] ?? null);
        if ($oran === null) {
            return $fail($yil . ' ' . self::DONEM_KISA[$donem] . ' için tabloda oran yok; oranı "Uygulanacak oran" alanına yazın.', ['oran']);
        }
        $oncekiOran = null;
        if ($onceki !== 'yok') {
            $oncekiOran = $n['onceki_oran'] ?? ($tablo[$onceki] ?? null);
            if ($oncekiOran === null) {
                return $fail($yil . ' ' . self::DONEM_KISA[$onceki] . ' için tabloda oran yok; oranı "Önceki dönemde uygulanan oran" alanına yazın.', ['onceki_oran']);
            }
        }
        $k = self::kontrol($kiymetler, $yil);
        if ($k !== null) {
            return $fail($k[0], $k[1]);
        }
        try {
            $sonuc = self::hesapla($kiymetler, $yil, $oran, $oncekiOran, $donem, $onceki);
        } catch (\InvalidArgumentException $e) {
            // Yayındaki formülün doğrulaması (yönetici kuralı); alan varsa o işaretlenir
            return $fail($e->getMessage(), $e instanceof \App\Core\Formul\DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : []);
        }
        if ($n['oran'] === null && $donem === 'yil' && ($tablo['yilDurum'] ?? null) === 'bekleniyor') {
            array_unshift($sonuc['notlar'], $yil . ' yıl sonu oranı (%' . \App\Core\Num::format($oran) . ') Ekim ayı Yİ-ÜFE verisinden hesaplanmıştır; Bakanlık tebliği henüz yayımlanmadı. Tebliğdeki oranı "Uygulanacak oran" alanına yazarak kontrol edin.');
        }
        return ['sonuc' => $sonuc, 'hata' => null, 'hataAlan' => []];
    }

    /**
     * Kıymet satırlarının kontrolü. Hata varsa [mesaj, [alan adları]] döner.
     * @param list<array{satir:int, ad:string, tur:string, brut:float, birikmis:float, amortOran:?float, girisYili:?int}> $kiymetler
     * @return array{0:string, 1:string[]}|null
     */
    public static function kontrol(array $kiymetler, int $yil): ?array
    {
        foreach ($kiymetler as $x) {
            $i = $x['satir'];
            $ad = $i . '. satır' . ($x['ad'] !== '' ? ' (' . $x['ad'] . ')' : '');
            if (!($x['brut'] > 0)) {
                return [$ad . ': brüt değeri (maliyet bedelini) girin.', ['brut' . $i]];
            }
            if ($x['tur'] !== 'amortismana') {
                return [$ad . ': ' . (self::TUR_HATA[$x['tur']] ?? 'bu kıymet yeniden değerlenemez.'), ['tur' . $i]];
            }
            if ($x['girisYili'] !== null && $x['girisYili'] > $yil) {
                return [$ad . ': aktife giriş yılı değerleme yılından sonra olamaz.', ['giris' . $i]];
            }
            if ($x['girisYili'] !== null && $x['girisYili'] === $yil) {
                return [$ad . ': ' . self::TUR_HATA['yeni'], ['giris' . $i]];
            }
            if ($x['birikmis'] > $x['brut']) {
                return [$ad . ': birikmiş amortisman brüt değerden büyük olamaz.', ['bir' . $i]];
            }
            if ($x['amortOran'] !== null && $x['amortOran'] > 100) {
                return [$ad . ': amortisman oranı %100\'den büyük olamaz.', ['aor' . $i]];
            }
        }
        return null;
    }

    /**
     * @param list<array{satir:int, ad:string, tur:string, brut:float, birikmis:float, amortOran:?float, girisYili:?int}> $kiymetler
     * @param float $oran uygulanacak yeniden değerleme oranı (%)
     * @param ?float $oncekiOran aynı yıl önceki geçici dönemde uygulanan oran (%), yoksa null
     * @param string $donem g1|g2|g3|yil
     * @param string $onceki yok|g1|g2|g3
     * @throws \InvalidArgumentException
     */
    public static function hesapla(array $kiymetler, int $yil, float $oran, ?float $oncekiOran = null, string $donem = 'yil', string $onceki = 'yok'): array
    {
        $f = self::formul($kiymetler, $yil, $oran, $oncekiOran, $donem, $onceki);
        if ($f !== null) {
            return $f;
        }
        if ($kiymetler === []) {
            throw new \InvalidArgumentException('En az bir kıymetin brüt değerini (maliyet bedelini) girin.');
        }
        if (!is_finite($oran) || $oran < 0 || $oran > 1000) {
            throw new \InvalidArgumentException('Yeniden değerleme oranı 0 ile %1.000 arasında olmalıdır.');
        }
        if (!isset(self::DONEMLER[$donem])) {
            throw new \InvalidArgumentException('Değerleme dönemini seçin.');
        }
        if ($onceki !== 'yok' && (!in_array($onceki, ['g1', 'g2', 'g3'], true) || self::DONEMLER[$onceki] >= self::DONEMLER[$donem])) {
            throw new \InvalidArgumentException('Önceki değerleme dönemi, uygulanacak dönemden önce olmalıdır.');
        }
        if ($onceki !== 'yok' && ($oncekiOran === null || !is_finite($oncekiOran) || $oncekiOran < 0 || $oncekiOran > 1000)) {
            throw new \InvalidArgumentException('Önceki dönemde uygulanan oranı girin.');
        }
        $k = self::kontrol($kiymetler, $yil);
        if ($k !== null) {
            throw new \InvalidArgumentException($k[0]);
        }
        $o = $oran / 100;
        $op = $onceki === 'yok' ? 0.0 : (float) $oncekiOran / 100;
        $kd = self::DONEMLER[$donem];
        // Bu dönemin amortismanı yalnız geçici dönemde ya da yıl içinde önceki değerleme varsa ayrıca gösterilir.
        $donemli = $kd < 4 || $onceki !== 'yok';

        $rows = [];
        $sumKeys = ['brut', 'birikmis', 'esasBirikmis', 'ayrilmisSayilan', 'net', 'yeniBrut', 'yeniBirikmis', 'yeniNet', 'artis', 'oncekiArtis', 'kaydedilecek', 'brutFark', 'birFark', 'yillikAmort', 'kumAmort', 'oncekiKumAmort', 'donemAmort'];
        $top = array_fill_keys($sumKeys, 0.0);
        $amortVar = false;
        foreach ($kiymetler as $x) {
            $brut = $x['brut'];
            $r = $x['amortOran'];
            $gereken = $r !== null && $x['girisYili'] !== null ? min($brut, $brut * $r / 100 * ($yil - $x['girisYili'])) : null;
            $esas = $gereken !== null ? max($x['birikmis'], $gereken) : $x['birikmis'];
            $net = $brut - $esas;
            $yeniBrut = $brut * (1 + $o);
            $yeniBir = $esas * (1 + $o);
            $yeniNet = $net * (1 + $o);
            $artis = $net * $o;
            $oncekiArtis = $net * $op;
            $row = [
                'satir' => $x['satir'], 'ad' => $x['ad'], 'brut' => $brut, 'birikmis' => $x['birikmis'], 'gereken' => $gereken,
                'esasBirikmis' => $esas, 'ayrilmisSayilan' => $esas - $x['birikmis'], 'net' => $net,
                'yeniBrut' => $yeniBrut, 'yeniBirikmis' => $yeniBir, 'yeniNet' => $yeniNet,
                'artis' => $artis, 'oncekiArtis' => $oncekiArtis, 'kaydedilecek' => $artis - $oncekiArtis,
                'brutFark' => $brut * ($o - $op), 'birFark' => $esas * ($o - $op),
                'yillikAmort' => null, 'kumAmort' => null, 'oncekiKumAmort' => null, 'donemAmort' => null,
            ];
            if ($r !== null) {
                $amortVar = true;
                $row['yillikAmort'] = min($yeniBrut * $r / 100, $yeniNet);
                if ($donemli) {
                    $oncekiBrut = $brut * (1 + $op);
                    $oncekiNet = $net * (1 + $op);
                    $row['kumAmort'] = min($yeniBrut * $r / 100 * $kd / 4, $yeniNet);
                    $row['oncekiKumAmort'] = $kd > 1 ? min($oncekiBrut * $r / 100 * ($kd - 1) / 4, $oncekiNet) : 0.0;
                    $row['donemAmort'] = max(0.0, $row['kumAmort'] - $row['oncekiKumAmort']);
                }
            }
            foreach ($sumKeys as $s) {
                $top[$s] += (float) ($row[$s] ?? 0.0);
            }
            $rows[] = $row;
        }

        return [
            'yil' => $yil, 'oran' => $oran, 'oncekiOran' => $onceki === 'yok' ? null : (float) $oncekiOran,
            'donem' => $donem, 'onceki' => $onceki, 'k' => $kd, 'donemli' => $donemli, 'amortVar' => $amortVar,
            'rows' => $rows, 'toplam' => $top, 'notlar' => self::notlar($top, $oran, $oncekiOran, $onceki, $kd, $donemli, $amortVar),
        ];
    }

    /** Sonuç açıklama notları (toplamlar ve seçimlerden; formül ve yedek hesap ortak). */
    private static function notlar(array $top, float $oran, ?float $oncekiOran, string $onceki, int $kd, bool $donemli, bool $amortVar): array
    {
        $notlar = [];
        if ($top['ayrilmisSayilan'] > 0.004) {
            $notlar[] = 'Ayrılmamış amortisman ayrılmış sayıldı: birikmiş amortisman, aktife giriş yılı ve amortisman oranına göre ayrılması gereken tutara tamamlandı (toplam ' . \App\Core\Num::tl($top['ayrilmisSayilan']) . ' TL). Değerleme bu tutar düşülmüş net değer üzerinden yapıldı.';
        }
        if ($onceki !== 'yok') {
            $notlar[] = 'Oran yıl başı değerlerine uygulandı; ' . self::DONEM_KISA[$onceki] . 'de kaydedilen ' . \App\Core\Num::tl($top['oncekiArtis']) . ' TL düşülerek yalnız fark kaydedilir.';
            if ($oran < (float) $oncekiOran) {
                $notlar[] = 'Uygulanan oran önceki dönemde uygulanan orandan düşük; kaydedilecek fark negatiftir (kayıt ters yönlüdür).';
            }
        }
        if ($amortVar && $donemli) {
            $notlar[] = $kd < 4
                ? 'Bu dönem amortismanı: yeni brüt × oran × ' . $kd . '/4 kümülatif tutardan önceki geçici dönemlerde ayrılan kümülatif amortisman düşülerek bulundu' . ($onceki === 'yok' && $kd > 1 ? ' (önceki dönemlerin değerlenmemiş tutarlar üzerinden ayrıldığı varsayıldı).' : '.')
                : 'Yıl sonu amortismanı: yeni brüt × oran yıllık tutarından önceki geçici dönemlerde ayrılan kümülatif amortisman düşülerek bulundu.';
        }
        return $notlar;
    }

    /**
     * Yayındaki formülle hesap; formül yoksa/bozuksa ya da kıymet satırı kontrolü hata verirse null (yedek hesap aynı hatayı verir).
     * Doğrulama hatası DogrulamaHatasi (InvalidArgumentException) fırlar.
     */
    private static function formul(array $kiymetler, int $yil, float $oran, ?float $oncekiOran, string $donem, string $onceki): ?array
    {
        if (self::kontrol($kiymetler, $yil) !== null) {
            return null;
        }
        $liste = [];
        foreach ($kiymetler as $x) {
            foreach ([$x['brut'], $x['birikmis'], $x['amortOran'] ?? 0.0] as $v) {
                if (!is_finite((float) $v)) {
                    return null;
                }
            }
            $liste[] = ['brut' => $x['brut'], 'birikmis' => $x['birikmis'], 'amort_oran' => $x['amortOran'], 'giris_yili' => $x['girisYili']];
        }
        $c = Arac::calistir('yenidendegerleme', ['kiymetler' => $liste, 'yil' => (float) $yil, 'oran' => $oran, 'donem' => $donem, 'onceki' => $onceki,
            'onceki_oran_var' => $oncekiOran === null ? 0.0 : 1.0, 'onceki_oran' => $oncekiOran ?? 0.0]);
        if ($c === null) {
            return null;
        }
        $sumKeys = ['brut', 'birikmis', 'esasBirikmis', 'ayrilmisSayilan', 'net', 'yeniBrut', 'yeniBirikmis', 'yeniNet', 'artis', 'oncekiArtis', 'kaydedilecek', 'brutFark', 'birFark', 'yillikAmort', 'kumAmort', 'oncekiKumAmort', 'donemAmort'];
        $pl = $c['rows'] ?? null;
        $ok = $pl instanceof Plan && count($pl->satirlar) === count($liste) && is_float($c['k'] ?? null) && is_bool($c['donemli'] ?? null) && is_bool($c['amortVar'] ?? null);
        $top = [];
        foreach ($sumKeys as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
            $top[$k] = $c[$k] ?? null;
        }
        $rows = [];
        $j = 0;
        foreach ($ok ? $kiymetler : [] as $x) {
            $r = $pl->satirlar[$j++];
            foreach (['gereken', ...array_slice($sumKeys, 2)] as $k) {
                $ok = $ok && is_float($r[$k] ?? null);
            }
            if (!$ok) {
                break;
            }
            // Oran girilmeyen satırda amortisman sütunları, dönem amortismanı yoksa dönem sütunları boş (koddaki null)
            $amort = $x['amortOran'] !== null;
            $donemAmort = $amort && $c['donemli'];
            $rows[] = [
                'satir' => $x['satir'], 'ad' => $x['ad'], 'brut' => $x['brut'], 'birikmis' => $x['birikmis'],
                'gereken' => $amort && $x['girisYili'] !== null ? $r['gereken'] : null,
                'esasBirikmis' => $r['esasBirikmis'], 'ayrilmisSayilan' => $r['ayrilmisSayilan'], 'net' => $r['net'],
                'yeniBrut' => $r['yeniBrut'], 'yeniBirikmis' => $r['yeniBirikmis'], 'yeniNet' => $r['yeniNet'],
                'artis' => $r['artis'], 'oncekiArtis' => $r['oncekiArtis'], 'kaydedilecek' => $r['kaydedilecek'],
                'brutFark' => $r['brutFark'], 'birFark' => $r['birFark'],
                'yillikAmort' => $amort ? $r['yillikAmort'] : null, 'kumAmort' => $donemAmort ? $r['kumAmort'] : null,
                'oncekiKumAmort' => $donemAmort ? $r['oncekiKumAmort'] : null, 'donemAmort' => $donemAmort ? $r['donemAmort'] : null,
            ];
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'yenidendegerleme']);
            return null;
        }
        $kd = (int) $c['k'];
        return [
            'yil' => $yil, 'oran' => $oran, 'oncekiOran' => $onceki === 'yok' ? null : (float) $oncekiOran,
            'donem' => $donem, 'onceki' => $onceki, 'k' => $kd, 'donemli' => $c['donemli'], 'amortVar' => $c['amortVar'],
            'rows' => $rows, 'toplam' => $top, 'notlar' => self::notlar($top, $oran, $oncekiOran, $onceki, $kd, $c['donemli'], $c['amortVar']),
        ];
    }
}
