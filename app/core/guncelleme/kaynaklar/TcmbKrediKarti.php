<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Tablo;

/**
 * Kredi kartı azami akdi/gecikme faiz oranları (TL, dönem borcu dilimlerine göre) → kredikarti_oran_tarihcesi
 * [["YYYY-AA-GG", alt sınır, üst sınır, akdi1, gecikme1, akdi2, gecikme2, akdi3, gecikme3], …] (SIKIŞTIRILMIŞ tarihçe:
 * yalnız oran/sınır değiştiğinde satır eklenir).
 *
 * Kaynak: TCMB "Kredi Kartı İşlemlerinde Uygulanacak Azami Faiz Oranları" sayfasındaki SABİT tablo (en yeni ay üstte; sütunlar
 * Geçerlilik Tarihi "1/12/2026" | Referans | 3 dilim × (akdi, gecikme) | nakit (2) | YP (2)). Dilim sınırları başlıktan
 * ("30.000 TL altında", "30.000-180.000 TL arasında") okunur; başlık tutmazsa hata.
 * Süreklilik: sayfadaki her ay için tarihçenin o aydaki geçerli satırı sayfayla aynı olmalı; yalnız son tarihten sonraki ve
 * değişen ay yeni satır olur → otomatik. Aksi halde (eski ay farklı) düzeltici satırlar ve yeni satırlar ÖNERİ olur.
 * Ek denetimler: her dilimde akdi < gecikme, gecikme − akdi = 0,30 (son yıllardaki kural), oran 0–20, sınır değişimi → öneri.
 */
final class TcmbKrediKarti implements Kaynak
{
    public const URL = 'https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Istatistikler/Bankacilik+Verileri/Kredi_Karti_Islemlerinde_Uygulanacak_Azami_Faiz_Oranlari';
    public const PARAM = 'kredikarti_oran_tarihcesi';

    public function kod(): string
    {
        return 'tcmb_kredikarti';
    }

    public function ad(): string
    {
        return 'Kredi kartı azami faiz oranları (TCMB)';
    }

    public function aciklama(): string
    {
        return 'TCMB\'nin her ay ilan ettiği kredi kartı azami akdi ve gecikme faiz oranlarını okur; oranlar değiştiyse tarihçeye yeni satır ekler.';
    }

    public function kategori(): string
    {
        return 'Faiz';
    }

    public function siklik(): string
    {
        return 'aylık';
    }

    public function kaynakUrl(): string
    {
        return self::URL;
    }

    public function parametreler(): array
    {
        return [self::PARAM];
    }

    public function araclar(): array
    {
        return ['kredi-karti-gecikme-faizi-hesaplama'];
    }

    public function otomatikUygunMu(): bool
    {
        return true;
    }

    public function sorgula(Istemci $http): Sonuc
    {
        return self::coz($http->get(self::URL)->govde, TcmbReeskont::mevcut(self::PARAM), date('Y-m-d'));
    }

