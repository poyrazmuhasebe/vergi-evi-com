<?php
declare(strict_types=1);

namespace App\Tools\Harc;

use App\Core\BaslikYili;
use App\Core\Tax;

/**
 * Pasaport, sürücü belgesi ve kimlik kartı ödemeleri (2026). Harç ile harç olmayan bedeller ayrı gösterilir:
 * - Pasaport harcı: 492 s. HK (6) sayılı tarife I/1 (süreye göre maktu). Defter bedeli Hazine değerli kâğıt bedelidir (harç değil).
 *   Harçtan müstesna pasaportlarda (HK md. 85, ör. tahsilde olup 25 yaşını doldurmamış olanlar) yalnız defter bedeli ödenir.
 * - Sürücü belgesi harcı: (8) sayılı tarife II (sınıfa göre, bir defaya mahsus); kart (değerli kâğıt) bedeli ve vakıf hizmet
 *   bedeli harç değildir. Yeni tip belgenin yenilenmesinde harç alınmaz, yalnız kart ve hizmet bedeli ödenir.
 * - Kimlik kartı: harç değil, kimlik kartı (değerli kâğıt) bedeli; yeni kimlik kartının kaybında iki katı.
 * - Cep telefonu (IMEI) kaydı: yolcu beraberinde getirilen cihazın kullanım izni harcı, 492 s. HK (8) sayılı tarife VIII/1
 *   (6322 s.K. md. 20); cihaz başına maktu, değerli kâğıt/vakıf bedeli yok. Geç kayıtta %50 fazla ve gecikme zammı yalnız bilgi notudur.
 * - Yurt dışı çıkış harcı: harç tarifesi değil, 5597 s.K. md. 1 (7524 s.K. md. 51); kişi başı, her çıkışta. Muaf olanlarda
 *   (md. 1/3: oturma izni, 7 yaşını doldurmamış, …) harç 0. Muafiyet seçimi formda ayrı alandır (cmuaf), hesaba "muaf" olarak girer.
 * Tutarlar Yıllık Parametreler'dedir (harc_*). Aynı hesap assets/js/tools/harc.js'te birebir tekrarlanır.
 *
 * Formül sistemi: yayında sürüm varsa doğrulama ve tutarlar onunla (ilk tanım app/tools/harc/formul.json; parametreler girdi olarak);
 * yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır. Açıklama metni her durumda koddan üretilir.
 */
final class Calculator
{
    public const BELGELER = ['pasaport' => 'Pasaport', 'surucu' => 'Sürücü belgesi', 'kimlik' => 'Kimlik kartı', 'imei' => 'Telefon (IMEI)', 'yurtdisi' => 'Yurt dışı çıkış'];
    public const SURELER = ['6ay' => '6 ay', '1yil' => '1 yıl', '2yil' => '2 yıl', '3yil' => '3 yıl', '3yilfazla' => '3 yıldan fazla (10 yıl)'];
    public const SINIFLAR = ['A' => 'A, A1, A2, F, H (engelli A dahil)', 'B' => 'B (engelli B dahil)', 'diger' => 'B1, BE, C, C1, C1E, CE, D, D1, D1E, DE, G, M'];
    /** Sonuç açıklamasında kullanılan sınıf adları. */
    public const SINIF_ACIKLAMA = ['A' => 'A, A1, A2, F, H sınıfları', 'B' => 'B sınıfı', 'diger' => 'diğer sınıflar (B1, BE, C, C1, C1E, CE, D, D1, D1E, DE, G, M)'];
    public const SURUCU_ISLEM = ['ilk' => 'İlk defa alma, sınıf ekleme veya eski tip belgenin değiştirilmesi', 'yenileme' => 'Yeni tip belgenin yenilenmesi (süre dolumu, kayıp, yıpranma)'];
    public const KIMLIK_NEDEN = ['degistirme' => 'Değiştirme, nüfus cüzdanı kaybı veya kanuni süre dışında doğum', 'kayip' => 'Yeni tip kimlik kartının kaybı'];

