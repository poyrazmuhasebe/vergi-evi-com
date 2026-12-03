<?php
declare(strict_types=1);

namespace App\Tools\Earsiv;

/**
 * GİB kaynaklı hata. $sessionError = GİB oturumu düştü (kullanıcı yeniden giriş yapmalı).
 * $raw = GİB'in ham metni (kullanıcıya yalnızca çevrilmiş biçimde gösterilir).
 * $ref = kısa başvuru kodu (ör. SSL-60, GIB-HTTP-503, GIB-MESAJ). Kullanıcıya gösterilir ve
 * kimlik bilgisi içermeden loglanır; kullanıcı ekran mesajını iletirken kök neden hemen bulunur.
 */
final class GibException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly bool $sessionError = false,
        public readonly string $raw = '',
        public readonly bool $timeout = false,
        public readonly string $ref = '',
    ) {
        parent::__construct($message);
    }

    /** Sunucu/ağ/GİB altyapısı kaynaklı mı (kullanıcının kimlik bilgisiyle ilgisiz)? */
    public function isInfrastructure(): bool
    {
        return $this->timeout || preg_match('/^(SSL-|AG-|ZAMAN-ASIMI|GIB-HTTP-5|GIB-HTML)/', $this->ref) === 1;
    }
}
