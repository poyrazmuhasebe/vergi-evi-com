<?php
declare(strict_types=1);

/**
 * Migration 0108 (Gizlilik ve KVKK metinlerinde barındırma yeri ve şifreli yedekler; Çerez Politikası'nda VE_TC): önceki varsayılan
 * metin bütünüyle yenilenir; panelden paragraf eklenmiş metinde yalnız parçalar eklenir, panel eklemesi kalır; çapası bulunamayan
 * metne dokunulmaz, parça başına tek not düşülür; ikinci koşu bir şey değiştirmez. Metindeki çerez adı ve süresi koddaki değerle aynı.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Cache;
use App\Core\Database;
use App\Core\TaninanCihaz;

$ymDb = Database::instance();
$ymYasal = require ROOT_PATH . '/database/content/yasal-metinler.php';
$ymDosya = ROOT_PATH . '/database/migrations/0108_yasal_metinler_yedek_barindirma_ve_cihaz_cerezi.php';
$ymMig = require $ymDosya;
// Parça dizisi migration dosyasındaki "$metinler = [ ... ];" bloğudur (yalnız sabit dizgeler)
$ymParca = preg_match('/\$metinler = (\[.*?\n        \]);/s', (string) file_get_contents($ymDosya), $ymM) ? (array) eval('return ' . $ymM[1] . ';') : [];
$ymSlug = array_keys($ymParca);
$ymYeni = array_combine($ymSlug, array_map(static fn (string $s): string => rtrim($ymYasal[$s][1]), $ymSlug));
// 0109 (site duyuruları) Çerez Politikası'na sonradan bir tarayıcı deposu satırı ekledi: önceki metin kurulurken o satır da çıkarılır
$ymSatir0109 = preg_match('/\$satir = \'(.*?)\';/', (string) file_get_contents(ROOT_PATH . '/database/migrations/0109_site_duyurulari.php'), $ymM109)
    ? stripslashes($ymM109[1]) : '';
$ymEski = [];
foreach ($ymParca as $s => $m) {
    $c = $s === 'cerez-politikasi' && $ymSatir0109 !== '' ? str_replace("\n" . $ymSatir0109, '', $ymYeni[$s]) : $ymYeni[$s];
    // 0115 (yardım penceresi satırı, paragrafı ve bölümü) sonradan eklendi: önceki metinden çıkarılır
    $c = (string) preg_replace(['#<tr><td>Yardım penceresi</td>.*?</tr>\n#s', '#<p><strong>Yardım penceresi:</strong>.*?</p>\n#s', '#<h2>Yardım penceresi</h2>\n<p>.*?</p>\n#s'], '', $c);
    foreach ($m['parcalar'] as [, $capa, $parca]) {
        $c = str_replace($parca, $capa, $c);
    }
    $ymEski[$s] = $c;
}
$eq('yasal metin 0108: parçalar yeni metinde birer kez; geri çevrilen metin önceki varsayılanın sha256\'sı', array_map(
    static fn (string $s): bool => hash('sha256', $ymEski[$s]) === $ymParca[$s]['onceki']
        && !array_filter($ymParca[$s]['parcalar'], static fn (array $p): bool => substr_count($ymYeni[$s], $p[2]) !== 1
            || !str_contains($p[2], $p[3]) || str_contains($ymEski[$s], $p[3])),
    $ymSlug), [true, true, true]);

$ymSakla = [];
foreach ($ymSlug as $s) {
    $ymSakla[$s] = $ymDb->fetch("SELECT id, content, updated_at FROM pages WHERE slug = ? AND section = ''", [$s]);
}
$ymIcerik = static fn (string $s): string => (string) $ymDb->value("SELECT content FROM pages WHERE slug = ? AND section = ''", [$s]);
$ymYaz = static function (string $s, string $c) use ($ymDb): void {
    $ymDb->query("UPDATE pages SET content = ?, updated_at = '2026-01-01 00:00:00' WHERE slug = ? AND section = ''", [$c, $s]);
};
$ymNot = static fn (): int => (int) $ymDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0108:%'");
try {
    $ymDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0108:%'");
    // a) Önceki varsayılan → yeni metin, updated_at ilerler
    foreach ($ymSlug as $s) {
        $ymYaz($s, $ymEski[$s]);
    }
    $ymMig['up']($ymDb);
    $eq('yasal metin 0108: önceki varsayılan metin yeniye döner, güncelleme tarihi ilerler', [
        array_map(static fn (string $s): bool => rtrim($ymIcerik($s)) === $ymYeni[$s], $ymSlug),
        (int) $ymDb->value("SELECT COUNT(*) FROM pages WHERE slug IN ('gizlilik-politikasi', 'kvkk-aydinlatma-metni', 'cerez-politikasi') AND section = '' AND updated_at = '2026-01-01 00:00:00'"),
        $ymNot(),
    ], [[true, true, true], 0, 0]);
    // b) Panelden paragraf eklenmiş (CRLF): yalnız parçalar eklenir, panel eklemesi kalır; ikinci koşu değiştirmez
    foreach ($ymSlug as $s) {
        $ymYaz($s, str_replace("\n", "\r\n", $ymEski[$s]) . "\r\n<p>Panelden eklenen paragraf.</p>");
    }
    $ymMig['up']($ymDb);
    $ymMig['up']($ymDb);
    $eq('yasal metin 0108: düzenlenmiş metne yalnız parçalar eklenir, panel eklemesi kalır; idempotent, not yok', [
        // 0108 yalnız kendi parçalarını ekler; 0109'un satırı ve 0115'in yardım penceresi parçaları bu durumda kendi migration'larına kalır
        array_map(static fn (string $s): bool => $ymIcerik($s) === (string) preg_replace(['#<tr><td>Yardım penceresi</td>.*?</tr>\n#s',
            '#<p><strong>Yardım penceresi:</strong>.*?</p>\n#s', '#<h2>Yardım penceresi</h2>\n<p>.*?</p>\n#s'], '',
            ($s === 'cerez-politikasi' ? str_replace("\n" . $ymSatir0109, '', $ymYeni[$s]) : $ymYeni[$s])) . "\n<p>Panelden eklenen paragraf.</p>", $ymSlug),
        $ymNot(),
    ], [[true, true, true], 0]);
    // c) Çapası olmayan metin: dokunulmaz, parça başına bir not (yinelenmez); d) işaret elle eklenmişse parça atlanır
    foreach ($ymSlug as $s) {
        $ymYaz($s, '<p>Panelden baştan yazıldı.</p>');
    }
    $ymMig['up']($ymDb);
    $ymMig['up']($ymDb);
    $ymC = [array_map($ymIcerik, $ymSlug), $ymNot()];
    $ymYaz('cerez-politikasi', $ymEski['cerez-politikasi'] . "\n<p>Panelde: <td>VE_TC</td> elle eklendi.</p>");
    $ymMig['up']($ymDb);
    $eq('yasal metin 0108: çapası olmayan metne dokunulmaz, 4 parça için birer not; elle eklenmiş parça atlanır', [$ymC,
        substr_count($ymIcerik('cerez-politikasi'), 'VE_TC')], [[array_fill(0, 3, '<p>Panelden baştan yazıldı.</p>'), 4], 1]);
} finally {
    foreach ($ymSakla as $s => $r) {
        if ($r) {
            $ymDb->update('pages', ['content' => $r['content'], 'updated_at' => $r['updated_at']], 'id = :id', ['id' => $r['id']]);
        }
    }
    $ymDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0108:%'");
    Cache::clear();
}
$eq('yasal metin 0108 test ortamında uygulanmış', array_map(static fn (string $s): bool => rtrim($ymIcerik($s)) === $ymYeni[$s], $ymSlug),
    [true, true, true]);

$ymCerez = $ymYasal['cerez-politikasi'][1];
$eq('yasal metin: yedek, barındırma yeri ve tanınan cihaz çerezi metinde; çerez adı ve süresi kodla aynı', [
    str_contains($ymYasal['gizlilik-politikasi'][1], "Almanya'daki bir veri merkezindedir"),
    str_contains($ymYasal['gizlilik-politikasi'][1], 'en çok 2 yıl') && str_contains($ymYasal['gizlilik-politikasi'][1], "GitHub'a verilmez"),
    str_contains($ymYasal['kvkk-aydinlatma-metni'][1], 'Yedekleme hizmeti (GitHub, Inc.)'),
    preg_match('~<tr><td>' . TaninanCihaz::CEREZ . '</td><td>[^<]*</td><td>(\d+) gün~', $ymCerez, $ymG) ? (int) $ymG[1] : 0,
    // zorunlu çerezler tablosunda (yönetici tablosundan önce)
    strpos($ymCerez, '<td>VE_TC</td>') < strpos($ymCerez, '<h2>Yalnızca site yöneticisinin tarayıcısında</h2>'),
], [true, true, true, TaninanCihaz::GECERLILIK_GUN, true]);

// Saklama süreleri: sunucudaki şifrelenmemiş kopya süresi panel yedeklerinin silinme süresiyle aynı; GitHub için yıllık depo ve
// "en çok 2 yıl"; eski "1 yıl" iddiası ve yedeklerin geçmişine dair bir iddia (ör. "tüm yedekler şifreli") yok
$ymYedek = [];
foreach (['gizlilik-politikasi', 'kvkk-aydinlatma-metni'] as $s) {
    $h = $ymYasal[$s][1];
    $ymYedek[$s] = [
        str_contains($h, 'Yedeklerin şifrelenmemiş kopyaları site sunucusunda ' . App\Core\Backup::RETENTION_DAYS . ' gün tutulur.'),
        str_contains($h, 'her yıl yeni bir depoya yazılır') && str_contains($h, 'o yıl bittikten bir yıl sonra silinir'),
        str_contains($h, 'en çok 2 yıl saklanır'),
        str_contains($h, '1 yıl saklanır') || str_contains($h, 'en çok 1 yıl'),
    ];
}
$eq('yasal metin: yedek saklama süreleri (sunucu = panel yedeği silme süresi, yıllık depo, en çok 2 yıl)', $ymYedek,
    ['gizlilik-politikasi' => [true, true, true, false], 'kvkk-aydinlatma-metni' => [true, true, true, false]]);
