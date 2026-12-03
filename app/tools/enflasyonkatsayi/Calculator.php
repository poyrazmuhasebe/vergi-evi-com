<?php
declare(strict_types=1);

namespace App\Tools\Enflasyonkatsayi;

use App\Core\Num;
use App\Core\Yiufe;

/**
 * Enflasyon düzeltmesi katsayısı (VUK mük. 298/A, 555 Sıra No.lu VUK Genel Tebliği md. 17, 35, 36).
 *
 *   düzeltme katsayısı = mali tablonun ait olduğu ayın Yİ-ÜFE'si / düzeltmeye esas tarihi içeren ayın Yİ-ÜFE'si
 *   (kesirli kısım 5 hane: altıncı hane dikkate alınarak beşinci hane yuvarlanır — 555 VUK GT md. 17/1)
 *   düzeltilmiş tutar  = düzeltmeye esas tutar × katsayı (kuruşa yuvarlanır)
 *   düzeltme farkı     = düzeltilmiş tutar − düzeltmeye esas tutar  (698 Enflasyon Düzeltme Hesabı)
 * Önceki düzeltilmiş bilançodan gelen kalemlerde aynı formül taşıma katsayısını verir (işlem ayı = önceki bilanço ayı).
 * Endeksler ortak Yİ-ÜFE tablosundan (App\Core\Yiufe) okunur; tabloda olmayan aylar için satırda endeks elle girilebilir.
 * Kalem satırları ad1..ad10, tutar1.., ay1.., endeks1.. adlarıyla gelir. Aynı hesap assets/js/tools/enflasyonkatsayi.js'de.
 */
final class Calculator
{
    public const SATIR_MAX = 10;
    public const SATIR_ILK = 3;
    public const VARSAYILAN_BILANCO = '2024-12';
    /** En eski düzeltmeye esas tarih: mük. 298/A'ya göre düzeltilen son bilanço 31.12.2004 (555 VUK GT md. 17/6-a). */
    public const EN_ESKI = '2004-12';

    public const BICIM_HATA = 'Tutar ve endeksleri yalnızca rakam ve ondalık için virgülle girin (ör. 1.000.000,00).';
    public const BILANCO_HATA = 'Bilanço ayını listeden seçin.';
    public const BOS_HATA = 'En az bir kalemin tutarını ve işlem ayını girin.';

    /** @return array<string, float> */
    public static function tablo(): array
    {
        return Yiufe::all();
    }

    /** Varsayılan bilanço ayı: 2024-12 (son enflasyon düzeltmesi yapılan hesap dönemi sonu) tabloda yoksa en son Aralık. */
    public static function varsayilanBilanco(array $tablo): string
    {
        if (isset($tablo[self::VARSAYILAN_BILANCO])) {
            return self::VARSAYILAN_BILANCO;
        }
        $aralik = array_filter(array_keys($tablo), static fn (string $ym): bool => str_ends_with($ym, '-12'));
        return $aralik ? (string) end($aralik) : (string) array_key_last($tablo);
    }

    /** "2024-03", "2024-3", "03.2024", "3/2024" → "2024-03"; geçersizse null. */
    public static function ay(string $s): ?string
    {
        $s = trim($s);
        if (preg_match('/^(\d{4})-(\d{1,2})$/', $s, $m)) {
            $ym = sprintf('%04d-%02d', (int) $m[1], (int) $m[2]);
        } elseif (preg_match('/^(\d{1,2})[.\/](\d{4})$/', $s, $m)) {
            $ym = sprintf('%04d-%02d', (int) $m[2], (int) $m[1]);
        } else {
            return null;
        }
        return Yiufe::validYm($ym) ? $ym : null;
    }

    public static function katsayi(float $bilancoEndeks, float $islemEndeks): float
    {
        return round($bilancoEndeks / $islemEndeks + 1e-12, 5);
    }

