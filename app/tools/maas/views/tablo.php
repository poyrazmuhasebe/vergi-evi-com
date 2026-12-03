<?php
/**
 * 12 aylık bordro tablosu (SSR). maas ve nettenbrute görünümleri kullanır; JS aynı tabloyu [data-plan] içinde yeniden çizer.
 * Değişkenler: $id (tablo id), $cols (anahtar => başlık), $rows, $toplam (Bordro::yil/nettenYil çıktısı ya da null), $baslik
 * @var App\Core\View $this
 */
$rows = $rows ?? [];
?>
<section class="plan-wrap" data-plan-wrap <?= $rows ? '' : 'hidden' ?>>
  <h2><?= e($baslik) ?></h2>
  <div class="table-wrap" tabindex="0" aria-label="<?= e($baslik) ?>, yatay kaydırılabilir">
    <table class="tbl" id="<?= e($id) ?>">
      <thead><tr><th scope="col">Ay</th><?php foreach ($cols as $label): ?><th scope="col" class="r"><?= e($label) ?></th><?php endforeach; ?></tr></thead>
      <tbody data-plan>
        <?php foreach ($rows as $r): ?>
          <tr><td><?= e(App\Tools\Maas\Bordro::AYLAR[$r['ay'] - 1]) ?></td><?php foreach (array_keys($cols) as $k): ?><td class="r"><?= tl($r[$k]) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-plan-foot>
        <?php if ($rows): ?>
          <tr class="total"><td>Toplam</td><?php foreach (array_keys($cols) as $k): ?><td class="r"><?= isset($toplam[$k]) ? tl($toplam[$k]) : '' ?></td><?php endforeach; ?></tr>
        <?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
