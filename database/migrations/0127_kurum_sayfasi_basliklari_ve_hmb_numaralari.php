<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Kurum rehberi: en çok aranan kurum sayfalarının başlık ve açıklamaları, defterdarlık açıklaması ve Hazine ve Maliye Bakanlığı'nın
 * birimi belirsiz numaraları. İdempotent.
 *  1) seo_meta: database/content/seo.php'deki kurum sayfası anahtarları (İstanbul Defterdarlığı, GİB, HMB, İTO, İstanbul Ticaret
 *     Sicili, Topkapı Sağlık SGM, Fatih SGM, Rıhtım VD, Tuna VD) ile rehber dizini (page:kurum-numaralari). Kayıt yoksa eklenir; varsa
 *     yalnız boş alan ya da önceki varsayılanı (sha256 özeti) taşıyan alan değişir, panelden yazılmış metne dokunulmaz.
 *     Bakırköy ve Büyükçekmece VD sayfalarının başlık ve açıklaması da kayda geçer: açıklama üreteci değiştiği için bu iki sayfa
 *     ancak böyle önceki metni korur (karşılaştırma sayfaları).
 *  2) İstanbul Defterdarlığı açıklaması: iç not gibi okunan adres rehberi notu yerine ziyaretçiye dönük cümle (alan yalnız eski
 *     aktarılan metni taşıyorsa).
 *  3) Hazine ve Maliye Bakanlığı: kullanıcı derlemesinden gelen, birimi belirtilmemiş ve doğrulanmamış beş numara silinir (yalnız
 *     aktarılan hâliyle duruyorsa; panelde düzenlenmişse dokunulmaz, not düşülür).
 * Kurumların updated_at'i ilerletilmez: sayfada "Bilgiler … sayfasından {tarih} tarihinde alınmıştır" bu tarihi kullanır, burada
 * kaynaktan yeni veri alınmadı (yalnız açıklama metni değişti ve doğrulanmamış numaralar çıktı).
 * Kaynak dosyalar (seo.php, kurum-numaralari/genel.php ve derleme.php) aynı değerlerle güncellendi. Elle karar gereken her durum
 * audit_log'a "veritabani_guncelle_not" olarak yazılır.
 */
return [
    'description' => 'Kurum sayfası başlık/açıklamaları, defterdarlık açıklaması, HMB birimi belirsiz numaralarının kaldırılması',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $sha = static fn (?string $s): string => hash('sha256', rtrim(str_replace("\r\n", "\n", (string) $s)));
        $seo = require dirname(__DIR__) . '/content/seo.php';

        // route_key => [önceki başlık özeti, önceki açıklama özeti]; null: önceki varsayılan kaydı yoktu (yalnız boş alan değişir)
        $anahtarlar = [
            'page:kurum-numaralari' => ['3a895a1edbb93f7cacc71ef872c69d064c9bbcf32d6602936bd7c125a263c2c2', '89d2dc033fdd7a1ebfa619351c3f0e03df1dfc12a9a61e8a01c28fe54c68c00c'],
            'kurum:istanbul-defterdarligi' => [null, null],
            'kurum:gelir-idaresi-baskanligi' => [null, null],
            'kurum:hazine-ve-maliye-bakanligi' => [null, null],
            'kurum:istanbul-ticaret-odasi' => [null, null],
            'kurum:istanbul-ticaret-sicili-mudurlugu' => [null, null],
            'kurum:topkapi-saglik-sosyal-guvenlik-merkezi' => [null, null],
            'kurum:fatih-sosyal-guvenlik-merkezi' => [null, null],
            'kurum:rihtim-veraset-ve-harclar-vergi-dairesi' => [null, null],
            'kurum:tuna-vergi-dairesi' => [null, null],
            'kurum:bakirkoy-vergi-dairesi' => [null, null],
            'kurum:buyukcekmece-vergi-dairesi' => [null, null],
        ];
        foreach ($anahtarlar as $key => [$eskiBaslik, $eskiAciklama]) {
            if (!isset($seo[$key])) {
                continue;
            }
            [$baslik, $aciklama] = $seo[$key];
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $baslik, 'description' => $aciklama, 'updated_at' => $now]);
                continue;
            }
            $set = [];
            foreach ([['title', $baslik, $eskiBaslik, 'başlık'], ['description', $aciklama, $eskiAciklama, 'açıklama']] as [$alan, $yeni, $eskiOzet, $etiket]) {
                $mevcut = (string) ($row[$alan] ?? '');
                if ($mevcut === $yeni) {
                    continue;
                }
                if ($mevcut === '' || ($eskiOzet !== null && $sha($mevcut) === $eskiOzet)) {
                    $set[$alan] = $yeni;
                } elseif ($yeni !== '') {
                    $notlar[] = "SEO {$key} {$etiket} panelden değiştirilmiş; önerilen metin: \"{$yeni}\"";
                }
            }
            if ($set) {
                $db->update('seo_meta', $set + ['updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        $kurum = static fn (string $ad, string $tur): ?array => $db->fetch('SELECT id, aciklama FROM kurumlar WHERE ad = ? AND tur = ?', [$ad, $tur]) ?: null;

        $def = $kurum('İstanbul Defterdarlığı', 'vergi_dairesi');
        $defYeni = "Hazine ve Maliye Bakanlığının İstanbul'daki taşra birimi. Vergi beyanı, borç ve sicil işleri için bağlı olduğunuz vergi dairesini arayın.";
        if ($def && (string) $def['aciklama'] !== $defYeni) {
            if ($sha((string) $def['aciklama']) === 'af9d2ca2d83b4625fcc7ea5f202b8b593cbdd90611a6a6ff75922847b15d8e55') {
                $db->update('kurumlar', ['aciklama' => $defYeni], 'id = :id', ['id' => $def['id']]);
            } else {
                $notlar[] = "İstanbul Defterdarlığı açıklaması panelden değiştirilmiş; önerilen metin: \"{$defYeni}\"";
            }
        }

        $hmb = $kurum('Hazine ve Maliye Bakanlığı', 'bakanlik');
        if ($hmb) {
            // Birimi belirsiz, açıklamasız, ziyaretçi derlemesinden gelen numaralar resmî kaynakla doğrulanamadığı için kalkar;
            // derlemeden gelip panelde birimi yazılmış olanlara dokunulmaz, yalnız not düşülür.
            foreach ($db->fetchAll("SELECT id, birim, telefon, dahili, aciklama FROM kurum_numaralari WHERE kurum_id = ? AND kaynak_turu = 'derleme'", [$hmb['id']]) as $n) {
                if ((string) $n['birim'] === 'Birim belirtilmemiş' && (string) $n['dahili'] === '' && (string) $n['aciklama'] === '') {
                    $db->query('DELETE FROM kurum_numaralari WHERE id = ?', [$n['id']]);
                } else {
                    $notlar[] = "Hazine ve Maliye Bakanlığı {$n['telefon']} numarası panelde düzenlenmiş (birim \"{$n['birim']}\"); birimi doğrulanmadıysa elle kaldırın";
                }
            }
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0127: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0127 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
