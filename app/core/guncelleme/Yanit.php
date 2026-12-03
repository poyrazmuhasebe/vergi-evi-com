<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/** Istemci yanıtı. */
final class Yanit
{
    /** @param array<string, string> $basliklar küçük harfli başlık adı => değer */
    public function __construct(
        public readonly int $durum,
        public readonly string $govde,
        public readonly array $basliklar = [],
        public readonly string $url = '',
    ) {
    }

    public function baslik(string $ad): string
    {
        return $this->basliklar[strtolower($ad)] ?? '';
    }
}
