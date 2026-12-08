<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Yeni kurulumla (database.sql) güncellenen kurulumun ayrışmaması için kaynak dosyalarda yapılmış üç değişikliğin veritabanına taşınması.
 * Her alan yalnız bir önceki varsayılanı taşıyorsa değişir; panelden değiştirilmiş değere dokunulmaz, audit_log'a not düşülür. İdempotent.
 *  1) tools.sort_order: mega menü kategori başına ilk 6 aracı (öne çıkan, sonra sıra) gösterir. Menüye girmesi istenmeyen 18 aracın sırası
 *     999 olur; yoksa bu araçlar düşük sıra numaralarıyla yüksek hacimli araçların önüne geçer (0096'daki menü seçimini tamamlar).
 *  2) Vergi tecil aracının metninde "…eklemeyi unutmayın" cümlesi yerine bilgi veren cümle (app/tools/vergitecil/meta.php); yalnız eski
 *     cümle birebir duruyorsa yerinde değişir, panelden eklenen başka metin korunur.
 *  3) İki Resmî Gazete atfı doğru sayıya bağlanır: Seri No: 41 KDV tebliği 21.04.2022 tarihli 31816 sayılı gazetededir (metinde 01.04.2022
 *     yazıyordu, bağlantı başka bir günün gazetesine gidiyordu); 71 Seri No.lu Damga Vergisi tebliği 31.12.2025 tarihli gazetenin asıl sayısında
 *     değil 5. mükerrerindedir. Atıf düz metin olarak da (bağlantısız) bağlantılı hâliyle de tanınır.
 */
return [
    'description' => 'Mega menü dışındaki 18 aracın sırası, vergi tecil metni, iki Resmî Gazete atfının doğru sayıya bağlanması',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];

        // 1) [slug, önceki sıra]; yeni sıra 999
        $menuDisi = [
            ['kar-dagitimi-hesaplama', 70], ['binek-oto-gider-kisitlamasi-hesaplama', 125], ['yeniden-degerleme-hesaplama', 20],
            ['pismanlik-zammi-hesaplama', 12], ['faiz-hesaplama', 25], ['reeskont-hesaplama', 25], ['kur-farki-hesaplama', 30],
            ['iskonto-hesaplama', 40], ['yuzde-hesaplama', 45], ['vade-farki-hesaplama', 25], ['smmm-ucret-tarifesi-hesaplama', 60],
            ['engellilik-indirimi-hesaplama', 130], ['ucret-geliri-beyan-kontrolu', 135], ['bes-devlet-katkisi-hesaplama', 165],
            ['adat-hesaplama', 50], ['stok-maliyeti-hesaplama', 60], ['pesin-gider-dagitimi-hesaplama', 65], ['net-bugunku-deger-hesaplama', 75],
        ];
        foreach ($menuDisi as [$slug, $eski]) {
            $row = $db->fetch('SELECT id, sort_order FROM tools WHERE slug = ?', [$slug]);
            if (!$row || (int) $row['sort_order'] === 999) {
                continue;
            }
            if ((int) $row['sort_order'] === $eski) {
                $db->update('tools', ['sort_order' => 999, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $notlar[] = "{$slug} sort_order panelden değiştirilmiş ({$row['sort_order']}); mega menü dışında kalması için önerilen değer 999";
            }
        }

        // 2) ve 3) içerikte yerinde değişiklik: slug => [[eski parça => yeni parça, …], yeni metnin işareti, not]. Eski parçalar sırayla denenir
        // (önce bağlantılı hâl, sonra bağlantısız düz metin); yalnız içerikte bir kez geçen parça değişir.
        $rg = 'https://www.resmigazete.gov.tr/eskiler/';
        $kdvYeni = '<a href="' . $rg . '2022/04/20220421.htm">RG 21.04.2022/31816</a>';
        $damgaYeni = '<a href="' . $rg . '2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>';
        $tecilYeni = '<li>Tecil edilen borca tecil tarihine kadar hesaplanan gecikme zammı da eklenir; bu tutarı gecikme zammı hesaplama aracıyla bulun.</li>';
        $icerik = [
            'tecil-faizi-hesaplama' => [
                ['<li>Tecil edilen borca, tecil tarihine kadar hesaplanan gecikme zammını eklemeyi unutmayın. Bunun için gecikme zammı hesaplama aracını kullanabilirsiniz.</li>' => $tecilYeni],
                $tecilYeni,
                'gecikme zammı cümlesini app/tools/vergitecil/meta.php\'deki metinle elle eşitleyin',
            ],
            'kdv-tevkifat-hesaplama' => [
                ['<a href="' . $rg . '2022/04/20220401.htm">RG 01.04.2022/31816</a>' => $kdvYeni, 'RG 01.04.2022/31816' => $kdvYeni],
                $kdvYeni,
                'Seri No: 41 Tebliğ atfını "RG 21.04.2022/31816" yapıp ' . $rg . '2022/04/20220421.htm adresine bağlayın',
            ],
            'fazla-mesai-hesaplama' => [
                ['<a href="' . $rg . '2025/12/20251231.htm">Resmî Gazete 31.12.2025</a>' => $damgaYeni, '(Resmî Gazete 31.12.2025)' => '(' . $damgaYeni . ')'],
                $damgaYeni,
                '71 Seri No.lu Damga Vergisi tebliği atfını "Resmî Gazete 31.12.2025, 5. mükerrer" yapıp ' . $rg . '2025/12/20251231M5.htm adresine bağlayın',
            ],
        ];
        foreach ($icerik as $slug => [$parcalar, $isaret, $not]) {
            $row = $db->fetch('SELECT id, content FROM tools WHERE slug = ?', [$slug]);
            if (!$row || str_contains((string) $row['content'], $isaret)) {
                continue;
            }
            $metin = (string) $row['content'];
            $yeniMetin = null;
            foreach ($parcalar as $eski => $yeni) {
                if (substr_count($metin, $eski) === 1) {
                    $yeniMetin = str_replace($eski, $yeni, $metin);
                    break;
                }
            }
            if ($yeniMetin === null) {
                $notlar[] = "{$slug} içeriği panelden değiştirilmiş; {$not}";
                continue;
            }
            $db->update('tools', ['content' => $yeniMetin, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0100: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0100 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