    public const VARSAYILAN = [
        'pasaport' => ['6ay' => 2806.50, '1yil' => 4103.00, '2yil' => 6698.50, '3yil' => 9516.00, '3yilfazla' => 13410.40],
        'defter' => 1351.00,
        'surucu' => ['A' => 2239.90, 'B' => 6754.60, 'diger' => 11271.20],
        'kart' => 1690.00,
        'vakif' => 425.00,
        'kimlik' => ['degistirme' => 220.00, 'kayip' => 440.00],
        'imei' => 54258.00,
        'yurtdisi' => 1250.00,
    ];
    public const ANAHTAR = ['pasaport' => 'harc_pasaport', 'defter' => 'harc_pasaport_defter', 'surucu' => 'harc_surucu',
        'kart' => 'harc_surucu_kart', 'vakif' => 'harc_surucu_vakif', 'kimlik' => 'harc_kimlik', 'imei' => 'harc_imei', 'yurtdisi' => 'harc_yurtdisi_cikis'];

    /** Harçla aynı ödemede toplanan, harç tebliğinden ayrı ilan edilen bedeller: harçlar önceki yıldaysa bunlar da o yıldan okunur. */
    private const BIRLIKTE = ['defter', 'kart', 'vakif'];
    /** Harç tebliğiyle belirlenmeyen tutarlar ve sayfadaki adları (yılı harçlardan farklıysa yanında yazılır). */
    public const AYRI_ILAN = ['defter' => 'Pasaport defter bedeli', 'kart' => 'Sürücü belgesi kart bedeli', 'vakif' => 'Vakıf hizmet bedeli',
        'kimlik' => 'Kimlik kartı bedeli', 'yurtdisi' => 'Yurt dışı çıkış harcı'];

    /**
     * Sayfanın tutarları tek yıldan: harçlar (pasaport, sürücü belgesi, IMEI) BaslikYili::aracOkuyucu ile; tebliğ tutarları eksikse hepsi önceki
     * yılda kalır. Ayrı ilan edilen bedel yeni yıl için girilmemişse önceki yılın tutarı kullanılır ve yılı 'ayri'da döner.
     * @return array{p: array<string, mixed>, yil: int, ayri: array<string, int>} ayri: yılı sayfanınkinden farklı olan AYRI_ILAN tutarları
     */
    public static function yillikParametreler(string $slug): array
    {
        $yil = BaslikYili::aracYili($slug);
        $donem = Tax::period();
        $oku = BaslikYili::aracOkuyucu($slug);
        $birlikte = array_map(static fn (string $k): string => self::ANAHTAR[$k], self::BIRLIKTE);
        $yilSonu = new \DateTimeImmutable($yil . '-12-31');
        $p = self::parametreler(static fn (string $k, string $d): string => $yil < $donem && in_array($k, $birlikte, true) ? Tax::getAt($k, $yilSonu, $d) : $oku($k, $d));
        $ayri = [];
        foreach (array_keys(self::AYRI_ILAN) as $k) {
            $y = BaslikYili::degerYili([self::ANAHTAR[$k]]);
            $y = in_array($k, self::BIRLIKTE, true) ? min($yil, $y) : $y;
            if ($y !== $yil) {
                $ayri[$k] = $y;
            }
        }
        return ['p' => $p, 'yil' => $yil, 'ayri' => $ayri];
    }

    /** @return array<string, mixed> VARSAYILAN biçiminde; bozuk değerlerde varsayılan */
    public static function parametreler(callable $get): array
    {
        $out = [];
        foreach (self::ANAHTAR as $k => $key) {
            $def = self::VARSAYILAN[$k];
            $raw = trim((string) $get($key, is_array($def) ? (string) json_encode($def) : (string) $def));
            if (is_array($def)) {
                $t = json_decode($raw, true);
                $out[$k] = $def;
                foreach ($def as $kk => $v) {
                    if (is_array($t) && isset($t[$kk]) && is_numeric($t[$kk]) && (float) $t[$kk] >= 0) {
                        $out[$k][$kk] = (float) $t[$kk];
                    }
                }
            } else {
                $v = preg_match('/^\d+(\.\d{1,2})?$/', $raw) ? (float) $raw : \App\Core\Num::parse($raw);
                $out[$k] = $v !== null && is_finite($v) && $v >= 0 && $v <= 1e7 ? $v : $def;
            }
        }
        return $out;
    }

