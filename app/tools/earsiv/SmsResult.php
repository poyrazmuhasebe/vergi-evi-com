<?php
declare(strict_types=1);

namespace App\Tools\Earsiv;

/** SMS onay yanıtının yorumu (§2.8 adım 5). "belirsiz" asla başarı sayılmaz. */
final class SmsResult
{
    /** @return array{durum:string, mesaj:string} */
    public static function interpret(mixed $d): array
    {
        $msg = '';
        if (is_string($d)) {
            $msg = trim($d);
        } elseif (is_array($d)) {
            foreach (['msg', 'mesaj', 'message', 'sonucMesaji', 'data'] as $k) {
                if (isset($d[$k]) && is_string($d[$k]) && trim($d[$k]) !== '') {
                    $msg = trim($d[$k]);
                    break;
                }
            }
        }
        if ($msg === '') {
            return ['durum' => 'belirsiz', 'mesaj' => ''];
        }
        $low = Messages::lower($msg);
        // Ret kontrolü başarıdan önce: "başarısız" kelimesi "başarı" içerir.
        if (preg_match('/hatal|geçersiz|yanlış|başarısız|süresi dol|süresi geç|bulunamad|reddedil|hata/u', $low)) {
            return ['durum' => 'basarisiz', 'mesaj' => $msg];
        }
        if (preg_match('/başarılı|doğrulandı/u', $low)) {
            return ['durum' => 'basarili', 'mesaj' => $msg];
        }
        return ['durum' => 'belirsiz', 'mesaj' => $msg];
    }
}
