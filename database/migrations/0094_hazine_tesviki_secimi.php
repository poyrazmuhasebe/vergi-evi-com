<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Guncelleme\NotDeposu;
use App\Core\Guncelleme\Notlar;
use App\Core\Tax;

/*
 * Dış denetim F4 (Aşama 3b, docs/denetim/dis-denetim/D1.md): bordro araçlarında (asgari ücret, maaş, netten brüte, işveren maliyeti)
 * Hazine teşviki açık üç seçenek oldu — İmalat (sgk_tesvik_imalat) / İmalat dışı (sgk_tesvik_diger, VARSAYILAN) / Teşviksiz
 * (App\Tools\Maas\Tesvik). Değer DEĞİŞMEZ; yalnız parametre notları (settings.label) güncellenir. İdempotent; SQLite ve MySQL uyumlu.
 *  1) sgk_tesvik_imalat: 5 puan 5510 geçici md. 108'e dayanır ve 31.12.2026'da biter; Cumhurbaşkanı 31.12.2027'ye kadar uzatabilir.
 *     2027 değeri mevzuatta belli değil: değer 5 bırakıldı, nota "uzatma kararına bağlı" yazıldı. 2027-01-01 dönemli kaydı (param_values)
 *     BİLİNÇLİ OLARAK açılmadı (0086 ile aynı gerekçe: tek anahtarla açılan dönem parametre_yili'ni 2027 yapar). Karar RG'de çıkınca
 *     OG RG izleme kuralı ("Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu", app/data/og_izleme_kurallari.php) bildirim üretir;
 *     ayrıca panelde bir kez "uyarı" notu (guncelleme_not) bırakılır.
 *  2) sgk_tesvik_diger: notuna "bordro araçlarında varsayılan" eklenir.
 *  3) sgk_isveren_tesvik_puani: hiçbir araç okumaz (önceden üç aracın 5 puan varsayılanı) — satır silinmez, notu "kullanılmıyor" olur;
 *     Parametre Merkezi beyaz listesinden (app/data/parametre_dayanak.php) çıkarıldı.
 * Etiket yalnız sistemin bilinen eski metniyse değişir (panelden yazılmış etikete dokunulmaz).
 */
return [
    'description' => 'Hazine teşviki açık üç seçenek (F4): teşvik parametre notları, 2027 uzatma kararı hatırlatması',
    'up' => static function (Database $db): void {
        $etiketler = [
            'sgk_tesvik_imalat' => [
                'Hazine teşviki — imalat sektörü (puan; 5510 md. 81/1-ı, imalatta 5 puan 31.12.2026 tarihine kadar, uzatılırsa yeni dönemde girin)',
                'Hazine teşviki — imalat sektörü (puan; 5510 md. 81/1-ı ve geçici md. 108: 5 puan 31.12.2026\'ya kadar; 2027 Cumhurbaşkanı uzatma kararına bağlı — uzatılmazsa 2027 döneminde imalat dışı puanını girin)',
            ],
            'sgk_tesvik_diger' => [
                'Hazine teşviki — imalat dışı sektörler (puan; 7566 s.K., 2026)',
                'Hazine teşviki — imalat dışı sektörler (puan; 5510 md. 81/1-ı, 7566 s.K. md. 23; 2026: 2) — bordro araçlarında varsayılan seçim',
            ],
            'sgk_isveren_tesvik_puani' => [
                'Hazine teşvik indirimi — bordro araçlarında varsayılan puan (2026: imalat 5, imalat dışı 2; araçta değiştirilebilir)',
                'KULLANILMIYOR (Aralık 2026): bordro araçları Hazine teşvikini açık üç seçenekle sgk_tesvik_imalat / sgk_tesvik_diger\'den okur',
            ],
        ];
        foreach ($etiketler as $anahtar => [$eski, $yeni]) {
            $db->query('UPDATE settings SET label = ? WHERE skey = ? AND label = ?', [$yeni, $anahtar, $eski]);
        }
        Tax::flush();

        // Panel hatırlatması (OG notu; bir kez): 2027 için geçici md. 108 uzatma kararı
        if (NotDeposu::tabloHazir($db)) {
            $baslik = 'Hatırlatma: imalat Hazine teşviki 5 puanı (5510 geçici md. 108) 31.12.2026\'da bitiyor — 2027 uzatma kararını izleyin';
            if (!$db->value('SELECT 1 FROM guncelleme_not WHERE baslik = ?', [$baslik])) {
                Notlar::ekle(Notlar::UYARI, 'hatirlatma', $baslik, [
                    'param' => 'sgk_tesvik_imalat',
                    'mesaj' => 'Cumhurbaşkanı Kararıyla 31.12.2027\'ye kadar uzatılırsa değişiklik gerekmez. Uzatılmazsa 2027 Parametre döneminde '
                        . 'sgk_tesvik_imalat değerini sgk_tesvik_diger ile aynı (2) girin; araçlardaki "İmalat (… puan)" etiketi ve hesap otomatik güncellenir.',
                    'araclar' => ['asgari-ucret-hesaplama', 'maas-hesaplama', 'netten-brute-maas-hesaplama', 'isveren-maliyeti-hesaplama',
                        'sgk-primi-hesaplama', 'sgk-tesvik-hesaplama', 'huzur-hakki-hesaplama'],
                    'dayanak' => '5510 geçici md. 108 (7538 s.K. md. 17; 7566 s.K. md. 27)',
                ]);
            }
        }
        Cache::clear();
    },
];
