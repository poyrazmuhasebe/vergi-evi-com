<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Sağ alttaki sabit WhatsApp iletişim düğmesi (app/views/partials/whatsapp.php; yalnız layouts/main).
 * Ayarlar (Site Ayarları → İletişim): whatsapp_aktif (1/0), whatsapp_numara (ülke koduyla, yalnız rakam),
 * whatsapp_metin (düğme yazısı), whatsapp_mesaj (hazır mesaj; boşsa ?text= eklenmez), whatsapp_yanitlayan (mesajları yanıtlayan
 * mali müşavir/ofis; isteğe bağlı, etiket ve yasal metinlerde {{whatsapp_yanitlayan}} — işleten değildir).
 * Numara geçersizse ya da düğme kapalıysa hiçbir şey basılmaz.
 */
final class WhatsApp
{
    public const DEFAULT_TEXT = 'Mali müşavire WhatsApp ile danışın';

    /** Boşluk, +, tire, nokta, parantez ve baştaki 00 temizlenir; başka karakter kalırsa olduğu gibi döner (geçersiz sayılır). */
    public static function normalize(string $raw): string
    {
        $n = preg_replace('/[\s+\-.()\/]/u', '', trim($raw)) ?? '';
        if (str_starts_with($n, '00')) {
            $n = substr($n, 2);
        }
        return $n;
    }

    /** Uluslararası biçim (E.164, + olmadan): 0 ile başlamayan 8–15 rakam. */
    public static function isValid(string $number): bool
    {
        return (bool) preg_match('/^[1-9]\d{7,14}$/', $number);
    }

    /** wa.me adresi; düğme kapalı ya da numara geçersizse null. */
    public static function url(): ?string
    {
        if (Settings::get('whatsapp_aktif', '1') !== '1') {
            return null;
        }
        $number = self::normalize(Settings::get('whatsapp_numara'));
        if (!self::isValid($number)) {
            return null;
        }
        $url = 'https://wa.me/' . $number;
        $msg = trim(Settings::get('whatsapp_mesaj'));
        return $msg === '' ? $url : $url . '?text=' . rawurlencode($msg);
    }

    /** Ekran okuyucu etiketi: görünen yazıyla başlar (WCAG 2.5.3); yanıtlayan mali müşavir/ofis ayarı doluysa adı eklenir. */
    public static function label(): string
    {
        $who = trim(Settings::get('whatsapp_yanitlayan'));
        return self::text() . ($who !== '' ? ' — ' . $who : '') . ' (WhatsApp yeni sekmede açılır)';
    }

    public static function text(): string
    {
        return trim(Settings::get('whatsapp_metin', self::DEFAULT_TEXT)) ?: self::DEFAULT_TEXT;
    }
}
