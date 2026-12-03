<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/** Güvenli HTTP istemcisi reddi ya da ağ hatası. Mesaj Türkçe ve gizli bilgi (API anahtarı, başlık) İÇERMEZ. */
final class IstemciHatasi extends \RuntimeException
{
}
