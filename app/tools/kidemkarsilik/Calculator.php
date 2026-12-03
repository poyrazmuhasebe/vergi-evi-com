<?php
declare(strict_types=1);

namespace App\Tools\Kidemkarsilik;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Formul\Us;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Ihbar\Calculator as Ihbar;
use App\Tools\Kidem\Calculator as Kidem;

/**
 * Kıdem tazminatı karşılığı (dönem sonu). Kıdem tazminatı aracıyla aynı esas (1475 md. 14):
 * - Hizmet süresi giriş günü ve değerleme günü dahil yıl/ay/gün (Ihbar\Calculator::sure).
 * - Esas ücret = min(brüt + düzenli ek ödemeler, değerleme günündeki kıdem tavanı — Tax::severanceCeiling).
 * - Kanuni karşılık = esas ücret × (yıl + ay / 12 + gün / 365); bir yılı doldurmayanlar seçilmedikçe dahil edilmez.
 * - İsteğe bağlı basit TMS 19 tahmini (aktüeryal değerleme değildir):
 *   tahmin = kanuni × ((1 + ücret artışı) ÷ (1 + iskonto))^kalan süre × tazminat alarak ayrılma olasılığı.
 * - Kayıt farkı = toplam (TMS seçiliyse tahmin, değilse kanuni) − önceki karşılık bakiyesi.
 * Satır tutarları kuruşa yuvarlanır; toplamlar yuvarlanmış satırların toplamıdır. Aynı hesap assets/js/tools/kidemkarsilik.js'te.
 *
 * Formül sistemi: hesapla() önce yayındaki formülle (Yönetim → Hesaplama formülleri; ilk hâli app/tools/kidemkarsilik/formul.json)
 * çalışır; değerleme günündeki tavan ve tavan kaydı burada bulunup girdi olarak verilir. Çalışan satırlarının denetimi (satır numaralı
 * mesajlar) burada kalır: bir satır geçersizse formül çağrılmaz, aşağıdaki kod aynı sırayla aynı hatayı verir. Yayında sürüm yoksa ya da
 * formül hata verirse aşağıdaki kod (yedek) çalışır. TMS çarpanının üssü formül diliyle aynı algoritmayla (Us::us; PHP = JS bit düzeyinde).
 */
final class Calculator
{
    public const AZAMI = 50;
    public const GIDER = '654 Karşılık Giderleri';
    public const KARSILIK = '472 Kıdem Tazminatı Karşılığı';
    public const IPTAL = '644 Konusu Kalmayan Karşılıklar';
    public const TAVAN_YOK = 'Bu tarih için kıdem tavanı kayıtlı değil; tavanı elle girin.';

    /** Değerleme günü için tavan kaydı var mı? (Kıdem aracıyla ortak kural: Kidem\Calculator::ilkTavanKaydi.) */
    public static function tavanKayitli(\DateTimeInterface $tarih): bool
    {
        return $tarih->format('Y-m-d') >= Kidem::ilkTavanKaydi();
    }

