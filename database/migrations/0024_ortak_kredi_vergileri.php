<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Ortak kredi vergisi parametreleri (KKDF/BSMV) ve geçerli KDV oranları listesi.
 * - kkdf_tuketici, bsmv_tuketici, kkdf_konut, bsmv_konut, kkdf_ticari, bsmv_ticari, kdv_oranlari kayıtları eklenir (varsa dokunulmaz).
 * - Değer kaybı olmasın diye ortak anahtarın değeri eski anahtardan alınır: kredi_* (kredi aracı) → erkenkapama_* sırasıyla,
 *   panelde varsayılandan farklı bir değer girilmiş olan önce. Eski anahtarların dönemli değerleri (param_values) ortak anahtarda
 *   kayıt yoksa aynen kopyalanır.
 * - Eski satırlar silinmez; panelde görünmesin diye gizli gruba alınır (Tax::ALIASES eski anahtarla okumayı ortak anahtara yönlendirir).
 */
return [
    'description' => 'Ortak KKDF/BSMV parametreleri (kredi türüne göre) ve KDV oranları listesi; eski kredi_* / erkenkapama_* değerleri taşınır',
    'up' => static function (Database $db): void {
        $now = Database::now();
        // ortak anahtar => [varsayılan, etiket, eski anahtarlar (öncelik sırasıyla)]
        $map = [
            'kdv_oranlari' => ['1,10,20', 'Geçerli KDV oranları (%, virgülle ayrılmış; araçlardaki oran seçimleri)', [], 18],
            'kkdf_tuketici' => ['15', 'KKDF — tüketici kredisi (ihtiyaç, taşıt; %, faiz üzerinden)', ['kredi_kkdf_tuketici', 'erkenkapama_kkdf'], 19],
            'bsmv_tuketici' => ['15', 'BSMV — tüketici kredisi (%, faiz üzerinden; 7345 s. CK)', ['kredi_bsmv_tuketici', 'erkenkapama_bsmv'], 19],
            'kkdf_konut' => ['0', 'KKDF — konut kredisi (%; konut finansmanında alınmaz)', [], 19],
            'bsmv_konut' => ['0', 'BSMV — konut kredisi (%; başka konutu olmayan tüketicide istisna, 6802 md. 29/1-i)', [], 19],
            'kkdf_ticari' => ['0', 'KKDF — ticari TL kredi (%)', ['kredi_kkdf_ticari'], 19],
            'bsmv_ticari' => ['5', 'BSMV — ticari kredi (%)', ['kredi_bsmv_ticari'], 19],
        ];
        foreach ($map as $key => [$default, $label, $legacy, $sort]) {
            if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$key])) {
                $value = $default;
                $first = null;
                foreach ($legacy as $old) {
                    $v = $db->value('SELECT svalue FROM settings WHERE skey = ?', [$old]);
                    if ($v === null || $v === false || trim((string) $v) === '') {
                        continue;
                    }
                    $first ??= (string) $v;
                    if ((string) $v !== $default) { // panelde değiştirilmiş değer öncelikli
                        $first = (string) $v;
                        break;
                    }
                }
                $value = $first ?? $value;
                $db->insert('settings', ['skey' => $key, 'svalue' => $value, 'sgroup' => 'parametreler', 'label' => $label, 'stype' => 'text',
                    'sort_order' => $sort, 'updated_at' => $now]);
            }
            // Dönemli değerler: ortak anahtarda kayıt yoksa ilk kaydı olan eski anahtarınkiler kopyalanır.
            if ($legacy !== [] && !$db->value('SELECT 1 FROM param_values WHERE skey = ?', [$key])) {
                foreach ($legacy as $old) {
                    $rows = $db->fetchAll('SELECT valid_from, svalue, status, note, updated_at FROM param_values WHERE skey = ? ORDER BY valid_from', [$old]);
                    if ($rows === []) {
                        continue;
                    }
                    foreach ($rows as $r) {
                        $db->insert('param_values', ['skey' => $key, 'valid_from' => $r['valid_from'], 'svalue' => $r['svalue'], 'status' => $r['status'],
                            'note' => mb_substr(trim('Eski ' . $old . ' anahtarından taşındı. ' . (string) $r['note']), 0, 255), 'updated_at' => $r['updated_at'] ?? $now]);
                    }
                    break;
                }
            }
            foreach ($legacy as $old) {
                $db->update('settings', ['sgroup' => 'gizli', 'label' => '', 'updated_at' => $now], 'skey = :k', ['k' => $old]);
            }
        }
        Cache::clear();
    },
];
