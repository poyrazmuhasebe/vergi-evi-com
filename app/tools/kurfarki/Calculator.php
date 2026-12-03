<?php
declare(strict_types=1);

namespace App\Tools\Kurfarki;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;

/**
 * Kur farkı hesabı: döviz cinsinden alacak/borcun işlem (kayıtlı) kuru ile tahsil/ödeme ya da dönem sonu değerleme kuru
 * arasındaki fark, lehte/aleyhte ayrımı, tahsilatta kur farkı faturası KDV'si ve 646/656 kayıt önerisi.
 *
 * - TL karşılıklar kuruşa yuvarlanır: eski = D × işlem kuru, yeni = D × yeni kur, fark = yeni − eski.
 * - Kur farkı faturası (yalnız tahsil/ödeme): KDV GUT III/A-5.3 (Seri No: 25 ile değişik) — satıcı lehine farkta satıcı,
 *   alıcı lehine farkta alıcı fatura düzenler ve teslim tarihindeki oranla KDV hesaplar; matraha yalnız mal/hizmet
 *   bedeline isabet eden kur farkı girer, hesaplanan KDV'ye isabet eden fark girmez.
 *     kapsam "haric": döviz tutar yalnız bedeldir (KDV TL olarak ayrıca) → matrah = |fark|, KDV = matrah × oran.
 *     kapsam "dahil": döviz tutar KDV dahildir → toplam = |fark|, matrah = toplam / (1 + oran), KDV = toplam − matrah.
 *     kapsam "yok":   KDV'siz / istisna işlem → KDV hesaplanmaz.
 * - Dönem sonu değerlemesinde (VUK 280) fatura düzenlenmez, KDV hesaplanmaz.
 * Aynı hesap assets/js/tools/kurfarki.js'te birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve tutarlar (TL karşılıklar, kur farkı, fatura matrahı/KDV/toplamı)
 * onunla hesaplanır (ilk tanım app/tools/kurfarki/formul.json); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 * Lehte/aleyhte ayrımı, fatura başlığı, muhasebe kayıtları ve notlar formülün tutarlarından koddan üretilir. Formülün doğrulama
 * hatası, hata alanı kodu (getCode) eklenerek yeniden fırlatılır.
 */
final class Calculator
{
    public const DOVIZLER = ['USD', 'EUR', 'GBP', 'CHF', 'JPY', 'diger'];
    public const KAPSAMLAR = ['haric', 'dahil', 'yok'];

    /** Formül çıktı adları. */
    private const CIKTILAR = ['eski_tl', 'yeni_tl', 'kur_farki', 'fark_tutari', 'matrah', 'kdv', 'fatura_toplami'];

