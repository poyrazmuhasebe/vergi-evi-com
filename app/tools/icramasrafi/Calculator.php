<?php
declare(strict_types=1);

namespace App\Tools\Icramasrafi;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Tools\Davaharci\Calculator as Davaharci;
use App\Tools\Vekalet\Calculator as Vekalet;

/**
 * İcra takibi masrafı: 492 s. Harçlar Kanunu (1) sayılı tarife (B) icra ve iflas harçları (tutarlar HK Genel Tebliği Seri 98).
 *
 * - Açılış: başvurma harcı (maktu) + peşin harç (yalnız ilamsız takipte takip tutarının binde 5'i — HK md. 29) + vekâletname suret
 *   harcı ve baro vekâlet pulu (vekâletname başına) + tebligat (borçlu × ödeme emri tebligat ücreti, kullanıcı girdisi) + gider avansı
 *   (ulusal resmî tarife yok — kullanıcı girdisi). 7155 s. K. Merkezî Takip Sistemi: alacağın %2'si, başvurma harcından az olamaz
 *   (B-I-5, HK md. 29/A); başvurma ve peşin harç ayrıca alınmaz.
 * - Tahsil harcı (B-I-3): hacizden önce %4,55, haciz sonrası satıştan önce %9,10, satışla %11,38, maaş haczi %4,55; peşin harç
 *   (MTS'de MTS harcının başvurma harcını aşan kısmı) mahsup edilir. MTS'de haciz öncesi sonuçlanan takipte tahsil harcı alınmaz.
 * - Cezaevi harcı (2548 s. K. md. 1): tahsil olunan paranın %2'si, alacaklıdan kesilir.
 * - Vekâlet ücreti: vekalet aracının ortak motoru (App\Tools\Vekalet\Calculator::icraUcreti, AAÜT md. 11) — girdi olarak (kaynak: kod).
 * Vekâletname suret harcı, vekâlet pulu ve varsayılan tebligat ücreti dava harcı aracının davaharci_tarife parametresinden okunur
 * (tek yerde güncellenir).
 *
 * Formül sistemi: yayında sürüm varsa hesap ve doğrulama onunla (app/tools/icramasrafi/formul.json); yoksa aşağıdaki kod (yedek).
 */
final class Calculator
{
    public const ANAHTAR = 'icramasrafi_tarife';
    public const TURLER = ['ilamsiz' => 'İlamsız takip', 'ilamli' => 'İlamlı takip', 'mts' => 'Merkezî Takip Sistemi (7155)'];
    public const ASAMALAR = ['haciz_oncesi' => 'Hacizden önce ödeme', 'haciz_sonrasi' => 'Haciz sonrası, satıştan önce', 'satis' => 'Satış yoluyla tahsil', 'maas' => 'Maaş / ücret haczi'];
    public const VARSAYILAN = ['basvurma' => 732.0, 'pesin_binde' => 5.0, 'tahsil_haciz_oncesi' => 4.55, 'tahsil_haciz_sonrasi' => 9.10, 'tahsil_satis' => 11.38,
        'tahsil_maas' => 4.55, 'mts_yuzde' => 2.0, 'cezaevi_yuzde' => 2.0, 'etebligat' => 20.0];
    public const ALANLAR = [1 => 'takip_turu', 2 => 'tutar', 3 => 'borclu', 4 => 'vekaletname', 5 => 'tebligat', 6 => 'avans', 7 => 'asama', 8 => 'tahsil'];
    public const CIKTILAR = ['basvurma', 'mts_harci', 'pesin', 'vekalet_suret', 'vekalet_pulu_toplam', 'tebligat_toplam', 'avans_tutari', 'acilis_toplam',
        'tahsil_harci', 'mahsup', 'odenecek_tahsil', 'cezaevi', 'vekalet', 'borcluya_yuklenen', 'alacakliya_kalan'];

    /** @return array<string, float> icramasrafi_tarife + davaharci_tarife'den vekalet_suret, vekalet_pulu, tebligat */
    public static function parametreler(callable $get): array
    {
        $t = json_decode((string) $get(self::ANAHTAR, ''), true);
        $out = self::VARSAYILAN;
        if (is_array($t)) {
            foreach (self::VARSAYILAN as $k => $v) {
                if (isset($t[$k]) && is_numeric($t[$k]) && is_finite((float) $t[$k]) && (float) $t[$k] >= 0 && (float) $t[$k] <= 1e9) {
                    $out[$k] = (float) $t[$k];
                }
            }
        }
        $d = Davaharci::parametreler($get);
        return $out + ['vekalet_suret' => $d['vekalet_suret'], 'vekalet_pulu' => $d['vekalet_pulu'], 'tebligat' => $d['tebligat']];
    }

