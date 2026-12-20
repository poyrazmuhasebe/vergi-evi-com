<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Sayfa fotoğrafları: araç, rehber, oran ve kurumsal sayfalarda dört yer; liste sayfalarında (araçlar, kategoriler, takvim, haberler,
 * kurum numaraları, oranlar ve rehber dizinleri) yalnız ince başlık bandı (tür "genel", slug liste adı, banner(..., 'list')).
 *  - baslik:   başlık bandı (araçta H1'in sağında zemine eriyen bant, telefonda ince şerit; okuma sayfasında H1 altında)
 *  - icerik-1, icerik-2: içerik figürleri; içerik HTML'ine yazılmaz, sunucu tarafında h2 sınırlarına göre yerleştirilir
 *  - kapanis:  içeriğin sonunda geniş, alçak fotoğraf
 * Her yer media tablosunda "sayfa-<tür>-<slug>-<yer>" anahtarıyla durur ve panelden değiştirilebilir. Kaydı ya da dosyası olmayan
 * yer hiç basılmaz (boş kutu kalmaz). Fotoğraflar süstür (alt=""): bilgi taşımazlar, metin her şeyi zaten söyler.
 * Varsayılan dosyalar assets/img/sayfa/<tür>-<slug>-<yer>-<genişlik>.webp (üretim: dev/sayfa-gorselleri.php).
 */
final class PageImages
{
    public const SLOTS = ['baslik', 'icerik-1', 'icerik-2', 'kapanis'];

    /** Sayfa başına en çok fotoğraf: içerikte zaten görsel varsa (ör. rehber fotoğrafları) figürler o kadar azalır. */
    public const MAX_PER_PAGE = 4;

    /** Bir içerik figürü için gereken en az metin (kelime); kısa içerik figürle bölünmez. */
    public const WORDS_PER_FIGURE = 250;

    /** Boy kardeşleri: varsayılan dosya en geniş boyla biter, küçüğü yanında durur. */
    public const WIDTHS = ['baslik' => [800, 1600], 'icerik-1' => [480, 960], 'icerik-2' => [480, 960], 'kapanis' => [480, 960]];

    /** Bant odağı adı => img sınıfı (assets/css/main.css: dikey object-position). Liste dışı değer basılmaz. */
    public const BANNER_FOCUS = ['tepe' => 'odak-tepe', 'ust' => 'odak-ust', 'ust-orta' => 'odak-ust-orta',
        'alt-orta' => 'odak-alt-orta', 'alt' => 'odak-alt'];

    /** @var array<string,string>|null */
    private static ?array $focus = null;

    /** pages.section => anahtardaki tür adı */
    public const SECTION_TYPES = ['oranlar' => 'oran', 'rehber' => 'rehber', '' => 'genel'];

    public static function key(string $type, string $slug, string $slot): string
    {
        return 'sayfa-' . $type . '-' . $slug . '-' . $slot;
    }

    public static function typeOfSection(string $section): string
    {
        return self::SECTION_TYPES[$section] ?? 'genel';
    }

    /** Yer basılabilir mi: kayıt var ve gösterilecek dosya diskte duruyor. */
    public static function has(string $type, string $slug, string $slot): bool
    {
        $key = self::key($type, $slug, $slot);
        return Media::find($key) !== null && is_file(ROOT_PATH . '/' . Media::relPath($key));
    }

    /**
     * Başlık bandı: başlık alanının (.page-head.has-bant) içinde; masaüstünde sağ yarıda arkada durur ve sola doğru zemine erir
     * (formu ve metni aşağı itmez), telefonda başlığın üstünde ince şerit. İlk ekranda olduğu için lazy değildir; masaüstünde çoğu
     * zaman en büyük boyalı öğe (LCP) olduğundan öncelik düşürülmez (800 px dosya ≤30 KB). Okuma sayfasında ($variant 'read') sütun
     * daha dar olduğu için sizes küçüktür. Liste sayfasında ($variant 'list', tür 'genel', slug liste adı) bant daha dardır ve başlık
     * alanını büyütmez: liste ilk ekranda kalır.
     */
    public static function banner(string $type, string $slug, string $variant = 'tool'): string
    {
        if (!self::has($type, $slug, 'baslik')) {
            return '';
        }
        $attrs = ['alt' => '', 'loading' => null, 'decoding' => 'async',
            'sizes' => match ($variant) {
                'tool' => '(min-width:768px) 50vw, 100vw',
                'list' => '(min-width:768px) 480px, 100vw',
                default => '(min-width:768px) 460px, 100vw',
            }, 'class' => self::bannerFocusClass($type, $slug)];
        return '<div class="sayfa-bant">' . Media::imgSrcset(self::key($type, $slug, 'baslik'), self::WIDTHS['baslik'], $attrs) . '</div>';
    }

    /**
     * Bandın odak sınıfı (database/content/sayfa-bant-odak.php). Odak varsayılan fotoğrafa göre seçilmiştir: panelden başka dosya
     * yüklenmişse boş döner (yeni fotoğraf ortadan kırpılır).
     */
    public static function bannerFocusClass(string $type, string $slug): ?string
    {
        if (self::$focus === null) {
            $f = ROOT_PATH . '/database/content/sayfa-bant-odak.php';
            self::$focus = is_file($f) ? (array) require $f : [];
        }
        $class = self::BANNER_FOCUS[self::$focus[$type . '-' . $slug] ?? ''] ?? null;
        $key = self::key($type, $slug, 'baslik');
        $m = Media::find($key);
        return $class !== null && $m && Media::relPath($key) === $m['default_path'] ? $class : null;
    }

    public static function closing(string $type, string $slug): string
    {
        if (!self::has($type, $slug, 'kapanis')) {
            return '';
        }
        return '<div class="sayfa-figur sayfa-kapanis">' . Media::imgSrcset(self::key($type, $slug, 'kapanis'), self::WIDTHS['kapanis'],
            ['alt' => '', 'sizes' => '(min-width:1024px) 960px, 100vw']) . '</div>';
    }

    /**
     * İçerik figürlerini (icerik-1, icerik-2) h2 sınırlarına yerleştirir. Kural:
     *  - sayfadaki toplam fotoğraf MAX_PER_PAGE'i aşmaz (içerikteki <img>'ler, başlık bandı ve kapanış sayılır);
     *  - her figür için en az WORDS_PER_FIGURE kelime ve en az iki h2 gerekir;
     *  - iki figür içeriği kabaca üçe böler (4 h2'de 2. ve 4. h2'nin önü), tek figür ortadaki h2'nin önüne gelir;
     *  - figür, içinde ya da hemen ardında görsel bulunan bölümün yanına konmaz (bir sonraki ya da önceki h2 denenir).
     * $html temizlenmiş içeriktir; eklenen işaretleme sabittir.
     */
    public static function withFigures(string $html, string $type, string $slug): string
    {
        $slots = array_values(array_filter(['icerik-1', 'icerik-2'], static fn (string $s): bool => self::has($type, $slug, $s)));
        if (!$slots) {
            return $html;
        }
        $existing = preg_match_all('~<img\b~i', $html);
        $room = self::MAX_PER_PAGE - $existing - (int) self::has($type, $slug, 'baslik') - (int) self::has($type, $slug, 'kapanis');
        $words = count(preg_split('~\s+~u', trim(strip_tags($html)), -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $slots = array_slice($slots, 0, max(0, min($room, intdiv($words, self::WORDS_PER_FIGURE))));
        preg_match_all('~<h2\b~i', $html, $m, PREG_OFFSET_CAPTURE);
        $pos = array_column($m[0], 1);
        $n = count($pos);
        if (!$slots || $n < 2) {
            return $html;
        }
        if (count($slots) > 1 && $n < 4) {
            $slots = [$slots[0]];
        }
        $targets = count($slots) === 1
            ? [max(1, min($n - 1, (int) round($n / 2)))]
            : [max(1, (int) round($n / 3)), min($n - 1, (int) round(2 * $n / 3))];
        // Bölüm k: k. h2'den (k = 0 ise içerik başından) bir sonrakine kadar
        $section = static function (int $k) use ($html, $pos, $n): string {
            $from = $k === 0 ? 0 : $pos[$k - 1];
            $to = $k < $n ? $pos[$k] : strlen($html);
            return substr($html, $from, $to - $from);
        };
        $hasImg = static fn (string $s): bool => (bool) preg_match('~<(?:img|figure)\b~i', $s);
        $chosen = [];
        foreach ($targets as $t) {
            foreach ([$t, $t + 1, $t - 1] as $c) {
                if ($c < 1 || $c >= $n || isset($chosen[$c]) || isset($chosen[$c - 1]) || isset($chosen[$c + 1])) {
                    continue;
                }
                // Figür c. h2'nin önüne girer: önceki bölüm (c) ve sonraki bölüm (c+1) görselsiz olmalı
                if ($hasImg($section($c)) || $hasImg($section($c + 1))) {
                    continue;
                }
                $chosen[$c] = true;
                break;
            }
        }
        $chosen = array_keys($chosen);
        sort($chosen);
        $slots = array_slice($slots, 0, count($chosen));
        // Sondan başa ekle: önceki konumlar kaymasın
        foreach (array_reverse(array_map(null, $chosen, $slots)) as [$c, $slot]) {
            $fig = '<div class="sayfa-figur">' . Media::imgSrcset(self::key($type, $slug, $slot), self::WIDTHS[$slot],
                ['alt' => '', 'sizes' => '(min-width:768px) 720px, 100vw']) . '</div>' . "\n";
            $html = substr($html, 0, $pos[$c]) . $fig . substr($html, $pos[$c]);
        }
        return $html;
    }

    /**
     * Üretim betiğinin yazdığı kayıt listesinden (database/content/sayfa-gorselleri.php) eksik media kayıtlarını ekler. Panelde
     * değiştirilmiş kayda dokunulmaz. Migration'lar ve kurulum verisi aynı listeyi kullanır.
     * @return list<array{0:string,1:string,2:string,3:string,4:string,5:int,6:int,7:string,8:int}>
     */
    public static function records(): array
    {
        $f = ROOT_PATH . '/database/content/sayfa-gorselleri.php';
        return is_file($f) ? (array) require $f : [];
    }

    public static function seed(Database $db): int
    {
        $now = Database::now();
        $added = 0;
        foreach (self::records() as [$key, $title, $group, $path, $alt, $w, $h, $note, $sort]) {
            if (!$db->value('SELECT 1 FROM media WHERE mkey = ?', [$key])) {
                $db->insert('media', ['mkey' => $key, 'title' => $title, 'mgroup' => $group, 'default_path' => $path,
                    'alt_text' => $alt, 'width' => $w, 'height' => $h, 'usage_note' => $note, 'sort_order' => $sort, 'updated_at' => $now]);
                $added++;
            }
        }
        if ($added) {
            Media::flush();
        }
        return $added;
    }
}
