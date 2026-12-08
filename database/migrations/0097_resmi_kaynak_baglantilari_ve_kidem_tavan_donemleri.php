<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\ResmiKaynaklar;

/*
 * Resmî kaynak bağlantıları ve kıdem tavanı dönem tablosu. İdempotent.
 *  1) Yüksek aramalı 22 aracın "Yasal dayanak" bölümünde kanun adları mevzuat.gov.tr'deki güncel metne, Resmî Gazete tarihleri o günün
 *     sayısına bağlanır (App\Core\ResmiKaynaklar::bagla; yalnız doğrulanmış adresler, her kaynak bölümde bir kez). Dönüşüm yalnız o
 *     bölümün düz metnine bağlantı ekler, metni değiştirmez; panelden düzenlenmiş içeriğe de güvenle uygulanır. Kaynak dosyalar
 *     (app/tools/<modul>/meta.php) aynı dönüşümle güncellendi.
 *  2) /oranlar/kidem-tazminati-tavani: "Çıkış tarihine göre tavan" bölümü ve {{tablo:kidem-tavan-donem}} yer tutucusu (2024'ten bugüne
 *     dönem dönem tavan; App\Core\TutarTablolari), "Tavan neden vardır" başlığından önce eklenir (başlık yoksa eklenmez, not düşülür);
 *     "Kaynaklar" bölümü 1'deki gibi bağlanır (database/content/oranlar.php).
 */
return [
    'description' => 'Yasal dayanak bölümlerinde resmî kaynak bağlantıları; kıdem tavanı sayfasına dönem tablosu',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $slugs = [
            'kidem-tazminati-hesaplama', 'ihbar-tazminati-hesaplama', 'isten-cikis-hesaplama', 'maas-hesaplama', 'netten-brute-maas-hesaplama',
            'asgari-ucret-hesaplama', 'yillik-izin-hesaplama', 'fazla-mesai-hesaplama', 'issizlik-maasi-hesaplama', 'kdv-hesaplama',
            'kdv-tevkifat-hesaplama', 'gelir-vergisi-hesaplama', 'tapu-harci-hesaplama', 'harc-hesaplama', 'otv-hesaplama', 'mtv-hesaplama',
            'stopaj-hesaplama', 'kira-artis-orani-hesaplama', 'emeklilik-hesaplama', 'bag-kur-primi-hesaplama', 'emekli-maasi-hesaplama',
            'sgk-isten-cikis-kodlari',
        ];
        foreach ($slugs as $slug) {
            $row = $db->fetch('SELECT id, content FROM tools WHERE slug = ?', [$slug]);
            if (!$row) {
                continue;
            }
            $eski = (string) $row['content'];
            $yeni = ResmiKaynaklar::bagla($eski);
            if ($yeni !== $eski) {
                $db->update('tools', ['content' => $yeni, 'updated_at' => $now, 'content_updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        $row = $db->fetch('SELECT content FROM pages WHERE slug = ? AND section = ?', ['kidem-tazminati-tavani', 'oranlar']);
        if ($row) {
            $eski = (string) $row['content'];
            $yeni = $eski;
            if (!str_contains($yeni, '{{tablo:kidem-tavan-donem}}')) {
                $blok = "<h2>Çıkış tarihine göre tavan: 2024'ten bugüne</h2>\n"
                    . "<p>Eski bir fesih için hesap yapıyorsanız sözleşmenin sona erdiği günü içeren satırdaki tavanı kullanın.</p>\n"
                    . "{{tablo:kidem-tavan-donem}}\n";
                $hedef = '<h2>Tavan neden vardır, nasıl belirlenir?</h2>';
                if (substr_count($yeni, $hedef) === 1) {
                    $yeni = str_replace($hedef, $blok . $hedef, $yeni);
                } else {
                    $notlar[] = '/oranlar/kidem-tazminati-tavani içeriği panelden değiştirilmiş; {{tablo:kidem-tavan-donem}} yer tutucusunu uygun yere elle ekleyin (database/content/oranlar.php)';
                }
            }
            $yeni = ResmiKaynaklar::bagla($yeni, ['Kaynaklar']);
            if ($yeni !== $eski) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'slug = :s AND section = :sec', ['s' => 'kidem-tazminati-tavani', 'sec' => 'oranlar']);
            }
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0097: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0097 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
