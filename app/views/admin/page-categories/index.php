<?php
/** @var App\Core\View $this */
use App\Core\AdminListe as L;

$this->layout('layouts/admin', ['title' => 'Sayfa kategorileri', 'active' => 'sayfa-kategorileri']);
$form = static function (string $sec, array $c = []): string {
    $isNew = empty($c['id']);
    ob_start(); ?>
  <form method="post" action="<?= e(admin_path('sayfa-kategorileri/kaydet')) ?>" class="menu-form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($c['id'] ?? 0) ?>">
    <?php if ($isNew): ?><input type="hidden" name="section" value="<?= e($sec) ?>"><?php endif; ?>
    <input type="text" name="name" placeholder="Kategori adı" required maxlength="160" value="<?= e($c['name'] ?? '') ?>" aria-label="Kategori adı">
    <input type="text" name="slug" placeholder="adres (boşsa addan)" maxlength="120" value="<?= e($c['slug'] ?? '') ?>" aria-label="Adres (çapa)">
    <input type="number" name="sort_order" value="<?= (int) ($c['sort_order'] ?? 0) ?>" class="w-num" aria-label="Sıra">
    <button class="btn btn-primary btn-sm" type="submit"><?= $isNew ? 'Ekle' : 'Kaydet' ?></button>
  </form>
<?php return (string) ob_get_clean(); };
?>
<div class="page-head"><h1>Sayfa kategorileri</h1><a class="btn btn-ghost" href="<?= e(admin_path('sayfalar')) ?>">Sayfalar</a></div>
<div class="muted">
  <p>Bölüm sayfalarını (ör. <code>/oranlar</code>) üst menüdeki açılır menüde ve bölüm dizininde sütunlara ayırır. Sayfanın kategorisi
  Sayfalar → düzenle ekranından seçilir. Sıra küçükten büyüğe; sayfalar kategori içinde kendi sıra numaralarına göre dizilir.</p>
  <ul>
    <li>Bir bölümde hiç kategori yoksa menü düz liste olarak kalır (ör. Rehberler).</li>
    <li>Kategorisiz yayındaki sayfalar en sonda <strong>Diğer</strong> sütununda görünür; sayfası olmayan kategori gösterilmez.</li>
    <li>Adres, dizin sayfasındaki çapadır (<code>/oranlar#ucret-sgk</code>); değiştirirseniz bu çapaya verilmiş bağlantılar kategori başına gitmez.</li>
    <li>Silinen kategorinin sayfaları silinmez, kategorisiz kalır.</li>
  </ul>
</div>
<?php foreach ($sections as $sec => [$secLabel]): ?>
<section class="card">
  <h2><?= e($secLabel) ?> <small class="muted">/<?= e($sec) ?></small></h2>
  <?php if (!$bySec[$sec]): ?><p class="muted">Bu bölümde kategori yok; menüde sayfalar düz liste olarak gösterilir.</p><?php endif; ?>
  <?php foreach ($bySec[$sec] as $c): ?>
    <div class="menu-item">
      <?= $form($sec, $c) ?>
      <a class="btn btn-ghost btn-sm" href="<?= e(L::url('sayfalar', ['kategori' => (string) $c['id']])) ?>"><?= (int) $c['page_count'] ?> sayfa</a>
      <form method="post" action="<?= e(admin_path('sayfa-kategorileri/' . $c['id'] . '/sil')) ?>"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit" data-confirm="Kategori silinsin mi? Sayfaları kategorisiz kalır.">Sil</button></form>
    </div>
  <?php endforeach; ?>
  <?php if ($bySec[$sec] && $uncategorized[$sec] > 0): ?><p class="muted"><small>Kategorisiz sayfa: <?= (int) $uncategorized[$sec] ?> (menüde "Diğer"; "Bölüm menüsünde göster" kapalı olanlar menüde görünmez).</small></p><?php endif; ?>
  <h3>Yeni kategori</h3>
  <?= $form($sec) ?>
</section>
<?php endforeach; ?>