    /** @param array<string, mixed> $g takip_turu, asama (metin); tutar, borclu, vekaletname, tebligat, avans, tahsil (?float) */
    public static function formulGirdisi(array $g, array $p, float $vekaletUcreti): array
    {
        $s = static fn (string $k): string => is_string($g[$k] ?? null) ? $g[$k] : '';
        $n = static fn (string $k): float => Davaharci::sn(isset($g[$k]) && (is_float($g[$k]) || is_int($g[$k])) ? (float) $g[$k] : null);
        return [
            'takip_turu' => $s('takip_turu'), 'asama' => $s('asama'),
            'tutar' => $n('tutar'), 'borclu' => $n('borclu'), 'vekaletname' => $n('vekaletname'), 'tebligat' => $n('tebligat'), 'avans' => $n('avans'), 'tahsil' => $n('tahsil'),
            'vekalet_ucreti' => $vekaletUcreti,
            'basvurma_harci' => $p['basvurma'], 'pesin_binde' => $p['pesin_binde'], 'oran_haciz_oncesi' => $p['tahsil_haciz_oncesi'],
            'oran_haciz_sonrasi' => $p['tahsil_haciz_sonrasi'], 'oran_satis' => $p['tahsil_satis'], 'oran_maas' => $p['tahsil_maas'],
            'mts_yuzde' => $p['mts_yuzde'], 'cezaevi_yuzde' => $p['cezaevi_yuzde'], 'vekalet_suret_harci' => $p['vekalet_suret'], 'vekalet_pulu' => $p['vekalet_pulu'],
        ];
    }

    /**
     * @param float $vekaletUcreti icra vekâlet ücreti (Vekalet::icraUcreti; avukatsız takipte 0)
     * @return array<string, float>
     * @throws \InvalidArgumentException (kod: ALANLAR)
     */
    public static function hesapla(array $g, array $p, float $vekaletUcreti): array
    {
        $x = self::formulGirdisi($g, $p, $vekaletUcreti);
        try {
            $f = Arac::sayilar('icramasrafi', $x, self::CIKTILAR);
        } catch (DogrulamaHatasi $e) {
            $kod = $e->alan !== null ? array_search($e->alan, self::ALANLAR, true) : false;
            throw new \InvalidArgumentException($e->getMessage(), $kod !== false ? (int) $kod : 2, $e);
        }
        return $f ?? self::kod($x);
    }

    /** Koddaki (yedek) hesap — formul.json ile aynı sıra ve aynı mesajlar. */
    public static function kod(array $x): array
    {
        $tam = static fn (float $v, float $a, float $b): bool => floor($v) === $v && $v >= $a && $v <= $b;
        if (!isset(self::TURLER[$x['takip_turu']])) {
            throw new \InvalidArgumentException('Takip türünü seçin.', 1);
        }
        if (!($x['tutar'] > 0 && $x['tutar'] <= 1e12)) {
            throw new \InvalidArgumentException('Takip tutarını girin (0\'dan büyük, ör. 100.000,00).', 2);
        }
        if (!$tam($x['borclu'], 1, 100)) {
            throw new \InvalidArgumentException('Borçlu sayısı 1 ile 100 arasında tam sayı olmalı.', 3);
        }
        if (!$tam($x['vekaletname'], 0, 50)) {
            throw new \InvalidArgumentException('Vekâletname sayısı 0 ile 50 arasında tam sayı olmalı.', 4);
        }
        if (!($x['tebligat'] >= 0 && $x['tebligat'] <= 100000)) {
            throw new \InvalidArgumentException('Tebligat ücreti 0 ile 100.000 TL arasında olmalı.', 5);
        }
        if (!($x['avans'] >= 0 && $x['avans'] <= 1e9)) {
            throw new \InvalidArgumentException('Gider avansı 0 ile 1 milyar TL arasında olmalı.', 6);
        }
        if (!isset(self::ASAMALAR[$x['asama']])) {
            throw new \InvalidArgumentException('Tahsil aşamasını seçin.', 7);
        }
        if (!($x['tahsil'] > 0 && $x['tahsil'] <= 1e12)) {
            throw new \InvalidArgumentException('Tahsil edilen tutarı girin (0\'dan büyük).', 8);
        }
        $r = Num::round2(...);
        $mts = $x['takip_turu'] === 'mts';
        $mtsHarci = $mts ? max($r($x['tutar'] * $x['mts_yuzde'] / 100), $x['basvurma_harci']) : 0.0;
        $basvurma = $mts ? 0.0 : $x['basvurma_harci'];
        $pesin = $x['takip_turu'] === 'ilamsiz' ? $r($x['tutar'] * $x['pesin_binde'] / 1000) : 0.0;
        $suret = $r($x['vekaletname'] * $x['vekalet_suret_harci']);
        $pulu = $r($x['vekaletname'] * $x['vekalet_pulu']);
        $tebligat = $r($x['borclu'] * $x['tebligat']);
        $avans = $x['avans'];
        $acilis = $r($basvurma + $mtsHarci + $pesin + $suret + $pulu + $tebligat + $avans);
        $oran = match ($x['asama']) {
            'haciz_oncesi' => $x['oran_haciz_oncesi'], 'haciz_sonrasi' => $x['oran_haciz_sonrasi'], 'satis' => $x['oran_satis'], default => $x['oran_maas'],
        };
        $mtsBitti = $mts && $x['asama'] === 'haciz_oncesi';
        $tahsilHarci = $mtsBitti ? 0.0 : $r($x['tahsil'] * $oran / 100);
        $mahsup = $mts ? max(0.0, $mtsHarci - $x['basvurma_harci']) : $pesin;
        $odenecek = max(0.0, $r($tahsilHarci - $mahsup));
        $cezaevi = $r($x['tahsil'] * $x['cezaevi_yuzde'] / 100);
        $vekalet = $x['vekalet_ucreti'];
        return [
            'basvurma' => $basvurma, 'mts_harci' => $mtsHarci, 'pesin' => $pesin, 'vekalet_suret' => $suret, 'vekalet_pulu_toplam' => $pulu,
            'tebligat_toplam' => $tebligat, 'avans_tutari' => $avans, 'acilis_toplam' => $acilis, 'tahsil_harci' => $tahsilHarci, 'mahsup' => $mahsup,
            'odenecek_tahsil' => $odenecek, 'cezaevi' => $cezaevi, 'vekalet' => $vekalet,
            'borcluya_yuklenen' => $r($acilis + $odenecek + $vekalet), 'alacakliya_kalan' => $r($x['tahsil'] - $cezaevi),
        ];
    }

