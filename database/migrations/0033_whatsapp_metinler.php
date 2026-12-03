<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * WhatsApp kanalı metinleri (HUKUKİ TASLAK; database/content/yasal-metinler.php):
 *  - İletişim: "WhatsApp ile mali müşavire danışma" bölümü (kişiye özel sorular WhatsApp üzerinden yanıtlayan mali müşavire; yazışma
 *    hesaplama araçlarından ve e-posta iletişiminden ayrı; mesaj içerikleri siteye iletilmez/sitede saklanmaz).
 *  - KVKK Aydınlatma Metni: "WhatsApp ile yazışma" paragrafı (mesajlar WhatsApp/Meta altyapısında ve yanıtlayan mali müşavirce işlenir).
 *  - settings whatsapp_yanitlayan (İletişim grubu, boş; yalnız eksikse): doluysa metinlerdeki {{whatsapp_yanitlayan}} adı, boşsa "bir mali
 *    müşavir" (App\Core\LegalText). Yanıtlayan mali müşavirdir; işleten için unvan yazılmaz.
 * Panelden düzenlenmiş sayfaya dokunulmaz: yalnız içerik bir önceki varsayılanla birebir aynıysa güncellenir (0028 deseni). İdempotent.
 */
return [
    'description' => 'WhatsApp: İletişim ve KVKK metinleri (yalnız önceki varsayılan), whatsapp_yanitlayan ayarı',
    'up' => static function (Database $db): void {
        $now = Database::now();
        if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', ['whatsapp_yanitlayan'])) {
            $db->insert('settings', ['skey' => 'whatsapp_yanitlayan', 'svalue' => '', 'sgroup' => 'iletisim',
                'label' => 'WhatsApp mesajlarını yanıtlayan mali müşavir / ofis adı (isteğe bağlı; İletişim ve KVKK sayfalarında ve düğmenin ekran okuyucu etiketinde kullanılır, boşsa "bir mali müşavir" yazılır — işletenin adı yazılmaz)',
                'stype' => 'text', 'sort_order' => 14, 'updated_at' => $now]);
        }
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $onceki = [
            'iletisim' => 'cc973532d371fec8ef560c4572449f8df899f4020722a12c1a3d49b65b9ff5e1',
            'kvkk-aydinlatma-metni' => '4cbdad72e72cac090cadd73c78b823b94dbe25fa4c939a899842d2c1842bfbcf',
        ];
        $yeni = require dirname(__DIR__) . '/content/yasal-metinler.php';
        foreach ($onceki as $slug => $hash) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
            if ($row && isset($yeni[$slug]) && hash('sha256', $norm($row['content'])) === $hash) {
                [$title, $html] = $yeni[$slug];
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }
        Cache::clear();
    },
];
