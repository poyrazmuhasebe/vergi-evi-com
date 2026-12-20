<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Kurum rehberi: 0135'in "eski bina" işaretlediği satırlardan GİB İstanbul rehberinde
 * BAŞKA bir kuruma resmî olarak ait görünenler silinir: sayfada başka dairenin numarası bu dairenin hattı gibi görünmesin. Ölçüt birebir numara eşleşmesi: dahilisi olmayan satırda
 * telefon, olanda telefon+dahili (santral bloğu benzerliği yetmez). Bayrampaşa'nın eski Vatan binası hatlarını GİB bugün Beyoğlu VD'nin servis
 * numaraları olarak veriyor; Beyoğlu ve Kadıköy'ün eski faksları GİB'de iki daimi takdir komisyonunun faksı. Diğer eski bina satırlarına dokunulmaz.
 * Kaynak dosya (kurum-numaralari/vergi-daireleri-istanbul.php) aynı sonucu taşır. İdempotent; SQLite ve MySQL uyumlu.
 *  - Satır yalnız beklenen hâldeyse silinir: aynı kurum, birim, telefon, dahili ve açıklaması KurumRehberi::ESKI_BINA_NOTU. Açıklaması panelden
 *    değiştirilmişse dokunulmaz, not düşer (audit_log 'veritabani_guncelle_not', "0136:" önekiyle, bir kez). Satır yoksa (silinmiş) geçilir.
 *  - Değişen kurumun updated_at'i ilerler.
 */
$veri = static fn (): array => [
    // [kurum, birim, telefon, dahili, GİB'deki sahibi]
    ['Bayrampaşa Vergi Dairesi', 'Müdür', '0212 453 84 92', '', 'Beyoğlu VD Sekreterlik; Sarıyer VD Faks'],
    ['Bayrampaşa Vergi Dairesi', 'Vergilendirme 2 Servisi', '0212 453 85 08', '', 'Beyoğlu VD Vergilendirme-3'],
    ['Bayrampaşa Vergi Dairesi', 'Vergilendirme 3 Servisi', '0212 453 85 07', '', 'Beyoğlu VD Vergilendirme-2'],
    ['Bayrampaşa Vergi Dairesi', 'Vergilendirme 5 Servisi', '0212 453 85 10', '', 'Beyoğlu VD Vergilendirme-4 ve -5'],
    ['Bayrampaşa Vergi Dairesi', 'KDV İade 1 Servisi', '0212 453 85 13', '', 'Beyoğlu VD KDV-1 Servisi'],
    ['Bayrampaşa Vergi Dairesi', 'KDV İade 2 Servisi', '0212 453 85 14', '', 'Beyoğlu VD KDV-2 Servisi'],
    ['Bayrampaşa Vergi Dairesi', 'Sicil Servisi', '0212 453 85 22', '', 'Beyoğlu VD Sicil Yoklama'],
    ['Bayrampaşa Vergi Dairesi', 'İcra Servisi', '0212 453 85 19', '', 'Beyoğlu VD İcra Servisi, Satış Servisi'],
    ['Bayrampaşa Vergi Dairesi', 'İcra Servisi', '0212 453 85 23', '', 'Beyoğlu VD Takip Servisi'],
    ['Bayrampaşa Vergi Dairesi', 'Muhasebe Kayıt Servisi', '0212 453 85 00', '', 'Beyoğlu VD Muhasebe Kayıt'],
    ['Bayrampaşa Vergi Dairesi', 'Tarama Kontrol Servisi', '0212 453 85 17', '', 'Beyoğlu VD İhtilaflı İşler'],
    ['Bayrampaşa Vergi Dairesi', 'Evrak Kayıt Servisi', '0212 453 85 04', '', 'Beyoğlu VD Evrak Kayıt'],
    ['Bayrampaşa Vergi Dairesi', 'İhtilaflı İşler Servisi', '0212 453 85 16', '', 'Beyoğlu VD Tarama Kontrol'],
    ['Beyoğlu Vergi Dairesi', 'Faks', '0212 252 92 13', '', "1 No'lu Daimi Takdir Komisyonu Faks"],
    ['Kadıköy Vergi Dairesi', 'Faks', '0216 345 74 57', '', "21 No'lu Daimi Takdir Komisyonu Faks"],
];

return [
    'description' => 'Kurum rehberi: GİB\'de başka kuruma ait eski bina hatları (Bayrampaşa 13, Beyoğlu ve Kadıköy faksı) kaldırıldı',
    'veri' => $veri,
    'up' => static function (Database $db) use ($veri): void {
        $now = Database::now();
        $notlar = [];
        $notMetni = App\Core\KurumRehberi::ESKI_BINA_NOTU;
        $degisen = [];

        foreach ($veri() as [$ad, $birim, $tel, $dah, $sahip]) {
            $kid = (int) $db->value('SELECT id FROM kurumlar WHERE ad = ? AND il = ?', [$ad, 'İstanbul']);
            if ($kid === 0) {
                continue; // kurum yok: silinecek satır da yok
            }
            $rows = $db->fetchAll('SELECT id, aciklama FROM kurum_numaralari WHERE kurum_id = ? AND birim = ? AND telefon = ? AND dahili = ? ORDER BY id', [$kid, $birim, $tel, $dah]);
            foreach ($rows as $r) {
                if (trim((string) $r['aciklama']) !== $notMetni) {
                    $notlar[] = "{$ad} {$birim} " . trim("{$tel} {$dah}") . " satırı panelden değiştirilmiş; GİB'de {$sahip} numarası olduğu hâlde silinmedi, elle kontrol edin";
                    continue;
                }
                $db->query('DELETE FROM kurum_numaralari WHERE id = ?', [(int) $r['id']]);
                $degisen[$kid] = true;
            }
        }

        foreach (array_keys($degisen) as $kid) {
            $db->update('kurumlar', ['updated_at' => $now], 'id = :id', ['id' => $kid]);
        }
        foreach ($notlar as $not) {
            $detay = mb_substr('0136: ' . $not, 0, 500);
            if ($db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                continue;
            }
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, $detay . "\n");
            }
        }
        Cache::clear();
        if (class_exists(\App\Core\Search::class)) {
            \App\Core\Search::flush();
        }
    },
];
