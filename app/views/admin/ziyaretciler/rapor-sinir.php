<?php
/**
 * PDF rapor hız sınırı aşıldı (RaporController; HTTP 429). Değişkenler: $geri (formun bulunduğu sayfa), $sinir (dakikadaki en çok indirme).
 * @var App\Core\View $this
 */
$this->layout('layouts/admin', ['title' => 'Çok fazla rapor isteği', 'active' => '']);
?>
<div class="page-head"><h1>Çok fazla rapor isteği</h1></div>
<div class="alert alert-warning" role="alert">Bir dakika içinde en çok <?= (int) $sinir ?> PDF rapor indirilebilir. Lütfen bir dakika bekleyip yeniden deneyin.</div>
<p><a class="btn btn-ghost" href="<?= e($geri) ?>">PDF rapor formuna dön</a></p>
