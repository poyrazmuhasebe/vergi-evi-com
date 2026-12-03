<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Site araması — arayüz tarafı (Arama Arayüzü departmanı). Sıralama ve dizin App\Core\Search (çekirdek) işidir;
 * bu sınıf yalnız sözleşmedeki sonucu (docs/planlar/site-arama.md "Sözleşme") görünüme hazırlar:
 *  - sonuc(): Search::ara($q, $yuzey) varsa onu, yoksa (geçiş) Search::run() çıktısını sözleşme biçimine uyarlar; tipleri savunmacı süzer,
 *    en iyi eşleşmeyi gruplardan çıkarır (aynı adres iki kez görünmez).
 *  - kisisel(): TCKN/VKN/IBAN biçimli sorgu → aranmaz, ilgili doğrulama aracına yönlendirme (assets/js/search.js aynı kuralı uygular).
 *  - href(): sunucudan gelen kök göreli adresi alt dizin kurulumuna uyarlar; kök göreli olmayan adres (javascript: vb.) '#'.
 * Arama kutularının tümü partials/arama-kutusu.php, öneri davranışı assets/js/search.js (tek modül).
 */
final class AramaSunum
{
    /** Grup kodu → varsayılan başlık (sunucu 'ad' vermezse). Sıra sunucunun gruplar sırasıdır; bu liste yalnız izinli kodlar. */
    public const GRUPLAR = [
        'araclar' => 'Araçlar',
        'sayfalar' => 'Oranlar ve sayfalar',
        'takvim' => 'Takvim',
        'kayitlar' => 'Kodlar ve kayıtlar',
        'sorular' => 'Sorular',
    ];

    /** /arama "Tümü" görünümünde grup başına gösterilen öğe; fazlası "?grup=" sekmesinde (koordinatör kararı: 5). */
    public const SAYFA_GRUP_SINIRI = 5;

    /** Grup sekmesinde (?grup=) sayfa başına öğe; sayfalar ?sayfa=N. */
    public const SEKME_SAYFA = 20;

    /**
     * Sorgunun kişisel veri türü ('tckn'|'vkn'|'iban'|'eposta'|'telefon') ya da null. Kural tek yerde: Search::kisiselTur;
     * assets/js/search.js ve tablo-suzgec.js personalKind aynı kuralın istemci kopyalarıdır.
     */
    public static function kisiselTur(string $q): ?string
    {
        return Search::kisiselTur($q);
    }

    /** @return array{metin: string, url: string}|null (metin ve hedef Search::KISISEL_ARAC; değer adreste yer almaz) */
    public static function kisisel(string $q): ?array
    {
        $tur = self::kisiselTur($q);
        return $tur === null ? null : ['metin' => Search::KISISEL_ARAC[$tur][0], 'url' => path(Search::KISISEL_ARAC[$tur][1])];
    }

