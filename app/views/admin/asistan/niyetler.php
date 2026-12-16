<?php
/** @var App\Core\View $this */
$this->layout('layouts/admin', ['title' => 'Yardım penceresi: niyetler', 'active' => 'asistan']);
?>
<div class="page-head"><h1>Yardım penceresi: niyetler</h1>
  <div class="row-gap"><a class="btn btn-primary" href="<?= e(admin_path('asistan/niyetler/yeni')) ?>"><?= icon('plus') ?> Yeni niyet</a></div>
</div>
<?= $this->insert('admin/asistan/_sekmeler', ['sekme' => 'niyetler']) ?>
<p class="muted">Ziyaretçi soru yazdığında ifadeler aranır: Türkçe karakter, büyük/küçük harf, ekler ("kıdemim") ve küçük yazım hataları tolere edilir;
"ne kadar", "nasıl", "hesaplama" gibi sözcükler zorunlu sayılmaz. Daha çok sözcüğü eşleşen ifade kazanır. Kısa ve halk dilindeki söyleyişleri ekleyin.</p>
<?php if (!$rows): ?><p>Henüz niyet yok.</p><?php else: ?>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>Anahtar</th><th>Düğüm</th><th>İfadeler</th><th class="num">Öncelik</th><th>Durum</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="<?= e(admin_path('asistan/niyetler/' . $r['id'])) ?>"><strong><?= e($r['anahtar']) ?></strong></a></td>
      <td><?= e($r['dugum_anahtar']) ?><?= $r['dugum_aktif'] === null ? ' <span class="badge badge-err">düğüm yok</span>' : ((int) $r['dugum_aktif'] ? '' : ' <span class="badge">düğüm kapalı</span>') ?></td>
      <td><?= e(mb_strimwidth(implode(' · ', $r['ifade_listesi']), 0, 140, '…')) ?> <span class="muted">(<?= count($r['ifade_listesi']) ?>)</span></td>
      <td class="num"><?= (int) $r['oncelik'] ?></td>
      <td><?= (int) $r['aktif'] ? '<span class="badge badge-ok">Etkin</span>' : '<span class="badge">Kapalı</span>' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
