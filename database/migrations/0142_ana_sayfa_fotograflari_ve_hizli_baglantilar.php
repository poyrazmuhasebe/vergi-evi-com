<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;

/*
 * Ana sayfa fotoğrafları media tablosuna (yönetim panelinden değiştirilebilir; dosyalar assets/img/anasayfa, üretim betiği
 * dev/anasayfa-gorselleri.php):
 *  - anasayfa-hero / anasayfa-hero_koyu: hero arka planı (açık / koyu tema). Varsayılan geniş boy; telefon için aynı adın
 *    "-dar" kardeşi kullanılır (Media::variantUrl). Panelden yüklenen dosya her boyda tek dosya olarak kullanılır.
 *  - anasayfa-takvim: "Yaklaşan son günler" kartının üst şeridi (3:1).
 *  - kategori-<slug>: ana sayfa kategori kartı küçük fotoğrafı; kaydı olmayan kategori simgesini gösterir.
 *  - arac-kapak-<slug>: "Sık kullanılan araçlar" fotoğraf karosunun zemini; kaydı olmayan araç düz zemin ve simgeyle gösterilir.
 * Başlık altı hızlı bağlantılar (home_cipler): giriş cümlesindeki hesap listesi (tevkifat, stopaj, gecikme zammı, amortisman, harç)
 * ve eski "Sık kullanılanlar" satırı (KDV başta) tek bir simgeli bağlantı satırında birleşir; satır başına araç ya da kategori slug'ı, isteğe
 * bağlı "|kısa etiket|simge" (aynı simgeli araçlar yan yana ayırt edilsin diye). Giriş metni (home_lead) listeyi yinelemesin diye yalnız "üyelik gerekmez" ibaresine iner; değer ancak eski
 * varsayılanla birebir aynıysa değişir, panelden değiştirilmişse dokunulmaz (audit_log'a not).
 * Yalnız eksik kayıt eklenir (panelde değiştirilmiş kayda dokunulmaz). İdempotent; SQLite ve MySQL uyumlu.
 */
$eskiGiris = 'Tevkifat, stopaj, gecikme zammı, amortisman ve harç hesapları da var; üyelik gerekmez.';

/** Ayarlar dev/seed-data.php ile ortak: [anahtar, değer, grup, etiket, tür, sıra]. */
$ayarlar = static fn (): array => [
    ['home_lead', 'Üyelik gerekmez.', 'genel', 'Ana sayfa giriş metni (başlığın ve hızlı bağlantıların altında kısa ibare)', 'textarea', 6],
    ['home_cipler', "kdv-hesaplama|KDV\nkdv-tevkifat-hesaplama|Tevkifat|receipt\nstopaj-hesaplama|Stopaj|wallet\ngecikme-zammi-hesaplama|Gecikme zammı\namortisman-hesaplama|Amortisman\nharc-ve-yargi-giderleri|Harç",
        'genel', 'Ana sayfa başlık altı hızlı bağlantılar: satır başına araç ya da kategori slug\'ı, isteğe bağlı "|kısa etiket|simge" (ör. stopaj-hesaplama|Stopaj|wallet; simge yoksa aracın simgesi); boşsa öne çıkan ilk 4 araç', 'textarea', 6],
];

