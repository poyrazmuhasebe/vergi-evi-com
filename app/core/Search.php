<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Arama\Dizin;
use App\Core\Arama\Gunluk;
use App\Core\Arama\Kaynak;
use App\Core\Arama\Metin;

/**
 * Site araması. Metin işleme, sorgu derleme (eş anlamlı öbekleri), kök ve vurgu App\Core\TextMatch
 * ortak çekirdeğindedir; burada ters dizin biçimi, alan maskeleri, kaynaklar arası puanlama/gruplama ve sorgu türü algılama bulunur.
 *
 * - Kaynaklar: app/core/arama/kaynaklar/*.php (App\Core\Arama\Kaynak), parçalı dizin App\Core\Arama\Dizin.
 * - Normalleştirme: Türkçe küçük harf (İ→i, I→ı), ardından katlama (ı→i, ğ→g, ü→u, ş→s, ö→o, ç→c, â/î/û), noktalama temizliği.
 * - Eşleşme türleri (puan katsayısı): tam 1.0, kök 0.9, önek 0.8 (yalnız son kelime), ters önek 0.7, 2 harfli sorguda ad/anahtar
 *   kelimede sözcük başı önek 0.6, yazım hatası 0.5/0.4 (yalnız kelime hiçbir kaynakta tam/kök/önek eşleşmiyorsa). Eş anlamlılar ×0.75.
 * - Alan ağırlıkları: ad 10, anahtar kelimeler 8, slug 6, kategori/üst bağlam 4, kısa açıklama 3, giriş 2, içerik + SSS 1.
 *   Sayılar giriş/içerik alanlarında dizinlenmez (tutar gürültüsü); kimlik nitelikli sayılar kaynakların 'kodlar' alanından gelir.
 * - ara(): sözleşmedeki gruplu sonuç; run(): eski düz sonuç (/arama/oneri eski alanları için bir sürüm daha korunur).
 */
final class Search
{
    public const MAX_QUERY = 80;

    public const F_NAME = 0;
    public const F_KEYWORDS = 1;
    public const F_SLUG = 2;
    public const F_CATEGORY = 3;
    public const F_DESC = 4;
    public const F_INTRO = 5;
    public const F_CONTENT = 6;
    private const WEIGHTS = [10.0, 8.0, 6.0, 4.0, 3.0, 2.0, 1.0];
    /** Ad, anahtar kelime, slug, kategori: zayıf eşleşme türlerinin (3 harfli önek, ters önek, yazım hatası) uygulandığı alanlar */
    private const HIGH_MASK = 0b0001111;
    private const FULL_MASK = 0b1111111;
    /** Önek eşleşmesinin uygulandığı alanlar: ad … kısa açıklama (giriş ve rehber metni hariç) */
    private const PREFIX_MASK = 0b0011111;
    /** 2 harfli sorgunun sözcük başı önek eşleşmesi yalnız ad ve anahtar kelimelerde ("kd" → KDV; yanlış pozitif patlaması olmasın) */
    private const SHORT_PREFIX_MASK = 0b0000011;

    private const STOP = TextMatch::STOP;
    /** Neredeyse her araç adında geçen, sorgunun zorunlu parçası sayılmayan kelimeler */
    private const GENERIC = ['hesaplama', 'hesaplamasi', 'hesaplamalari', 'hesap', 'hesapla', 'hesaplayici', 'hesaplayicisi',
        'arac', 'araci', 'araclari', 'online', 'ucretsiz', 'program', 'programi', 'robotu'];
    /** ara(): niyet ve atıf sözcükleri de zorunlu değildir ("kdv beyannamesi son gün" → zorunlu: kdv beyannamesi) */
    private const ARA_GENERIC = ['son', 'gun', 'gunu', 'zaman', 'takvim', 'takvimi', 'tarih', 'tarihi', 'telefon', 'telefonu',
        'numara', 'numarasi', 'numaralari', 'adres', 'adresi', 'kod', 'kodu', 'kodlari', 'sayili', 'kanun', 'kanunu', 'madde',
        'maddesi', 'md', 'nci', 'inci', 'uncu', 'ncu', 'kac', 'kadar', 'nasil', 'nedir', 'olur', 'mi', 'mu', 'verilir', 'verilmeli',
        'odenir', 'odenmeli', 'yapilir', 'gerekir', 'edilir', 'hesabi', 'hesaplari',
        // Soru kalıplarının yüklemleri ("ne alırım", "ne kadar kesilir", "nasıl hesaplanır"): konu sözcüğü değil
        'alirim', 'alir', 'alinir', 'alabilirim', 'kesilir', 'kesiliyor', 'odenecek', 'odeyecegim', 'oderim', 'hesaplanir',
        'hesaplanmali', 'yaparim', 'ederim', 'olmali', 'olacak', 'var', 'yok', 'lazim', 'nerede', 'nereden', 'nereye', 'hangisi'];
    /** Niyet => [katlanmış sorgu deseni, öne alınan kaynak kodu, ek zorunlu olmayan sözcükler] (tablo kaynakları) */
    private const KAYNAK_NIYET = [
        'hesap' => ['/(^| )(hesabi|hesaplari|hesap plani)( |$)/', 'tablo_hesap_plani', []],
        'amortisman' => ['/(faydali omur|omru|amortisman (suresi|orani|oranlari|listesi|yili))/', 'tablo_amortisman',
            ['suresi', 'faydali', 'omur', 'omru', 'orani', 'oranlari', 'listesi', 'yili']],
    ];

    /** Eş anlamlı / kısaltma grupları (×0.75): ortak sözlüğün 'genel' bölümü (app/data/es_anlamlilar.php; tek kaynak). */
    public static function esAnlamlilar(): array
    {
        return TextMatch::esAnlamlilar('genel');
    }

    /** Grup kodu => görünen ad (sözleşme) */
    public const GRUP_ADLARI = ['araclar' => 'Araçlar', 'sayfalar' => 'Oranlar ve sayfalar', 'takvim' => 'Takvim',
        'kayitlar' => 'Kodlar ve kayıtlar', 'sorular' => 'Sorular'];
    /** Grup başına gösterilen öğe sınırı (yüzeye göre) */
    public const SINIR = ['oneri' => 3, 'sayfa' => 5];
    /** Grup sekmesi (ara(..., grup: …)) sayfa boyu varsayılanı ve üst sınırı */
    public const GRUP_SAYFA = 20;
    public const GRUP_SAYFA_EN_COK = 100;
    /** Kaynak önceliği (sağlayıcının belge 'agirlik'ı ile çarpılır); listede olmayan kaynak grubunun varsayılanını alır. */
    private const KAYNAK_AGIRLIK = ['arac' => 1.0, 'kategori' => 0.8];
    private const GRUP_AGIRLIK = ['araclar' => 1.0, 'sayfalar' => 0.95, 'takvim' => 0.85, 'kayitlar' => 0.75, 'sorular' => 0.6];
    /** Kart gösterilen kaynaklar (çok satırlı veri kümesi: kart + ilk 2 satır). url sonuna rawurlencode(sorgu) eklenir. */
    public const KART_KAYNAK = [
        'vergi_dairesi' => ['Vergi dairesi kodlarında', '/araclar/vergi-dairesi-kodlari?q='],
        'kurum' => ['Kurum numaralarında', '/kurum-numaralari?q='],
    ];
    /** Kişisel veri biçimli sorgu → yönlendirilen doğrulama aracı (değer URL'ye konmaz) */
    public const KISISEL_ARAC = [
        'tckn' => ['T.C. kimlik numarası gibi görünüyor: T.C. Kimlik No Doğrulama aracını açın', '/araclar/tckn-dogrulama'],
        'vkn' => ['Vergi kimlik numarası gibi görünüyor: VKN Doğrulama aracını açın', '/araclar/vkn-dogrulama'],
        'iban' => ['IBAN gibi görünüyor: IBAN Doğrulama aracını açın', '/araclar/iban-dogrulama'],
        'eposta' => ['E-posta adresi gibi görünüyor: kişisel veri aranmaz ve kaydedilmez. Tüm araçların listesini açın', '/araclar'],
        'telefon' => ['Telefon numarası gibi görünüyor: numara aranmaz ve kaydedilmez. Kurum telefonları için Kurum Numaraları rehberini açın',
            '/kurum-numaralari'],
    ];

    /** @var array<string, array> istek içi ara() sonuç önbelleği */
    private static array $memo = [];

    // ---------------------------------------------------------------- metin işleme (App\Core\TextMatch'e devredilir)