    /** search.js için data-kisisel değeri: {"tckn":{"metin","url"},…} (JSON, kaçışlanarak niteliğe yazılır). */
    public static function kisiselJson(): string
    {
        $out = [];
        foreach (Search::KISISEL_ARAC as $tur => [$metin, $yol]) {
            $out[$tur] = ['metin' => $metin, 'url' => path($yol)];
        }
        return (string) json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Sunucu adresi → bağlantı: kök göreli değilse '#', alt dizin öneki yoksa eklenir. */
    public static function href(string $u): string
    {
        if ($u === '' || $u[0] !== '/' || str_starts_with($u, '//') || str_starts_with($u, '/\\')) {
            return '#';
        }
        $base = rtrim(path('/'), '/');
        if ($base !== '' && ($u === $base || str_starts_with($u, $base . '/') || str_starts_with($u, $base . '?') || str_starts_with($u, $base . '#'))) {
            return $u;
        }
        return path($u);
    }

    /**
     * Sözleşme biçiminde sonuç: ['q','tur','en_iyi'=>?Oge,'gruplar'=>[['kod','ad','ogeler','toplam','kart']],'oneri','yonlendir','terimler'].
     * 'terimler' arayüzün vurgu yedeğidir (öğede 'vurgu' yoksa). $ham: denetleyici Search::ara() sonucunu zaten verdiyse (çifte arama yok).
     */
    public static function sonuc(string $q, string $yuzey = 'sayfa', ?array $ham = null): array
    {
        $q = trim(mb_substr(trim($q), 0, Search::MAX_QUERY));
        $bos = ['q' => $q, 'tur' => 'metin', 'en_iyi' => null, 'gruplar' => [], 'oneri' => null, 'yonlendir' => null, 'terimler' => []];
        if ($q === '') {
            return $bos;
        }
        if (($y = self::kisisel($q)) !== null) {
            return ['tur' => 'kisisel', 'yonlendir' => $y] + $bos; // sorgu aranmaz (çekirdek de aramaz; çifte güvence)
        }
        $ham ??= method_exists(Search::class, 'ara') ? Search::ara($q, $yuzey) : self::eskidenUyarla($q);
        $s = self::suz(is_array($ham) ? $ham : [], $bos);
        if (!$s['terimler']) {
            $s['terimler'] = TextMatch::terms(['units' => Search::parse($q)]);
        }
        return $s;
    }

    /**
     * Grup sekmesinin bir sayfası: Search::ara grup kipi (sözleşme ekleri, "Grup sınırı ve grup sekmesi"); en iyi eşleşme listede yer alır.
     * @return array{kod: string, ad: string, ogeler: array, toplam: int, kart: ?array, sayfa: int, sayfaSayisi: int}|null  (grup kipi yoksa / sonuç yoksa null)
     */
    public static function grupSayfasi(string $q, string $kod, int $sayfa): ?array
    {
        if (!isset(self::GRUPLAR[$kod]) || self::kisiselTur($q) !== null
            || (new \ReflectionMethod(Search::class, 'ara'))->getNumberOfParameters() < 6) {
            return null;
        }
        $sayfa = max(1, $sayfa);
        $ham = Search::ara($q, 'sayfa', false, $kod, ($sayfa - 1) * self::SEKME_SAYFA, self::SEKME_SAYFA);
        $s = self::suz(['gruplar' => $ham['gruplar'] ?? [], 'tur' => $ham['tur'] ?? 'metin'], ['q' => $q, 'tur' => 'metin', 'en_iyi' => null, 'gruplar' => [],
            'oneri' => null, 'yonlendir' => null, 'terimler' => []]);
        $g = $s['gruplar'][0] ?? null;
        // Kartlı grupta (kayıtlar) aralık dışı sayfada grup kartla birlikte boş öğeli döner: o da aralık dışı sayılır
        if ($g === null || $g['kod'] !== $kod || ($g['ogeler'] === [] && $sayfa > 1)) {
            // Sayfa aralık dışı (ör. ?sayfa=99): toplam varsa son sayfaya dön
            $t = (int) ($ham['gruplar'][0]['toplam'] ?? 0);
            $son = (int) ceil($t / self::SEKME_SAYFA);
            return $t > 0 && $sayfa > $son ? self::grupSayfasi($q, $kod, $son) : null;
        }
        $g['sayfa'] = $sayfa;
        $g['sayfaSayisi'] = max(1, (int) ceil($g['toplam'] / self::SEKME_SAYFA));
        return $g;
    }

    /** Çekirdeğin çıktısını tip ve içerik açısından süzer; bilinmeyen grup kodu atılır, en iyi eşleşme gruplarda tekrarlanmaz. */
    private static function suz(array $ham, array $bos): array
    {
        $out = $bos;
        $tur = (string) ($ham['tur'] ?? 'metin');
        $out['tur'] = in_array($tur, ['metin', 'kod', 'kisisel', 'soru', 'takvim'], true) ? $tur : 'metin';
        $out['oneri'] = is_string($ham['oneri'] ?? null) && trim($ham['oneri']) !== ''
            && TextMatch::fold(trim($ham['oneri'])) !== TextMatch::fold($out['q']) ? trim($ham['oneri']) : null;
        $yon = $ham['yonlendir'] ?? null;
        $out['yonlendir'] = is_array($yon) && is_string($yon['metin'] ?? null) && is_string($yon['url'] ?? null) ? ['metin' => $yon['metin'], 'url' => $yon['url']] : null;
        $out['terimler'] = array_values(array_filter((array) ($ham['terimler'] ?? []), 'is_string'));
        $out['en_iyi'] = is_array($ham['en_iyi'] ?? null) ? self::oge($ham['en_iyi']) : null;
        $enIyiUrl = $out['en_iyi']['url'] ?? null;
        foreach ((array) ($ham['gruplar'] ?? []) as $g) {
            $kod = is_array($g) ? (string) ($g['kod'] ?? '') : '';
            if (!isset(self::GRUPLAR[$kod])) {
                continue;
            }
            $ogeler = [];
            foreach ((array) ($g['ogeler'] ?? []) as $o) {
                $o = is_array($o) ? self::oge($o) : null;
                if ($o === null) {
                    continue;
                }
                if ($o['url'] === $enIyiUrl) {
                    continue; // en iyi eşleşme ayrı kartta; grubun 'toplam'ı onu zaten sayar
                }
                $ogeler[] = $o;
            }
            $kart = $g['kart'] ?? null;
            $kart = is_array($kart) && is_string($kart['metin'] ?? null) && is_string($kart['url'] ?? null) ? ['metin' => $kart['metin'], 'url' => $kart['url']] : null;
            $toplam = max(count($ogeler), (int) ($g['toplam'] ?? 0));
            if (!$ogeler && $kart === null) {
                continue;
            }
            $ad = is_string($g['ad'] ?? null) && $g['ad'] !== '' ? $g['ad'] : self::GRUPLAR[$kod];
            $out['gruplar'][] = ['kod' => $kod, 'ad' => $ad, 'ogeler' => $ogeler, 'toplam' => $toplam, 'kart' => $kart];
        }
        return $out;
    }

    /**
     * Sonuç sayısı. Sözleşme gereği grubun 'toplam'ı en iyi eşleşmeyi de sayar (öğe listesinde ise yer almaz); en iyi eşleşmenin
     * grubu listede yoksa (ör. yalnız tek kod sonucu) +1.
     */
    public static function toplam(array $s): int
    {
        return array_sum(array_column($s['gruplar'], 'toplam')) + ($s['en_iyi'] !== null && !self::grupVar($s, $s['en_iyi']['grup']) ? 1 : 0);
    }

    /** Grubun sayfada görünen öğe sayısı (en iyi eşleşme bu gruptansa o da sayılır) — "tümü" bağlantısı yalnız fazlası varsa. */
    public static function gorunen(array $s, array $g, int $gosterilen): int
    {
        return $gosterilen + ($s['en_iyi'] !== null && $s['en_iyi']['grup'] === $g['kod'] ? 1 : 0);
    }

    private static function grupVar(array $s, string $kod): bool
    {
        foreach ($s['gruplar'] as $g) {
            if ($g['kod'] === $kod) {
                return true;
            }
        }
        return false;
    }

    /** Öğeyi sözleşme alanlarına indirger; başlık ya da adres yoksa null. */
    private static function oge(array $o): ?array
    {
        $baslik = is_string($o['baslik'] ?? null) ? trim($o['baslik']) : '';
        $url = is_string($o['url'] ?? null) ? $o['url'] : '';
        if ($baslik === '' || $url === '') {
            return null;
        }
        $str = static fn (string $k): string => is_string($o[$k] ?? null) ? $o[$k] : '';
        return ['baslik' => $baslik, 'url' => $url, 'ozet' => $str('ozet'), 'ust' => $str('ust'), 'grup' => $str('grup'), 'kaynak' => $str('kaynak'),
            'vurgu' => array_values(array_filter((array) ($o['vurgu'] ?? []), 'is_string'))];
    }

    /** Geçiş: Search::ara() henüz yokken eski Search::run() çıktısı (araçlar, kategoriler, sayfalar) sözleşme biçimine. */
    private static function eskidenUyarla(string $q): array
    {
        $r = Search::run($q);
        $terms = $r['terms'] ?? [];
        $araclar = [];
        foreach ($r['results'] as $t) {
            $araclar[] = ['baslik' => (string) $t['name'], 'url' => '/araclar/' . $t['slug'], 'ozet' => (string) ($t['short_desc'] ?? ''),
                'ust' => (string) ($t['category_name'] ?? ''), 'grup' => 'araclar', 'kaynak' => 'arac', 'vurgu' => $terms];
        }
        $sayfalar = [];
        foreach ($r['pages'] as $p) {
            $sayfalar[] = ['baslik' => (string) $p['name'], 'url' => (string) $p['url'], 'ozet' => '', 'ust' => '', 'grup' => 'sayfalar', 'kaynak' => 'sayfa', 'vurgu' => $terms];
        }
        foreach ($r['categories'] as $c) {
            $sayfalar[] = ['baslik' => (string) $c['name'], 'url' => '/kategori/' . $c['slug'], 'ozet' => '', 'ust' => 'Kategori', 'grup' => 'sayfalar', 'kaynak' => 'kategori', 'vurgu' => $terms];
        }
        $gruplar = [];
        if ($araclar) {
            $gruplar[] = ['kod' => 'araclar', 'ad' => 'Araçlar', 'ogeler' => $araclar, 'toplam' => count($araclar), 'kart' => null];
        }
        if ($sayfalar) {
            $gruplar[] = ['kod' => 'sayfalar', 'ad' => 'Oranlar ve sayfalar', 'ogeler' => $sayfalar, 'toplam' => count($sayfalar), 'kart' => null];
        }
        return ['q' => $q, 'tur' => 'metin', 'en_iyi' => $araclar[0] ?? null, 'gruplar' => $gruplar, 'oneri' => $r['suggestion'] ?? null,
            'yonlendir' => null, 'terimler' => $terms];
    }
}
