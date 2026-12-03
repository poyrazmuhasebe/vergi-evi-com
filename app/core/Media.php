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

    public static function flush(): void
    {
        self::$items = null;
        Cache::forget('media');
    }
}