    /** Boş, sonlu olmayan ya da dilin sayı sınırını (10¹⁸) aşan sayı formüle −1 olarak verilir (koddaki denetimle aynı hata). */
    private static function sn(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /**
     * Yayındaki formülle tutarlar (yoksa null). Doğrulama hatası InvalidArgumentException olarak, hata alanı koduyla fırlar.
     * @return array<string, float>|null
     */
    private static function formul(string $islem, string $kapsam, ?float $doviz, ?float $eskiKur, ?float $yeniKur, ?float $kdvOran): ?array
    {
        try {
            return Arac::sayilar('kurfarki', ['islem' => $islem, 'kapsam' => $kapsam, 'doviz' => self::sn($doviz), 'eski_kur' => self::sn($eskiKur),
                'yeni_kur' => self::sn($yeniKur), 'kdv_orani' => self::sn($kdvOran)], self::CIKTILAR);
        } catch (DogrulamaHatasi $e) {
            $m = $e->getMessage();
            // Hatalı alan: formül doğrulamasının "alan" anahtarı (mesaj panelden değişse de kararlı); yoksa mesaj öneki (eski tanımlar)
            $alanKod = ['tutar' => 1, 'eskiKur' => 2, 'yeniKur' => 3, 'kdv' => 4];
            $kod = $e->alan !== null && isset($alanKod[$e->alan]) ? $alanKod[$e->alan]
                : (str_starts_with($m, 'Döviz') ? 1 : (str_starts_with($m, 'İşlem') ? 2 : (str_starts_with($m, 'KDV') ? 4 : 3)));
            throw new \InvalidArgumentException($m, $kod);
        }
    }

    /**
     * @return array{eski:float, yeni:float, fark:float, tutar:float, lehte:?bool, fatura:?array, kayitlar:array, notlar:string[]}
     */
    public static function hesapla(string $pozisyon, string $islem, ?float $doviz, ?float $eskiKur, ?float $yeniKur, string $kapsam, ?float $kdvOran): array
    {
        $f = self::formul($islem === 'degerleme' ? 'degerleme' : 'tahsil', in_array($kapsam, self::KAPSAMLAR, true) ? $kapsam : 'haric', $doviz, $eskiKur, $yeniKur, $kdvOran);
        if ($f === null) {
            self::denetle($islem, $doviz, $eskiKur, $yeniKur);
        }
        $pozisyon = $pozisyon === 'borc' ? 'borc' : 'alacak';
        $islem = $islem === 'degerleme' ? 'degerleme' : 'tahsil';
        $kapsam = in_array($kapsam, self::KAPSAMLAR, true) ? $kapsam : 'haric';
        $kdvli = $islem === 'tahsil' && $kapsam !== 'yok';
        if ($f === null && $kdvli && ($kdvOran === null || is_nan($kdvOran) || $kdvOran < 0 || $kdvOran > 100)) {
            throw new \InvalidArgumentException('KDV oranı 0 ile 100 arasında olmalıdır (teslim tarihindeki oran).', 4);
        }
        if ($f !== null) {
            [$eski, $yeni, $fark, $tutar] = [$f['eski_tl'], $f['yeni_tl'], $f['kur_farki'], $f['fark_tutari']];
        } else {
            $eski = Num::round2($doviz * $eskiKur);
            $yeni = Num::round2($doviz * $yeniKur);
            $fark = Num::round2($yeni - $eski);
            $tutar = abs($fark);
        }
        return self::sonuc($pozisyon, $islem, $kapsam, $kdvli, $kdvOran, $eski, $yeni, $fark, $tutar, $f);
    }

    /** Koddaki (yedek) doğrulamalar: döviz tutarı, işlem kuru, yeni kur. */
    private static function denetle(string $islem, ?float $doviz, ?float $eskiKur, ?float $yeniKur): void
    {
        if ($doviz === null || is_nan($doviz) || !($doviz > 0) || $doviz > 1e13) {
            throw new \InvalidArgumentException('Döviz tutarını girin (0\'dan büyük, ör. 10.000,00).', 1);
        }
        if ($eskiKur === null || is_nan($eskiKur) || !($eskiKur > 0) || $eskiKur > 1e6) {
            throw new \InvalidArgumentException('İşlem (kayıtlı) kurunu girin (ör. 38,5000).', 2);
        }
        if ($yeniKur === null || is_nan($yeniKur) || !($yeniKur > 0) || $yeniKur > 1e6) {
            throw new \InvalidArgumentException($islem === 'degerleme' ? 'Değerleme kurunu girin (ör. 41,2000).' : 'Tahsil / ödeme kurunu girin (ör. 41,2000).', 3);
        }
    }

    /**
     * Tutarlardan lehte/aleyhte, fatura, muhasebe kayıtları ve notlar. $f: formül çıktıları (fatura tutarları onlardan) ya da null.
     * @param array<string, float>|null $f
     * @return array{eski:float, yeni:float, fark:float, tutar:float, lehte:?bool, fatura:?array, kayitlar:array, notlar:string[]}
     */
    private static function sonuc(string $pozisyon, string $islem, string $kapsam, bool $kdvli, ?float $kdvOran, float $eski, float $yeni, float $fark, float $tutar, ?array $f): array
    {
        $lehte = $fark == 0.0 ? null : (($pozisyon === 'alacak') === ($fark > 0));
        $fatura = null;
        $kayitlar = [];
        $notlar = [];
        $ad = $pozisyon === 'alacak' ? '120 Alıcılar' : '320 Satıcılar';

        if ($fark == 0.0) {
            $notlar[] = 'Kurlar arasında fark yok; kur farkı oluşmadı.';
        } elseif ($islem === 'degerleme') {
            $kayitlar[] = ['Dönem sonu değerlemesi (VUK 280)', $lehte
                ? [[$ad, $tutar, 0.0], ['646 Kambiyo Kârları', 0.0, $tutar]]
                : [['656 Kambiyo Zararları', $tutar, 0.0], [$ad, 0.0, $tutar]]];
            $notlar[] = 'Değerleme farkı için fatura düzenlenmez ve KDV hesaplanmaz. Tahsil veya ödeme anında kur farkı faturası, işlem kuru ile tahsil/ödeme kuru arasındaki farka göre düzenlenir.';
        } else {
            // Tahsil / ödeme. KDV GUT III/A-5.3: satıcı lehine farkta satıcı, alıcı lehine farkta alıcı kur farkı faturası düzenler.
            $saticiLehine = $fark > 0;
            if ($kdvli) {
                $o = (float) $kdvOran;
                if ($f !== null) {
                    [$matrah, $kdv, $toplam] = [$f['matrah'], $f['kdv'], $f['fatura_toplami']];
                } elseif ($kapsam === 'dahil') {
                    $toplam = $tutar;
                    $matrah = Num::round2($toplam / (1 + $o / 100));
                    $kdv = Num::round2($toplam - $matrah);
                } else {
                    $matrah = $tutar;
                    $kdv = Num::round2($matrah * $o / 100);
                    $toplam = Num::round2($matrah + $kdv);
                }
                // Faturayı biz mi düzenliyoruz? Alacakta (biz satıcı) satıcı lehine, borçta (biz alıcı) alıcı lehine farkta.
                $biz = ($pozisyon === 'alacak') === $saticiLehine;
                $baslik = $pozisyon === 'alacak'
                    ? ($saticiLehine ? 'Düzenlenecek kur farkı faturası' : 'Alıcıdan alınacak kur farkı faturası')
                    : ($saticiLehine ? 'Satıcıdan alınacak kur farkı faturası' : 'Satıcıya düzenlenecek kur farkı faturası');
                $fatura = ['yon' => $biz ? 'kesilir' : 'alinir', 'baslik' => $baslik, 'matrah' => $matrah, 'kdv' => $kdv, 'toplam' => $toplam, 'oran' => $o];
                $kayitlar[] = [$biz ? 'Kur farkı faturası (düzenlenen)' : 'Kur farkı faturası (alınan)', array_values(array_filter($lehte
                    ? [[$ad, $toplam, 0.0], ['646 Kambiyo Kârları', 0.0, $matrah], $kdv > 0 ? ['391 Hesaplanan KDV', 0.0, $kdv] : null]
                    : [['656 Kambiyo Zararları', $matrah, 0.0], $kdv > 0 ? ['191 İndirilecek KDV', $kdv, 0.0] : null, [$ad, 0.0, $toplam]]))];
                $kayitlar[] = $pozisyon === 'alacak'
                    ? ['Tahsilat', [['102 Bankalar', $yeni, 0.0], [$ad, 0.0, $yeni]]]
                    : ['Ödeme', [[$ad, $yeni, 0.0], ['102 Bankalar', 0.0, $yeni]]];
                if ($kapsam === 'haric' && $kdv > 0) {
                    $kim = $pozisyon === 'alacak'
                        ? ($saticiLehine ? 'alıcıdan ayrıca tahsil edilir.' : 'alıcıya ayrıca ödenir veya mahsup edilir.')
                        : ($saticiLehine ? 'satıcıya ayrıca ödenir.' : 'satıcıdan ayrıca tahsil edilir veya mahsup edilir.');
                    $notlar[] = 'Kur farkı faturasındaki ' . Num::tl($kdv) . ' TL KDV, döviz tutarına dahil olmadığından ' . $kim;
                }
                if (!$saticiLehine) {
                    $notlar[] = 'Kur farkı alıcı lehine oluştuğundan faturayı alıcı satıcıya düzenler ve teslim tarihindeki oranla KDV hesaplar (KDV GUT III/A-5.3).';
                }
            } else {
                $kayitlar[] = $pozisyon === 'alacak'
                    ? ['Tahsilat', $fark > 0
                        ? [['102 Bankalar', $yeni, 0.0], [$ad, 0.0, $eski], ['646 Kambiyo Kârları', 0.0, $tutar]]
                        : [['102 Bankalar', $yeni, 0.0], ['656 Kambiyo Zararları', $tutar, 0.0], [$ad, 0.0, $eski]]]
                    : ['Ödeme', $fark > 0
                        ? [[$ad, $eski, 0.0], ['656 Kambiyo Zararları', $tutar, 0.0], ['102 Bankalar', 0.0, $yeni]]
                        : [[$ad, $eski, 0.0], ['102 Bankalar', 0.0, $yeni], ['646 Kambiyo Kârları', 0.0, $tutar]]];
                $notlar[] = 'KDV\'ye tabi olmayan veya istisna (ör. ihracat) işlemde kur farkı için KDV hesaplanmaz; fark yalnız kambiyo ' . ($lehte ? 'kârı' : 'zararı') . ' olarak kaydedilir.';
            }
        }
        return ['eski' => $eski, 'yeni' => $yeni, 'fark' => $fark, 'tutar' => $tutar, 'lehte' => $lehte, 'fatura' => $fatura,
            'kayitlar' => $kayitlar, 'notlar' => $notlar, 'pozisyon' => $pozisyon, 'islem' => $islem, 'kapsam' => $kapsam];
    }

    /**
     * @param array<string, mixed> $q pozisyon, islem, doviz, tutar, kapsam, kdv, eskiKur, yeniKur
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[]}
     */
    public static function sorgu(array $q, string $kdvVarsayilan): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $in = [
            'pozisyon' => $s('pozisyon') === 'borc' ? 'borc' : 'alacak',
            'islem' => $s('islem') === 'degerleme' ? 'degerleme' : 'tahsil',
            'doviz' => in_array($s('doviz'), self::DOVIZLER, true) ? $s('doviz') : 'USD',
            'tutar' => $s('tutar'),
            'kapsam' => in_array($s('kapsam'), self::KAPSAMLAR, true) ? $s('kapsam') : 'haric',
            'kdv' => $s('kdv', $kdvVarsayilan),
            'eskiKur' => $s('eskiKur'),
            'yeniKur' => $s('yeniKur'),
        ];
        if ($in['tutar'] === '') {
            // Parametresiz açılış: sonuç yok. Form gönderilmiş (alan var) ama tutar boşsa hata.
            return ['in' => $in, 'sonuc' => null, 'hata' => array_key_exists('tutar', $q) && $q['tutar'] !== null ? 'Döviz tutarını girin (0\'dan büyük, ör. 10.000,00).' : null, 'hataAlan' => ['tutar']];
        }
        try {
            $sonuc = self::hesapla($in['pozisyon'], $in['islem'], Num::parse($in['tutar']), Num::parse($in['eskiKur']), Num::parse($in['yeniKur']), $in['kapsam'], Num::parse($in['kdv']));
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => []];
        } catch (\InvalidArgumentException $e) {
            $alan = [1 => 'tutar', 2 => 'eskiKur', 3 => 'yeniKur', 4 => 'kdv'][$e->getCode()] ?? 'tutar';
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [$alan]];
        }
    }
}
