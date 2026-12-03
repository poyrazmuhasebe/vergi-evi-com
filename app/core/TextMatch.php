<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Ortak akıllı metin eşleştirme çekirdeği (site araması + bölüm içi liste süzgeçleri).
 * Birebir JS karşılığı: assets/js/textmatch.js (window.TextMatch). Kural değişikliği iki dosyada birlikte yapılır ve
 * dev/tests/textmatch-vectors.json vektörleri (PHP: dev/tests/textmatch.php, JS: dev/textmatch-test.html) güncellenir.
 *
 * - fold(): Türkçe küçük harf (İ→i, I→ı) + katlama (ı→i, ğ→g, ü→u, ş→s, ö→o, ç→c, â/î/û…) + noktalama temizliği; "4/B" → "4b".
 * - words()/tokens(): tireli sözcükte 4+ harfli parçalar ve birleşik biçim ("Bağ-Kur" → bagkur, "e-Arşiv" → arsiv, earsiv);
 *   rakamdan sonra gelmeyen eğik çizgi sözcük ayırır ("SGK/Bağ-Kur").
 * - Kelime eşleşme puanı: tam 1.0, kök 0.9 (stemKey: hafif Türkçe ek kırpma, kök ≥ minStem), önek 0.8 ("taksit" → taksitlendirme),
 *   ters önek 0.7 ("brüte" → brüt), yazım hatası 0.5/0.4 (levenshtein ≤1, 7+ harfte ≤2; yalnız başka eşleşme yoksa).
 *   Eş anlamlı öbekten gelen alternatifler ×0.75.
 * - score()/filter(): satır alanları [metin, ağırlık] listesi; birim puanı = en iyi alan × ağırlık; çok kelimeli terimin tüm
 *   kelimeleri aynı alanda olmalı. Mod "and" (varsayılan: tüm zorunlu terimler) veya "or" (gevşek: en az biri; tümünü
 *   karşılayanlar önce).
 */
final class TextMatch
{
    public const MAX_QUERY = 80;
    public const SYN_FACTOR = 0.75;

    /** Sorguda tek başına anlam taşımayan kelimeler (katlanmış). Yalnız bunlardan oluşan sorguda korunur. */
    public const STOP = ['ve', 'ile', 'icin', 'nasil', 'ne', 'kac', 'mi', 'mu', 'nedir', 'neden', 'bir', 'bu', 'da', 'de',
        'en', 'gore', 'olan', 'hangi', 'veya', 'ya', 'ki', 'ama', 'gibi'];

    /** Ek kırpma listesi (katlanmış biçim, uzundan kısaya). */
    public const SUFFIXES = ['lendirmesi', 'landirmasi', 'lendirme', 'landirma', 'lestirme', 'lastirma', 'lemesi', 'lamasi',
        'leme', 'lama', 'lari', 'leri', 'sinin', 'sunun', 'ndan', 'nden', 'lik', 'luk', 'lar', 'ler', 'nin', 'nun', 'dan',
        'den', 'tan', 'ten', 'si', 'su', 'in', 'un', 'da', 'de', 'ta', 'te', 'yi', 'yu', 'ya', 'ye', 'i', 'u', 'a', 'e'];

    private const FOLD_MAP = [
        'ı' => 'i', 'ğ' => 'g', 'ü' => 'u', 'ş' => 's', 'ö' => 'o', 'ç' => 'c', 'â' => 'a', 'î' => 'i', 'û' => 'u',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'á' => 'a', 'à' => 'a', 'ä' => 'a', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
        "\u{0307}" => '',
    ];

    private const DEFAULTS = ['prefix' => true, 'typo' => true, 'numeric' => null, 'minStem' => 4, 'mode' => 'and',
        'stop' => self::STOP, 'generic' => [], 'maxQuery' => self::MAX_QUERY, 'keepOrder' => false, 'shortPrefix' => []];

    /** Vurgu için sözcük deseni: harf/rakam dizileri; tire, eğik çizgi ve noktayla bağlı parçalar tek sözcük ("Bağ-Kur", "4/B", "A.Ş"). */
    private const WORD_RE = '/[\p{L}\p{N}]+(?:[\-\/.][\p{L}\p{N}]+)*/u';
    private const CACHE_MAX = 20000;

    /** @var array<string, array> eş anlamlı sözlük önbelleği (grup listesi imzası => harita) */
    private static array $synCache = [];
    /** @var array<string, string> stem() önbelleği */
    private static array $stemCache = [];
    /** @var array<string, string> stemKey() önbelleği */
    private static array $keyCache = [];
    /** @var array<string, list<string>> tokens() önbelleği */
    private static array $tokCache = [];

    // ---------------------------------------------------------------- ortak sözlük ve kişisel veri biçimi

    /** @var array<string, list<list<string>>>|null app/data/es_anlamlilar.php (istek içi) */
    private static ?array $esAnlamlilar = null;

    /**
     * Ortak eş anlamlı sözlüğün (app/data/es_anlamlilar.php) istenen bölümleri, sırayla birleştirilmiş grup listesi.
     * Tek bölüm istenince dosyadaki liste aynen döner. Bilinmeyen bölüm hata verir (yazım yanlışı sessizce boş sözlük olmasın).
     * @return list<list<string>>
     */
    public static function esAnlamlilar(string ...$bolumler): array
    {
        self::$esAnlamlilar ??= require APP_PATH . '/data/es_anlamlilar.php';
        $out = [];
        foreach ($bolumler as $b) {
            if (!isset(self::$esAnlamlilar[$b])) {
                throw new \InvalidArgumentException('Bilinmeyen eş anlamlı bölümü: ' . $b);
            }
            array_push($out, ...self::$esAnlamlilar[$b]);
        }
        return $out;
    }

