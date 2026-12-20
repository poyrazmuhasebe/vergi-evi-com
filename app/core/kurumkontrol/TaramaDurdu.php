<?php
declare(strict_types=1);

namespace App\Core\KurumKontrol;

/** GİB taraması durma koşulu (engel, biçim değişikliği, ağ hatası): değişiklik yapılmaz, bildirilir; yeniden deneme yok. */
final class TaramaDurdu extends \RuntimeException
{
}
