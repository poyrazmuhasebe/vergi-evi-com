<?php
declare(strict_types=1);

namespace App\Tools\Degerartis;

use App\Core\Tax;
use App\Core\Yiufe;

/**
 * Gayrimenkul değer artış kazancı vergisi (GVK mük. md. 80/6 ve mük. md. 81).
 *
 * - Elde tutma süresi: 01.01.2007 ve sonrasında iktisap edilen gayrimenkuller 5 yıl (öncekiler 4 yıl)
 *   dolduktan sonra satılırsa değer artışı vergiye tabi değildir. VUK md. 18 gereği yılla belirlenen süre son yılın
 *   aynı gününde biter: dolum (yıldönümü) günündeki satış hâlâ süre içinde sayılır; vergisiz ilk gün ertesi gündür.
 *   Bu, VUK md. 18 yorumudur; GİB açıklaması veya özelge yoktur, bu yüzden yıldönümü satışında 'yildonumu' uyarısı döner.
 * - Maliyet = alış bedeli + alışta ödenen giderler (tapu harcı vb.).
 * - Endeksleme: satış ayından önceki ay Yİ-ÜFE / alış ayından önceki ay Yİ-ÜFE artışı %10 veya üzerindeyse
 *   maliyet = maliyet × satış endeksi / alış endeksi. Boş bırakılan endeks Yİ-ÜFE tablosundan doldurulur (endeksler()).
 * - Kazanç = satış bedeli − (endeksli) maliyet − satışta ödenen giderler (negatifse 0).
 * - Matrah = kazanç − yıllık istisna; vergi = ücret dışı tarife ile, aynı yıl beyan edilecek diğer gelir
 *   matrahının üzerine eklenen artış vergisi: Tax::incomeTaxCumulative(diğer, matrah, 'diger').
 * Aynı formül görünüm betiğinde birebir tekrarlanır (views/index.php).
 */
final class Calculator
{
    public const ENDEKS_ESIGI = 10.0;
    public const SURE_DEGISIM = '2007-01-01';

    /** Satış tam yıldönümü gününde yapıldığında sonuçta gösterilir (views/index.php aynı metni kullanır). */
    public const YILDONUMU_UYARI = 'Satış tarihi elde tutma süresinin tam yıldönümüne denk geliyor. Araç, VUK md. 18 yorumuna göre yıldönümü gününü süre içinde sayar ve kazancı vergiye tabi gösterir. Bu konuda GİB açıklaması veya özelge bulunmamaktadır (GİB broşürü yalnızca "takvim günü esas alınır" ve "beş tam yıl" ifadelerini kullanır). Sonucu vergi dairesinden veya özelge yoluyla teyit edin.';