    /** Sözlük dosyasının tazelik imzası (önbellek imzalarına katılır). */
    public static function esAnlamlilarImza(): string
    {
        $f = APP_PATH . '/data/es_anlamlilar.php';
        return (string) @filemtime($f) . '-' . (string) @filesize($f);
    }

    /**
     * Kişisel veri biçimli girdi mi: 11 hane (TCKN), 10 hane (VKN), TR + 24 hane (IBAN; boşluklu yazım dahil).
     * Böyle bir değer adres parametresinden (?ara=, ?q=) arama kutusuna doldurulmaz, aranmaz ve kaydedilmez
     * (docs/planlar/site-arama.md, Kararlar 2). JS karşılığı: assets/js/tablo-suzgec.js kisisel().
     * @return 'tckn'|'vkn'|'iban'|null
     */
    public static function kisiselVeri(string $s): ?string
    {
        $d = preg_replace('/[\s.\-]+/u', '', trim($s)) ?? '';
        if (preg_match('/^TR\d{24}$/i', $d)) {
            return 'iban';
        }
        if (preg_match('/^\d{11}$/', $d)) {
            return 'tckn';
        }
        return preg_match('/^\d{10}$/', $d) ? 'vkn' : null;
    }

    /**
     * Liste süzgeçlerinin adres sorgusu: ?q= (form) varsa o; yoksa site aramasının derin bağlantısı ?ara= — kişisel veri
     * biçimindeyse (kisiselVeri) boş. Kırpılmış ve $max karaktere kısaltılmış; dizi/eksik değer ''.
     */
    public static function adresSorgusu(mixed $q, mixed $ara, int $max = self::MAX_QUERY): string
    {
        if (is_string($q)) {
            return mb_substr(trim($q), 0, $max);
        }
        if (!is_string($ara)) {
            return '';
        }
        $ara = mb_substr(trim($ara), 0, $max);
        return self::kisiselVeri($ara) === null ? $ara : '';
    }

    // ---------------------------------------------------------------- metin işleme

