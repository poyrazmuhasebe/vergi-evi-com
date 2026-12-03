<?php /** @var App\Core\View $this */ $this->layout('tool:earsiv/_app'); $this->start('app'); ?>
<div class="alert alert-info">Defterler yalnızca bu tarayıcıda saklanır; sunucumuza gönderilmez. Başarıyla oluşturduğunuz her faturanın alıcısı ve kalem adları otomatik eklenir (en fazla 50 kayıt).</div>
<section class="card ea-book">
  <div class="page-head ea-defter-head"><h2 class="mt-0 mb-0">Alıcı defteri</h2><input type="search" placeholder="Ad, unvan, VKN/TCKN" data-book-search="alici" aria-label="Alıcı ara" aria-describedby="ea-alici-say" autocomplete="off" maxlength="80"></div>
  <p class="muted small ea-book-say" id="ea-alici-say" data-book-count="alici" aria-live="polite"></p>
  <div data-book="alici"></div>
</section>
<section class="card ea-book">
  <div class="page-head ea-defter-head"><h2 class="mt-0 mb-0">Mal / hizmet defteri</h2><input type="search" placeholder="Ara" data-book-search="kalem" aria-label="Mal/hizmet ara" aria-describedby="ea-kalem-say" autocomplete="off" maxlength="80"></div>
  <form class="inline-form ea-defter-ekle" data-item-add><input type="text" name="ad" maxlength="500" placeholder="Yeni mal/hizmet adı" aria-label="Yeni mal/hizmet adı"><button class="btn btn-primary btn-sm" type="submit">Ekle</button></form>
  <p class="muted small ea-book-say" id="ea-kalem-say" data-book-count="kalem" aria-live="polite"></p>
  <div data-book="kalem"></div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/textmatch.js')) ?>" defer></script>
<?php $this->end(); ?>
