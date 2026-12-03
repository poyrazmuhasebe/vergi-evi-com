<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;
use App\Core\Migrator;

/*
 * Bağımsız denetim düzeltmeleri (2026-12-02; güvenlik/KVKK + içerik/hesap). İdempotent; SQLite ve MySQL uyumlu.
 *  1) ziyaretci_asim (S3): IP başına kayıt sınırını aşan isteklerin sayacı (gün × IP: adet, dakika tepesi, son). Aşan istekler ayrıntı
 *     tablosuna yazılmaz; sayaç güvenlik ekranında "kayıt sınırını aşan IP'ler" olarak görünür, 30 gün sonra Depo::temizle siler.
 *  2) memur_katsayi_tarihcesi (C10): Temmuz 2026 genelgesinin tarihi 02.07.2026'dır (Sıra No 5; 03.07 yayın günüydü). Yalnız tam alt dize
 *     '"03.07.2026 tarihli, Sıra No 5' değiştirilir; panelden başka biçimde yazılmışsa dokunulmaz.
 *  3) Ayar etiketleri (C2): memurzam_enflasyon_2026_2 / emeklizam_tufe_2026_2 etiketindeki sabit "5 Ocak 2027" → beklenen 04.01.2027
 *     (Yiufe::beklenenYayim ile aynı), yalnız etiket bir önceki varsayılanla birebir aynıysa.
 *  4) /oranlar/memur-maas-katsayilari içeriği (C2 + C10): TÜİK yayım tarihi yer tutucuyla ({{tufe:yayim-2026-12}}), genelge tarihi düzeltildi.
 *     sha256 korumalı (0070 kalıbı): içerik bir önceki varsayılanla aynıysa güncellenir, değilse audit_log'a not.
 *     Araç içerikleri (memurzam, emeklizam, kredikarti, harcirah, memurmaasi meta.php) Kod ile eşitle (CodeSync) üzerinden gelir.
 *  5) memurmaasi formülü (C6): tahmini kümülatif artık önceki her ayı o ayın katsayılarıyla hesaplar (formul.json: ay_matrahi işlevi +
 *     onceki_aylar planı). 0073 kuralı: son sürüm sistemin eklediği ve yayındaki ise yeni sürüm eklenir, testler geçerse yayına alınır;
 *     yöneticinin dokunduğu formüle dokunulmaz.
 */
