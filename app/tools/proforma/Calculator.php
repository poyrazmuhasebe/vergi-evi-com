<?php
declare(strict_types=1);

namespace App\Tools\Proforma;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Tools\Yaziyla\Converter;

/**
 * Proforma fatura kalem ve toplam hesabı. Saf fonksiyonlar; görünüm betiği (assets/js/tools/proforma.js) aynı kuralları birebir uygular.
 *
 * Satır: tutar = miktar × birim fiyat · iskonto = tutar × iskonto % · net = tutar − iskonto · KDV = net × KDV % · satır toplamı = net + KDV
 * Her satır tutarı kuruşa yuvarlanır (Num::round2); belge toplamları yuvarlanmış satır tutarlarının toplamıdır (yazdırılan belgede
 * satırların toplamı alt toplamla kuruşu kuruşuna tutsun diye). KDV dökümü oran bazında matrah ve KDV toplamıdır.
 * Firma/kişi bilgileri bu sınıfa hiç gelmez (görünümde ad verilmez, yalnız tarayıcıda kullanılır).
 *
 * Formül sistemi: yayında bir sürüm varsa satır ve toplam hesabı onunla yapılır (ilk tanım app/tools/proforma/formul.json; kalemler
 * liste girdisi, satırlar ve KDV dökümü plan çıktısı); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır. Kalemlerin okunması
 * ve doğrulanması (iletiler satır numarası içerir) kodda kalır.
 */
final class Calculator
{
    public const AZAMI_SATIR = 50;
    public const AZAMI_TUTAR = 1e12;

    /** Para birimi kodu => [kısa gösterim, yazıyla birim adı, yazıyla alt birim adı] */
    public const PARA_BIRIMLERI = [
        'TRY' => ['TL', 'Türk lirası', 'kuruş'],
        'USD' => ['USD', 'Amerikan doları', 'sent'],
        'EUR' => ['EUR', 'avro', 'sent'],
        'GBP' => ['GBP', 'İngiliz sterlini', 'peni'],
    ];

    public const BIRIMLER = ['Adet', 'Kg', 'Gram', 'Ton', 'Litre', 'Metre', 'm²', 'm³', 'Saat', 'Gün', 'Ay', 'Paket', 'Koli', 'Takım', 'Hizmet'];

    private const CIKTILAR = ['ara_toplam', 'iskonto_toplami', 'matrah', 'kdv_toplami', 'genel_toplam'];

