<?php
/** @var App\Core\View $this */
/*
 * /haberler (HaberController::index): resmî kurum haber ve duyurularının başlık + bağlantı listesi.
 * Kurum süzgeci çip bağlantılarıdır (JS'siz); kaynağın notu (ör. TBMM: kabul tarihi yürürlük değildir) her kaydının başlığı altında; bağlantı yalnız https + gov.tr adresine basılır (Duyurular::guvenliUrl; veri katmanı da süzer, görünüm ayrıca doğrular).
 */
use App\Controllers\HaberController as DC;
use App\Core\Duyurular;

$this->layout('layouts/main', ['seo' => $seo]);
$kurumAdi = $kaynak !== '' ? (string) $kaynaklar[$kaynak]['ad'] : '';
$notBulundu = false;
$notBelirsiz = false;
?>
<div class="container">
  <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
  <?php $bant = \App\Core\PageImages::banner('genel', 'haberler', 'list'); ?>
  <header class="section-head liste-bas<?= $bant !== '' ? ' has-bant liste-bant' : '' ?>"><?= $bant ?><div>
    <h1>Resmî kurum haberleri ve duyuruları</h1>
    <p class="lead">Asıl metin ve bağlayıcı hâli kurumun sitesindedir; burada yalnız başlık, tarih ve kurumun sayfasına bağlantı yer alır.
    Liste her gece şu kurumların kendi sitelerinden (gov.tr) derlenir: <?= e($kurumlarTam ?? '') ?>.</p>
  </div></header>

  <?php if (!empty($kartlar)): ?>
  <aside class="rdy-kartlar" aria-label="Kurumların kendi duyuru sayfaları">
    <?php foreach ($kartlar as $kt): ?>
    <section class="rdy-kart" aria-labelledby="rdy-kart-<?= e($kt['kod']) ?>">
      <h2 class="rdy-kart-ad" id="rdy-kart-<?= e($kt['kod']) ?>"><?= e($kt['kurum']) ?></h2>
      <p class="rdy-kart-metin"><?= e($kt['metin']) ?></p>
      <p class="rdy-kart-git"><a href="<?= e($kt['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($kt['baglanti']) ?><?= icon('external', 'ico rdy-dis') ?><span class="sr-only"> (dış bağlantı, kurumun sitesi yeni sekmede açılır)</span></a></p>
    </section>
    <?php endforeach; ?>
  </aside>
  <?php endif; ?>

  <?php if (count($kaynaklar) > 1): ?>
  <nav aria-label="Kuruma göre süz"><ul class="chips">
    <li><a class="chip" href="<?= e(path('/haberler')) ?>"<?= $kaynak === '' ? ' aria-current="page"' : '' ?>>Tüm kurumlar</a></li>
    <?php foreach ($kaynaklar as $k => $kd): ?><li><a class="chip" href="<?= e(path(DC::adres((string) $k, 1))) ?>"<?= $kaynak === (string) $k ? ' aria-current="page"' : '' ?><?= $kd['kurum'] !== $kd['ad'] ? ' title="' . e($kd['kurum']) . '"' : '' ?>><?= e($kd['ad']) ?></a></li><?php endforeach; ?>
  </ul></nav>
  <?php endif; ?>

  <?php if (!$kayitlar): ?>
    <p class="muted rdy-bos"><?= $kaynak !== ''
        ? e($kurumAdi . ' için henüz toplanmış haber ya da duyuru yok.') . ' <a href="' . e(path('/haberler')) . '">Tüm kurumların listesine dönün.</a>'
        : 'Henüz toplanmış haber ya da duyuru yok. Liste her gece resmî kurum sitelerinden güncellenir.' ?></p>
  <?php else: ?>
  <p class="rdy-sayi"><?= e(($kaynak !== '' ? $kurumAdi . ': ' : '') . $toplam . ' kayıt' . ($toplamSayfa > 1 ? ' · Sayfa ' . $sayfa . ' / ' . $toplamSayfa : '')) ?></p>
  <ol class="rdy-liste">
    <?php foreach ($kayitlar as $r):
        $t = DC::tarih($r);
        $href = Duyurular::guvenliUrl((string) ($r['url'] ?? ''));
        $k = (string) ($r['kaynak'] ?? '');
        $baslik = (string) ($r['baslik'] ?? ''); ?>
    <li class="rdy-kayit">
      <p class="rdy-meta">
        <?php if ($t && $t['belirtilmemis']): $notBelirsiz = true; ?><span class="rdy-tarih rdy-tahmini">Tarih belirtilmemiş</span>
        <?php elseif ($t): ?><span class="rdy-tarih"><time datetime="<?= e($t['tarih']) ?>"><?= e(tr_date($t['tarih'])) ?></time><?php if ($t['bulundu']): $notBulundu = true; ?> <span class="rdy-tahmini">(bulunduğu gün)</span><?php endif; ?></span><?php endif; ?>
        <span class="rd-topic"><?= e((string) ($kaynaklar[$k]['ad'] ?? ($r['kaynak_adi'] ?? $k))) ?></span>
      </p>
      <h2 class="rdy-baslik"><?php if ($href !== null): ?><a href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer"><?= e($baslik) ?><?= icon('external', 'ico rdy-dis') ?><span class="sr-only"> (kurumun sitesinde, yeni sekmede açılır)</span></a><?php else: ?><?= e($baslik) ?><?php endif; ?></h2>
      <?php if (($kaynaklar[$k]['not'] ?? '') !== ''): ?><p class="rdy-kayit-not"><?= e((string) $kaynaklar[$k]['not']) ?></p><?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>

  <?php if ($toplamSayfa > 1): ?>
  <nav class="sr-pager" aria-label="Haber sayfaları">
    <?php if ($sayfa > 1): ?><a href="<?= e(path(DC::adres($kaynak, $sayfa - 1))) ?>" rel="prev">← Önceki</a><?php else: ?><span aria-hidden="true">← Önceki</span><?php endif; ?>
    <span class="sr-pager-n">Sayfa <?= (int) $sayfa ?> / <?= (int) $toplamSayfa ?></span>
    <?php if ($sayfa < $toplamSayfa): ?><a href="<?= e(path(DC::adres($kaynak, $sayfa + 1))) ?>" rel="next">Sonraki →</a><?php else: ?><span aria-hidden="true">Sonraki →</span><?php endif; ?>
  </nav>
  <?php endif; ?>

  <?php if (!empty($notBulundu)): ?><p class="muted rdy-not">"Bulunduğu gün": kurumun sayfasında yayım tarihi yok; duyurunun bu listeye girdiği gün gösterilir.</p><?php endif; ?>
  <?php if (!empty($notBelirsiz)): ?><p class="muted rdy-not">"Tarih belirtilmemiş": liste ilk kurulduğunda kurumun sayfasında zaten duran, yayım tarihi bilinmeyen duyurular; en sonda gösterilir.</p><?php endif; ?>
  <p class="muted rdy-not">Site Adı resmî kurum değildir; başlıklar kurum sitelerinden olduğu gibi alınır. Süre, oran ve uygulama için duyurunun kendisini ve ilgili mevzuatı esas alın.</p>
</div>
