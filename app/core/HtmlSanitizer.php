<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Yönetim panelinden girilen zengin içerik için DOM tabanlı izin listesi süzgeci.
 * Regex yerine ayrıştırıcı kullanılır: izin verilmeyen etiketler kaldırılır (metni korunur),
 * her etiket için yalnızca izinli öznitelikler kalır, URL'ler entity çözümünden SONRA
 * şema denetiminden geçer.
 */
final class HtmlSanitizer
{
    private const TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'a', 'table', 'thead',
        'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'blockquote', 'code', 'pre', 'span', 'div', 'hr', 'small', 'sup', 'sub',
        'figure', 'figcaption', 'img', 'dl', 'dt', 'dd', 'abbr', 'time'];

    /** Tamamen (içeriğiyle) silinecek etiketler. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'form',
        'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'frame', 'frameset', 'applet', 'video', 'audio'];

    private const ATTRS = [
        '*' => ['title', 'class', 'id', 'lang'],
        'a' => ['href', 'rel', 'target'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'td' => ['colspan', 'rowspan'],
        'ol' => ['start'],
        'time' => ['datetime'],
        'abbr' => ['title'],
    ];

    public static function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__kok">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__kok');
        if (!$root) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES, 'UTF-8');
        }
        self::walk($root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }
        return $out;
    }

    private static function walk(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction || $child instanceof \DOMCdataSection) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof \DOMElement) {
                continue;
            }
            $tag = strtolower($child->localName ?? '');
            if (in_array($tag, self::DROP, true) || $child->prefix !== null && $child->prefix !== '') {
                $node->removeChild($child);
                continue;
            }
            if (!in_array($tag, self::TAGS, true)) {
                // Etiketi kaldır, içeriğini (güvenli hâle getirerek) koru.
                self::walk($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            self::attrs($child, $tag);
            self::walk($child);
        }
    }

    private static function attrs(\DOMElement $el, string $tag): void
    {
        $allowed = array_merge(self::ATTRS['*'], self::ATTRS[$tag] ?? []);
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);
            if (!in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->name);
                continue;
            }
            if ($name === 'href' || $name === 'src') {
                if (!self::safeUrl($attr->value, $name === 'src')) {
                    $el->removeAttribute($attr->name);
                }
            }
            if ($name === 'target' && $attr->value !== '_blank') {
                $el->removeAttribute('target');
            }
        }
        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }

    /** DOM değeri entity'leri çözülmüş hâldedir; kontrol karakterleri ve boşluklar da temizlenip şema bakılır. */
    public static function safeUrl(string $url, bool $isSrc): bool
    {
        $u = strtolower(preg_replace('/[\x00-\x20\x7f]+/u', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        if ($u === '' || str_starts_with($u, '#') || str_starts_with($u, '/') && !str_starts_with($u, '//')) {
            return true;
        }
        if (preg_match('#^https?://#', $u)) {
            return true;
        }
        if (!$isSrc && preg_match('#^(mailto|tel):#', $u)) {
            return true;
        }
        // Şemasız göreli adres (ör. "sayfa"): iki nokta üst üste içermiyorsa güvenli
        return !str_contains(explode('/', $u)[0], ':') && !str_starts_with($u, '//');
    }
}
