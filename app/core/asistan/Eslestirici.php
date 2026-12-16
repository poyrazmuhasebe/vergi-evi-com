<?php
declare(strict_types=1);

namespace App\Core\Asistan;

use App\Core\Arama\KisiselBicim;
use App\Core\Cache;
use App\Core\Search;
use App\Core\TextMatch;

/**
 * Serbest metin sorusunu bir düğüme eşler (POST /asistan/sor).
 *
 * 1) Niyet: her niyet ifadesi TextMatch::compile ile derlenir (sitenin aramasıyla aynı Türkçe katlama, kök, önek, eş anlamlı
 *    sözlüğü, yazım hatası toleransı) ve kullanıcının sorusu tek alanlı "belge" olarak puanlanır: ifadenin tüm zorunlu sözcükleri
 *    soruda geçmelidir. Sözcük başına eşleşme kalitesi tam 1.0 > kök 0.9 > önek 0.8 > ters önek 0.7 > yazım hatası 0.5/0.4,
 *    eş anlamlı ×0.75 (TextMatch). Kalite = ortalama; soru ifadeyi bitişik ve aynen içeriyorsa 1.0. Kalite ESIK'in altındaysa
 *    niyet sayılmaz.
 *    Sıralama puanı = kalite × özgüllük (ifadede eşleşen sözcük sayısı: "vergi borcu taksit" tek başına "vergi"yi, "kıdem tazminatı
 *    tavanı" "kıdem"i geçer) + bitişik tam ifade + sözcük sırası ("brüt … net" → brütten nete) + sorunun kapsanan payı + niyet
 *    önceliği + bağlam düğümünün alt dalındaki niyete küçük artı.
 *    Eş anlamlı sözlük yalnız tek sözcüklük ifadelere uygulanır: çok sözcüklü ifadede bir sözcüğün eşi sorudaki başka bir sözcükle
 *    çakışıp aynı sözcük iki kez sayılabiliyordu ("kıdem tazminatı" sorusu, tazminat ~ ihbar eşliğiyle "ihbar tazminatı"na gidiyordu).
 * 2) Site araması: niyet yoksa Search::ara'nın ilk 1–3 sonucu bağlantı seçeneği olur (arama günlüğüne yazılmaz).
 * 3) Hiçbiri yoksa 'anlasilamadi' düğümü; maskeli soru asistan_bulunamayan'a sayılır (Kayit).
 *
 * Niyet dizini (derlenmiş ifadeler) dosya önbelleğindedir; anahtarı içerik imzası ve eş anlamlı sözlüğün imzasıdır.
 */
