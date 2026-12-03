<?php /** @var App\Core\View $this */ $this->layout('layouts/main', ['seo' => $seo]); $groups ??= []; $featured ??= []; $board ??= [];
/* /oranlar gösterge paneli (docs/planlar/hub-tasarimlari.md): üstte öne çıkan canlı değer kartları (pages.is_featured + card_value),
   Parametre Merkezi girişi, kategori çipleri, kategoriler (h2 id = menü çapası) ve her sayfa için kompakt kart (h3 başlık, kart değeri
   ya da özet, güncellenme tarihi). Kartın tamamı tıklanır (başlık bağlantısı ::after ile kartı kaplar; tek bağlantı, tek sekme durağı). */
$dt = static fn (?string $d): string => $d ? '<time datetime="' . e(date('Y-m-d', (int) strtotime($d))) . '">' . e(tr_date($d)) . '</time>' : '';
?>
<div class="container">
  <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
  <header class="section-head">
    <h1><?= e($title) ?></h1>
    <p class="lead"><?= e($desc) ?></p>
  </header>
  <?php if (!$pages): ?>
    <p class="muted">Bu bölümde henüz yayımlanmış sayfa yok.</p>
  <?php else: ?>
  <?php if ($board): ?>
  <section class="rb" aria-labelledby="rb-h">
    <div class="rb-head"><h2 id="rb-h" class="rb-h">Güncel değerler</h2><p class="rb-h-sub">Bugün yürürlükteki değerler; hesaplama araçlarının kullandığı parametrelerden okunur.</p></div>
    <ul class="rb-grid rb-n<?= count($board) ?>">
      <?php foreach ($board as $b): $c = $b['card']; ?>
      <li><a class="rb-card" href="<?= e(path($b['path'])) ?>">
        <span class="rb-label"><?= e($c['label'] !== '' ? $c['label'] : ($b['card_title'] ?? $b['title'])) ?></span>
        <span class="rb-value num"><?= e($c['value']) ?></span>
        <?php if ($c['note'] !== ''): ?><span class="rb-note"><?= e($c['note']) ?></span><?php endif; ?>
        <?php if ($b['date']): ?><span class="rb-date">Güncellendi: <?= $dt($b['date']) ?></span><?php endif; ?>
      </a></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
  <?php foreach ($featured as $f): /* menüde gizli giriş sayfası (ör. parametre merkezi): kategorilerin üstünde belirgin kart */ ?>
  <a class="ccard sec-feature" href="<?= e(path($f['path'])) ?>">
    <span class="ico-box" aria-hidden="true"><?= icon('layers') ?></span>
    <span class="ccard-body"><strong class="sec-feature-h"><?= e($f['label']) ?></strong><?php if ($f['tail'] !== ''): ?><span class="sec-feature-t">: <?= e($f['tail']) ?></span><?php endif; ?>
      <span class="sec-feature-d"><?= e($f['summary']) ?></span></span>
    <span class="sec-feature-go" aria-hidden="true">→</span>
  </a>
  <?php endforeach; ?>
  <?php $list = $groups ?: [['slug' => '', 'name' => '', 'pages' => $pages]]; ?>
  <?php if ($groups): ?>
  <nav aria-label="Kategoriler"><ul class="chips"><?php foreach ($groups as $g): ?><li><a class="chip" href="#<?= e($g['slug']) ?>"><?= e($g['name']) ?> <span class="chip-n">(<?= count($g['pages']) ?>)</span></a></li><?php endforeach; ?></ul></nav>
  <?php endif; ?>
  <?php foreach ($list as $g): ?>
  <?php if ($g['slug'] !== ''): ?><section class="sec-group" aria-labelledby="<?= e($g['slug']) ?>">
    <h2 id="<?= e($g['slug']) ?>"><?= e($g['name']) ?></h2><?php endif; ?>
    <ul class="rate-list">
      <?php foreach ($g['pages'] as $p): $c = $p['card'] ?? null; ?>
      <li class="rcard<?= $c ? ' has-v' : '' ?>">
        <?= $g['slug'] !== '' ? '<h3' : '<h2' ?> class="rcard-h"><a href="<?= e(path($p['path'])) ?>"><?= e($p['card_title'] ?? $p['title']) ?></a><?= $g['slug'] !== '' ? '</h3>' : '</h2>' ?>
        <?php if ($c): ?>
        <p class="rcard-v<?= $c['numeric'] ? '' : ' is-text' ?>"><strong class="num"><?= e($c['value']) ?></strong><?php if ($c['note'] !== ''): ?> <span><?= e($c['note']) ?></span><?php endif; ?></p>
        <?php else: ?>
        <p class="rcard-s"><?= e($p['summary']) ?></p>
        <?php endif; ?>
        <?php if (!empty($p['date'])): ?><p class="rcard-d">Güncellendi: <?= $dt($p['date']) ?></p><?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
  <?php if ($g['slug'] !== ''): ?></section><?php endif; ?>
  <?php endforeach; ?>
  <?php endif; ?>
</div>
