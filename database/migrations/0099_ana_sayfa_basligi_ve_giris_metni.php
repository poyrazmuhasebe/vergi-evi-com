<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;

/*
 * Ana sayfa H1'i ve altındaki giriş metni: "…, tek yerde" kalıbı yerine aranan hesapları adıyla sayan başlık; giriş metni başlıktaki
 * hesapları yinelemez, kalanlarını sayar ve kaldırılan üst satırdaki "üyelik gerekmez" bilgisini taşır.
 * Değer yalnız eski varsayılanla birebir aynıysa (ya da boşsa) değişir; panelden değiştirilmiş değere dokunulmaz, audit_log'a not düşülür.
 * Varsayılan (default_value, paneldeki "varsayılana dön") yalnız eski varsayılansa güncellenir. İdempotent.
 */
return [
    'description' => 'Ana sayfa başlığı (H1) ve giriş metni: aranan hesapları adıyla sayan başlık',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $ayarlar = [
            'home_h1' => [
                'Muhasebe ve vergi hesaplamaları, tek yerde',
                'KDV, kıdem tazminatı ve maaş hesaplama, formülü ve dayanağıyla',
            ],
            'home_lead' => [
                'KDV, tevkifat, maaş, kıdem tazminatı ve gecikme zammı gibi günlük hesapları güncel oranlarla yapın. e-Arşiv faturanızı da buradan kesin.',
                'Tevkifat, stopaj, gecikme zammı, amortisman ve harç hesapları da var; üyelik gerekmez.',
            ],
        ];
        foreach ($ayarlar as $anahtar => [$eski, $yeni]) {
            $row = $db->fetch('SELECT svalue, default_value FROM settings WHERE skey = ?', [$anahtar]);
            if (!$row) {
                continue; // ayar satırı yoksa şablondaki varsayılan zaten yeni metin
            }
            $mevcut = trim((string) $row['svalue']);
            if ($mevcut === $eski || $mevcut === '') {
                $db->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ?', [$yeni, $now, $anahtar]);
            } elseif ($mevcut !== $yeni) {
                $not = "0099: {$anahtar} panelden değiştirilmiş; dokunulmadı (öneri: {$yeni})";
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr($not, 0, 500), 'ip' => '', 'created_at' => $now]);
                if (PHP_SAPI === 'cli') {
                    fwrite(STDERR, $not . "\n");
                }
            }
            $db->query('UPDATE settings SET default_value = ? WHERE skey = ? AND (default_value = ? OR default_value IS NULL)', [$yeni, $anahtar, $eski]);
        }
        Cache::clear();
        Settings::flush(); // aynı süreçte (kurulum, test önyüklemesi) daha önce okunmuş ayarlar eski başlığı göstermesin
    },
];