    /** Türkçe küçük harf + katlama + noktalama temizliği. "Bağ-Kur İŞÇİ 4/B" → "bag kur isci 4b" (TextMatch::fold) */
    public static function normalize(string $s): string
    {
        return TextMatch::fold($s);
    }

    /** Ham metni sözcüklere böler; her sözcük için token listesi (TextMatch::words). */
    public static function words(string $text): array
    {
        return TextMatch::words($text);
    }

    /** @return string[] normalleştirilmiş benzersiz tokenlar (TextMatch::tokens) */
    public static function tokenize(string $text): array
    {
        return TextMatch::tokens($text);
    }

    /** Hafif Türkçe kök (TextMatch::stem). */
    public static function stem(string $t): string
    {
        return TextMatch::stem($t);
    }

    /** Sorgu temizliği: kontrol karakterleri, geçersiz UTF-8, en çok MAX_QUERY karakter. */
    public static function temizle(string $q): string
    {
        $q = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', mb_scrub($q, 'UTF-8'));
        return trim(mb_substr(trim($q), 0, self::MAX_QUERY));
    }

    // ---------------------------------------------------------------- sorgu çözümleme

    /**
     * Sorguyu birimlere ayırır: TextMatch::compile + genel eş anlamlı sözlüğü (esAnlamlilar()), durak ve genel kelimeler.
     * Her birim: label (normalleştirilmiş özgün metin), alts ([kelimeler[], katsayı, alan maskesi?] listesi), required (zorunlu mu).
     */
    public static function parse(string $q, array $extraGeneric = []): array
    {
        $units = TextMatch::compile($q, self::esAnlamlilar(), ['stop' => self::STOP, 'generic' => array_merge(self::GENERIC, $extraGeneric),
            'maxQuery' => self::MAX_QUERY])['units'];
        // Yazılmakta olan son kelime 2 harfse: tek kelimelik eş anlamlı/kısaltma terimlerinden öneki tutan grubun terimleri
        // de aranır ("ss" → ssk → sgk, sosyal güvenlik); katsayı önek (0.6) × eş anlamlı (0.75).
        $last = array_key_last($units);
        $w = $last !== null ? (string) $units[$last]['label'] : '';
        if (strlen($w) === 2 && preg_match('/^[a-z]{2}$/', $w) && !in_array($w, self::STOP, true)) {
            foreach (self::esAnlamlilar() as $group) {
                $folded = array_map([TextMatch::class, 'fold'], $group);
                $hit = array_filter($folded, static fn ($t) => !str_contains($t, ' ') && strlen($t) > 2 && str_starts_with($t, $w));
                if (!$hit) {
                    continue;
                }
                foreach ($folded as $term) {
                    // 3. öğe: alan sınırı — kısaltma genişlemesi de yalnız ad/anahtar kelimede ("katma değer vergisi" rehber metninde değil)
                    $units[$last]['alts'][] = [explode(' ', $term), 0.45, self::SHORT_PREFIX_MASK];
                }
            }
        }
        return $units;
    }

    // ---------------------------------------------------------------- dizin

    /** Arama dizinini geçersiz kılar (panel kayıtları, otomatik güncelleme, takvim/kurum değişiklikleri). */
    public static function flush(): void
    {
        self::$memo = [];
        Dizin::gecersiz();
    }

