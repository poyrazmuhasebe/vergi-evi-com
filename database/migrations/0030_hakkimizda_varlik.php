<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Seo;

/*
 * Varlık (entity) tanımı: Hakkımızda sayfası "Site Adı (alanadi.com) … ücretsiz, bağımsız bir çevrimiçi platformdur" tanımıyla
 * yeniden yazıldı (resmî kurum olmadığı, GİB/SGK/e-Devlet ile bağlantısı olmadığı, veri kaynakları, SSS); ana sayfa meta açıklaması
 * "Site Adı (alanadi.com)" ile başlar. Panelden değiştirilmiş değerlere dokunulmaz: her alan yalnız önceki varsayılanla birebir
 * aynıysa güncellenir (0009/0028/0029 deseni).
 *  - pages hakkimizda: database/content/kurumsal-sayfalar.php'nin önceki metni (0009 ile gelen; üretimdeki değer) ya da ilk seed
 *    metninin 0029 sonrası {{site_adi}}'li hâli → yeni metin (aynı dosyadan)
 *  - settings home_description ve seo_meta 'home' açıklaması (ana sayfada ayarın önüne geçer) → Seo::HOME_DESCRIPTION
 *  - seo_meta 'page:hakkimizda' başlık + açıklama (ikisi birlikte önceki varsayılansa) → database/content/seo.php
 */
return [
    'description' => 'Hakkımızda: Site Adı tanımı ve SSS; ana sayfa açıklaması (yalnız eski varsayılan değerler)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));

        $oncekiHakkimizda = [
            '301c7babe3bade0a8a9a7e4cb42405fbde29cde9fd9ab263d5826c7807833a94', // kurumsal-sayfalar.php (0009) metni
            '375a38f64c4be199a8bc8015b299ef8da7df8d4e06337e366d6ce4020bc8a703', // ilk seed metni, 0029 sonrası ({{site_adi}})
        ];
        $kurumsal = require dirname(__DIR__) . '/content/kurumsal-sayfalar.php';
        $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', ['hakkimizda']);
        if ($row && isset($kurumsal['hakkimizda']) && in_array(hash('sha256', $norm($row['content'])), $oncekiHakkimizda, true)) {
            [$title, $html] = $kurumsal['hakkimizda'];
            $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => $now], 'slug = :s', ['s' => 'hakkimizda']);
        }

        $db->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ? AND svalue = ?', [Seo::HOME_DESCRIPTION, $now, 'home_description',
            'KDV, tevkifat, maaş, kıdem tazminatı, gecikme zammı hesaplama ve e-Arşiv fatura kesme. 2026 mevzuatıyla güncel, ücretsiz ve kayıt gerektirmez.']);

        $seo = require dirname(__DIR__) . '/content/seo.php';
        $db->query('UPDATE seo_meta SET description = ?, updated_at = ? WHERE route_key = ? AND description = ?', [$seo['home'][1], $now, 'home',
            'KDV, tevkifat, maaş, kıdem tazminatı, gecikme zammı ve gelir vergisi hesaplama araçları ile e-Arşiv fatura yardımcısı; {Yıl} mevzuatıyla güncel, kayıtsız.']);
        $db->query('UPDATE seo_meta SET title = ?, description = ?, updated_at = ? WHERE route_key = ? AND title = ? AND description = ?', [
            $seo['page:hakkimizda'][0], $seo['page:hakkimizda'][1], $now, 'page:hakkimizda',
            'Hakkımızda: Araçları Kim Hazırlıyor, Nasıl Güncelleniyor?',
            'Mali müşavirler, ön muhasebe çalışanları ve işletmeler için hazırlanan hesaplama araçlarının amacı, hazırlayanı, kullanılan kaynaklar ve güncelleme yöntemi.',
        ]);
        Cache::clear();
    },
];
