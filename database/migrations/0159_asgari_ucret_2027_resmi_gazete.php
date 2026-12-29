<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;
use App\Core\Tax;

/*
 * 2027 asgari ücreti Resmî Gazete'de yayımlandı (25.12.2026, sayı 33471; Asgari Ücret Tespit Komisyonu Kararı 2026/1). İdempotent;
 * SQLite ve MySQL uyumlu.
 *  1) Araç, oran ve rehber metinleri: karar kaynaklara eklenir, 2.270 TL desteğin yalnız öneri olduğu yazılır. Dava harcı aracında
 *     1.1.2027'de yürürlüğe giren gider avansı tutarı (700 TL; RG 26.12.2026, sayı 33472) yalnız metindir. Yalnız önceki varsayılanı
 *     (araçta kodla son eşitlenen değeri de) taşıyan alan güncellenir; panelden yazılmış metne dokunulmaz, audit_log'a tek not düşer.
 *     İçerik değiştiği için "Son güncelleme" tarihi (tools.content_updated_at, pages.updated_at) ilerler.
 *  2) 2027-01-01 taslak döneminin notları. Hiçbir değer değişmez, dönem yayına alınmaz.
 * Yer tutucuyla üretilen metinler (YeniYil::RG_BEKLEYEN künyesi) koddan gelir, göç gerektirmez.
 */
