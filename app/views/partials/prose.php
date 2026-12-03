<?php
/**
 * Temizlenmiş içerik HTML'ini basar; kabı olmayan her <table>'ı kaydırılabilir .table-wrap içine alır
 * (dar ekranda sütun gizlenmez, tablo kendi kabında kayar; kap klavyeyle odaklanıp kaydırılabilir).
 * Kullanım: <?= $this->insert('partials/prose', ['html' => safe_html(...)]) ?>
 * $html zaten HtmlSanitizer'dan geçmiş olmalıdır; burada yalnız sabit işaretleme eklenir.
 * @var string $html
 */
echo preg_replace_callback(
    '~(?<!<div class="table-wrap">)<table\b.*?</table>~is',
    static function (array $m): string {
        $label = preg_match('~<caption[^>]*>(.*?)</caption>~is', $m[0], $c) ? trim(html_entity_decode(strip_tags($c[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
        $label = $label !== '' ? $label : 'Tablo';
        return '<div class="table-wrap" role="region" tabindex="0" aria-label="' . e($label . ' (yatay kaydırılabilir)') . '">' . $m[0] . '</div>';
    },
    (string) $html
) ?? (string) $html;
