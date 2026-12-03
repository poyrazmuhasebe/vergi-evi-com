<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Tasarım ayarlarının tek kaynağı (tasarım yönü B "Gece Mavisi ve Kum", 2026-12).
 * Renkler main.css'teki tokenlarda tanımlıdır; burada yalnız yönetim panelindeki renk/yazı tipi ayarlarının
 * varsayılanları ve <head>'e basılan ek etiketler bulunur (layouts/main ve layouts/embed buradan okur).
 *
 * Renk ayarları (settings.color_*) yalnız AÇIK temada ilgili anlamsal tokenı ezer: ezme `:root{}` (özgüllük 0,1,0),
 * koyu tema blokları `:root[data-theme=dark]` / `:root:not([data-theme=light])` (0,2,0) olduğundan koyu palet bozulmaz.
 * Ayar değeri varsayılana eşitse hiçbir şey basılmaz (main.css geçerli). Eski (2026-11 mavi) varsayılanlar 0034 ile yenilenir.
 */
final class Theme
{
    /** Ayar anahtarı => [varsayılan, ezilen CSS değişkeni]. main.css :root ile aynı değerler. */
    public const COLORS = [
        'color_primary' => ['#1F3B61', '--color-primary'],
        'color_primary_hover' => ['#182F4E', '--color-primary-hover'],
        'color_primary_dark' => ['#14243A', '--color-primary-dark'],
        'color_accent' => ['#B0442A', '--color-accent'],
    ];

    /** 2026-11'e kadarki varsayılanlar (migration 0034 bunlara eşit ayarları yeni değerlere taşır). */
    public const LEGACY_COLORS = [
        'color_primary' => '#1A4D8F',
        'color_primary_hover' => '#163F75',
        'color_primary_dark' => '#12355F',
        'color_accent' => '#A15C07',
    ];

    /** Tarayıcı arayüz rengi (<meta name="theme-color">): üst bilginin yüzey rengi (main.css --color-surface). */
    public const THEME_COLOR = ['light' => '#FFFCF6', 'dark' => '#18202B'];

    public const FONT_DEFAULT = 'onest';

    /** Önceden yüklenen yazı tipi dosyaları (Türkçe sayfada ikisi de iner: ı latin, ğ ş İ latin-ext). */
    public const FONT_FILES = [
        'fonts/onest/onest-latin-wght-normal.woff2',
        'fonts/onest/onest-latin-ext-wght-normal.woff2',
    ];

    /** Koyu tema varyantı olan görseller: açık anahtar => koyu anahtar (media tablosu; seed-data + migration 0034). */
    public const DARK_MEDIA = [
        'hero-home' => 'hero-home_koyu',
        'illus-trust' => 'illus-trust_koyu',
        'illus-coming' => 'illus-coming_koyu',
        'illus-404' => 'illus-404_koyu',
        'earsiv-hero' => 'earsiv-hero_koyu',
        'earsiv-steps' => 'earsiv-steps_koyu',
    ];

    /**
     * Temaya duyarlı görsel: açık <img class="img-acik"> + koyu <img class="img-koyu" loading="lazy">; CSS (main.css) görünen
     * temaya göre birini gösterir (<img> içindeki SVG sayfanın data-theme'ini göremediği için iki öğe). Logo kuralıyla aynı:
     * koyu kayıt yoksa ya da yönetici açık görseli değiştirip koyuyu değiştirmediyse yalnız açık görsel basılır (özel görsel korunur).
     * Gizli (display:none) lazy görsel indirilmez. Koyu görsel ekran okuyucudan gizlenir (aynı içerik).
     */
    public static function img(string $key, array $attrs = []): string
    {
        $darkKey = self::DARK_MEDIA[$key] ?? ($key . '_koyu');
        $light = Media::find($key);
        $dark = Media::find($darkKey);
        if (!$dark || (!empty($light['file_path']) && empty($dark['file_path']))) {
            return Media::img($key, $attrs);
        }
        $cls = trim(($attrs['class'] ?? '') . ' img-acik');
        $darkAttrs = ['class' => trim(($attrs['class'] ?? '') . ' img-koyu'), 'loading' => 'lazy', 'fetchpriority' => null, 'alt' => '', 'aria-hidden' => 'true'];
        foreach (['width', 'height', 'style'] as $k) {
            if (isset($attrs[$k])) {
                $darkAttrs[$k] = $attrs[$k];
            }
        }
        return Media::img($key, ['class' => $cls] + $attrs) . Media::img($darkKey, $darkAttrs);
    }

    public static function font(): string
    {
        $f = setting('font_family', self::FONT_DEFAULT);
        return $f === 'sistem' ? 'sistem' : self::FONT_DEFAULT;
    }

    /** Panelde özelleştirilmiş renkler: ['--color-primary:#123456', …] */
    public static function colorOverrides(): array
    {
        $out = [];
        foreach (self::COLORS as $key => [$default, $var]) {
            $v = setting($key, $default);
            if (strcasecmp($v, $default) !== 0 && preg_match('/^#[0-9a-f]{6}$/i', $v)) {
                $out[] = $var . ':' . $v;
            }
        }
        return $out;
    }

    /** <head> içine, CSS'ten ÖNCE: yazı tipi ön yüklemesi (yalnız Onest seçiliyken). Adres main.css @font-face url'siyle birebir aynı (sürüm parametresi yok; yoksa dosya iki kez iner). */
    public static function preloadTags(): string
    {
        if (self::font() !== self::FONT_DEFAULT) {
            return '';
        }
        $html = '';
        foreach (self::FONT_FILES as $f) {
            $html .= '<link rel="preload" href="' . e(path('assets/' . $f)) . '" as="font" type="font/woff2" crossorigin>' . "\n";
        }
        return $html;
    }

    /** <head> içine, main.css'ten SONRA: panel renk ezmeleri ve "sistem" yazı tipi seçimi. Değerler doğrulanmış hex / sabit metin. */
    public static function styleTag(): string
    {
        $decl = self::colorOverrides();
        if (self::font() !== self::FONT_DEFAULT) {
            $decl[] = '--font-sans:var(--font-system)';
            $decl[] = '--font-heading:var(--font-system)';
        }
        return $decl ? '<style>:root{' . e(implode(';', $decl)) . '}</style>' . "\n" : '';
    }

    /** Açık ve koyu sistem teması için iki theme-color etiketi (tema.js kullanıcı seçimine göre ikisini de günceller). */
    public static function themeColorMeta(): string
    {
        return '<meta name="theme-color" content="' . self::THEME_COLOR['light'] . '" media="(prefers-color-scheme: light)" data-tc-light="' . self::THEME_COLOR['light'] . '" data-tc-dark="' . self::THEME_COLOR['dark'] . '">' . "\n"
            . '<meta name="theme-color" content="' . self::THEME_COLOR['dark'] . '" media="(prefers-color-scheme: dark)" data-tc-light="' . self::THEME_COLOR['light'] . '" data-tc-dark="' . self::THEME_COLOR['dark'] . '">';
    }
}
