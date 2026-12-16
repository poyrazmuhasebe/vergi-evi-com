<?php
/** @var App\Core\View $this */
use App\Core\Asistan\Kayit;

$this->layout('layouts/admin', ['title' => 'Yardım penceresi: anlaşılamayan sorular', 'active' => 'asistan']);
$tr = static fn (string $d): string => date('d.m.Y', (int) strtotime($d));
?>
<div class="page-head"><h1>Anlaşılamayan sorular</h1></div>
<?= $this->insert('admin/asistan/_sekmeler', ['sekme' => 'bulunamayan']) ?>
<p class="muted">Ne bir niyetle ne de site aramasıyla karşılanabilen sorular, en sık sorulandan başlayarak. Metinler rakamları silinmiş, küçük harfe
çevrilmiş ve e-posta adresi atılmış hâldedir; IP ya da saat saklanmaz. Özel ad, sağlık ya da aile bilgisi içerebilecek sorular hiç kaydedilmez; yine de
kişisel bilgi içeren bir kayıt görürseniz niyete eklemeden silin. Bir soruyu niyete eklemek onu o niyetin ifadesi yapar ve kaydı siler. Ziyaretçi başına saatte
en çok <?= (int) Kayit::ISTEMCI_SAAT ?> kayıt, toplam en çok <?= (int) Kayit::EN_COK_SATIR ?> satır tutulur; son sorulduğu günden <?= (int) Kayit::SAKLAMA_GUN ?> gün sonra kendiliğinden silinir.</p>
<?php if (!$rows): ?><p>Bekleyen kayıt yok.</p><?php else: ?>
<p class="muted"><?= (int) $toplam ?> kayıt<?= $toplam > count($rows) ? ' (ilk ' . count($rows) . ' gösteriliyor)' : '' ?>.</p>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>Soru (maskeli)</th><th class="num">Sayı</th><th>İlk / son</th><th>Niyete ekle</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['metin']) ?> <a class="muted" href="<?= e(admin_path('asistan') . '?q=' . rawurlencode((string) $r['metin']) . '#dene') ?>">dene</a></td>
      <td class="num"><?= (int) $r['sayi'] ?></td>
      <td class="nowrap"><?= e($tr((string) $r['ilk_gorulme'])) ?> / <?= e($tr((string) $r['son_gorulme'])) ?></td>
      <td><form method="post" action="<?= e(admin_path('asistan/bulunamayan/' . $r['id'] . '/ekle')) ?>" class="row-gap"><?= csrf_field() ?>
        <select name="niyet_id" required aria-label="Eklenecek niyet: <?= e($r['metin']) ?>"><option value="">Niyet seçin</option>
          <?php foreach ($niyetler as $ni): ?><option value="<?= (int) $ni['id'] ?>"<?= $r['oneri'] === $ni['anahtar'] ? ' selected' : '' ?>><?= e($ni['anahtar']) ?> → <?= e($ni['dugum_anahtar']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-primary" type="submit">Ekle</button></form></td>
      <td><form method="post" action="<?= e(admin_path('asistan/bulunamayan/' . $r['id'] . '/sil')) ?>"><?= csrf_field() ?>
        <button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash') ?><span class="sr-only">Sil: <?= e($r['metin']) ?></span></button></form></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
