<?php
declare(strict_types=1);

namespace App\Core\Arama;

use App\Core\TextMatch;

/**
 * Arama kaynakları için metin yardımcıları: HTML → düz metin, özet kesiti, kimlik kodu normalleştirme ve kanun/madde atıfları.
 *
 * Kanun atıfları tek biçime indirilir ("kısaltma madde"): "VUK md. 232", "213 sayılı VUK'nun 232. maddesi", "Vergi Usul Kanunu
 * 232. madde" → "vuk 232"; "4857 sayılı İş Kanunu'nun 17. maddesi" → "4857 17". Sorgu tarafında aynı işlev kullanılır, böylece
 * kaynakların 'kodlar' alanı ile kullanıcının yazdığı biçim eşleşir.
 */
final class Metin
{
    /** Kanun numarası => kısaltma (kısaltması yaygın olanlar). Listede olmayan numara kendisiyle kalır (6183, 4857, 5510, 1475 …). */
    public const KANUN_NO = ['213' => 'vuk', '193' => 'gvk', '5520' => 'kvk', '3065' => 'kdvk', '4760' => 'otvk', '488' => 'dvk',
        '492' => 'hk', '1319' => 'evk', '197' => 'mtvk', '7338' => 'vik', '6102' => 'ttk'];

    /** Katlanmış kanun adı / kısaltma eşleri => kanonik biçim. Uzun adlar önce denenir. */
    public const KANUN_AD = [
        'sosyal sigortalar ve genel saglik sigortasi kanunu' => '5510',
        'amme alacaklarinin tahsil usulu hakkinda kanun' => '6183',
        'veraset ve intikal vergisi kanunu' => 'vik',
        'katma deger vergisi kanunu' => 'kdvk',
        'ozel tuketim vergisi kanunu' => 'otvk',
        'motorlu tasitlar vergisi kanunu' => 'mtvk',
        'kurumlar vergisi kanunu' => 'kvk',
        'gelir vergisi kanunu' => 'gvk',
        'damga vergisi kanunu' => 'dvk',
        'emlak vergisi kanunu' => 'evk',
        'turk ticaret kanunu' => 'ttk',
        'vergi usul kanunu' => 'vuk',
        'harclar kanunu' => 'hk',
        'kdv kanunu' => 'kdvk',
        'otv kanunu' => 'otvk',
        'is kanunu' => '4857',
        'aatuhk' => '6183',
        'ssgssk' => '5510',
    ];

    /** Tek sözcüklük kanun belirteçleri (katlanmış): kısaltmalar ve kanun numaraları. */
    public const KANUN_KISA = ['vuk', 'gvk', 'kvk', 'kdvk', 'otvk', 'dvk', 'hk', 'evk', 'mtvk', 'vik', 'ttk', 'aatuhk', 'ssgssk',
        '6183', '4857', '5510', '1475', '213', '193', '5520', '3065', '4760', '488', '492', '1319', '197', '7338', '6102'];

    /** Atıflarda kanun ile madde arasındaki dolgu sözcükleri (katlanmış: "VUK'nun md." → "vuk nun md"). */
    private const DOLGU = ['nun', 'nin', 'un', 'in', 'md', 'm', 'mad', 'madde', 'maddesi', 'maddesinin', 'maddesine', 'maddesinde',
        'sayili', 'kanun', 'kanunu', 'kanununun', 'kanunun', 'sira', 'no', 'lu', 'nolu', 'genel', 'tebligi', 'teblig'];

