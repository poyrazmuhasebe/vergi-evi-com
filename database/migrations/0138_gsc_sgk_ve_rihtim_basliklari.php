<?php
declare(strict_types=1);

use App\Core\Database;

/*
 * Search Console sorgularına göre kurum sayfası başlıkları: SGK merkezleri "<ilçe> sgk" diye aranıyor, başlıklarda
 * "SGM"/"Sosyal Güvenlik Merkezi" vardı; Rıhtım Veraset ve Harçlar sayfası "VD" kısaltması yerine tam adla aranıyor.
 * Diğer SGK merkezlerinin başlığı KurumController::sayfaBasligi kuralından gelir (kayıt gerekmez).
 * seo_meta'da başlık yalnız önceki varsayılanı (sha256) ya da boşsa değişir; panelden yazılmışsa dokunulmaz, bir kez not düşülür.
 */
return [
    'description' => 'GSC: SGK merkezi ve Rıhtım VD sayfa başlıkları',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $sha = static fn (?string $s): string => hash('sha256', rtrim(str_replace("\r\n", "\n", (string) $s)));
        $seo = require dirname(__DIR__) . '/content/seo.php';
        $eski = [
            'kurum:sureyyapasa-saglik-sosyal-guvenlik-merkezi' => 'cabdbbb6c4530d0b19ca377de80e73f3d0a716236677cd2a8c8f2aef4b53af1d',
            'kurum:topkapi-saglik-sosyal-guvenlik-merkezi' => '00d10d9a9f4e61d5cb7e37313a7b01ecf62502f03f66e90510c29d69ca711c1a',
            'kurum:fatih-sosyal-guvenlik-merkezi' => 'fced31ed5f51af36e277b3b7e3ecc6d72b055b36d1077b62ffa0620a8674d735',
            'kurum:rihtim-veraset-ve-harclar-vergi-dairesi' => 'af906e924a86a6466287bbfed76588fafd57f253d1c091886ca3f9f48b5b1b2e',
        ];
        foreach ($eski as $key => $eskiOzet) {
            if (!isset($seo[$key])) {
                continue;
            }
            $yeni = (string) $seo[$key][0];
            $row = $db->fetch('SELECT id, title FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $yeni, 'description' => (string) $seo[$key][1], 'updated_at' => $now]);
                continue;
            }
            $mevcut = (string) ($row['title'] ?? '');
            if ($mevcut === $yeni) {
                continue;
            }
            if ($mevcut === '' || $sha($mevcut) === $eskiOzet) {
                $db->update('seo_meta', ['title' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
                continue;
            }
            $detay = "0138: SEO {$key} başlığı panelden değiştirilmiş; önerilen: \"{$yeni}\"";
            if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            }
        }
    },
];
