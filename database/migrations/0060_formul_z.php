<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;

/*
 * Dalga Z: döviz çevirici (yeni) ve ÖTV (formül sistemine taşındı); 0045 ile aynı kural (docs/panel/formul-sistemi.md §7):
 *  (a) koddaki formül tanımı (app/tools/<modul>/formul.json) olup veritabanında kaydı OLMAYAN araçlar: sürüm 1, testler geçerse yayında.
 *  (b) kaydı OLAN araçlarda koddaki tanım değiştiyse (dalga 1 denetim düzeltmeleri: okunur adlar, ölü tablolar): YALNIZ son sürüm
 *      sistemin eklediği ve yayındaki sürümse (yönetici panelde sürüm eklemediyse / kapatmadıysa) yeni sürüm eklenir; testler geçerse yayına alınır.
 *      Yöneticinin dokunduğu formüle ASLA dokunulmaz. Tanım aynıysa hiçbir şey yapılmaz (idempotent).
 * Bozuk tanım ya da kalan test: kayıt taslak kalır / hiç eklenmez; yayındaki sürüm ya da koddaki hesap kullanılmaya devam eder.
 */
return [
    'description' => 'Formüller: döviz çevirici ve ÖTV (dalga Z) — sistem sürümündeki formüllerin güncellenmesi; döviz çevirici SEO kaydı',
    'up' => static function (Database $db): void {
        foreach (glob(APP_PATH . '/tools/*/formul.json') ?: [] as $f) {
            $modul = basename(dirname($f));
            $kayit = Depo::formul($modul);
            if ($kayit !== null) {
                $son = Depo::sonSurum((int) $kayit['id']);
                if ($son === null || (int) $son['admin_id'] !== 0 || (string) $son['degistiren'] !== 'Sistem' || (int) $son['yayinda'] !== 1) {
                    continue;
                }
            }
            $t = Arac::kodTanimi($modul);
            if ($t === null) {
                continue;
            }
            try {
                $d = Tanim::derle($t, Arac::izinliParametreler());
            } catch (Hata) {
                continue;
            }
            if ($kayit !== null && json_decode((string) $son['tanim'], true) == $d['kaynak']) {
                continue;
            }
            $testler = Tanim::testler($d, [Arac::class, 'paramOku']);
            $ad = (string) ($db->value('SELECT name FROM tools WHERE module = ?', [$modul]) ?: '');
            if ($ad === '') { // yeni araç: kayıt henüz eklenmemiş olabilir (esitle migration'lardan sonra ekler) → meta.php adı
                $meta = APP_PATH . '/tools/' . $modul . '/meta.php';
                $m = is_file($meta) ? require $meta : null;
                $ad = is_array($m) && isset($m['name']) ? (string) $m['name'] : $modul;
            }
            $not = $kayit === null
                ? 'İlk sürüm: koddaki hesabın formül karşılığı (migration 0060).'
                : 'Sistem güncellemesi: koddaki tanım değişti (migration 0060, dalga Z).';
            $no = Depo::yeniSurum($modul, $ad, $d['kaynak'], $not, $testler, 'Sistem', 0);
            $gecti = $testler !== [] && array_filter($testler, static fn (array $r): bool => !$r['gecti']) === [];
            if ($gecti) {
                Depo::yayinla((int) Depo::formul($modul)['id'], $no);
            }
        }
        Arac::flush();

        // Yeni araç SEO kaydı (0056 kalıbı): kayıt yoksa ya da başlık ve açıklama boşsa yazılır.
        $seo = require dirname(__DIR__) . '/content/seo.php';
        $now = Database::now();
        foreach (['doviz-cevirici'] as $slug) {
            $key = 'tool:' . $slug;
            if (!isset($seo[$key])) {
                continue;
            }
            [$title, $desc] = $seo[$key];
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $title, 'description' => $desc, 'updated_at' => $now]);
            } elseif (trim((string) $row['title']) === '' && trim((string) $row['description']) === '') {
                $db->update('seo_meta', ['title' => $title, 'description' => $desc, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }
    },
];
