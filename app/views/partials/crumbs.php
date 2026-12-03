<?php /** @var App\Core\Seo $seo */ if (!empty($seo->breadcrumbs)): ?>
<nav class="crumbs" aria-label="Sayfa konumu"><ol>
<?php $n = count($seo->breadcrumbs); foreach ($seo->breadcrumbs as $i => [$name, $p]): ?>
  <li><?php if ($i < $n - 1): ?><a href="<?= e(path($p)) ?>"><?= e($name) ?></a><?php else: ?><span aria-current="page"><?= e($name) ?></span><?php endif; ?></li>
<?php endforeach; ?>
</ol></nav>
<?php endif; ?>