    /**
     * @return array{belge: string, harc: float, degerli: float, vakif: float, toplam: float, adet: int, birim: float, aciklama: string}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(array $g, array $p): array
    {
        $belge = $g['belge'] ?? '';
        $adet = $g['adet'] ?? 1;
        // Yayındaki sürüm IMEI / yurt dışı çıkış kipinden önceki tanımsa bu belgeler koddaki hesapla (eski tanım "Belge türünü seçin." derdi)
        $kipsiz = in_array($belge, ['imei', 'yurtdisi'], true) && !self::formulKipli();
        $f = is_int($adet) && !$kipsiz ? \App\Core\Formul\Arac::sayilar('harc', self::formulGirdisi($g, $p, $adet), ['harc', 'degerli', 'vakif', 'toplam', 'birim']) : null;
        if (!is_int($adet) || $adet < 1 || $adet > 20) {
            throw new \InvalidArgumentException('Kişi / belge sayısı 1 ile 20 arasında olmalı.');
        }
        switch ($belge) {
            case 'pasaport':
                $sure = $g['sure'] ?? '';
                if (!isset(self::SURELER[$sure])) {
                    throw new \InvalidArgumentException('Pasaport süresini seçin.');
                }
                $harc = !empty($g['muaf']) ? 0.0 : $p['pasaport'][$sure];
                [$degerli, $vakif] = [$p['defter'], 0.0];
                $aciklama = 'Umuma mahsus pasaport, ' . self::SURELER[$sure] . (!empty($g['muaf']) ? ', harçtan muaf' : '');
                break;
            case 'surucu':
                $islem = $g['islem'] ?? '';
                $sinif = $g['sinif'] ?? '';
                if (!isset(self::SURUCU_ISLEM[$islem])) {
                    throw new \InvalidArgumentException('Sürücü belgesi işlemini seçin.');
                }
                if ($islem === 'ilk' && !isset(self::SINIFLAR[$sinif])) {
                    throw new \InvalidArgumentException('Sürücü belgesi sınıfını seçin.');
                }
                $harc = $islem === 'ilk' ? $p['surucu'][$sinif] : 0.0;
                [$degerli, $vakif] = [$p['kart'], $p['vakif']];
                $aciklama = $islem === 'ilk' ? 'Sürücü belgesi, ' . self::SINIF_ACIKLAMA[$sinif] : 'Yeni tip sürücü belgesinin yenilenmesi';
                break;
            case 'kimlik':
                $neden = $g['neden'] ?? '';
                if (!isset(self::KIMLIK_NEDEN[$neden])) {
                    throw new \InvalidArgumentException('Kimlik kartı başvuru nedenini seçin.');
                }
                [$harc, $degerli, $vakif] = [0.0, $p['kimlik'][$neden], 0.0];
                $aciklama = 'T.C. kimlik kartı, ' . self::KIMLIK_NEDEN[$neden];
                break;
            case 'imei':
                [$harc, $degerli, $vakif] = [$p['imei'], 0.0, 0.0];
                $aciklama = 'Yurt dışından getirilen cep telefonu kayıt (kullanım izni) harcı, cihaz başına';
                break;
            case 'yurtdisi':
                [$harc, $degerli, $vakif] = [!empty($g['muaf']) ? 0.0 : $p['yurtdisi'], 0.0, 0.0];
                $aciklama = 'Yurt dışı çıkış harcı, kişi başına' . (!empty($g['muaf']) ? ', harçtan muaf' : '');
                break;
            default:
                throw new \InvalidArgumentException('Belge türünü seçin.');
        }
        if ($f !== null) {
            return ['belge' => $belge, 'harc' => $f['harc'], 'degerli' => $f['degerli'], 'vakif' => $f['vakif'], 'toplam' => $f['toplam'], 'adet' => $adet,
                'birim' => $f['birim'], 'aciklama' => $aciklama];
        }
        $birim = round($harc + $degerli + $vakif, 2);
        return ['belge' => $belge, 'harc' => round($harc * $adet, 2), 'degerli' => round($degerli * $adet, 2), 'vakif' => round($vakif * $adet, 2),
            'toplam' => round($birim * $adet, 2), 'adet' => $adet, 'birim' => $birim, 'aciklama' => $aciklama];
    }

    /** Yayındaki formül IMEI ve yurt dışı çıkış girdilerini (kip, 02.12.2026) tanıyor mu? */
    public static function formulKipli(): bool
    {
        $d = \App\Core\Formul\Arac::derli('harc');
        return $d !== null && in_array('yurtdisi_cikis', array_column($d['girdiler'], 'ad'), true);
    }

