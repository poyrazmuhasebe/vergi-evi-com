<?php /** @var array $t */ ?>
<a class="tcard" href="<?= e(path('/araclar/' . $t['slug'])) ?>">
  <span class="ico-box"><?= icon($t['icon'] ?: 'calc') ?></span>
  <span>
    <h3><?= e($t['name']) ?></h3>
    <p><?= e($t['short_desc']) ?></p>
    <?php if ($t['status'] === 'planned'): ?><span class="badge">Hazırlanıyor</span><?php elseif ($t['status'] === 'beta'): ?><span class="badge badge-beta">Beta</span><?php endif; ?>
  </span>
</a>