return [
    'description' => '2027 asgari ücreti kararının Resmî Gazete künyesi: araç, oran ve rehber metinleri, taslak dönem notları',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $sha = static fn (?string $t): string => hash('sha256', rtrim(str_replace("\r\n", "\n", (string) $t)));
        $not = static function (string $detay) use ($db, $now): void {
            $detay = mb_substr($detay, 0, 500);
            if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            }
        };

        // 1a) Araçlar: slug => [modül, [alan => önceki varsayılanın özeti]]
        $atlanan = [];
        foreach ([
            'asgari-ucret-hesaplama' => ['asgariucret', ['content' => '41669f06b507bef98991ddf945c544f5768fbf44d16cc67a2d73682a5c72e266', 'faq_json' => '27a758abe8e724a190965d65d11e40d376d39effcc146356f3674e8bf4bf4c99']],
            'bag-kur-primi-hesaplama' => ['bagkurprimi', ['content' => '26aa41bc14a871cfe09325e56f2565c2847f71c92f717dbed8e233c60b47824b']],
            'dava-harci-hesaplama' => ['davaharci', ['content' => '6ba82de9343f45f2db738763dde01212c65665d13980f89675fa25ad56cb551a']],
            'huzur-hakki-hesaplama' => ['huzurhakki', ['content' => '9c3eaa2f4a56e125e242a601569b91a51fa084b6924922b4c2ec014e44d15a04']],
            'issizlik-maasi-hesaplama' => ['issizlik', ['content' => 'ddf7ff01cd2a33f0d0d86e79b20af351113009876a7c24a91fed4e6b68150492']],
            'isveren-maliyeti-hesaplama' => ['isverenmaliyeti', ['content' => '8057dd08e766f5b12d47271c0a76805d2007d6adbfd88f83e2dcf07accfb1fc3']],
            'kisa-calisma-odenegi-hesaplama' => ['kisacalisma', ['content' => '4ea47262bc1819f48bde16442219a6b71fa8089c506c4e33efd7d7749630bd42']],
            'rapor-parasi-hesaplama' => ['raporparasi', ['content' => '6e4d406f1aabc1f2b02d307fa363ca8ee6a987e6f7ba0fece481d310c7c556ba']],
            'saatlik-ucret-hesaplama' => ['saatlikucret', ['content' => 'f204646c1ff1d5a048ea3acff14067a4768a9d6558719e06dce744f5e369dcc0']],
            'sgk-primi-hesaplama' => ['sgkprimi', ['content' => 'a336da8a49c82c7b2144e3e50c4fa8a5489f3d5e3876f09726a30c08eaef822c']],
            'sgk-tesvik-hesaplama' => ['sgktesvik', ['content' => '4716d46d24c6fd160d018ef72f394118540b8998f07afc6ebef278e234751585']],
        ] as $slug => [$modul, $alanlar]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT id, content, faq_json FROM tools WHERE slug = ?', [$slug]);
            if (!$row || !is_file($f)) {
                continue;
            }
            $kod = CodeSync::codeValues(((array) require $f) + ['module' => $modul]);
            foreach ($alanlar as $alan => $onceki) {
                $yeni = (string) ($kod[$alan] ?? '');
                $ozet = $sha($row[$alan]);
                if ($yeni === '' || $ozet === $sha($yeni)) {
                    continue;
                }
                if ($ozet !== $onceki && $db->value('SELECT hash FROM code_sync WHERE tool_slug = ? AND field = ?', [$slug, $alan]) !== $ozet) {
                    $atlanan[] = $slug . ' (' . $alan . ')';
                    continue;
                }
                $db->update('tools', [$alan => $yeni, 'updated_at' => $now, 'content_updated_at' => $now], 'id = :id', ['id' => $row['id']]);
                $db->delete('code_sync', 'tool_slug = ? AND field = ?', [$slug, $alan]);
                $db->insert('code_sync', ['tool_slug' => $slug, 'field' => $alan, 'hash' => $sha($yeni), 'synced_at' => $now]);
            }
        }
        if ($atlanan) {
            $not('0159: panelden değiştirilmiş araç metinleri güncellenmedi; Resmî Gazete künyesini elle ekleyin (Kod ile eşitle): ' . implode(', ', $atlanan));
        }

        // 1b) Oran ve rehber sayfaları: [bölüm, slug, önceki varsayılan içeriğin özeti]
        $icerik = dirname(__DIR__) . '/content/';
        $dosyalar = ['oranlar' => require $icerik . 'oranlar.php', 'rehber' => require $icerik . 'rehberler.php'];
        foreach ([
            ['oranlar', 'asgari-ucret', 'b48ad48bde2a62931e542eaa87a3cfebfeb7dcef4e16a610de9c797a3f878c4a'],
            ['oranlar', 'sgk-taban-tavan', 'bc2db8dca24788adb5235c414ea18bf0dd125ef8ab63a4b0f0042ebb00ff7704'],
            ['oranlar', 'zam-ve-oran-tablosu', '08a2fa694145d0145b19e0e45c6ecc844dcab1ffe81fd1a66ed0bf5b2293b9ea'],
            ['rehber', 'asgari-ucret-2027-degisen-tutarlar', '66cf87af7a809bca19dc2fb20811ed9b9c596f478d642538ab47b75fd88bc527'],
        ] as [$bolum, $slug, $onceki]) {
            $yeni = (string) ($dosyalar[$bolum][$slug][1] ?? '');
            $row = $db->fetch('SELECT id, content FROM pages WHERE slug = ? AND section = ?', [$slug, $bolum]);
            if (!$row || $yeni === '' || $sha($row['content']) === $sha($yeni)) {
                continue;
            }
            if ($sha($row['content']) === $onceki) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $not('0159: /' . $bolum . '/' . $slug . ' içeriği panelden değiştirilmiş; Resmî Gazete künyesini elle ekleyin');
            }
        }

        // 2) Taslak dönemin notları: yalnız önceki varsayılan notu taşıyan satır
        $eskiNot = [
            'asgari_ucret_brut' => 'Asgari Ücret Tespit Komisyonu kararı (22.12.2026, ÇSGB tablosu); Resmî Gazete yayımı bekleniyor',
            'parametre_yili' => '2027 dönemi. Asgari ücret kararı ve harçlar tebliği Resmî Gazete\'de yayımlanmadan yayına almayın. Emlak: 1319 geç. md. 23 sınırı 2027\'de yok.',
        ];
        foreach ((array) require $icerik . 'param-donemleri.php' as $p) {
            if ($p[1] === '2027-01-01' && isset($eskiNot[$p[0]])) {
                $db->query('UPDATE param_values SET note = ?, updated_at = ? WHERE skey = ? AND valid_from = ? AND status = ? AND note = ?',
                    [mb_substr($p[4], 0, 255), $now, $p[0], $p[1], 'taslak', $eskiNot[$p[0]]]);
            }
        }
        Tax::flush();
        Cache::clear();
    },
];
