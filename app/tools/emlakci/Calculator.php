<?php
declare(strict_types=1);

namespace App\Tools\Emlakci;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Emlakçı komisyonu (hizmet bedeli) — Taşınmaz Ticareti Hakkında Yönetmelik (RG 05.06.2018/30442) md. 20
 * (14.10.2020 değişikliğiyle yeniden düzenlenen madde):
 *   satışta azami = KDV hariç satış bedeli × emlak_komisyon_satis_azami (%4); kirada azami = KDV hariç aylık kira × emlak_komisyon_kira_azami_ay (1);
 *   uygulanan bedel = min(anlaşılan, azami); KDV = kuruş(bedel × oran); aksi kararlaştırılmadıkça taraflar eşit öder (alıcı payı girdisi,
 *   kuruş farkı satıcıda).
 *
 * Formül sistemi: yayında sürüm varsa doğrulamalar ve tutarlar onunla (app/tools/emlakci/formul.json); yoksa ya da formül hata verirse
 * kod() (yedek) aynı işlem sırasıyla hesaplar. Aynı hesap assets/js/tools/emlakci.js'te.
 */
final class Calculator
{
    public const ISLEMLER = ['satis' => 'Satış', 'kira' => 'Kiralama'];
    public const YONTEMLER = ['azami' => 'Yasal azami', 'oran' => 'Anlaşılan oran', 'tutar' => 'Anlaşılan tutar'];
    public const PARAMETRELER = ['emlak_komisyon_satis_azami', 'emlak_komisyon_kira_azami_ay'];
    public const CIKTILAR = ['azami_oran', 'azami_bedel', 'istenen_bedel', 'hizmet_bedeli', 'sinir_asildi', 'kdv_tutari', 'toplam', 'alici_bedel', 'alici_kdv',
        'alici_toplam', 'satici_bedel', 'satici_kdv', 'satici_toplam', 'uygulanan_oran'];
    public const ALANLAR = ['bedel', 'oran', 'tutar', 'kdv', 'alici_pay'];

    /** @return array<string, float> */
    public static function params(): array
    {
        return ['emlak_komisyon_satis_azami' => Tax::sayiParam('emlak_komisyon_satis_azami', 4.0),
            'emlak_komisyon_kira_azami_ay' => Tax::sayiParam('emlak_komisyon_kira_azami_ay', 1.0)];
    }

    /** KDV oranları: %0 + ortak liste. @return array<int, int|float> */
    public static function kdvOranlari(): array
    {
        return [0, ...Tax::kdvOranlari()];
    }

    private static function sayi(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /**
     * @param array<string, mixed> $q
     * @return array<string, float|string>
     */
    public static function girdi(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) && trim($q[$k]) !== '' ? trim($q[$k]) : $d;
        $kdv = Num::parse($s('kdv', (string) Tax::get('kdv_genel', '20')));
        return [
            'islem' => $s('islem') === 'kira' ? 'kira' : 'satis',
            'bedel' => self::sayi(Num::parse($s('bedel'))),
            'yontem' => array_key_exists($s('yontem'), self::YONTEMLER) ? $s('yontem') : 'azami',
            'oran' => self::sayi(Num::parse($s('oran'))),
            'tutar' => self::sayi(Num::parse($s('tutar'))),
            'kdv' => $kdv !== null && is_finite($kdv) && in_array($kdv, array_map('floatval', self::kdvOranlari()), true) ? $kdv : -1.0,
            'alici_pay' => self::sayi(Num::parse($s('alici_pay', '50'))),
        ];
    }

