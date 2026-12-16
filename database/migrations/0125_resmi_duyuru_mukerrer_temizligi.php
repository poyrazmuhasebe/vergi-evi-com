<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Duyurular;

/*
 * Resmî duyurularda bağlantı özeti artık bağlantının karşılaştırma biçiminden (Duyurular::urlAnahtar: http/https, www, sondaki "/",
 * izleme parametreleri, adres parçası, Türkçe harfin farklı yüzde-kodlanışı) hesaplanır: var olan kayıtların url_ozet'i yeniden
 * yazılır, aynı özete düşen ya da başlığı ve tarihi eşleşen (Duyurular::baslikAnahtar, ±3 gün) kayıtlardan yalnız en resmî kaynağın
 * en eski kaydı kalır (Duyurular::mukerrerleriTemizle). Tablo yoksa (kurulum sırası) bir şey yapmaz. İdempotent.
 */
return [
    'description' => 'Resmî duyurular: bağlantı özetinin normalleştirilmesi ve mükerrer kayıtların temizliği',
    'up' => static function (Database $db): void {
        try {
            $db->value('SELECT 1 FROM resmi_duyurular LIMIT 1');
        } catch (\Throwable) {
            return;
        }
        Duyurular::mukerrerleriTemizle($db);
        Duyurular::onbellekTemizle();
    },
];
