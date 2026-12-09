<?php
declare(strict_types=1);

/**
 * Web sunucusunun hız sınırı reddinde sunduğu statik Türkçe 429 sayfası (assets/hata/429.html):
 * PHP'ye gitmeden sunulduğu için kendi başına geçerli olmalı — UTF-8, Türkçe, noindex, satır içi betik/olay niteliği/stil yok,
 * yalnız site içi ve var olan dosyalara bağlantı, küçük; metni uygulamanın 429 sayfasıyla tutarlı.
 * dev/test-araclar.php yükler ($eq).
 */

$hsKok = dirname(__DIR__, 2);
$hsYol = $hsKok . '/assets/hata/429.html';
$hsHtml = is_file($hsYol) ? (string) file_get_contents($hsYol) : '';
$eq('429 statik sayfa: dosya var, UTF-8, BOM yok, küçük', [$hsHtml !== '', mb_check_encoding($hsHtml, 'UTF-8'), !str_starts_with($hsHtml, "\xEF\xBB\xBF"), strlen($hsHtml) < 8192],
    [true, true, true, true]);
$eq('429 statik sayfa: belge iskeleti', [
    str_starts_with($hsHtml, '<!doctype html>'), str_contains($hsHtml, '<html lang="tr">'), str_contains($hsHtml, '<meta charset="utf-8">'),
    str_contains($hsHtml, 'name="viewport"'), (bool) preg_match('~<meta name="robots" content="noindex[^"]*">~', $hsHtml),
], [true, true, true, true, true]);
$eq('429 statik sayfa: satır içi betik, olay niteliği, stil ve javascript: yok', [
    (bool) preg_match('~<script\b~i', $hsHtml), (bool) preg_match('~\son[a-z]+\s*=~i', $hsHtml), (bool) preg_match('~<style\b|\sstyle\s*=~i', $hsHtml),
    stripos($hsHtml, 'javascript:') !== false,
], [false, false, false, false]);

// Bağlantılar: yalnız kök göreli; statik dosyalar diskte var; dış adres yok
preg_match_all('~\s(?:href|src)="([^"]*)"~', $hsHtml, $hsM);
$hsDis = array_values(array_filter($hsM[1], static fn ($u) => !str_starts_with($u, '/') && !str_starts_with($u, '#') || str_starts_with($u, '//')));
$hsEksik = array_values(array_filter($hsM[1], static fn ($u) => preg_match('~\.(css|svg|ico|png|woff2)$~', $u) && !is_file($hsKok . $u)));
$eq('429 statik sayfa: bağlantılar site içi ve dosyalar mevcut', [$hsDis, $hsEksik, in_array('/assets/css/main.css', $hsM[1], true)], [[], [], true]);

// Görünüm ve metin uygulamanın 429 sayfasıyla tutarlı
$hsPhp = (string) file_get_contents($hsKok . '/app/views/pages/429.php');
$hsSiniflar = ['err-page', 'err-code', 'chips', 'chip'];
$eq('429 statik sayfa: uygulama sayfasıyla aynı bileşenler ve başlıklar', [
    array_values(array_filter($hsSiniflar, static fn ($c) => !str_contains($hsHtml, 'class="' . $c . '"') || !str_contains($hsPhp, 'class="' . $c . '"'))),
    str_contains($hsHtml, '>Hata 429<'), str_contains($hsHtml, '<h1>Çok fazla istek</h1>'), str_contains($hsHtml, '<title>Çok fazla istek | Site Adı</title>'),
    substr_count($hsHtml, '<h1'), str_contains($hsHtml, 'Muhasebe Araçları'),
], [[], true, true, true, 1, false]);
$hsMetin = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) preg_replace('~<head>.*</head>~s', '', $hsHtml))));
$eq('429 statik sayfa: ne olduğunu ve ne yapılacağını söyler', [str_contains($hsMetin, 'Kısa sürede çok fazla istek'), str_contains($hsMetin, 'yeniden')], [true, true]);
