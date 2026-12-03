<?php
declare(strict_types=1);

namespace App\Tools\Yasalfaiz;

/** Girdi hatası: Türkçe mesaj + hatalı alan adları (görünümde aria-invalid işareti için). */
final class Hata extends \InvalidArgumentException
{
    /** @param string[] $alanlar */
    public function __construct(string $message, public readonly array $alanlar = [])
    {
        parent::__construct($message);
    }
}
