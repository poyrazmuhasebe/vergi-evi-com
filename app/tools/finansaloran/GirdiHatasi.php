<?php
declare(strict_types=1);

namespace App\Tools\Finansaloran;

/** Kullanıcı girdisi hatası: mesaj + hatalı form alanı (aria-invalid için). */
final class GirdiHatasi extends \InvalidArgumentException
{
    public function __construct(string $mesaj, public readonly string $alan)
    {
        parent::__construct($mesaj);
    }
}
