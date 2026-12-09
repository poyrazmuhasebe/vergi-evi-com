<?php
declare(strict_types=1);

use App\Core\Database;

/*
 * Nöbetçi (app/cli/nobetci.php, App\Core\Nobetci) ayarları, Site Ayarları → "İzleme ve Uyarılar" grubu: e-posta açık/kapalı ve alıcı,
 * aynı uyarının yinelenme aralığı, erişim günlüğü penceresi, 5xx / 429 / başarısız giriş / disk / sertifika / yedek eşikleri ve
 * webroot bütünlük denetimi. Varsayılanlar mevcut trafiğe göre seçildi: 5xx tabanı neredeyse sıfır, 429 tek günlük tepe 224;
 * yedek günde bir alınır (26 saat = bir gece kaçırma payı). 0 değeri ilgili denetimi kapatır (disk ve sertifika hariç).
 * Yalnız eksikse eklenir (panelde değiştirilmiş değere dokunulmaz). İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Nöbetçi izleme ve uyarı ayarları (İzleme ve Uyarılar grubu)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        foreach (require dirname(__DIR__) . '/content/nobetci-ayarlari.php' as [$key, $value, $label, $type, $sort]) {
            if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$key])) {
                $db->insert('settings', ['skey' => $key, 'svalue' => $value, 'sgroup' => 'izleme', 'label' => $label,
                    'stype' => $type, 'sort_order' => $sort, 'default_value' => $value, 'updated_at' => $now]);
            }
        }
    },
];
