<?php
declare(strict_types=1);

namespace App\Core\Formul;

/**
 * Formül dilinde "plan" değeri: adlandırılmış sütunlu satır listesi (plan adımı, liste girdisi, grupla/sırala sonucu).
 * Satır = sütun adı => değer (sütun sırasıyla). JSON biçimi {"sutunlar": […], "satirlar": [{…}]} (JS Plan ile aynı).
 */
final class Plan
{
    /**
     * @param string[] $sutunlar
     * @param array<int, array<string, mixed>> $satirlar
     */
    public function __construct(public readonly array $sutunlar, public readonly array $satirlar)
    {
    }
}
