<?php
declare(strict_types=1);

namespace App\Core;

/**
 * "Yasal dayanak" / "Kaynaklar" bölümlerindeki düz metin atıfları resmî metne bağlar: kanun adı mevzuat.gov.tr'deki güncel metne,
 * Resmî Gazete tarihi resmigazete.gov.tr'deki o günün sayısına. Okur sonucu doğrudan kaynağından doğrulayabilsin.
 *
 * Yalnız aşağıdaki listelerdeki adresler üretilir; her biri yayın öncesinde açılıp doğrulandı (mevzuat.gov.tr geçersiz kanun numarasını
 * yönlendirir, Resmî Gazete olmayan günü 404 verir). Listede olmayan kanun ya da gazete günü düz metin kalır; adres tahmin edilmez.
 * Her kaynak bölümde bir kez (ilk geçtiği yerde) bağlanır; var olan bağlantılara ve etiketlerin içine dokunulmaz. İşlem idempotenttir.
 * Yalnız içerik güncellemesinde (migration) ve kaynak dosyalarını üretirken kullanılır; sayfa her açıldığında çalışmaz.
 */
final class ResmiKaynaklar
{
    /** Kanun numarası => mevzuat.gov.tr tertibi. */
    public const KANUNLAR = [
        193 => 4, 213 => 4, 197 => 5, 488 => 5, 492 => 5, 506 => 5, 1319 => 5, 1475 => 5, 1479 => 5, 2429 => 5, 3065 => 5,
        4447 => 5, 4760 => 5, 4857 => 5, 5434 => 3, 5510 => 5, 5597 => 5, 6098 => 5,
    ];

    /** Numarasız anılan kanun adları => numara (yalnız adı tek bir kanuna karşılık gelenler; "İş Kanunu" 1475 ve 4857 olabileceği için yok). */
    public const ADLAR = [
        'Gelir Vergisi Kanunu' => 193, 'Vergi Usul Kanunu' => 213, 'Damga Vergisi Kanunu' => 488, 'Harçlar Kanunu' => 492,
        'Katma Değer Vergisi Kanunu' => 3065, 'Özel Tüketim Vergisi Kanunu' => 4760, 'Motorlu Taşıtlar Vergisi Kanunu' => 197,
        'Türk Borçlar Kanunu' => 6098, 'İşsizlik Sigortası Kanunu' => 4447,
    ];

    /** Doğrulanmış Resmî Gazete sayıları: "YYYY-AA-GG" ya da mükerrer için "YYYY-AA-GG/M5". */
    public const RESMI_GAZETE = [
        '2004-03-03', '2008-10-09', '2009-02-03', '2018-12-19', '2021-02-04', '2022-01-27', '2022-04-21', '2023-03-03', '2024-02-10', '2024-08-02', '2024-12-22',
        '2025-03-30', '2025-07-24', '2025-08-27', '2025-12-19', '2025-12-31/M5', '2026-05-19', '2026-07-31', '2026-11-24',
    ];

    public static function kanunUrl(int $no): ?string
    {
        $tertip = self::KANUNLAR[$no] ?? null;
        return $tertip === null ? null : 'https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=' . $no . '&MevzuatTur=1&MevzuatTertip=' . $tertip;
    }

    /** @param int $mukerrer 0 = asıl sayı */
    public static function resmiGazeteUrl(string $iso, int $mukerrer = 0): string
    {
        return 'https://www.resmigazete.gov.tr/eskiler/' . substr($iso, 0, 4) . '/' . substr($iso, 5, 2) . '/' . str_replace('-', '', $iso)
            . ($mukerrer > 0 ? 'M' . $mukerrer : '') . '.htm';
    }

    /**
     * $html içindeki kaynak bölümünü (başlığı $basliklar'dan biriyle başlayan h2'den, ör. "Yasal dayanak ve kaynaklar", sonraki h2'ye
     * ya da metin sonuna kadar) bağlar.
     * @param string[] $basliklar
     * @param array<int, array{0:string,1:int}>|null $adaylar doluysa bağlanabilecek tüm Resmî Gazete adayları buraya eklenir (doğrulama için)
     */
    public static function bagla(string $html, array $basliklar = ['Yasal dayanak', 'Kaynaklar'], ?array &$adaylar = null): string
    {
        $alt = implode('|', array_map(static fn (string $b): string => preg_quote($b, '~'), $basliklar));
        return (string) preg_replace_callback('~(<h2>(?:' . $alt . ')[^<]*</h2>)(.*?)(?=<h2|\z)~su', static function (array $m) use (&$adaylar): string {
            return $m[1] . self::bolumuBagla($m[2], $adaylar);
        }, $html);
    }

