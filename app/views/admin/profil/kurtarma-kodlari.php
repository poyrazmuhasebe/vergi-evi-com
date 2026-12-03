<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Kurtarma kodları', 'active' => 'profil']); ?>
<div class="page-head"><h1>Kurtarma kodları</h1></div>
<div class="alert alert-warning" role="alert">Bu kodlar <strong>yalnız şimdi</strong> gösteriliyor (en çok 15 dakika). Yazdırın ya da bir parola yöneticisine kaydedin;
“Kaydettim” dedikten sonra yeniden görüntülenemez. Her kod bir kez kullanılabilir.</div>
<section class="card guv-kart">
  <ol class="guv-kodlar" data-kurtarma-kodlari><?php foreach ($codes as $c): ?><li><code><?= e($c) ?></code></li><?php endforeach; ?></ol>
  <div class="row-gap guv-kod-islem">
    <button class="btn btn-ghost" type="button" data-kodlari-kopyala>Kopyala</button>
    <button class="btn btn-ghost" type="button" data-kodlari-indir data-dosya="<?= e(slugify((string) setting('site_name', 'Site Adı'))) ?>-kurtarma-kodlari.txt">Metin dosyası indir</button>
    <button class="btn btn-ghost" type="button" data-kodlari-yazdir>Yazdır</button>
  </div>
  <form method="post" action="<?= e(admin_path('profil/kurtarma-kodlari/tamam')) ?>"><?= csrf_field() ?><button class="btn btn-primary" type="submit">Kaydettim, devam et</button></form>
</section>
<script src="<?= e(asset('js/admin-guvenlik.js')) ?>" defer></script>
