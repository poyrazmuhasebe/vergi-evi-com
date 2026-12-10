<?php
/*
 * Hava durumuna göre statik arka plan (yalnız layouts/main; durum App\Core\Hava\ArkaPlan::sayfa, <html data-hava data-vakit>).
 * Kapsam dışında ($arkaPlan null) hiçbir şey basılmaz. Gövdenin sonunda: stil dosyası içerikten sonra geldiği için ilk boyamayı
 * bekletmez; kapsayıcı görünüm alanına sabit (fixed) olduğundan yerleşimi kaydırmaz. Katmanlar yalnız süs: ekran okuyucudan gizli.
 * Görseller CSS maskesi (renk CSS'ten); yalnız bu hava için gereken katmanlar basılır, diğer görseller indirilmez.
 * Panelden değiştirilmiş görsel için tek bir <style> bloğu: gövdede style niteliği kullanılmaz.
 */
if (empty($arkaPlan)) {
    return;
}
$apOzel = App\Core\Hava\ArkaPlan::ozelGorseller();
?>
<link rel="stylesheet" href="<?= e(asset('css/arka-plan.css')) ?>">
<?php if ($apOzel): ?>
<style><?= '.arka-plan{' . implode('', array_map(static fn ($k, $u) => $k . ':url("' . str_replace(['"', '\\', '<', "\n"], ['%22', '%5C', '%3C', ''], $u) . '");', array_keys($apOzel), $apOzel)) . '}' ?></style>
<?php endif; ?>
<div class="arka-plan" aria-hidden="true"><?php foreach (App\Core\Hava\ArkaPlan::katmanlar($arkaPlan['hava'], $arkaPlan['vakit']) as $k): ?><span class="ap-<?= str_replace(' ', ' ap-', $k) ?>"><i></i></span><?php endforeach; ?></div>