return [
    'description' => 'Denetim düzeltmeleri: ziyaretçi IP sınırı sayacı, memur genelge tarihi, TÜİK beklenen yayım tarihi, memur kümülatif tahmini',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];

        // 1) ziyaretci_asim
        $opt = Migrator::tableOptions($db);
        $db->pdo()->exec('CREATE TABLE IF NOT EXISTS ziyaretci_asim (gun DATE NOT NULL, ip VARCHAR(45) NOT NULL, adet INT NOT NULL DEFAULT 0,
            tepe INT NOT NULL DEFAULT 0, son DATETIME NOT NULL, PRIMARY KEY (gun, ip))' . $opt);
        try {
            $db->pdo()->exec('CREATE INDEX idx_ziyaretci_asim_son ON ziyaretci_asim (son)');
        } catch (\Throwable) {
            // indeks zaten var
        }

        // 2) Memur katsayı künyesi
        $v = $db->value('SELECT svalue FROM settings WHERE skey = ?', ['memur_katsayi_tarihcesi']);
        if (is_string($v) && str_contains($v, '"03.07.2026 tarihli, Sıra No 5')) {
            $db->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ?',
                [str_replace('"03.07.2026 tarihli, Sıra No 5', '"02.07.2026 tarihli, Sıra No 5', $v), $now, 'memur_katsayi_tarihcesi']);
        }
        try {
            // Parametre dönemleri (aynı anahtarın dönem kayıtları) varsa aynı düzeltme
            foreach ($db->fetchAll('SELECT valid_from, svalue FROM param_values WHERE skey = ?', ['memur_katsayi_tarihcesi']) as $r) {
                if (str_contains((string) $r['svalue'], '"03.07.2026 tarihli, Sıra No 5')) {
                    $db->query('UPDATE param_values SET svalue = ? WHERE skey = ? AND valid_from = ?',
                        [str_replace('"03.07.2026 tarihli, Sıra No 5', '"02.07.2026 tarihli, Sıra No 5', (string) $r['svalue']), 'memur_katsayi_tarihcesi', $r['valid_from']]);
                }
            }
        } catch (\Throwable) {
            // dönem tablosu yok ya da farklı yapı
        }

        // 3) Ayar etiketleri
        $etiket = [
            'memurzam_enflasyon_2026_2' => ['Memur zammı: Temmuz–Aralık 2026 6 aylık TÜFE değişimi (%) — TÜİK açıklayınca girin (5 Ocak 2027)',
                'Memur zammı: Temmuz–Aralık 2026 6 aylık TÜFE değişimi (%) — TÜİK açıklayınca girin (beklenen 04.01.2027; TÜİK takvimi yayımlanınca kesinleşir)'],
            'emeklizam_tufe_2026_2' => ['Emekli zammı: Temmuz–Aralık 2026 6 aylık TÜFE değişimi (%) — TÜİK açıklayınca girin (5 Ocak 2027)',
                'Emekli zammı: Temmuz–Aralık 2026 6 aylık TÜFE değişimi (%) — TÜİK açıklayınca girin (beklenen 04.01.2027; TÜİK takvimi yayımlanınca kesinleşir)'],
        ];
        foreach ($etiket as $k => [$eski, $yeni]) {
            $db->query('UPDATE settings SET label = ? WHERE skey = ? AND label = ?', [$yeni, $k, $eski]);
        }

        // 4) Oran sayfası içeriği (sha256 korumalı)
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));
        $oranlar = require dirname(__DIR__) . '/content/oranlar.php';
        $sayfalar = ['memur-maas-katsayilari' => 'fd714d095dc8a9e842f46a70e65fe4b31030b7eb8f9a052d6d7976121e711111'];
        foreach ($sayfalar as $slug => $onceki) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ? AND section = ?', [$slug, 'oranlar']);
            if (!$row || !isset($oranlar[$slug])) {
                continue;
            }
            $yeni = (string) $oranlar[$slug][1];
            $cur = $sha($row['content']);
            if ($cur === $sha($yeni)) {
                continue;
            }
            if ($cur === $onceki) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'slug = :s AND section = :sec', ['s' => $slug, 'sec' => 'oranlar']);
            } else {
                $notlar[] = "/oranlar/{$slug} içeriği panelden değiştirilmiş; TÜİK yayım tarihini ({{tufe:yayim-2026-12}}, beklenen) ve Temmuz 2026 genelge tarihini (02.07.2026) elle düzeltin";
            }
        }

        // 5) memurmaasi formülü (0073 kuralı)
        foreach (['memurmaasi'] as $modul) {
            if (!is_file(APP_PATH . '/tools/' . $modul . '/formul.json')) {
                continue;
            }
            $kayit = Depo::formul($modul);
            if ($kayit === null) {
                continue; // 0073 ilk sürümü ekler (koddaki güncel tanım)
            }
            $son = Depo::sonSurum((int) $kayit['id']);
            if ($son === null || (int) $son['admin_id'] !== 0 || (string) $son['degistiren'] !== 'Sistem' || (int) $son['yayinda'] !== 1) {
                $notlar[] = 'memurmaasi formülü panelden değiştirilmiş; tahmini kümülatif (önceki aylar kendi katsayılarıyla) için formul.json ile karşılaştırın';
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
            if (json_decode((string) $son['tanim'], true) == $d['kaynak']) {
                continue;
            }
            $testler = Tanim::testler($d, [Arac::class, 'paramOku']);
            $ad = (string) ($db->value('SELECT name FROM tools WHERE module = ?', [$modul]) ?: $modul);
            $no = Depo::yeniSurum($modul, $ad, $d['kaynak'], 'Sistem güncellemesi: tahmini kümülatif önceki ayların kendi katsayılarıyla (migration 0077, denetim C6).',
                $testler, 'Sistem', 0);
            if ($testler !== [] && array_filter($testler, static fn (array $r): bool => !$r['gecti']) === []) {
                Depo::yayinla((int) Depo::formul($modul)['id'], $no);
            }
        }
        Arac::flush();

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0077: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0077 not: {$n}\n");
            }
        }
        Cache::clear();
    },
];