    /**
     * @return array{sureYil:int, dolum:string, muafIlkGun:string, gun:int, muaf:bool, yildonumu:bool, endeksVar:bool, endeksArtis:?float, endekslendi:bool,
     *               maliyet:float, endeksliMaliyet:float, kazanc:float, istisna:float, matrah:float, vergi:float, efektif:float}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(
        float $alisBedeli,
        float $satisBedeli,
        \DateTimeImmutable $alisTarihi,
        \DateTimeImmutable $satisTarihi,
        ?float $alisEndeksi = null,
        ?float $satisEndeksi = null,
        float $alisGideri = 0.0,
        float $satisGideri = 0.0,
        float $istisna = 150000.0,
        float $digerMatrah = 0.0,
    ): array {
        foreach ([[$alisBedeli, 'Alış bedelini'], [$satisBedeli, 'Satış bedelini']] as [$n, $ad]) {
            if (!is_finite($n) || $n <= 0 || $n > 1e13) {
                throw new \InvalidArgumentException($ad . ' girin (0\'dan büyük olmalı).');
            }
        }
        foreach ([$alisGideri, $satisGideri, $istisna, $digerMatrah] as $n) {
            if (!is_finite($n) || $n < 0 || $n > 1e13) {
                throw new \InvalidArgumentException('Gider, istisna ve diğer gelir tutarları negatif olamaz.');
            }
        }
        if ($satisTarihi < $alisTarihi) {
            throw new \InvalidArgumentException('Satış tarihi alış tarihinden önce olamaz.');
        }
        if (($alisEndeksi === null) !== ($satisEndeksi === null)) {
            throw new \InvalidArgumentException('Endekslemeyi kullanmak için iki endeks değerini birlikte girin.');
        }
        if ($alisEndeksi !== null && (!is_finite($alisEndeksi) || !is_finite((float) $satisEndeksi) || $alisEndeksi <= 0 || $satisEndeksi <= 0)) {
            throw new \InvalidArgumentException('Yİ-ÜFE endeks değerleri 0\'dan büyük olmalıdır.');
        }

        $sureYil = $alisTarihi->format('Y-m-d') < self::SURE_DEGISIM ? 4 : 5;
        $dolum = self::dolum($alisTarihi, $sureYil);
        $muaf = $satisTarihi > $dolum;
        // Yıldönümü günü: VUK md. 18 yorumu (süre içinde); GİB açıklaması/özelge yok, sonuçta uyarı gösterilir.
        $yildonumu = $satisTarihi->format('Y-m-d') === $dolum->format('Y-m-d');

        $maliyet = $alisBedeli + $alisGideri;
        $endeksVar = $alisEndeksi !== null;
        $endeksArtis = $endeksVar ? ($satisEndeksi - $alisEndeksi) / $alisEndeksi * 100 : null;
        // Artış oranı 6 ondalığa yuvarlanarak karşılaştırılır; kayan nokta sapması tam %10'u eşiğin altına düşürmesin.
        $endekslendi = $endeksVar && round($endeksArtis, 6) >= self::ENDEKS_ESIGI;
        $endeksliMaliyet = $endekslendi ? $maliyet * $satisEndeksi / $alisEndeksi : $maliyet;

        $kazanc = max(0.0, $satisBedeli - $endeksliMaliyet - $satisGideri);
        $istisnaTutar = $muaf ? 0.0 : min($kazanc, $istisna);
        $matrah = $muaf ? 0.0 : $kazanc - $istisnaTutar;
        $vergi = $matrah > 0 ? Tax::incomeTaxCumulative($digerMatrah, $matrah, 'diger') : 0.0;

        return [
            'sureYil' => $sureYil,
            'dolum' => $dolum->format('d.m.Y'),
            'muafIlkGun' => $dolum->modify('+1 day')->format('d.m.Y'),
            'gun' => (int) $alisTarihi->diff($satisTarihi)->days,
            'muaf' => $muaf,
            'yildonumu' => $yildonumu,
            'endeksVar' => $endeksVar,
            'endeksArtis' => $endeksArtis,
            'endekslendi' => $endekslendi,
            'maliyet' => $maliyet,
            'endeksliMaliyet' => $endeksliMaliyet,
            'kazanc' => $kazanc,
            'istisna' => $istisnaTutar,
            'matrah' => $matrah,
            'vergi' => $vergi,
            'efektif' => $kazanc > 0 ? $vergi / $kazanc * 100 : 0.0,
        ];
    }

    /**
     * Endeks alanlarının otomatik doldurulması (Yİ-ÜFE tablosu, App\Core\Yiufe): kullanıcı alanı boş bıraktıysa işlem ayından
     * önceki ayın tablo değeri kullanılır; kullanıcının girdiği değer her zaman önceliklidir. Ay tabloda yoksa (2006 öncesi,
     * henüz yayımlanmamış) uyarı döner ve o taraf boş kalır; bu durumda öbür taraf yalnız tablodan geldiyse o da bırakılır
     * (endekslemesiz hesap). Görünüm betiği aynı kuralı ve aynı metinleri uygular (views/index.php).
     *
     * @param array<string, float>|null $tablo verilmezse Yiufe::all()
     * @return array{alis:?float, satis:?float, kaynak:array{alis:?string, satis:?string}, ay:array{alis:?string, satis:?string}, uyari:list<string>}
     *   kaynak: 'kullanici' | 'tablo' | null
     */
    public static function endeksler(?float $alisEndeksi, ?float $satisEndeksi, ?\DateTimeInterface $alisTarihi, ?\DateTimeInterface $satisTarihi, ?array $tablo = null): array
    {
        $t = $tablo ?? Yiufe::all();
        $out = ['alis' => $alisEndeksi, 'satis' => $satisEndeksi, 'kaynak' => ['alis' => null, 'satis' => null], 'ay' => ['alis' => null, 'satis' => null], 'uyari' => []];
        $eksik = [];
        foreach (['alis' => [$alisTarihi, 'Alış'], 'satis' => [$satisTarihi, 'Satış']] as $k => [$tarih, $ad]) {
            $ym = $tarih !== null ? Yiufe::oncekiAyKodu($tarih) : null;
            $out['ay'][$k] = $ym;
            if ($out[$k] !== null) {
                $out['kaynak'][$k] = 'kullanici';
                continue;
            }
            if ($ym === null) {
                continue;
            }
            $v = $t[$ym] ?? null;
            if ($v !== null) {
                $out[$k] = $v;
                $out['kaynak'][$k] = 'tablo';
                continue;
            }
            $eksik[] = $k;
            $out['uyari'][] = self::eksikUyari($ad, $ym, $t);
        }
        // Tek taraf eksik, öbürü yalnız tablodan geldiyse: endekslemesiz hesap (kullanıcı girdiyse "iki endeks birlikte" hatası korunur).
        if (count($eksik) === 1) {
            $diger = $eksik[0] === 'alis' ? 'satis' : 'alis';
            if ($out['kaynak'][$diger] === 'tablo') {
                $out[$diger] = null;
                $out['kaynak'][$diger] = null;
                $out['uyari'][] = 'Endeksleme yapılmadan hesaplandı.';
            }
        }
        return $out;
    }

    /** Tabloda bulunmayan ay için uyarı metni (views/index.php aynı metni üretir). */
    public static function eksikUyari(string $ad, string $ym, array $tablo): string
    {
        $ilk = (string) array_key_first($tablo);
        $son = (string) array_key_last($tablo);
        $neden = $ym < $ilk ? 'tabloda yok (tablo ' . Yiufe::label($ilk) . ' ayından başlar)'
            : ($ym > $son ? 'henüz yayımlanmadı (son veri: ' . Yiufe::label($son) . ')' : 'tabloda yok');
        return $ad . ' ayından önceki ayın (' . Yiufe::label($ym) . ') Yİ-ÜFE değeri ' . $neden . '; endeksleme için değeri elle girin.';
    }

    /**
     * Elde tutma süresinin bittiği gün (VUK md. 18): son yılın aynı günü; o gün son yılda yoksa (29 Şubat alışı)
     * o ayın son günü. modify('+N years') 29 Şubat'ı 1 Mart'a taşıdığı için kullanılmaz.
     */
    public static function dolum(\DateTimeImmutable $alisTarihi, int $yil): \DateTimeImmutable
    {
        $y = (int) $alisTarihi->format('Y') + $yil;
        $m = (int) $alisTarihi->format('n');
        $ayGun = (int) $alisTarihi->setDate($y, $m, 1)->format('t');
        return $alisTarihi->setDate($y, $m, min((int) $alisTarihi->format('j'), $ayGun));
    }
}