    private static function bolumuBagla(string $bolum, ?array &$adaylar): string
    {
        $bagli = [];
        // Var olan bağlantıların hedefleri tekrar bağlanmaz.
        if (preg_match_all('~href="([^"]+)"~', $bolum, $hm)) {
            foreach ($hm[1] as $h) {
                $bagli[html_entity_decode($h, ENT_QUOTES | ENT_HTML5, 'UTF-8')] = true;
            }
        }
        $parcalar = preg_split('~(<a\b.*?</a>|<[^>]+>)~su', $bolum, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$bolum];
        foreach ($parcalar as $i => $p) {
            if ($p === '' || $p[0] === '<') {
                continue;
            }
            $parcalar[$i] = self::metniBagla($p, $bagli, $adaylar);
        }
        return implode('', $parcalar);
    }

    /** @param array<string, true> $bagli */
    private static function metniBagla(string $t, array &$bagli, ?array &$adaylar): string
    {
        $a = static fn (string $url, string $metin): string => '<a href="' . e($url) . '">' . $metin . '</a>';
        // Tek geçişte tüm desenler (sırayla aranırsa önce bağlanan metnin içinde ikinci desen eşleşebilirdi).
        $ad = implode('|', array_map(static fn (string $s): string => preg_quote($s, '~'), array_keys(self::ADLAR)));
        // Kanun: "NNNN sayılı [Ad] Kanun(u)" ya da kısaltmayla "193 sayılı GVK", "213 sayılı VUK"; ad yalnız büyük harfle başlayan sözcükler ve "ve".
        $desen = '~(?<kanun>(?<![\d./])(?<no>\d{3,4}) sayılı(?:(?:\s+(?:[A-ZÇĞİÖŞÜ][\p{L}.]*|ve))*?\s+Kanun(?:u)?|\s+(?:GVK|VUK))(?![\p{L}]))'
            . '|(?<ad>(?<!sayılı )(?:' . $ad . ')(?!\s+Genel)(?![\p{L}]))'
            . '|(?<rg1>(?<g1>\d{2})\.(?<a1>\d{2})\.(?<y1>\d{4}) tarihli ve \d{5} (?:\((?<m1>\d)\. [Mm]ükerrer\) )?sayılı Resmî Gazete)'
            . '|(?<rg2>(?:Resmî Gazete|RG) (?<g2>\d{2})\.(?<a2>\d{2})\.(?<y2>\d{4})(?:(?:/|, sayı |, )\d{5})?(?:,? (?<m2>\d)\. [Mm]ükerrer)?)~u';
        return (string) preg_replace_callback($desen, static function (array $m) use (&$bagli, &$adaylar, $a): string {
            $metin = $m[0];
            $url = null;
            if (($m['kanun'] ?? '') !== '') {
                $url = self::kanunUrl((int) $m['no']);
            } elseif (($m['ad'] ?? '') !== '') {
                $url = self::kanunUrl(self::ADLAR[$m['ad']]);
            } else {
                $k = ($m['rg1'] ?? '') !== '' ? '1' : '2';
                $iso = $m['y' . $k] . '-' . $m['a' . $k] . '-' . $m['g' . $k];
                $muk = (int) ($m['m' . $k] ?? 0);
                $anahtar = $iso . ($muk > 0 ? '/M' . $muk : '');
                if ($adaylar !== null) {
                    $adaylar[$anahtar] = [$iso, $muk];
                }
                if (in_array($anahtar, self::RESMI_GAZETE, true)) {
                    $url = self::resmiGazeteUrl($iso, $muk);
                }
            }
            if ($url === null || isset($bagli[$url])) {
                return $metin;
            }
            $bagli[$url] = true;
            return $a($url, $metin);
        }, $t);
    }
}
