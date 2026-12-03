<?php
declare(strict_types=1);

namespace App\Tools\Emeklilik;

/**
 * "Ne zaman emekli olurum" hesabı. Sigortalılık başlangıcına göre üç dönem:
 *
 * 1) 08.09.1999 ve öncesi (4/a): 506 s.K. geçici md. 81 (4759 s.K. ile 23.05.2002'de yeniden düzenlenmiş hâli).
 *    - Tam aylık (B bendi; 7438 s.K. / EYT ile yaş şartı aranmaz): kadın 20, erkek 25 yıl sigortalılık + prim günü.
 *      Prim günü, 23.05.2002 tarihindeki sigortalılık süresine göre cinsiyete özgü tablodan bulunur (5000–5975 gün).
 *    - Yaştan (kısmi) aylık (C bendi): 15 yıl sigortalılık + 3600 gün + yaş. Yaş, şartların yerine getirildiği tarihe
 *      göre: 23.05.2002'ye kadar kadın 50 / erkek 55; 24.05.2002–23.05.2005 52/56; 24.05.2005–23.05.2008 54/57;
 *      24.05.2008–23.05.2011 56/58; 24.05.2011–23.05.2014 58/59; 24.05.2014 sonrası 58/60.
 *    4/b (1479 geçici md. 10) ve 4/c (5434 geçici md. 205) hesaplanmaz; EYT sonrası şartlar bilgi notu olarak döner.
 * 2) 09.09.1999 – 30.04.2008 (5510 geçici md. 9): 4/a kadın 58 / erkek 60 yaş ve 7000 gün; ya da aynı yaş + 25 yıl
 *    sigortalılık + 4500 gün. 4/b ve 4/c bu araçta hesaplanmaz (bilgi notu döner: kısmi aylıkta 4/b kadın 60 / erkek 62,
 *    4/c kadın ve erkek 61 yaş + 15 tam yıl).
 * 3) 01.05.2008 ve sonrası: 5510 md. 28 (4/c için Tahsis Tebliği, RG 09.10.2008/27019 md. 8).
 *    - Tam aylık: kadın 58 / erkek 60 + 4/a'da 7200, 4/b ve 4/c'de 9000 gün. Yaş, prim günü şartının doldurulduğu
 *      tarihe göre 2036'dan itibaren kademeli artar (en çok 65).
 *    - Yaştan aylık (md. 28/3, tüm statüler): tam aylık yaşı + 3 (en çok 65) ve 5400 gün; sigortalılık süresi şartı
 *      yoktur. 4/a'da gün, geçici md. 6 uyarınca ilk sigortalılık yılına göre: 2008'de 4600, her takvim yılı +100,
 *      en çok 5400. 4/b ve 4/c'de sabit 5400.
 *
 * Eksik günün tamamlanma tarihi: bugün + tavan(eksik gün × 365 / yıllık prim günü) takvim günü.
 * Aynı hesap görünüm betiğinde birebir tekrarlanır (app/tools/emeklilik/views/index.php).
 */
final class Calculator
{
    /** 506 geçici 81/B: 23.05.2002'deki sigortalılık süresi eşikleri → ilk giriş tarihi üst sınırı (dahil) ve prim günü. */
    public const TAM_TABLO = [
        'k' => [
            ['1984-05-23', 5000], ['1985-05-23', 5000], ['1986-05-23', 5075], ['1987-05-23', 5150], ['1988-05-23', 5225],
            ['1989-05-23', 5300], ['1990-05-23', 5375], ['1991-05-23', 5450], ['1992-05-23', 5525], ['1993-05-23', 5600],
            ['1994-05-23', 5675], ['1995-05-23', 5750], ['1996-05-23', 5825], ['1997-05-23', 5900], ['1999-09-08', 5975],
        ],
        'e' => [
            ['1979-05-23', 5000], ['1980-11-23', 5000], ['1982-05-23', 5075], ['1983-11-23', 5150], ['1985-05-23', 5225],
            ['1986-11-23', 5300], ['1988-05-23', 5375], ['1989-11-23', 5450], ['1991-05-23', 5525], ['1992-11-23', 5600],
            ['1994-05-23', 5675], ['1995-11-23', 5750], ['1997-05-23', 5825], ['1998-11-23', 5900], ['1999-09-08', 5975],
        ],
    ];