    /**
     * Bir kaynağın dizin parçası (App\Core\Arama\Dizin çağırır). Belge alanları sözleşmedeki gibidir; ek (çekirdek içi) anahtarlar:
     * 'ref' (arac/kategori: kayıt id), 'one_cikan' (0/1), 'niyet' ('takvim'|'kurum'), 'katla' (aynı değerli belgelerden yalnız en iyisi).
     * @internal
     */
    public static function parcaUret(Kaynak $k): array
    {
        $docs = [];
        $belge = [];
        $kodlar = [];
        $gorulen = [];
        foreach ($k->belgeler() as $b) {
            if (!is_array($b)) {
                continue;
            }
            $baslik = trim((string) ($b['baslik'] ?? ''));
            $url = (string) ($b['url'] ?? '');
            // Yalnız kök göreli iç bağlantı ("//" ve şema yok); boşluk/kontrol karakteri yok
            if ($baslik === '' || !preg_match('#^/(?![/\\\\])[^\s\x00-\x1F\x7F]*$#', $url)) {
                continue;
            }
            $id = (string) ($b['id'] ?? $url);
            if (isset($gorulen[$id])) {
                continue;
            }
            $gorulen[$id] = true;
            $al = is_array($b['alanlar'] ?? null) ? $b['alanlar'] : [];
            $f = [];
            for ($i = self::F_NAME; $i <= self::F_CONTENT; $i++) {
                $f[$i] = trim((string) ($al[$i] ?? ''));
            }
            if ($f[self::F_NAME] === '') {
                $f[self::F_NAME] = $baslik;
            }
            $ust = trim((string) ($b['ust'] ?? ''));
            if ($f[self::F_CATEGORY] === '' && $ust !== '') {
                $f[self::F_CATEGORY] = $ust;
            }
            $di = count($belge);
            foreach ((array) ($b['kodlar'] ?? []) as $kod) {
                $kod = Metin::kod((string) $kod);
                if ($kod !== '' && strlen($kod) <= 40) {
                    $kodlar[$kod][$di] = true;
                }
            }
            $docs[] = ['ref' => $b['ref'] ?? $id, 'name' => $f[self::F_NAME] === $baslik ? $baslik : $f[self::F_NAME],
                'keywords' => $f[self::F_KEYWORDS], 'featured' => (int) ($b['one_cikan'] ?? 0), 'fields' => $f];
            $tarih = (string) ($b['tarih'] ?? '');
            $belge[] = [
                'id' => $id,
                'baslik' => mb_substr($baslik, 0, 200),
                'url' => $url,
                'ozet' => Metin::ozet((string) ($b['ozet'] ?? ''), 160),
                'ust' => mb_substr($ust, 0, 120),
                'agirlik' => max(0.0, min(3.0, (float) ($b['agirlik'] ?? 1.0))),
                'tarih' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $tarih) ? $tarih : '',
                'niyet' => in_array($b['niyet'] ?? '', ['takvim', 'kurum'], true) ? (string) $b['niyet'] : '',
                'katla' => (string) ($b['katla'] ?? ''),
                'ref' => $b['ref'] ?? null,
            ];
        }
        $ix = self::dizinle($docs);
        $packed = [];
        foreach ($kodlar as $kod => $dis) {
            $packed[(string) $kod] = implode(',', array_keys($dis));
        }
        $vocab = array_map('strval', array_keys($packed));
        sort($vocab, SORT_STRING);
        $ix['kod'] = $k->kod();
        $ix['grup'] = $k->grup();
        $ix['belge'] = $belge;
        $ix['kodlar'] = $packed;
        $ix['kodVocab'] = "\n" . implode("\n", $vocab) . "\n";
        return $ix;
    }

    /**
     * Ters dizin: token => [belge => alan bit maskesi]; kök => tokenlar; sıralı sözlük (önek araması);
     * yüksek alan sözlüğü token => gösterim biçimi (yazım hatası ve "bunu mu demek istediniz").
     * @internal
     */
    public static function dizinle(array $docs): array
    {
        $inv = [];
        $high = [];
        $meta = [];
        foreach ($docs as $di => $doc) {
            $nameWords = [];
            foreach (self::words($doc['name']) as $w) {
                $w = array_values(array_filter($w, static fn ($t) => !in_array($t, self::STOP, true) && !in_array($t, self::GENERIC, true)));
                if ($w) {
                    $nameWords[] = $w;
                }
            }
            $phrases = [];
            foreach (explode(',', (string) $doc['keywords']) as $kp) {
                $kp = self::normalize($kp);
                if ($kp !== '') {
                    $phrases[] = $kp;
                }
            }
            $meta[$di] = ['ref' => $doc['ref'], 'name' => self::normalize($doc['name']), 'nameWords' => $nameWords,
                'phrases' => $phrases, 'featured' => (int) $doc['featured']];
            foreach ($doc['fields'] as $f => $text) {
                $bit = 1 << $f;
                $isHigh = ($bit & self::HIGH_MASK) !== 0;
                foreach (preg_split('/\s+/u', trim((string) $text)) ?: [] as $raw) {
                    $wordsOfRaw = self::words($raw);
                    if (!$wordsOfRaw) {
                        continue;
                    }
                    foreach ($wordsOfRaw[0] as $tok) {
                        // Giriş/içerik: kısa sözcük, durak ve salt sayı (tutar, oran, yıl) dizinlenmez
                        if ($f >= self::F_INTRO && (strlen($tok) < 3 || in_array($tok, self::STOP, true) || ctype_digit($tok))) {
                            continue;
                        }
                        $inv[$tok][$di] = ($inv[$tok][$di] ?? 0) | $bit;
                        if ($isHigh && !isset($high[$tok])) {
                            $surface = TextMatch::surface($raw);
                            $high[$tok] = self::normalize($surface) === $tok ? $surface : $tok;
                        }
                    }
                }
            }
        }
        // Sıkıştırılmış biçim: kayıtlar "belge,maske;…" metni, kök => "token token" metni (yalnız kendisinden farklı tokenı
        // olan kökler), sözlük "\n" ile ayrılmış sıralı tek metin.
        $stems = [];
        foreach (array_keys($inv) as $tok) {
            $tok = (string) $tok;
            $st = self::stem($tok);
            if ($st !== $tok) {
                $stems[$st] = isset($stems[$st]) ? $stems[$st] . ' ' . $tok : $tok;
            }
        }
        $packed = [];
        foreach ($inv as $tok => $posting) {
            $p = [];
            foreach ($posting as $di => $mask) {
                $p[] = $di . ',' . $mask;
            }
            $packed[(string) $tok] = implode(';', $p);
        }
        $vocab = array_map('strval', array_keys($inv));
        sort($vocab, SORT_STRING);
        return ['docs' => $meta, 'inv' => $packed, 'stems' => $stems, 'vocab' => "\n" . implode("\n", $vocab) . "\n", 'high' => $high];
    }

    /** @return array<int, int> belge => alan maskesi */
    private static function postings(array $ix, string $tok): array
    {
        $out = [];
        if (!isset($ix['inv'][$tok])) {
            return $out;
        }
        foreach (explode(';', $ix['inv'][$tok]) as $pair) {
            [$di, $mask] = explode(',', $pair);
            $out[(int) $di] = (int) $mask;
        }
        return $out;
    }

    /** Kökü $st olan tokenlar (kök bir token olarak da geçiyorsa o da dahil). */
    private static function stemTokens(array $ix, string $st): array
    {
        $out = isset($ix['stems'][$st]) ? explode(' ', $ix['stems'][$st]) : [];
        if (isset($ix['inv'][$st])) {
            $out[] = $st;
        }
        return $out;
    }

    // ---------------------------------------------------------------- eşleştirme

    /** Sıralı sözlükte öneki $p olan tokenlar. */
    private static function prefixed(string $vocab, string $p, int $max = 0): array
    {
        $out = [];
        $off = 0;
        $needle = "\n" . $p;
        while (($pos = strpos($vocab, $needle, $off)) !== false) {
            $end = strpos($vocab, "\n", $pos + 1);
            if ($end === false) {
                break;
            }
            $out[] = substr($vocab, $pos + 1, $end - $pos - 1);
            $off = $end;
            if ($max > 0 && count($out) >= $max) {
                break;
            }
        }
        return $out;
    }

    /** Kelime bu parçada tam, kök ya da (yüksek alanda) önekle biliniyor mu? Yazım hatası taraması yalnız hiçbir parçada bilinmeyen kelimede. */
    private static function known(array $ix, string $w, bool $allowPrefix): bool
    {
        if (isset($ix['inv'][$w])) {
            return true;
        }
        $st = self::stem($w);
        if (TextMatch::stemUsable($w, $st) && self::stemTokens($ix, $st) !== []) {
            return true;
        }
        if ($allowPrefix && strlen($w) >= 3) {
            foreach (self::prefixed($ix['vocab'], $w, 50) as $tok) {
                if (isset($ix['high'][$tok])) {
                    return true;
                }
            }
        }
        return false;
    }

    /** Bir sorgu kelimesinin eşleştiği dizin tokenları: token => [puan, izinli alan maskesi, bulanık mı] */
    private static function matchWord(array $ix, string $w, bool $allowPrefix = true, bool|string $allowTypo = true): array
    {
        $out = [];
        $add = static function (string $tok, float $s, int $mask, bool $fuzzy = false) use (&$out): void {
            if (!isset($out[$tok]) || $out[$tok][0] < $s) {
                $out[$tok] = [$s, $mask, $fuzzy];
            }
        };
        $len = strlen($w);
        if (isset($ix['inv'][$w])) {
            $add($w, 1.0, self::FULL_MASK);
        }
        $st = self::stem($w);
        if (TextMatch::stemUsable($w, $st)) {
            foreach (self::stemTokens($ix, $st) as $tok) {
                $add((string) $tok, 0.9, self::FULL_MASK);
            }
        }
        if ($len >= 3 && !ctype_digit($w)) {
            // Ters önek: "brüte" → brüt
            for ($l = $len - 1; $l >= max(3, $len - 3); $l--) {
                $p = substr($w, 0, $l);
                if (($l >= 4 || $len === 4 || ($p === $st && TextMatch::stemUsable($w, $st))) && isset($ix['inv'][$p])) {
                    $add($p, 0.7, self::HIGH_MASK);
                }
            }
            // Önek: yalnız son kelimede, rehber metninde değil (ad…kısa açıklama); kelime zaten tam bir sözcükse düşük puan.
            $complete = false;
            foreach ($out as $tok => $m) {
                if (isset($ix['high'][$tok])) {
                    $complete = true;
                    break;
                }
            }
            foreach ($allowPrefix ? self::prefixed($ix['vocab'], $w) : [] as $tok) {
                if ($tok !== $w) {
                    $add($tok, $complete ? 0.5 : 0.8, $len >= 4 ? self::PREFIX_MASK : self::HIGH_MASK);
                }
            }
        }
        // 2 harfli sorgu (yazılmakta olan son kelime, yalnız harf): ad/anahtar kelimede sözcük başı önek ("kd" → kdv, "sg" → sgk)
        if ($len === 2 && $allowPrefix && !preg_match('/\d/', $w)) {
            foreach (self::prefixed($ix['vocab'], $w) as $tok) {
                if ($tok !== $w) {
                    $add($tok, 0.6, self::SHORT_PREFIX_MASK);
                }
            }
        }
        // Yazım hatası: yalnız yüksek alanlarda başka eşleşme yoksa
        if (!$allowTypo || $len < 4 || preg_match('/\d/', $w)) {
            return $out;
        }
        foreach ($out as $tok => $m) {
            if (isset($ix['high'][$tok])) {
                return $out;
            }
        }
        if (is_string($allowTypo)) {
            // ara(): kelimenin tüm kaynaklarda tek düzeltmesi (tutarlı; "kidm" → kıdem, SSS'de "kim" değil)
            if (isset($ix['inv'][$allowTypo])) {
                $add($allowTypo, levenshtein($w, $allowTypo) === 1 ? 0.5 : 0.4, self::HIGH_MASK, true);
            }
            return $out;
        }
        $maxD = TextMatch::typoMax($len);
        foreach ($ix['high'] as $tok => $_) {
            $tok = (string) $tok;
            $tl = strlen($tok);
            if (abs($tl - $len) > $maxD || $tl < 3) {
                continue;
            }
            $d = levenshtein($w, $tok);
            if ($d <= $maxD) {
                $add($tok, $d === 1 ? 0.5 : 0.4, self::HIGH_MASK, true);
            }
        }
        return $out;
    }

    /**
     * Bir dizinde sorgu birimlerini puanlar.
     * $typo: yazım hatası taraması izinli kelimeler (null = hepsi). $kodSkor: [birim => [belge => puan]] kod eşleşmesinden gelen
     * birim puanları (ad düzeyinde sayılır).
     * @return array<int, array{score: float, all: bool, matched: int, fuzzy: bool, nReq: int}> belge sırası => sonuç
     */
    private static function scoreIndex(array $ix, array $units, string $qNorm, ?array $typo = null, array $kodSkor = []): array
    {
        $docs = $ix['docs'];
        $unitScores = [];   // [ui][doc] => puan
        $unitFuzzy = [];    // [ui][doc] => yalnız bulanık mı
        $nameHits = [];     // [doc][token] => en iyi eşleşme puanı
        $wordCache = [];
        $lastUnit = array_key_last($units);
        foreach ($units as $ui => $u) {
            $allowPrefix = $ui === $lastUnit;
            foreach ($u['alts'] as $alt) {
                [$words, $factor] = $alt;
                $altMask = (int) ($alt[2] ?? self::FULL_MASK);
                $perWord = [];
                foreach ($words as $wi => $w) {
                    $w = (string) $w;
                    $wm = $wordCache[$w . ($allowPrefix ? '|p' : '')] ??= self::matchWord($ix, $w, $allowPrefix, $typo === null ? true : ($typo[$w] ?? false));
                    $best = [];
                    $fz = [];
                    foreach ($wm as $tok => [$s, $mask, $fuzzy]) {
                        foreach (self::postings($ix, (string) $tok) as $di => $fmask) {
                            $m = $fmask & $mask & $altMask;
                            if ($m === 0) {
                                continue;
                            }
                            for ($f = 0; $f <= self::F_CONTENT; $f++) {
                                if (($m >> $f) & 1 && ($best[$di][$f] ?? 0) < $s) {
                                    $best[$di][$f] = $s;
                                    $fz[$di][$f] = $fuzzy;
                                }
                            }
                            if ($m & 1 && ($nameHits[$di][$tok] ?? 0) < $s) {
                                $nameHits[$di][$tok] = $s;
                            }
                        }
                    }
                    $perWord[$wi] = [$best, $fz];
                }
                // Çok kelimeli terim: tüm kelimeler aynı alanda bulunmalı
                [$first] = $perWord[0];
                foreach ($first as $di => $fields) {
                    $docBest = 0.0;
                    $docFuzzy = false;
                    foreach ($fields as $f => $s0) {
                        $s = $s0;
                        $fuzzy = $perWord[0][1][$di][$f] ?? false;
                        for ($wi = 1, $wn = count($words); $wi < $wn; $wi++) {
                            $sw = $perWord[$wi][0][$di][$f] ?? 0.0;
                            if ($sw <= 0) {
                                $s = 0.0;
                                break;
                            }
                            $s = min($s, $sw);
                            $fuzzy = $fuzzy || ($perWord[$wi][1][$di][$f] ?? false);
                        }
                        $v = $s * self::WEIGHTS[$f] * $factor;
                        if ($v > $docBest) {
                            $docBest = $v;
                            $docFuzzy = $fuzzy;
                        }
                    }
                    if ($docBest > ($unitScores[$ui][$di] ?? 0.0)) {
                        $unitScores[$ui][$di] = $docBest;
                        $unitFuzzy[$ui][$di] = $docFuzzy;
                    }
                }
            }
        }
        foreach ($kodSkor as $ui => $byDoc) {
            foreach ($byDoc as $di => $s) {
                if ($s > ($unitScores[$ui][$di] ?? 0.0)) {
                    $unitScores[$ui][$di] = $s;
                    $unitFuzzy[$ui][$di] = false;
                }
            }
        }
        $required = array_keys(array_filter($units, static fn ($u) => $u['required']));
        $nReq = count($required);
        $out = [];
        $cand = [];
        foreach ($unitScores as $ui => $byDoc) {
            foreach ($byDoc as $di => $_) {
                $cand[$di] = true;
            }
        }
        foreach (array_keys($cand) as $di) {
            $score = 0.0;
            $matchedReq = 0;
            $fuzzy = false;
            $minReq = PHP_FLOAT_MAX;
            foreach ($units as $ui => $u) {
                $s = $unitScores[$ui][$di] ?? 0.0;
                if ($s <= 0) {
                    continue;
                }
                $score += $u['required'] ? $s : $s * 0.3;
                if ($u['required']) {
                    $minReq = min($minReq, $s);
                    $matchedReq++;
                    $fuzzy = $fuzzy || ($unitFuzzy[$ui][$di] ?? false);
                }
            }
            if ($matchedReq === 0) {
                continue;
            }
            $all = $matchedReq === $nReq;
            // AND bonusu yalnız her zorunlu kelime en az kısa açıklama düzeyinde (≥3) eşleştiyse: rehber metninde
            // geçen bir kelime + addaki zayıf önek eşleşmesi ("döviz kuru" → Kurumlar Vergisi) öne çıkmasın.
            $strong = $all && ($nReq === 1 || $minReq >= 3.0);
            if ($strong && $nReq > 1) {
                $score += 5.0 * $nReq;
            }
            $doc = $docs[$di];
            // Tam ifade: ad ya da bir anahtar kelime öbeği sorguyu içeriyor
            if ($qNorm !== '' && str_contains(' ' . $doc['name'] . ' ', ' ' . $qNorm . ' ')) {
                $score += 6.0;
            } elseif ($qNorm !== '' && array_filter($doc['phrases'], static fn ($p) => str_contains(' ' . $p . ' ', ' ' . $qNorm . ' '))) {
                $score += 4.0;
            }
            // Ad, sorgunun (durak/genel kelimeler hariç) tamamı: "iletişim", "faiz ve gecikme" → aynı adlı sayfa/kategori
            if ($qNorm !== '' && $doc['nameWords'] && implode(' ', array_map(static fn ($w) => $w[0], $doc['nameWords'])) === $qNorm) {
                $score += 8.0;
            }
            // Ad kapsaması: adın (genel kelimeler hariç) ne kadarı sorguyla eşleşti; ilk kelime eşleşmesi
            $nw = count($doc['nameWords']);
            if ($nw > 0) {
                $cov = 0;
                foreach ($doc['nameWords'] as $k => $toks) {
                    $best = 0.0;
                    foreach ($toks as $t) {
                        $best = max($best, (float) ($nameHits[$di][$t] ?? 0));
                    }
                    if ($best >= 0.9) {
                        $cov++;
                        if ($k === 0) {
                            $score += 2.0;
                        }
                    }
                }
                $score += 4.0 * $cov / $nw;
            }
            $score += $doc['featured'] ? 0.5 : 0.0;
            $out[$di] = ['score' => round($score, 3), 'all' => $strong, 'and' => $all, 'matched' => $matchedReq, 'fuzzy' => $fuzzy,
                'nReq' => $nReq, 'minReq' => $minReq];
        }
        // AND öncelikli, sonra puan
        uasort($out, static fn ($a, $b) => [$b['all'], $b['score']] <=> [$a['all'], $a['score']]);
        return $out;
    }

    // ---------------------------------------------------------------- ara(): gruplu site araması (sözleşme)

    /**
     * Sözleşmedeki sonuç: ['q','tur','en_iyi','gruplar','oneri','yonlendir'].
     * $yuzey: 'oneri' (grup başına 3) | 'sayfa' (grup başına 10). $kaydet: anonim arama günlüğüne yaz (yalnız denetleyiciler).
     */
    public static function ara(string $q, string $yuzey = 'oneri', bool $kaydet = false, string $grup = '', int $offset = 0, int $limit = 0): array
    {
        return self::araDetay($q, $yuzey, $kaydet, true, $grup, $offset, $limit)['sonuc'];
    }

    /**
     * ara() + iç ayrıntı: 'tam' => grup kodu => sınırsız sıralı iç öğe listesi (eski JSON alanları ve testler için).
     * @return array{sonuc: array, tam: array<string, list<array>>}
     */
    public static function araDetay(string $q, string $yuzey = 'oneri', bool $kaydet = false, bool $oneriUret = true, string $grup = '',
        int $offset = 0, int $limit = 0): array
    {
        $q = self::temizle($q);
        $yuzey = $yuzey === 'sayfa' ? 'sayfa' : 'oneri';
        $grup = isset(self::GRUP_ADLARI[$grup]) ? $grup : '';
        $offset = max(0, $offset);
        $limit = $grup === '' ? 0 : max(1, min(self::GRUP_SAYFA_EN_COK, $limit > 0 ? $limit : self::GRUP_SAYFA));
        $memoKey = $yuzey . '|' . ($oneriUret ? 1 : 0) . '|' . $grup . '|' . $offset . '|' . $limit . '|' . $q;
        if (!isset(self::$memo[$memoKey])) {
            if (count(self::$memo) > 50) {
                self::$memo = [];
            }
            self::$memo[$memoKey] = self::araIc($q, $yuzey, $oneriUret, $grup, $offset, $limit);
        }
        $r = self::$memo[$memoKey];
        if ($kaydet && $r['sonuc']['tur'] !== 'kisisel') {
            // Tüm eşleşmeler (en iyi eşleşme tek başına kalıp grubu düşse de sayılır)
            $toplam = array_sum(array_map('count', $r['tam']));
            Gunluk::kaydet($q, $toplam, $yuzey);
        }
        return $r;
    }

    /**
     * Kişisel veri biçimi (sorgunun herhangi bir yerinde): 'iban' (TR IBAN, kısmi yazım dahil), 'eposta', 'tckn' (aralıksız 11 hane,
     * 0 ile başlamaz; öbekli yazımda sağlama tutmalı), 'vkn' (aralıksız 10 hane; öbekli yazımda sağlama tutmalı), 'telefon' (TR
     * sabit/mobil: (+90)(0) [2-5]xx xxx xx xx).
     * Böyle sorgu aranmaz, günlüğe yazılmaz, değeri yanıtta yansıtılmaz. İstemci kopyaları AYNI kural: assets/js/search.js ve
     * assets/js/tablo-suzgec.js personalKind (dev/tests/_arama_arayuz.php node ile eşitliği denetler).
     */
    public static function kisiselTur(string $q): ?string
    {
        // Ön işlem (iki JS kopyasıyla AYNI): biçim karakterleri (U+200B, U+00AD, BOM…) silinir, NFKC (tam genişlik rakam → ASCII),
        // her Unicode boşluk (NBSP, U+2009, U+3000…) → ' '.
        $q = (string) preg_replace('/\p{Cf}+/u', '', mb_scrub($q, 'UTF-8'));
        if (class_exists(\Normalizer::class) && is_string($n = \Normalizer::normalize($q, \Normalizer::FORM_KC))) {
            $q = $n;
        }
        $q = (string) preg_replace('/[\p{Z}\t\n\v\f\r]/u', ' ', $q);
        $s = strtoupper((string) preg_replace('/[\s.\-\/]+/', '', $q));
        if (preg_match('/TR\d{24}/', $s) || preg_match('/(?<![A-Z0-9])TR\d{2}[0-9A-Z]{20,26}/', $s)) {
            return 'iban';
        }
        if (preg_match('/[^\s@]+@[^\s@]+\.[a-z]{2,}/i', $q)) {
            return 'eposta';
        }
        // 1) Aralıksız 10/11 hane: sağlama aranmaz (yazım hatalı numara da doğrulama aracına gider)
        if (preg_match_all('/\d+/', $q, $m)) {
            foreach ($m[0] as $d) {
                if (strlen($d) === 11 && $d[0] !== '0') {
                    return 'tckn';
                }
                if (strlen($d) === 10) {
                    return 'vkn';
                }
            }
        }
        // 1b) Yalnız numaradan oluşan girdi ("123 456 789 01"): tüm öbekler tek numara sayılır, sağlama aranmaz
        if (preg_match('/^[\d\s.\-]+$/', $q)) {
            $d = (string) preg_replace('/\D+/', '', $q);
            if (strlen($d) === 11 && $d[0] !== '0') {
                return 'tckn';
            }
            if (strlen($d) === 10) {
                return 'vkn';
            }
        }
        // 2) Öbekli yazım ("123 456 789 01", "2012 3456 789"): birleşen öbekler YALNIZ sağlama tutarsa. Yıl (19xx/20xx) ve noktalı tutar
        // öbekleri komşusuyla birleşmez ("gelir vergisi 2026 158.000", "2026 1600 50 1000" kişisel sayılmaz); noktalı tutar yoksa
        // engelsiz birleşim yalnız TCKN için denenir (iki sağlama hanesi; yıl görünümlü öbekle başlayan TCKN).
        $tutar = '(?<![\d.,])\d{1,3}(?:\.\d{3})+(?:,\d+)?(?![\d.,])';
        $birlestir = static fn (string $t): string => (string) preg_replace('/(?<=\d)[\s.\-]+(?=\d)/', '', $t);
        $korunan = $birlestir((string) preg_replace('/(?<![\d.,])((?:19|20)\d{2}|\d{1,3}(?:\.\d{3})+(?:,\d+)?)(?![\d.,])/', '|$1|', $q));
        $engelsiz = preg_match('/' . $tutar . '/', $q) ? '' : $birlestir($q);
        foreach ([[$korunan, true], [$engelsiz, false]] as [$metin, $vknDe]) {
            if (preg_match_all('/\d+/', $metin, $m)) {
                foreach ($m[0] as $d) {
                    if (strlen($d) === 11 && \App\Core\Arama\KisiselBicim::tcknGecerli($d)) {
                        return 'tckn';
                    }
                    if ($vknDe && strlen($d) === 10 && \App\Core\Arama\KisiselBicim::vknGecerli($d)) {
                        return 'vkn';
                    }
                }
            }
        }
        if (preg_match('/(?<!\d)(?:\+?90[\s.\-]*)?(?:0[\s.\-]*)?\(?[2-5]\d{2}\)?[\s.\-]*\d{3}[\s.\-]*\d{2}[\s.\-]*\d{2}(?!\d)/', $q)) {
            return 'telefon';
        }
        return null;
    }

    private static function araIc(string $q, string $yuzey, bool $oneriUret, string $grupSec = '', int $offset = 0, int $limit = 0): array
    {
        $sonuc = ['q' => $q, 'tur' => 'metin', 'en_iyi' => null, 'gruplar' => [], 'oneri' => null, 'yonlendir' => null];
        $bos = ['sonuc' => $sonuc, 'tam' => []];
        if ($q === '' || (mb_strlen($q) < 2 && !ctype_digit($q))) {
            return $bos;
        }
        if (($kt = self::kisiselTur($q)) !== null) {
            $sonuc['tur'] = 'kisisel';
            $sonuc['q'] = ''; // değer yanıtta yansıtılmaz
            $sonuc['yonlendir'] = ['metin' => self::KISISEL_ARAC[$kt][0], 'url' => path(self::KISISEL_ARAC[$kt][1])];
            return ['sonuc' => $sonuc, 'tam' => []];
        }
        $f = TextMatch::fold($q);
        $niyet = [
            'takvim' => (bool) preg_match('/(^| )(son gun\w*|son tarih\w*|ne zaman|takvim\w*|beyan tarihi)( |$)/', $f),
            'kurum' => (bool) preg_match('/(^| )(telefon\w*|numara(si|lari)?|adres\w*|cagri merkezi|faks)( |$)/', $f),
            'soru' => (bool) preg_match('/(^| )(nasil|nedir|ne kadar|kac|neden|niye|mi|mu|midir|mudur)( |$)/', $f) || str_contains($q, '?'),
        ];
        $ekGenel = [];
        $kaynakNiyet = [];
        foreach (self::KAYNAK_NIYET as [$desen, $kk, $genel]) {
            if (preg_match($desen, $f)) {
                $kaynakNiyet[$kk] = true;
                $ekGenel = array_merge($ekGenel, $genel);
            }
        }
        // Yıllar zorunlu terim değil (güncellik artısı); niyet/atıf sözcükleri de
        $yillar = $ekGenel;
        foreach (explode(' ', $f) as $t) {
            if (preg_match('/^(19|20)\d\d$/', $t)) {
                $yillar[] = $t;
            }
        }
        $parcalar = Dizin::parcalar();
        if (!$parcalar) {
            return $bos;
        }
        // İyelik + hâl eki ("maaşımdan" → maaş, "kıdemimi" → kıdem): ana kaynaklarda bilinmeyen sözcüğün eki atılmış hâli
        // biliniyorsa sorgu onunla aranır (TextMatch kökü iyelik eklerini kırpmaz; PHP/JS çekirdeği değiştirilmeden burada)
        $qAra = self::iyelikAt($f, $parcalar) ?? $q;
        $units = self::parse($qAra, array_merge(self::ARA_GENERIC, $yillar));
        if (!$units) {
            return $bos;
        }
        $qNorm = implode(' ', array_map(static fn ($u) => $u['label'], array_filter($units, static fn ($u) => $u['required'])));

        // --- kod adayları: kanun atıfları, salt sayılar (baştaki sıfır varyantlarıyla), sorgunun tamamı
        $atiflar = Metin::atiflar($f);
        $kodAday = [];   // kod => [kapsadığı birim indisleri]
        $unitIx = [];
        foreach ($units as $ui => $u) {
            $unitIx[(string) $u['label']][] = $ui;
        }
        foreach ($atiflar as $a) {
            [$kanun, $madde] = explode(' ', $a, 2);
            $kap = [];
            foreach ($units as $ui => $u) {
                $l = (string) $u['label'];
                if ($l === $madde || in_array($l, Metin::KANUN_KISA, true) || isset(Metin::KANUN_NO[$l]) || self::kanunAdSozcugu($l)) {
                    $kap[] = $ui;
                }
            }
            $kodAday[$a] = $kap;
        }
        $sayiBirim = [];
        $atifSayi = [];
        foreach ($atiflar as $a) {
            $atifSayi[explode(' ', $a, 2)[1]] = true;
        }
        foreach ($units as $ui => $u) {
            $l = (string) $u['label'];
            // Kanun atfının madde numarası ("vuk 232" → 232) tek başına kod sayılmaz (232 hesap kodu değil)
            if (ctype_digit($l) && strlen($l) <= 8 && !isset($atifSayi[ltrim($l, '0')]) && !in_array($l, Metin::KANUN_KISA, true)) {
                $sayiBirim[$ui] = $l;
                foreach (array_unique([$l, ltrim($l, '0') ?: '0', str_pad($l, 2, '0', STR_PAD_LEFT)]) as $v) {
                    $kodAday[$v] = array_unique(array_merge($kodAday[$v] ?? [], [$ui]));
                }
            }
        }
        if ($f !== '' && !isset($kodAday[$f])) {
            $kodAday[$f] = array_keys($units);
        }
        $kodBicimli = $atiflar !== [] || ($sayiBirim !== [] && count($sayiBirim) === count(array_filter($units, static fn ($u) => $u['required'])))
            || (bool) preg_match('/^\d{3}( |$)|^\d{6}$/', $f);

        // --- yazım hatası izni: hiçbir parçada tam/kök/önek eşleşmesi olmayan kelimeler
        $lastUnit = array_key_last($units);
        $typo = [];
        foreach ($units as $ui => $u) {
            foreach ($u['alts'] as $alt) {
                foreach ($alt[0] as $w) {
                    $w = (string) $w;
                    if (isset($typo[$w])) {
                        continue;
                    }
                    $bilinen = false;
                    foreach ($parcalar as $p) {
                        if (self::known($p, $w, $ui === $lastUnit)) {
                            $bilinen = true;
                            break;
                        }
                    }
                    if (!$bilinen && ($d = self::duzeltme($w, $parcalar)) !== null) {
                        $typo[$w] = $d;
                    }
                }
            }
        }

        $bugun = date('Y-m-d');
        $ogeler = [];
        $kodTamVar = false;
        foreach ($parcalar as $kod => $p) {
            $grup = (string) $p['grup'];
            // Kod eşleşmeleri
            $kodSkor = [];
            $kodTam = [];
            foreach ($kodAday as $kv => $kap) {
                if (isset($p['kodlar'][$kv])) {
                    foreach (explode(',', $p['kodlar'][$kv]) as $di) {
                        $kodTam[(int) $di] = true;
                        foreach ($kap as $ui) {
                            $kodSkor[$ui][(int) $di] = 10.0;
                        }
                    }
                }
            }
            foreach ($sayiBirim as $ui => $d) {
                if (strlen($d) < 3) {
                    continue;
                }
                foreach (self::prefixed($p['kodVocab'], $d, 400) as $kv) {
                    if ($kv !== $d && ctype_digit($kv)) {
                        foreach (explode(',', $p['kodlar'][$kv]) as $di) {
                            $kodSkor[$ui][(int) $di] = max($kodSkor[$ui][(int) $di] ?? 0.0, 4.0);
                        }
                    }
                }
            }
            $scored = self::scoreIndex($p, $units, $qNorm, $typo, $kodSkor);
            if (!$scored) {
                continue;
            }
            $kaynakW = self::KAYNAK_AGIRLIK[$kod] ?? self::GRUP_AGIRLIK[$grup] ?? 0.7;
            $andCount = count(array_filter($scored, static fn ($r) => $r['all']));
            $top = reset($scored)['score'];
            foreach ($scored as $di => $r) {
                $tam = isset($kodTam[$di]);
                if (!$tam && !self::kabul($kod, $grup, $r, $andCount, $top)) {
                    continue;
                }
                $b = $p['belge'][$di];
                $s = $r['score'] * $kaynakW * (float) $b['agirlik'];
                if ($r['fuzzy']) {
                    $s *= 0.7;
                }
                if ($niyet['takvim'] && ($grup === 'takvim' || $b['niyet'] === 'takvim')) {
                    $s *= 1.8;
                }
                if ($niyet['kurum'] && ($kod === 'kurum' || $b['niyet'] === 'kurum')) {
                    $s *= 1.8;
                }
                if (isset($kaynakNiyet[$kod])) {
                    $s *= 2.5;
                }
                if ($niyet['soru'] && $grup === 'sorular') {
                    $s *= 1.4;
                }
                if ($b['tarih'] !== '') {
                    // Takvim: son günü geçmiş olay sonuçlara girmez (takvim sayfası onu artık listelemez, çapa boşa çıkar); yaklaşan olay öne
                    if ($b['tarih'] < $bugun) {
                        continue;
                    } else {
                        $gun = (strtotime($b['tarih']) - strtotime($bugun)) / 86400;
                        $s *= 1.0 + 0.25 * (1.0 - min(365.0, $gun) / 365.0);
                    }
                }
                if ($tam) {
                    $s += 40.0;
                    $kodTamVar = true;
                }
                $ogeler[] = ['s' => round($s, 4), 'kod' => $kod, 'grup' => $grup, 'b' => $b, 'tam' => $tam, 'fuzzy' => $r['fuzzy'] && !$tam];
            }
        }
        // Takvim: sorgudaki ay (ve yıl) ödeme/son gün ayı olarak da okunur ("vergi takvimi ocak 2027" → son günü Ocak 2027'de olanlar);
        // "son gün / ne zaman" niyetinde metin puanı en iyiye yakın (≥ %70) gelecek olaylar tarihe göre sıralanır (en yakın önce)
        $ay = null;
        $ayYil = null;
        foreach (['ocak', 'subat', 'mart', 'nisan', 'mayis', 'haziran', 'temmuz', 'agustos', 'eylul', 'ekim', 'kasim', 'aralik'] as $ai => $an) {
            if (preg_match('/(^| )' . $an . '( |$)/', $f)) {
                $ay = $ai + 1;
                $ayYil = preg_match('/(^| )' . $an . ' ((19|20)\d\d)( |$)/', $f, $ym) ? (int) $ym[2] : null;
                break;
            }
        }
        if ($ay !== null || $niyet['takvim']) {
            $enIyiTakvim = 0.0;
            foreach ($ogeler as $o) {
                if ($o['b']['tarih'] !== '' && $o['b']['tarih'] >= $bugun) {
                    $enIyiTakvim = max($enIyiTakvim, $o['s']);
                }
            }
            foreach ($ogeler as &$o) {
                $t = $o['b']['tarih'];
                if ($t === '') {
                    continue;
                }
                if ($ay !== null && (int) substr($t, 5, 2) === $ay && ($ayYil === null || (int) substr($t, 0, 4) === $ayYil)) {
                    $o['s'] = round($o['s'] * 1.6, 4);
                    continue;
                }
                if ($ay === null && $niyet['takvim'] && $t >= $bugun && $o['s'] >= $enIyiTakvim * 0.7) {
                    $gun = (strtotime($t) - strtotime($bugun)) / 86400;
                    $o['s'] = round($enIyiTakvim * (1.0 + 0.1 * (1.0 - min(365.0, $gun) / 365.0)) + $o['s'] * 0.001, 4);
                }
            }
            unset($o);
        }
        // Vurgu: sorgu terimleri + yazım hatası düzeltmeleri
        $terms = array_values(array_unique(array_merge(TextMatch::terms(['units' => $units]), array_map('strval', array_values($typo)))));
        usort($ogeler, static fn ($a, $b) => [$b['s'], $a['grup'] === 'araclar' ? 1 : 0] <=> [$a['s'], $b['grup'] === 'araclar' ? 1 : 0]);

        // Katlama: aynı 'katla' değerinden (ör. sayfa + bölümleri) yalnız en iyisi; aynı URL tekrarı da tek
        $gorulen = [];
        $tekil = [];
        foreach ($ogeler as $o) {
            $anahtar = $o['b']['katla'] !== '' ? 'k:' . $o['b']['katla'] : 'u:' . $o['b']['url'];
            if (isset($gorulen[$anahtar])) {
                continue;
            }
            $gorulen[$anahtar] = true;
            $tekil[] = $o;
        }
        $ogeler = $tekil;
        $enIyiS = $ogeler[0]['s'] ?? 0.0;
        // Genel eşik: en iyi puanın %8'inin altı gürültü
        $ogeler = array_values(array_filter($ogeler, static fn ($o) => $o['tam'] || $o['s'] >= $enIyiS * 0.08));

        $tam = [];
        foreach ($ogeler as $o) {
            $tam[$o['grup']][] = $o;
        }
        $sinir = self::SINIR[$yuzey];
        $enIyi = $ogeler[0] ?? null;
        // Kurum niyeti ("… telefon", "… adresi") ve eşleşen kurum satırı yok: kurum rehberinde arama kartı yine gösterilir
        if ($niyet['kurum'] && !isset($tam['kayitlar'])) {
            $tam['kayitlar'] = [];
        }
        $gruplar = [];
        foreach ($tam as $gk => $liste) {
            if ($grupSec !== '' && $gk !== $grupSec) {
                continue;
            }
            $toplam = count($liste);
            if ($grupSec !== '') {
                // Grup sekmesi: grubun tüm öğeleri sayfalı (en iyi eşleşme ve kart kaynağı satırları dahil)
                $goster = array_map(static fn ($o) => self::oge($o, $terms), array_slice($liste, $offset, $limit));
                $kart = null;
                foreach ($liste as $o) {
                    if (isset(self::KART_KAYNAK[$o['kod']])) {
                        [$metin, $taban] = self::KART_KAYNAK[$o['kod']];
                        $n = count(array_filter($liste, static fn ($x) => $x['kod'] === $o['kod']));
                        $kart = ['metin' => $metin . ' ' . $n . ' sonuç', 'url' => path($taban . rawurlencode($q))];
                        break;
                    }
                }
                $gruplar[] = ['kod' => $gk, 'ad' => self::GRUP_ADLARI[$gk] ?? $gk, 'ogeler' => $goster, 'toplam' => $toplam, 'kart' => $kart,
                    '_s' => $liste[0]['s'] ?? 0.0];
                continue;
            }
            $kartSay = [];
            $kartEnIyi = [];
            $goster = [];
            $kartKaynakSay = [];
            foreach ($liste as $o) {
                if (isset(self::KART_KAYNAK[$o['kod']])) {
                    $kartSay[$o['kod']] = ($kartSay[$o['kod']] ?? 0) + 1;
                    $kartEnIyi[$o['kod']] ??= $o['s'];
                }
            }
            foreach ($liste as $o) {
                if ($enIyi !== null && $o === $enIyi) {
                    continue;
                }
                if (isset(self::KART_KAYNAK[$o['kod']])) {
                    $kartKaynakSay[$o['kod']] = ($kartKaynakSay[$o['kod']] ?? 0) + 1;
                    if ($kartKaynakSay[$o['kod']] > 2) {
                        continue;
                    }
                }
                if (count($goster) < $sinir) {
                    $goster[] = self::oge($o, $terms);
                }
            }
            $kart = null;
            if ($kartEnIyi) {
                arsort($kartEnIyi);
                $kk = (string) array_key_first($kartEnIyi);
                [$metin, $taban] = self::KART_KAYNAK[$kk];
                $kart = ['metin' => $metin . ' ' . $kartSay[$kk] . ' sonuç', 'url' => path($taban . rawurlencode($q))];
            }
            if ($kart === null && $niyet['kurum'] && $gk === 'kayitlar') {
                $kart = ['metin' => 'Kurum numaralarında ara', 'url' => path(self::KART_KAYNAK['kurum'][1] . rawurlencode($q))];
            }
            if (!$goster && $kart === null) {
                continue;
            }
            $gruplar[] = ['kod' => $gk, 'ad' => self::GRUP_ADLARI[$gk] ?? $gk, 'ogeler' => $goster, 'toplam' => $toplam, 'kart' => $kart,
                '_s' => $liste[0]['s'] ?? $enIyiS];
        }
        // Grup sırası: en iyi öğesinin puanı; araçlar grubu eşitlikte ve %25'e kadar gerideyse önde (araç önceliği), niyet grubu öne
        $sira = static function (array $g) use ($niyet): float {
            $s = $g['_s'];
            if ($g['kod'] === 'araclar') {
                $s *= 1.25;
            }
            if (($niyet['takvim'] && $g['kod'] === 'takvim') || ($niyet['kurum'] && $g['kod'] === 'kayitlar')) {
                $s *= 3;
            }
            return $s;
        };
        usort($gruplar, static fn ($a, $b) => $sira($b) <=> $sira($a));
        foreach ($gruplar as &$g) {
            unset($g['_s']);
        }
        unset($g);

        $sonuc['tur'] = $kodTamVar || $kodBicimli ? 'kod' : ($niyet['takvim'] ? 'takvim' : ($niyet['soru'] ? 'soru' : 'metin'));
        $sonuc['en_iyi'] = $enIyi ? self::oge($enIyi, $terms) : null;
        $sonuc['gruplar'] = $gruplar;
        if ($oneriUret && (!$enIyi || $enIyi['fuzzy'])) {
            $oneri = self::suggestAll($q, $parcalar);
            if ($oneri !== null && TextMatch::fold($oneri) !== $f && self::araDetay($oneri, $yuzey, false, false)['sonuc']['en_iyi'] !== null) {
                $sonuc['oneri'] = $oneri;
            }
        }
        return ['sonuc' => $sonuc, 'tam' => $tam];
    }

    /**
     * Hiçbir kaynakta bilinmeyen kelimenin tek düzeltmesi: araç, sayfa ve takvim kaynaklarının yüksek alan sözlüğünde en yakın token
     * (eşit uzaklıkta araçlar önce). Tablo/SSS sözlükleri düzeltme üretmez; düzeltilmiş kelime onlarda da aranır.
     */
    private static function duzeltme(string $w, array $parcalar): ?string
    {
        $len = strlen($w);
        if ($len < 4 || preg_match('/\d/', $w)) {
            return null;
        }
        $maxD = TextMatch::typoMax($len);
        $best = null;
        foreach (['arac', 'kategori', 'sayfa', 'takvim'] as $kod) {
            if (!isset($parcalar[$kod])) {
                continue;
            }
            $hit = TextMatch::closest($w, $parcalar[$kod]['high'], $maxD);
            if ($hit !== null && strlen((string) $hit[0]) >= 3 && ($best === null || $hit[2] < $best[2])) {
                $best = $hit;
            }
        }
        return $best !== null ? (string) $best[0] : null;
    }

    private const IYELIK = ['imiz', 'umuz', 'iniz', 'unuz', 'im', 'um', 'm'];
    private const IYELIK_HAL = ['imden', 'umdan', 'dan', 'den', 'tan', 'ten', 'da', 'de', 'ta', 'te', 'a', 'e', 'i', 'u', 'in', 'un', 'la', 'le', ''];

    /** Katlanmış sorguda iyelik ekli sözcükleri kökle değiştirir; değişiklik yoksa null. */
    private static function iyelikAt(string $f, array $parcalar): ?string
    {
        $ana = array_intersect_key($parcalar, ['arac' => 1, 'kategori' => 1, 'sayfa' => 1, 'takvim' => 1]);
        if (!$ana) {
            return null;
        }
        $t = explode(' ', $f);
        $degisti = false;
        foreach ($t as $i => $w) {
            // Sözcüğün kendisi ana kaynaklarda token olarak geçiyorsa dokunulmaz ("vergimiz" gibi kökten kırpımlar ayrıca sınanır)
            $tam = false;
            foreach ($ana as $p) {
                $tam = $tam || isset($p['inv'][$w]);
            }
            if (strlen($w) < 5 || preg_match('/\d/', $w) || $tam) {
                continue;
            }
            foreach (self::IYELIK_HAL as $hal) {
                foreach (self::IYELIK as $iy) {
                    $ek = $iy . $hal;
                    if (str_ends_with($w, $ek) && strlen($w) - strlen($ek) >= 3) {
                        $kok = substr($w, 0, -strlen($ek));
                        // Kök ana kaynaklarda tam token olmalı (kök/önek benzerliği yetmez: "takvmi" → "takv" olmasın)
                        $var = false;
                        foreach ($ana as $p) {
                            $var = $var || isset($p['inv'][$kok]);
                        }
                        if ($var) {
                            $t[$i] = $kok;
                            $degisti = true;
                            break 2;
                        }
                    }
                }
            }
        }
        return $degisti ? implode(' ', $t) : null;
    }

    /** Kaynak türüne göre sonuç kabulü (kod eşleşmesi dışında). */
    private static function kabul(string $kod, string $grup, array $r, int $andCount, float $top): bool
    {
        if ($kod === 'arac') {
            // Araçlar: AND; AND sonucu azsa kısmi eşleşmeler (zorunlu kelimelerin en az yarısı, en iyi puanın %30'u)
            if (!$r['all'] && ($andCount >= 8 || $r['matched'] * 2 < $r['nReq'] || ($andCount > 0 && $r['score'] < $top * 0.3))) {
                return false;
            }
            return $r['score'] >= $top * 0.15;
        }
        if ($kod === 'kategori') {
            return $r['all'] && !$r['fuzzy'] && $r['score'] >= 3.0;
        }
        if ($grup === 'sayfalar') {
            // Sayfa ve bölümleri: tüm zorunlu kelimeler (içerik dahil); yalnız bulanık eşleşme başlıkta
            return $r['and'] && ($r['all'] || $r['score'] >= 2.0) && (!$r['fuzzy'] || $r['minReq'] >= 3.0);
        }
        // Tablo satırları, takvim, kodlar, sorular: tüm zorunlu kelimeler (AND) ve en az ad/açıklama düzeyinde bir eşleşme
        // (yalnız içerik metninde geçen tek kelime yetmez)
        return $r['and'] && $r['score'] >= 3.0 && (!$r['fuzzy'] || $r['all']);
    }

    private static function kanunAdSozcugu(string $l): bool
    {
        static $s = null;
        if ($s === null) {
            $s = [];
            foreach (array_keys(Metin::KANUN_AD) as $ad) {
                foreach (explode(' ', $ad) as $w) {
                    $s[$w] = true;
                }
            }
        }
        return isset($s[$l]);
    }

    /** İç öğe → sözleşme Oge (URL path() ile; alt klasör kurulumunda doğru adres). */
    private static function oge(array $o, array $terms): array
    {
        $b = $o['b'];
        $oge = ['baslik' => $b['baslik'], 'url' => path($b['url']), 'ozet' => $b['ozet'], 'ust' => $b['ust'], 'grup' => $o['grup'],
            'kaynak' => $o['kod'], 'vurgu' => $terms];
        if ($b['tarih'] !== '') {
            $oge['tarih'] = $b['tarih'];
        }
        return $oge;
    }

    /** "Bunu mu demek istediniz?" — tüm metin kaynaklarının (araç, kategori, sayfa, takvim) yüksek alan sözlüğünden. */
    private static function suggestAll(string $q, array $parcalar): ?string
    {
        $out = [];
        $changed = false;
        $ixs = array_values(array_filter($parcalar, static fn ($p) => in_array($p['grup'], ['araclar', 'sayfalar', 'takvim'], true)));
        foreach (preg_split('/\s+/u', trim(mb_substr($q, 0, self::MAX_QUERY))) ?: [] as $raw) {
            $n = self::normalize($raw);
            if ($n === '' || str_contains($n, ' ') || strlen($n) < 3 || in_array($n, self::STOP, true) || preg_match('/\d/', $n)) {
                $out[] = TextMatch::lower($raw);
                continue;
            }
            $known = false;
            foreach ($parcalar as $ix) {
                if (isset($ix['high'][$n]) || self::stemTokens($ix, self::stem($n)) !== [] || self::prefixed($ix['vocab'], $n, 1) !== []) {
                    $known = true;
                    break;
                }
            }
            if ($known) {
                $out[] = TextMatch::lower($raw);
                continue;
            }
            $best = null;
            $maxD = max(1, min(3, intdiv(strlen($n), 3)));
            foreach ($ixs as $ix) {
                $hit = TextMatch::closest($n, $ix['high'], $maxD);
                if ($hit !== null && ($best === null || $hit[2] < $best[2])) {
                    $best = $hit;
                }
            }
            if ($best !== null) {
                $out[] = $best[1];
                $changed = true;
            } else {
                $out[] = TextMatch::lower($raw);
            }
        }
        return $changed ? implode(' ', $out) : null;
    }

    // ---------------------------------------------------------------- run(): eski düz sonuç (geçiş)

    /**
     * Eski sonuç biçimi (/arama/oneri eski alanları, eski görünüm). Araçlar, kategoriler ve sayfalar (bölümsüz) yeni dizin
     * parçalarından okunur.
     * @return array{q: string, results: array<int, array>, categories: array<int, array>, pages: array<int, array{name: string, url: string}>,
     *               suggestion: ?string, terms: string[]}
     */
    public static function run(string $q, int $limit = 50, bool $withSuggestion = true): array
    {
        $q = trim(mb_substr(trim($q), 0, self::MAX_QUERY));
        $empty = ['q' => $q, 'results' => [], 'categories' => [], 'pages' => [], 'suggestion' => null, 'terms' => []];
        $units = self::parse($q);
        if (!$units) {
            return $empty;
        }
        $parcalar = Dizin::parcalar();
        $qNorm = implode(' ', array_map(static fn ($u) => $u['label'], array_filter($units, static fn ($u) => $u['required'])));

        $results = [];
        $topFuzzy = false;
        if (isset($parcalar['arac'])) {
            $ix = $parcalar['arac'];
            $scored = self::scoreIndex($ix, $units, $qNorm);
            $byId = [];
            foreach (Tools::active() as $t) {
                $byId[(int) $t['id']] = $t;
            }
            $andCount = count(array_filter($scored, static fn ($r) => $r['all']));
            $top = $scored ? reset($scored)['score'] : 0.0;
            $topFuzzy = $scored ? reset($scored)['fuzzy'] : false;
            foreach ($scored as $di => $r) {
                if (!self::kabul('arac', 'araclar', $r, $andCount, $top)) {
                    continue;
                }
                $tool = $byId[(int) $ix['belge'][$di]['ref']] ?? null;
                if ($tool) {
                    $results[] = $tool;
                }
                if (count($results) >= $limit) {
                    break;
                }
            }
        }
        $categories = [];
        if (isset($parcalar['kategori'])) {
            $catById = [];
            foreach (Tools::categories(true) as $c) {
                $catById[(int) $c['id']] = $c;
            }
            foreach (self::scoreIndex($parcalar['kategori'], $units, $qNorm) as $di => $r) {
                if ($r['all'] && !$r['fuzzy'] && $r['score'] >= 3.0 && ($c = $catById[(int) $parcalar['kategori']['belge'][$di]['ref']] ?? null)) {
                    $categories[] = $c;
                }
                if (count($categories) >= 3) {
                    break;
                }
            }
        }
        $pages = [];
        if (isset($parcalar['sayfa'])) {
            $ix = $parcalar['sayfa'];
            foreach (self::scoreIndex($ix, $units, $qNorm) as $di => $r) {
                $b = $ix['belge'][$di];
                // Yalnız sayfa düzeyi (bölüm değil); eski eşik: AND, bulanık değil, puan ≥ 6
                if (!str_contains($b['url'], '#') && $r['all'] && !$r['fuzzy'] && $r['score'] >= 6.0) {
                    $pages[] = ['name' => $b['baslik'], 'url' => $b['url']];
                }
                if (count($pages) >= 3) {
                    break;
                }
            }
        }

        $suggestion = null;
        if ($withSuggestion && (!$results || $topFuzzy) && isset($parcalar['arac'])) {
            $suggestion = self::suggest($q, $parcalar['arac']);
            if ($suggestion !== null && !self::run($suggestion, 1, false)['results']) {
                $suggestion = null;
            }
        }

        $terms = TextMatch::terms(['units' => $units]);
        return ['q' => $q, 'results' => $results, 'categories' => $categories, 'pages' => $pages,
            'suggestion' => $suggestion, 'terms' => $terms];
    }

    /** "Bunu mu demek istediniz?": her kelimeyi, tam karşılığı yoksa en yakın araç adı/anahtar kelime tokenıyla değiştirir. */
    public static function suggest(string $q, ?array $ix = null): ?string
    {
        $ix ??= Dizin::parcalar()['arac'] ?? null;
        if ($ix === null) {
            return null;
        }
        $out = [];
        $changed = false;
        foreach (preg_split('/\s+/u', trim(mb_substr($q, 0, self::MAX_QUERY))) ?: [] as $raw) {
            $n = self::normalize($raw);
            if ($n === '' || str_contains($n, ' ')) {
                $out[] = TextMatch::lower($raw);
                continue;
            }
            $known = isset($ix['high'][$n]) || self::stemTokens($ix, self::stem($n)) !== [] || self::prefixed($ix['vocab'], $n, 1) !== [];
            if ($known || strlen($n) < 3 || in_array($n, self::STOP, true) || preg_match('/\d/', $n)) {
                $out[] = TextMatch::lower($raw);
                continue;
            }
            $hit = TextMatch::closest($n, $ix['high'], max(1, min(3, intdiv(strlen($n), 3))));
            if ($hit !== null) {
                $out[] = $hit[1];
                $changed = true;
            } else {
                $out[] = TextMatch::lower($raw);
            }
        }
        return $changed ? implode(' ', $out) : null;
    }

    /**
     * Metindeki sorgu kelimeleriyle eşleşen sözcükleri <mark> ile işaretler. Güvenli: tüm parçalar e() ile kaçışlanır,
     * yalnız <mark> etiketleri eklenir. $terms: run()['terms'] / Oge 'vurgu' (normalleştirilmiş kelimeler).
     */
    public static function highlight(string $text, array $terms): string
    {
        return TextMatch::highlightTerms($text, $terms);
    }
}
