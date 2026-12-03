<?php
/**
 * Mobil menüde kategorili bölüm (Araçlar ve kategorili bölümler — ör. Oranlar). Veri biçimi partials/mega-menu.php ile aynı.
 * İki seviyeli akordeon: bölüm başlığı (details.mnav-sec) → kategori (details.mnav-sub) → bağlantılar. Kaynaklar gibi düz
 * bölümlerle aynı davranış (layouts/main.php): varsayılan kapalı; bulunulan sayfanın bölümü ve kategorisi açık gelir.
 * "Tüm … (N)" bağlantısı bölümün içinde, kategorilerin altında. JS gerekmez (yerel details/summary; genişletilmiş durum
 * ekran okuyucuya tarayıcıdan bildirilir).
 * @var array $item  üst menü öğesi (label, _current)
 * @var array $cols  [['name', 'href', 'current' => ?bool, 'links' => [['href', 'label', 'current']], 'more' => null|['href', 'label']]]
 * @var array $all   alt bağlantı ['href', 'label', 'current']
 */
$subOpen = static fn (array $c): bool => !empty($c['current']) || (bool) array_filter(array_column($c['links'], 'current'));
$secOpen = !empty($item['_current']) || $all['current'] || (bool) array_filter(array_map($subOpen, $cols));
?>
      <details class="mnav-sec"<?= $secOpen ? ' open' : '' ?>><summary><?= e($item['label']) ?></summary>
      <?php foreach ($cols as $c): ?>
      <details class="mnav-sub"<?= $subOpen($c) ? ' open' : '' ?>><summary><?= e($c['name']) ?></summary>
        <ul><?php foreach ($c['links'] as $l): ?><li><a href="<?= e($l['href']) ?>"<?= $l['current'] ? ' aria-current="page"' : '' ?>><?= e($l['label']) ?></a></li><?php endforeach; ?><?php if ($c['more']): ?>
          <li><a href="<?= e($c['more']['href']) ?>"<?= !empty($c['current']) ? ' aria-current="page"' : '' ?>><strong><?= e($c['more']['label']) ?></strong></a></li><?php endif; ?></ul>
      </details>
      <?php endforeach; ?>
      <a class="mnav-link mnav-all" href="<?= e($all['href']) ?>"<?= $all['current'] ? ' aria-current="page"' : '' ?>><?= e($all['label']) ?></a>
      </details>