    /**
     * Form (JS kapalı POST / paylaşılan GET). Vekâlet ücreti bugünkü AAÜT ile vekalet aracının motorundan.
     * @return array{in: array<string,string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool, tarife: ?array}
     */
    public static function sorgu(array $q, array $p, string $bugun): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $in = ['takip_turu' => $s('takip_turu') === '' ? 'ilamsiz' : $s('takip_turu'), 'asama' => $s('asama') === '' ? 'haciz_oncesi' : $s('asama'),
            'odeme' => $s('odeme') === '1' ? '1' : ''];
        foreach (['tutar', 'borclu', 'vekaletname', 'tebligat', 'avans', 'tahsil'] as $k) {
            $in[$k] = $s($k);
        }
        $dolu = $in['tutar'] !== '';
        $bos = ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => $dolu, 'tarife' => null];
        if (!$dolu) {
            return $bos;
        }
        $varsayilan = ['borclu' => 1.0, 'vekaletname' => 1.0, 'tebligat' => $p['tebligat'], 'avans' => 0.0];
        // Seçim alanları ham değerle: boş / eksik seçim JS ile aynı hatayı verir (varsayılan yalnız formun ilk görünümü için)
        $g = ['takip_turu' => $s('takip_turu'), 'asama' => $s('asama')];
        foreach (['tutar', 'borclu', 'vekaletname', 'tebligat', 'avans', 'tahsil'] as $k) {
            $g[$k] = $in[$k] === '' ? ($varsayilan[$k] ?? null) : Num::parse($in[$k]);
        }
        if ($in['tahsil'] === '') {
            $g['tahsil'] = $g['tutar'];
        }
        [$vekalet, $tarife] = self::vekaletUcreti($g['tutar'], $g['vekaletname'], $in['odeme'] === '1', $bugun);
        try {
            return ['sonuc' => self::hesapla($g, $p, $vekalet), 'tarife' => $tarife] + $bos;
        } catch (\InvalidArgumentException $e) {
            return ['hata' => $e->getMessage(), 'hataAlan' => [self::ALANLAR[$e->getCode()] ?? 'tutar']] + $bos;
        }
    }

    /**
     * Avukatlı takipte icra vekâlet ücreti (AAÜT md. 11; kesinleşen miktar = takip tutarı varsayımı); avukatsız ya da geçersiz girdide 0.
     * @return array{0: float, 1: ?array}
     */
    public static function vekaletUcreti(?float $tutar, ?float $vekaletname, bool $odeme, string $tarih): array
    {
        if ($tutar === null || !is_finite($tutar) || !($tutar > 0) || $tutar > 1e12 || $vekaletname === null || !($vekaletname >= 1)) {
            return [0.0, null];
        }
        $r = Vekalet::icraUcreti($tutar, null, $odeme, $tarih);
        return $r === null ? [0.0, null] : [$r['ucret'], $r['tarife']];
    }
}