final class Eslestirici
{
    public const MAX_SORU = 120;
    /** En düşük eşleşme kalitesi: tek sözcükte yazım hatası (0.5) geçer, eş anlamlının yazım hatası (0.375) geçmez. */
    public const ESIK = 0.45;
    /**
     * Kısa ifade: tek zorunlu sözcük ve en çok KISA_HARF harf ("kur", "harç", "gib", "ücret", "ceza"). Bunlarda önek, ters önek ve
     * yazım hatası eşleşmesi kabul edilmez: "kur" "kurum/kuruluş/kurşun"u, "harç" "harcama"yı, "gib" "gibi"yi, "ücret" "ücretsiz"i,
     * "ceza" "cezayir"i yakalıyordu. Yalnız aynen ya da sözcüğe çekim eki gelmiş hâli (KISA_EKLER) sayılır; eş anlamlılar da aynı kuralla.
     */
    public const KISA_HARF = 5;
    /**
     * Kısa ifadeye eklenebilen çekim ekleri (katlanmış: ı→i, ü→u). Yapım ekleri (-lik, -siz, -li, -ma, -ci, -sel) yoktur: yeni
     * sözcük türetirler. Ünlüyle başlayan ek yalnız 4+ harfli sözcüğe eklenir: "kur+um" (kurum), "gib+i" (gibi), "bes+in" (besin)
     * gerçek sözcüklerdir; "kira+yi", "harc+i", "ucret+im" ise çekimdir.
     */
    public const KISA_EKLER = ['i', 'u', 'a', 'e', 'yi', 'yu', 'ya', 'ye', 'in', 'un', 'nin', 'nun', 'im', 'um', 'imiz', 'umuz', 'iniz', 'unuz',
        'm', 'n', 'miz', 'muz', 'niz', 'nuz', 'si', 'su', 'sini', 'sunu', 'sina', 'sine', 'suna', 'sinda', 'sinde', 'sundan', 'sinden', 'ni', 'nu',
        'na', 'ne', 'nda', 'nde', 'ndan', 'nden', 'da', 'de', 'ta', 'te', 'dan', 'den', 'tan', 'ten', 'la', 'le', 'yla', 'yle', 'lar', 'ler',
        'lari', 'leri', 'larin', 'lerin', 'lara', 'lere', 'larda', 'lerde', 'lardan', 'lerden', 'larla', 'lerle', 'larim', 'lerim', 'ki', 'daki',
        'deki', 'taki', 'teki', 'mi', 'mu', 'ma', 'me', 'min', 'mun', 'mda', 'mde', 'mdan', 'mden', 'imi', 'umu', 'ima', 'uma', 'ime', 'ume', 'imin',
        'umun', 'imde', 'umda', 'imden', 'umdan', 'ken'];
    public const ARAMA_SONUC = 3;
    /** Önbellekteki dizinin biçimi: dizin yapısı değişince artırılır (eski biçimli önbellek okunmaz). */
    private const DIZIN_BICIMI = 6;
    /** İfadede zorunlu sayılmayan sözcükler: "kdv hesaplama" ifadesi "kdv nedir" sorusunu da karşılasın. */
    public const GENEL = ['hesaplama', 'hesaplamasi', 'hesapla', 'hesaplamak', 'hesap', 'hesabi', 'nasil', 'nedir', 'ne', 'kadar', 'kac',
        'nerede', 'nereden', 'lazim', 'gerekir', 'yapilir', 'olur', 'mi', 'mu', 'misiniz', 'istiyorum', 'ogrenmek', 'bilgi', 'hakkinda'];
    public const VARSAYILAN_ANLASILAMADI = 'Sorunuzu anlayamadım. Başka sözcüklerle yazabilir ya da aşağıdaki seçeneklerden birini seçebilirsiniz.';
    public const ARAMA_MESAJI = 'Hazır bir yanıt bulamadım; şu sayfalardan biri işinize yarayabilir:';

    /** Soru temizliği: kontrol karakterleri, geçersiz UTF-8, en çok MAX_SORU karakter. */
    public static function temizle(string $q): string
    {
        $q = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', mb_scrub($q, 'UTF-8'));
        return trim(mb_substr(trim((string) preg_replace('/\s+/u', ' ', $q)), 0, self::MAX_SORU));
    }

    /**
     * Yanıt (sözleşme): {kaynak: 'niyet'|'arama'|'yok', dugum, mesaj, secenekler, sayi?, niyet?}.
     * $kaydet: anlaşılamayan soruyu ve 'bulunamadi' olayını say (uç çağırır; testler kapatabilir).
     */
    public static function sor(string $q, string $baglam = '', bool $kaydet = true): array
    {
        $q = self::temizle($q);
        $sayi = KisiselBicim::tur($q) === null ? self::sayi($q) : null;
        $ek = $sayi !== null ? ['sayi' => $sayi] : [];
        $dugumler = Veri::dugumler();

        $e = $q !== '' ? self::niyetBul($q, $baglam) : null;
        if ($e !== null && isset($dugumler[$e['dugum']])) {
            $d = $dugumler[$e['dugum']];
            return ['kaynak' => 'niyet', 'dugum' => $e['dugum'], 'niyet' => $e['niyet'], 'mesaj' => self::sec($d['mesajlar'], $q),
                'secenekler' => $d['secenekler']] + $ek;
        }
        $a = $q !== '' ? self::arama($q, $dugumler, $sayi !== null) : null;
        if ($a !== null) {
            return $a + $ek;
        }
        if ($kaydet && $q !== '') {
            Kayit::bulunamayan($q);
            Kayit::olay('anlasilamadi', 'bulunamadi');
        }
        $d = $dugumler['anlasilamadi'] ?? null;
        return ['kaynak' => 'yok', 'dugum' => $d !== null ? 'anlasilamadi' : '',
            'mesaj' => $d !== null && $d['mesajlar'] ? self::sec($d['mesajlar'], $q) : self::VARSAYILAN_ANLASILAMADI,
            'secenekler' => $d['secenekler'] ?? self::ekSecenekler($dugumler)] + $ek;
    }

