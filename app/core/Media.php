<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Görsel yönetimi. Sitedeki her görsel bir "anahtar" ile media tablosunda tanımlıdır.
 * Varsayılan değer projenin çizdiği SVG'dir (assets/img/...); admin yeni dosya
 * yüklediğinde uploads/ altındaki dosya kullanılır. Varsayılana dönmek tek tıktır.
 */
final class Media
{
    private static ?array $items = null;

    public static function all(): array
    {
        if (self::$items !== null) {
            return self::$items;
        }
        self::$items = Cache::remember('media', 3600, static function (): array {
            try {
                $rows = Database::instance()->fetchAll('SELECT * FROM media ORDER BY mgroup, sort_order, id');
            } catch (\Throwable $e) {
                Logger::error('Medya okunamadı: ' . $e->getMessage());
                return [];
            }
            $out = [];
            foreach ($rows as $r) {
                $out[$r['mkey']] = $r;
            }
            return $out;
        });
        return self::$items;
    }

    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    public static function relPath(string $key): string
    {
        $m = self::find($key);
        if (!$m) {
            return 'assets/img/placeholder.svg';
        }
        if (!empty($m['file_path']) && is_file(ROOT_PATH . '/' . $m['file_path'])) {
            return $m['file_path'];
        }
        return (string) $m['default_path'];
    }

    public static function url(string $key): string
    {
        $rel = self::relPath($key);
        $full = ROOT_PATH . '/' . $rel;
        $v = is_file($full) ? filemtime($full) : 0;
        return path($rel) . '?v=' . $v;
    }

    public static function img(string $key, array $attrs = []): string
    {
        $m = self::find($key) ?? [];
        $attrs += [
            'src'      => self::url($key),
            'alt'      => $m['alt_text'] ?? '',
            'width'    => $m['width'] ?? null,
            'height'   => $m['height'] ?? null,
            'loading'  => 'lazy',
            'decoding' => 'async',
        ];
        $html = '<img';
        foreach ($attrs as $k => $v) {
            if ($v === null || $v === false || $v === '') {
                if ($k === 'alt') {
                    $html .= ' alt=""';
                }
                continue;
            }
            $html .= ' ' . e($k) . '="' . e($v) . '"';
        }
        return $html . '>';
    }

    /**
     * Varsayılan görselin aynı klasördeki boy kardeşi (ör. hero-gunduz-genis.webp → hero-gunduz-dar.webp). Panelden dosya
     * yüklenmişse kardeşi yoktur: yüklenen dosyanın adresi döner, tek dosya her boyda kullanılır.
     */
    public static function variantUrl(string $key, string $suffix, string $variantSuffix): string
    {
        $m = self::find($key);
        $rel = self::relPath($key);
        if ($m && $rel === $m['default_path'] && str_ends_with($rel, $suffix)) {
            $alt = substr($rel, 0, -strlen($suffix)) . $variantSuffix;
            if (is_file(ROOT_PATH . '/' . $alt)) {
                return path($alt) . '?v=' . filemtime(ROOT_PATH . '/' . $alt);
            }
        }
        return self::url($key);
    }

    /**
     * srcset'li <img>. Varsayılan dosya adı en geniş boyla biter (…-1120.webp) ve diğer boylar aynı adla yanında durur
     * (…-560.webp). Panelden dosya yüklenmişse ya da bir boy eksikse srcset basılmaz, tek dosya kullanılır.
     * @param list<int> $widths küçükten büyüğe
     */
    public static function imgSrcset(string $key, array $widths, array $attrs = []): string
    {
        $m = self::find($key);
        $rel = self::relPath($key);
        if ($m && $rel === $m['default_path'] && preg_match('/-\d+\.webp$/', $rel)) {
            $set = [];
            foreach ($widths as $w) {
                $alt = (string) preg_replace('/-\d+\.webp$/', '-' . $w . '.webp', $rel);
                if (!is_file(ROOT_PATH . '/' . $alt)) {
                    $set = [];
                    break;
                }
                $set[$w] = path($alt) . '?v=' . filemtime(ROOT_PATH . '/' . $alt);
            }
            if ($set) {
                $attrs = ['src' => reset($set), 'srcset' => implode(', ', array_map(static fn ($w, $u) => $u . ' ' . $w . 'w', array_keys($set), $set))] + $attrs;
            }
        }
        if (!isset($attrs['srcset'])) {
            unset($attrs['sizes']);
        }
        return self::img($key, $attrs);
    }

    public static function flush(): void
    {
        self::$items = null;
        Cache::forget('media');
    }
}
