<?php
declare(strict_types=1);

use App\Core\Database;

/*
 * TÜFE/Yİ-ÜFE endeksleri anahtarsız TÜİK kaynağına taşınır.
 *  - guncelleme_kaynak 'tuik_endeks' (App\Core\Guncelleme\Kaynaklar\TuikEndeks): satır yoksa aktif=1, otomatik_uygula=1 —
 *    TÜİK XLS endeksi TCMB aylık/yıllık %'siyle tutarsa otomatik, tutmazsa kaynak zaten guvenli=false (onaya) üretir.
 *    Satır varsa (yönetici ayarlamışsa) DOKUNULMAZ.
 *  - 'tcmb_evds_endeks' PASİF (aktif=0; kaynak ve evds_api_anahtari ayarı silinmez, geri dönüş seçeneği). otomatik_uygula değişmez.
 * guncelleme_kaynak tablosu yoksa (0059 uygulanmamış) hiçbir şey yapılmaz. İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'TÜİK anahtarsız endeks kaynağı (tuik_endeks) aktif + otomatik; EVDS endeks kaynağı pasif',
    'up' => static function (Database $db): void {
        try {
            $db->value('SELECT COUNT(*) FROM guncelleme_kaynak');
        } catch (\Throwable) {
            return;
        }
        $bos = ['son_durum' => '', 'son_mesaj' => '', 'updated_at' => Database::now()];
        if (!$db->value('SELECT 1 FROM guncelleme_kaynak WHERE kod = ?', ['tuik_endeks'])) {
            $db->insert('guncelleme_kaynak', ['kod' => 'tuik_endeks', 'aktif' => 1, 'otomatik_uygula' => 1] + $bos);
        }
        if ($db->value('SELECT 1 FROM guncelleme_kaynak WHERE kod = ?', ['tcmb_evds_endeks'])) {
            $db->query('UPDATE guncelleme_kaynak SET aktif = 0, updated_at = ? WHERE kod = ?', [Database::now(), 'tcmb_evds_endeks']);
        } else {
            $db->insert('guncelleme_kaynak', ['kod' => 'tcmb_evds_endeks', 'aktif' => 0, 'otomatik_uygula' => 0] + $bos);
        }
    },
];
