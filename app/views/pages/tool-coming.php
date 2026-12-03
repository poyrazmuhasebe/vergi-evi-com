<?php /** @var App\Core\View $this */ $this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related')); $this->start('tool'); ?>
<div class="card coming">
  <?= App\Core\Theme::img('illus-coming', ['alt' => '']) ?>
  <h2 class="mt-0">Bu araç hazırlanıyor</h2>
  <p class="muted">Hesaplama formülü ve güncel oranlar kontrol edildikten sonra yayına alınacak. Bu sırada diğer araçlarımızı kullanabilirsiniz.</p>
  <a class="btn btn-primary" href="<?= e(path('/araclar')) ?>">Tüm araçlar</a>
</div>
<?php $this->end(); ?>
