<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Marka değişikliği: site adı "Muhasebe Araçları" → "Site Adı" (alanadi.com).
 * Panelden değiştirilmiş değerlere dokunulmaz: her alan yalnız eski varsayılanla (dev/seed-data.php, 2026-11-22 seed'i) birebir
 * aynıysa güncellenir.
 *  - settings: site_name, org_name, home_title
 *  - media alt metni: logo, logo_koyu, og-default (görsel dosyaları ayrıca güncellenir)
 *  - pages: Hakkımızda'nın ilk seed metni (taze kurulumlarda 0009 uygulanmış sayıldığı için kalmış olabilir) → ad yerine
 *    {{site_adi}} yer tutucusu (App\Core\LegalText site_name ayarıyla doldurur)
 *  - seo_meta 'home' başlığı (database/content/seo.php; ana sayfada home_title ayarının önüne geçer) → markalı başlık
 * Yasal metinler ve kurumsal sayfalar zaten {{site_adi}} kullanır; diğer seo_meta varsayılanlarında site adı geçmez.
 */
return [
    'description' => 'Marka: site adı Site Adı (yalnız eski varsayılan değerler)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $eski = 'Muhasebe Araçları';
        $yeni = 'Site Adı';

        $ayarlar = [
            'site_name' => [$eski, $yeni],
            'org_name' => [$eski, $yeni],
            'home_title' => ['Muhasebe Araçları – Ücretsiz Muhasebe ve Vergi Hesaplama Araçları', 'Site Adı – Ücretsiz Vergi, Muhasebe ve Maaş Hesaplama Araçları'],
        ];
        foreach ($ayarlar as $key => [$onceki, $sonraki]) {
            $db->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ? AND svalue = ?', [$sonraki, $now, $key, $onceki]);
        }

        foreach (['logo', 'logo_koyu', 'og-default'] as $mkey) {
            $db->query('UPDATE media SET alt_text = ?, updated_at = ? WHERE mkey = ? AND alt_text = ?', [$yeni, $now, $mkey, $eski]);
        }

        $db->query('UPDATE seo_meta SET title = ?, updated_at = ? WHERE route_key = ? AND title = ?',
            ['Site Adı: KDV, Maaş, Kıdem ve Vergi Hesaplama Araçları', $now, 'home', 'Muhasebe Hesaplama Araçları: KDV, Maaş, Kıdem ve Vergi']);

        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sonrasi = '<p>Her aracın formülü ilgili kanun ve tebliğe dayanır; kullanılan oran ve tutarlar sayfada açıkça gösterilir ve Resmî Gazete\'de yayımlanan değişikliklerle güncellenir.</p>';
        $oncekiHakkimizda = '<p>Muhasebe Araçları, mali müşavirlerin, ön muhasebe çalışanlarının ve işletme sahiplerinin günlük hesaplarını hızlı ve doğru yapabilmesi için hazırlanmış ücretsiz bir araç setidir.</p>' . $sonrasi;
        $yeniHakkimizda = '<p>{{site_adi}}, mali müşavirlerin, ön muhasebe çalışanlarının ve işletme sahiplerinin günlük hesaplarını hızlı ve doğru yapabilmesi için hazırlanmış ücretsiz bir araç setidir.</p>' . $sonrasi;
        $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', ['hakkimizda']);
        if ($row && $norm($row['content']) === $oncekiHakkimizda) {
            $db->update('pages', ['content' => $yeniHakkimizda, 'updated_at' => $now], 'slug = :s', ['s' => 'hakkimizda']);
        }
        Cache::clear();
    },
];
