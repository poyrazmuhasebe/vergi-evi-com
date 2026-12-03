<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Yİ-ÜFE oran sayfası (/oranlar/yi-ufe-endeksi): sabit "son veri" cümleleri yer tutuculara çevrilir; değerler tablodaki
 * son satırdan otomatik üretilir (App\Core\RateWidgets: {{yiufe:son-ay}}, {{yiufe:son-deger}}, {{yiufe:sonraki-ay}},
 * {{yiufe:sonraki-tarih}}). Yalnız 0019'un yazdığı cümleler aynen duruyorsa değiştirilir; panelden düzenlenmiş metne dokunulmaz.
 */
return [
    'description' => 'Yİ-ÜFE oran sayfası: son veri cümlesi tablodan otomatik',
    'up' => static function (Database $db): void {
        $row = $db->fetch('SELECT id, content FROM pages WHERE slug = ?', ['yi-ufe-endeksi']);
        if (!$row) {
            return;
        }
        $map = [
            "Yurt içi üretici fiyat endeksi (Yİ-ÜFE, 2003=100) Ekim 2026'da 5.998,51 oldu."
                => 'Yurt içi üretici fiyat endeksi (Yİ-ÜFE, 2003=100) tablodaki son veriye göre {{yiufe:son-ay}} itibarıyla {{yiufe:son-deger}} düzeyindedir.',
            "Kasım 2026 verisinin 03.12.2026'da açıklanması beklenir."
                => '{{yiufe:sonraki-ay}} verisinin açıklanması beklenen tarih: {{yiufe:sonraki-tarih}}.',
        ];
        $content = str_replace(array_keys($map), array_values($map), (string) $row['content']);
        if ($content !== (string) $row['content']) {
            $db->update('pages', ['content' => $content, 'updated_at' => Database::now()], 'id = :id', ['id' => $row['id']]);
            Cache::clear();
        }
    },
];
