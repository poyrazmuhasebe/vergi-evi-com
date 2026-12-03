<?php
declare(strict_types=1);

namespace App\Core\Formul;

/**
 * Formül dilinde "kayıt" değeri: sonucu (sonuc) tanımlanmamış bir işlev çağrısının parametreleri ve adımları (ad => değer).
 * Formülde alan erişimi noktalı adla yazılır: b = bordro(…) → b.net. JS karşılığı formul.js Kayit (aynı JSON biçimi).
 */
final class Kayit
{
    /** @param array<string, mixed> $alanlar */
    public function __construct(public readonly array $alanlar)
    {
    }
}
