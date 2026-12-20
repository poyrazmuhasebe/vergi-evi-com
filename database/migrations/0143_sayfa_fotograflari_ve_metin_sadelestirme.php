<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;
use App\Core\PageImages;

/*
 * Sayfa fotoğrafları ve beş araç, bir oran, iki rehber sayfasında sadeleştirilmiş metin. İdempotent; SQLite ve MySQL uyumlu.
 *  1) media: sayfa fotoğraflarının kayıtları (başlık bandı, içerik figürleri, kapanış; App\Core\PageImages). Liste üretim betiğinin
 *     yazdığı database/content/sayfa-gorselleri.php'den okunur; yalnız eksik kayıt eklenir, panelde değiştirilmiş kayda dokunulmaz.
 *  2) İçerik: tekrar eden ve dolgu cümleleri çıkarılmış metin. Formül, oran/tutar, dayanak, SSS, örnek hesap, uyarılar ve son kontrol
 *     tarihleri aynen kalır. Yeni değer araçta meta.php'den, oran ve rehberde database/content'ten okunur. Alan yalnız önceki varsayılanı
 *     (sha256) ya da kodla son eşitlenen değeri (code_sync) taşıyorsa değişir; panelden yazılmış metne dokunulmaz ve audit_log'a tek not düşer.
 *     Yalnız kısaltma olduğu için "Son güncelleme" tarihi ilerletilmez (içerik bilgisi değişmedi).
 */
return [
    'description' => 'Sayfa fotoğrafları (başlık bandı, içerik figürleri, kapanış) ve beş araç, bir oran, iki rehberde sadeleştirilmiş metin',
    'up' => static function (Database $db): void {
        $now = Database::now();
        PageImages::seed($db);

        $atlanan = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // slug => [modül, önceki varsayılan içeriğin özeti]
        $araclar = [
            'kdv-hesaplama' => ['kdv', 'b74a958521b2ec9e55989b5c4f27a6b4ab66f18e3e6039f68c44349568f4ccff'],
            'kidem-tazminati-hesaplama' => ['kidem', '649c155bac1aa8d5ae60aea83521968f15131ef3b39a708e91f79f27b5dbe01d'],
            'maas-hesaplama' => ['maas', 'acc4d6de8024d975e20820447a12a6400ce3906f6f0b5828ed6f7dcbfb59371e'],
            'gecikme-zammi-hesaplama' => ['gecikmezammi', 'dd2a2e5eaef64a1bbde6d69eab272ebd1b3a0c038dc7b641112339972fd5ba78'],
            'emekli-ikramiyesi-hesaplama' => ['emekliikramiye', 'f734497212174f6e48ebfb0de1b5bdaffd7e996b01a4c7e65a01867904e64954'],
        ];
        foreach ($araclar as $slug => [$modul, $eski]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT id, content FROM tools WHERE slug = ?', [$slug]);
            if (!$row || !is_file($f)) {
                continue;
            }
            $yeni = (string) (CodeSync::codeValues(((array) require $f) + ['module' => $modul])['content'] ?? '');
            $mevcut = (string) $row['content'];
            if ($yeni === '' || $norm($mevcut) === $norm($yeni)) {
                continue;
            }
            $eslenen = $db->value('SELECT hash FROM code_sync WHERE tool_slug = ? AND field = ?', [$slug, 'content']);
            if ($sha($mevcut) !== $eski && !(is_string($eslenen) && $eslenen === $sha($mevcut))) {
                $atlanan[] = $slug;
                continue;
            }
            $db->update('tools', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            $db->delete('code_sync', 'tool_slug = ? AND field = ?', [$slug, 'content']);
            $db->insert('code_sync', ['tool_slug' => $slug, 'field' => 'content', 'hash' => $sha($yeni), 'synced_at' => $now]);
        }

        // [bölüm, slug, kaynak dosya, önceki varsayılanın özeti]
        $sayfalar = [
            ['oranlar', 'sgk-taban-tavan', 'oranlar.php', 'e18c0b81e0df1d4eb5ad6415ac36234eab163fe7aac4e2aaa3fc6946e5667125'],
            ['rehber', 'vergi-sgk-borcu-yuzde-18-tecil', 'rehberler.php', '852a5e69728bf72aeb2629bd2e55ce68a880a196709cf5b19aa9daefe18311b0'],
            ['rehber', 'bilgi-fisi-kalkiyor-2027', 'rehberler.php', '0c31e05397d53da8c81618cba93970e7bbfbd8fc7c44be5c32ff162ca1fad6dd'],
        ];
        $kaynaklar = [];
        foreach ($sayfalar as [$bolum, $slug, $dosya, $eski]) {
            $kaynaklar[$dosya] ??= require dirname(__DIR__) . '/content/' . $dosya;
            $yeni = (string) ($kaynaklar[$dosya][$slug][1] ?? '');
            $row = $db->fetch('SELECT id, content FROM pages WHERE slug = ? AND section = ?', [$slug, $bolum]);
            if (!$row || $yeni === '' || $norm($row['content']) === $norm($yeni)) {
                continue;
            }
            if ($sha($row['content']) !== $eski) {
                $atlanan[] = "/{$bolum}/{$slug}";
                continue;
            }
            // updated_at sayfanın görünür "Son güncelleme" tarihidir: yalnız kısaltma olduğu için ilerletilmez
            $db->query('UPDATE pages SET content = ? WHERE id = ?', [$yeni, $row['id']]);
        }

        if ($atlanan) {
            $detay = mb_substr('0143: panelden değiştirildiği için sadeleştirilmiş metin uygulanmadı: ' . implode(', ', $atlanan)
                . '. Önerilen metin aracın meta.php dosyasında (Kod ile eşitle) ve database/content/oranlar.php, rehberler.php\'de.', 0, 500);
            if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            }
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, $detay . "\n");
            }
        }
        Cache::clear();
    },
];
