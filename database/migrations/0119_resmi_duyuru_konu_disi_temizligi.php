<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Duyurular;

/*
 * Kaynak süzgeçleri (Duyurular::KAYNAKLAR dislama/haric_alanlar) eklenmeden önce kaydedilmiş konu dışı duyurular (personel sınavı,
 * atama, ihale, tören haberleri) silinir. Aynı temizlik her başarılı çekimde de çalışır; bu adım yalnız gece çekimini beklemeden
 * listeyi düzeltir. Tablo yoksa (kurulum sırası) bir şey yapmaz.
 */
return [
    'description' => 'Resmî duyurular: kaynak süzgecine uymayan eski kayıtların temizliği',
    'up' => static function (Database $db): void {
        try {
            $db->value('SELECT 1 FROM resmi_duyurular LIMIT 1');
        } catch (\Throwable) {
            return;
        }
        $silinen = 0;
        foreach (array_keys(Duyurular::KAYNAKLAR) as $kod) {
            $silinen += Duyurular::suzgeceUymayanlariSil($db, $kod);
        }
        if ($silinen > 0) {
            Duyurular::onbellekTemizle();
        }
    },
];
