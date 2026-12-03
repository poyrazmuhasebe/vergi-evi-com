<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;
use App\Core\Migrator;

/*
 * Hesaplama formülleri (docs/panel/formul-sistemi.md):
 *  - formuller: araç başına bir kayıt (arac_slug = araç MODÜL adı, ör. "kirastopaji"; URL slug'ı değişse de sabit kalır),
 *    yayindaki_surum (NULL → araç koddaki hesabı kullanır).
 *  - formul_surumleri: her kayıt yeni sürüm (tanım JSON, değiştiren yönetici, not, test sonucu, yayında mı). Silinmez.
 *  - Pilot araçlar: app/tools/<modul>/formul.json bulunan araçlar için sürüm 1 eklenir; derlenip TÜM test vakaları
 *    geçerse yayına alınır (geçmezse taslak kalır ve araç koddaki hesapla çalışmaya devam eder).
 * İdempotent (tablo/kayıt varsa dokunmaz); SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Hesaplama formülleri: formuller, formul_surumleri; pilot araçların formülleri (kdv, kirastopaji, gelirvergisi)',
    'up' => static function (Database $db): void {
        $auto = $db->driver() === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $int = $db->driver() === 'sqlite' ? 'INTEGER' : 'INT UNSIGNED';
        $text = $db->driver() === 'sqlite' ? 'TEXT' : 'MEDIUMTEXT';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS formuller (id {$auto},
            arac_slug VARCHAR(60) NOT NULL, ad VARCHAR(150) NOT NULL DEFAULT '', yayindaki_surum {$int} NULL,
            olusturma DATETIME NOT NULL, guncelleme DATETIME NOT NULL)" . Migrator::tableOptions($db));
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS formul_surumleri (id {$auto},
            formul_id {$int} NOT NULL, surum_no {$int} NOT NULL, tanim {$text} NOT NULL,
            degistiren VARCHAR(100) NOT NULL DEFAULT '', admin_id {$int} NOT NULL DEFAULT 0, notu VARCHAR(255) NOT NULL DEFAULT '',
            testler_gecti SMALLINT NOT NULL DEFAULT 0, test_ozeti VARCHAR(100) NOT NULL DEFAULT '', test_sonucu {$text} NULL,
            yayinda SMALLINT NOT NULL DEFAULT 0, olusturma DATETIME NOT NULL)" . Migrator::tableOptions($db));
        foreach (['CREATE UNIQUE INDEX uq_formuller_arac ON formuller (arac_slug)',
            'CREATE UNIQUE INDEX uq_formul_surum ON formul_surumleri (formul_id, surum_no)',
            'CREATE INDEX idx_formul_yayinda ON formul_surumleri (formul_id, yayinda)'] as $sql) {
            try {
                $db->pdo()->exec($sql);
            } catch (\Throwable) {
                // indeks zaten var
            }
        }

        // Pilot formüller (kod tarafındaki ilk tanımlar)
        foreach (glob(APP_PATH . '/tools/*/formul.json') ?: [] as $f) {
            $modul = basename(dirname($f));
            if (Depo::formul($modul) !== null) {
                continue;
            }
            $t = Arac::kodTanimi($modul);
            if ($t === null) {
                continue;
            }
            try {
                $d = Tanim::derle($t, Arac::izinliParametreler());
            } catch (Hata) {
                continue; // bozuk tanım yüklenmez; araç koddaki hesabı kullanır
            }
            $testler = Tanim::testler($d, [Arac::class, 'paramOku']);
            $ad = (string) ($db->value('SELECT name FROM tools WHERE module = ?', [$modul]) ?: $modul);
            $no = Depo::yeniSurum($modul, $ad, $d['kaynak'], 'İlk sürüm: koddaki hesabın formül karşılığı (migration 0038).', $testler, 'Sistem', 0);
            $gecti = array_filter($testler, static fn (array $r): bool => !$r['gecti']) === [];
            if ($gecti) {
                Depo::yayinla((int) Depo::formul($modul)['id'], $no);
            }
        }
        Arac::flush();
    },
];
