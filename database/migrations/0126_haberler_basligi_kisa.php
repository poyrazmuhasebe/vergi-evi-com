<?php
declare(strict_types=1);

use App\Core\Database;

/*
 * Haberler sayfasının başlığı "Resmî Duyurular: {kurumlar}" → "Duyurular: {kurumlar}": Dijital Vergi Dairesi kaynağı eklenince kısa
 * kurum listesi ("GİB, SGK, HMB, Ticaret, KGK, TCMB, TÜİK, TBMM") ile başlık 60 karakteri aşıyordu (62). "Resmî" vurgusu açıklamada ve
 * H1'de kalır. Yalnız eski varsayılan başlık değişir; panelden yazılmış başlığa dokunulmaz. Kayıt yoksa bir şey yapmaz.
 */
return [
    'description' => 'Haberler sayfası başlığı: kurum listesi 60 karaktere sığsın diye "Duyurular: {kurumlar}"',
    'up' => static function (Database $db): void {
        try {
            $row = $db->fetch('SELECT id, title FROM seo_meta WHERE route_key = ?', ['haberler']);
        } catch (\Throwable) {
            return;
        }
        if ($row && (string) $row['title'] === 'Resmî Duyurular: {kurumlar}') {
            $db->update('seo_meta', ['title' => 'Duyurular: {kurumlar}', 'updated_at' => Database::now()], 'id = :id', ['id' => $row['id']]);
        }
    },
];
