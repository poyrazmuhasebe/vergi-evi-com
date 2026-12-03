<?php
declare(strict_types=1);

namespace App\Tools\Davaharci;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;

/**
 * Dava harcı (492 s. Harçlar Kanunu, (1) sayılı tarife A bölümü — yargı harçları; tutarlar HK Genel Tebliği Seri 98,
 * RG 31.12.2025/33124 5. mük.):
 *
 * - Açılış: başvurma harcı (mahkemeye göre maktu) + peşin karar ve ilam harcı (nispi harcın 1/4'ü; ölüm ve cismani zarar
 *   tazminatında 1/20'si — HK md. 28/a; değeri belli olmayan davada maktu karar harcının tamamı) + vekâletname suret harcı
 *   (vekâletname başına) + baro vekâlet pulu (harç değildir; açılış toplamına girer, harç toplamına girmez — icra masrafı aracıyla aynı kural) + HMK gider avansı (HMK md. 120; Gider Avansı Tarifesi md. 4: tebligat katı × taraf × tebligat ücreti + sabit).
 *   Nispi harç = değer × binde 68,31, alt sınır 732 TL (tarife A-III).
 * - Islah / tamamlama (HK md. 30): (yeni değer − eski değer) × binde 68,31, bunun peşin payı.
 * - Karar: tam / kısmen kabulde hükmedilen tutar üzerinden nispi harç (alt sınırlı); retde maktu karar harcı (A-III-2/a);
 *   feragat, kabul, sulhte ilk celsede 1/3, sonrakilerde 2/3 (HK md. 22). Bakiye = karar harcı − ödenen peşin harç
 *   (negatifse iade — md. 31).
 * - Kanun yolu: istinaf / temyiz başvurma harcı + maktu karar harcı (başvuruda alınan).
 *
 * Kuruşa yuvarlama her kalemde (Num::round2 = formüldeki kuruş()). Tarife tutarları ve oranlar Yıllık Parametreler'deki
 * davaharci_tarife JSON'undan (dönemli) okunur, formüle girdi olarak verilir (kaynak: parametre).
 *
 * Formül sistemi: Yönetim → Hesaplama formüllerinde yayında bir sürüm varsa hesap ve doğrulamalar onunla yapılır
 * (ilk tanım app/tools/davaharci/formul.json); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 * Aynı hesap assets/js/tools/davaharci.js'te birebir tekrarlanır.
 */
final class Calculator
{
    public const ANAHTAR = 'davaharci_tarife';

    public const ASAMALAR = ['acilis' => 'Dava açılışı', 'islah' => 'Islah / tamamlama', 'karar' => 'Karar sonrası', 'kanun_yolu' => 'İstinaf / temyiz başvurusu'];
    public const MAHKEMELER = [
        'asliye' => 'Asliye hukuk, asliye ticaret, iş, aile, tüketici',
        'sulh' => 'Sulh hukuk mahkemesi',
        'ust' => 'Bölge adliye, Yargıtay, Danıştay (ilk derece)',
        'aym' => 'Anayasa Mahkemesi',
    ];
    public const TURLER = ['nispi' => 'Konusu para olan dava', 'olum' => 'Ölüm veya cismani zarar tazminatı', 'maktu' => 'Değeri belli olmayan dava (maktu)'];
    public const SONUCLAR = [
        'tam' => 'Tam kabul', 'kismen' => 'Kısmen kabul', 'ret' => 'Ret',
        'feragat_ilk' => 'Feragat, kabul veya sulh (ilk celsede)', 'feragat_sonra' => 'Feragat, kabul veya sulh (sonraki celselerde)',
    ];
    public const YOLLAR = ['istinaf' => 'İstinaf (bölge adliye mahkemesi)', 'temyiz' => 'Temyiz (Yargıtay)'];

    /** 2026 tarifesi (Seri 98; oranlar kanundan). */
    public const VARSAYILAN = [
        'basvurma_sulh' => 335.20, 'basvurma_asliye' => 732.0, 'basvurma_ust' => 1124.50, 'basvurma_aym' => 6024.10,
        'nispi_binde' => 68.31, 'nispi_alt' => 732.0, 'maktu_karar' => 732.0, 'pesin_bolen' => 4.0, 'pesin_bolen_olum' => 20.0,
        'feragat_ilk_pay' => 1.0, 'feragat_sonra_pay' => 2.0, 'feragat_payda' => 3.0, 'istinaf_basvuru' => 2002.0, 'temyiz_basvuru' => 3608.50,
        'vekalet_suret' => 104.0, 'vekalet_pulu' => 164.0, 'avans_sabit' => 530.0, 'avans_tebligat_kat' => 5.0, 'tebligat' => 265.0,
    ];
    /** Sıfır olamayan (bölen) alanlar. */
    private const POZITIF = ['pesin_bolen', 'pesin_bolen_olum', 'feragat_payda'];

