<?php
/*
 * Beklenmeyen hata sayfası (bootstrap.php istisna işleyicisi; veritabanı/görünüm katmanı çalışmıyor olabilir).
 * Renkler main.css tokenlarından gelir (sabit renk yok); yardımcılar çalışmazsa kök göreli yollara düşer.
 */
$css = '/assets/css/main.css';
$home = '/';
try {
    $css = asset('css/main.css');
    $home = path('/');
} catch (Throwable $e) {
    // yok say: varsayılan yollar
}
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Geçici hata</title>
<link rel="stylesheet" href="<?= htmlspecialchars($css, ENT_QUOTES, 'UTF-8') ?>"></head>
<body><main class="container section"><div class="card err-page"><p class="err-code">Hata 500</p><h1>Geçici bir sorun oluştu</h1><p>İsteğiniz şu an işlenemedi. Birkaç dakika sonra tekrar deneyin.</p><p><a class="btn btn-primary" href="<?= htmlspecialchars($home, ENT_QUOTES, 'UTF-8') ?>">Ana sayfaya dön</a></p></div></main></body></html>
