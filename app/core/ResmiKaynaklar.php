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
        193 => 4, 213 => 4, 197 => 5, 488 => 5, 492 => 5, 506 => 5, 657 => 5, 1136 => 5, 1319 => 5, 1475 => 5, 1479 => 5, 1512 => 5,
        2429 => 5, 2464 => 5, 2577 => 5, 3065 => 5, 3095 => 5, 3201 => 5, 3568 => 5, 4054 => 5, 4358 => 5, 4447 => 5, 4458 => 5,
        4632 => 5, 4760 => 5, 4857 => 5, 5083 => 5, 5174 => 5, 5429 => 5, 5434 => 3, 5464 => 5, 5510 => 5, 5520 => 5, 5597 => 5,
        6098 => 5, 6100 => 5, 6102 => 5, 6183 => 3, 6245 => 3, 6362 => 5, 6493 => 5, 6502 => 5, 6698 => 5, 6802 => 3, 7326 => 5,
        7338 => 3, 7440 => 5, 7524 => 5, 7578 => 5, 7589 => 5,
    ];

    /** Numarasız anılan kanun adları => numara (yalnız adı tek bir kanuna karşılık gelenler; "İş Kanunu" 1475 ve 4857 olabileceği için yok). */
    public const ADLAR = [
        'Gelir Vergisi Kanunu' => 193, 'Vergi Usul Kanunu' => 213, 'Damga Vergisi Kanunu' => 488, 'Harçlar Kanunu' => 492,
        'Katma Değer Vergisi Kanunu' => 3065, 'Özel Tüketim Vergisi Kanunu' => 4760, 'Motorlu Taşıtlar Vergisi Kanunu' => 197,
        'Türk Borçlar Kanunu' => 6098, 'İşsizlik Sigortası Kanunu' => 4447, 'Kurumlar Vergisi Kanunu' => 5520, 'Türk Ticaret Kanunu' => 6102,
        'Amme Alacaklarının Tahsil Usulü Hakkında Kanun' => 6183, 'Veraset ve İntikal Vergisi Kanunu' => 7338, 'Gider Vergileri Kanunu' => 6802,
        'Devlet Memurları Kanunu' => 657, 'Harcırah Kanunu' => 6245, 'Gümrük Kanunu' => 4458, 'Avukatlık Kanunu' => 1136, 'Noterlik Kanunu' => 1512,
        'Belediye Gelirleri Kanunu' => 2464, 'Hukuk Muhakemeleri Kanunu' => 6100, 'Tüketicinin Korunması Hakkında Kanun' => 6502,
        'Sermaye Piyasası Kanunu' => 6362,
    ];

    /** Doğrulanmış Resmî Gazete sayıları: "YYYY-AA-GG" ya da mükerrer için "YYYY-AA-GG/M5". */
    public const RESMI_GAZETE = [
        '2004-01-02', '2004-03-03', '2004-04-28', '2004-09-21', '2006-08-29', '2007-03-28', '2008-10-09', '2008-10-10', '2009-02-03',
        '2009-03-04', '2010-05-12', '2011-10-13', '2013-03-01', '2013-06-27', '2014-08-07', '2015-01-07', '2015-05-22', '2015-05-28',
        '2015-12-25', '2016-10-29', '2017-01-27', '2017-03-31', '2018-06-05', '2018-12-19', '2019-03-09', '2019-03-23', '2019-12-27',
        '2020-05-24', '2020-09-30', '2020-12-29', '2021-02-04', '2021-02-16', '2021-06-09', '2021-08-05', '2021-12-21', '2021-12-22',
        '2022-01-27', '2022-04-21', '2022-05-14', '2022-12-31/M5', '2023-03-03', '2023-03-12', '2023-03-22', '2023-07-10', '2023-12-30/M2',
        '2024-02-10', '2024-04-05', '2024-08-02', '2024-10-31', '2024-11-08', '2024-11-12', '2024-12-07', '2024-12-22', '2024-12-30',
        '2024-12-30/M2', '2025-03-15', '2025-03-30', '2025-07-09', '2025-07-18', '2025-07-24', '2025-08-27', '2025-10-28', '2025-11-04',
        '2025-11-21', '2025-11-27', '2025-12-11', '2025-12-17', '2025-12-19', '2025-12-25', '2025-12-26', '2025-12-30', '2025-12-31', '2025-12-31/M1',
        '2025-12-31/M5', '2026-01-07', '2026-01-24', '2026-02-03', '2026-03-27', '2026-03-28', '2026-04-09', '2026-04-17', '2026-04-29',
        '2026-05-01', '2026-05-16', '2026-05-19', '2026-06-04', '2026-06-20', '2026-07-31', '2026-08-26', '2026-10-11', '2026-10-17',
        '2026-11-03', '2026-11-24', '2026-11-27', '2026-11-28', '2026-12-03', '2026-12-10',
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