    /** Hata alanı kodu (getCode) → form alanı. */
    public const ALANLAR = [1 => 'asama', 2 => 'tur', 3 => 'deger', 4 => 'mahkeme', 5 => 'taraf', 6 => 'vekalet', 7 => 'tebligat',
        8 => 'yeni_deger', 9 => 'sonuc', 10 => 'kabul', 11 => 'odenen', 12 => 'yol'];

    /** Formül çıktı adları (hepsi sayı). */
    public const CIKTILAR = ['basvurma', 'nispi_harc', 'nispi_alt_uygulandi', 'pesin', 'vekalet_suret', 'vekalet_pulu_toplam', 'gider_avansi',
        'acilis_harc', 'acilis_toplam', 'islah_harci', 'karar_harci', 'odenen_pesin', 'bakiye', 'yol_basvuru', 'yol_karar', 'yol_toplam'];

    /**
     * Yıllık parametre (seçili dönem). Bozuk / eksik alan kod varsayılanına döner.
     * @return array<string, float>
     */
    public static function parametreler(callable $get): array
    {
        $t = json_decode((string) $get(self::ANAHTAR, ''), true);
        $out = self::VARSAYILAN;
        if (is_array($t)) {
            foreach (self::VARSAYILAN as $k => $v) {
                if (isset($t[$k]) && is_numeric($t[$k]) && is_finite((float) $t[$k]) && (float) $t[$k] >= 0 && (float) $t[$k] <= 1e9
                    && (!in_array($k, self::POZITIF, true) || (float) $t[$k] > 0)) {
                    $out[$k] = (float) $t[$k];
                }
            }
        }
        return $out;
    }

    /** Sayı girdisi formül/kod ortak biçimi: boş → −1, sayı değil / sonsuz / çok büyük → −2. */
    public static function sn(?float $x): float
    {
        if ($x === null) {
            return -1.0;
        }
        return is_finite($x) && abs($x) <= 1e15 ? $x : -2.0;
    }

    /**
     * @param array<string, mixed> $g asama, mahkeme, tur, sonuc, yol (metin); deger, yeni_deger, taraf, vekalet, tebligat, kabul, odenen (?float)
     * @param array<string, float> $p parametreler()
     * @return array<string, float> CIKTILAR
     * @throws \InvalidArgumentException (kod: ALANLAR anahtarı)
     */
    public static function hesapla(array $g, array $p): array
    {
        $girdi = self::formulGirdisi($g, $p);
        $f = self::formul($girdi);
        return $f ?? self::kod($girdi);
    }

    /** @return array<string, string|float> formül girdileri (koddaki yedek hesap da aynılarını kullanır) */
    public static function formulGirdisi(array $g, array $p): array
    {
        $s = static fn (string $k): string => is_string($g[$k] ?? null) ? $g[$k] : '';
        $n = static fn (string $k): float => self::sn(isset($g[$k]) && (is_float($g[$k]) || is_int($g[$k])) ? (float) $g[$k] : null);
        $mahkeme = $s('mahkeme');
        return [
            'asama' => $s('asama'), 'mahkeme' => $mahkeme, 'tur' => $s('tur'), 'sonuc' => $s('sonuc'), 'yol' => $s('yol'),
            'deger' => $n('deger'), 'yeni_deger' => $n('yeni_deger'), 'taraf' => $n('taraf'), 'vekalet' => $n('vekalet'), 'tebligat' => $n('tebligat'),
            'kabul' => $n('kabul'), 'odenen' => $n('odenen'),
            'basvurma_harci' => isset(self::MAHKEMELER[$mahkeme]) ? $p['basvurma_' . $mahkeme] : 0.0,
            'nispi_binde' => $p['nispi_binde'], 'nispi_alt' => $p['nispi_alt'], 'maktu_karar' => $p['maktu_karar'],
            'pesin_bolen' => $p['pesin_bolen'], 'pesin_bolen_olum' => $p['pesin_bolen_olum'],
            'feragat_ilk_pay' => $p['feragat_ilk_pay'], 'feragat_sonra_pay' => $p['feragat_sonra_pay'], 'feragat_payda' => $p['feragat_payda'],
            'istinaf_basvuru' => $p['istinaf_basvuru'], 'temyiz_basvuru' => $p['temyiz_basvuru'],
            'vekalet_suret_harci' => $p['vekalet_suret'], 'vekalet_pulu' => $p['vekalet_pulu'],
            'avans_sabit' => $p['avans_sabit'], 'avans_tebligat_kat' => $p['avans_tebligat_kat'],
        ];
    }