    /**
     * En iyi niyet ya da null. Ayrıntı ('puan', 'kalite', 'ifade') testler ve panel denemesi içindir.
     * @return array{niyet: string, dugum: string, puan: float, kalite: float, ifade: string}|null
     */
    public static function niyetBul(string $q, string $baglam = ''): ?array
    {
        $dizin = self::dizin();
        if (!$dizin['ifadeler']) {
            return null;
        }
        $alan = [[$q, 1.0]];
        $katli = ' ' . TextMatch::fold($q) . ' ';
        $soruSozcuk = 0;
        $dolgu = array_merge(TextMatch::STOP, self::GENEL);
        $soruTok = TextMatch::tokens($q);
        foreach ($soruTok as $t) {
            if (!in_array($t, $dolgu, true) && !ctype_digit($t)) {
                $soruSozcuk++;
            }
        }
        $alt = $baglam !== '' ? Veri::altDal($baglam) : [];
        $enIyi = null;
        foreach ($dizin['ifadeler'] as $f) {
            $tam = str_contains($katli, ' ' . $f['f'] . ' ');
            if ($tam) {
                $kalite = 1.0;
            } elseif ($f['kisa']) {
                $kalite = self::kisaKalite($f['alts'], $soruTok, $katli);
            } else {
                // Uzun ifadenin kendi sözcükleri TextMatch ile (kök, önek, yazım hatası); tek sözcüklüde eş anlamlılar kısa kuralla
                $ham = TextMatch::score($f['c'], $alan);
                $kalite = $ham <= 0 ? 0.0 : min(1.0, $ham / max(1, $f['n']));
                if ($f['alts']) {
                    $kalite = max($kalite, self::kisaKalite($f['alts'], $soruTok, $katli));
                }
            }
            // Yalnız genel sözcüklü ifade ("hesaplama") soruda konu sözcüğü varken eşleşmez: "amortisaman hesaplama" (yazım hatalı
            // konu) genel hesaplama menüsüne değil, yazım hatası toleransıyla amortismana ya da aramaya gitmeli
            if ($kalite < self::ESIK || ($f['genel'] && $soruSozcuk > 0)) {
                continue;
            }
            $niyet = $dizin['niyetler'][$f['i']];
            $sirali = $f['sira'] !== '' && preg_match($f['sira'], $katli) === 1;
            $puan = $kalite * (1 + 0.3 * (min(4, $f['n']) - 1)) + ($tam ? 0.05 : 0.0) + ($sirali ? 0.03 : 0.0)
                + 0.1 * min(1.0, $f['n'] / max(1, $soruSozcuk)) + 0.01 * $niyet['oncelik'] + (isset($alt[$niyet['dugum']]) ? 0.05 : 0.0)
                - ($f['genel'] ? 0.1 : 0.0);
            if ($enIyi === null || $puan > $enIyi['puan'] + 1e-9) {
                $enIyi = ['niyet' => $niyet['anahtar'], 'dugum' => $niyet['dugum'], 'puan' => round($puan, 4), 'kalite' => round($kalite, 4),
                    'ifade' => $f['f']];
            }
        }
        return $enIyi;
    }

