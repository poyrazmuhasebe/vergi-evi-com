<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Güvenli görsel yükleme: uzantı + gerçek MIME (finfo) kontrolü, boyut sınırı,
 * rastgele dosya adı, SVG içinde betik/olay özniteliği taraması.
 */
final class Upload
{
    private const TYPES = [
        'image/svg+xml' => 'svg',
        'image/png'     => 'png',
        'image/jpeg'    => 'jpg',
        'image/webp'    => 'webp',
        'image/gif'     => 'gif',
        'image/x-icon'  => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
    ];
    private const MAX_BYTES = 4 * 1024 * 1024;

    /**
     * @return array{path:string, width:?int, height:?int}
     */
    public static function image(array $file, string $subdir = 'media'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Dosya yüklenemedi (hata kodu ' . (int) ($file['error'] ?? -1) . ').');
        }
        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new \RuntimeException('Dosya en fazla 4 MB olabilir.');
        }
        $tmp = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            throw new \RuntimeException('Geçersiz yükleme.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        if ($mime === 'text/xml' || $mime === 'application/xml' || $mime === 'text/plain') {
            // Bazı sunucular SVG'yi XML olarak tanır.
            $head = (string) file_get_contents($tmp, false, null, 0, 2048);
            if (stripos($head, '<svg') !== false) {
                $mime = 'image/svg+xml';
            }
        }
        if (!isset(self::TYPES[$mime])) {
            throw new \RuntimeException('Yalnızca SVG, PNG, JPG, WEBP, GIF veya ICO yükleyebilirsiniz.');
        }
        $ext = self::TYPES[$mime];

        if ($ext === 'svg') {
            if (!self::svgSafe((string) file_get_contents($tmp))) {
                throw new \RuntimeException('SVG dosyası betik, dış bağlantı veya desteklenmeyen öğe içeriyor; güvenlik nedeniyle reddedildi. Dosyayı sade bir SVG olarak dışa aktarın ya da PNG yükleyin.');
            }
        }

        $dir = UPLOAD_PATH . '/' . $subdir . '/' . date('Y/m');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Yükleme klasörü oluşturulamadı.');
        }
        $name = bin2hex(random_bytes(8)) . '.' . $ext;
        $target = $dir . '/' . $name;
        if (!move_uploaded_file($tmp, $target)) {
            throw new \RuntimeException('Dosya kaydedilemedi.');
        }
        @chmod($target, 0644);

        $w = $h = null;
        if ($ext !== 'svg' && $ext !== 'ico') {
            $size = @getimagesize($target);
            if ($size) {
                [$w, $h] = $size;
            }
        } elseif ($ext === 'svg') {
            [$w, $h] = self::svgSize((string) file_get_contents($target));
        }

        return ['path' => 'uploads/' . $subdir . '/' . date('Y/m') . '/' . $name, 'width' => $w, 'height' => $h];
    }

    private const SVG_NS = 'http://www.w3.org/2000/svg';
    private const SVG_TAGS = ['svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan',
        'textpath', 'defs', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'title', 'desc', 'symbol', 'use',
        'pattern', 'filter', 'style', 'metadata', 'marker'];

    /**
     * SVG'yi XML olarak ayrıştırıp izin listesiyle denetler (regex atlatmalarına karşı):
     * yalnızca SVG ad alanındaki bilinen öğeler, olay öznitelikleri yok, href yalnızca "#iç-bağlantı",
     * hiçbir değerde (entity çözülmüş hâlde) javascript:/data:/dış url() yok, DOCTYPE/ENTITY yok.
     */
    public static function svgSafe(string $svg): bool
    {
        if ($svg === '' || !mb_check_encoding($svg, 'UTF-8') || str_starts_with($svg, "\xFE\xFF") || str_starts_with($svg, "\xFF\xFE")
            || preg_match('/<!DOCTYPE|<!ENTITY/i', $svg)) {
            return false;
        }
        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok || !$doc->documentElement || strtolower($doc->documentElement->localName) !== 'svg') {
            return false;
        }
        $bad = static fn (string $v): bool => (bool) preg_match('/javascript|vbscript|data:|@import|expression\s*\(|url\(\s*["\']?\s*(?!#)/i',
            preg_replace('/[\x00-\x20]+/', '', html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? $v);
        foreach ($doc->getElementsByTagName('*') as $el) {
            $tag = strtolower($el->localName);
            if ($el->namespaceURI !== self::SVG_NS || (!in_array($tag, self::SVG_TAGS, true) && !str_starts_with($tag, 'fe'))) {
                return false;
            }
            if ($tag === 'style' && $bad($el->textContent)) {
                return false;
            }
            foreach ($el->attributes as $a) {
                $name = strtolower($a->localName);
                if (str_starts_with($name, 'on')) {
                    return false;
                }
                if ($name === 'href' && !str_starts_with(trim($a->value), '#')) {
                    return false;
                }
                if ($bad($a->value)) {
                    return false;
                }
            }
        }
        return true;
    }

    public static function svgSize(string $svg): array
    {
        if (preg_match('/viewBox\s*=\s*["\'][\d.\-]+[\s,]+[\d.\-]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i', $svg, $m)) {
            return [(int) round((float) $m[1]), (int) round((float) $m[2])];
        }
        return [null, null];
    }
}
