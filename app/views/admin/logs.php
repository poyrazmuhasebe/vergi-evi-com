<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Hata günlüğü', 'active' => 'gunluk']); ?>
<div class="page-head">
  <h1>Hata günlüğü</h1>
  <div class="seg" role="group" aria-label="Kayıt türü">
    <a class="btn btn-sm <?= $all ? 'btn-ghost' : 'btn-primary' ?>" href="<?= e(admin_path('gunluk')) ?>"<?= $all ? '' : ' aria-current="page"' ?>>Yalnızca hatalar</a>
    <a class="btn btn-sm <?= $all ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(admin_path('gunluk?seviye=tumu')) ?>"<?= $all ? ' aria-current="page"' : '' ?>>Tüm kayıtlar</a>
  </div>
</div>
<p class="muted">En yeni günlük dosyalarından son 200 kayıt. Kayıtlar 12 ay saklanır; 5 MB'ı aşan dosya tarih damgasıyla arşivlenir.
Parola, kullanıcı kodu, SMS kodu ve benzeri alanlar günlüğe hiçbir zaman yazılmaz.</p>
<section class="card">
  <?php if (!$rows): ?>
    <p class="muted">Kayıt yok.</p>
  <?php else: ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Tarih</th><th>Tür</th><th>İleti</th></tr></thead>
    <tbody>
    <?php
    // Mutlak sunucu yolları gösterilmez (ROOT_PATH öneki atılır).
    $root = [ROOT_PATH . DIRECTORY_SEPARATOR, str_replace('\\', '\\\\', ROOT_PATH . DIRECTORY_SEPARATOR), str_replace('\\', '/', ROOT_PATH) . '/'];
    foreach ($rows as $r): $err = $r['level'] === 'ERROR'; ?>
      <tr><td class="nowrap"><?= e($r['time']) ?></td><td><span class="badge <?= $err ? 'badge-err' : '' ?>"><?= $err ? 'Hata' : ($r['level'] === 'INFO' ? 'Bilgi' : e($r['level'])) ?></span></td><td style="overflow-wrap:anywhere"><?= e(str_replace($root, '', $r['message'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