    /**
     * Derlenmiş niyet ifadeleri (önbellekli).
     * @return array{niyetler: list<array{anahtar: string, dugum: string, oncelik: int}>, ifadeler: list<array{i: int, f: string, c: array, n: int, sira: string, genel: bool, kisa: bool, alts: list<array{0: string, 1: float}>}>}
     */
    public static function dizin(): array
    {
        $anahtar = self::DIZIN_BICIMI . '|' . Veri::imza() . '|' . TextMatch::esAnlamlilarImza();
        $c = Cache::get('asistan_niyet_dizini');
        if (is_array($c) && ($c['k'] ?? null) === $anahtar) {
            return $c['v'];
        }
        $es = Search::esAnlamlilar();
        $niyetler = [];
        $ifadeler = [];
        foreach (Veri::ham()['niyetler'] as $n) {
            $i = count($niyetler);
            $niyetler[] = ['anahtar' => $n['anahtar'], 'dugum' => $n['dugum'], 'oncelik' => $n['oncelik']];
            foreach ($n['ifadeler'] as $ifade) {
                $secenek = ['generic' => self::GENEL, 'maxQuery' => self::MAX_SORU];
                $c = TextMatch::compile($ifade, [], $secenek);
                $zorunlu = array_values(array_filter($c['units'], static fn ($u) => $u['required']));
                if (!$zorunlu) {
                    continue;
                }
                $tek = count($zorunlu) === 1;
                $alts = [];
                if ($tek) {
                    // Eş anlamlılar ayrı tutulur ve kısa ifade kuralıyla eşlenir: TextMatch eş anlamlının önekini de sayar
                    // ("bordro" ~ "ücret" iken "ücretsiz" bordroya gidiyordu)
                    $cs = TextMatch::compile($ifade, $es, $secenek);
                    foreach (array_values(array_filter($cs['units'], static fn ($u) => $u['required']))[0]['alts'] ?? [] as [$w, $fa]) {
                        $alts[] = [implode(' ', array_map('strval', $w)), (float) $fa];
                    }
                }
                // Sözcük sırası deseni: zorunlu sözcüklerin kökleri soruda aynı sırayla (aralarında başka sözcük olabilir)
                $sira = '';
                if (count($zorunlu) > 1) {
                    $parca = array_map(static fn ($u) => preg_quote(TextMatch::stem((string) $u['label']), '/') . '\S*', $zorunlu);
                    $sira = '/ ' . implode('(?: \S+)* ', $parca) . ' /';
                }
                // Kökü 3 harfe inen uzun sözcük de kısadır ("kurlar" → kur: kökten "kurye"yi yakalıyordu)
                $etiket = (string) $zorunlu[0]['label'];
                $kisa = $tek && !str_contains($etiket, ' ') && (strlen($etiket) <= self::KISA_HARF || strlen(TextMatch::stemKey($etiket)) <= 3);
                // Yalnız genel sözcüklerden oluşan ifade ("hesaplama") konulu ifadeye ("kira hesaplama") eşitlikte yenilir
                $ifadeler[] = ['i' => $i, 'f' => TextMatch::fold($ifade), 'c' => $c, 'n' => count($zorunlu), 'sira' => $sira, 'genel' => (bool) $c['allGeneric'],
                    'kisa' => $kisa, 'alts' => $alts];
            }
        }
        $v = ['niyetler' => $niyetler, 'ifadeler' => $ifadeler];
        if ($ifadeler !== []) {
            Cache::set('asistan_niyet_dizini', ['k' => $anahtar, 'v' => $v], 86400);
        }
        return $v;
    }

    /**
     * Kısa ifadenin soruyla eşleşme kalitesi: sözcük aynen 1.0, çekim ekli 0.9; eş anlamlı alternatif ×0.75 (TextMatch::SYN_FACTOR).
     * Çok sözcüklü alternatif (eş anlamlı öbek) soruda bitişik geçmelidir. 6+ harfli eş anlamlıda TextMatch kökü de sayılır.
     * @param list<array{0: string, 1: float}> $alts
     * @param list<string> $tok
     */
    private static function cekimEki(string $w, string $ek): bool
    {
        if (!in_array($ek, self::KISA_EKLER, true)) {
            return false;
        }
        $unlu = ['a', 'e', 'i', 'o', 'u'];
        $ekUnlu = in_array($ek[0], $unlu, true);
        // Ünlüsüz kısaltma harf adıyla okunur ve ünlüyle biter: "kdv'si", "mtvsi", "sgk'ya"
        if (in_array(substr($w, -1), $unlu, true) || strpbrk($w, 'aeiou') === false) {
            // Ünlüyle biten sözcüğe ünlüyle başlayan ek gelmez (kira+yı, kira+m+ı; "kira+a" yok); "-la" burada fiil yapar (kirala)
            return !$ekUnlu && $ek !== 'la' && $ek !== 'le';
        }
        // Ünsüzle biten sözcüğe kaynaştırma ünsüzlü ek (y, n, s, m) gelmez: "kur+ye" (kurye), "kur+su" (kursu) çekim değildir;
        // ünlüyle başlayan ek yalnız 4+ harfte ("kur+um" kurum, "gib+i" gibi, "bes+in" besin gerçek sözcüklerdir)
        if ($ekUnlu) {
            return strlen($w) >= 4;
        }
        return !in_array($ek[0], ['y', 'n', 's', 'm'], true);
    }

