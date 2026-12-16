<?php
/** @var App\Core\View $this */
use App\Core\Asistan\Panel;

$this->layout('layouts/admin', ['title' => 'Yardım penceresi: düğümler', 'active' => 'asistan']);
?>
<div class="page-head"><h1>Yardım penceresi: düğümler</h1>
  <div class="row-gap"><a class="btn btn-primary" href="<?= e(admin_path('asistan/dugumler/yeni')) ?>"><?= icon('plus') ?> Yeni düğüm</a></div>
</div>
<?= $this->insert('admin/asistan/_sekmeler', ['sekme' => 'dugumler']) ?>
<p class="muted">Her düğüm bir yanıttır: bir ya da birkaç söyleyişten biri gösterilir, altında seçenekler (başka düğüm, sayfa bağlantısı, WhatsApp,
"Sorunum çözüldü") yer alır. Pencere "baslangic" düğümüyle açılır; anlaşılamayan sorularda "anlasilamadi" gösterilir (bu ikisi silinemez, kapatılamaz).
Mesajda güncel değer için yer tutucu yazılabilir (ör. {{kidem:tavan}}, {{gecikme:oran}}).</p>
<?php if (!$rows): ?><p>Henüz düğüm yok.</p><?php else: ?>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>Anahtar</th><th>İlk mesaj</th><th class="num">Seçenek</th><th class="num">Gelen seçenek</th><th class="num">Niyet</th><th>Durum</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="<?= e(admin_path('asistan/dugumler/' . $r['id'])) ?>"><strong><?= e($r['anahtar']) ?></strong></a><?= in_array($r['anahtar'], Panel::ZORUNLU, true) ? ' <span class="badge">zorunlu</span>' : '' ?></td>
      <td><?= e(mb_strimwidth((string) ($r['mesaj_listesi'][0] ?? ''), 0, 110, '…')) ?></td>
      <td class="num"><?= (int) $r['secenek_sayisi'] ?></td>
      <td class="num"><?= (int) $r['gelen'] ?></td>
      <td class="num"><?= (int) $r['niyet_sayisi'] ?></td>
      <td><?= (int) $r['aktif'] ? '<span class="badge badge-ok">Etkin</span>' : '<span class="badge">Kapalı</span>' ?><?= !in_array($r['anahtar'], Panel::ZORUNLU, true) && (int) $r['gelen'] === 0 && (int) $r['niyet_sayisi'] === 0 ? ' <span class="badge badge-warn">Ulaşılamıyor</span>' : '' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
