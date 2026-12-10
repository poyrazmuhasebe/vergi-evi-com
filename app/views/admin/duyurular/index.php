<?php /** @var App\Core\View $this */ use App\Core\Duyuru;
$this->layout('layouts/admin', ['title' => 'Duyurular', 'active' => 'duyurular']);
$etiket = ['yayinda' => ['badge-ok', 'Şu an sitede'], 'zamanlandi' => ['badge-warn', 'Zamanlandı'], 'bitti' => ['', 'Bitti'], 'pasif' => ['', 'Pasif']];
$tarih = static fn (string $v): string => (new DateTimeImmutable($v))->format('d.m.Y H:i'); ?>
<div class="page-head"><h1>Duyurular</h1>
  <div class="row-gap"><a class="btn btn-primary" href="<?= e(admin_path('duyurular/yeni')) ?>"><?= icon('plus') ?> Yeni duyuru</a></div>
</div>
<p class="muted">Sitenin üst bilgisinin altında, başlangıç ve bitiş saatleri arasında görünen şerit (kandil, bayram, genel bilgi). Saatler İstanbul saatidir;
şerit bitiş saatinde kendiliğinden kalkar. Aynı anda birden çok duyuru yayındaysa en geç başlayan gösterilir.</p>
<?php if (!$rows): ?><p>Henüz duyuru yok.</p><?php else: ?>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>Başlık</th><th>Tema</th><th>Başlangıç</th><th>Bitiş</th><th>Kapsam</th><th>Durum</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): [$cls, $lbl] = $etiket[Duyuru::durum($r, $simdi)]; ?>
    <tr>
      <td><a href="<?= e(admin_path('duyurular/' . $r['id'])) ?>"><strong><?= e($r['baslik']) ?></strong></a></td>
      <td><?= e(explode(' (', Duyuru::TEMALAR[$r['tema']] ?? $r['tema'])[0]) ?></td>
      <td class="nowrap"><?= e($tarih((string) $r['baslangic'])) ?></td>
      <td class="nowrap"><?= e($tarih((string) $r['bitis'])) ?></td>
      <td><?= e(Duyuru::KAPSAMLAR[$r['kapsam']] ?? $r['kapsam']) ?></td>
      <td><span class="badge <?= e($cls) ?>"><?= e($lbl) ?></span></td>
      <td><form method="post" action="<?= e(admin_path('duyurular/' . $r['id'] . '/durum')) ?>"><?= csrf_field() ?>
        <button class="btn btn-ghost btn-sm" type="submit"><?= (int) $r['is_active'] ? 'Pasife al' : 'Yayına al' ?><span class="sr-only">: <?= e($r['baslik']) ?></span></button></form></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