    /**
     * Sayfa tablosu: "YYYY-AA-GG" => [alt, üst, a1, g1, a2, g2, a3, g3] (artan). Biçim tutmazsa null.
     * @return array<string, array<int, int|float>>|null
     */
    public static function ayristir(string $html): ?array
    {
        if (!preg_match('#<table[^>]*>(.*?)</table>#su', $html, $t) || !preg_match_all('#<tr[^>]*>(.*?)</tr>#su', $t[1], $tr)) {
            return null;
        }
        $alt = $ust = null;
        $basliklar = '';
        $out = [];
        foreach ($tr[1] as $satir) {
            preg_match_all('#<t[dh][^>]*>(.*?)</t[dh]>#su', $satir, $td);
            $h = array_map([self::class, 'metin'], $td[1]);
            if ($h === []) {
                continue;
            }
            if (!preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $h[0], $m)) {
                $basliklar .= ' | ' . implode(' | ', $h);
                foreach ($h as $c) {
                    if (preg_match('/^([\d.]+) TL altında$/u', $c, $x)) {
                        $alt = (int) str_replace('.', '', $x[1]);
                    } elseif (preg_match('/^([\d.]+)\s*-\s*([\d.]+) TL arasında$/u', $c, $x)) {
                        $ust = (int) str_replace('.', '', $x[2]);
                        if ($alt !== null && (int) str_replace('.', '', $x[1]) !== $alt) {
                            return null;
                        }
                    }
                }
                continue;
            }
            if ($alt === null || $ust === null || !str_contains($basliklar, 'Geçerlilik Tarihi') || !str_contains($basliklar, 'Dönem Borcu')
                || substr_count($basliklar, 'Azami Akdi Faiz Oranı (%)') < 3 || substr_count($basliklar, 'Azami Gecikme Faiz Oranı (%)') < 3) {
                return null;
            }
            if (count($h) < 8 || !checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return null;
            }
            $oranlar = [];
            foreach (array_slice($h, 2, 6) as $c) {
                if (!preg_match('/^\d{1,2},\d{1,2}$/', $c)) {
                    return null;
                }
                $oranlar[] = (float) str_replace(',', '.', $c);
            }
            $out[sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1])] = [$alt, $ust, ...$oranlar];
        }
        if ($out === []) {
            return null;
        }
        ksort($out, SORT_STRING);
        return $out;
    }

    /** @param array<int, mixed> $mevcut tarihçe (liste) */
    public static function coz(string $html, array $mevcut, string $bugun): Sonuc
    {
        $sayfa = self::ayristir($html);
        if ($sayfa === null) {
            return Sonuc::hata('TCMB kredi kartı azami faiz tablosu bulunamadı ya da biçimi değişmiş.');
        }
        $calisan = [];
        foreach (Tablo::harita($mevcut, true) as $k => $r) {
            $calisan[$k] = array_slice((array) $r, 1);
        }
        ksort($calisan, SORT_STRING);
        $ilk = (string) (array_key_first($calisan) ?? '');
        $son = (string) (array_key_last($calisan) ?? '');
        $degs = [];
        $ihlal = [];
        $sinir = date('Y-m-d', strtotime($bugun . ' +31 days'));
        foreach ($sayfa as $tarih => $v) {
            if ($ilk !== '' && $tarih < $ilk) {
                continue;
            }
            $onceki = self::gecerli($calisan, $tarih, true);
            if (isset($calisan[$tarih])) {
                if (!Tablo::esit($calisan[$tarih], $v)) {
                    $ihlal[] = $tarih;
                    $degs[] = Sonuc::tabloSatiri(self::PARAM, $tarih, [$tarih, ...$v], 'TCMB tablosu (mevcut satır farklı)', false);
                    $calisan[$tarih] = $v;
                }
                continue;
            }
            if ($onceki !== null && Tablo::esit($onceki, $v)) {
                continue; // oran değişmemiş: sıkıştırılmış tarihçede satır yok
            }
            $calisan[$tarih] = $v;
            ksort($calisan, SORT_STRING);
            $neden = [];
            if ($tarih <= $son) {
                $ihlal[] = $tarih;
                $neden[] = 'Tarihçede bu ayın oranı farklı (ara satır).';
            }
            if ($onceki !== null && ($onceki[0] !== $v[0] || $onceki[1] !== $v[1])) {
                $neden[] = 'Dönem borcu dilim sınırları değişmiş (tebliğ değişikliği olabilir).';
            }
            for ($i = 2; $i < 8; $i += 2) {
                if (!($v[$i] < $v[$i + 1])) {
                    $neden[] = 'Akdi oran gecikme oranından küçük değil.';
                    break;
                }
                if (abs($v[$i + 1] - $v[$i] - 0.30) > 0.0001) {
                    $neden[] = 'Gecikme − akdi farkı 0,30 değil.';
                    break;
                }
            }
            if ($tarih > $sinir) {
                $neden[] = 'Geçerlilik tarihi bir aydan ileri.';
            }
            $d = Sonuc::tabloSatiri(self::PARAM, $tarih, [$tarih, ...$v], 'TCMB azami faiz, ' . $tarih . ': akdi ' . Sonuc::sayi($v[2]) . ' / gecikme ' . Sonuc::sayi($v[3]) . ' (ilk dilim)', $neden === [], [10000.0, 1000000.0]);
            $d['neden'] = implode(' ', $neden);
            $degs[] = $d;
        }
        foreach ($degs as &$d) {
            foreach (array_slice($d['deger'], 3) as $o) {
                if ($o <= 0 || $o > 20) {
                    $d['guvenli'] = false;
                    $d['neden'] = trim($d['neden'] . ' Oran 0–20 aralığı dışında.');
                    break;
                }
            }
            if ($ihlal !== [] && $d['guvenli']) {
                $d['guvenli'] = false;
                $d['neden'] = 'Süreklilik bozuk: tarihçe ' . implode(', ', array_slice($ihlal, 0, 3)) . ' için sayfayla uyuşmuyor.';
            }
        }
        unset($d);
        return Sonuc::veriler($degs, 'TCMB tablosu: ' . count($sayfa) . ' ay, son geçerlilik ' . (string) array_key_last($sayfa) . '.');
    }

    /** Tarihte geçerli satır ($oncesi: tarihin kendisi hariç). */
    private static function gecerli(array $tarihce, string $tarih, bool $oncesi): ?array
    {
        $v = null;
        foreach ($tarihce as $k => $r) {
            if ($oncesi ? $k < $tarih : $k <= $tarih) {
                $v = $r;
            }
        }
        return $v;
    }

    private static function metin(string $s): string
    {
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $s) ?? '');
    }
}