    /** Yayındaki formülle hesap (yoksa / bozuksa null). Doğrulama hatası alan koduyla InvalidArgumentException olur. */
    private static function formul(array $girdi): ?array
    {
        try {
            return Arac::sayilar('davaharci', $girdi, self::CIKTILAR);
        } catch (DogrulamaHatasi $e) {
            $kod = $e->alan !== null ? array_search($e->alan, self::ALANLAR, true) : false;
            throw new \InvalidArgumentException($e->getMessage(), $kod !== false ? (int) $kod : 3, $e);
        }
    }

    /** Koddaki (yedek) hesap — formul.json ile aynı sıra ve aynı mesajlar. */
    public static function kod(array $x): array
    {
        $tam = static fn (float $v, float $a, float $b): bool => floor($v) === $v && $v >= $a && $v <= $b;
        $asama = $x['asama'];
        $tur = $x['tur'];
        if (!isset(self::ASAMALAR[$asama])) {
            throw new \InvalidArgumentException('Hesap aşamasını seçin.', 1);
        }
        if (!isset(self::TURLER[$tur])) {
            throw new \InvalidArgumentException('Dava türünü seçin.', 2);
        }
        if ($tur !== 'maktu' && $asama !== 'kanun_yolu' && !($x['deger'] > 0 && $x['deger'] <= 1e12)) {
            throw new \InvalidArgumentException('Dava değerini girin (0\'dan büyük, ör. 100.000,00).', 3);
        }
        if ($asama === 'acilis') {
            if (!isset(self::MAHKEMELER[$x['mahkeme']])) {
                throw new \InvalidArgumentException('Mahkemeyi seçin.', 4);
            }
            if (!$tam($x['taraf'], 2, 100)) {
                throw new \InvalidArgumentException('Taraf sayısı 2 ile 100 arasında tam sayı olmalı.', 5);
            }
            if (!$tam($x['vekalet'], 0, 50)) {
                throw new \InvalidArgumentException('Vekâletname sayısı 0 ile 50 arasında tam sayı olmalı.', 6);
            }
            if (!($x['tebligat'] >= 0 && $x['tebligat'] <= 100000)) {
                throw new \InvalidArgumentException('Tebligat ücreti 0 ile 100.000 TL arasında olmalı.', 7);
            }
        }
        if ($asama === 'islah') {
            if ($tur === 'maktu') {
                throw new \InvalidArgumentException('Değeri belli olmayan davada ıslah harcı hesaplanmaz; dava türünü değiştirin.', 2);
            }
            if (!($x['yeni_deger'] > $x['deger'] && $x['yeni_deger'] <= 1e12)) {
                throw new \InvalidArgumentException('Islah sonrası değer, dava değerinden büyük olmalı.', 8);
            }
        }
        if ($asama === 'karar') {
            if (!isset(self::SONUCLAR[$x['sonuc']])) {
                throw new \InvalidArgumentException('Karar sonucunu seçin.', 9);
            }
            if ($x['sonuc'] === 'kismen' && $tur !== 'maktu' && !($x['kabul'] > 0 && $x['kabul'] < $x['deger'])) {
                throw new \InvalidArgumentException('Kabul edilen tutar 0\'dan büyük ve dava değerinden küçük olmalı.', 10);
            }
            if (!($x['odenen'] === -1.0 || ($x['odenen'] >= 0 && $x['odenen'] <= 1e12))) {
                throw new \InvalidArgumentException('Ödenen peşin harç negatif olamaz.', 11);
            }
        }
        if ($asama === 'kanun_yolu' && !isset(self::YOLLAR[$x['yol']])) {
            throw new \InvalidArgumentException('Kanun yolunu seçin.', 12);
        }

        $r = Num::round2(...);
        $acilis = $asama === 'acilis';
        $basvurma = $acilis ? $x['basvurma_harci'] : 0.0;
        $bolen = $tur === 'olum' ? $x['pesin_bolen_olum'] : $x['pesin_bolen'];
        $nispiHam = $tur === 'maktu' || $asama === 'kanun_yolu' ? 0.0 : $r($x['deger'] * $x['nispi_binde'] / 1000);
        $nispiHarc = $asama === 'kanun_yolu' ? 0.0 : ($tur === 'maktu' ? $x['maktu_karar'] : max($nispiHam, $x['nispi_alt']));
        $altUyg = $asama !== 'kanun_yolu' && $tur !== 'maktu' && $nispiHam < $x['nispi_alt'] ? 1.0 : 0.0;
        $pesin = $asama === 'kanun_yolu' ? 0.0 : ($tur === 'maktu' ? $x['maktu_karar'] : $r($nispiHarc / $bolen));
        $suret = $acilis ? $r($x['vekalet'] * $x['vekalet_suret_harci']) : 0.0;
        $pulu = $acilis ? $r($x['vekalet'] * $x['vekalet_pulu']) : 0.0;
        $avans = $acilis ? $r($x['avans_tebligat_kat'] * $x['taraf'] * $x['tebligat'] + $x['avans_sabit']) : 0.0;
        $acilisHarc = $acilis ? $r($basvurma + $pesin + $suret) : 0.0;
        $acilisToplam = $acilis ? $r($acilisHarc + $avans + $pulu) : 0.0;
        $islah = $asama === 'islah' ? $r($r(($x['yeni_deger'] - $x['deger']) * $x['nispi_binde'] / 1000) / $bolen) : 0.0;
        $karar = $odenen = $bakiye = 0.0;
        if ($asama === 'karar') {
            $son = $x['sonuc'];
            $hukmedilen = $son === 'kismen' ? $x['kabul'] : $x['deger'];
            $kararNispi = $tur === 'maktu' ? 0.0 : $r($hukmedilen * $x['nispi_binde'] / 1000);
            $karar = match (true) {
                $tur === 'maktu' || $son === 'ret' => $x['maktu_karar'],
                $son === 'feragat_ilk' => $r($nispiHarc * $x['feragat_ilk_pay'] / $x['feragat_payda']),
                $son === 'feragat_sonra' => $r($nispiHarc * $x['feragat_sonra_pay'] / $x['feragat_payda']),
                default => max($kararNispi, $x['nispi_alt']),
            };
            $odenen = $x['odenen'] < 0 ? $pesin : $x['odenen'];
            $bakiye = $r($karar - $odenen);
        }
        $yolBasvuru = $yolKarar = $yolToplam = 0.0;
        if ($asama === 'kanun_yolu') {
            $yolBasvuru = $x['yol'] === 'istinaf' ? $x['istinaf_basvuru'] : $x['temyiz_basvuru'];
            $yolKarar = $x['maktu_karar'];
            $yolToplam = $r($yolBasvuru + $yolKarar);
        }
        return [
            'basvurma' => $basvurma, 'nispi_harc' => $nispiHarc, 'nispi_alt_uygulandi' => $altUyg, 'pesin' => $pesin, 'vekalet_suret' => $suret,
            'vekalet_pulu_toplam' => $pulu, 'gider_avansi' => $avans, 'acilis_harc' => $acilisHarc, 'acilis_toplam' => $acilisToplam,
            'islah_harci' => $islah, 'karar_harci' => $karar, 'odenen_pesin' => $odenen, 'bakiye' => $bakiye,
            'yol_basvuru' => $yolBasvuru, 'yol_karar' => $yolKarar, 'yol_toplam' => $yolToplam,
        ];
    }