    /** 506 geçici 81/C: şartların yerine getirildiği dönemin son günü (dahil; null = sonrası) → [kadın yaşı, erkek yaşı]. */
    public const KISMI_YAS = [
        ['2002-05-23', 50, 55], ['2005-05-23', 52, 56], ['2008-05-23', 54, 57], ['2011-05-23', 56, 58], ['2014-05-23', 58, 59], [null, 58, 60],
    ];

    /**
     * @return array{donem:string, donemAd:string, secenekler:list<array<string,mixed>>, enErken:?int, notlar:list<string>, hesaplanamadi:?string}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(
        string $statu,
        string $cinsiyet,
        \DateTimeImmutable $dogum,
        \DateTimeImmutable $giris,
        int $primGun,
        \DateTimeImmutable $bugun,
        int $yillikGun = 360,
    ): array {
        if (!in_array($statu, ['4a', '4b', '4c'], true)) {
            throw new \InvalidArgumentException('Sigortalılık statüsünü seçin (4/a, 4/b veya 4/c).');
        }
        if (!in_array($cinsiyet, ['k', 'e'], true)) {
            throw new \InvalidArgumentException('Cinsiyet seçin.');
        }
        if ($dogum->format('Y') < '1920' || $dogum >= $bugun) {
            throw new \InvalidArgumentException('Doğum tarihini kontrol edin.');
        }
        if ($giris <= $dogum) {
            throw new \InvalidArgumentException('İlk sigortalılık tarihi doğum tarihinden sonra olmalıdır.');
        }
        if ($giris > $bugun) {
            throw new \InvalidArgumentException('İlk sigortalılık tarihi bugünden sonra olamaz.');
        }
        if ($primGun < 0 || $primGun > 20000) {
            throw new \InvalidArgumentException('Prim gün sayısı 0 ile 20.000 arasında olmalıdır.');
        }
        if ($yillikGun < 1 || $yillikGun > 360) {
            throw new \InvalidArgumentException('Yılda çalışılacak gün 1 ile 360 arasında olmalıdır.');
        }

        $donem = self::donem($statu, $giris);
        $ctx = compact('cinsiyet', 'dogum', 'giris', 'primGun', 'bugun', 'yillikGun');
        $k = $cinsiyet === 'k';
        $secenekler = [];
        $notlar = [];
        $hesaplanamadi = null;

        if ($donem === 'once1999') {
            $donemAd = '08.09.1999 ve öncesi';
            if ($statu === '4a') {
                $secenekler[] = self::secenek($ctx, 'Tam emeklilik (EYT, yaş şartı yok)', null, 0, $k ? 20 : 25, self::once1999TamGun($cinsiyet, $giris));
                $secenekler[] = self::secenek($ctx, 'Yaştan emeklilik (15 yıl, 3600 gün, kısmi aylık)', -2, 0, 15, 3600);
                $notlar[] = '7438 sayılı Kanun (EYT) ile 08.09.1999 öncesi sigortalılar için tam emeklilikte yaş şartı kaldırıldı; sigortalılık süresi ve prim günü şartı devam eder. Prim günü, 23.05.2002 tarihindeki sigortalılık sürenize göre 506 sayılı Kanun geçici 81/B tablosundan bulunur.';
                $notlar[] = 'Yaştan emeklilikte yaş, 15 yıl ve 3600 gün şartlarının yerine getirildiği tarihe göre belirlenir (506 geçici 81/C). Araç, prim günü tamamlanmışsa şartın bugün tamamlandığını varsayar; şartları daha önce (ör. 24.05.2014\'ten önce) tamamladıysanız yaşınız daha düşük olabilir.';
            } else {
                $hesaplanamadi = self::once1999Bilgi($statu);
            }
        } elseif ($donem === '1999_2008') {
            $donemAd = '09.09.1999 – 30.04.2008';
            if ($statu === '4a') {
                $secenekler[] = self::secenek($ctx, 'Tam emeklilik (7000 gün)', $k ? 58 : 60, 0, null, 7000);
                $secenekler[] = self::secenek($ctx, 'Yaş + 25 yıl + 4500 gün', $k ? 58 : 60, 0, 25, 4500);
            } else {
                $hesaplanamadi = self::BILGI_1999_2008;
            }
        } else {
            $donemAd = '01.05.2008 ve sonrası';
            $secenekler[] = self::secenek($ctx, 'Tam emeklilik (' . ($statu === '4a' ? '7200' : '9000') . ' gün)', -1, 0, null, $statu === '4a' ? 7200 : 9000);
            $kismiGun = self::kismiGun($statu, $giris);
            $secenekler[] = self::secenek($ctx, 'Yaştan emeklilik (yaş + 3, ' . $kismiGun . ' gün, kısmi aylık)', -1, 3, null, $kismiGun);
            $notlar[] = '5510 md. 28 uyarınca 58/60 yaş şartı 2036\'dan itibaren kademeli olarak artar (en çok 65). Yaş, prim günü şartının doldurulduğu tarihte geçerli olan yaş haddine göre belirlenir.';
            $notlar[] = $statu === '4a'
                ? 'Yaştan aylıkta (md. 28/3) aranan 5400 gün, 4/a için geçici md. 6 uyarınca ilk sigortalılık yılına göre 4600 günden başlar ve her takvim yılı 100 gün artar.'
                : 'Yaştan aylıkta (md. 28/3) 4/b ve 4/c için 5400 gün aranır; 4600 günden başlayan kademe (geçici md. 6) yalnızca 4/a sigortalılarına uygulanır.';
            if ($statu === '4c' && $giris->format('Y-m-d') <= '2008-09-30') {
                $notlar[] = '01.05.2008 sonrası 4/c\'de şartlar 5510 md. 28\'e göredir (Tahsis Tebliği, RG 27019 md. 8); aylık tutarı 5434\'e göre hesaplanabilir.';
            }
        }
        $enErken = null;
        foreach ($secenekler as $i => $s) {
            if ($enErken === null || $s['tarih'] < $secenekler[$enErken]['tarih']) {
                $enErken = $i;
            }
        }
        return compact('donem', 'donemAd', 'secenekler', 'enErken', 'notlar', 'hesaplanamadi');
    }

    /**
     * Form (GET) değerlerini doğrular ve hesapla() argümanlarına çevirir. JS kapalı istekte geçersiz değer sessizce
     * varsayılana çevrilmez; Türkçe hata verilir. Hesap tarihi boşsa $bugun kullanılır.
     *
     * @param array<string, mixed> $q
     * @return array{statu:string, cins:string, dogum:\DateTimeImmutable, giris:\DateTimeImmutable, prim:int, bugun:\DateTimeImmutable, yillik:int}
     * @throws \InvalidArgumentException
     */
    public static function formdan(array $q, \DateTimeImmutable $bugun): array
    {
        $s = static fn (string $k, string $def = ''): string => trim((string) ($q[$k] ?? $def));
        $statu = $s('statu', '4a');
        if (!in_array($statu, ['4a', '4b', '4c'], true)) {
            throw new \InvalidArgumentException('Sigortalılık statüsünü seçin (4/a, 4/b veya 4/c).');
        }
        $cins = $s('cins', 'k');
        if (!in_array($cins, ['k', 'e'], true)) {
            throw new \InvalidArgumentException('Cinsiyet seçin.');
        }
        $dogum = self::tarih($s('dogum'), $bugun->getTimezone());
        $giris = self::tarih($s('giris'), $bugun->getTimezone());
        if ($dogum === null || $giris === null) {
            throw new \InvalidArgumentException('Doğum tarihi ve ilk sigortalılık tarihini seçin.');
        }
        $prim = $s('prim');
        $yillik = $s('yillik', '360');
        if (!preg_match('/^\d{1,5}$/', $prim) || !preg_match('/^\d{1,3}$/', $yillik)) {
            throw new \InvalidArgumentException('Prim gün sayısını ve yıllık gün sayısını tam sayı olarak girin (ör. 4.500 yerine 4500).');
        }
        $tarihS = $s('tarih');
        $hesapTarihi = $tarihS === '' ? $bugun : self::tarih($tarihS, $bugun->getTimezone());
        if ($hesapTarihi === null) {
            throw new \InvalidArgumentException('Hesap tarihini takvimden geçerli bir tarih olarak seçin ya da boş bırakın.');
        }
        return ['statu' => $statu, 'cins' => $cins, 'dogum' => $dogum, 'giris' => $giris, 'prim' => (int) $prim, 'bugun' => $hesapTarihi, 'yillik' => (int) $yillik];
    }

