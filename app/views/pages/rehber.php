<?php /** @var App\Core\View $this */ $this->layout('layouts/main', ['seo' => $seo]);
/* /rehber okuma listesi: öne çıkan büyük kart + liste (konu etiketi, okuma süresi, güncellenme).
   Konu çipleri yalnız ≥2 yazılı konularda (?konu=), ?sayfa=N sayfalama (PageController::readingList). Kartın tamamı tıklanır
   (başlık bağlantısı ::after ile kaplar; tek bağlantı). */
$dt = static fn (?string $d): string => $d ? '<time datetime="' . e(date('Y-m-d', (int) strtotime($d))) . '">' . e(tr_date($d)) . '</time>' : '';
$meta = static function (array $p, bool $topic = true) use ($dt): string {
    $out = [];
    if ($topic && $p['topic']) {
        $out[] = '<span class="rd-topic">' . e($p['topic']['name']) . '</span>';
    }
    $out[] = '<span>' . (int) $p['minutes'] . ' dk okuma</span>';
    if ($p['date']) {
        $out[] = '<span>Güncellendi: ' . $dt($p['date']) . '</span>';
    }
    return implode('', $out);
};
?>
<div class="container">
  <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
  <?php $bant = \App\Core\PageImages::banner('genel', 'rehber', 'list'); ?>
  <header class="section-head liste-bas<?= $bant !== '' ? ' has-bant liste-bant' : '' ?>"><?= $bant ?><div>
    <h1><?= e($konu !== '' ? $konuAdi . ' rehberleri' : $title) ?></h1>
    <p class="lead"><?= e($desc) ?></p>
  </div></header>
  <?php if ($total === 0): ?>
    <p class="muted">Bu bölümde henüz yayımlanmış sayfa yok.</p>
  <?php else: ?>
  <?php if ($chips): ?>
  <nav aria-label="Konular"><ul class="chips">
    <li><a class="chip" href="<?= e(path('/rehber')) ?>"<?= $konu === '' ? ' aria-current="page"' : '' ?>>Tümü <span class="chip-n">(<?= (int) $total ?>)</span></a></li>
    <?php foreach ($chips as $c): ?><li><a class="chip" href="<?= e(path($url($c['slug'], 1))) ?>"<?= $konu === $c['slug'] ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?> <span class="chip-n">(<?= (int) $c['count'] ?>)</span></a></li><?php endforeach; ?>
  </ul></nav>
  <?php endif; ?>
  <?php if ($hero): ?>
  <article class="rd-hero">
    <p class="rd-eyebrow">Öne çıkan rehber<?php if ($hero['topic']): ?> · <span class="rd-topic"><?= e($hero['topic']['name']) ?></span><?php endif; ?></p>
    <h2 class="rd-hero-h"><a href="<?= e(path($hero['path'])) ?>"><?= e($hero['title']) ?></a></h2>
    <p class="rd-hero-s"><?= e($hero['summary']) ?></p>
    <p class="rd-meta"><?= $meta($hero, false) ?><span class="rd-go" aria-hidden="true">Rehberi oku</span></p>
  </article>
  <?php endif; ?>
  <?php if ($list): ?>
  <section class="rd-sec" aria-labelledby="rd-h">
    <h2 id="rd-h" class="rd-h"><?= $konu !== '' ? e($konuAdi) : ($hero ? 'Diğer rehberler' : 'Tüm rehberler') ?></h2>
    <ul class="rd-list">
      <?php foreach ($list as $p): ?>
      <li class="rd-item">
        <h3 class="rd-item-h"><a href="<?= e(path($p['path'])) ?>"><?= e($p['title']) ?></a></h3>
        <p class="rd-item-s"><?= e($p['summary']) ?></p>
        <p class="rd-meta"><?= $meta($p, $konu === '') ?></p>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
  <?php if ($sayfaSayisi > 1): ?>
  <nav class="sr-pager" aria-label="Rehber sayfaları">
    <?php if ($sayfa > 1): ?><a href="<?= e(path($url($konu, $sayfa - 1))) ?>" rel="prev">← Önceki</a><?php else: ?><span aria-hidden="true">← Önceki</span><?php endif; ?>
    <span class="sr-pager-n">Sayfa <?= (int) $sayfa ?> / <?= (int) $sayfaSayisi ?></span>
    <?php if ($sayfa < $sayfaSayisi): ?><a href="<?= e(path($url($konu, $sayfa + 1))) ?>" rel="next">Sonraki →</a><?php else: ?><span aria-hidden="true">Sonraki →</span><?php endif; ?>
  </nav>
  <?php endif; ?>
  <?php if ($konu !== ''): ?><p><a href="<?= e(path('/rehber')) ?>">← Tüm rehberler</a></p><?php endif; ?>
  <?php endif; ?>
</div>