    /** HTML → düz metin: script/style, {{yer tutucu}} ve etiketler atılır, varlıklar çözülür, boşluk tekilleşir. */
    public static function duz(?string $html): string
    {
        $s = (string) preg_replace('/<(script|style)\b.*?<\/\1>/is', ' ', (string) $html);
        $s = (string) preg_replace('/\{\{[^}]*\}\}/', ' ', $s);
        $s = html_entity_decode(strip_tags(str_replace('<', ' <', $s)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/\s+/u', ' ', $s));
    }

    /** En çok $max karakterlik düz metin kesiti (sözcük sınırında, gerekirse "…"). */
    public static function ozet(string $metin, int $max = 160): string
    {
        $metin = trim((string) preg_replace('/\s+/u', ' ', $metin));
        if (mb_strlen($metin) <= $max) {
            return $metin;
        }
        $kes = mb_substr($metin, 0, $max - 1);
        $bosluk = mb_strrpos($kes, ' ');
        if ($bosluk !== false && $bosluk > $max * 0.6) {
            $kes = mb_substr($kes, 0, $bosluk);
        }
        return rtrim($kes, " ,;:.-–") . '…';
    }

    /**
     * Kimlik kodu normalleştirme: katlama; kanun atfı "kısaltma madde" biçimine ("VUK md. 232" → "vuk 232", "213 sayılı Kanun 232"
     * → "vuk 232"); diğerleri katlanmış metin ("034254", "alo 189").
     */
    public static function kod(string $kod): string
    {
        $f = TextMatch::fold($kod);
        if ($f === '') {
            return '';
        }
        $atif = self::atiflar($f, true);
        return $atif[0] ?? $f;
    }

    /** Metindeki kanun/madde atıfları (kanonik "kısaltma madde" biçiminde, benzersiz). */
    public static function kanunAtiflari(string $metin): array
    {
        $f = TextMatch::fold($metin);
        $out = self::atiflar($f, false);
        // "333 Sıra No'lu VUK Genel Tebliği" → "vuk 333" (kullanıcılar tebliği de "vuk 333" diye arar)
        if (preg_match_all('/\b(\d{1,3}) sira no(?: ?lu)? (vuk|gvk|kdv|kdvk|otv|kvk) genel teblig/', $f, $m, PREG_SET_ORDER)) {
            foreach ($m as $x) {
                $out[] = self::kanonik($x[2] === 'kdv' ? 'kdvk' : ($x[2] === 'otv' ? 'otvk' : $x[2])) . ' ' . $x[1];
            }
        }
        return array_values(array_unique($out));
    }

    /**
     * Katlanmış metinde atıf arar. $tam = true: metnin tamamı tek atıf olmalı (sorgu/kod normalleştirme).
     * @return list<string>
     */
    public static function atiflar(string $f, bool $tam = false): array
    {
        if ($f === '') {
            return [];
        }
        foreach (self::KANUN_AD as $ad => $kisa) {
            if (str_contains(' ' . $f . ' ', ' ' . $ad . ' ')) {
                $f = trim(str_replace(' ' . $ad . ' ', ' ' . $kisa . ' ', ' ' . $f . ' '));
            }
        }
        $t = explode(' ', $f);
        $n = count($t);
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $kanun = self::kanunTokeni($t[$i]);
            if ($kanun === null) {
                continue;
            }
            // "213 sayılı Vergi Usul Kanunu" → kanun adı sonradan gelir: sayı + sayili + ad
            $j = $i + 1;
            if (($t[$j] ?? '') === 'sayili' && self::kanunTokeni($t[$j + 1] ?? '') !== null) {
                $j += 2;
            }
            $dolgu = 0;
            while ($j < $n && in_array($t[$j], self::DOLGU, true) && $dolgu < 4) {
                $j++;
                $dolgu++;
            }
            $madde = $t[$j] ?? '';
            if (preg_match('/^\d{1,3}$/', $madde) && (int) $madde > 0) {
                // "232 nci" / "232 madde" sonrası serbest; tam modda yalnız dolgu kalabilir
                $k = $j + 1;
                while ($k < $n && in_array($t[$k], self::DOLGU, true)) {
                    $k++;
                }
                if ($tam && ($i !== 0 || $k < $n)) {
                    continue;
                }
                $out[] = self::kanonik($kanun) . ' ' . ltrim($madde, '0');
                $i = $j;
            }
        }
        // Madde önce, kanun sonra: "232 madde vuk", "17 madde 4857" (yalnız tam modda: sorgu biçimi)
        if ($tam && !$out && preg_match('/^(\d{1,3})(?: (?:nci|inci|uncu|ncu|ıncı|madde|maddesi|md))+ (\S+)$/', $f, $m)
            && ($k = self::kanunTokeni($m[2])) !== null) {
            $out[] = self::kanonik($k) . ' ' . ltrim($m[1], '0');
        }
        return array_values(array_unique($out));
    }

    private static function kanunTokeni(string $t): ?string
    {
        return in_array($t, self::KANUN_KISA, true) || in_array($t, self::KANUN_AD, true) ? $t : null;
    }

    private static function kanonik(string $t): string
    {
        return self::KANUN_NO[$t] ?? (self::KANUN_AD[$t] ?? $t);
    }
}
