<?php
/**
 * Masaüstü kategorili mega menü (Araçlar ve kategorili bölümler — ör. Oranlar). layouts/main.php'den eklenir.
 * @var array  $item  üst menü öğesi (label, url, _current)
 * @var string $pid   panel kimliği (aria-controls)
 * @var array  $cols  [['name', 'href', 'links' => [['href', 'label', 'current']], 'more' => null|['href', 'label']]]
 * @var array  $all   alt bağlantı ['href', 'label', 'current']
 * Sütun sayısı: kategoriler eşit satırlara bölünür (geniş ekranda en çok 5, 1024–1199 px'te en çok 4 sütun).
 */
use App\Core\Menu;

$nCols = max(1, count($cols));
$megaCols = (int) ceil($nCols / (int) ceil($nCols / 5));
$megaColsMd = (int) ceil($nCols / (int) ceil($nCols / 4));
?>
        <li class="dd dd-mega<?= $item['_current'] ? ' is-current' : '' ?>" data-dd>
          <a class="nav-link" href="<?= e(Menu::href($item)) ?>" data-dd-trigger aria-controls="<?= e($pid) ?>"><?= e($item['label']) ?> <?= icon('chevron-down', 'ico caret') ?></a>
          <div class="dd-panel mega" id="<?= e($pid) ?>" style="--mega-cols:<?= $megaCols ?>;--mega-cols-md:<?= $megaColsMd ?>">
            <?php foreach ($cols as $c): ?>
            <div class="mega-col">
              <p class="mega-h"><a href="<?= e($c['href']) ?>"><?= e($c['name']) ?></a></p>
              <ul>
                <?php foreach ($c['links'] as $l): ?><li><a href="<?= e($l['href']) ?>"<?= $l['current'] ? ' aria-current="page"' : '' ?>><?= e($l['label']) ?></a></li><?php endforeach; ?><?php if ($c['more']): ?>
                <li class="mega-more"><a href="<?= e($c['more']['href']) ?>"><?= e($c['more']['label']) ?></a></li><?php endif; ?>

              </ul>
            </div>
            <?php endforeach; ?>
            <a class="all" href="<?= e($all['href']) ?>"<?= $all['current'] ? ' aria-current="page"' : '' ?>><?= e($all['label']) ?> →</a>
          </div>
        </li>