    /**
     * @param array<int, array{giris: ?\DateTimeImmutable, brut: float, ek: float, satir?: int}> $calisanlar
     * @param array{iskonto: float, artis: float, sure: float, olasilik: float}|null $tms
     * @return array<string, mixed>
     * @throws \InvalidArgumentException
     */
    public static function hesapla(array $calisanlar, \DateTimeImmutable $degerleme, ?float $tavanElle = null, ?array $tms = null, bool $yildanAz = false, float $mevcut = 0.0): array
    {
        $f = self::formul($calisanlar, $degerleme, $tavanElle, $tms, $yildanAz, $mevcut);
        if ($f !== null) {
            return $f;
        }
        if ($tavanElle !== null && (is_nan($tavanElle) || !($tavanElle > 0) || $tavanElle > 1e9)) {
            throw new \InvalidArgumentException('Kıdem tavanı 0\'dan büyük olmalıdır.');
        }
        if (is_nan($mevcut) || $mevcut < 0 || $mevcut > 1e13) {
            throw new \InvalidArgumentException('Önceki karşılık bakiyesi 0 veya pozitif olmalıdır.');
        }
        if ($calisanlar === []) {
            throw new \InvalidArgumentException('En az bir çalışanın giriş tarihini ve brüt ücretini girin.');
        }
        if (count($calisanlar) > self::AZAMI) {
            throw new \InvalidArgumentException('En fazla ' . self::AZAMI . ' çalışan girilebilir.');
        }
        $carpanTms = null;
        if ($tms !== null) {
            foreach ([['iskonto', 100], ['artis', 100], ['sure', 50], ['olasilik', 100]] as [$k, $max]) {
                if (is_nan($tms[$k]) || $tms[$k] < 0 || $tms[$k] > $max) {
                    throw new \InvalidArgumentException('TMS 19 tahmini için iskonto ve ücret artış oranını (%0–100), kalan süreyi (0–50 yıl) ve ayrılma olasılığını (%0–100) girin.');
                }
            }
            $carpanTms = Us::us((1 + $tms['artis'] / 100) / (1 + $tms['iskonto'] / 100), (float) $tms['sure']) * $tms['olasilik'] / 100;
        }
        $degerleme = $degerleme->setTime(0, 0);
        if ($tavanElle === null && !self::tavanKayitli($degerleme)) {
            throw new \InvalidArgumentException(self::TAVAN_YOK);
        }
        $tavan = $tavanElle ?? Tax::severanceCeiling($degerleme);
        $rows = [];
        $t = ['kanuni' => 0.0, 'tms' => 0.0, 'dahil' => 0];
        foreach ($calisanlar as $i => $c) {
            $no = $c['satir'] ?? $i + 1;
            $h = self::satirHatasi($c, $no, $degerleme);
            if ($h !== null) {
                throw new \InvalidArgumentException($h);
            }
            $sure = Ihbar::sure($c['giris'], $degerleme);
            $kidemli = $sure['aylar'] >= 12;
            $dahil = $kidemli || $yildanAz;
            $giy = $c['brut'] + $c['ek'];
            $esas = min($giy, $tavan);
            $carpan = $sure['yil'] + $sure['ay'] / 12 + $sure['gun'] / 365;
            $kanuni = $dahil ? Num::round2($esas * $carpan) : 0.0;
            $tahmin = $carpanTms !== null ? Num::round2($kanuni * $carpanTms) : null;
            $rows[] = [
                'no' => $no, 'giris' => $c['giris']->format('d.m.Y'), 'sure' => $sure, 'kidemli' => $kidemli, 'dahil' => $dahil,
                'giydirilmis' => Num::round2($giy), 'esas' => Num::round2($esas), 'tavanli' => $giy > $tavan, 'carpan' => $carpan,
                'kanuni' => $kanuni, 'tms' => $tahmin,
            ];
            $t['kanuni'] += $kanuni;
            $t['tms'] += $tahmin ?? 0.0;
            $t['dahil'] += $dahil ? 1 : 0;
        }
        $kanuniToplam = Num::round2($t['kanuni']);
        $tmsToplam = $carpanTms !== null ? Num::round2($t['tms']) : null;
        $esasToplam = $tmsToplam ?? $kanuniToplam;
        $fark = Num::round2($esasToplam - $mevcut);
        $kayit = $fark > 0 ? [self::GIDER, self::KARSILIK, $fark] : ($fark < 0 ? [self::KARSILIK, self::IPTAL, -$fark] : null);
        return [
            'rows' => $rows,
            'tavan' => $tavan,
            'kanuni' => $kanuniToplam,
            'tms' => $tmsToplam,
            'carpanTms' => $carpanTms,
            'esasToplam' => $esasToplam,
            'mevcut' => $mevcut,
            'fark' => $fark,
            'kkeg' => max(0.0, $fark),
            'kayit' => $kayit,
            'dahil' => $t['dahil'],
            'haric' => count($rows) - $t['dahil'],
        ];
    }

    /** Çalışan satırı denetimi (sırayla ilk hata; satır numaralı mesaj), geçerliyse null. $degerleme saat 00:00. */
    private static function satirHatasi(array $c, int|string $no, \DateTimeImmutable $degerleme): ?string
    {
        if ($c['giris'] === null) {
            return $no . '. çalışanın giriş tarihini seçin.';
        }
        if (is_nan($c['brut']) || !($c['brut'] > 0) || $c['brut'] > 1e9) {
            return $no . '. çalışanın aylık brüt ücretini girin (0\'dan büyük).';
        }
        if (is_nan($c['ek']) || $c['ek'] < 0 || $c['ek'] > 1e9) {
            return $no . '. çalışanın düzenli ek ödemeleri 0 veya pozitif olmalıdır.';
        }
        if ($c['giris']->setTime(0, 0) > $degerleme) {
            return $no . '. çalışanın giriş tarihi değerleme gününden sonra olamaz.';
        }
        return null;
    }