    private static function kisaKalite(array $alts, array $tok, string $katli): float
    {
        $en = 0.0;
        foreach ($alts as [$w, $fa]) {
            if (str_contains($w, ' ')) {
                if (str_contains($katli, ' ' . $w . ' ')) {
                    $en = max($en, $fa);
                }
                continue;
            }
            $wl = strlen($w);
            $st = $wl > self::KISA_HARF ? TextMatch::stemKey($w) : '';
            foreach ($tok as $t) {
                if ($t === $w) {
                    $en = max($en, $fa);
                } elseif (str_starts_with($t, $w)) {
                    $ek = substr($t, $wl);
                    if (self::cekimEki($w, $ek)) {
                        $en = max($en, 0.9 * $fa);
                    }
                } elseif ($st !== '' && TextMatch::stemUsable($w, $st) && TextMatch::stemKey($t) === $st) {
                    $en = max($en, 0.9 * $fa);
                }
            }
        }
        return $en;
    }

    /**
     * Asistanın bildiği sözcükler (katlanmış ve kökleri): niyet ifadeleri, eş anlamlıları, genel ve durak sözcükleri. Kayit, büyük
     * harfli bilinmeyen sözcüğü özel ad sayarken kullanır.
     * @return array<string, true>
     */
    public static function sozluk(): array
    {
        static $memo = null;
        static $imza = null;
        $dizin = self::dizin();
        $k = md5(implode("\n", array_column($dizin['ifadeler'], 'f')));
        if ($memo !== null && $imza === $k) {
            return $memo;
        }
        $s = [];
        foreach (array_merge(self::GENEL, TextMatch::STOP) as $w) {
            $s[$w] = true;
        }
        foreach ($dizin['ifadeler'] as $f) {
            foreach (array_merge(explode(' ', $f['f']), array_column($f['alts'], 0)) as $w) {
                foreach (explode(' ', (string) $w) as $p) {
                    if ($p !== '') {
                        $s[$p] = true;
                        $s[TextMatch::stemKey($p)] = true;
                    }
                }
            }
        }
        $imza = $k;
        return $memo = $s;
    }

    /** Site araması yanıtı ya da null (sonuç yok). */
    private static function arama(string $q, array $dugumler, bool $tutarVar = false): ?array
    {
        // Tutar aranmaz: "40 bin" sorusu hesap planı "40" ve çıkış kodu "40" sayfalarına gidiyordu
        $aq = Search::temizle($tutarVar ? trim((string) preg_replace('/(?<![\p{L}])[\d.,]+\s*(milyar|milyon|bin|mn|k|tl|lira)?(?![\p{L}])/iu', ' ', $q)) : $q);
        if ($aq === '') {
            return null;
        }
        try {
            $r = Search::ara($aq, 'oneri');
            if ($r['tur'] !== 'kisisel' && $r['en_iyi'] === null && is_string($r['oneri'] ?? null) && $r['oneri'] !== '') {
                $r = Search::ara($r['oneri'], 'oneri');
            }
        } catch (\Throwable) {
            return null;
        }
        $ek = self::ekSecenekler($dugumler);
        if ($r['tur'] === 'kisisel' && is_array($r['yonlendir'] ?? null)) {
            // Kişisel veri biçimli soru: değer aranmaz, yansıtılmaz; ilgili doğrulama aracına ya da listeye yönlendirilir
            return ['kaynak' => 'arama', 'dugum' => '', 'mesaj' => (string) $r['yonlendir']['metin'],
                'secenekler' => array_merge([['etiket' => 'Sayfayı aç', 'tur' => 'baglanti', 'hedef' => (string) $r['yonlendir']['url']]], $ek)];
        }
        $sonuc = [];
        $ogeler = $r['en_iyi'] !== null ? [$r['en_iyi']] : [];
        foreach ($r['gruplar'] ?? [] as $g) {
            foreach ($g['ogeler'] ?? [] as $o) {
                $ogeler[] = $o;
            }
        }
        foreach ($ogeler as $o) {
            $url = (string) ($o['url'] ?? '');
            $baslik = trim((string) ($o['baslik'] ?? ''));
            if ($url === '' || $baslik === '' || isset($sonuc[$url])) {
                continue;
            }
            $sonuc[$url] = ['etiket' => mb_substr($baslik, 0, Tohum::ETIKET_EN_COK), 'tur' => 'baglanti', 'hedef' => $url];
            if (count($sonuc) >= self::ARAMA_SONUC) {
                break;
            }
        }
        if (!$sonuc) {
            return null;
        }
        return ['kaynak' => 'arama', 'dugum' => '', 'mesaj' => self::ARAMA_MESAJI, 'secenekler' => array_merge(array_values($sonuc), $ek)];
    }