    /**
     * @param array<string, float|string> $f
     * @return array<string, float>
     */
    public static function hesapla(array $f): array
    {
        try {
            $c = Arac::calistir('emlakci', $f);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), self::alanKodu($e->alan));
        }
        if ($c !== null) {
            $r = [];
            foreach (self::CIKTILAR as $k) {
                if (!is_float($c[$k] ?? null)) {
                    $r = null;
                    break;
                }
                $r[$k] = $c[$k];
            }
            if ($r !== null) {
                return $r;
            }
        }
        return self::kod($f, self::params());
    }

    private static function alanKodu(?string $alan): int
    {
        $i = array_search($alan === null ? 'bedel' : explode(',', $alan)[0], self::ALANLAR, true);
        return $i === false ? 0 : (int) $i;
    }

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
        if (!($f['bedel'] > 0 && $f['bedel'] <= 1e13)) {
            self::hata('Satış bedelini ya da aylık kirayı girin (KDV hariç, 0\'dan büyük).', 'bedel');
        }
        if (!($f['yontem'] !== 'oran' || ($f['oran'] > 0 && $f['oran'] <= 100))) {
            self::hata('Anlaşılan oranı girin (%0\'dan büyük, en çok %100).', 'oran');
        }
        if (!($f['yontem'] !== 'tutar' || ($f['tutar'] > 0 && $f['tutar'] <= 1e13))) {
            self::hata('Anlaşılan hizmet bedelini girin (KDV hariç, 0\'dan büyük).', 'tutar');
        }
        if (!($f['kdv'] >= 0)) {
            self::hata('KDV oranını listeden seçin.', 'kdv');
        }
        if (!($f['alici_pay'] >= 0 && $f['alici_pay'] <= 100)) {
            self::hata('Alıcının (kiracının) payı %0 ile %100 arasında olmalı.', 'alici_pay');
        }
        $azamiOran = $f['islem'] === 'satis' ? $p['emlak_komisyon_satis_azami'] : $p['emlak_komisyon_kira_azami_ay'] * 100;
        $azami = Num::round2($f['bedel'] * $azamiOran / 100);
        $istenen = $f['yontem'] === 'azami' ? $azami : ($f['yontem'] === 'oran' ? Num::round2($f['bedel'] * $f['oran'] / 100) : $f['tutar']);
        $h = min($istenen, $azami);
        $kdv = Num::round2($h * $f['kdv'] / 100);
        $ab = Num::round2($h * $f['alici_pay'] / 100);
        $ak = Num::round2($ab * $f['kdv'] / 100);
        $sb = Num::round2($h - $ab);
        $sk = Num::round2($kdv - $ak);
        return ['azami_oran' => (float) $azamiOran, 'azami_bedel' => $azami, 'istenen_bedel' => (float) $istenen, 'hizmet_bedeli' => (float) $h,
            'sinir_asildi' => $istenen > $azami ? 1.0 : 0.0, 'kdv_tutari' => $kdv, 'toplam' => Num::round2($h + $kdv),
            'alici_bedel' => $ab, 'alici_kdv' => $ak, 'alici_toplam' => Num::round2($ab + $ak), 'satici_bedel' => $sb, 'satici_kdv' => $sk,
            'satici_toplam' => Num::round2($sb + $sk), 'uygulanan_oran' => $h / $f['bedel'] * 100];
    }

    /**
     * @param array<string, float|string> $f
     * @param array<string, float> $r
     * @return string[]
     */
    public static function notlar(array $f, array $r): array
    {
        $n = [];
        if ($r['sinir_asildi'] > 0) {
            $n[] = 'Anlaşılan bedel (' . Num::tl($r['istenen_bedel']) . ' TL) yönetmelikteki sınırı aşıyor; hizmet bedeli ' . Num::tl($r['azami_bedel']) . ' TL ile sınırlandı.';
        }
        $n[] = $f['islem'] === 'satis'
            ? 'Alıcı ve satıcı için ayrı yetki sözleşmesi yapılsa da tek hizmet bedeli alınır; aksi kararlaştırılmadıkça taraflarca eşit ödenir.'
            : 'Kiralamada sınır KDV hariç bir aylık kiradır; konut kirası KDV\'den istisna olsa da emlakçının hizmet bedeline KDV eklenir.';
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
        $in = ['islem' => $f['islem'], 'bedel' => $s('bedel'), 'yontem' => $f['yontem'], 'oran' => $s('oran'), 'tutar' => $s('tutar'),
            'kdv' => $s('kdv') !== '' ? $s('kdv') : (string) Tax::get('kdv_genel', '20'), 'alici_pay' => $s('alici_pay') !== '' ? $s('alici_pay') : '50'];
        if ($in['bedel'] === '') {
            $gonderildi = array_key_exists('bedel', $q) && $q['bedel'] !== null;
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [],
                'hata' => $gonderildi ? 'Satış bedelini ya da aylık kirayı girin (KDV hariç, 0\'dan büyük).' : null, 'hataAlan' => 'bedel'];
        }
        try {
            $r = self::hesapla($f);
            return ['in' => $in, 'f' => $f, 'sonuc' => $r, 'notlar' => self::notlar($f, $r), 'hata' => null, 'hataAlan' => ''];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => $e->getMessage(), 'hataAlan' => self::ALANLAR[$e->getCode()] ?? 'bedel'];
        }
    }
}
