<?php
declare(strict_types=1);

namespace App\Tools\Emeklimaasi;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * Tahmini emekli aylığı — 5510 sayılı Kanun md. 29'un basitleştirilmiş hâli (yalnızca 2008 sonrası hizmet).
 *
 *   aylık bağlama oranı (ABO) = min(üst sınır, prim günü / 360 × her 360 gün için oran)
 *   hesaplanan aylık          = ortalama aylık kazanç × ABO / 100
 *   ödenecek aylık            = max(hesaplanan aylık, en düşük aylık [taban tamamlaması])
 *
 * Ortalama aylık kazanç kullanıcıdan güncellenmiş (TÜFE + büyüme ile) hâliyle alınır.
 *
 * 4/b (Bağ-Kur) kipi: 2008 sonrası hizmette formül 4/a ile aynıdır (5510 md. 29). Fark yalnız yaşlılık aylığının genel prim günü
 * şartıdır: 4/b'de 9.000 gün (md. 28/2-a; emeklimaasi_gun_sarti_4b) — gün bunun altındaysa hesap yapılır, gunSartUyari = 1 döner.
 * 2008 öncesi 4/b hizmeti (1479 s.K.; 5510 geç. md. 2 kısmi aylıklar) bu araçta hesaplanmaz; görünüm açık uyarı verir.
 * Aynı formül görünüm betiğinde birebir tekrarlanır (app/tools/emeklimaasi/views/index.php).
 *
 * Formül sistemi: yayında bir sürüm varsa hesap onunla yapılır (ilk tanım app/tools/emeklimaasi/formul.json);
 * yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    /** Sigortalılık statüleri (form değeri => etiket). */
    public const STATULER = ['4a' => '4/a (SSK, hizmet akdiyle)', '4b' => '4/b (Bağ-Kur, kendi adına)'];
    public const STATU_HATA = 'Sigortalılık statüsünü seçin (4/a veya 4/b).';
    /** 4/b yaşlılık aylığı genel prim günü şartı kod varsayılanı (5510 md. 28/2-a); değer Yıllık Parametreler'den okunur. */
    public const GUN_SARTI_4B = 9000;

    /**
     * Formdaki statü değeri (boş = 4/a, mevcut davranış). Geçersiz değer sessizce 4/a'ya çevrilmez.
     * @throws \InvalidArgumentException
     */
    public static function statu(string $s): string
    {
        $s = trim($s);
        if ($s === '') {
            return '4a';
        }
        if (!isset(self::STATULER[$s])) {
            throw new \InvalidArgumentException(self::STATU_HATA);
        }
        return $s;
    }

    /** 4/b gün şartı (seçili dönemin parametresi; formüldeki param.emeklimaasi_gun_sarti_4b ile aynı değer). */
    public static function gunSarti4b(): float
    {
        return floor(Tax::sayiParam('emeklimaasi_gun_sarti_4b', self::GUN_SARTI_4B));
    }

    /** Yayındaki formül 4/a-4/b statü kipini (02.12.2026) tanıyor mu? (harc/gecikmezammi/kredi ile aynı koruma) */
    public static function formulKipli(): bool
    {
        $d = Arac::derli('emeklimaasi');
        return $d !== null && in_array('statu', array_column($d['girdiler'], 'ad'), true);
    }

    /**
     * Form metinlerini (gün, kazanç, oran, taban) doğrulayıp sayıya çevirir. JS kapalı GET isteğinde kullanılır.
     *
     * @return array{gun:int, kazanc:float, oran:float, taban:float}
     * @throws \InvalidArgumentException
     */
    public static function girdi(string $gun, string $kazanc, string $oran, string $taban): array
    {
        if (!preg_match('/^\d{1,5}$/', $gun)) {
            throw new \InvalidArgumentException('Prim gün sayısını tam sayı olarak girin (ör. 7200).');
        }
        if ($kazanc === '') {
            throw new \InvalidArgumentException('Ortalama aylık kazancı girin.');
        }
        $k = Num::parse($kazanc);
        $o = Num::parse($oran);
        if (trim($taban) === '') {
            throw new \InvalidArgumentException('En düşük emekli aylığını girin (uygulamamak için 0 yazın).');
        }
        $t = Num::parse($taban);
        if ($k === null || is_nan($k) || $o === null || is_nan($o) || $t === null || is_nan($t)) {
            throw new \InvalidArgumentException('Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).');
        }
        return ['gun' => (int) $gun, 'kazanc' => $k, 'oran' => $o, 'taban' => $t];
    }

    /**
     * @param string $statu '4a' (varsayılan) ya da '4b'
     * @return array{abo:float, aylik:float, taban:float, odenecek:float, tamamlama:float, yil:float, gunSarti:float, gunSartUyari:float}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(int $gun, float $kazanc, float $oran360, float $aboUst, float $taban, string $statu = '4a'): array
    {
        // Yayındaki formül 4/b kipinden önceki sürümse (statu girdisi yok): 4/b koddaki hesapla; 4/a eski formülle, gün şartı çıktıları 0
        $kipli = self::formulKipli();
        $f = $kipli || $statu === '4a' ? Arac::sayilar('emeklimaasi', ['gun' => (float) $gun, 'kazanc' => $kazanc, 'oran360' => $oran360, 'aboUst' => $aboUst,
            'taban' => $taban, 'statu' => $statu], ['abo', 'aylik', 'taban', 'odenecek', 'tamamlama', 'yil', ...($kipli ? ['gunSarti', 'gunSartUyari'] : [])]) : null;
        if ($f !== null) {
            return $kipli ? $f : $f + ['gunSarti' => 0.0, 'gunSartUyari' => 0.0];
        }
        if ($gun < 1 || $gun > 20000) {
            throw new \InvalidArgumentException('Prim gün sayısı 1 ile 20.000 arasında olmalıdır.');
        }
        if (!is_finite($kazanc) || $kazanc <= 0 || $kazanc > 1e9) {
            throw new \InvalidArgumentException('Ortalama aylık kazancı girin (0\'dan büyük olmalı).');
        }
        if ($oran360 <= 0 || $oran360 > 10) {
            throw new \InvalidArgumentException('Her 360 gün için bağlama oranı 0 ile 10 arasında olmalıdır.');
        }
        if ($aboUst <= 0 || $aboUst > 100) {
            throw new \InvalidArgumentException('Bağlama oranı üst sınırı 0 ile 100 arasında olmalıdır.');
        }
        if ($taban < 0 || !is_finite($taban)) {
            throw new \InvalidArgumentException('En düşük aylık tutarı 0 veya daha büyük olmalıdır.');
        }
        if (!isset(self::STATULER[$statu])) {
            throw new \InvalidArgumentException(self::STATU_HATA);
        }
        $gunSarti = $statu === '4b' ? self::gunSarti4b() : 0.0;
        $abo = min($aboUst, $gun / 360 * $oran360);
        $aylik = Num::round2($kazanc * $abo / 100);
        $odenecek = max($aylik, Num::round2($taban));
        return [
            'abo' => Num::round2($abo),
            'aylik' => $aylik,
            'taban' => Num::round2($taban),
            'odenecek' => $odenecek,
            'tamamlama' => Num::round2($odenecek - $aylik),
            'yil' => Num::round2($gun / 360),
            'gunSarti' => $gunSarti,
            'gunSartUyari' => $statu === '4b' && $gun < $gunSarti ? 1.0 : 0.0,
        ];
    }
}
