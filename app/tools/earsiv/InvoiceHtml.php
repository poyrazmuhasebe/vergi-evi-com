<?php
declare(strict_types=1);

namespace App\Tools\Earsiv;

/**
 * GİB'in döndürdüğü fatura HTML'ini güvenli görüntüleme/yazdırma için hazırlar (§8).
 * - Durum filigranı (FATURA SİLİNDİ / İPTAL KABUL EDİLDİ ...)
 * - UTF-8 meta ve CSP (dış bağlantı yok; karekod betiği satır içi çalışabilir)
 * - Ana sayfadan postMessage ile gelen "yazdır" komutu için küçük köprü betiği
 * HTML yalnızca sandbox'lı iframe'de, ayrı bir adresten ve CSP başlığıyla sunulur.
 */
final class InvoiceHtml
{
    public const CSP = "default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data:; font-src data:; connect-src 'none'; form-action 'none'; frame-src 'none'; base-uri 'none'";

    public static function watermarkText(array $row): ?string
    {
        if (($row['onayDurumu'] ?? '') === 'Silinmiş') {
            return 'FATURA SİLİNDİ';
        }
        $tur = ($row['iptalItiraz'] ?? '') === '1' ? 'İTİRAZ' : 'İPTAL';
        return match ((string) ($row['talepDurum'] ?? '')) {
            '0' => $tur . ' AŞAMASINDA',
            '1' => $tur . ' KABUL EDİLDİ',
            '2' => $tur . ' REDDEDİLDİ',
            default => null,
        };
    }

    public static function prepare(string $html, array $row): string
    {
        if (class_exists(\Normalizer::class)) {
            $html = \Normalizer::normalize($html, \Normalizer::FORM_C) ?: $html;
        }
        $mark = self::watermarkText($row);
        $replaced = 0;
        if (($row['onayDurumu'] ?? '') === 'Silinmiş') {
            // GİB silinmiş faturaya kendi "İPTAL EDİLMİŞ" yazısını basar; silinmiş ≠ iptal olduğu için düzeltilir.
            $html = preg_replace('/>(\s|&nbsp;)*(İPTAL|İptal|iptal|IPTAL)(\s|&nbsp;)+(EDİLMİŞTİR|EDİLMİŞ|EDİLDİ|EDILMISTIR|EDILMIS|EDILDI|edilmiştir|edilmiş|edildi)(\s|&nbsp;)*</u', '>FATURA SİLİNDİ<', $html, -1, $replaced) ?? $html;
        }
        if ($mark !== null && $replaced === 0) {
            $div = '<div data-earsiv-filigran="1" style="position:fixed;top:50%;left:50%;transform:translate(-50%,-50%) rotate(-35deg);font-size:54px;font-weight:800;color:rgba(200,0,0,0.32);white-space:nowrap;z-index:99999;pointer-events:none;font-family:Arial,sans-serif;letter-spacing:2px;">'
                . htmlspecialchars($mark, ENT_QUOTES, 'UTF-8') . '</div>';
            $html = preg_match('/<body[^>]*>/i', $html) ? (preg_replace('/(<body[^>]*>)/i', '$1' . $div, $html, 1) ?? $html) : $div . $html;
        }

        $head = '<meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="' . self::CSP . '">'
            . '<style>@media print{@page{margin:10mm}}</style>';
        $bridge = '<script>window.addEventListener("message",function(e){if(e.source===window.parent&&e.data&&e.data.cmd==="yazdir"){window.print();}});</script>';

        // <header> etiketiyle karışmasın diye "<head" sonrasında boşluk ya da ">" aranır.
        if (preg_match('/<head(?=[\s>])[^>]*>/i', $html)) {
            $html = preg_replace('/(<head(?=[\s>])[^>]*>)/i', '$1' . $head, $html, 1) ?? $html;
        } elseif (preg_match('/<html[^>]*>/i', $html)) {
            $html = preg_replace('/(<html[^>]*>)/i', '$1<head>' . $head . '</head>', $html, 1) ?? $html;
        } else {
            $html = '<head>' . $head . '</head>' . $html;
        }
        if (stripos($html, '</body>') !== false) {
            $html = preg_replace('#</body>#i', $bridge . '</body>', $html, 1) ?? $html;
        } else {
            $html .= $bridge;
        }
        if (!preg_match('/^\s*<!doctype/i', $html)) {
            $html = "<!DOCTYPE html>\n" . $html;
        }
        return $html;
    }
}
