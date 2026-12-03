<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'E-posta değişikliği']); ?>
<div class="auth-card hesap-kart">
  <h1>E-posta adresi değişikliği</h1>
  <?php if ($sonuc !== null): ?>
    <div class="alert alert-<?= $sonuc['ok'] ? 'success' : 'error' ?>" role="status"><?= e($sonuc['message']) ?></div>
    <p><a class="btn btn-ghost btn-block" href="<?= e(admin_path()) ?>">Yönetim paneline git</a></p>
  <?php elseif ($f === null): ?>
    <div class="alert alert-error" role="alert">Bağlantı geçersiz, kullanılmış ya da süresi dolmuş (24 saat). Gerekirse Profilim ekranından yeni bir istek başlatın.</div>
    <p><a class="btn btn-ghost btn-block" href="<?= e(admin_path('profil')) ?>">Profilim</a></p>
  <?php else: ?>
    <dl class="guv-dl">
      <dt>Kullanıcı adı</dt><dd><?= e($f['username']) ?></dd>
      <dt>Yeni adres</dt><dd class="hesap-maske"><?= e($yeniMaske) ?></dd>
      <dt>İstek zamanı</dt><dd><?= e(date('d.m.Y H:i', (int) strtotime((string) $f['row']['created_at']))) ?></dd>
    </dl>
    <p><?= $f['taraf'] === 'eski'
        ? 'Bu bağlantı hesabın MEVCUT e-posta adresine gönderildi. Onaylarsanız adres, yeni adres de doğrulandığında değişir.'
        : 'Bu bağlantı YENİ adrese gönderildi. Onaylarsanız adresin size ait olduğu doğrulanır.' ?></p>
    <form method="post" action="<?= e(admin_path('eposta-onay')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="t" value="<?= e($token) ?>">
      <button class="btn btn-primary btn-block" type="submit" name="islem" value="onayla">Onaylıyorum</button>
    </form>
    <form method="post" action="<?= e(admin_path('eposta-onay')) ?>" class="hesap-alt">
      <?= csrf_field() ?>
      <input type="hidden" name="t" value="<?= e($token) ?>">
      <button class="btn btn-ghost btn-block" type="submit" name="islem" value="iptal">Bu isteği ben yapmadım — iptal et</button>
    </form>
  <?php endif; ?>
</div>
