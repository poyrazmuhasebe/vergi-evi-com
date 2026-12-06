<?php
declare(strict_types=1);

use App\Core\Database;

/*
 * OG v2 dalga 2 (D3/D4, 2026-12-05): GİB vergi takvimi karşılaştırma kaynağı (App\Core\Guncelleme\Kaynaklar\GibVergiTakvimi).
 *  - guncelleme_kaynak 'gib_takvim': satır yoksa aktif=1, otomatik_uygula=0 (kullanıcı kararı 6: süre uzatımı panelde öneri, tek tıkla
 *    onay; kaynak otomatikUygunMu() false olduğu için 1 yapılsa da otomatik uygulanmaz). Satır varsa (yönetici ayarlamışsa) DOKUNULMAZ.
 *  - 'gib_takvim_teyit' (GibTakvimTeyit): aktif=1, otomatik_uygula=1 — tarihi GİB'le birebir tutan kayıtlardan yalnız "teyit edilmeli"
 *    ibaresini kaldırır (karar 2026-12-05; tarih değiştiren her şey gib_takvim'de onaya düşer). Satır varsa dokunulmaz.
 * guncelleme_kaynak tablosu yoksa (0059 uygulanmamış) hiçbir şey yapılmaz. İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'GİB vergi takvimi kaynakları: gib_takvim (öneri/not, otomatik kapalı) ve gib_takvim_teyit (teyit ibaresi, otomatik)',
    'up' => static function (Database $db): void {
        try {
            $db->value('SELECT COUNT(*) FROM guncelleme_kaynak');
        } catch (\Throwable) {
            return;
        }
        foreach (['gib_takvim' => 0, 'gib_takvim_teyit' => 1] as $kod => $otomatik) {
            if (!$db->value('SELECT 1 FROM guncelleme_kaynak WHERE kod = ?', [$kod])) {
                $db->insert('guncelleme_kaynak', ['kod' => $kod, 'aktif' => 1, 'otomatik_uygula' => $otomatik, 'son_durum' => '', 'son_mesaj' => '',
                    'updated_at' => Database::now()]);
            }
        }
    },
];
