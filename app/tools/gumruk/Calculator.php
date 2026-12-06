<?php
declare(strict_types=1);

namespace App\Tools\Gumruk;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Gümrük vergisi ve ithalat maliyeti (bilgilendirme amaçlı).
 *
 *  Normal ithalat / posta-hızlı kargo (bireysel, ≤ 1.500 €, 06.02.2026'dan itibaren detaylı beyan):
 *    kıymet (TL)   = kuruş((bedel + navlun + sigorta + GK 27 ilaveleri) × kur)                 (GK md. 24, 27, 30)
 *    GV            = kuruş(kıymet × GV oranı) · İGV = kuruş(kıymet × İGV oranı)                (oranlar GTİP'ten, kullanıcı girer)
 *    KKDF          = kuruş(kıymet × gumruk_kkdf_vadeli_ithalat) yalnız mal mukabili, kabul kredili, vadeli akreditif (88/12944 Karar; 2011/2304 BKK)
 *    damga vergisi = gumruk_damga_beyanname (beyanname) ya da gumruk_damga_posta_liste (liste beyanı) (DVK (1) s. tablo IV-2)
 *    ÖTV matrahı   = kuruş(kıymet + GV + İGV + KKDF + DV + diğer)                                (ÖTVK md. 11/3)
 *    KDV matrahı   = kuruş(ÖTV matrahı + ÖTV) · KDV = kuruş(KDV matrahı × oran)                 (KDVK md. 21)
 *  İlaç / takviye gıda (rapor veya reçeteyle, ≤ 1.500 €): tek ve maktu vergi = kuruş(kıymet × (%30 AB | %60 diğer) [+ %20 ÖTV IV])
 *  (2009/15481 Karar md. 62/1; CK 10813, RG 07.01.2026) — GV, ÖTV ve KDV'nin yerine geçer.
 *
 * Yasal oranlar Yıllık Parametrelerdendir (meta.php settings); GTİP'e bağlı GV/İGV/ÖTV oranlarını kullanıcı girer.
 * Formül sistemi: yayında sürüm varsa doğrulamalar ve tutarlar onunla (app/tools/gumruk/formul.json); yoksa ya da formül
 * hata verirse kod() (yedek) aynı girdi eşlemesi ve aynı işlem sırasıyla hesaplar. Notlar koddan üretilir.
 * Aynı hesap assets/js/tools/gumruk.js'te birebir tekrarlanır.
 */
final class Calculator
{
    public const KIPLER = ['normal', 'posta', 'ilac'];
    public const ODEMELER = [
        'pesin' => 'Peşin ödeme',
        'akreditif' => 'Akreditif',
        'vesaik' => 'Vesaik mukabili',
        'mal_mukabili' => 'Mal mukabili',
        'kabul_kredili' => 'Kabul kredili',
        'vadeli_akreditif' => 'Vadeli akreditif',
    ];
    /** KKDF alınan ödeme şekilleri (Gümrük Müsteşarlığı KKDF Genelgesi 2011/16). */
    public const KKDF_ODEMELER = ['mal_mukabili', 'kabul_kredili', 'vadeli_akreditif'];
    public const DAMGALAR = ['beyanname', 'liste', 'yok'];
    public const PARAMETRELER = ['gumruk_kkdf_vadeli_ithalat', 'gumruk_damga_beyanname', 'gumruk_damga_posta_liste',
        'gumruk_posta_ilac_ab_oran', 'gumruk_posta_ilac_diger_oran', 'gumruk_posta_otv4_ilave', 'gumruk_posta_limit_eur', 'gumruk_posta_emsal_navlun_eur',
        'gumruk_posta_kitap_oran'];
    public const CIKTILAR = ['kiymet_doviz', 'kiymet', 'gv', 'igv', 'kkdf_orani', 'kkdf', 'damga_vergisi', 'diger', 'otv_matrahi', 'otv',
        'kdv_matrahi', 'kdv', 'ilac_orani', 'tek_vergi', 'toplam_vergi', 'maliyet_kdv_haric', 'maliyet_kdv_dahil'];
    /** Hata alanı → form alanı (görünüm ve betik aria-invalid için). */
    public const ALANLAR = ['bedel', 'navlun', 'sigorta', 'ilave', 'kur', 'gv', 'igv', 'otv', 'kdv', 'diger'];

    /** Seçilebilir KDV oranları: %0 (istisna) + ortak kdv_oranlari parametresi. @return array<int, int|float> */
    public static function kdvSecenekleri(): array
    {
        return [0, ...Tax::kdvOranlari()];
    }

    /** Yıllık parametreler (seçili dönem). @return array<string, float> */
    public static function params(): array
    {
        $p = [];
        foreach (self::PARAMETRELER as $k) {
            $p[$k] = Tax::float($k);
        }
        return $p;
    }

    /** Zorunlu sayı: boş, sayı olmayan, sonsuz ya da 10¹⁸'i aşan → −1 (doğrulama hatası). */
    private static function zorunlu(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /** İsteğe bağlı sayı: boş → 0; sayı olmayan → −1. */
    private static function istege(?float $x): float
    {
        return $x === null ? 0.0 : self::zorunlu($x);
    }

    /**
     * Form değerlerinden (metin) formül girdileri. Seçimler listede değilse varsayılana döner; KDV oranı listede değilse −1.
     * @param array<string, mixed> $q
     * @return array<string, float|string>
     */
    public static function girdi(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $sec = static fn (string $k, array $l, string $d): string => in_array($s($k), $l, true) ? $s($k) : $d;
        $kdv = Num::parse($s('kdv'));
        $kdvOk = $kdv !== null && is_finite($kdv) && in_array($kdv, array_map('floatval', self::kdvSecenekleri()), true);
        return [
            'kip' => $sec('kip', self::KIPLER, 'normal'),
            'bedel' => self::zorunlu(Num::parse($s('bedel'))),
            'navlun' => self::istege(Num::parse($s('navlun'))),
            'sigorta' => self::istege(Num::parse($s('sigorta'))),
            'ilave' => self::istege(Num::parse($s('ilave'))),
            'kur' => self::zorunlu(Num::parse($s('kur'))),
            'gv_orani' => self::istege(Num::parse($s('gv'))),
            'igv_orani' => self::istege(Num::parse($s('igv'))),
            'odeme' => $sec('odeme', array_keys(self::ODEMELER), 'pesin'),
            'kkdf_istisna' => $s('kkdf_istisna') === '1' ? 'evet' : 'hayir',
            'otv_orani' => self::istege(Num::parse($s('otv'))),
            'kdv_orani' => $kdvOk ? (float) $kdv : -1.0,
            'damga' => $sec('damga', self::DAMGALAR, 'beyanname'),
            'diger_tl' => self::istege(Num::parse($s('diger'))),
            'mense' => $s('mense') === 'ab' ? 'ab' : 'diger',
            'otv4' => $s('otv4') === '1' ? 'evet' : 'hayir',
            'navlun_bos' => $s('navlun') === '' ? 'evet' : 'hayir',
            'kitap' => $s('kitap') === '1' ? 'evet' : 'hayir',
        ];
    }

    /**
     * Yayındaki formülle (yoksa koddaki yedek hesapla) tutarlar. Doğrulama hatası InvalidArgumentException (mesaj; alan getCode ile ALANLAR sırası).
     * @param array<string, float|string> $f girdi() çıktısı
     * @return array<string, float>
     */
    public static function hesapla(array $f): array
    {
        try {
            $r = Arac::sayilar('gumruk', $f, self::CIKTILAR);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), self::alanKodu($e->alan));
        }
        return $r ?? self::kod($f, self::params());
    }

    private static function alanKodu(?string $alan): int
    {
        $ilk = $alan === null ? 'bedel' : explode(',', $alan)[0];
        $i = array_search($ilk, self::ALANLAR, true);
        return $i === false ? 0 : (int) $i;
    }

    /** @throws \InvalidArgumentException */
    private static function hata(string $mesaj, string $alan): never
    {
        throw new \InvalidArgumentException($mesaj, self::alanKodu($alan));
    }

    /**
     * Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesajlar ve işlem sırası.
     * @param array<string, float|string> $f
     * @param array<string, float> $p
     * @return array<string, float>
     */
    public static function kod(array $f, array $p): array
    {
        $kip = $f['kip'];
        $ilac = $kip === 'ilac' || ($kip === 'posta' && $f['kitap'] === 'evet'); // tek ve maktu vergi kipi
        if (!($f['bedel'] > 0 && $f['bedel'] <= 1e13)) {
            self::hata('Eşya bedelini (fatura tutarını) girin; 0\'dan büyük olmalı.', 'bedel');
        }
        if (!($f['navlun'] >= 0 && $f['navlun'] <= 1e13 && $f['sigorta'] >= 0 && $f['sigorta'] <= 1e13 && $f['ilave'] >= 0 && $f['ilave'] <= 1e13)) {
            self::hata('Navlun, sigorta ve kıymete eklenecek diğer tutarlar 0 veya daha büyük olmalı.', 'navlun');
        }
        if (!($f['kur'] > 0 && $f['kur'] <= 1e6)) {
            self::hata('Döviz kurunu girin (ör. 42,1500); 0\'dan büyük olmalı.', 'kur');
        }
        if (!($ilac || ($f['gv_orani'] >= 0 && $f['gv_orani'] <= 500))) {
            self::hata('Gümrük vergisi oranı %0 ile %500 arasında olmalı.', 'gv');
        }
        if (!($ilac || ($f['igv_orani'] >= 0 && $f['igv_orani'] <= 500))) {
            self::hata('İlave gümrük vergisi oranı %0 ile %500 arasında olmalı.', 'igv');
        }
        if (!($ilac || ($f['otv_orani'] >= 0 && $f['otv_orani'] <= 500))) {
            self::hata('ÖTV oranı %0 ile %500 arasında olmalı.', 'otv');
        }
        if (!($ilac || ($f['kdv_orani'] >= 0 && $f['kdv_orani'] <= 100))) {
            self::hata('KDV oranını listeden seçin.', 'kdv');
        }
        if (!($ilac || ($f['diger_tl'] >= 0 && $f['diger_tl'] <= 1e13))) {
            self::hata('Diğer giderler ve paylar 0 veya daha büyük olmalı.', 'diger');
        }
        $navlun = $kip !== 'normal' && $f['navlun_bos'] === 'evet' ? $p['gumruk_posta_emsal_navlun_eur'] : $f['navlun'];
        if (!($kip === 'normal' || $f['bedel'] + $navlun + $f['sigorta'] + $f['ilave'] <= $p['gumruk_posta_limit_eur'])) {
            self::hata('Kıymet posta ve hızlı kargo sınırını aşıyor; normal ithalat kipini kullanın.', 'bedel');
        }
        $kiymetDoviz = $f['bedel'] + $navlun + $f['sigorta'] + $f['ilave'];
        $kiymet = Num::round2($kiymetDoviz * $f['kur']);
        $ilacOrani = $kip === 'posta' ? $p['gumruk_posta_kitap_oran']
            : ($f['mense'] === 'ab' ? $p['gumruk_posta_ilac_ab_oran'] : $p['gumruk_posta_ilac_diger_oran']) + ($f['otv4'] === 'evet' ? $p['gumruk_posta_otv4_ilave'] : 0);
        $tekVergi = $ilac ? Num::round2($kiymet * $ilacOrani / 100) : 0.0;
        $gv = $ilac ? 0.0 : Num::round2($kiymet * $f['gv_orani'] / 100);
        $igv = $ilac ? 0.0 : Num::round2($kiymet * $f['igv_orani'] / 100);
        $kkdfOrani = $kip === 'normal' && $f['kkdf_istisna'] === 'hayir' && in_array($f['odeme'], self::KKDF_ODEMELER, true)
            ? $p['gumruk_kkdf_vadeli_ithalat'] : 0.0;
        $kkdf = Num::round2($kiymet * $kkdfOrani / 100);
        $damga = $ilac || $f['damga'] === 'yok' ? 0.0 : ($f['damga'] === 'liste' ? $p['gumruk_damga_posta_liste'] : $p['gumruk_damga_beyanname']);
        $diger = $ilac ? 0.0 : $f['diger_tl'];
        $otvMatrahi = $ilac ? 0.0 : Num::round2($kiymet + $gv + $igv + $kkdf + $damga + $diger);
        $otv = Num::round2($otvMatrahi * ($ilac ? 0.0 : $f['otv_orani']) / 100);
        $kdvMatrahi = $ilac ? 0.0 : Num::round2($otvMatrahi + $otv);
        $kdv = $ilac ? 0.0 : Num::round2($kdvMatrahi * $f['kdv_orani'] / 100);
        $toplam = Num::round2($gv + $igv + $kkdf + $damga + $otv + $kdv + $tekVergi);
        $haric = Num::round2($kiymet + $toplam - $kdv + $diger);
        return ['kiymet_doviz' => $kiymetDoviz, 'kiymet' => $kiymet, 'gv' => $gv, 'igv' => $igv, 'kkdf_orani' => (float) $kkdfOrani, 'kkdf' => $kkdf,
            'damga_vergisi' => (float) $damga, 'diger' => (float) $diger, 'otv_matrahi' => $otvMatrahi, 'otv' => $otv, 'kdv_matrahi' => $kdvMatrahi, 'kdv' => $kdv,
            'ilac_orani' => (float) $ilacOrani, 'tek_vergi' => $tekVergi, 'toplam_vergi' => $toplam, 'maliyet_kdv_haric' => $haric,
            'maliyet_kdv_dahil' => Num::round2($haric + $kdv)];
    }

    /**
     * Sonuca eşlik eden notlar (koddan; formülden bağımsız).
     * @param array<string, float|string> $f
     * @param array<string, float> $r
     * @return string[]
     */
    public static function notlar(array $f, array $r): array
    {
        $n = [];
        if ($f['kip'] !== 'normal' && $f['navlun_bos'] === 'evet') {
            $n[] = 'Navlun ayrı gösterilmediği için kıymete ' . Num::format(Tax::float('gumruk_posta_emsal_navlun_eur')) . ' € emsal navlun eklendi (Ticaret Bakanlığı SSS).';
        }
        if ($f['kip'] === 'posta' && $f['kitap'] === 'evet') {
            $n[] = 'Kişisel kullanım için gelen kitap ve basılı yayında tek ve maktu vergi oranı %' . ekli(Num::format($r['ilac_orani']), 'dir') . '; gümrük vergisi, ÖTV ve KDV ayrıca alınmaz.';
            return $n;
        }
        if ($f['kip'] === 'ilac') {
            $n[] = 'Tek ve maktu vergi gümrük vergisi, ÖTV ve KDV\'nin yerine geçer; yalnız rapor veya reçeteyle gerçek kişiye gelen ilaç ve takviye edici gıdada (brüt 30 kg\'a kadar) uygulanır.';
            return $n;
        }
        if ($f['kip'] === 'posta') {
            $n[] = '06.02.2026\'dan itibaren bireysel posta ve hızlı kargo gönderilerinde 30 avroluk muafiyet yoktur; vergiler ilk avrodan itibaren normal usulde hesaplanır.';
            $n[] = 'Posta ve kargo beyanında beyanname damga vergisinin mi, liste beyannamesi tutarının mı alınacağı gönderi türüne göre değişebilir; taşıyıcı firmanın hizmet bedeli ayrıca faturalanır.';
        }
        if ($f['kip'] === 'normal' && $r['kkdf'] > 0) {
            $n[] = 'KKDF CIF kıymet üzerinden hesaplandı. Uygulamada fatura bedeli üzerinden hesaplanan durumlar da bulunduğundan bankanızdan veya gümrük müşavirinizden teyit edin.';
        }
        if ($r['gv'] + $r['igv'] > 0) {
            $n[] = 'Menşe ispat belgesi (A.TR, EUR.1, menşe şahadetnamesi) geçerliyse GV ve İGV oranları değişebilir. İGV ile GV toplamı, Kanundaki hadlerin %50 fazlasını aşamaz; araç bu sınırı denetlemez.';
        }
        return $n;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, f: array, sonuc: ?array, notlar: string[], hata: ?string, hataAlan: string}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $f = self::girdi($q);
        $in = ['kip' => $f['kip'], 'bedel' => $s('bedel'), 'navlun' => $s('navlun'), 'sigorta' => $s('sigorta'), 'ilave' => $s('ilave'),
            'kur' => $s('kur'), 'gv' => $s('gv'), 'igv' => $s('igv'), 'odeme' => $f['odeme'], 'kkdf_istisna' => $f['kkdf_istisna'] === 'evet' ? '1' : '',
            'otv' => $s('otv'), 'kdv' => $s('kdv', (string) Tax::get('kdv_genel', '20')), 'damga' => $f['damga'], 'diger' => $s('diger'),
            'mense' => $f['mense'], 'otv4' => $f['otv4'] === 'evet' ? '1' : '', 'kitap' => $f['kitap'] === 'evet' ? '1' : ''];
        if ($in['bedel'] === '') {
            $gonderildi = array_key_exists('bedel', $q) && $q['bedel'] !== null;
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [],
                'hata' => $gonderildi ? 'Eşya bedelini (fatura tutarını) girin; 0\'dan büyük olmalı.' : null, 'hataAlan' => 'bedel'];
        }
        try {
            $r = self::hesapla($f);
            return ['in' => $in, 'f' => $f, 'sonuc' => $r, 'notlar' => self::notlar($f, $r), 'hata' => null, 'hataAlan' => ''];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => $e->getMessage(), 'hataAlan' => self::ALANLAR[$e->getCode()] ?? 'bedel'];
        }
    }
}
