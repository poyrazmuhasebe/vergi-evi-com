<?php
/**
 * Ziyaretçi paneli ortak başlığı: sekmeler, kayıt durumu ve aç/kapa (POST + CSRF), anonim PDF rapor formuna bağlantı (Bugünün özeti #rapor-pdf). Değişkenler: $sekme, $acik, $baslik; isteğe bağlı $suzgec
 * (ZiyaretcilerController::suzgec): verilirse seçili süzgeç başlıkta görünür ve özet/canlı/dönem sekmeleri süzgeci taşır.
 * @var App\Core\View $this
 */
$sekmeler = ['ziyaretciler' => 'Bugünün özeti', 'ziyaretciler/canli' => 'Şu an sitede', 'ziyaretciler/gecmis' => 'Dönem raporu', 'ziyaretciler/guvenlik' => 'Bot ve güvenlik'];
$suzgec ??= null;
$qs = $suzgec['qs'] ?? '';
?>
<div class="page-head"><h1><?= e($baslik) ?><?php if ($suzgec): ?> <span class="zy-suzgec-etiket">Süzgeç: <?= e($suzgec['etiket']) ?></span><?php endif; ?></h1>
  <form method="post" action="<?= e(admin_path('ziyaretciler/ayar')) ?>" class="zy-ayar">
    <?= csrf_field() ?>
    <input type="hidden" name="geri" value="<?= e($sekme) ?>">
    <input type="hidden" name="acik" value="<?= $acik ? '0' : '1' ?>">
    <span class="badge <?= $acik ? 'badge-ok' : 'badge-warn' ?>"><?= $acik ? 'Kayıt açık' : 'Kayıt kapalı' ?></span>
    <button class="btn btn-ghost btn-sm" type="submit"<?= $acik ? ' data-confirm="Ziyaretçi kaydı kapatılsın mı? Kapalıyken hiçbir istek kaydedilmez."' : '' ?>><?= $acik ? 'Kaydı kapat' : 'Kaydı aç' ?></button>
  </form>
  <a class="btn btn-ghost btn-sm" href="<?= e(admin_path('ziyaretciler') . '#rapor-pdf') ?>"><?= icon('download') ?> PDF rapor</a>
</div>
<nav class="zy-sekmeler" aria-label="Ziyaretçi paneli görünümleri">
  <?php foreach ($sekmeler as $yol => $ad): ?>
    <a href="<?= e(admin_path($yol) . ($yol !== 'ziyaretciler/guvenlik' ? $qs : '')) ?>" class="btn btn-sm <?= $sekme === $yol ? 'btn-primary' : 'btn-ghost' ?>"<?= $sekme === $yol ? ' aria-current="page"' : '' ?>><?= e($ad) ?></a>
  <?php endforeach; ?>
</nav>
<?php if (($zyUyari = App\Core\Ziyaretci\Depo::uyari()) !== null): ?><div class="alert alert-error" role="alert"><?= e($zyUyari) ?></div><?php endif; ?>
<?php if (!$acik): ?><div class="alert alert-warning" role="status">Ziyaretçi kaydı kapalı: yeni istek kaydedilmiyor. Aşağıdaki veriler kapatılmadan önceki kayıtlardır.</div><?php endif; ?>
