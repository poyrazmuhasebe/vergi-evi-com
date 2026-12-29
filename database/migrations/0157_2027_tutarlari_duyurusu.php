<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Duyuru;
use App\Core\Media;

/*
 * 2027 tutarlarının sayfalara eklendiğini bildiren duyuru şeridi ve arka plan görseli. İdempotent; SQLite ve MySQL uyumlu.
 *  - Asgari ücret duyurusu kapanır: sitede aynı anda tek şerit görünür. Kayıt silinmez, panelden yeniden açılabilir.
 *  - Yeni duyuru kapatılamaz: kapat düğmesi basılmaz, daha önce duyuru kapatmış tarayıcıda da görünür.
 *  - Yeni duyuru aynı başlık ve başlangıçla kayıt yoksa eklenir; bitiş saatinde kendiliğinden kalkar. Göç yeniden çalışırsa
 *    panelden kapatılmış ya da düzenlenmiş duyuruya dokunulmaz.
 */
return [
    'description' => '2027 tutarları duyurusu; asgari ücret duyurusunun kapanması',
    'up' => static function (Database $db): void {
        $now = Database::now();
        if (!$db->value('SELECT 1 FROM media WHERE mkey = ?', ['duyuru-2027-guncelleme'])) {
            $db->insert('media', [
                'mkey' => 'duyuru-2027-guncelleme', 'title' => 'Duyuru: 2027 güncellemesi', 'mgroup' => 'illustrasyon',
                'default_path' => 'assets/img/duyuru/2027-guncelleme.webp', 'alt_text' => '',
                'width' => 2172, 'height' => 258, 'usage_note' => '2027 tutarları duyurusunun panoramik arka planı.',
                'sort_order' => 74, 'updated_at' => $now,
            ]);
            Media::flush();
        }
        $yeni = ['baslik' => '2027 tutarları sayfalarımıza eklendi', 'baslangic' => '2026-12-24 00:00:00'];
        if (!$db->value('SELECT 1 FROM duyurular WHERE baslik = ? AND baslangic = ?', [$yeni['baslik'], $yeni['baslangic']])) {
            $db->update('duyurular', ['is_active' => 0, 'updated_at' => $now], 'baslik = :b AND baslangic = :s',
                ['b' => '2027 asgari ücreti net 36.521,10 TL oldu', 's' => '2026-12-22 00:00:00']);
            $db->insert('duyurular', $yeni + ['ust_baslik' => 'Site güncellemesi',
                'metin' => 'Asgari ücret ve SGK tavanı belli oldu. Vergi dilimleri, MTV ve harçlar bekleniyor.',
                'link_url' => '/oranlar/zam-ve-oran-tablosu', 'link_metni' => 'Neler belli oldu?', 'tema' => 'genel', 'kapsam' => 'tum',
                'bitis' => '2026-12-31 00:00:00', 'kapatilabilir' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }
        Duyuru::flush();
    },
];
