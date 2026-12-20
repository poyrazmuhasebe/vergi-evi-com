<?php
/** @var App\Core\View $this */
use App\Core\Takvim;
use App\Core\Theme;

$this->layout('layouts/main', ['seo' => $seo]);
$earsiv = App\Core\Tools::byModule('earsiv');
$toolCount = count(App\Core\Tools::active());
// Başlık altı hızlı bağlantılar (home_cipler): satır başına araç ya da kategori slug'ı, isteğe bağlı "|kısa etiket|simge"; pasif ya da
// bulunamayan slug atlanır. Liste boşsa öne çıkan ilk 4 araç. Tek satır: eski "Sık kullanılanlar" satırı ayrıca basılmaz.
$cipler = [];
foreach (preg_split('/\R/', setting('home_cipler')) ?: [] as $satir) {
    [$slug, $etiket, $simge] = array_map('trim', explode('|', $satir, 3)) + [1 => '', 2 => ''];
    $simge = preg_match('/^[a-z-]{2,30}$/', $simge) ? $simge : '';
    if ($slug === '') {
        continue;
    }
    $t = App\Core\Tools::bySlug($slug);
    if ($t && (int) $t['is_active'] === 1) {
        $cipler[] = ['href' => path('/araclar/' . $t['slug']), 'label' => $etiket ?: ($t['menu_label'] ?: $t['name']), 'icon' => $simge ?: ($t['icon'] ?: 'calc')];
        continue;
    }
    $k = $t ? null : App\Core\Tools::categoryBySlug($slug);
    if ($k && (int) $k['is_active'] === 1) {
        $cipler[] = ['href' => path('/kategori/' . $k['slug']), 'label' => $etiket ?: $k['name'], 'icon' => $simge ?: ($k['icon'] ?: 'calc')];
    }
}
if (!$cipler) {
    foreach (array_slice($featured ?? [], 0, 4) as $t) {
        $cipler[] = ['href' => path('/araclar/' . $t['slug']), 'label' => $t['menu_label'] ?: $t['name'], 'icon' => $t['icon'] ?: 'calc'];
    }
}
// Hero fotoğrafı CSS arka planıdır: tema (data-theme ya da sistem tercihi) ve ekran genişliği CSS'te seçilir, yalnız
// uygulanan kuralın görseli iner. Adresler ?v= sürümüyle burada CSS değişkeni olarak verilir; panelden yüklenen dosya her boyda.
$heroFoto = App\Core\Media::find('anasayfa-hero') !== null;
if ($heroFoto) {
    $hv = static fn (string $key, string $tema, string $boy): string => App\Core\Media::variantUrl($key, '-' . $tema . '-genis.webp', '-' . $tema . '-' . $boy . '.webp');
    [$koyuKey, $koyuTema] = App\Core\Media::find('anasayfa-hero_koyu') ? ['anasayfa-hero_koyu', 'gece'] : ['anasayfa-hero', 'gunduz'];
    $this->start('head');
    echo '<style>.hero-foto{--hf-gunduz-genis:url("' . e($hv('anasayfa-hero', 'gunduz', 'genis')) . '");--hf-gunduz-dar:url("' . e($hv('anasayfa-hero', 'gunduz', 'dar'))
        . '");--hf-gece-genis:url("' . e($hv($koyuKey, $koyuTema, 'genis')) . '");--hf-gece-dar:url("' . e($hv($koyuKey, $koyuTema, 'dar')) . '")}</style>' . "\n";
    $this->end();
}
?>
<?php if ($heroFoto): ?><div class="hero-foto"><?php endif; ?>
<section class="container hero<?= !empty($yaklasan) ? ' hero-yan' : '' ?>">
  <div>
    <h1><?= e(setting('home_h1', 'KDV, kıdem tazminatı ve maaş hesaplama, formülü ve dayanağıyla')) ?></h1>
    <?php if ($cipler): ?>
    <ul class="hero-cipler" aria-label="Sık aranan hesaplar">
      <?php foreach ($cipler as $c): ?><li><a href="<?= e($c['href']) ?>"><?= icon($c['icon']) ?><?= e($c['label']) ?></a></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if (setting('home_lead') !== ''): ?><p class="lead"><?= e(setting('home_lead')) ?></p><?php endif; ?>
    <?php if (setting('home_tanim') !== ''): ?><p class="home-tanim"><?= e(setting('home_tanim')) ?></p><?php endif; ?>
    <?= $this->insert('partials/arama-kutusu', ['sinif' => 'hero-search', 'ornek' => 'Araç veya konu ara', 'simgeli' => true]) ?>
    <div class="hero-cta">
      <?php if ($earsiv && (int) $earsiv['is_active'] === 1): ?><a class="btn btn-ghost" href="<?= e(path('/araclar/' . $earsiv['slug'])) ?>"><?= icon('invoice') ?> e-Arşiv fatura kes</a><?php endif; ?>
      <a class="more" href="<?= e(path('/araclar')) ?>">Tüm araçlar (<?= $toolCount ?>)</a>
    </div>
  </div>
  <?php if (!empty($yaklasan)): ?>
  <aside class="yaklasan" aria-labelledby="yaklasan-h">
    <?php if (App\Core\Media::find('anasayfa-takvim')): ?><?= App\Core\Media::imgSrcset('anasayfa-takvim', [560, 1120], ['class' => 'yaklasan-foto', 'alt' => '',
      'sizes' => '(min-width:1024px) 400px, (min-width:768px) calc(100vw - 64px), calc(100vw - 44px)', 'fetchpriority' => 'low']) ?><?php endif; ?>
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
<?php if ($heroFoto): ?></div><?php endif; ?>

<section class="container" aria-labelledby="facts-h">
  <div class="facts-band">
    <p class="facts-h"><strong id="facts-h">Güncel temel değerler</strong><span><?= e(setting('home_facts_not', 'Resmî kaynakta yayımlandıktan sonra güncellenir')) ?></span></p>
    <ul class="facts">
      <?php foreach (\App\Core\TemelDegerler::liste() as $f): ?>
      <li><b><?= e($f['deger']) ?></b><span><?= e($f['etiket']) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<?php if ($featured): ?>
<section class="container section">
  <div class="section-h"><h2>Sık kullanılan araçlar</h2><a href="<?= e(path('/araclar')) ?>">Tüm araçlar</a></div>
  <div class="grid grid-feat liste-sade"><?php foreach (array_slice($featured, 0, 9) as $t): ?><?= $this->insert('partials/tool-card', ['t' => $t, 'karo' => true]) ?><?php endforeach; ?></div>
</section>
<?php endif; ?>

<section class="section section-alt">
  <div class="container">
    <div class="section-h"><h2>Kategoriler</h2></div>
    <div class="grid liste-sade">
      <?php foreach ($groups as $g): $c = $g['category']; $cFoto = App\Core\Media::find('kategori-' . $c['slug']) !== null; ?>
        <a class="ccard<?= $cFoto ? ' ccard-fotolu' : '' ?>" href="<?= e(path('/kategori/' . $c['slug'])) ?>">
          <?php if ($cFoto): ?><?= App\Core\Media::imgSrcset('kategori-' . $c['slug'], [320, 480], ['class' => 'ccard-foto', 'alt' => '', 'sizes' => '(min-width:1024px) 112px, 72px']) ?>
          <?php else: ?><span class="ico-box"><?= icon($c['icon'] ?: 'calc') ?></span><?php endif; ?>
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
  </div>
</section>
