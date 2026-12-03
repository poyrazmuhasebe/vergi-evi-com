<?php
/**
 * Ziyaretçi paneli ortak başlığı: sekmeler, kayıt durumu ve aç/kapa (POST + CSRF). Değişkenler: $sekme, $acik, $baslik.
 * @var App\Core\View $this
 */
$sekmeler = ['ziyaretciler' => 'Şu an sitede', 'ziyaretciler/gecmis' => 'Geçmiş ve grafikler', 'ziyaretciler/guvenlik' => 'Bot ve güvenlik'];
?>
<div class="page-head"><h1><?= e($baslik) ?></h1>
  <form method="post" action="<?= e(admin_path('ziyaretciler/ayar')) ?>" class="zy-ayar">
    <?= csrf_field() ?>
    <input type="hidden" name="geri" value="<?= e($sekme) ?>">
    <input type="hidden" name="acik" value="<?= $acik ? '0' : '1' ?>">
    <span class="badge <?= $acik ? 'badge-ok' : 'badge-warn' ?>"><?= $acik ? 'Kayıt açık' : 'Kayıt kapalı' ?></span>
    <button class="btn btn-ghost btn-sm" type="submit"<?= $acik ? ' data-confirm="Ziyaretçi kaydı kapatılsın mı? Kapalıyken hiçbir istek kaydedilmez."' : '' ?>><?= $acik ? 'Kaydı kapat' : 'Kaydı aç' ?></button>
  </form>
</div>
<nav class="zy-sekmeler" aria-label="Ziyaretçi paneli görünümleri">
  <?php foreach ($sekmeler as $yol => $ad): ?>
    <a href="<?= e(admin_path($yol)) ?>" class="btn btn-sm <?= $sekme === $yol ? 'btn-primary' : 'btn-ghost' ?>"<?= $sekme === $yol ? ' aria-current="page"' : '' ?>><?= e($ad) ?></a>
  <?php endforeach; ?>
</nav>
<?php if (!$acik): ?><div class="alert alert-warning" role="status">Ziyaretçi kaydı kapalı: yeni istek kaydedilmiyor. Aşağıdaki veriler kapatılmadan önceki kayıtlardır.</div><?php endif; ?>