    /**
     * Form (JS kapalı POST / paylaşılan GET) → girdiler ve sonuç.
     * @return array{in: array<string,string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, array $p): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $sec = static fn (string $k, array $l, string $d): string => isset($l[$s($k)]) ? $s($k) : ($s($k) === '' ? $d : $s($k));
        $in = [
            'asama' => $sec('asama', self::ASAMALAR, 'acilis'), 'mahkeme' => $sec('mahkeme', self::MAHKEMELER, 'asliye'),
            'tur' => $sec('tur', self::TURLER, 'nispi'), 'sonuc' => $sec('sonuc', self::SONUCLAR, 'tam'), 'yol' => $sec('yol', self::YOLLAR, 'istinaf'),
        ];
        foreach (['deger', 'yeni_deger', 'taraf', 'vekalet', 'tebligat', 'kabul', 'odenen'] as $k) {
            $in[$k] = $s($k);
        }
        $dolu = $in['deger'] !== '' || $s('asama') !== '';
        if (!$dolu) {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        $varsayilan = ['taraf' => 2.0, 'vekalet' => 0.0, 'tebligat' => $p['tebligat']];
        // Seçim alanları ham değerle: boş / eksik seçim JS ile aynı hatayı verir (varsayılan yalnız formun ilk görünümü için)
        $g = ['asama' => $s('asama'), 'mahkeme' => $s('mahkeme'), 'tur' => $s('tur'), 'sonuc' => $s('sonuc'), 'yol' => $s('yol')];
        foreach (['deger', 'yeni_deger', 'taraf', 'vekalet', 'tebligat', 'kabul', 'odenen'] as $k) {
            $g[$k] = $in[$k] === '' ? ($varsayilan[$k] ?? null) : Num::parse($in[$k]);
        }
        try {
            return ['in' => $in, 'sonuc' => self::hesapla($g, $p), 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [self::ALANLAR[$e->getCode()] ?? 'deger'], 'dolu' => true];
        }
    }
}