    /** YYYY-AA-GG biçimindeki geçerli takvim tarihi; değilse null. */
    public static function tarih(string $v, \DateTimeZone $tz): ?\DateTimeImmutable
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && checkdate((int) substr($v, 5, 2), (int) substr($v, 8, 2), (int) substr($v, 0, 4))
            ? new \DateTimeImmutable($v, $tz) : null;
    }

    /** Dönem sınırları 5510 geçici md. 9'a göre tüm statülerde 08.09.1999 ve 30.04.2008'dir ($statu imza uyumu için). */
    public static function donem(string $statu, \DateTimeImmutable $giris): string
    {
        $g = $giris->format('Y-m-d');
        if ($g <= '1999-09-08') {
            return 'once1999';
        }
        return $g <= '2008-04-30' ? '1999_2008' : 'sonra2008';
    }

    /** 09.09.1999 – 30.04.2008 başlangıcında 4/b ve 4/c (5510 geçici md. 9) bilgi notu. */
    public const BILGI_1999_2008 = '4/b ve 4/c sigortalılarında 09.09.1999 – 30.04.2008 arası başlangıçta 5510 sayılı Kanun geçici md. 9 uygulanır: kadın 58, erkek 60 yaşında 25 tam yıl prim/hizmet ya da en az 15 tam yıl ile kısmi aylık (kısmi aylıkta 4/b\'de kadın 60, erkek 62 yaş; 4/c\'de kadın ve erkek 61 yaş). Bu kurallar araçta tarih olarak hesaplanmaz; SGK hizmet dökümünüzle kontrol edin.';

    /** 08.09.1999 ve öncesi 4/b ve 4/c için EYT (7438 s.K.) sonrası şartlar; hizmet yılı girdisi olmadığından hesaplanmaz. */
    public static function once1999Bilgi(string $statu): string
    {
        return $statu === '4b'
            ? '4/b (Bağ-Kur), 08.09.1999 ve öncesi başlangıç: 1479 sayılı Kanun geçici md. 10 uyarınca 03.03.2023 sonrası başvuruda yaş aranmadan kadın 20, erkek 25 tam yıl prim ödemesiyle tam aylık bağlanır (7438 s.K.). Araç bu süreyi tarih olarak hesaplamaz; 15 tam yıl ile kısmi aylığın yaş tablosu resmî metinle doğrulanamadığından gösterilmez. Prim sürenizi SGK hizmet dökümünüzle kontrol edin.'
            : '4/c (Emekli Sandığı), 08.09.1999 ve öncesi başlangıç: 5434 sayılı Kanun geçici md. 205 uyarınca yaş aranmadan kadın 20, erkek 25 fiilî hizmet yılı ile emekli olunur (7438 s.K.). Araç fiilî hizmet süresini prim gününden hesaplamaz; hizmet sürenizi SGK hizmet dökümünüzle kontrol edin.';
    }

    /** 5510 md. 28/3 yaştan aylık gün şartı: 4/a'da geçici md. 6 kademesi, 4/b ve 4/c'de sabit 5400. */
    public static function kismiGun(string $statu, \DateTimeImmutable $giris): int
    {
        return $statu === '4a' ? self::sonra2008KismiGun($giris) : 5400;
    }

    /** 506 geçici 81/B tablosu: ilk giriş tarihine (23.05.2002'deki sigortalılık süresine) göre tam aylık prim günü. */
    public static function once1999TamGun(string $cinsiyet, \DateTimeImmutable $giris): int
    {
        $g = $giris->format('Y-m-d');
        foreach (self::TAM_TABLO[$cinsiyet === 'k' ? 'k' : 'e'] as [$son, $gun]) {
            if ($g <= $son) {
                return $gun;
            }
        }
        return 5975;
    }

    /** 506 geçici 81/C: 15 yıl + 3600 gün şartının tamamlandığı tarih ($kosul) ve doğum tarihine göre yaş. */
    public static function once1999KismiYas(string $cinsiyet, \DateTimeImmutable $dogum, \DateTimeImmutable $kosul): int
    {
        foreach (self::KISMI_YAS as [$son, $yk, $ye]) {
            $yas = $cinsiyet === 'k' ? $yk : $ye;
            $t = max($kosul, $dogum->modify('+' . $yas . ' years'));
            if ($son === null || $t->format('Y-m-d') <= $son) {
                return $yas;
            }
        }
        return $cinsiyet === 'k' ? 58 : 60;
    }

    /** 5510 geçici md. 6: 28/3'teki 5400 gün, 2008'de sigortalı sayılanlar için 4600; her takvim yılı başında +100. */
    public static function sonra2008KismiGun(\DateTimeImmutable $giris): int
    {
        return min(5400, 4600 + 100 * max(0, (int) $giris->format('Y') - 2008));
    }

    /** 2008 sonrası yaş: prim günü şartının doldurulduğu yıla göre 58/60'a eklenen kademe (+ $ek), en çok 65. */
    public static function kademeYas(string $cinsiyet, int $yil, int $ek = 0): int
    {
        $add = $yil < 2036 ? 0 : min(7, intdiv($yil - 2036, 2) + 1);
        return min(65, ($cinsiyet === 'k' ? 58 : 60) + $add + $ek);
    }

    /**
     * @param array{cinsiyet:string, dogum:\DateTimeImmutable, giris:\DateTimeImmutable, primGun:int, bugun:\DateTimeImmutable, yillikGun:int} $c
     * @param ?int $yas null: yaş şartı yok · -1: 2008 sonrası kademeli yaş · -2: 506 geçici 81/C tablosu · diğer: sabit yaş
     * @return array<string, mixed>
     */
    private static function secenek(array $c, string $ad, ?int $yas, int $ek, ?int $sigortaYil, int $gun): array
    {
        $eksik = max(0, $gun - $c['primGun']);
        $gunTarih = $c['bugun']->modify('+' . (int) ceil($eksik * 365 / $c['yillikGun']) . ' days');
        $sigortaTarih = $sigortaYil === null ? null : $c['giris']->modify('+' . $sigortaYil . ' years');
        $kosul = $sigortaTarih !== null && $sigortaTarih > $gunTarih ? $sigortaTarih : $gunTarih;
        if ($yas === -1) {
            $yas = self::kademeYas($c['cinsiyet'], (int) $gunTarih->format('Y'), $ek);
        } elseif ($yas === -2) {
            $yas = self::once1999KismiYas($c['cinsiyet'], $c['dogum'], $kosul);
        }
        $yasTarih = $yas === null ? null : $c['dogum']->modify('+' . $yas . ' years');
        $tarih = $yasTarih !== null && $yasTarih > $kosul ? $yasTarih : $kosul;
        return [
            'ad' => $ad,
            'yas' => $yas,
            'sigortaYil' => $sigortaYil,
            'gun' => $gun,
            'eksik' => $eksik,
            'gunTarih' => $gunTarih->format('d.m.Y'),
            'sigortaTarih' => $sigortaTarih?->format('d.m.Y'),
            'yasTarih' => $yasTarih?->format('d.m.Y'),
            'tarih' => $tarih->format('Y-m-d'),
            'tarihTr' => $tarih->format('d.m.Y'),
            'yasinda' => $c['dogum']->diff($tarih)->y,
            'saglandi' => $tarih <= $c['bugun'],
        ];
    }
}
