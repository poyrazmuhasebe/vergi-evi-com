<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Tax;

/*
 * 2027-01-01 tarihli TASLAK parametre dönemi; içinde kanunla şimdiden belli iki değer (database/content/param-donemleri.php):
 *  - sgk_tesvik_imalat = 2: 5510 sayılı Kanun geçici md. 108 imalattaki 5 puanı 31.12.2026'ya kadar uygular. Bitiş için ayrı bir
 *    parametre yoktu; dönem kaydı olmadan araçlar 2027 tarihli hesapta da 5 puan düşerdi. Uzatma kararı yayımlanırsa yönetici değeri
 *    dönemden siler.
 *  - emlak_sinir_kat = 0: 1319 sayılı Kanun geçici md. 23'teki sınır yalnız 2026 vergi değerleri içindir; 0 sınırı kapatır.
 * Taslak sitede kullanılmaz; yönetici 2027 değerlerini aynı döneme girip birlikte yayına alır.
 *
 * Kural: 2027-01-01 dönemi yoksa taslak olarak açılır. Dönem varsa ve taslaksa yalnız eksik değerler (taslak) eklenir; yayındaysa
 * hiçbir şey eklenmez (yayındaki döneme gözden geçirilmemiş değer girmemek için), audit_log'a not düşülür. Anahtarın o tarihte
 * bir değeri varsa dokunulmaz. İdempotent.
 */
return [
    'description' => '2027-01-01 taslak parametre dönemi: imalat teşviki 2 puan (5510 geç. md. 108), emlak vergisi 2026 artış sınırı 2027\'de yok',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $tarih = '2027-01-01';
        $satirlar = array_values(array_filter((array) require ROOT_PATH . '/database/content/param-donemleri.php',
            static fn (array $p): bool => $p[1] === $tarih));
        if ($satirlar === []) {
            return;
        }
        $durum = $db->value('SELECT status FROM param_values WHERE skey = ? AND valid_from = ?', ['parametre_yili', $tarih]);
        if ($durum === 'yayinda') {
            $eksik = [];
            foreach ($satirlar as $p) {
                if ($p[0] !== 'parametre_yili' && !$db->value('SELECT 1 FROM param_values WHERE skey = ? AND valid_from = ?', [$p[0], $tarih])) {
                    $eksik[] = $p[0] . ' = ' . $p[2] . ' (' . $p[4] . ')';
                }
            }
            if ($eksik) {
                $not = '0110: 2027-01-01 dönemi yayında olduğu için şu değerler eklenmedi; Parametre dönemleri ekranında gözden geçirip girin: ' . implode('; ', $eksik);
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr($not, 0, 500), 'ip' => '', 'created_at' => $now]);
                if (PHP_SAPI === 'cli') {
                    fwrite(STDERR, $not . "\n");
                }
            }
            return;
        }
        foreach ($satirlar as $p) {
            if ($db->value('SELECT 1 FROM param_values WHERE skey = ? AND valid_from = ?', [$p[0], $tarih])) {
                continue;
            }
            $db->insert('param_values', ['skey' => $p[0], 'valid_from' => $tarih, 'svalue' => $p[2], 'status' => 'taslak',
                'note' => mb_substr($p[4], 0, 255), 'updated_at' => $now]);
        }
        Tax::flush();
        Cache::clear();
    },
];