    /** Formül girdileri: seçimler + parametre tutarları (app/tools/harc/formul.json). */
    public static function formulGirdisi(array $g, array $p, int $adet): array
    {
        $s = static fn (string $k): string => is_scalar($g[$k] ?? null) ? (string) $g[$k] : '';
        return ['belge' => $s('belge'), 'sure' => $s('sure'), 'muaf' => !empty($g['muaf']) ? 1.0 : 0.0, 'islem' => $s('islem'), 'sinif' => $s('sinif'),
            'neden' => $s('neden'), 'adet' => (float) $adet,
            'pasaport_6ay' => $p['pasaport']['6ay'], 'pasaport_1yil' => $p['pasaport']['1yil'], 'pasaport_2yil' => $p['pasaport']['2yil'],
            'pasaport_3yil' => $p['pasaport']['3yil'], 'pasaport_3yilfazla' => $p['pasaport']['3yilfazla'], 'defter' => $p['defter'],
            'surucu_A' => $p['surucu']['A'], 'surucu_B' => $p['surucu']['B'], 'surucu_diger' => $p['surucu']['diger'], 'kart' => $p['kart'],
            'vakif_bedeli' => $p['vakif'], 'kimlik_degistirme' => $p['kimlik']['degistirme'], 'kimlik_kayip' => $p['kimlik']['kayip'],
            'imei' => $p['imei'], 'yurtdisi_cikis' => $p['yurtdisi']];
    }

    /** @return array{in: array<string,string>, sonuc: ?array, hata: ?string, dolu: bool} */
    public static function sorgu(array $q, array $p): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $in = ['belge' => isset(self::BELGELER[$s('belge')]) ? $s('belge') : 'pasaport',
            'sure' => isset(self::SURELER[$s('sure')]) ? $s('sure') : '3yilfazla', 'muaf' => $s('muaf') === '1' ? '1' : '', 'cmuaf' => $s('cmuaf') === '1' ? '1' : '',
            'islem' => isset(self::SURUCU_ISLEM[$s('islem')]) ? $s('islem') : 'ilk', 'sinif' => isset(self::SINIFLAR[$s('sinif')]) ? $s('sinif') : 'B',
            'neden' => isset(self::KIMLIK_NEDEN[$s('neden')]) ? $s('neden') : 'degistirme', 'adet' => $s('adet')];
        $dolu = $s('belge') !== '';
        $adet = $in['adet'] === '' ? 1 : (preg_match('/^\d{1,3}$/', $in['adet']) ? (int) $in['adet'] : 0);
        try {
            // Yurt dışı çıkışta muafiyet ayrı kutudan (cmuaf) gelir; pasaportun "harçtan muafım" kutusu gizli kalsa da gönderilir.
            $muaf = $in['belge'] === 'yurtdisi' ? $in['cmuaf'] === '1' : $in['muaf'] === '1';
            $sonuc = self::hesapla(['belge' => $in['belge'], 'sure' => $in['sure'], 'muaf' => $muaf, 'islem' => $in['islem'],
                'sinif' => $in['sinif'], 'neden' => $in['neden'], 'adet' => $adet], $p);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'dolu' => $dolu];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'dolu' => $dolu];
        }
    }
}
