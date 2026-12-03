<?php
/**
 * e-Arşiv uygulama düzeni (giriş sonrası). Sayfalar "app" bölümüne yazar.
 * @var App\Core\View $this
 */
$this->layout('layouts/main', ['seo' => $seo]);
$nav = [
    ['', 'Panel', 'dashboard'],
    ['fatura', 'Fatura oluştur', 'plus'],
    ['belgeler', 'Belgeler', 'invoice'],
    ['talepler', 'Gelen talepler', 'inbox'],
    ['adima-duzenlenen', 'Adıma düzenlenen', 'receipt'],
    ['kullanici-bilgileri', 'Kullanıcı bilgileri', 'user'],
    ['defterler', 'Defterler', 'book'],
];
$act = $active === 'panel' ? '' : $active;
?>
<div class="container earsiv-app" data-earsiv
     data-base="<?= e(path($base)) ?>"
     data-csrf="<?= e(csrf_token()) ?>"
     data-user="<?= e(substr($userKey, 0, 24)) ?>">
  <div class="ea-top">
    <div>
      <p class="muted small mt-0 mb-0">e-Arşiv Fatura<?= $mock ? ' · <strong>DENEME MODU</strong>' : '' ?></p>
      <strong class="ea-name"><?= e($name) ?></strong>
    </div>
    <form method="post" action="<?= e(path($base . '/cikis')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('logout') ?> GİB oturumunu kapat</button></form>
  </div>
  <?php if ($mock): ?><div class="alert alert-warning">Deneme modundasınız: GİB'e hiçbir istek gönderilmez. SMS onay şifresi olarak <strong>123456</strong> girin.</div><?php endif; ?>
  <?php if (!empty($msg)): ?><div class="alert alert-<?= e($msg['type']) ?>" role="status"><?= e($msg['text']) ?></div><?php endif; ?>
  <div class="ea-wrap">
    <nav class="ea-nav" aria-label="e-Arşiv menüsü">
      <?php foreach ($nav as [$p, $label, $ic]): ?>
        <a href="<?= e(path($base . ($p !== '' ? '/' . $p : ''))) ?>" class="<?= $act === $p ? 'is-active' : '' ?>"<?= $act === $p ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <section class="ea-main">
      <h1 class="ea-h1"><?= e($title) ?></h1>
      <?= $this->section('app') ?>
    </section>
  </div>
</div>

<dialog class="modal" id="ea-dialog" aria-labelledby="ea-dialog-title">
  <div class="modal-head"><h2 id="ea-dialog-title">İşlem</h2><button class="icon-btn" type="button" data-close aria-label="Kapat"><?= icon('close') ?></button></div>
  <div class="modal-body" id="ea-dialog-body"></div>
  <div class="modal-foot" id="ea-dialog-foot"></div>
</dialog>
<dialog class="modal wide" id="ea-viewer" aria-labelledby="ea-viewer-title">
  <div class="modal-head"><h2 id="ea-viewer-title">Fatura</h2>
    <div class="row-gap"><button class="btn btn-primary btn-sm" type="button" data-print-invoice><?= icon('printer') ?> Yazdır / PDF</button><button class="icon-btn" type="button" data-close aria-label="Kapat"><?= icon('close') ?></button></div></div>
  <div class="modal-body"></div>
  <div class="modal-foot"><small class="muted">PDF için yazdırma penceresinde "PDF olarak kaydet"i seçin.</small></div>
</dialog>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/earsiv.js')) ?>" defer></script>
<?php $this->end(); ?>
