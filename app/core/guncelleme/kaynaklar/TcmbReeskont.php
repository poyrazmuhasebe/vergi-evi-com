<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\GuncellemeHatasi;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Tablo;

/**
 * TCMB reeskont (iskonto) ve avans faiz oranları → tcmb_reeskont_avans_tarihcesi [["YYYY-AA-GG", reeskont, avans], …].
 *
 * Kaynak: TCMB "Reeskont ve Avans Faiz Oranları" sayfasındaki SABİT tablo (1990'dan bu yana; başlık: Yürürlük Tarihi |
 * Reeskont İşlemlerinde Uygulanan İskonto Oranı | Avans İşlemlerinde Uygulanan Faiz Oranı). Başlıklar tutmazsa hata.
 * Süreklilik: tarihçedeki HER satır sayfada birebir aynı olmalı; yalnız son tarihten sonraki satırlar eklenir → otomatik.
 * Eski bir satır farklı / sayfada yok ise yeni satırlar da dahil her şey öneri olur (yönetici onayı).
 * Ek denetimler: avans ≥ reeskont, oran 0–200, yürürlük en çok 30 gün ileri.
 */
final class TcmbReeskont implements Kaynak
{
    public const URL = 'https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Temel+Faaliyetler/Para+Politikasi/Reeskont+ve+Avans+Faiz+Oranlari';
    public const PARAM = 'tcmb_reeskont_avans_tarihcesi';

    public function kod(): string
    {
        return 'tcmb_reeskont';
    }

    public function ad(): string
    {
        return 'TCMB reeskont ve avans faiz oranları';
    }

    public function aciklama(): string
    {
        return 'TCMB sayfasındaki reeskont/avans oranları tablosunu okur; tarihçedeki satırlar sayfayla birebir aynıysa yalnız yeni yürürlük tarihli satırı ekler.';
    }

    public function kategori(): string
    {
        return 'Faiz';
    }

    public function siklik(): string
    {
        return 'günlük';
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
        return ['yasal-faiz-hesaplama', 'reeskont-hesaplama'];
    }

    public function otomatikUygunMu(): bool
    {
        return true;
    }

    public function sorgula(Istemci $http): Sonuc
    {
        $html = $http->get(self::URL)->govde;
        return self::coz($html, self::mevcut(self::PARAM), date('Y-m-d'));
    }

    /** Parametrenin bugün yürürlükteki tarihçesi (liste). */
    public static function mevcut(string $param): array
    {
        $depo = new Depo();
        $metin = $depo->oku($depo->tabloHedefi($param));
        if ($metin === null || trim($metin) === '') {
            return [];
        }
        try {
            [$t] = Tablo::coz($metin);
        } catch (GuncellemeHatasi) {
            return [];
        }
        return $t;
    }

