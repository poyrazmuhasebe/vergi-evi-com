<?php
declare(strict_types=1);

/**
 * Haftalık Googlebot tarama özeti: nginx erişim günlüğündeki Googlebot isteklerini sitemap adresleriyle karşılaştırır.
 *
 *   php dev/googlebot-ozeti.php                          → son 7 gün, canlı sitemap, Markdown stdout'a
 *   php dev/googlebot-ozeti.php --gun=14 --cikti=
 *   php dev/googlebot-ozeti.php --gunluk=/var/log/nginx/access.log --sitemap=sitemap.xml   (yerel dosya ya da https adresi)
 *
 * Günlük yalnız okunur; döndürülmüş dosyalar (access.log.1, access.log.N.gz) da okunur. Günlük biçimi sorgu dizesini yazmaz
 * (yol + durum + kullanıcı ajanı yeterli).
 * Çıktıya yalnız sayı, tarih ve URL yolu yazılır: IP, kullanıcı ajanının tamamı ve sitemap dışındaki bilinmeyen yollar yazılmaz.
 * Sitemap dışı yollardan yalnız sitenin herkese açık bölümleri adıyla, geri kalanı (yönetim, tarama denemeleri) toplu sayı olarak
 * görünür; yönetim adresi böylece rapora hiç girmez.
 *
 * Sınır: Googlebot yalnız kullanıcı ajanından tanınır; ters DNS doğrulaması yapılmaz (IP okunmadığı için yapılamaz). Kendini
 * Googlebot diye tanıtan sahte tarayıcılar da sayılır; sayılar üst sınırdır.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}

$secenek = getopt('', ['gun::', 'gunluk::', 'sitemap::', 'cikti::']);
$gun = max(1, (int) ($secenek['gun'] ?? 7));
$gunlukYolu = (string) ($secenek['gunluk'] ?? '/var/log/nginx/access.log');
$sitemapKaynak = (string) ($secenek['sitemap'] ?? 'https://alanadi.com/sitemap.xml');
$tz = new DateTimeZone('Europe/Istanbul');
$bugun = new DateTimeImmutable('today', $tz);
$baslangic = $bugun->modify('-' . ($gun - 1) . ' days');

/** Herkese açık bölümler: sitemap dışı taranan yollardan yalnız bunlar adıyla yazılır. */
$acikOnekler = ['/araclar/', '/oranlar/', '/rehber/', '/kategori/', '/kurum-numaralari/', '/gom/', '/assets/', '/uploads/'];
$acikTam = ['/', '/robots.txt', '/sitemap.xml', '/llms.txt', '/favicon.ico', '/araclar', '/oranlar', '/rehber', '/kurum-numaralari', '/arama', '/takvim'];

$hata = static function (string $m): never {
    fwrite(STDERR, $m . "\n");
    exit(1);
};

// Sitemap adresleri → yol
$xml = preg_match('#^https://#', $sitemapKaynak)
    ? @file_get_contents($sitemapKaynak, false, stream_context_create(['http' => ['timeout' => 20, 'user_agent' => 'vergievi-tarama-ozeti']]))
    : @file_get_contents($sitemapKaynak);
if (!is_string($xml) || !preg_match_all('#<loc>([^<]+)</loc>#', $xml, $m)) {
    $hata('Sitemap okunamadı: ' . $sitemapKaynak);
}
$sitemap = [];
foreach ($m[1] as $loc) {
    $yol = (string) (parse_url(html_entity_decode(trim($loc)), PHP_URL_PATH) ?? '/');
    $sitemap[rawurldecode($yol === '' ? '/' : $yol)] = true;
}

// Günlük dosyaları: access.log, access.log.1, access.log.N.gz (yalnız okuma)
$dosyalar = array_filter(array_merge([$gunlukYolu], glob($gunlukYolu . '.*') ?: []), static fn (string $f): bool =>
    is_file($f) && (bool) preg_match('#\.log(\.\d+(\.gz)?)?$#', $f));
if ($dosyalar === []) {
    $hata('Erişim günlüğü bulunamadı: ' . $gunlukYolu);
}

