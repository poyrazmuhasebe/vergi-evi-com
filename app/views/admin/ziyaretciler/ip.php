<?php
/** @var App\Core\View $this */
use App\Controllers\Admin\ZiyaretcilerController as C;
use App\Core\Ziyaretci\Cozumleyici;

$this->layout('layouts/admin', ['title' => 'IP ayrıntısı', 'active' => 'ziyaretciler']);
$sayi = static fn (int $n): string => number_format($n, 0, ',', '.');
?>
<?= $this->insert('admin/ziyaretciler/_ust', ['baslik' => 'IP ayrıntısı', 'sekme' => '', 'acik' => $acik]) ?>
<p><a href="<?= e(admin_path('ziyaretciler/guvenlik')) ?>">← Bot ve güvenlik</a></p>
<section class="card">
  <dl class="zy-dl">
    <dt>IP</dt><dd><code><?= e($ip) ?></code><?= str_contains($ip, ':') ? ' <small class="muted">(IPv6; hız sınırı /64 önekine uygulanır)</small>' : '' ?></dd>
    <dt>Konum</dt><dd><?= e(C::konum($konum[0], $konum[2])) ?><?= $konum[1] !== '' && $konum[1] !== $konum[2] ? ' <small class="muted">(' . e($konum[1]) . ')</small>' : '' ?></dd>
    <?php if ($ozet && (int) $ozet['g'] > 0): ?>
    <dt>Son <?= (int) App\Core\Ziyaretci\Depo::SAKLAMA_GUN ?> gün</dt><dd><?= $sayi((int) $ozet['g']) ?> istek, <?= $sayi((int) $ozet['z']) ?> günlük ziyaretçi özeti,
      <?= $sayi((int) $ozet['n404']) ?> adet 404, <?= $sayi((int) $ozet['n429']) ?> adet 429 (hız sınırı) · <?= e(date('d.m.Y H:i', strtotime((string) $ozet['ilk']))) ?> – <?= e(date('d.m.Y H:i', strtotime((string) $ozet['son']))) ?></dd>
    <?php endif; ?>
  </dl>
</section>
<section class="card">
  <h2 class="h3">İstekler (yeniden eskiye, en çok 500)</h2>
  <?php if (!$rows): ?><p class="muted">Kayıt yok.</p><?php else: ?>
  <div class="table-wrap"><table class="tbl zy-tbl">
    <thead><tr><th scope="col">Zaman</th><th scope="col">Sayfa</th><th scope="col">Durum</th><th scope="col">Cihaz</th><th scope="col">Kaynak</th><th scope="col"><span class="sr-only">Ziyaretçi</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td class="nowrap"><?= e(date('d.m H:i:s', strtotime((string) $r['zaman']))) ?></td>
        <td><?= e((string) $r['yol']) ?><?= $r['yontem'] === 'P' ? ' <small class="muted">(POST)</small>' : '' ?></td>
        <td><?= (int) $r['durum'] >= 400 ? '<span class="badge badge-err">' . (int) $r['durum'] . '</span>' : (int) $r['durum'] ?></td>
        <td><?= e($r['bot'] !== '' ? $r['bot'] : (Cozumleyici::CIHAZLAR[$r['cihaz']] ?? $r['cihaz'])) ?> <small class="muted"><?= e(trim($r['tarayici'] . ' · ' . $r['os'], ' ·')) ?></small></td>
        <td><?= e((string) ($r['motor'] !== '' ? $r['motor'] : $r['kaynak'])) ?></td>
        <td><a class="btn btn-ghost btn-sm" href="<?= e(admin_path('ziyaretciler/ziyaretci/' . $r['ziyaretci'])) ?>">Yol</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?= $this->insert('admin/ziyaretciler/_alt', ['geo' => $geo]) ?>
