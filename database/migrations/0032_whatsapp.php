<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Sabit WhatsApp iletişim düğmesi (App\Core\WhatsApp, partials/whatsapp; yalnız layouts/main).
 *  - settings (İletişim grubu): whatsapp_aktif, whatsapp_numara, whatsapp_metin, whatsapp_mesaj — yalnız eksikse eklenir (0013 deseni).
 *  - Gizlilik Politikası'na "WhatsApp ile iletişim" bölümü (database/content/yasal-metinler.php). Panelden düzenlenmiş sayfaya
 *    dokunulmaz: yalnız içerik bir önceki varsayılan metinle birebir aynıysa güncellenir (0028 deseni).
 * İdempotent.
 */
return [
    'description' => 'WhatsApp düğmesi ayarları ve Gizlilik Politikası WhatsApp bölümü (yalnız eksik/önceki varsayılan)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $settings = [
            ['whatsapp_aktif', '1', 'iletisim', 'Sayfaların sağ altında sabit WhatsApp iletişim düğmesini göster (gömme sayfaları ve yönetim panelinde görünmez)', 'bool', 10],
            ['whatsapp_numara', '', 'iletisim', 'WhatsApp numarası — ülke koduyla, yalnız rakam (ör. 905xxxxxxxxx; boşluk, + ve tire kaydederken temizlenir). Geçersizse düğme gösterilmez.', 'text', 11],
            ['whatsapp_metin', 'Mali müşavire WhatsApp ile danışın', 'iletisim', 'WhatsApp düğmesinin yazısı (dar ekranda yalnız simge görünür; yazı ekran okuyucuya okunur)', 'text', 12],
            ['whatsapp_mesaj', '', 'iletisim', 'WhatsApp hazır mesajı (isteğe bağlı; sohbet açılınca yazı alanına gelir)', 'textarea', 13],
        ];
        foreach ($settings as [$k, $v, $g, $label, $type, $order]) {
            if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$k])) {
                $db->insert('settings', ['skey' => $k, 'svalue' => $v, 'sgroup' => $g, 'label' => $label, 'stype' => $type, 'sort_order' => $order, 'updated_at' => $now]);
            }
        }

        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $onceki = '7f8f24d0860a94b627d089bf0728d4787b4cc3eb532992342103e477cbc15585';
        $yeni = require dirname(__DIR__) . '/content/yasal-metinler.php';
        $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', ['gizlilik-politikasi']);
        if ($row && isset($yeni['gizlilik-politikasi']) && hash('sha256', $norm($row['content'])) === $onceki) {
            [$title, $html] = $yeni['gizlilik-politikasi'];
            $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => $now], 'slug = :s', ['s' => 'gizlilik-politikasi']);
        }
        Cache::clear();
    },
];
