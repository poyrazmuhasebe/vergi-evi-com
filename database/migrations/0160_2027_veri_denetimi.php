<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;
use App\Core\Tax;

/*
 * 2027 veri denetimi (28.12.2026). İdempotent; SQLite ve MySQL uyumlu.
 *  1) Araç metinleri: kesinti yapılacak ülkeler (12107 s. CK, RG 10.12.2026/33456), taksicide hasılat esaslı vergilendirme (GVGT 336, RG
 *     18.12.2026/33464; 12144 s. CK, RG 24.12.2026/33470), doğum yardımı (12143 s. CK, RG 24.12.2026/33470), 2027 bilirkişi ve tanık
 *     ücretleri (RG 26.12.2026/33472), noterde taşınmaz satışının 2027 alt/üst sınırının ilan edilmediği. Yalnız önceki varsayılanı
 *     (araçta kodla son eşitlenen değeri de) taşıyan alan güncellenir; panelden yazılmış metne dokunulmaz, audit_log'a tek not düşer.
 *  2) 2027-01-01 taslak döneminde noter_ucret_tarifesi satırının notu. Hiçbir değer değişmez, dönem yayına alınmaz.
 */
return [
    'description' => '2027 veri denetimi: kesinti ülkeleri, taksi hasılat usulü, doğum yardımı, bilirkişi ve tanık ücretleri, noter taşınmaz satışı sınırı',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $sha = static fn (?string $t): string => hash('sha256', rtrim(str_replace("\r\n", "\n", (string) $t)));

        // 1) Araçlar: slug => [modül, [alan => önceki varsayılanın özeti]]
        $atlanan = [];
        foreach ([
            'dava-harci-hesaplama' => ['davaharci', ['content' => 'bdda9f74c9a2d8f9ca78e07489a84475888738af84cc60d056c5704c06d3eb43']],
            'dogum-izni-hesaplama' => ['dogumizni', ['content' => '538f0650cabb39bbdcdfb024baad937c1be984ee5c17db1b2d90c7a038b0cddf']],
            'esnaf-muafiyeti-kontrol' => ['esnafmuaf', ['content' => 'cb2657b9c67846d22414c9b30be86c7c798c5d638d92dae46cb2e05901171009']],
            'gecici-vergi-hesaplama' => ['gecicivergi', ['content' => 'c36955f04f98c53cc22d3fe232e1391eefaee68416ff59ed0a4914317ac6c32d']],
            'kdv-beyannamesi-hesaplama' => ['kdvbeyan', ['content' => 'bd2e3260d98130a524b517a366aa4d7c5dc797a4628532c615fbde8d55825b52']],
            'kdv2-sorumlu-sifatiyla-hesaplama' => ['kdv2', ['content' => 'b93a7ddd58283a7a7bbaab637463dd8b2e884f92eac80d1fe6923b28fa521403']],
            'noter-ucreti-hesaplama' => ['noter', ['content' => '761ed6b54f5b38a54e93cc0aa13e6f5f36414f97c72288aa1c77e68c19de3fda',
                'faq_json' => 'ea8f2ce37fb0a06b53c741498f6f22a7dd8168154d66a607a460571ad2b6dbb2']],
            'stopaj-hesaplama' => ['stopaj', ['content' => '26a35ad3aca1769958efff93751e563f925fa625863ec8290b732202421f0322']],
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
            $detay = mb_substr('0160: panelden değiştirilmiş araç metinleri güncellenmedi; 2027 bilgilerini elle ekleyin (Kod ile eşitle): ' . implode(', ', $atlanan), 0, 500);
            if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            }
        }

        // 2) Taslak noter satırının notu: yalnız önceki varsayılan notu taşıyan taslak satır
        foreach ((array) require dirname(__DIR__) . '/content/param-donemleri.php' as $p) {
            if ($p[0] === 'noter_ucret_tarifesi' && $p[1] === '2027-01-01') {
                $db->query('UPDATE param_values SET note = ?, updated_at = ? WHERE skey = ? AND valid_from = ? AND status = ? AND note = ?', [mb_substr($p[4], 0, 255), $now, $p[0], $p[1], 'taslak',
                    '2027 Noterlik Ücret Tarifesi (RG 23.12.2026/33469). Noter harçlarıyla birlikte yayına alın. Taşınmaz satışı alt/üst sınırı (500–4.000) tarifede yazmıyor, 1512 md. 61/A\'ya göre doğrulayın']);
            }
        }
        Tax::flush();
        Cache::clear();
    },
];
