<?php
declare(strict_types=1);

namespace App\Tools\Damga;

use App\Core\Formul\Arac;

/**
 * Nispi damga vergisi hesabı (488 sayılı Damga Vergisi Kanunu, (1) sayılı tablo; üst sınır md. 14).
 *
 *   vergi = min(matrah × binde / 1000 → kuruşa yuvarlanır, kağıt başına üst sınır)
 *   kira sözleşmesinde matrah = aylık kira × süre (ay)
 * Nüsha: md. 5 (6728 sayılı Kanun md. 23 ile, 09.08.2016'dan itibaren) birden fazla nüsha düzenlenen kağıtlardan
 * nispi vergiye tabi olanların yalnızca bir nüshası vergilendirilir; bu yüzden nüsha sayısı hesaba girmez.
 * Üst sınır md. 14/1 gereği (1) sayılı tablodaki kağıtların her biri için, ücret makbuzları dahil, uygulanır.
 * Aynı formül app/tools/damga/views/index.php içindeki betikte birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa hesapla() (vergi, üst sınır) ve doğrulamaları onunla yapılır (ilk tanım
 * app/tools/damga/formul.json; matrah, oran ve üst sınır girdi); yoksa ya da formül hata verirse aşağıdaki kod (yedek)
 * çalışır. Kira matrahı (kiraMatrah) ve form çözümleme kodda kalır.
 */
final class Calculator
{
    /**
     * Belge türleri: [etiket, ayar anahtarı, varsayılan binde]. Oranlar Yıllık Parametreler'den okunur.
     * Ücret oranı ortak parametredir (damga_ucret_binde).
     */
    public const TURLER = [
        'sozlesme' => ['Belli parayı içeren sözleşme', 'damga_sozlesme_binde', '9.48'],
        'taahhut' => ['Taahhütname', 'damga_taahhut_binde', '9.48'],
        'kefalet' => ['Kefalet, teminat ve rehin senedi', 'damga_kefalet_binde', '9.48'],
        'kira' => ['Kira sözleşmesi', 'damga_kira_binde', '1.89'],
        'ihale' => ['Kamu ihale kararı', 'damga_ihale_binde', '5.69'],
        'ucret' => ['Maaş, ücret, gündelik ödemesi', 'damga_ucret_binde', '7.59'],
        'ozel' => ['Diğer (oranı kendiniz girin)', '', ''],
    ];

    public const UST_SINIR_ANAHTAR = 'damga_ust_sinir';
    public const UST_SINIR_VARSAYILAN = '29115961.10';

    public const BICIM_HATA = 'Tutarı yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000,00).';
    public const ORAN_GIRIN = 'Diğer belge türü için binde oranı girin (ör. 9,48).';
    public const SURE_HATA = 'Sözleşme süresi 1 ile 1200 ay arasında olmalıdır.';
    public const TUR_HATA = 'Listeden bir belge türü seçin.';

    /**
     * @return array{matrah: float, binde: float, hesaplanan: float, sinirli: bool, ustSinir: float, vergi: float}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(float $matrah, float $binde, float $ustSinir): array
    {
        $f = Arac::sayilar('damga', ['matrah' => $matrah, 'binde' => $binde, 'ust_sinir' => $ustSinir], ['hesaplanan', 'sinirli', 'ustSinir', 'vergi']);
        if ($f !== null) {
            return ['matrah' => $matrah, 'binde' => $binde, 'hesaplanan' => $f['hesaplanan'], 'sinirli' => $f['sinirli'] !== 0.0,
                'ustSinir' => $f['ustSinir'], 'vergi' => $f['vergi']];
        }
        if (!is_finite($matrah) || $matrah <= 0 || $matrah > 1e13) {
            throw new \InvalidArgumentException('Belge tutarını girin (0\'dan büyük olmalı).');
        }
        if (!is_finite($binde) || $binde <= 0 || $binde > 1000) {
            throw new \InvalidArgumentException('Damga vergisi oranı binde 0 ile 1000 arasında olmalıdır.');
        }
        if (!is_finite($ustSinir) || $ustSinir <= 0) {
            throw new \InvalidArgumentException('Üst sınır tutarı geçersiz.');
        }
        $hesaplanan = floor($matrah * $binde / 10 + 0.5 + 1e-6);   // kuruş
        $sinir = (int) round($ustSinir * 100);
        $vergi = (int) min($hesaplanan, $sinir);
        return [
            'matrah' => $matrah,
            'binde' => $binde,
            'hesaplanan' => $hesaplanan / 100.0,
            'sinirli' => $hesaplanan > $sinir,
            'ustSinir' => $sinir / 100.0,
            'vergi' => $vergi / 100.0,
        ];
    }

    /** Kira sözleşmesinde matrah: aylık kira × süre (ay). */
    public static function kiraMatrah(float $aylik, int $ay): float
    {
        if (!is_finite($aylik) || $aylik <= 0 || $aylik > 1e12) {
            throw new \InvalidArgumentException('Aylık kira tutarını girin (0\'dan büyük olmalı).');
        }
        if ($ay < 1 || $ay > 1200) {
            throw new \InvalidArgumentException(self::SURE_HATA);
        }
        return round($aylik * 100) * $ay / 100;
    }

    /**
     * JS kapalıyken gelen form (GET) değerlerini çözer ve hesaplar. Geçersiz belge türü veya süre varsayılana
     * döndürülmez, Türkçe hata verilir (views/index.php betiğiyle aynı metinler ve sıra).
     *
     * @param array<string, mixed> $q tur, tutar, aylik, sure, oran
     * @param array<string, ?float> $oranlar tür => binde (ozel için null)
     * @return array{in: array{tur:string, tutar:string, aylik:string, sure:string, oran:string}, sonuc: ?array, hata: ?string}
     */
    public static function form(array $q, array $oranlar, float $ustSinir): array
    {
        $turQ = isset($q['tur']) ? (string) $q['tur'] : 'sozlesme';
        $turOk = array_key_exists($turQ, $oranlar);
        $in = [
            'tur' => $turOk ? $turQ : 'sozlesme',
            'tutar' => trim((string) ($q['tutar'] ?? '')),
            'aylik' => trim((string) ($q['aylik'] ?? '')),
            'sure' => trim((string) ($q['sure'] ?? '12')),
            'oran' => trim((string) ($q['oran'] ?? '')),
        ];
        $sonuc = null;
        $hata = null;
        $girdi = $in['tur'] === 'kira' ? $in['aylik'] : $in['tutar'];
        if (!$turOk) {
            $hata = self::TUR_HATA;
        } elseif ($girdi !== '') {
            try {
                $t = \App\Core\Num::parse($girdi);
                if ($t === null || is_nan($t)) {
                    throw new \InvalidArgumentException(self::BICIM_HATA);
                }
                $matrah = $t;
                if ($in['tur'] === 'kira') {
                    $sureOk = preg_match('/^\d{1,4}$/', $in['sure']) === 1;
                    $matrah = self::kiraMatrah($t, $sureOk ? (int) $in['sure'] : 0);
                }
                $binde = $oranlar[$in['tur']];
                if ($binde === null) {
                    $binde = \App\Core\Num::parse($in['oran']);
                    if ($binde === null || is_nan($binde)) {
                        throw new \InvalidArgumentException(self::ORAN_GIRIN);
                    }
                }
                $sonuc = self::hesapla($matrah, $binde, $ustSinir);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata];
    }
}
