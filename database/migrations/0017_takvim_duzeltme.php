<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Takvim;

/*
 * Beyanname takvimi metin düzeltmeleri (Faz 4 denetimi) — mevcut kurulumlar için:
 *  - e-Defter kayıtlarının dayanağı: 1 Sıra No.lu Elektronik Defter Genel Tebliği md. 4.3.4, 5 Sıra No.lu Değişiklik Tebliğiyle
 *    değişik (RG 8.11.2024, sayı 32716).
 *  - Haziran 2027 dönemi 2 No.lu KDV kaydının açıklamasına mali tatil teyit notu.
 * Yalnız alan hâlâ eski (0012 ile yüklenen) metinle birebir aynıysa güncellenir; yönetimden düzenlenmiş kayıtlara dokunulmaz.
 * Metinler database/content/beyanname-takvimi-2027.php ile aynı tutulur.
 */
return [
    'description' => 'Beyanname takvimi: e-Defter dayanağı (5 Sıra No.lu Tebliğ, RG 8.11.2024) ve Haziran 2 No.lu KDV mali tatil notu',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $n = 0;

        $eskiDayanak = '1 Sıra No.lu Elektronik Defter Genel Tebliği md. 4.3.4 (';
        $yeniDayanak = '1 Sıra No.lu Elektronik Defter Genel Tebliği md. 4.3.4 (5 Sıra No.lu Tebliğle değişik, RG 8.11.2024; ';
        foreach (['gelir vergisi mükelleflerinde ayın 10\'u', 'diğer mükelleflerde ayın 14\'ü'] as $kim) {
            $n += $db->update('takvim', ['kaynak' => $yeniDayanak . $kim . '); VUK md. 18', 'updated_at' => $now],
                'tur = :tur AND kaynak = :eski', ['tur' => 'edefter', 'eski' => $eskiDayanak . $kim . '); VUK md. 18']);
        }

        // Haziran 2027 2 No.lu KDV: yeni açıklama başlangıç verisinden alınır, eski metin = yeni metin − not
        $not = 'Ödeme süresi mali tatil nedeniyle GİB duyurusuyla teyit edilmelidir.';
        $baslik = '2 No.lu KDV beyannamesi (Haziran 2027)';
        foreach (Takvim::seedRows() as $r) {
            if ($r['baslik'] !== $baslik || !str_ends_with($r['aciklama'], ' ' . $not)) {
                continue;
            }
            $eski = substr($r['aciklama'], 0, -strlen(' ' . $not));
            $n += $db->update('takvim', ['aciklama' => $r['aciklama'], 'updated_at' => $now],
                'baslik = :baslik AND aciklama = :eski', ['baslik' => $baslik, 'eski' => $eski]);
        }

        if ($n > 0) {
            Takvim::flush();
        }
        Cache::clear();
    },
];