    /** Arama yanıtının ardından: yeniden sor, WhatsApp (anlaşılamadı düğümündeki gibi), çözüldü. */
    private static function ekSecenekler(array $dugumler): array
    {
        $out = [];
        if (isset($dugumler['baslangic'])) {
            $out[] = ['etiket' => 'Başka bir şey sormak istiyorum', 'tur' => 'dugum', 'hedef' => 'baslangic'];
        }
        $wa = array_values(array_filter($dugumler['anlasilamadi']['secenekler'] ?? [], static fn ($s) => $s['tur'] === 'whatsapp'));
        $out[] = $wa[0] ?? ['etiket' => 'WhatsApp’tan yazın', 'tur' => 'whatsapp', 'hedef' => ''];
        $out[] = ['etiket' => 'Sorunum çözüldü', 'tur' => 'cozuldu', 'hedef' => ''];
        return $out;
    }

    /** Birden çok söyleyişten biri; aynı soruya aynı söyleyiş (yeniden deneme tutarlı görünsün). */
    private static function sec(array $mesajlar, string $q): string
    {
        if (!$mesajlar) {
            return '';
        }
        return (string) $mesajlar[crc32(TextMatch::fold($q)) % count($mesajlar)];
    }

    /**
     * Sorudaki tutar: "50 bin", "50.000", "50k", "1,5 milyon", "50000 TL". Yıl (1900–2099, çarpansız), yüzde ve 100'den küçük
     * çarpansız sayılar tutar sayılmaz ("2026 asgari ücret", "%20 kdv", "5 yıl"). İlk uygun sayı; yoksa null.
     */
    public static function sayi(string $q): int|float|null
    {
        $m = TextMatch::lower(KisiselBicim::metin($q));
        if (!preg_match_all('/(?<![\d.,%])(\d{1,3}(?:\.\d{3})+|\d+)(?:[,.](\d{1,2}))?(?![\d])\s*(milyar|milyon|bin|mn|k)?(?![\p{L}])(\s*%)?/u', $m, $all, PREG_SET_ORDER)) {
            return null;
        }
        foreach ($all as $x) {
            if (($x[4] ?? '') !== '') {
                continue; // yüzde
            }
            $tam = str_replace('.', '', $x[1]);
            $kesir = $x[2] ?? '';
            $carpan = ['milyar' => 1e9, 'milyon' => 1e6, 'mn' => 1e6, 'bin' => 1e3, 'k' => 1e3][$x[3] ?? ''] ?? 1.0;
            // "1.5 milyon": noktalı ondalık yalnız çarpanla anlamlı; çarpansız "50.5" ondalık sayılmaz
            $v = (float) ($tam . ($kesir !== '' ? '.' . $kesir : ''));
            if ($carpan === 1.0 && (($kesir !== '' && str_contains($x[0], '.') && !str_contains($x[0], ',')) || $v < 100
                || (strlen($tam) === 4 && preg_match('/^(19|20)\d\d$/', $tam) && $kesir === '' && !str_contains($x[1], '.')))) {
                continue;
            }
            $v *= $carpan;
            $v = round($v, 2);
            return floor($v) === $v && $v < PHP_INT_MAX ? (int) $v : $v;
        }
        return null;
    }
}
