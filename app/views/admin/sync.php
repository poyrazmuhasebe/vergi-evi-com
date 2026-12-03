<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Kod ile eşitle', 'active' => 'esitle']);
$stateLabel = [
    'code' => ['Kod güncellendi', 'badge-ok', 'Panelde değiştirilmemiş; güvenle güncellenebilir.'],
    'conflict' => ['Panelde düzenlenmiş', 'badge-beta', 'Son eşitlemeden sonra panelde değiştirilmiş. Güncellerseniz panel düzenlemesi kaybolur.'],
    'unknown' => ['Geçmiş yok', 'badge', 'Daha önce eşitlenmemiş; panelde düzenlenip düzenlenmediği bilinmiyor.'],
];
$c = $diff['counts'];
?>
<div class="page-head"><h1>Kod ile eşitle</h1></div>
<p class="muted">Sunucuya yeni dosyalar yükledikten sonra bu ekranı açın. Önce veritabanı güncellemeleri uygulanır, ardından araçların kod
klasöründeki (<code>app/tools/&lt;modül&gt;/meta.php</code>) içerik, SSS ve durum bilgileri seçtiğiniz alanlar için veritabanına aktarılır.
Yıllık parametrelerin var olan değerleri hiçbir zaman değiştirilmez; yalnızca eksik olanlar eklenir.</p>

<section class="card">
  <h2>Veritabanı sürümü: <?= e($version) ?></h2>
  <?php if ($pending): ?>
    <div class="alert alert-warning"><?= count($pending) ?> bekleyen veritabanı güncellemesi var. Uygulamadan önce cPanel'den veritabanı yedeği almanız önerilir.</div>
    <ul><?php foreach ($pending as $v => $d): ?><li><code><?= e($v) ?></code> <?= e($d) ?></li><?php endforeach; ?></ul>
    <form method="post" action="<?= e(admin_path('esitle/veritabani')) ?>"><?= csrf_field() ?>
      <button class="btn btn-primary" type="submit">Veritabanını güncelle</button></form>
  <?php else: ?>
    <p class="muted">Veritabanı güncel.</p>
  <?php endif; ?>
</section>

<?php if (!$pending): ?>
<form method="post" action="<?= e(admin_path('esitle')) ?>" class="sync-form">
  <?= csrf_field() ?>
  <section class="card">
    <h2>Araç içerikleri</h2>
    <?php if (!$diff['tools']): ?>
      <p class="muted">Tüm araçların veritabanı kaydı kodla aynı.</p>
    <?php else: ?>
      <p><?= (int) $c['code'] ?> güvenli güncelleme, <?= (int) $c['conflict'] ?> panelde düzenlenmiş alan, <?= (int) $c['unknown'] ?> geçmişi olmayan alan,
        <?= (int) $c['missing'] ?> veritabanında kaydı olmayan araç. Güvenli güncellemeler önceden seçilidir.</p>
      <p><button type="button" class="btn btn-ghost btn-sm" data-sync-all>Tümünü seç</button>
         <button type="button" class="btn btn-ghost btn-sm" data-sync-safe>Yalnızca güvenli olanlar</button></p>
      <?php foreach ($diff['tools'] as $t): ?>
        <details class="sync-tool" <?= $t['missing'] ? '' : 'open' ?>>
          <summary><strong><?= e($t['name']) ?></strong> <small class="muted">/<?= e($t['slug']) ?> · <?= e($t['module']) ?></small></summary>
          <?php if ($t['missing']): ?>
            <?php if ($t['insertable']): ?>
              <label class="check"><input type="checkbox" name="yeni[]" value="<?= e($t['slug']) ?>" checked> Aracı pasif olarak ekle (yayına almak için Araçlar ekranını kullanın)</label>
            <?php else: ?>
              <p class="muted">Bu araç veritabanında yok ve meta.php'de ad/kategori bilgisi bulunmuyor. <a href="<?= e(admin_path('araclar/yeni')) ?>">Yeni araç</a> ekranından
                slug <code><?= e($t['slug']) ?></code> ve modül <code><?= e($t['module']) ?></code> ile ekleyin, sonra bu ekrana dönün.</p>
            <?php endif; ?>
          <?php else: foreach ($t['fields'] as $f => $x): [$lbl, $cls, $help] = $stateLabel[$x['state']]; ?>
            <div class="sync-field">
              <label class="check"><input type="checkbox" name="f[<?= e($t['slug']) ?>][]" value="<?= e($f) ?>" data-state="<?= e($x['state']) ?>" <?= $x['state'] === 'code' ? 'checked' : '' ?>>
                <?= e(App\Core\CodeSync::FIELDS[$f] ?? $f) ?> <span class="badge <?= e($cls) ?>" title="<?= e($help) ?>"><?= e($lbl) ?></span></label>
              <details><summary class="muted">Farkı göster</summary>
                <pre class="sync-diff"><?php foreach ($x['lines'] as [$k, $line]): ?><span class="d<?= $k === '+' ? 'a' : ($k === '-' ? 'r' : 'c') ?>"><?= e($k === '…' ? '…' : $k . ' ' . $line) ?></span>
<?php endforeach; ?></pre>
                <p class="muted"><small>"−" veritabanındaki (şu an yayında), "+" koddaki değer.</small></p>
              </details>
            </div>
          <?php endforeach; endif; ?>
        </details>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>Eksik parametreler</h2>
    <?php if (!$diff['settings']): ?>
      <p class="muted">Eksik parametre yok.</p>
    <?php else: ?>
      <?php foreach ($diff['settings'] as $s): ?>
        <label class="check"><input type="checkbox" name="s[]" value="<?= e($s['key']) ?>" checked>
          <?= e($s['label'] ?: $s['key']) ?> = <code><?= e($s['value']) ?></code> <small class="muted">(<?= e($s['tool']) ?>)</small></label>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <?php if ($diff['tools'] || $diff['settings']): ?>
    <p><button class="btn btn-primary" type="submit">Seçilenleri eşitle</button></p>
  <?php endif; ?>
</form>
<?php endif; ?>
