<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Ortak Yİ-ÜFE (2003=100) aylık endeks tablosu.
 *
 * Veri: tek JSON parametre `yiufe_tablosu` (Site Ayarları → Yıllık Parametreler), Tax::get ile okunur:
 *   {"YYYY-AA": endeks, …}
 * Kod varsayılanı database/content/yiufe.php. Bozuk satırlar atlanır; tablo tamamen bozuk ya da boşsa kod varsayılanı kullanılır.
 * Kullanım: değer artış kazancı endekslemesi (GVK mük. 81: işlem ayından önceki ayın endeksi), yeniden değerleme oranı
 * (VUK mük. 298: Ekim itibarıyla 12 aylık ortalamaların değişimi), oran sayfası tablosu ({{tablo:yiufe}}).
 */
final class Yiufe
{
    public const KEY = 'yiufe_tablosu';
    public const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    public const AYLAR_KISA = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];

    /** @var array<string, array<string, float>> JSON metni => normalize tablo (istek içi önbellek) */
    private static array $memo = [];

    public static function defaultJson(): string
    {
        return require dirname(__DIR__, 2) . '/database/content/yiufe.php';
    }

    /**
     * Normalize tablo: "YYYY-AA" => endeks, aya göre artan.
     * @param string|null $json verilmezse ayar okunur (Tax::get)
     * @return array<string, float>
     */
    public static function all(?string $json = null): array
    {
        $json ??= Tax::get(self::KEY, self::defaultJson());
        if (!isset(self::$memo[$json])) {
            $rows = self::parse($json);
            self::$memo[$json] = $rows ?: self::parse(self::defaultJson());
        }
        return self::$memo[$json];
    }

    /** @return array<string, float> */
    public static function parse(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }
        $out = [];
        foreach ($data as $ym => $v) {
            if (!is_string($ym) || !self::validYm($ym)) {
                continue;
            }
            $v = is_string($v) ? str_replace(',', '.', trim($v)) : $v;
            if (!is_numeric($v) || (float) $v <= 0 || (float) $v > 1e7) {
                continue;
            }
            $out[$ym] = (float) $v;
        }
        ksort($out, SORT_STRING);
        return $out;
    }

    public static function validYm(string $ym): bool
    {
        return (bool) preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $ym) && (int) substr($ym, 0, 4) >= 1990 && (int) substr($ym, 0, 4) <= 2100;
    }

    public static function get(string $ym, ?array $table = null): ?float
    {
        return ($table ?? self::all())[$ym] ?? null;
    }

    public static function addMonths(string $ym, int $n): string
    {
        $i = (int) substr($ym, 0, 4) * 12 + (int) substr($ym, 5, 2) - 1 + $n;
        return sprintf('%04d-%02d', intdiv($i, 12), $i % 12 + 1);
    }

    /** "2026-10" → "Ekim 2026" */
    public static function label(string $ym): string
    {
        return self::AYLAR[(int) substr($ym, 5, 2) - 1] . ' ' . substr($ym, 0, 4);
    }

    /**
     * İşlem tarihinden önceki ayın kodu ("2026-03-15" → "2026-02"). Geçersiz tarihte null.
     */
    public static function oncekiAyKodu(\DateTimeInterface|string $tarih): ?string
    {
        if ($tarih instanceof \DateTimeInterface) {
            $ym = $tarih->format('Y-m');
        } else {
            if (!preg_match('/^(\d{4})-(\d{2})(?:-(\d{2}))?$/', $tarih, $m) || !checkdate((int) $m[2], isset($m[3]) ? (int) $m[3] : 1, (int) $m[1])) {
                return null;
            }
            $ym = $m[1] . '-' . $m[2];
        }
        return self::addMonths($ym, -1);
    }

    /**
     * GVK mük. 81: işlem ayından önceki ayın endeksi. Ay tabloda yoksa (2006 öncesi, henüz yayımlanmamış) null.
     * @return array{ay:string, endeks:float}|null
     */
    public static function oncekiAy(\DateTimeInterface|string $tarih, ?array $table = null): ?array
    {
        $ym = self::oncekiAyKodu($tarih);
        $v = $ym !== null ? self::get($ym, $table) : null;
        return $v !== null ? ['ay' => $ym, 'endeks' => $v] : null;
    }

    /** @return array{ay:string, endeks:float} tablodaki en son ay */
    public static function son(?array $table = null): array
    {
        $t = $table ?? self::all();
        $ym = (string) array_key_last($t);
        return ['ay' => $ym, 'endeks' => $t[$ym]];
    }

    /** @return array{ay:string, endeks:float} tablodaki ilk ay */
    public static function ilk(?array $table = null): array
    {
        $t = $table ?? self::all();
        $ym = (string) array_key_first($t);
        return ['ay' => $ym, 'endeks' => $t[$ym]];
    }

    /** a'dan b'ye yüzde değişim. */
    public static function degisim(float $a, float $b): float
    {
        return ($b - $a) / $a * 100;
    }

    /**
     * Ekim ayı itibarıyla 12 aylık ortalamaların değişimi (%; 2 ondalığa yuvarlanır): $yil için Kasım ($yil−1)–Ekim ($yil)
     * ortalamasının bir önceki 12 ayın ortalamasına oranı. VUK mük. 298 yeniden değerleme oranı bu yöntemle ilan edilir
     * (2025: %25,49 — 585 Sıra No. VUK GT). Gerekli 24 aydan biri eksikse null.
     */
    public static function yenidenDegerlemeOrani(int $yil, ?array $table = null): ?float
    {
        $t = $table ?? self::all();
        $son = sprintf('%04d-10', $yil);
        $cari = 0.0;
        $onceki = 0.0;
        for ($i = 0; $i < 12; $i++) {
            $a = $t[self::addMonths($son, -$i)] ?? null;
            $b = $t[self::addMonths($son, -$i - 12)] ?? null;
            if ($a === null || $b === null) {
                return null;
            }
            $cari += $a;
            $onceki += $b;
        }
        return round(self::degisim($onceki, $cari), 2);
    }

    /**
     * Ayın verisinin beklenen yayım tarihi (izleyen ayın 3'ü, hafta sonuysa izleyen pazartesi). Resmî tatiller dikkate alınmaz.
     */
    public static function beklenenYayim(string $ym): string
    {
        $d = new \DateTimeImmutable(self::addMonths($ym, 1) . '-03');
        $w = (int) $d->format('N');
        return $d->modify('+' . ($w >= 6 ? 8 - $w : 0) . ' days')->format('Y-m-d');
    }

    /**
     * Oran sayfası tablosu ({{tablo:yiufe}}, App\Core\RateWidgets): yıllar satır, aylar sütun, en yeni yıl üstte.
     * Dar ekranda yatay kaydırma kabı içinde. Yalnız sabit metin + e()'li değerler.
     */
    public static function widget(): string
    {
        $t = self::all();
        $son = self::son($t);
        $ilk = self::ilk($t);
        $prev = $t[self::addMonths($son['ay'], -1)] ?? null;
        $yoy = $t[self::addMonths($son['ay'], -12)] ?? null;
        $next = self::addMonths($son['ay'], 1);
        $yayim = self::beklenenYayim($next);

        $ozet = 'Son veri: ' . self::label($son['ay']) . ' = ' . Num::tl($son['endeks']);
        $parts = [];
        if ($prev !== null) {
            $parts[] = 'aylık %' . Num::tl(self::degisim($prev, $son['endeks']));
        }
        if ($yoy !== null) {
            $parts[] = 'yıllık %' . Num::tl(self::degisim($yoy, $son['endeks']));
        }
        $ozet .= ($parts ? ' (' . implode(', ', $parts) . ')' : '') . '. ' . self::label($next) . ' verisi '
            . substr($yayim, 8, 2) . '.' . substr($yayim, 5, 2) . '.' . substr($yayim, 0, 4) . ' tarihinde (beklenen) açıklanır.';

        $h = '<p class="meta-line"><strong>' . e($ozet) . '</strong></p>';
        $h .= '<div class="table-wrap"><table class="tbl tbl-oran tbl-yiufe">'
            . '<caption>Yİ-ÜFE (2003=100) aylık endeks düzeyleri</caption><thead><tr><th scope="col">Yıl</th>';
        foreach (self::AYLAR_KISA as $i => $a) {
            $h .= '<th scope="col"><abbr title="' . e(self::AYLAR[$i]) . '">' . e($a) . '</abbr></th>';
        }
        $h .= '</tr></thead><tbody>';
        for ($y = (int) substr($son['ay'], 0, 4); $y >= (int) substr($ilk['ay'], 0, 4); $y--) {
            $h .= '<tr><th scope="row">' . $y . '</th>';
            for ($m = 1; $m <= 12; $m++) {
                $v = $t[sprintf('%04d-%02d', $y, $m)] ?? null;
                $h .= '<td>' . ($v !== null ? e(Num::tl($v)) : '—') . '</td>';
            }
            $h .= '</tr>';
        }
        $h .= '</tbody></table></div>';
        return $h . '<p class="meta-line">"—" henüz yayımlanmamış ya da tabloda bulunmayan ayı gösterir. Beklenen tarih ayın 3\'ü (hafta sonuysa izleyen iş günü) varsayımıyla verilir; kesin tarih TÜİK Ulusal Veri Yayımlama Takvimi\'ndedir. Kaynak: TÜİK Yurt İçi Üretici Fiyat Endeksi bültenleri.</p>';
    }
}
