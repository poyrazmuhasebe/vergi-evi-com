<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * İçerik genişletme: ince kalan /oranlar ve /rehber sayfalarına hesap örnekleri, sık yapılan hatalar ve iç bağlantılar
 * eklendi (database/content/oranlar.php, rehberler.php). 0006 bu sayfaları yalnız yoksa eklediği için mevcut kurulumlar
 * yeni metni almaz; burada sayfa, bir önceki varsayılan metnin özetiyle eşleşiyorsa güncellenir.
 * Panelden düzenlenmiş sayfaya dokunulmaz.
 */
return [
    'description' => 'Oran ve rehber sayfalarının genişletilmiş metinleri (panelden düzenlenmemişse)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        // slug => bir önceki varsayılan metnin sha256 özeti (kabul edilen eski sürümler)
        $oncekiler = [
            'asgari-ucret-2027' => ['02b71f454bdb752c8570366b81a83a50b53809bab248047dc4a85e4716d517b3'],
            'gelir-vergisi-dilimleri-2027' => ['aeafe1e37b50cca51a4407aaf8b294ab6aa7983884b81f250014893e91db7bb5'],
            'sgk-taban-tavan-2027' => ['7d7e32a8aa0562e4814eb6934f7585f39b096698f192612100ec9563c86c4a76'],
            'kidem-tazminati-tavani-2027' => ['8fd41dea662f0edc4c2c3d110d1b742a905bc3c27c08e7208e10f9978fa4d2ab'],
            'yeniden-degerleme-orani-2027' => ['2f10241c834c8d462b16df1f6a00c937be2e872c8373dcd498583499496fc9ed'],
            'gecikme-zammi-ve-tecil-faizi-orani' => ['07c839a0d34d2ed61cb71db4cae8e9c64a8e8fea661449989548966a05577523'],
            'e-fatura-e-arsiv-zorunlulugu' => ['ad9ae692cbb1cb4ee75269e6f99f5d528de0d63d15eacb5a9bfb1682226340a6'],
            'e-arsiv-portal-basvurusu' => ['0e53bc932105a303ee4475030fdb100ee896919b97e77ffc6f5454e249315d3c'],
        ];
        $yeni = (require dirname(__DIR__) . '/content/oranlar.php') + (require dirname(__DIR__) . '/content/rehberler.php');
        foreach ($oncekiler as $slug => $hashes) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
            if ($row && isset($yeni[$slug]) && in_array(hash('sha256', $norm($row['content'])), $hashes, true)) {
                [$title, $html] = $yeni[$slug];
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }
        Cache::clear();
    },
];