    /**
     * Sayfa tablosu: "YYYY-AA-GG" => [reeskont, avans] (artan). Başlık tutmazsa null.
     * @return array<string, array{0: int|float, 1: int|float}>|null
     */
    public static function ayristir(string $html): ?array
    {
        if (!preg_match_all('#<table[^>]*>(.*?)</table>#su', $html, $tablolar)) {
            return null;
        }
        foreach ($tablolar[1] as $t) {
            preg_match_all('#<tr[^>]*>(.*?)</tr>#su', $t, $tr);
            $out = [];
            $baslik = false;
            foreach ($tr[1] as $satir) {
                preg_match_all('#<t[dh][^>]*>(.*?)</t[dh]>#su', $satir, $td);
                $h = array_map([self::class, 'metin'], $td[1]);
                if (!$baslik) {
                    $baslik = count($h) === 3 && $h[0] === 'Yürürlük Tarihi' && str_starts_with($h[1], 'Reeskont İşlemlerinde Uygulanan İskonto Oranı (%)')
                        && str_starts_with($h[2], 'Avans İşlemlerinde Uygulanan Faiz Oranı (%)');
                    if (!$baslik) {
                        break;
                    }
                    continue;
                }
                if (count($h) !== 3 || !preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $h[0], $m) || !checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                    return null; // beklenmeyen satır: biçim değişmiş
                }
                $r = self::sayi($h[1]);
                $a = self::sayi($h[2]);
                if ($r === null || $a === null) {
                    return null;
                }
                $out[$m[3] . '-' . $m[2] . '-' . $m[1]] = [$r, $a];
            }
            if ($baslik && $out !== []) {
                ksort($out, SORT_STRING);
                return $out;
            }
        }
        return null;
    }

    /** @param array<int, mixed> $mevcut tarihçe (liste) */
    public static function coz(string $html, array $mevcut, string $bugun): Sonuc
    {
        $sayfa = self::ayristir($html);
        if ($sayfa === null) {
            return Sonuc::hata('TCMB reeskont/avans tablosu bulunamadı ya da biçimi değişmiş.');
        }
        $harita = Tablo::harita($mevcut, true);
        ksort($harita, SORT_STRING);
        $ilk = (string) (array_key_first($harita) ?? '');
        $son = (string) (array_key_last($harita) ?? '');
        $ihlal = [];
        $degs = [];
        foreach ($harita as $tarih => $satir) {
            if (!isset($sayfa[$tarih])) {
                $ihlal[] = $tarih . ' sayfada yok';
            } elseif (!Tablo::esit(array_slice((array) $satir, 1), $sayfa[$tarih])) {
                $ihlal[] = $tarih . ' farklı';
                $degs[] = Sonuc::tabloSatiri(self::PARAM, $tarih, [$tarih, ...$sayfa[$tarih]], 'TCMB tablosu (mevcut satır farklı)', false);
            }
        }
        $sinir = date('Y-m-d', strtotime($bugun . ' +30 days'));
        foreach ($sayfa as $tarih => [$r, $a]) {
            if (($ilk !== '' && $tarih < $ilk) || isset($harita[$tarih])) {
                continue;
            }
            $neden = [];
            if ($tarih <= $son) {
                $neden[] = 'Tarihçede olmayan ara satır.';
            }
            if ($a < $r) {
                $neden[] = 'Avans oranı reeskont oranından küçük.';
            }
            if ($tarih > $sinir) {
                $neden[] = 'Yürürlük tarihi 30 günden ileri.';
            }
            if ($ihlal !== []) {
                $neden[] = 'Süreklilik bozuk (' . implode(', ', array_slice($ihlal, 0, 3)) . ').';
            }
            $d = Sonuc::tabloSatiri(self::PARAM, $tarih, [$tarih, $r, $a], 'TCMB reeskont ' . Sonuc::sayi($r) . ' / avans ' . Sonuc::sayi($a) . ' (yürürlük ' . $tarih . ')', $neden === [], [0.0, 200.0]);
            $d['neden'] = implode(' ', $neden);
            $degs[] = $d;
        }
        $mesaj = 'TCMB tablosu: ' . count($sayfa) . ' satır, son yürürlük ' . (string) array_key_last($sayfa) . '.';
        if ($ihlal !== [] && $degs === []) {
            return Sonuc::hata('TCMB tablosu mevcut tarihçeyle uyuşmuyor (' . implode(', ', array_slice($ihlal, 0, 3)) . '); hiçbir şey değiştirilmedi.');
        }
        return Sonuc::veriler($degs, $mesaj);
    }

    /** "48,25" → 48.25, "40" → 40 (tam sayı tarihçe biçimiyle aynı). */
    private static function sayi(string $s): int|float|null
    {
        if (preg_match('/^\d{1,3}$/', $s)) {
            return (int) $s;
        }
        return preg_match('/^\d{1,3},\d{1,4}$/', $s) ? (float) str_replace(',', '.', $s) : null;
    }

    private static function metin(string $s): string
    {
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $s) ?? '');
    }
}
