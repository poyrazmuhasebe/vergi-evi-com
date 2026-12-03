<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Yöneticiler', 'active' => 'yoneticiler']); use App\Core\Yetki; ?>
<div class="page-head"><h1>Yöneticiler</h1><a class="btn btn-primary" href="<?= e(admin_path('yoneticiler/yeni')) ?>"><?= icon('plus') ?> Yeni yönetici</a></div>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>Kullanıcı adı</th><th>Ad</th><th>Rol</th><th>2 adımlı</th><th>Son giriş</th><th>Açık oturum</th><th>Durum</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($admins as $a): ?>
    <tr>
      <td><strong><?= e($a['username']) ?></strong></td><td><?= e($a['name']) ?></td>
      <td><?= e(Yetki::rolAdi($a['role'])) ?></td>
      <td><?= (int) $a['totp_enabled'] ? '<span class="badge badge-ok">Açık</span>' : '<span class="badge">Kapalı</span>' ?></td>
      <td class="nowrap"><?= $a['last_login_at'] ? e(date('d.m.Y H:i', strtotime($a['last_login_at']))) : '—' ?></td>
      <td><?= (int) ($oturumSayisi[$a['id']] ?? 0) ?></td>
      <td><?= (int) $a['is_active'] ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge">Pasif</span>' ?></td>
      <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= e(admin_path('yoneticiler/' . $a['id'])) ?>">Düzenle</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>

<details class="card guv-roller">
  <summary>Roller ve yetkileri</summary>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Rol</th><th>Erişebildiği bölümler</th></tr></thead>
    <tbody>
    <?php foreach (Yetki::ROLLER as $k => $ad): ?>
      <tr><td><strong><?= e($ad) ?></strong></td><td><?= e(Yetki::ROL_ACIKLAMA[$k]) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="muted">Her yönetici Özet, Profilim (parola, iki adımlı doğrulama, açık oturumlar) sayfalarına erişebilir.</p>
</details>
