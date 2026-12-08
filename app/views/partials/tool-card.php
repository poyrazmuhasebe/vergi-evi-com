<?php
/**
 * @var array $t
 * @var bool $ikon Simge kutusu yalnız ana sayfanın öne çıkan kartlarında; uzun listelerde aynı simgeler tekrar edip ayırt etmiyor.
 */
$ikon = !empty($ikon);
?>
<a class="tcard" href="<?= e(path('/araclar/' . $t['slug'])) ?>">
  <?php if ($ikon): ?><span class="ico-box"><?= icon($t['icon'] ?: 'calc') ?></span><?php endif; ?>
  <span>
    <h3><?= e($t['name']) ?></h3>
    <p><?= e($t['short_desc']) ?></p>
    <?php if ($t['status'] === 'planned'): ?><span class="badge">Hazırlanıyor</span><?php elseif ($t['status'] === 'beta'): ?><span class="badge badge-beta">Beta</span><?php endif; ?>
  </span>
</a>