/** Kayıtlar dev/seed-data.php ile ortak (yeni kurulumun database.sql'i de aynı listeden): [mkey, title, mgroup, default_path, alt, w, h, not, sıra]. */
$kayitlar = static function (): array {
    $d = 'assets/img/anasayfa/';
    $out = [
        ['anasayfa-hero', 'Ana sayfa: üst alan fotoğrafı (açık tema)', 'anasayfa', $d . 'hero-gunduz-genis.webp', '', 1920, 823,
            'Üst alanın tam genişlik arka planı; metin solda durur, sol taraf sade (boş duvar gibi) olmalı. Önerilen 1920×823 (21:9) WEBP, 150 KB altı. Telefonda üst şerit olarak kırpılır.', 10],
        ['anasayfa-hero_koyu', 'Ana sayfa: üst alan fotoğrafı (koyu tema)', 'anasayfa', $d . 'hero-gece-genis.webp', '', 1920, 823,
            'Koyu temada açık tema fotoğrafının yerine. Aynı kadraj, akşam ışığı. Önerilen 1920×823 WEBP, 150 KB altı.', 11],
        ['anasayfa-takvim', 'Ana sayfa: "Yaklaşan son günler" şeridi', 'anasayfa', $d . 'takvim-1120.webp', '', 1120, 373,
            'Kartın üstünde 3:1 şerit; süs görseli (alt metin boş). Önerilen 1120×373 WEBP, 40 KB altı.', 12],
    ];
    $kategoriler = [
        'vergi-hesaplamalari' => ['Vergi Hesaplamaları', 360], 'bordro-sgk-tazminat' => ['Bordro, SGK ve Tazminat', 362],
        'faiz-ve-gecikme' => ['Faiz ve Gecikme', 360], 'harc-ve-yargi-giderleri' => ['Harç ve Yargı Giderleri', 360],
        'donem-sonu-ve-degerleme' => ['Dönem Sonu ve Değerleme', 362], 'ticari-hesaplamalar' => ['Ticari Hesaplamalar', 362],
        'fatura-ve-belge' => ['Fatura ve Belge', 360], 'dogrulama-araclari' => ['Doğrulama Araçları', 362],
    ];
    $i = 20;
    foreach ($kategoriler as $slug => [$ad, $h]) {
        $out[] = ['kategori-' . $slug, 'Kategori kartı: ' . $ad, 'anasayfa', $d . 'kategori-' . $slug . '-480.webp', '', 480, $h,
            'Ana sayfadaki kategori kartının solunda küçük fotoğraf (4:3, kenarlardan kırpılabilir); süs görseli. Önerilen 480×360 WEBP, 25 KB altı.', $i++];
    }
    $araclar = ['kdv-hesaplama' => 'KDV Hesaplama', 'kdv-tevkifat-hesaplama' => 'KDV Tevkifatı', 'gelir-vergisi-hesaplama' => 'Gelir Vergisi',
        'serbest-meslek-makbuzu-hesaplama' => 'Serbest Meslek Makbuzu', 'maas-hesaplama' => 'Maaş Hesaplama', 'kidem-tazminati-hesaplama' => 'Kıdem Tazminatı',
        'sgk-borcu-taksitlendirme-hesaplama' => 'SGK Borcu Taksitlendirme', 'gecikme-zammi-hesaplama' => 'Gecikme Zammı', 'kira-artis-orani-hesaplama' => 'Kira Artış Oranı'];
    $i = 40;
    foreach ($araclar as $slug => $ad) {
        $out[] = ['arac-kapak-' . $slug, 'Araç karosu fotoğrafı: ' . $ad, 'anasayfa', $d . 'arac-' . $slug . '-880.webp', '', 880, 495,
            'Ana sayfa "Sık kullanılan araçlar" karosunun zemini (basık kırpılır, alt kısmı karartılıp araç adı üstüne yazılır); süs görseli. Öne çıkan listede kaydı olmayan araç düz zemin ve simgeyle gösterilir. Önerilen 880×495 WEBP, 45 KB altı.', $i++];
    }
    return $out;
};

return [
    'description' => 'Ana sayfa fotoğrafları (hero açık/koyu, takvim şeridi, kategori ve araç kartları) ve başlık altı hızlı bağlantılar',
    'kayitlar' => $kayitlar,
    'ayarlar' => $ayarlar,
    'up' => static function (Database $db) use ($kayitlar, $ayarlar, $eskiGiris): void {
        $now = Database::now();
        foreach ($ayarlar() as [$key, $value, $group, $label, $type, $sort]) {
            $row = $db->fetch('SELECT svalue FROM settings WHERE skey = ?', [$key]);
            if (!$row) {
                $db->insert('settings', ['skey' => $key, 'svalue' => $value, 'sgroup' => $group, 'label' => $label, 'stype' => $type,
                    'sort_order' => $sort, 'default_value' => $value, 'updated_at' => $now]);
            } elseif ($key === 'home_lead') {
                $mevcut = trim((string) $row['svalue']);
                if ($mevcut === $eskiGiris) {
                    $db->query('UPDATE settings SET svalue = ?, label = ?, updated_at = ? WHERE skey = ?', [$value, $label, $now, $key]);
                } elseif ($mevcut !== $value) {
                    $not = "0142: home_lead panelden değiştirilmiş; dokunulmadı. Hesap listesi artık başlık altı bağlantılarda (home_cipler); giriş metni listeyi yinelemesin (öneri: {$value})";
                    $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr($not, 0, 500), 'ip' => '', 'created_at' => $now]);
                }
                $db->query('UPDATE settings SET default_value = ? WHERE skey = ? AND (default_value = ? OR default_value IS NULL)', [$value, $key, $eskiGiris]);
            }
        }
        foreach ($kayitlar() as [$key, $title, $group, $path, $alt, $w, $h, $note, $sort]) {
            if (!$db->value('SELECT 1 FROM media WHERE mkey = ?', [$key])) {
                $db->insert('media', ['mkey' => $key, 'title' => $title, 'mgroup' => $group, 'default_path' => $path,
                    'alt_text' => $alt, 'width' => $w, 'height' => $h, 'usage_note' => $note, 'sort_order' => $sort, 'updated_at' => $now]);
            }
        }
        Cache::clear();
        Settings::flush();
    },
];
