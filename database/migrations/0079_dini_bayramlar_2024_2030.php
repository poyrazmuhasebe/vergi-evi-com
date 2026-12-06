<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Takvim;

/*
 * Dinî bayramlar tek kaynakta (2026-12-05, OG v2 D3 T0; docs/arastirma/otomatik-guncelleme/takvim-analizi.md H1/H2).
 * `isgunu_dini_bayramlar` ayarı artık tüm araçların (takvim, gecikme zammı, pişmanlık, fatura iptal, iş günü, yıllık izin,
 * e-tebligat, mazeret izni) tek okuma noktasıdır (Takvim::bayramlar()). Mevcut kurulumlarda ayar yalnız 2026–2027'yi
 * içeriyordu; 2024–2025 (kodda vardı) ve 2028–2030 (Diyanet Dinî Günler, icerik=185/186/187) eklenir.
 * Birleştirme kuralı: ayarda zaten bulunan yıl/bayram değeri KORUNUR (panelden düzeltilmiş olabilir), yalnız eksikler
 * Takvim::BAYRAMLAR'dan tamamlanır. Ayar JSON'u bozuksa ya da satır yoksa dokunulmaz (kod yedeği zaten devrede; satırı
 * Kod ile eşitle meta.php'den ekler). Aynı kural dönemli kayıtlara (param_values) da uygulanır. İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Dinî bayramlar: isgunu_dini_bayramlar ayarına 2024–2025 ve 2028–2030 (Diyanet) eklenir',
    'up' => static function (Database $db): void {
        $birlestir = static function (string $json): ?string {
            $mevcut = json_decode($json, true);
            if (!is_array($mevcut)) {
                return null; // bozuk/boş: elle girilmiş olabilir, dokunma
            }
            $yeni = $mevcut;
            foreach (Takvim::BAYRAMLAR as $yil => $b) {
                $k = (string) $yil;
                $satir = isset($yeni[$k]) && is_array($yeni[$k]) ? $yeni[$k] : [];
                foreach ($b as $tur => $tarih) {
                    if (!isset($satir[$tur]) || !is_string($satir[$tur]) || $satir[$tur] === '') {
                        $satir[$tur] = $tarih;
                    }
                }
                $yeni[$k] = $satir;
            }
            uksort($yeni, static fn ($a, $b): int => strcmp((string) $a, (string) $b));
            $out = json_encode($yeni, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return $out !== false && $out !== $json ? $out : null;
        };

        $v = $db->value('SELECT svalue FROM settings WHERE skey = ?', [Takvim::BAYRAM_AYARI]);
        if (is_string($v) && ($yeni = $birlestir($v)) !== null) {
            $db->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ?', [$yeni, Database::now(), Takvim::BAYRAM_AYARI]);
        }
        try {
            foreach ($db->fetchAll('SELECT valid_from, svalue FROM param_values WHERE skey = ?', [Takvim::BAYRAM_AYARI]) as $r) {
                if (($yeni = $birlestir((string) $r['svalue'])) !== null) {
                    $db->query('UPDATE param_values SET svalue = ? WHERE skey = ? AND valid_from = ?', [$yeni, Takvim::BAYRAM_AYARI, $r['valid_from']]);
                }
            }
        } catch (\Throwable) {
            // dönem tablosu yok ya da farklı yapı
        }
        Settings::flush();
        Cache::clear();
    },
];
