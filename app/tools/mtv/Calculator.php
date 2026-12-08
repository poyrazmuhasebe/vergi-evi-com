<?php
declare(strict_types=1);

namespace App\Tools\Mtv;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Motorlu taşıtlar vergisi (197 s.K.): (I), (I/A) ve (II) sayılı tarifeler, elektrikli taşıt oranı, Ocak/Temmuz taksitleri.
 * Görünüm betiği (views/index.php) aynı hesabı birebir yapar.
 */
final class Calculator
{
    public const TURLER = [
        'otomobil' => 'Otomobil, arazi taşıtı, kaptıkaçtı',
        'motosiklet' => 'Motosiklet',
        'panelvan' => 'Panelvan, motorlu karavan',
        'minibus' => 'Minibüs',
        'otobus' => 'Otobüs ve benzerleri',
        'kamyonet' => 'Kamyonet, kamyon, çekici',
    ];
    public const KEYS = ['mtv_tarife_1_2018_sonrasi', 'mtv_tarife_1_2018_oncesi', 'mtv_tarife_motosiklet', 'mtv_tarife_2', 'mtv_deger_sinirlari', 'mtv_elektrikli_orani'];

    /** Kasko değeri kuralındaki pay (kesir): 197 s.K. geçici md. 8, %5. Yıllık Parametreler → mtv_kasko_payi_orani (formülle aynı). */
    public static function kaskoPayi(): float
    {
        return Tax::sayiParam('mtv_kasko_payi_orani', 5.0) / 100;
    }
    private const YAS_I = ['1–3 yaş', '4–6 yaş', '7–11 yaş', '12–15 yaş', '16 ve üzeri yaş'];
    private const YAS_II = ['1–6 yaş', '7–15 yaş', '16 ve üzeri yaş'];

    /** @var array<string,string>|null */
    private static ?array $defaults = null;

    /**
     * Seçili dönemin tarife parametreleri (Tax::get; ayar yoksa meta.php varsayılanı).
     * @return array{t1: array, t1a: array, moto: array, t2: array, sinir: array, eOran: float}
     */
    public static function params(): array
    {
        if (self::$defaults === null) {
            $meta = require __DIR__ . '/meta.php';
            self::$defaults = array_column($meta['settings'], 1, 0);
        }
        $get = static function (string $k): mixed {
            $v = json_decode(Tax::get($k, self::$defaults[$k]), true);
            return is_array($v) ? $v : json_decode(self::$defaults[$k], true);
        };
        $oran = (float) str_replace(',', '.', Tax::get('mtv_elektrikli_orani', self::$defaults['mtv_elektrikli_orani']));
        return [
            't1' => $get('mtv_tarife_1_2018_sonrasi'), 't1a' => $get('mtv_tarife_1_2018_oncesi'), 'moto' => $get('mtv_tarife_motosiklet'),
            't2' => $get('mtv_tarife_2'), 'sinir' => $get('mtv_deger_sinirlari'), 'eOran' => $oran,
        ];
    }

