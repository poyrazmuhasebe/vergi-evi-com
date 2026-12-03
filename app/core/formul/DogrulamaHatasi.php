<?php
declare(strict_types=1);

namespace App\Core\Formul;

/**
 * Tanımdaki bir doğrulama kuralı sağlanmadı (ör. "Aylık kira tutarını girin …"). Kullanıcı girdisi hatasıdır:
 * araçların mevcut InvalidArgumentException akışıyla aynı biçimde kullanıcıya gösterilir.
 * $alan: doğrulamanın isteğe bağlı "alan" anahtarı (hatalı form alanının adı). Araçlar hatalı alanı mesaj metninden değil
 * bundan bulur; böylece yönetici mesajın kelimesini değiştirse de doğru alan işaretlenir (JS: e.alan).
 */
final class DogrulamaHatasi extends \InvalidArgumentException
{
    public function __construct(string $message = '', public readonly ?string $alan = null)
    {
        parent::__construct($message);
    }
}