$satirDeseni = '#^\S+ \S+ \S+ \[([^\]]+)\] "(\S+) (\S+)[^"]*" (\d{3}) \S+ "((?:[^"\\\\]|\\\\.)*)"#';
$istek = 0;
$tur = [];
$durum = [];
$gunluk = [];
$taranan = [];  // yol => [sayı, son gün, durum kodları]
$disAcik = [];
$disDiger = 0;
$okunamayan = 0;
foreach ($dosyalar as $f) {
    $h = @fopen((str_ends_with($f, '.gz') ? 'compress.zlib://' : '') . $f, 'rb');
    if ($h === false) {
        $okunamayan++;
        continue;
    }
    while (($l = fgets($h)) !== false) {
        if (stripos($l, 'googlebot') === false || !preg_match($satirDeseni, $l, $p)) {
            continue;
        }
        $ua = $p[5];
        if (stripos($ua, 'googlebot') === false) {
            continue;
        }
        $an = DateTimeImmutable::createFromFormat('d/M/Y:H:i:s O', $p[1]);
        if ($an === false) {
            continue;
        }
        $g = $an->setTimezone($tz)->format('Y-m-d');
        if ($g < $baslangic->format('Y-m-d') || $g > $bugun->format('Y-m-d')) {
            continue;
        }
        $istek++;
        $t = match (true) {
            stripos($ua, 'Googlebot-Image') !== false => 'Görsel (Googlebot-Image)',
            stripos($ua, 'Googlebot-Video') !== false => 'Video (Googlebot-Video)',
            stripos($ua, 'Mobile') !== false => 'Akıllı telefon',
            default => 'Masaüstü',
        };
        $tur[$t] = ($tur[$t] ?? 0) + 1;
        $durum[$p[4]] = ($durum[$p[4]] ?? 0) + 1;
        $gunluk[$g] = ($gunluk[$g] ?? 0) + 1;
        $yol = rawurldecode((string) (parse_url($p[3], PHP_URL_PATH) ?? $p[3]));
        if (isset($sitemap[$yol])) {
            $taranan[$yol] ??= [0, '', []];
            $taranan[$yol][0]++;
            $taranan[$yol][1] = max($taranan[$yol][1], $g);
            $taranan[$yol][2][$p[4]] = true;
        } elseif (in_array($yol, $acikTam, true) || array_filter($acikOnekler, static fn (string $o): bool => str_starts_with($yol, $o))) {
            $disAcik[$yol] = ($disAcik[$yol] ?? 0) + 1;
        } else {
            $disDiger++;
        }
    }
    fclose($h);
}