    /**
     * Yayındaki formülle hesap; formül yoksa/bozuksa null.
     * @param list<array{0: float, 1: float, 2: float, 3: int}> $kalemler [miktar, fiyat, iskonto %, KDV %]
     * @return array<string, mixed>|null çıktılar (satirlar, kdv_dokumu: Plan)
     */
    private static function formul(array $kalemler): ?array
    {
        $c = Arac::calistir('proforma', ['kalemler' => array_map(static fn (array $k): array => ['miktar' => $k[0], 'fiyat' => $k[1], 'iskonto_orani' => $k[2],
            'kdv_orani' => (float) $k[3]], $kalemler)]);
        if ($c === null) {
            return null;
        }
        foreach (self::CIKTILAR as $k) {
            if (!isset($c[$k]) || !is_float($c[$k])) {
                Logger::error('Formül beklenen sayısal çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'proforma', 'cikti' => $k]);
                return null;
            }
        }
        foreach (['satirlar', 'kdv_dokumu'] as $k) {
            if (!($c[$k] ?? null) instanceof Plan) {
                Logger::error('Formül beklenen plan çıktısını vermedi; koddaki hesap kullanılıyor.', ['arac' => 'proforma', 'cikti' => $k]);
                return null;
            }
        }
        return $c;
    }

    /** Tek satırın hesabı. */
    public static function satir(float $miktar, float $fiyat, float $iskonto, int $kdv): array
    {
        $f = self::formul([[$miktar, $fiyat, $iskonto, $kdv]]);
        if ($f !== null) {
            $r = $f['satirlar']->satirlar[0];
            return [
                'miktar' => $miktar, 'fiyat' => $fiyat, 'iskontoOrani' => $iskonto, 'kdvOrani' => $kdv,
                'tutar' => $r['tutar'], 'iskonto' => $r['iskonto_tutari'], 'net' => $r['net'], 'kdv' => $r['kdv_tutari'], 'toplam' => $r['toplam'],
            ];
        }
        $tutar = Num::round2($miktar * $fiyat);
        $isk = Num::round2($tutar * $iskonto / 100);
        $net = Num::round2($tutar - $isk);
        $kdvT = Num::round2($net * $kdv / 100);
        return [
            'miktar' => $miktar, 'fiyat' => $fiyat, 'iskontoOrani' => $iskonto, 'kdvOrani' => $kdv,
            'tutar' => $tutar, 'iskonto' => $isk, 'net' => $net, 'kdv' => $kdvT, 'toplam' => Num::round2($net + $kdvT),
        ];
    }

    /**
     * Belge toplamları ve oran bazında KDV dökümü (oran küçükten büyüğe).
     * @param list<array> $satirlar satir() çıktıları
     */
    public static function toplam(array $satirlar): array
    {
        $f = self::formul(array_map(static fn (array $s): array => [(float) $s['miktar'], (float) $s['fiyat'], (float) $s['iskontoOrani'], (int) $s['kdvOrani']], $satirlar));
        if ($f !== null) {
            $dokum = [];
            foreach ($f['kdv_dokumu']->satirlar as $d) {
                $dokum[(int) $d['oran']] = ['matrah' => $d['matrah'], 'kdv' => $d['kdv']];
            }
            return ['araToplam' => $f['ara_toplam'], 'iskonto' => $f['iskonto_toplami'], 'matrah' => $f['matrah'], 'kdvDokum' => $dokum,
                'kdv' => $f['kdv_toplami'], 'genelToplam' => $f['genel_toplam']];
        }
        $ara = $isk = $matrah = $kdv = 0.0;
        $dokum = [];
        foreach ($satirlar as $s) {
            $ara += $s['tutar'];
            $isk += $s['iskonto'];
            $matrah += $s['net'];
            $kdv += $s['kdv'];
            $o = $s['kdvOrani'];
            $dokum[$o] ??= ['matrah' => 0.0, 'kdv' => 0.0];
            $dokum[$o]['matrah'] += $s['net'];
            $dokum[$o]['kdv'] += $s['kdv'];
        }
        ksort($dokum);
        foreach ($dokum as $o => $d) {
            $dokum[$o] = ['matrah' => Num::round2($d['matrah']), 'kdv' => Num::round2($d['kdv'])];
        }
        $matrah = Num::round2($matrah);
        $kdv = Num::round2($kdv);
        return [
            'araToplam' => Num::round2($ara),
            'iskonto' => Num::round2($isk),
            'matrah' => $matrah,
            'kdvDokum' => $dokum,
            'kdv' => $kdv,
            'genelToplam' => Num::round2($matrah + $kdv),
        ];
    }

    /**
     * Ham form değerlerinden (metin) satırları okur ve doğrular. Tamamen boş satırlar atlanır.
     * @param list<array{m?:string, f?:string, i?:string, k?:string}> $ham
     * @param int[] $oranlar izin verilen KDV oranları
     * @return list<array> satir() çıktıları (her birinde 'no' = formdaki satır numarası)
     * @throws \InvalidArgumentException
     */
    public static function oku(array $ham, array $oranlar): array
    {
        if (count($ham) > self::AZAMI_SATIR) {
            throw new \InvalidArgumentException('En fazla ' . self::AZAMI_SATIR . ' kalem girilebilir.');
        }
        $out = [];
        foreach (array_values($ham) as $i => $r) {
            $no = $i + 1;
            $m = trim((string) ($r['m'] ?? ''));
            $f = trim((string) ($r['f'] ?? ''));
            $is = trim((string) ($r['i'] ?? ''));
            if ($m === '' && $f === '' && $is === '') {
                continue;
            }
            $miktar = Num::parse($m);
            if ($miktar === null || is_nan($miktar) || $miktar <= 0) {
                throw new \InvalidArgumentException($no . '. kalem: miktarı girin (0\'dan büyük bir sayı, ör. 2 ya da 1,5).');
            }
            $fiyat = Num::parse($f);
            if ($fiyat !== null && !is_nan($fiyat) && $fiyat < 0) {
                throw new \InvalidArgumentException($no . '. kalem: birim fiyat negatif olamaz; indirim için iskonto oranını kullanın.');
            }
            if ($fiyat === null || is_nan($fiyat)) {
                throw new \InvalidArgumentException($no . '. kalem: birim fiyatı girin (ör. 1.250,00).');
            }
            $isk = $is === '' ? 0.0 : Num::parse($is);
            if ($isk === null || is_nan($isk) || $isk < 0 || $isk > 100) {
                throw new \InvalidArgumentException($no . '. kalem: iskonto oranı 0 ile 100 arasında olmalıdır.');
            }
            $kdv = (string) ($r['k'] ?? '');
            if (!preg_match('/^\d{1,2}$/', $kdv) || !in_array((int) $kdv, $oranlar, true)) {
                throw new \InvalidArgumentException($no . '. kalem: KDV oranını listeden seçin.');
            }
            if ($miktar * $fiyat > self::AZAMI_TUTAR) {
                throw new \InvalidArgumentException($no . '. kalem: tutar en fazla 1 trilyon olabilir.');
            }
            $out[] = ['no' => $no] + self::satir($miktar, $fiyat, $isk, (int) $kdv);
        }
        if ($out === []) {
            throw new \InvalidArgumentException('En az bir kalem için miktar ve birim fiyat girin.');
        }
        return $out;
    }

    /**
     * Tutarın yazıyla karşılığı. TL için yaziyla aracının Converter::yaz kuralı (ör. "Yalnız bin iki yüz Türk lirası elli kuruş"),
     * diğer para birimlerinde aynı sayı kelimeleriyle birim adı (ör. "Yalnız yüz Amerikan doları beş sent").
     */
    public static function yaziyla(float $tutar, string $pb = 'TRY'): string
    {
        if ($tutar < 0 || !is_finite($tutar)) {
            throw new \InvalidArgumentException('Negatif tutar yazıya çevrilemez.');
        }
        $kurusToplam = (int) round($tutar * 100);
        $lira = intdiv($kurusToplam, 100);
        $kurus = $kurusToplam % 100;
        if ($pb === 'TRY') {
            return Converter::yaz($lira, $kurus, ['yalniz' => true]);
        }
        [, $ad, $alt] = self::PARA_BIRIMLERI[$pb] ?? self::PARA_BIRIMLERI['TRY'];
        $t = ['Yalnız'];
        if ($lira > 0 || $kurus === 0) {
            array_push($t, ...Converter::kelimeler($lira));
            $t[] = $ad;
        }
        if ($kurus > 0) {
            array_push($t, ...Converter::kelimeler($kurus));
            $t[] = $alt;
        }
        return implode(' ', $t);
    }
}
