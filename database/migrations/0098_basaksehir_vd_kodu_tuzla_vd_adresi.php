<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Kurum rehberinde iki vergi dairesi kaydının düzeltilmesi. İdempotent.
 *  - Başakşehir Vergi Dairesi: kaynak PDF'in başlığında kod olmadığından aktarımda boş kalan kod 034299 olur (GİB Defterdarlık ve
 *    Vergi Daireleri Listesi). Kod boşken kod aramasında bu daire çıkmıyordu.
 *  - Tuzla Vergi Dairesi: PDF'teki "No:48/A", aynı binadaki diğer dört dairenin adresiyle çelişen bir yazım hatası; GİB İstanbul
 *    Defterdarlığı adres listesindeki "No:47/A B Blok" yazılır.
 * Alan yalnız aktarılan eski değeri taşıyorsa değişir; panelden başka bir değer girilmişse dokunulmaz, audit_log'a not düşülür.
 * Kaynak dosya database/content/kurum-numaralari/vergi-daireleri-istanbul.php aynı değerlerle güncellendi.
 *  - Vergi dairesi kodları aracının metni tasfiye notlu daireler arasında Kocamustafapaşa'yı da anar (tablo verisinde notu var);
 *    metin yalnız eski cümleyi taşıyorsa değişir (app/tools/vergidairesi/meta.php ile aynı).
 */
return [
    'description' => 'Kurum rehberi: Başakşehir VD kodu 034299, Tuzla VD adresi No:47/A B Blok; tasfiye notlu daireler metni',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $duzeltmeler = [
            ['Başakşehir Vergi Dairesi', 'kod', '', '034299'],
            ['Tuzla Vergi Dairesi', 'adres', 'Hürriyet Mah.Yakacık D-100 Kuzey Yanyol Cd.No:48/A Kartal/İstanbul',
                'Hürriyet Mah.Yakacık D-100 Kuzey Yanyol Cd.No:47/A B Blok Kartal/İstanbul'],
        ];
        foreach ($duzeltmeler as [$ad, $alan, $eski, $yeni]) {
            // Alan adı yukarıdaki sabit listeden gelir; sorguya kullanıcı girdisi karışmaz
            $row = $db->fetch("SELECT id, {$alan} AS deger FROM kurumlar WHERE ad = ? AND tur = ? AND il = ?", [$ad, 'vergi_dairesi', 'İstanbul']);
            if (!$row) {
                $notlar[] = "{$ad} kaydı bulunamadı; {$alan} alanını Yönetim → Kurum Numaraları'ndan \"{$yeni}\" yapın";
                continue;
            }
            $mevcut = trim((string) $row['deger']);
            if ($mevcut === $yeni) {
                continue;
            }
            if ($mevcut !== $eski) {
                $notlar[] = "{$ad} {$alan} alanı panelden değiştirilmiş (\"{$mevcut}\"); doğru değer \"{$yeni}\", elle kontrol edin";
                continue;
            }
            $db->update('kurumlar', [$alan => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
        }

        $eskiCumle = 'Adalar Vergi Dairesi GİB listesinde müdürlük olarak yer alırken İstanbul Vergi Dairesi Başkanlığının servis telefonları listesinde "tasfiye hâlinde" gösterilmektedir; tabloda bu satırda not vardır.';
        $yeniCumle = 'Adalar ve Kocamustafapaşa vergi daireleri GİB listesinde müdürlük olarak yer alır, ama İstanbul\'daki resmî listelerde tasfiye sürecinde görünür; tabloda bu iki satırda not vardır.';
        $arac = $db->fetch("SELECT id, content FROM tools WHERE module = ?", ['vergidairesi']);
        if ($arac) {
            $icerik = (string) $arac['content'];
            if (str_contains($icerik, $eskiCumle)) {
                $db->update('tools', ['content' => str_replace($eskiCumle, $yeniCumle, $icerik), 'updated_at' => $now], 'id = :id', ['id' => $arac['id']]);
            } elseif (!str_contains($icerik, $yeniCumle)) {
                $notlar[] = 'Vergi dairesi kodları içeriği panelden değiştirilmiş; tasfiye notlu daireler cümlesine Kocamustafapaşa\'yı elle ekleyin';
            }
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0098: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0098 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