    /** Ham form girdileri (string) → doğrulanmış hesap. */
    public static function formdan(array $q, array $p, int $yil): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $num = static function (string $k, string $mesaj, float $min, float $max) use ($s): ?float {
            if ($s($k) === '') {
                return null;
            }
            $n = Num::parse($s($k));
            if (!Num::valid($n, $min, $max)) {
                throw new InvalidArgumentException($mesaj);
            }
            return $n;
        };
        $tur = $s('tur');
        if (!isset(self::TURLER[$tur])) {
            throw new InvalidArgumentException('Taşıt türünü listeden seçin.');
        }
        $model = $s('model');
        if (!preg_match('/^\d{4}$/', $model)) {
            throw new InvalidArgumentException('Model yılını dört haneli girin (ör. 2022).');
        }
        $tescil = null;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s('tescil'), $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $tescil = new DateTimeImmutable($s('tescil'));
        } elseif ($s('tescil') !== '') {
            throw new InvalidArgumentException('İlk tescil tarihi geçerli bir tarih olmalıdır.');
        }
        return self::hesapla([
            'tur' => $tur,
            'elektrik' => $s('motor') === 'elektrik',
            'cc' => $num('cc', 'Motor silindir hacmini cm³ olarak girin (ör. 1.598).', 1, 100000),
            'kw' => $num('kw', 'Elektrik motoru gücünü kW olarak girin (ör. 150).', 0.1, 10000),
            'model' => (int) $model,
            'tescil' => $tescil,
            'deger' => $num('deger', 'Taşıt değerini rakamla girin (ör. 850.000).', 0.01, 1e12),
            'kasko' => $num('kasko', 'Kasko değerini rakamla girin ya da boş bırakın.', 0.01, 1e12),
            'koltuk' => $num('koltuk', 'Oturma yeri sayısını girin (ör. 30).', 1, 1000),
            'kg' => $num('kg', 'Azami toplam ağırlığı kg olarak girin (ör. 3.500).', 1, 1000000),
        ], $p, $yil);
    }

    /**
     * @param array{tur:string, elektrik:bool, cc:?float, kw:?float, model:int, tescil:?DateTimeImmutable, deger:?float,
     *              kasko:?float, koltuk:?float, kg:?float} $in
     */
    public static function hesapla(array $in, array $p, int $yil): array
    {
        $in += ['elektrik' => false, 'cc' => null, 'kw' => null, 'tescil' => null, 'deger' => null, 'kasko' => null, 'koltuk' => null, 'kg' => null];
        $tur = $in['tur'];
        if (!isset(self::TURLER[$tur])) {
            throw new InvalidArgumentException('Taşıt türünü listeden seçin.');
        }
        $e = (bool) $in['elektrik'];
        $model = (int) $in['model'];
        if ($model < 1900 || $model > $yil + 1) {
            throw new InvalidArgumentException('Model yılı 1900 ile ' . ($yil + 1) . ' arasında olmalıdır.');
        }
        $tescil = $in['tescil'];
        if (!$tescil instanceof DateTimeImmutable) {
            throw new InvalidArgumentException('İlk tescil tarihini girin.');
        }
        $tYil = (int) $tescil->format('Y');
        if ($tYil > $yil) {
            throw new InvalidArgumentException('İlk tescil tarihi seçilen vergi yılından (' . $yil . ') sonra olamaz.');
        }
        $yas = max(1, $yil - $model + 1);
        $olcu = static function (string $k, string $mesaj) use ($in): float {
            if ($in[$k] === null) {
                throw new InvalidArgumentException($mesaj);
            }
            return (float) $in[$k];
        };
        $guc = static fn () => $e
            ? $olcu('kw', 'Elektrik motoru gücünü kW olarak girin (ör. 150).')
            : $olcu('cc', 'Motor silindir hacmini cm³ olarak girin (ör. 1.598).');
        $birim = $e ? 'kW' : 'cm³';
        $notlar = [];
        $satir = null;
        $kasko = false;
        $kapsamDisi = null;
        $tutar = 0.0;
        $kaskoOnceki = null;

        if ($tur === 'otomobil' || $tur === 'motosiklet') {
            $col = $yas <= 3 ? 0 : ($yas <= 6 ? 1 : ($yas <= 11 ? 2 : ($yas <= 15 ? 3 : 4)));
            $yasGrubu = self::YAS_I[$col];
            $g = $guc();
            if ($tur === 'motosiklet') {
                $tarife = '(I) sayılı tarife — motosikletler';
                $gr = $p['moto']['gruplar'];
                $alt = (float) ($e ? $gr[0]['kw_alt'] : $gr[0]['cc_alt']);
                $i = self::grup($gr, $g, $e ? 'kw' : 'cc');
                $grupAd = self::aralik($gr, $i, $e ? 'kw' : 'cc', $birim, $alt);
                if ($e ? $g <= $alt : $g < $alt) {
                    $kapsamDisi = $e
                        ? 'Motor gücü ' . self::n($alt) . ' kW\'ı geçmeyen elektrikli motosikletler tarifede yer almaz; MTV hesaplanmaz.'
                        : self::n($alt) . ' cm³ altındaki motosikletler tarifede yer almaz; MTV hesaplanmaz.';
                    $grupAd = $e ? self::n($alt) . ' kW\'a kadar' : self::n($alt) . ' cm³ altı';
                } else {
                    $tutar = (float) $gr[$i]['tutar'][$col];
                    $satir = $i + 1;
                }
            } elseif ($tYil < 2018) {
                $tarife = '(I/A) sayılı tarife — 31.12.2017 ve öncesi tescilli otomobiller';
                $gr = $p['t1a']['gruplar'];
                $i = self::grup($gr, $g, $e ? 'kw' : 'cc');
                $grupAd = self::aralik($gr, $i, $e ? 'kw' : 'cc', $birim);
                $tutar = (float) $gr[$i]['tutar'][$col];
                $satir = $i + 1;
                // Kasko kuralı (197 s.K. geçici md. 8): adayı kod belirler, karşılaştırma formülde (yedek: aşağıda)
                if (!$e && $in['kasko'] !== null && $i > 0) {
                    $kaskoOnceki = (float) $gr[$i - 1]['tutar'][$col];
                }
            } else {
                $tarife = '(I) sayılı tarife — 1.1.2018 ve sonrası tescilli otomobiller';
                $gr = $p['t1']['gruplar'];
                $i = self::grup($gr, $g, $e ? 'kw' : 'cc');
                $sinirlar = $p['sinir'][(string) $tYil][$i] ?? null;
                if (!is_array($sinirlar) || count($sinirlar) !== count($gr[$i]['satirlar']) - 1) {
                    throw new InvalidArgumentException($tYil . ' yılında tescil edilen otomobillerin taşıt değeri dilim sınırları henüz sitede yok; bu taşıtın vergisi hesaplanamıyor.');
                }
                $deger = $olcu('deger', 'Taşıt değerini girin (KDV hariç ilk iktisap bedeli); 2018 ve sonrası tescilli otomobillerde zorunludur.');
                $d = 0;
                foreach ($sinirlar as $lim) {
                    if ($deger > (float) $lim) {
                        $d++;
                    }
                }
                $tutar = (float) $gr[$i]['satirlar'][$d][$col];
                $satir = $d + 1;
                for ($k = 0; $k < $i; $k++) {
                    $satir += count($gr[$k]['satirlar']);
                }
                $grupAd = self::aralik($gr, $i, $e ? 'kw' : 'cc', $birim) . ', taşıt değeri ' . self::dilim($sinirlar, $d) . ' (' . $tYil . ' sınırları)';
            }
        } else {
            $col = $yas <= 6 ? 0 : ($yas <= 15 ? 1 : 2);
            $yasGrubu = self::YAS_II[$col];
            $tarife = '(II) sayılı tarife — ' . self::TURLER[$tur];
            $t2 = $p['t2'];
            if ($tur === 'minibus') {
                $tutar = (float) $t2['minibus'][$col];
                $grupAd = 'Minibüs';
            } elseif ($tur === 'panelvan') {
                $g = $guc();
                $i = self::grup($t2['panelvan'], $g, $e ? 'kw' : 'cc');
                $tutar = (float) $t2['panelvan'][$i]['tutar'][$col];
                $grupAd = self::aralik($t2['panelvan'], $i, $e ? 'kw' : 'cc', $birim);
                $satir = $i + 1;
            } elseif ($tur === 'otobus') {
                $k = $olcu('koltuk', 'Oturma yeri sayısını girin (ör. 30).');
                $i = self::grup($t2['otobus'], $k, 'koltuk');
                $tutar = (float) $t2['otobus'][$i]['tutar'][$col];
                $grupAd = self::aralik($t2['otobus'], $i, 'koltuk', 'kişi');
                $satir = $i + 1;
            } else {
                $kg = $olcu('kg', 'Azami toplam ağırlığı kg olarak girin (ör. 3.500).');
                $i = self::grup($t2['kamyonet'], $kg, 'kg');
                $tutar = (float) $t2['kamyonet'][$i]['tutar'][$col];
                $grupAd = self::aralik($t2['kamyonet'], $i, 'kg', 'kg');
                $satir = $i + 1;
            }
        }

        // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/mtv/formul.json): kasko kuralı, elektrikli oranı, taksitler; yoksa koddaki hesap.
        $f = Arac::sayilar('mtv', self::formulGirdisi($tutar, $kaskoOnceki, $in['kasko'], $e, (float) $p['eOran'], $tescil, $yil, $kapsamDisi !== null),
            ['tarifeTutari', 'kaskoUygulandi', 'oran', 'yillik', 'ocak', 'temmuz', 'buYil']);
        if ($f !== null) {
            $kasko = $f['kaskoUygulandi'] === 1.0;
            $tutar = $f['tarifeTutari'];
        } else {
            $kasko = $kaskoOnceki !== null && $tutar > $in['kasko'] * self::kaskoPayi();
            $tutar = $kasko ? $kaskoOnceki : $tutar;
        }
        if ($kasko) {
            $satir = $satir - 1;
            $notlar[] = 'Tarife tutarı kasko değerinin %' . ekli(Num::format(self::kaskoPayi() * 100), 'sini') . ' aştığı için bir önceki satırın (' . $satir . '. satır) tutarı uygulandı (197 s.K. geçici md. 8).';
        }
        $oran = $f !== null ? $f['oran'] : ($e ? (float) $p['eOran'] : 100.0);
        $yillik = $f !== null ? $f['yillik'] : Num::round2($tutar * $oran / 100);
        $ocak = $f !== null ? $f['ocak'] : Num::round2($yillik / 2);
        $temmuz = $f !== null ? $f['temmuz'] : Num::round2($yillik - $ocak);
        $vadeOcak = '31.01.' . $yil;
        $vadeTemmuz = '31.07.' . $yil;
        if ($e && $kapsamDisi === null) {
            $notlar[] = 'Sadece elektrik motorlu taşıt: tarife tutarının %' . ekli(self::n($oran), 'si') . ' uygulandı.';
        }
        if ($tYil === $yil && $kapsamDisi === null) {
            $ay = (int) $tescil->format('n');
            if ($ay >= 7) {
                $ocak = 0.0;                                        // formülde de (ilk_taksit); aynı değer
                $vadeOcak = '—';
                if ($ay > 7) {
                    $vadeTemmuz = 'Tescilden itibaren 1 ay içinde';
                }
                $notlar[] = 'Taşıt yılın ikinci yarısında ilk kez tescil edildiği için bu yıl yalnızca ikinci yarıya ait vergi (Temmuz taksiti) tahakkuk eder.';
            } elseif ($ay > 1) {
                $vadeOcak = 'Tescilden itibaren 1 ay içinde';
                $notlar[] = 'Taşıt yılın ilk yarısında ilk kez tescil edildiği için yıllık verginin tamamı tahakkuk eder; süresi geçen Ocak taksiti tescilden itibaren bir ay içinde ödenir.';
            }
        }
        return [
            'tarife' => $tarife, 'grup' => $grupAd, 'satir' => $satir, 'yas' => $yas, 'yasGrubu' => $yasGrubu,
            'tarifeTutari' => $tutar, 'oran' => $oran, 'yillik' => $yillik, 'ocak' => $ocak, 'temmuz' => $temmuz,
            'buYil' => $f !== null ? $f['buYil'] : Num::round2($ocak + $temmuz), 'vadeOcak' => $vadeOcak, 'vadeTemmuz' => $vadeTemmuz,
            'kasko' => $kasko, 'kapsamDisi' => $kapsamDisi, 'notlar' => $notlar,
        ];
    }

    /** Formül girdileri (app/tools/mtv/formul.json): seçilen tarife tutarı, kasko adayı, elektrikli oranı, tescil ve vergi yılı. */
    public static function formulGirdisi(float $tutar, ?float $kaskoOnceki, mixed $kasko, bool $e, float $eOran, DateTimeImmutable $tescil, int $yil, bool $kapsamDisi): array
    {
        return [
            'tarife_tutari' => $tutar, 'kasko_var' => $kaskoOnceki !== null ? 1.0 : 0.0, 'kasko' => (float) ($kasko ?? 0.0),
            'onceki_satir_tutari' => $kaskoOnceki ?? 0.0, 'elektrik' => $e ? 1.0 : 0.0, 'elektrik_orani' => $eOran,
            'tescil' => $tescil->format('Y-m-d'), 'vergi_yili' => (float) $yil, 'kapsam_disi' => $kapsamDisi ? 1.0 : 0.0,
        ];
    }

    /** Değerin düştüğü grup: üst sınırı (dahil) değeri karşılayan ilk grup; son grubun sınırı null. */
    private static function grup(array $gr, float $v, string $k): int
    {
        foreach ($gr as $i => $r) {
            if ($r[$k] === null || $v <= (float) $r[$k]) {
                return $i;
            }
        }
        return count($gr) - 1;
    }

    private static function aralik(array $gr, int $i, string $k, string $birim, ?float $ilkAlt = null): string
    {
        // Tam sayı ölçülerde (cm³, kg, kişi) alt sınır tarifedeki gibi bir fazlasıyla yazılır (1.301–1.600 cm³); kW'ta "geçen".
        $ust = $gr[$i][$k];
        if ($i === 0) {
            return $ilkAlt !== null ? self::n($ilkAlt) . '–' . self::n((float) $ust) . ' ' . $birim : self::n((float) $ust) . ' ' . $birim . ' ve altı';
        }
        $alt = (float) $gr[$i - 1][$k];
        if ($ust === null) {
            return self::n($alt) . ' ' . $birim . ' üzeri';
        }
        return self::n($k === 'kw' ? $alt : $alt + 1) . '–' . self::n((float) $ust) . ' ' . $birim;
    }

    private static function dilim(array $sinirlar, int $d): string
    {
        if ($d === 0) {
            return self::n((float) $sinirlar[0]) . ' TL\'yi aşmayan';
        }
        if ($d === count($sinirlar)) {
            return self::n((float) $sinirlar[$d - 1]) . ' TL\'yi aşan';
        }
        return self::n((float) $sinirlar[$d - 1]) . ' TL\'yi aşıp ' . self::n((float) $sinirlar[$d]) . ' TL\'yi aşmayan';
    }

    private static function n(float $v): string
    {
        return Num::tl($v, floor($v) == $v ? 0 : 2);
    }
}
