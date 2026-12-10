<?php
/** @var App\Core\View $this */
use App\Core\Takvim;
use App\Core\Theme;

$this->layout('layouts/main', ['seo' => $seo]);
$earsiv = App\Core\Tools::byModule('earsiv');
$toolCount = count(App\Core\Tools::active());
// Hızlı erişim: öne çıkan ilk 4 aracın kısa adı (menü etiketi) — arama kutusunun hemen altında.
$quick = array_slice($featured ?? [], 0, 4);
?>
<section class="container hero<?= !empty($yaklasan) ? ' hero-yan' : '' ?>">
  <div>
    <h1><?= e(setting('home_h1', 'KDV, kıdem tazminatı ve maaş hesaplama, formülü ve dayanağıyla')) ?></h1>
    <p class="lead"><?= e(setting('home_lead', 'Tevkifat, stopaj, gecikme zammı, amortisman ve harç hesapları da var; üyelik gerekmez.')) ?></p>
    <?php if (setting('home_tanim') !== ''): ?><p class="home-tanim"><?= e(setting('home_tanim')) ?></p><?php endif; ?>
    <?= $this->insert('partials/arama-kutusu', ['sinif' => 'hero-search', 'ornek' => 'Araç veya konu ara', 'simgeli' => true]) ?>
    <?php if ($quick): ?>
    <p class="hero-quick"><span class="hero-quick-h">Sık kullanılanlar:</span>
      <?php foreach ($quick as $i => $t): ?><?= $i ? ', ' : '' ?><a href="<?= e(path('/araclar/' . $t['slug'])) ?>"><?= e($t['menu_label'] ?: $t['name']) ?></a><?php endforeach; ?>
    </p>
    <?php endif; ?>
    <div class="hero-cta">
      <?php if ($earsiv && (int) $earsiv['is_active'] === 1): ?><a class="btn btn-ghost" href="<?= e(path('/araclar/' . $earsiv['slug'])) ?>"><?= icon('invoice') ?> e-Arşiv fatura kes</a><?php endif; ?>
      <a class="more" href="<?= e(path('/araclar')) ?>">Tüm araçlar (<?= $toolCount ?>)</a>
    </div>
  </div>
  <?php if (!empty($yaklasan)): ?>
  <aside class="yaklasan" aria-labelledby="yaklasan-h">
    <h2 id="yaklasan-h">Yaklaşan son günler</h2>
    <ol>
      <?php foreach ($yaklasan as $r): $d = new DateTimeImmutable((string) $r['tarih']); ?>
      <li><a href="<?= e(path('/beyanname-takvimi') . '#t-' . (int) $r['id']) ?>">
        <time class="yk-tarih" datetime="<?= e($d->format('Y-m-d')) ?>"><b><?= (int) $d->format('j') ?> <?= e(Takvim::AYLAR[(int) $d->format('n')]) ?></b><span><?= e(Takvim::gunAdi($d)) ?></span></time>
        <span><span class="yk-ad"><?= e($r['baslik']) ?></span><span class="yk-kalan"><?= e(Takvim::kalanMetni((string) $r['tarih'], $bugun)) ?></span></span>
      </a></li>
      <?php endforeach; ?>
    </ol>
    <p class="yaklasan-tum"><a href="<?= e(path('/beyanname-takvimi')) ?>">Beyanname takviminin tamamı</a></p>
  </aside>
  <?php endif; ?>
</section>

<section class="container" aria-labelledby="facts-h">
  <div class="facts-band">
    <p class="facts-h"><strong id="facts-h">Güncel temel değerler</strong><span><?= e(setting('home_facts_not', 'Resmî kaynakta yayımlandıktan sonra güncellenir')) ?></span></p>
    <ul class="facts">
      <li><b><?= e(setting('fact_1_value', '33.030,00 TL')) ?></b><span><?= e(setting('fact_1_label', '2026 brüt asgari ücret')) ?></span></li>
      <li><b><?= e(setting('fact_2_value', '%3,2')) ?></b><span><?= e(setting('fact_2_label', 'Aylık gecikme zammı oranı')) ?></span></li>
      <li><b><?= e(setting('fact_3_value', '64.948,77 TL')) ?></b><span><?= e(setting('fact_3_label', 'Kıdem tazminatı tavanı (Ocak–Haziran 2026)')) ?></span></li>
      <li><b><?= e(setting('fact_4_value', '297.270,00 TL')) ?></b><span><?= e(setting('fact_4_label', 'SGK prime esas kazanç üst sınırı')) ?></span></li>
    </ul>
  </div>
</section>

<?php if ($featured): ?>
<section class="container section">
  <div class="section-h"><h2>Sık kullanılan araçlar</h2><a href="<?= e(path('/araclar')) ?>">Tüm araçlar</a></div>
  <div class="grid grid-feat liste-sade"><?php foreach (array_slice($featured, 0, 9) as $t): ?><?= $this->insert('partials/tool-card', ['t' => $t, 'ikon' => true]) ?><?php endforeach; ?></div>
</section>
<?php endif; ?>

<section class="section section-alt">
  <div class="container">
    <div class="section-h"><h2>Kategoriler</h2></div>
    <div class="grid liste-sade">
      <?php foreach ($groups as $g): $c = $g['category']; ?>
        <a class="ccard" href="<?= e(path('/kategori/' . $c['slug'])) ?>">
          <span class="ico-box"><?= icon($c['icon'] ?: 'calc') ?></span>
          <span class="ccard-body"><h3><?= e($c['name']) ?></h3><p><?= e($c['short_desc']) ?></p></span>
          <span class="ccard-n"><?= count($g['tools']) ?> araç</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="container section">
  <div class="trust">
    <div class="prose">
      <h2 class="mt-0"><?= e(setting('home_trust_title', 'Hesaplar nasıl hazırlanıyor?')) ?></h2>
      <?= safe_html(setting('home_trust_html', '<p>Her araç ilgili kanun ve tebliğdeki formülle hesap yapar; kullanılan oran ve tutarlar sayfada açıkça yazılır. Oranlar Resmî Gazete\'de yayımlandığı gün güncellenir ve her sayfada son güncelleme tarihi görünür.</p><p>Hesaplamalar tarayıcınızda yapılır, girdiğiniz tutarlar kaydedilmez. e-Arşiv aracında GİB şifreniz sunucuda saklanmaz; yalnızca oturum süresince kullanılır.</p>')) ?>
    </div>
    <div class="trust-art"><?= Theme::img('illus-trust') ?></div>
  </div>
</section>
