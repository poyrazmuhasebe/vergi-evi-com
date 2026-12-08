<?php
/** @var App\Core\View $this */
use App\Controllers\Admin\ZiyaretcilerController as C;
use App\Core\Ziyaretci\Cozumleyici;
use App\Core\Ziyaretci\Rapor;

$this->layout('layouts/admin', ['title' => 'Ziyaretçiler · Şu an sitede', 'active' => 'ziyaretciler']);
$sayi = static fn (int $n): string => number_format($n, 0, ',', '.');
$satir = static function (array $g) use ($sayi): string {
    $kaynak = $g['motor'] !== '' ? $g['motor'] : ($g['kaynak'] !== '' ? $g['kaynak'] : 'Doğrudan / iç');
    return '<tr><td class="nowrap">' . e(date('H:i:s', $g['son'])) . '</td>'
        . '<td>' . Rapor::yolHtml((string) $g['sayfa']) . ($g['durum'] >= 400 ? ' <span class="badge badge-err">' . (int) $g['durum'] . '</span>' : '') . (($g['kova'] ?? 0) === 2 ? ' <span class="badge badge-warn">Şüpheli</span>' : '') . (($g['kova'] ?? 0) === 3 ? ' <span class="badge">İç (yönetici)</span>' : '') . '</td>'
        . '<td class="num">' . $sayi($g['adet']) . '</td>'
        . '<td>' . e($g['bot'] !== '' ? $g['bot'] : (Cozumleyici::CIHAZLAR[$g['cihaz']] ?? $g['cihaz'])) . '<br><small class="muted">' . e(implode(' · ', array_filter([$g['tarayici'], $g['os']], static fn ($x) => $x !== '' && $x !== 'Diğer'))) . '</small></td>'
        . '<td><a href="' . e(admin_path('ziyaretciler/ip') . '?ip=' . rawurlencode($g['ip'])) . '"><code>' . e($g['ip']) . '</code></a><br><small class="muted">' . e(C::konum($g['ulke'], $g['sehir'])) . '</small></td>'
        . '<td>' . e($kaynak) . '</td>'
        . '<td><a class="btn btn-ghost btn-sm" href="' . e(admin_path('ziyaretciler/ziyaretci/' . $g['z'])) . '">Yol</a></td></tr>';
};
?>
<?= $this->insert('admin/ziyaretciler/_ust', ['baslik' => 'Ziyaretçiler', 'sekme' => 'ziyaretciler/canli', 'acik' => $acik, 'suzgec' => $suzgec]) ?>
<?= $this->insert('admin/ziyaretciler/_suzgec', ['suzgec' => $suzgec, 'gizli' => []]) ?>
<?php if ($hata): ?><div class="alert alert-warning" role="alert"><?= e($hata) ?></div><?php endif; ?>
<?php if ($veri): ?>
<div data-zy-canli data-url="<?= e(admin_path('ziyaretciler/canli-veri') . $suzgec['qs']) ?>">
<section class="ak-kartlar" aria-label="Son <?= (int) Rapor::CANLI_DAKIKA ?> dakika">
  <div class="card ak-kart"><span class="muted">Şu an sitede (son <?= (int) Rapor::CANLI_DAKIKA ?> dk)</span><strong data-zy="seciliSayi"><?= $sayi($veri['seciliSayi']) ?></strong><small class="muted">tekil ziyaretçi (<?= e(\App\Core\TextMatch::lower($suzgec['etiket'])) ?>) · şüpheli <span data-zy="supheliSayi"><?= $sayi($veri['supheliSayi']) ?></span>, iç <span data-zy="icSayi"><?= $sayi($veri['icSayi']) ?></span><?= !$suzgec['supheli'] && !$suzgec['ic'] ? ' (ayrı)' : '' ?></small></div>
  <div class="card ak-kart"><span class="muted">Sayfa görüntüleme</span><strong data-zy="goruntuleme"><?= $sayi($veri['goruntuleme']) ?></strong><small class="muted">son <?= (int) Rapor::CANLI_DAKIKA ?> dakika, seçili süzgeç (bot hariç)</small></div>
  <div class="card ak-kart"><span class="muted">Bot</span><strong data-zy="botSayi"><?= $sayi($veri['botSayi']) ?></strong><small class="muted">ayrı sayılır</small></div>
</section>
<p class="muted zy-durum" aria-live="polite"><span data-zy="durum">Son güncelleme: <?= e($veri['simdi']) ?></span> · Sayfa açıkken birkaç saniyede bir yenilenir.</p>

<section class="card">
  <h2 class="h3">Ziyaretçiler</h2>
  <div class="table-wrap"><table class="tbl zy-tbl">
    <thead><tr><th scope="col">Son istek</th><th scope="col">Sayfa</th><th scope="col" class="num">İstek</th><th scope="col">Cihaz</th><th scope="col">IP · konum</th><th scope="col">Kaynak</th><th scope="col"><span class="sr-only">Ayrıntı</span></th></tr></thead>
    <tbody data-zy-liste="insan"><?php foreach ($veri['insan'] as $g): ?><?= $satir($g) ?><?php endforeach; ?>
      <?php if (!$veri['insan']): ?><tr class="zy-bos"><td colspan="7" class="muted">Son <?= (int) Rapor::CANLI_DAKIKA ?> dakikada ziyaretçi yok.</td></tr><?php endif; ?></tbody>
  </table></div>
</section>

<div class="ak-grid">
<section class="card">
  <h2 class="h3">Şu an bakılan sayfalar</h2>
  <ol class="ak-ilk10" data-zy-sayfalar><?php foreach ($veri['sayfalar'] as [$y, $n]): ?><li><?= Rapor::yolHtml((string) $y) ?> <span class="muted">· <?= (int) $n ?></span></li><?php endforeach; ?></ol>
  <?php if (!$veri['sayfalar']): ?><p class="muted" data-zy-sayfa-bos>Kayıt yok.</p><?php endif; ?>
</section>
<section class="card zy-genis">
  <h2 class="h3">Botlar (son <?= (int) Rapor::CANLI_DAKIKA ?> dk)</h2>
  <div class="table-wrap"><table class="tbl zy-tbl">
    <thead><tr><th scope="col">Son istek</th><th scope="col">Sayfa</th><th scope="col" class="num">İstek</th><th scope="col">Bot</th><th scope="col">IP · konum</th><th scope="col">Kaynak</th><th scope="col"><span class="sr-only">Ayrıntı</span></th></tr></thead>
    <tbody data-zy-liste="bot"><?php foreach ($veri['bot'] as $g): ?><?= $satir($g) ?><?php endforeach; ?>
      <?php if (!$veri['bot']): ?><tr class="zy-bos"><td colspan="7" class="muted">Bot isteği yok.</td></tr><?php endif; ?></tbody>
  </table></div>
</section>
</div>
</div>
<script src="<?= e(asset('js/admin-ziyaretci.js')) ?>" defer></script>
<?php endif; ?>
<?= $this->insert('admin/ziyaretciler/_alt', ['geo' => $geo]) ?>