    /**
     * Yayındaki formülle hesap; formül yoksa/bozuksa ya da bir çalışan satırı geçersizse null (yedek hesap aynı hatayı verir).
     * Doğrulama hatası DogrulamaHatasi (InvalidArgumentException) fırlar.
     */
    private static function formul(array $calisanlar, \DateTimeImmutable $degerleme, ?float $tavanElle, ?array $tms, bool $yildanAz, float $mevcut): ?array
    {
        $deg = $degerleme->setTime(0, 0);
        $liste = [];
        foreach ($calisanlar as $i => $c) {
            if (self::satirHatasi($c, $c['satir'] ?? $i + 1, $deg) !== null) {
                return null;
            }
            $liste[] = ['giris' => $c['giris']->format('Y-m-d'), 'brut' => $c['brut'], 'ek' => $c['ek']];
        }
        $kayitli = self::tavanKayitli($deg);
        $c = Arac::calistir('kidemkarsilik', ['calisanlar' => $liste, 'degerleme' => $deg->format('Y-m-d'),
            'tavan_elle_var' => $tavanElle === null ? 0.0 : 1.0, 'tavan_elle' => $tavanElle ?? 0.0, 'tavan_kayitli' => $kayitli ? 1.0 : 0.0,
            'degerleme_tavani' => $tavanElle === null && $kayitli ? Tax::severanceCeiling($deg) : 0.0, 'mevcut' => $mevcut, 'yildan_az' => $yildanAz ? 1.0 : 0.0,
            'tms_var' => $tms === null ? 0.0 : 1.0, 'iskonto' => (float) ($tms['iskonto'] ?? 0.0), 'artis' => (float) ($tms['artis'] ?? 0.0),
            'sure' => (float) ($tms['sure'] ?? 0.0), 'olasilik' => (float) ($tms['olasilik'] ?? 0.0)]);
        if ($c === null) {
            return null;
        }
        $pl = $c['rows'] ?? null;
        $ok = $pl instanceof Plan && count($pl->satirlar) === count($liste);
        foreach (['tavan', 'kanuni', 'tms', 'carpanTms', 'esasToplam', 'fark', 'kkeg', 'dahil'] as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $rows = [];
        $j = 0;
        foreach ($ok ? $calisanlar : [] as $i => $x) {
            $r = $pl->satirlar[$j++];
            foreach (['yil', 'ay', 'gun', 'hizmet_ay', 'gun_toplam', 'giydirilmis', 'esas', 'carpan', 'kanuni', 'tahmin'] as $k) {
                $ok = $ok && is_float($r[$k] ?? null);
            }
            $ok = $ok && is_bool($r['kidemli'] ?? null) && is_bool($r['dahil'] ?? null) && is_bool($r['tavanli'] ?? null);
            if (!$ok) {
                break;
            }
            $rows[] = [
                'no' => $x['satir'] ?? $i + 1, 'giris' => $x['giris']->format('d.m.Y'),
                'sure' => ['yil' => (int) $r['yil'], 'ay' => (int) $r['ay'], 'gun' => (int) $r['gun'], 'aylar' => (int) $r['hizmet_ay'], 'gunToplam' => (int) $r['gun_toplam']],
                'kidemli' => $r['kidemli'], 'dahil' => $r['dahil'], 'giydirilmis' => $r['giydirilmis'], 'esas' => $r['esas'], 'tavanli' => $r['tavanli'],
                // Koddaki tam sayı bölmesi (ay / 12, gün / 365) artık yoksa PHP'de int kalır: çarpan türü aynen korunur
                'carpan' => $r['ay'] === 0.0 && $r['gun'] === 0.0 ? (int) $r['carpan'] : $r['carpan'], 'kanuni' => $r['kanuni'], 'tms' => $tms !== null ? $r['tahmin'] : null,
            ];
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'kidemkarsilik']);
            return null;
        }
        $fark = $c['fark'];
        $dahil = (int) $c['dahil'];
        return [
            'rows' => $rows,
            'tavan' => $c['tavan'],
            'kanuni' => $c['kanuni'],
            'tms' => $tms !== null ? $c['tms'] : null,
            'carpanTms' => $tms !== null ? $c['carpanTms'] : null,
            'esasToplam' => $c['esasToplam'],
            'mevcut' => $mevcut,
            'fark' => $fark,
            'kkeg' => $c['kkeg'],
            'kayit' => $fark > 0 ? [self::GIDER, self::KARSILIK, $fark] : ($fark < 0 ? [self::KARSILIK, self::IPTAL, -$fark] : null),
            'dahil' => $dahil,
            'haric' => count($rows) - $dahil,
        ];
    }

    public static function sureMetni(array $s): string
    {
        return $s['yil'] . ' yıl ' . $s['ay'] . ' ay ' . $s['gun'] . ' gün';
    }

    /**
     * Form girdilerini çözer ve hesaplar (tool.php; betikle aynı sıra ve metinler).
     * @param array<string, mixed> $q degerleme, tavan, mevcut, yildan_az, tms, iskonto, artis, sure, olasilik, giris[], brut[], ek[]
     * @return array{in: array, sonuc: ?array, hata: ?string}
     */
    public static function sorgu(array $q, string $varsayilanTarih): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : $d;
        $arr = static fn (string $k): array => is_array($q[$k] ?? null) ? array_values($q[$k]) : [];
        $cols = ['giris', 'brut', 'ek'];
        $a = [];
        foreach ($cols as $c) {
            $a[$c] = $arr($c);
        }
        $in = [
            'degerleme' => ($q['degerleme'] ?? null) === null ? $varsayilanTarih : $s('degerleme'),
            'tavan' => $s('tavan'), 'mevcut' => $s('mevcut'),
            'yildan_az' => $s('yildan_az') === '1', 'tms' => $s('tms') === '1',
            'iskonto' => $s('iskonto'), 'artis' => $s('artis'), 'sure' => $s('sure'), 'olasilik' => $s('olasilik'),
            'satirlar' => [],
        ];
        $n = min(self::AZAMI + 1, max(array_map('count', $a)));
        for ($i = 0; $i < $n; $i++) {
            $row = [];
            foreach ($cols as $c) {
                $row[$c] = is_string($a[$c][$i] ?? null) ? mb_substr(trim($a[$c][$i]), 0, 40) : '';
            }
            $in['satirlar'][] = $row;
        }
        $bos = ['in' => $in, 'sonuc' => null, 'hata' => null];
        $dolu = array_filter($in['satirlar'], static fn (array $x): bool => $x['giris'] !== '' || $x['brut'] !== '' || $x['ek'] !== '');
        if ($dolu === []) {
            return ($q['brut'] ?? null) !== null ? ['hata' => 'En az bir çalışanın giriş tarihini ve brüt ücretini girin.'] + $bos : $bos;
        }
        try {
            $deg = self::tarih($in['degerleme']);
            if ($deg === null) {
                throw new \InvalidArgumentException('Değerleme gününü seçin.');
            }
            $num = static function (string $v, string $m): ?float {
                $x = Num::parse($v);
                if ($x !== null && is_nan($x)) {
                    throw new \InvalidArgumentException($m);
                }
                return $x;
            };
            $bicim = 'Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).';
            $tavan = $num($in['tavan'], $bicim);
            $mevcut = $num($in['mevcut'], $bicim);
            $tms = null;
            if ($in['tms']) {
                $tms = [];
                foreach (['iskonto', 'artis', 'sure', 'olasilik'] as $k) {
                    $tms[$k] = $num($in[$k], $bicim) ?? NAN;
                }
            }
            $liste = [];
            foreach ($dolu as $i => $x) {
                $liste[] = ['giris' => self::tarih($x['giris']), 'brut' => $num($x['brut'], ($i + 1) . '. çalışanın tutarlarını yalnızca rakam ve ondalık için virgülle girin.') ?? NAN,
                    'ek' => $num($x['ek'], ($i + 1) . '. çalışanın tutarlarını yalnızca rakam ve ondalık için virgülle girin.') ?? 0.0, 'satir' => $i + 1];
            }
            return ['in' => $in, 'sonuc' => self::hesapla($liste, $deg, $tavan, $tms, $in['yildan_az'], $mevcut ?? 0.0), 'hata' => null];
        } catch (\InvalidArgumentException $e) {
            return ['hata' => $e->getMessage()] + $bos;
        }
    }

    public static function tarih(string $s): ?\DateTimeImmutable
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && checkdate((int) substr($s, 5, 2), (int) substr($s, 8, 2), (int) substr($s, 0, 4))
            ? new \DateTimeImmutable($s, new \DateTimeZone('Europe/Istanbul')) : null;
    }
}
