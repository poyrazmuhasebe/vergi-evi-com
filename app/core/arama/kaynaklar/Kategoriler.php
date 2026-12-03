<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Tools;

/** Aktif araç kategorileri (/kategori/{slug}). */
final class Kategoriler implements Kaynak
{
    public function kod(): string
    {
        return 'kategori';
    }

    public function grup(): string
    {
        return 'sayfalar';
    }

    public function imza(): string
    {
        $h = hash_init('md5');
        foreach (Tools::categories(false) as $c) {
            hash_update($h, implode('|', [$c['id'], $c['is_active'], $c['updated_at'] ?? '', $c['name'], $c['slug'], $c['short_desc'] ?? '']) . "\n");
        }
        return hash_final($h);
    }

    public function belgeler(): iterable
    {
        foreach (Tools::categories(true) as $c) {
            yield [
                'id' => 'kategori:' . $c['id'],
                'ref' => (int) $c['id'],
                'baslik' => (string) $c['name'],
                'url' => '/kategori/' . $c['slug'],
                'alanlar' => [(string) $c['name'], (string) $c['name'] . ' kategorisi', str_replace('-', ' ', (string) $c['slug']), '',
                    (string) ($c['short_desc'] ?? '')],
                'ozet' => (string) ($c['short_desc'] ?? ''),
                'ust' => 'Araç kategorisi',
            ];
        }
    }
}
