<?php
declare(strict_types=1);

use App\Core\Database;

/*
 * Arama denetimi (docs/denetim/site-arama-denetimi.md, bağımsız ıska): "maaşımdan ne kadar vergi kesilir" maaş aracını bulsun.
 * maas-hesaplama anahtar kelimelerine vergi kesintisi ifadeleri EKLENİR (mevcut, panelden düzenlenmiş kelimeler korunur). İdempotent.
 */
return [
    'description' => 'Maaş hesaplama anahtar kelimelerine vergi kesintisi ifadeleri',
    'up' => static function (Database $db): void {
        $ek = 'maaştan kesilen vergi, vergi kesintisi, maaş vergi kesintisi';
        $kw = $db->value("SELECT keywords FROM tools WHERE slug = 'maas-hesaplama'");
        if ($kw === null || $kw === false || str_contains((string) $kw, 'vergi kesintisi')) {
            return;
        }
        $yeni = trim((string) $kw) === '' ? $ek : rtrim((string) $kw, ", \t") . ', ' . $ek;
        $db->update('tools', ['keywords' => $yeni, 'updated_at' => Database::now()], "slug = 'maas-hesaplama'", []);
        if (class_exists(\App\Core\Search::class)) {
            \App\Core\Search::flush();
        }
    },
];
