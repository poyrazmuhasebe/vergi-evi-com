<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'e-Arşiv bağlantı testi', 'active' => 'earsiv-test']); ?>
<?php $label = ['ok' => 'Tamam', 'warn' => 'Uyarı', 'err' => 'Hata', 'info' => 'Bilgi']; ?>
<div class="page-head">
  <h1>e-Arşiv bağlantı testi</h1>
  <form method="post"><?= csrf_field() ?><button class="btn btn-primary" type="submit"><?= icon('refresh') ?> GİB bağlantısını test et</button></form>
</div>
<p class="muted">Test, GİB'in giriş ucuna <strong>kullanıcı kodu ve şifre olmadan</strong> istek atar; hesap kilitlenmez. GİB'in "Sisteme giriş için eksik bilgi verildi" yanıtı, sertifika, ağ ve istek biçiminin sağlam olduğunu gösterir.
<?php if ($mock): ?> <strong>Not:</strong> site deneme modunda; kullanıcı girişleri GİB'e gitmez.<?php endif; ?></p>

<?php if ($probe !== null): ?>
<section class="card">
  <h2>GİB teşhis isteği</h2>
  <div class="alert alert-<?= $probe['ok'] ? 'success' : 'error' ?>" role="status">
    <?= $probe['ok'] ? 'Bağlantı sağlam: GİB isteği aldı ve beklenen yanıtı verdi.' : 'GİB bağlantısında sorun var. Ayrıntılar aşağıda.' ?>
  </div>
  <div class="table-wrap"><table class="tbl">
    <tbody>
      <tr><th>Sunucu</th><td><?= e($probe['host']) ?><?= $test ? ' (test portalı)' : '' ?></td></tr>
      <tr><th>Sonuç kodu</th><td><code><?= e($probe['ref'] ?: '-') ?></code></td></tr>
      <tr><th>HTTP</th><td><?= (int) $probe['http'] ?></td></tr>
      <tr><th>Süre</th><td><?= (int) $probe['ms'] ?> ms</td></tr>
      <tr><th>cURL errno</th><td><?= (int) $probe['errno'] ?><?= (int) $probe['errno'] === 60 ? ' (sertifika doğrulanamadı: CA paketi eksik)' : '' ?><?= (int) $probe['errno'] === 28 ? ' (zaman aşımı)' : '' ?></td></tr>
      <tr><th>GİB mesajı</th><td><?= e($probe['message'] ?: '-') ?></td></tr>
    </tbody>
  </table></div>
</section>
<?php endif; ?>

<section class="card">
  <h2>Sunucu ortamı</h2>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Kontrol</th><th>Değer</th><th>Durum</th></tr></thead>
    <tbody>
    <?php foreach ($checks as [$name, $value, $st]): ?>
      <tr><td><?= e($name) ?></td><td><?= e($value) ?></td><td><span class="badge badge-<?= e($st) ?>"><?= e($label[$st] ?? $st) ?></span></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>

<section class="card">
  <h2>Son e-Arşiv kayıtları</h2>
  <p class="muted">Kullanıcı ekrandaki "Kod: …" bilgisini ilettiğinde ilgili satır burada (ve storage/logs altında) bulunur. Kayıtlarda kimlik bilgisi yoktur.</p>
  <?php if (!$logs): ?>
    <p class="muted">Bu ay kayıt yok.</p>
  <?php else: ?>
    <pre class="code" style="white-space:pre-wrap;word-break:break-word;font-size:var(--fs-xs);max-height:420px;overflow:auto"><?= e(implode("\n", $logs)) ?></pre>
  <?php endif; ?>
</section>