    /**
     * @param array<string, string> $in bilanco, ad1.., tutar1.., ay1.., endeks1..
     * @param array<string, float> $tablo Yİ-ÜFE tablosu
     * @return array{sonuc: ?array, hata: ?string, hataAlan: list<string>}
     */
    public static function form(array $in, array $tablo): array
    {
        try {
            $bilanco = $in['bilanco'] ?? '';
            if (!isset($tablo[$bilanco])) {
                throw new HataAlan(self::BILANCO_HATA, ['bilanco']);
            }
            $bEnd = $tablo[$bilanco];
            $satirlar = [];
            for ($i = 1; $i <= self::SATIR_MAX; $i++) {
                $tutarS = trim($in['tutar' . $i] ?? '');
                $ayS = trim($in['ay' . $i] ?? '');
                $endS = trim($in['endeks' . $i] ?? '');
                if ($tutarS === '' && $ayS === '' && $endS === '') {
                    continue;
                }
                $ad = trim($in['ad' . $i] ?? '') !== '' ? trim($in['ad' . $i]) : 'Kalem ' . $i;
                $tutar = Num::parse($tutarS);
                $elle = Num::parse($endS);
                $bozuk = array_keys(array_filter(['tutar' . $i => $tutar, 'endeks' . $i => $elle], static fn (?float $x): bool => $x !== null && is_nan($x)));
                if ($bozuk) {
                    throw new HataAlan(self::BICIM_HATA, $bozuk);
                }
                if ($tutar === null || $tutar <= 0 || $tutar > 1e13) {
                    throw new HataAlan($ad . ': tutarı girin (0\'dan büyük olmalı).', ['tutar' . $i]);
                }
                $ay = self::ay($ayS);
                if ($ay === null) {
                    throw new HataAlan($ad . ': işlem (kayıt) ayını YYYY-AA biçiminde girin (ör. 2024-03).', ['ay' . $i]);
                }
                if ($ay < self::EN_ESKI) {
                    throw new HataAlan($ad . ': düzeltmeye esas tarih Aralık 2004\'ten eski olamaz; son düzeltilmiş (31.12.2004) bilançodaki kalemler için 2004-12 girin (555 VUK GT md. 17/6).', ['ay' . $i]);
                }
                if ($ay > $bilanco) {
                    throw new HataAlan($ad . ': işlem ayı (' . Yiufe::label($ay) . ') bilanço ayından (' . Yiufe::label($bilanco) . ') sonra olamaz.', ['ay' . $i]);
                }
                if ($elle !== null && ($elle <= 0 || $elle > 1e7)) {
                    throw new HataAlan($ad . ': elle girilen endeks 0\'dan büyük olmalıdır.', ['endeks' . $i]);
                }
                $iEnd = $elle ?? ($tablo[$ay] ?? null);
                if ($iEnd === null) {
                    throw new HataAlan($ad . ': ' . Yiufe::label($ay) . ' Yİ-ÜFE değeri tabloda yok; endeksi satırdaki alana elle girin.', ['endeks' . $i]);
                }
                $satirlar[] = ['ad' => $ad, 'tutar' => $tutar, 'ay' => $ay, 'endeks' => $iEnd, 'elle' => $elle !== null];
            }
            if (!$satirlar) {
                throw new HataAlan(self::BOS_HATA, ['tutar1', 'ay1']);
            }
            return ['sonuc' => self::hesapla($bilanco, $bEnd, $satirlar), 'hata' => null, 'hataAlan' => []];
        } catch (HataAlan $e) {
            return ['sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => $e->alanlar];
        }
    }

    /**
     * @param list<array{ad:string, tutar:float, ay:string, endeks:float, elle?:bool}> $satirlar
     * @return array{bilanco:string, bilancoEndeks:float, satirlar:list<array<string, mixed>>, toplamTutar:float, toplamDuzeltilmis:float, toplamFark:float}
     */
    public static function hesapla(string $bilanco, float $bilancoEndeks, array $satirlar): array
    {
        $out = [];
        $t = $td = $tf = 0.0;
        foreach ($satirlar as $s) {
            $k = self::katsayi($bilancoEndeks, $s['endeks']);
            $d = Num::round2($s['tutar'] * $k);
            $f = Num::round2($d - $s['tutar']);
            $out[] = $s + ['katsayi' => $k, 'duzeltilmis' => $d, 'fark' => $f];
            $t += $s['tutar'];
            $td += $d;
            $tf += $f;
        }
        return [
            'bilanco' => $bilanco,
            'bilancoEndeks' => $bilancoEndeks,
            'satirlar' => $out,
            'toplamTutar' => Num::round2($t),
            'toplamDuzeltilmis' => Num::round2($td),
            'toplamFark' => Num::round2($tf),
        ];
    }
}

/** Hata mesajı ve işaretlenecek alan adları. */
final class HataAlan extends \InvalidArgumentException
{
    /** @param list<string> $alanlar */
    public function __construct(string $m, public readonly array $alanlar = [])
    {
        parent::__construct($m);
    }
}
