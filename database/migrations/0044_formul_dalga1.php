<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;

/*
 * Formül sistemi dalga 1 (docs/panel/formul-sistemi.md §7): koddaki formül tanımı (app/tools/<modul>/formul.json) bulunup
 * veritabanında henüz formül kaydı OLMAYAN araçlar için sürüm 1 eklenir; derlenir ve TÜM test vakaları geçerse yayına alınır.
 * Panelde zaten kaydı olan araçlara (pilotlar ya da yöneticinin içe aktardıkları) DOKUNULMAZ — idempotent; tekrar çalışması zararsızdır.
 * Bozuk tanım ya da kalan test: kayıt taslak kalır / hiç eklenmez, araç koddaki (yedek) hesabı kullanmaya devam eder.
 * Sonraki dalgalar aynı kalıpla yeni bir migration ekler (bu dosya değiştirilmez).
 */
return [
    'description' => 'Formül sistemi dalga 1: koddaki yeni formül tanımlarının içe aktarılması ve testler geçerse yayına alınması',
    'up' => static function (Database $db): void {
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
                continue;
            }
            $testler = Tanim::testler($d, [Arac::class, 'paramOku']);
            $ad = (string) ($db->value('SELECT name FROM tools WHERE module = ?', [$modul]) ?: $modul);
            $no = Depo::yeniSurum($modul, $ad, $d['kaynak'], 'İlk sürüm: koddaki hesabın formül karşılığı (migration 0044, dalga 1).', $testler, 'Sistem', 0);
            $gecti = $testler !== [] && array_filter($testler, static fn (array $r): bool => !$r['gecti']) === [];
            if ($gecti) {
                Depo::yayinla((int) Depo::formul($modul)['id'], $no);
            }
        }
        Arac::flush();
    },
];