    /** Türkçe küçük harf + katlama + noktalama temizliği. "Bağ-Kur İŞÇİ 4/B" → "bag kur isci 4b" */
    public static function fold(string $s): string
    {
        $s = str_replace(['İ', 'I'], ['i', 'ı'], $s);
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, self::FOLD_MAP);
        $s = (string) preg_replace('/(\d)\s*[\/\-]\s*([a-z])(?![a-z])/', '$1$2', $s);
        $s = (string) preg_replace('/[^a-z0-9]+/', ' ', $s);
        return trim($s);
    }

    /** Türkçe küçük harf (katlamasız): kullanıcıya gösterilen öneri biçimi. */
    public static function lower(string $s): string
    {
        return mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $s), 'UTF-8');
    }

    /**
     * Ham metni sözcüklere böler; her sözcük için token listesi (parçalar + tireli sözcükte birleşik biçim).
     * @return list<list<string>>
     */
    public static function words(string $text): array
    {
        $out = [];
        // Rakamdan sonra gelmeyen eğik çizgi sözcük ayırır ("SGK/Bağ-Kur" → SGK, Bağ-Kur); "4/B" birleşik kalır.
        $text = self::splitText($text);
        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $raw) {
            $parts = array_values(array_filter(explode(' ', self::fold($raw)), static fn ($p) => $p !== ''));
            if (!$parts) {
                continue;
            }
            // Tireli sözcükte kısa parçalar ("Bağ-Kur" → bag, kur) tek başına alınmaz; birleşik biçim (bagkur) ve 4+ harfli
            // parçalar ("e-Arşiv" → arsiv) alınır. Böylece "kur farkı" Bağ-Kur'a eşleşmez.
            // Tek parçalı sözcükte tek harf atılır, tek haneli rakam kalır ("9 Eylül" → 9).
            $tokens = count($parts) > 1
                ? array_values(array_filter($parts, static fn ($p) => strlen($p) >= 4))
                : array_values(array_filter($parts, static fn ($p) => strlen($p) >= 2 || ctype_digit($p)));
            if (count($parts) > 1 && count($parts) <= 3) {
                $joined = implode('', $parts);
                if (strlen($joined) >= 2) {
                    $tokens[] = $joined;
                }
            }
            if ($tokens) {
                $out[] = array_values(array_unique($tokens));
            }
        }
        return $out;
    }

    /**
     * Sözcük ayırma ön işlemi: rakamdan sonra gelmeyen eğik çizgi ("SGK/Bağ-Kur" → SGK Bağ-Kur; "4/B" kalır) ve en az iki harften
     * sonra harfle devam eden nokta ("Ltd.Şti." → Ltd Şti.) sözcük ayırır. Tek harf + nokta dizileri ("A.Ş.", "T.C.") bitişik kalır
     * ve birleşik token üretir (as, tc).
     */
    private static function splitText(string $text): string
    {
        $text = (string) preg_replace('#(?<!\d)/#u', ' ', $text);
        return (string) preg_replace('/(?<=\p{L}\p{L})\.(?=\p{L})/u', ' ', $text);
    }

    /** @return list<string> normalleştirilmiş benzersiz tokenlar (ilk geçiş sırasıyla; önbellekli) */
    public static function tokens(string $text): array
    {
        if (isset(self::$tokCache[$text])) {
            return self::$tokCache[$text];
        }
        $all = [];
        foreach (self::words($text) as $w) {
            foreach ($w as $t) {
                $all[$t] = true;
            }
        }
        if (count(self::$tokCache) >= self::CACHE_MAX) {
            self::$tokCache = [];
        }
        return self::$tokCache[$text] = array_map('strval', array_keys($all));
    }

    /** Hafif Türkçe kök: yaygın ekleri en fazla iki tur kırpar (kök en az 3, tek harfli ekte 4 harf kalır). Rakamlı token değişmez. */
    public static function stem(string $t): string
    {
        if (!isset(self::$stemCache[$t])) {
            if (count(self::$stemCache) >= self::CACHE_MAX) {
                self::$stemCache = [];
            }
            self::$stemCache[$t] = self::strip($t, 4);
        }
        return self::$stemCache[$t];
    }

    /**
     * Eşleştirme kökü: stem() ile aynı, ancak tek harfli (ünlü) ek yalnız en az 5 harf kalıyorsa kırpılır. Böylece ünlüyle
     * biten 4 harfli kökler çakışmaz ("baskı" → baski, "başka" → baska; stem() ikisini de "bask" yapar), "vergileri" ile
     * "vergisi" yine aynı köke (vergi) düşer. TextMatch puanlaması, vurgusu ve önerisi bunu kullanır; Search stem() ile sürer.
     */
    public static function stemKey(string $t): string
    {
        if (!isset(self::$keyCache[$t])) {
            if (count(self::$keyCache) >= self::CACHE_MAX) {
                self::$keyCache = [];
            }
            self::$keyCache[$t] = self::strip($t, 5);
        }
        return self::$keyCache[$t];
    }

    /** Ek kırpma (en çok iki tur); $minVowel: tek harfli ek kırpıldıktan sonra kalması gereken en az harf. Rakamlı token değişmez. */
    private static function strip(string $t, int $minVowel): string
    {
        if (preg_match('/\d/', $t)) {
            return $t;
        }
        for ($pass = 0; $pass < 2; $pass++) {
            $changed = false;
            foreach (self::SUFFIXES as $suf) {
                $sl = strlen($suf);
                if (strlen($t) - $sl >= ($sl === 1 ? $minVowel : 3) && str_ends_with($t, $suf)) {
                    $t = substr($t, 0, -$sl);
                    $changed = true;
                    break;
                }
            }
            if (!$changed) {
                break;
            }
        }
        return $t;
    }
    /**
     * Kök eşleşmesine izin: kök en az $minStem harf; bir eksik uzunluktaki kökte yalnız ünsüzle başlayan ek kırpıldıysa
     * ("netten" → net, "kodları" → kod). "altın" → "alt" gibi ünlüyle başlayan ek kırpımları yanlış eşleşme üretir.
     */
    public static function stemUsable(string $w, string $st, int $minStem = 4): bool
    {
        $sl = strlen($st);
        if ($sl >= $minStem) {
            return true;
        }
        return $sl === $minStem - 1 && $sl >= 1 && $st !== $w && !in_array($w[$sl] ?? 'a', ['a', 'e', 'i', 'u', 'o'], true);
    }

    /** Yazım hatası toleransı (levenshtein üst sınırı): 7+ harfte 2, aksi 1. */
    public static function typoMax(int $len): int
    {
        return $len >= 7 ? 2 : 1;
    }

    // ---------------------------------------------------------------- eş anlamlılar

    /**
     * Grup listesinden arama haritası. Her grup içindeki terimler birbirinin yerine aranır; çok kelimeli terimler sorguda
     * öbek olarak tanınır, birleşik yazımları da ("bag kur" → "bagkur").
     * @param list<list<string>> $groups
     * @return array{terms: array<string, int[]>, stems: array<string, int[]>, groups: array<int, string[]>, maxWords: int}
     */
    public static function synonymMap(array $groups): array
    {
        $key = md5(serialize($groups));
        if (isset(self::$synCache[$key])) {
            return self::$synCache[$key];
        }
        $terms = [];
        $stems = [];
        $stemLen = [];
        $out = [];
        $max = 1;
        foreach (array_values($groups) as $gi => $group) {
            foreach ($group as $term) {
                $n = self::fold((string) $term);
                if ($n === '') {
                    continue;
                }
                $out[$gi][] = $n;
                $terms[$n][] = $gi;
                $wc = substr_count($n, ' ') + 1;
                $max = max($max, $wc);
                if ($wc === 1) {
                    $stems[self::stem($n)][] = $gi;
                    // Kök üzerinden eş anlamlı yalnız çekimli biçimde (sorgu sözcüğü terimden kısa değil: "kıdemi" → kıdem);
                    // "gün" → "gündelik" (kök "gun") gibi kısaltma kaymaları eş anlamlı grubunu tetiklemesin
                    $stemLen[self::stem($n)][$gi] = min($stemLen[self::stem($n)][$gi] ?? PHP_INT_MAX, strlen($n));
                }
                if ($wc > 1) {
                    $terms[str_replace(' ', '', $n)][] = $gi;
                }
            }
        }
        foreach ($out as $gi => $g) {
            $out[$gi] = array_values(array_unique($g));
        }
        if (count(self::$synCache) > 16) {
            self::$synCache = [];
        }
        return self::$synCache[$key] = ['terms' => $terms, 'stems' => $stems, 'stemLen' => $stemLen, 'groups' => $out, 'maxWords' => $max];
    }

    // ---------------------------------------------------------------- sorgu çözümleme

    /**
     * Sorguyu terim birimlerine çevirir.
     * Dönüş: ['units' => [['label' => katlanmış metin, 'alts' => [[kelimeler[], katsayı], …], 'required' => bool], …],
     *         'phrase' => zorunlu birimlerin etiketleri, 'opts' => birleşik seçenekler].
     * Seçenekler: prefix (true | 'last' | false), typo (bool), numeric (callable|null: fn(string $rakam, string $alanMetni,
     * int $alanSirasi): bool|float|null — null varsayılan kural), minStem (4), mode ('and' | 'or'), stop (durak kelimeler),
     * generic (zorunlu sayılmayan genel kelimeler; sorgu yalnız bunlardansa 'allGeneric' → filter tüm satırlar), maxQuery (80), keepOrder (filter: sıralamadan yalnız süz),
     * shortPrefix (alan sırası listesi, varsayılan []: 2 harfli harf sorgusunun yalnız bu alanlarda sözcük başı önek eşleşmesi,
     * puan 0.6 — "kd" → KDV; önek izinli birimde; ad/anahtar kelime gibi kısa alanlara verilir, uzun metinlere verilmez).
     * @param list<list<string>> $synonyms
     */
    public static function compile(string $query, array $synonyms = [], array $opts = []): array
    {
        $opts = array_replace(self::DEFAULTS, $opts);
        $q = mb_substr(trim($query), 0, (int) $opts['maxQuery']);
        $stop = $opts['stop'];
        $generic = $opts['generic'];
        $items = [];
        foreach (preg_split('/\s+/u', $q) ?: [] as $raw) {
            $parts = array_values(array_filter(explode(' ', self::fold($raw)), static fn ($p) => $p !== ''));
            if (!$parts) {
                continue;
            }
            $words = array_values(array_filter($parts, static fn ($p) => strlen($p) >= 2 || ctype_digit($p)));
            $joined = count($parts) > 1 ? implode('', $parts) : null;
            if (!$words && $joined === null) {
                continue;
            }
            $items[] = ['text' => implode(' ', $parts), 'words' => $words ?: [$joined], 'joined' => $joined];
        }
        // Yalnız durak kelimelerinden oluşmayan sorgularda durak kelimeleri at
        $nonStop = array_values(array_filter($items, static fn ($it) => !($it['joined'] === null && count($it['words']) === 1 && in_array($it['words'][0], $stop, true))));
        if ($nonStop) {
            $items = $nonStop;
        }
        $syn = self::synonymMap($synonyms);
        $units = [];
        $n = count($items);
        for ($i = 0; $i < $n;) {
            // Çok kelimeli eş anlamlı öbeği (en uzun önce)
            for ($len = min($syn['maxWords'], $n - $i); $len >= 2; $len--) {
                $phrase = implode(' ', array_map(static fn ($it) => $it['text'], array_slice($items, $i, $len)));
                if (isset($syn['terms'][$phrase])) {
                    $alts = [[explode(' ', $phrase), 1.0]];
                    foreach ($syn['terms'][$phrase] as $gi) {
                        foreach ($syn['groups'][$gi] as $term) {
                            $alts[] = [explode(' ', $term), $term === $phrase ? 1.0 : self::SYN_FACTOR];
                            if (str_contains($term, ' ')) {
                                $alts[] = [[str_replace(' ', '', $term)], $term === $phrase ? 1.0 : self::SYN_FACTOR];
                            }
                        }
                    }
                    $units[] = ['label' => $phrase, 'alts' => self::dedupeAlts($alts), 'required' => true];
                    $i += $len;
                    continue 2;
                }
            }
            $it = $items[$i];
            $alts = [];
            if ($it['joined'] !== null) {
                $alts[] = [[$it['joined']], 1.0];
            }
            $alts[] = [$it['words'], 1.0];
            $key = $it['joined'] ?? $it['text'];
            $gis = $syn['terms'][$key] ?? $syn['terms'][$it['text']] ?? null;
            if ($gis === null && count($it['words']) === 1) {
                $st = self::stem($it['words'][0]);
                $wl = strlen($it['words'][0]);
                $gis = array_values(array_filter($syn['stems'][$st] ?? [], static fn ($gi) => $wl >= ($syn['stemLen'][$st][$gi] ?? 0)));
            }
            $gis ??= [];
            foreach (array_unique($gis) as $gi) {
                foreach ($syn['groups'][$gi] as $term) {
                    $alts[] = [explode(' ', $term), self::SYN_FACTOR];
                    if (str_contains($term, ' ')) {
                        $alts[] = [[str_replace(' ', '', $term)], self::SYN_FACTOR];
                    }
                }
            }
            $isGeneric = $it['joined'] === null && count($it['words']) === 1
                && (in_array($it['words'][0], $generic, true) || in_array($it['words'][0], $stop, true));
            $units[] = ['label' => $it['text'], 'alts' => self::dedupeAlts($alts), 'required' => !$isGeneric];
            $i++;
        }
        // Sorgu yalnız genel (generic) sözcüklerden oluşuyorsa: filter() tüm satırları döndürür ("kodu", "telefon numarası")
        $allGeneric = $units !== [] && $generic !== [] && !array_filter($units, static fn ($u) => $u['required'] || !in_array($u['label'], $generic, true));
        if ($units && !array_filter($units, static fn ($u) => $u['required'])) {
            foreach ($units as &$u) {
                $u['required'] = true;
            }
            unset($u);
        }
        $phrase = implode(' ', array_map(static fn ($u) => $u['label'], array_filter($units, static fn ($u) => $u['required'])));
        return ['units' => $units, 'phrase' => $phrase, 'opts' => $opts, 'allGeneric' => $allGeneric];
    }

    private static function dedupeAlts(array $alts): array
    {
        $seen = [];
        foreach ($alts as [$words, $f]) {
            $k = implode(' ', $words);
            if (!isset($seen[$k]) || $seen[$k][1] < $f) {
                $seen[$k] = [$words, $f];
            }
        }
        return array_values($seen);
    }

    /** @return list<string> derlenmiş sorgunun aranan terimleri (vurgu için): tek kelime ya da çok kelimeli öbek ("alt isveren") */
    public static function terms(array $compiled): array
    {
        $terms = [];
        foreach ($compiled['units'] ?? [] as $u) {
            foreach ($u['alts'] as [$words]) {
                $terms[implode(' ', array_map('strval', $words))] = true;
            }
        }
        return array_map('strval', array_keys($terms));
    }

    // ---------------------------------------------------------------- puanlama

    /** Alanları eşleştirmeye hazırlar: [tokenlar, katlanmış metin, ağırlık, ham metin]. */
    private static function prepare(array $fields): array
    {
        $out = [];
        foreach (array_values($fields) as $f) {
            $text = (string) ($f[0] ?? '');
            $out[] = ['toks' => self::tokens($text), 'fold' => ' ' . self::fold($text) . ' ', 'w' => (float) ($f[1] ?? 1), 'raw' => $text];
        }
        return $out;
    }

    /** Bir kelimenin bir alandaki en iyi (bulanık olmayan) eşleşme puanı. */
    private static function wordScore(string $w, array $field, int $fi, bool $allowPrefix, array $opts): float
    {
        if (ctype_digit($w) && is_callable($opts['numeric'])) {
            $r = ($opts['numeric'])($w, $field['raw'], $fi);
            if ($r !== null) {
                return $r === true ? 1.0 : ($r === false ? 0.0 : max(0.0, (float) $r));
            }
        }
        $len = strlen($w);
        $hasDigit = preg_match('/\d/', $w) === 1;
        $st = self::stemKey($w);
        $stUse = !$hasDigit && self::stemUsable($w, $st, (int) $opts['minStem']);
        // 2 harfli sorgu: yalnız izinli (kısa) alanlarda sözcük başı önek
        $shortPrefix = $allowPrefix && $len === 2 && !$hasDigit && in_array($fi, (array) $opts['shortPrefix'], true);
        $best = 0.0;
        foreach ($field['toks'] as $tok) {
            if ($tok === $w) {
                return 1.0;
            }
            $tl = strlen($tok);
            if ($stUse && $best < 0.9 && ($tok === $st || self::stemKey($tok) === $st)) {
                $best = 0.9;
            }
            if ($allowPrefix && $len >= 3 && $tl > $len && $best < 0.8 && str_starts_with($tok, $w)) {
                $best = 0.8;
            }
            if ($shortPrefix && $tl > 2 && $best < 0.6 && str_starts_with($tok, $w)) {
                $best = 0.6;
            }
            if (!$hasDigit && $len >= 3 && $tl < $len && $tl >= max(3, $len - 3) && $best < 0.7 && str_starts_with($w, $tok)
                && ($tl >= 4 || $len === 4 || ($tok === $st && $stUse))) {
                $best = 0.7;
            }
        }
        return $best;
    }

    /** Yazım hatası puanı (0.5 / 0.4) ya da 0. */
    private static function typoScore(string $w, array $field): float
    {
        $len = strlen($w);
        if ($len < 4 || preg_match('/\d/', $w)) {
            return 0.0;
        }
        $maxD = self::typoMax($len);
        $best = 0.0;
        foreach ($field['toks'] as $tok) {
            $tl = strlen($tok);
            if ($tl < 3 || abs($tl - $len) > $maxD) {
                continue;
            }
            $d = levenshtein($w, $tok);
            if ($d <= $maxD) {
                $best = max($best, $d === 1 ? 0.5 : 0.4);
            }
        }
        return $best;
    }

    /**
     * Bir satırın ayrıntılı puanı. $typoAllowed: null → yazım hatası, kelimenin bu satırda başka eşleşmesi yoksa;
     * dizi → yalnız listedeki kelimelere (filter: tüm listede başka eşleşmesi olmayanlar).
     * @return array{score: float, all: bool, matched: int, fuzzy: bool}
     */
    private static function scoreRow(array $compiled, array $prep, ?array $typoAllowed): array
    {
        $opts = $compiled['opts'] ?? self::DEFAULTS;
        $units = $compiled['units'] ?? [];
        $none = ['score' => 0.0, 'all' => false, 'matched' => 0, 'fuzzy' => false];
        if (!$units || !$prep) {
            return $none;
        }
        $lastUnit = array_key_last($units);
        $sum = 0.0;
        $matchedReq = 0;
        $nReq = 0;
        $fuzzyAny = false;
        foreach ($units as $ui => $u) {
            $allowPrefix = $opts['prefix'] === true || ($opts['prefix'] === 'last' && $ui === $lastUnit);
            $best = 0.0;
            $bestFuzzy = false;
            foreach ($u['alts'] as [$words, $factor]) {
                // kelime × alan puanları
                $per = [];
                foreach ($words as $wi => $w) {
                    $w = (string) $w;
                    $row = [];
                    $any = false;
                    foreach ($prep as $fi => $field) {
                        $row[$fi] = self::wordScore($w, $field, $fi, $allowPrefix, $opts);
                        $any = $any || $row[$fi] > 0;
                    }
                    $fz = false;
                    if (!$any && $opts['typo'] && ($typoAllowed === null || isset($typoAllowed[$w]))) {
                        foreach ($prep as $fi => $field) {
                            $row[$fi] = self::typoScore($w, $field);
                        }
                        $fz = true;
                    }
                    $per[$wi] = [$row, $fz];
                }
                foreach ($prep as $fi => $field) {
                    $s = PHP_FLOAT_MAX;
                    $fuzzy = false;
                    foreach ($per as [$row, $fz]) {
                        $s = min($s, $row[$fi]);
                        $fuzzy = $fuzzy || $fz;
                    }
                    if ($s <= 0 || $s === PHP_FLOAT_MAX) {
                        continue;
                    }
                    $v = $s * $field['w'] * (float) $factor;
                    if ($v > $best) {
                        $best = $v;
                        $bestFuzzy = $fuzzy;
                    }
                }
            }
            if ($u['required']) {
                $nReq++;
                if ($best > 0) {
                    $matchedReq++;
                    $sum += $best;
                    $fuzzyAny = $fuzzyAny || $bestFuzzy;
                }
            } elseif ($best > 0) {
                $sum += $best * 0.3;
            }
        }
        $all = $matchedReq === $nReq;
        if ($matchedReq === 0 || ($opts['mode'] !== 'or' && !$all)) {
            return $none;
        }
        // Tam ifade: bir alan sorgunun zorunlu kısmını sözcük sırasıyla içeriyor (çok birimli sorguda)
        $phrase = (string) ($compiled['phrase'] ?? '');
        if ($nReq > 1 && $phrase !== '') {
            $pb = 0.0;
            foreach ($prep as $field) {
                if (str_contains($field['fold'], ' ' . $phrase . ' ')) {
                    $pb = max($pb, $field['w'] * 0.5);
                }
            }
            $sum += $pb;
        }
        return ['score' => round($sum, 3), 'all' => $all, 'matched' => $matchedReq, 'fuzzy' => $fuzzyAny];
    }

    /**
     * Bir satırın puanı; 0 = eşleşmez. $fields: [[metin, ağırlık], …] (ağırlık yoksa 1).
     * "or" modunda tüm terimleri karşılamayan satır da puan alır (filter() onları arkaya koyar).
     */
    public static function score(array $compiled, array $fields): float
    {
        return self::scoreRow($compiled, self::prepare($fields), null)['score'];
    }

    /**
     * Satırları sorguya göre süzer ve puana göre sıralar (eşit puanda özgün sıra korunur; "or" modunda tüm terimleri
     * karşılayanlar önce). Boş sorguda satırlar olduğu gibi döner. Yazım hatası yalnız listede başka hiçbir eşleşmesi
     * olmayan kelimeye uygulanır. $fieldsOf: fn($satir, $anahtar): [[metin, ağırlık], …].
     * @return list<mixed>
     */
    public static function filter(array $rows, string $q, callable $fieldsOf, array $synonyms = [], array $opts = []): array
    {
        $c = self::compile($q, $synonyms, $opts);
        if (!$c['units'] || $c['allGeneric']) {
            return array_values($rows);
        }
        $prep = [];
        foreach ($rows as $k => $r) {
            $prep[] = [$r, self::prepare($fieldsOf($r, $k))];
        }
        // Yazım hatası adayları: hiçbir satırda (bulanık olmayan) eşleşmesi bulunmayan kelimeler
        $typoAllowed = [];
        if ($c['opts']['typo']) {
            $lastUnit = array_key_last($c['units']);
            foreach ($c['units'] as $ui => $u) {
                $allowPrefix = $c['opts']['prefix'] === true || ($c['opts']['prefix'] === 'last' && $ui === $lastUnit);
                foreach ($u['alts'] as [$words]) {
                    foreach ($words as $w) {
                        $w = (string) $w;
                        if (isset($typoAllowed[$w]) || strlen($w) < 4 || preg_match('/\d/', $w)) {
                            continue;
                        }
                        $found = false;
                        foreach ($prep as [, $fields]) {
                            foreach ($fields as $fi => $field) {
                                if (self::wordScore($w, $field, $fi, $allowPrefix, $c['opts']) > 0) {
                                    $found = true;
                                    break 2;
                                }
                            }
                        }
                        $typoAllowed[$w] = !$found;
                    }
                }
            }
            $typoAllowed = array_filter($typoAllowed);
        }
        $hits = [];
        foreach ($prep as $i => [$r, $fields]) {
            $res = self::scoreRow($c, $fields, $typoAllowed);
            if ($res['score'] > 0) {
                $hits[] = [$i, $res['all'] ? 1 : 0, $res['score'], $r];
            }
        }
        if (!$c['opts']['keepOrder']) {
            usort($hits, static fn ($a, $b) => [$b[1], $b[2], $a[0]] <=> [$a[1], $a[2], $b[0]]);
        }
        return array_map(static fn ($h) => $h[3], $hits);
    }

    // ---------------------------------------------------------------- öneri

    /**
     * En yakın token (levenshtein ≤ $maxD; eşitlikte kısa olan). $map: token => gösterim biçimi.
     * @return array{0: string, 1: string, 2: int}|null [token, gösterim, uzaklık]
     */
    public static function closest(string $n, iterable $map, int $maxD): ?array
    {
        $best = null;
        $bestD = PHP_INT_MAX;
        foreach ($map as $tok => $surface) {
            $tok = (string) $tok;
            if (abs(strlen($tok) - strlen($n)) > $maxD) {
                continue;
            }
            $d = levenshtein($n, $tok);
            if ($d < $bestD || ($d === $bestD && $best !== null && strlen($tok) < strlen($best[0]))) {
                $bestD = $d;
                $best = [$tok, (string) $surface];
            }
        }
        return $best !== null && $bestD <= $maxD ? [$best[0], $best[1], $bestD] : null;
    }

    /** Gösterim biçimi: Türkçe küçük harf, harf/rakam/tire/eğik çizgi dışı karakterler atılmış. */
    public static function surface(string $raw): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N}\-\/]+/u', '', self::lower($raw)), '-/');
    }

    /**
     * "Bunu mu demek istediniz?": sorgudaki her kelimeyi, sözlükte karşılığı (tam, kök, önek) yoksa en yakın sözlük
     * kelimesiyle değiştirir. Öneri kaynak sözcüğün özgün yazımıyla (Türkçe küçük harf) döner: aynı token hem katlanmış hem
     * Türkçe karakterli geçiyorsa Türkçe yazım seçilir; tireli/eğik çizgili sözcüklerde parçanın kendi yazımı.
     * $vocabulary: metinler (ad, anahtar kelime…); $opts['known']: yalnız "bilinen" sayılan, öneri adayı olmayan metinler
     * (katlanmış arama sözcükleri). Aday ile sorgu kelimesinin bigram benzerliği > 0,5 olmalı. Değişiklik yoksa null.
     */
    public static function suggest(string $q, iterable $vocabulary, array $opts = []): ?string
    {
        $stop = $opts['stop'] ?? self::STOP;
        $map = [];
        foreach ($vocabulary as $text) {
            foreach (preg_split('/\s+/u', trim(self::splitText((string) $text))) ?: [] as $raw) {
                $ws = self::words($raw);
                if (!$ws) {
                    continue;
                }
                $cands = [self::surface($raw)];
                foreach (preg_split('/[\-\/.]+/u', $raw) ?: [] as $part) {
                    $cands[] = self::surface($part);
                }
                foreach ($ws[0] as $tok) {
                    $tok = (string) $tok;
                    $sf = $tok;
                    foreach ($cands as $c) {
                        if ($c !== '' && str_replace(' ', '', self::fold($c)) === $tok) {
                            $sf = $c;
                            break;
                        }
                    }
                    if (!isset($map[$tok]) || ($map[$tok] === $tok && $sf !== $tok)) {
                        $map[$tok] = $sf;
                    }
                }
            }
        }
        if (!$map) {
            return null;
        }
        // Yalnız bilinen sayılan (öneri adayı olmayan) sözlük: ör. katlanmış arama sözcükleri ("isten cikardi")
        $bilinen = $map;
        foreach ($opts['known'] ?? [] as $text) {
            foreach (self::tokens((string) $text) as $t) {
                $bilinen[$t] ??= $t;
            }
        }
        $out = [];
        $changed = false;
        foreach (preg_split('/\s+/u', trim(mb_substr($q, 0, self::MAX_QUERY))) ?: [] as $raw) {
            $n = self::fold($raw);
            if ($n === '' || str_contains($n, ' ') || strlen($n) < 3 || in_array($n, $stop, true) || preg_match('/\d/', $n)) {
                $out[] = self::lower($raw);
                continue;
            }
            $st = self::stemKey($n);
            $known = isset($bilinen[$n]);
            foreach ($known ? [] : $bilinen as $tok => $_) {
                $tok = (string) $tok;
                if ($tok === $st || str_starts_with($tok, $n) || self::stemKey($tok) === $st) {
                    $known = true;
                    break;
                }
            }
            // Aday: bigram benzerliği (Dice) en az 0,5 ve kullanıcının yazdığından en çok 1 harf kısa ("hamile" → "hale" önerilmez;
            // ünlüleri atlanmış "bşktaş" → beşiktaş önerilir)
            $hit = $known ? null : self::closest($n, array_filter($map, static fn ($sf, $tok): bool => strlen((string) $tok) >= strlen($n) - 1 && self::dice($n, (string) $tok) >= 0.5, ARRAY_FILTER_USE_BOTH),
                max(1, min(3, intdiv(strlen($n), 3))));
            if ($hit !== null) {
                $out[] = $hit[1];
                $changed = true;
            } else {
                $out[] = self::lower($raw);
            }
        }
        return $changed ? implode(' ', $out) : null;
    }

    /** Bigram (ikili harf) Dice benzerliği, 0–1 (katlanmış ASCII metin). */
    public static function dice(string $a, string $b): float
    {
        if (strlen($a) < 2 || strlen($b) < 2) {
            return $a === $b ? 1.0 : 0.0;
        }
        $ga = [];
        for ($i = 0, $n = strlen($a) - 1; $i < $n; $i++) {
            $g = substr($a, $i, 2);
            $ga[$g] = ($ga[$g] ?? 0) + 1;
        }
        $ortak = 0;
        for ($i = 0, $n = strlen($b) - 1; $i < $n; $i++) {
            $g = substr($b, $i, 2);
            if (($ga[$g] ?? 0) > 0) {
                $ga[$g]--;
                $ortak++;
            }
        }
        return 2 * $ortak / (strlen($a) + strlen($b) - 2);
    }

    // ---------------------------------------------------------------- vurgu

    /** Vurguda bir metin tokenının bir terimle (bulanık olmayan) eşleşmesi: tam, önek (3+ harf), kök, ters önek. */
    private static function hlMatch(string $tok, string $t): bool
    {
        if ($tok === $t) {
            return true;
        }
        $len = strlen($t);
        $tl = strlen($tok);
        if ($len >= 3 && $tl > $len && str_starts_with($tok, $t)) {
            return true;
        }
        if (preg_match('/\d/', $t)) {
            return false;
        }
        $st = self::stemKey($t);
        $stUse = self::stemUsable($t, $st);
        if ($stUse && ($tok === $st || self::stemKey($tok) === $st)) {
            return true;
        }
        return $len >= 3 && $tl < $len && $tl >= max(3, $len - 3) && str_starts_with($t, $tok)
            && ($tl >= 4 || $len === 4 || ($tok === $st && $stUse));
    }

    /**
     * Metni [parça, işaretli mi] dizisine böler. Tek kelimelik terim: sözcüğün bir tokenı tam, önek, kök ya da ters önekle
     * eşleşirse işaretlenir; metinde böyle hiç eşleşmesi olmayan terim için yazım hatası (levenshtein) da sayılır.
     * Çok kelimeli terim (öbek, "alt isveren") yalnız ardışık sözcüklerde bütün olarak işaretlenir; kısa parçası tek başına
     * işaretlenmez. JS: TextMatch.highlightParts.
     * @param list<string> $terms
     * @return list<array{0: string, 1: bool}>
     */
    public static function highlightParts(string $text, array $terms): array
    {
        $singles = [];
        $phrases = [];
        foreach ($terms as $t) {
            $f = self::fold((string) $t);
            if ($f === '') {
                continue;
            }
            if (str_contains($f, ' ')) {
                $phrases[$f] = explode(' ', $f);
            } else {
                $singles[$f] = true;
            }
        }
        $singles = array_map('strval', array_keys($singles));
        if ((!$singles && !$phrases) || $text === '' || !preg_match_all(self::WORD_RE, $text, $m, PREG_OFFSET_CAPTURE)) {
            return $text === '' ? [] : [[$text, false]];
        }
        $list = $m[0];
        $n = count($list);
        $toks = [];
        foreach ($list as $i => [$word]) {
            $toks[$i] = self::tokens($word);
        }
        $on = array_fill(0, $n, false);
        $has = static function (array $tl, string $t): bool {
            foreach ($tl as $tok) {
                if (self::hlMatch((string) $tok, $t)) {
                    return true;
                }
            }
            return false;
        };
        foreach ($singles as $t) {
            $hit = false;
            foreach ($toks as $i => $tl) {
                if ($has($tl, $t)) {
                    $on[$i] = $hit = true;
                }
            }
            if ($hit || strlen($t) < 4 || preg_match('/\d/', $t)) {
                continue;
            }
            $maxD = self::typoMax(strlen($t));
            foreach ($toks as $i => $tl) {
                foreach ($tl as $tok) {
                    $tok = (string) $tok;
                    if (strlen($tok) >= 3 && abs(strlen($tok) - strlen($t)) <= $maxD && levenshtein($t, $tok) <= $maxD) {
                        $on[$i] = true;
                        break;
                    }
                }
            }
        }
        foreach ($phrases as $p) {
            $k = count($p);
            for ($i = 0; $i + $k <= $n; $i++) {
                $ok = true;
                for ($j = 0; $j < $k && $ok; $j++) {
                    $ok = $has($toks[$i + $j], $p[$j]);
                }
                if ($ok) {
                    for ($j = 0; $j < $k; $j++) {
                        $on[$i + $j] = true;
                    }
                }
            }
        }
        $out = [];
        $pos = 0;
        foreach ($list as $i => [$word, $off]) {
            if (!$on[$i]) {
                continue;
            }
            if ($off > $pos) {
                $out[] = [substr($text, $pos, $off - $pos), false];
            }
            $out[] = [$word, true];
            $pos = $off + strlen($word);
        }
        if ($pos < strlen($text)) {
            $out[] = [substr($text, $pos), false];
        }
        return $out;
    }

    /** Kaçışlanmış HTML; eşleşen sözcükler <mark> içinde. Yalnız <mark> etiketi eklenir, tüm metin htmlspecialchars'tan geçer. */
    public static function highlightTerms(string $text, array $terms): string
    {
        $out = '';
        foreach (self::highlightParts($text, $terms) as [$s, $on]) {
            $h = htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $out .= $on ? '<mark>' . $h . '</mark>' : $h;
        }
        return $out;
    }

    /** Derlenmiş sorguya göre güvenli vurgu (bkz. highlightTerms). */
    public static function highlight(string $text, array $compiled): string
    {
        return self::highlightTerms($text, self::terms($compiled));
    }
}