// Rapor (Markdown): yalnız sayı, tarih ve yol
$tarih = static fn (string $g): string => (new DateTimeImmutable($g))->format('d.m.Y');
$yuzde = static fn (int $a, int $b): string => $b > 0 ? '%' . number_format($a / $b * 100, 1, ',', '.') : '—';
$bolum = static function (string $yol): string {
    $b = explode('/', trim($yol, '/'))[0];
    return $b === '' ? '(ana sayfa)' : '/' . $b;
};
ksort($durum);
ksort($gunluk);
arsort($tur);
$smSay = count($sitemap);
$tarSay = count($taranan);
$o = [];
$o[] = '# Googlebot tarama özeti — ' . $tarih($bugun->format('Y-m-d'));
$o[] = '';
$o[] = '- Dönem: ' . $tarih($baslangic->format('Y-m-d')) . ' – ' . $tarih($bugun->format('Y-m-d')) . ' (' . $gun . ' gün, Türkiye saati)';
$o[] = '- Kaynak: nginx erişim günlüğü (' . count($dosyalar) . ' dosya' . ($okunamayan ? ', ' . $okunamayan . ' okunamadı' : '') . '), sitemap ' . $smSay . ' URL';
$o[] = '- Sınır: Googlebot yalnız kullanıcı ajanından tanındı; ters DNS doğrulaması yok, sahte Googlebot da sayılmış olabilir (üst sınır).';
$o[] = '  Günlükte alan adı alanı yok: varsayılan sunucu bloğuna (IP ile) gelen istekler de aynı dosyada.';
$o[] = '';
$o[] = '## Özet';
$o[] = '';
$o[] = '| Ölçü | Değer |';
$o[] = '|---|---|';
$o[] = '| Googlebot isteği | ' . $istek . ' |';
$o[] = '| Sitemap URL\'si | ' . $smSay . ' |';
$o[] = '| Taranan sitemap URL\'si | ' . $tarSay . ' (' . $yuzde($tarSay, $smSay) . ') |';
$o[] = '| Taranmayan sitemap URL\'si | ' . ($smSay - $tarSay) . ' |';
$o[] = '| En son tarama günü | ' . ($gunluk ? $tarih((string) array_key_last($gunluk)) : '—') . ' |';
$o[] = '| Sitemap dışı istek (herkese açık yol) | ' . array_sum($disAcik) . ' |';
$o[] = '| Sitemap dışı istek (diğer, yol yazılmadı) | ' . $disDiger . ' |';
$o[] = '';
$o[] = '## Durum kodu dağılımı';
$o[] = '';
$o[] = '| Kod | İstek |';
$o[] = '|---|---|';
foreach ($durum as $k => $n) {
    $o[] = '| ' . $k . ' | ' . $n . ' |';
}
$o[] = '';
$o[] = '## Tarayıcı türü ve günlere göre istek';
$o[] = '';
$o[] = '| Tür | İstek |';
$o[] = '|---|---|';
foreach ($tur as $k => $n) {
    $o[] = '| ' . $k . ' | ' . $n . ' |';
}
$o[] = '';
$o[] = '| Gün | İstek |';
$o[] = '|---|---|';
foreach ($gunluk as $g => $n) {
    $o[] = '| ' . $tarih((string) $g) . ' | ' . $n . ' |';
}
$o[] = '';
$o[] = '## Bölüme göre kapsama';
$o[] = '';
$o[] = '| Bölüm | Sitemap | Taranan | Oran |';
$o[] = '|---|---|---|---|';
$bol = [];
foreach (array_keys($sitemap) as $y) {
    $b = $bolum($y);
    $bol[$b] ??= [0, 0];
    $bol[$b][0]++;
    $bol[$b][1] += isset($taranan[$y]) ? 1 : 0;
}
uasort($bol, static fn (array $a, array $b): int => $b[0] <=> $a[0]);
foreach ($bol as $b => [$n, $t]) {
    $o[] = '| ' . $b . ' | ' . $n . ' | ' . $t . ' | ' . $yuzde($t, $n) . ' |';
}
$o[] = '';
$o[] = '## Taranan sitemap URL\'leri (son tarama gününe göre)';
$o[] = '';
$o[] = '| Yol | İstek | Son tarama | Durum |';
$o[] = '|---|---|---|---|';
uksort($taranan, static fn (string $a, string $b): int => [$taranan[$b][1], $a] <=> [$taranan[$a][1], $b]);
foreach ($taranan as $y => [$n, $son, $kod]) {
    ksort($kod);
    $o[] = '| `' . $y . '` | ' . $n . ' | ' . $tarih($son) . ' | ' . implode(', ', array_keys($kod)) . ' |';
}
$o[] = '';
$o[] = '## Taranmayan sitemap URL\'leri';
$o[] = '';
$tar = array_values(array_filter(array_keys($sitemap), static fn (string $y): bool => !isset($taranan[$y])));
sort($tar);
$grup = [];
foreach ($tar as $y) {
    $grup[$bolum($y)][] = $y;
}
foreach ($grup as $b => $liste) {
    $o[] = '- **' . $b . '** (' . count($liste) . '): ' . implode(', ', array_map(static fn (string $y): string => '`' . $y . '`', $liste));
}
if ($disAcik) {
    arsort($disAcik);
    $o[] = '';
    $o[] = '## Sitemap dışı taranan herkese açık yollar (en çok 30)';
    $o[] = '';
    foreach (array_slice($disAcik, 0, 30, true) as $y => $n) {
        $o[] = '- `' . $y . '`: ' . $n;
    }
}
$metin = implode("\n", $o) . "\n";
if (isset($secenek['cikti']) && $secenek['cikti'] !== false && $secenek['cikti'] !== '') {
    if (@file_put_contents((string) $secenek['cikti'], $metin) === false) {
        $hata('Çıktı yazılamadı: ' . $secenek['cikti']);
    }
    fwrite(STDERR, 'Yazıldı: ' . $secenek['cikti'] . "\n");
} else {
    echo $metin;
}
