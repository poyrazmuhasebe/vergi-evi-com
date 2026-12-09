<?php
/** @var App\Core\View $this */
use App\Core\Backup;

$this->layout('layouts/admin', ['title' => 'Yedekleme', 'active' => 'yedekleme']);
$turEtiket = ['sql' => 'Veritabanı', 'dosya' => 'Dosyalar', 'tam' => 'Tam'];
?>
<div class="page-head"><h1>Yedekleme</h1></div>

<p class="muted">Yedekler sunucuda <code>storage/backups/</code> klasöründe <?= Backup::RETENTION_DAYS ?> gün saklanır (web'den erişilemez), sonra kendiliğinden silinir; daha uzun saklamak istediğiniz yedeği indirin. İndirme ve silme için parolanızı yeniden girmeniz gerekir. Sunucunun gece otomatik yedeği bu ekrandan ayrıdır.</p>

<?php if (!$dirOk): ?><div class="alert alert-error" role="alert"><?= e($dirError) ?></div><?php endif; ?>
<?php if (!$zipOk): ?><div class="alert alert-warning">Sunucuda PHP zip eklentisi yok: yalnız veritabanı yedeği alınabilir.</div><?php endif; ?>
<?php if (!empty($status)): ?>
<div class="alert alert-info">Şu anda bir yedekleme sürüyor: <strong><?= e((string) ($status['name'] ?? '')) ?></strong>
  (<?= e((string) ($status['stage'] ?? '')) ?>, <?= (int) ($status['done'] ?? 0) ?> / <?= (int) ($status['total'] ?? 0) ?> dosya; son güncelleme <?= e((string) ($status['updated_at'] ?? '')) ?>). Sayfayı birkaç saniye sonra yenileyin.</div>
<?php endif; ?>
<?php if (!empty($cleaned)): ?><div class="alert alert-warning">Yarıda kalmış bir yedeklemenin <?= (int) $cleaned ?> geçici dosyası silindi (işlem büyük olasılıkla sunucunun süre sınırına takıldı). Büyük yedekleri "arka planda al" seçeneğiyle alın.</div><?php endif; ?>
<?php if (!empty($queued)): ?>
<div class="alert alert-info">Kuyrukta bekleyen <?= count($queued) ?> yedek isteği var (<?php foreach ($queued as $i => $q): ?><?= $i ? ', ' : '' ?><?= e(Backup::TYPES[$q['type']] ?? $q['type']) ?> · <?= e((string) ($q['queued_at'] ?? '')) ?><?php endforeach; ?>). Sunucudaki zamanlanmış görev (<code>app/cli/yedek.php</code>, dakikada bir) alır; birkaç dakika içinde listede görünmezse görevin kurulu olduğunu kontrol edin.</div>
<?php endif; ?>
<?php if (!empty($storageWarning)): ?><div class="alert alert-warning"><?= e($storageWarning) ?></div><?php endif; ?>

<section class="card yedek-olustur">
  <h2>Yeni yedek al</h2>
  <form method="post" action="<?= e(admin_path('yedekleme/olustur')) ?>">
    <?= csrf_field() ?>
    <fieldset class="fld yedek-tur">
      <legend>Yedek türü</legend>
      <div class="seg" role="radiogroup" aria-label="Yedek türü">
        <label><input type="radio" name="tur" value="tam" checked><span>Tam (SQL + dosyalar)</span></label>
        <label><input type="radio" name="tur" value="sql"><span>Yalnız veritabanı</span></label>
        <label><input type="radio" name="tur" value="dosya"<?= $zipOk ? '' : ' disabled' ?>><span>Yalnız dosyalar</span></label>
      </div>
      <small>Tam yedek tek zip dosyasıdır: <code>veritabani.sql</code> + <code>dosyalar/</code> + <code>BILGI.txt</code> (sürüm, içerik ve elle geri yükleme adımları).</small>
    </fieldset>
    <p class="muted yedek-kvkk">Her veritabanı yedeği yönetici parola özetlerini ve kişisel veri (KVKK: talep e-postaları, IP adresleri vb.) içerir; indirdiğiniz dosyayı erişimi kısıtlı bir yerde saklayın.</p>
    <label class="check"><input type="checkbox" name="yapilandirma" value="1"> <span>Yapılandırmayı dahil et (<code>app/config/config.php</code>)</span></label>
    <div class="alert alert-warning yedek-uyari">Yapılandırma dosyası <strong>veritabanı parolasını ve app_key'i</strong> içerir: bu yedeği ele geçiren, app_key ile şifrelenmiş sırları (ör. iki adımlı doğrulama anahtarları) da çözebilir. Dahil ederseniz yedeği yalnız güvenli bir yerde saklayın, e-postayla ya da paylaşımlı klasörle göndermeyin.</div>
    <label class="check"><input type="checkbox" name="gunlukler" value="1"> <span>Hata günlüklerini dahil et (<code>storage/logs</code>)</span></label>
    <label class="check"><input type="checkbox" name="arka" value="1"> <span>Arka planda al (sunucudaki zamanlanmış görev alır)</span></label>
    <?php if ($dumpBin): ?>
    <label class="check"><input type="checkbox" name="hizli" value="1"> <span>Veritabanını mysqldump ile dök (hızlı yol; sunucuda bulundu)</span></label>
    <?php endif; ?>
    <p class="muted">Veritabanı yaklaşık <?= e(Backup::human((int) $dbEstimate)) ?><?php if ($free !== null): ?> · diskte boş alan <?= e(Backup::human((int) $free)) ?><?php endif; ?>. Web isteği sunucuda en çok 120 saniye sürebilir: tahmini boyutu <?= e(Backup::human((int) $largeBytes)) ?> üzerindeki yedekler kendiliğinden arka plana (kuyruğa) alınır.</p>
    <button class="btn btn-primary" type="submit"<?= $dirOk ? '' : ' disabled' ?>><?= icon('download') ?> Yedeği oluştur</button>
  </form>
</section>

<section class="card">
  <h2>Kayıtlı yedekler <span class="badge"><?= count($backups) ?></span></h2>
  <?php if (!$backups): ?>
  <p class="muted">Henüz panelden alınmış yedek yok.</p>
  <?php else: ?>
  <div class="table-wrap"><table class="tbl yedek-tbl">
    <thead><tr><th>Tür</th><th>Tarih</th><th class="r">Boyut</th><th>İçerik</th><th>İndir / sil</th></tr></thead>
    <tbody>
    <?php foreach ($backups as $b): $m = $b['meta']; ?>
      <tr>
        <td><span class="badge <?= $b['type'] === 'tam' ? 'badge-ok' : 'badge-info' ?>"><?= e($turEtiket[$b['type']] ?? $b['type']) ?></span></td>
        <td><?= e(date('d.m.Y H:i', $olusma = strtotime((string) $b['created_at']) ?: time())) ?><?php if (!empty($m['by'])): ?><br><small class="muted"><?= e((string) $m['by']) ?></small><?php endif; ?><br><small class="muted">Silinme: <?= e(date('d.m.Y', $olusma + Backup::RETENTION_DAYS * 86400)) ?></small></td>
        <td class="r num"><?= e(Backup::human((int) $b['size'])) ?></td>
        <td class="yedek-icerik">
          <?php if (isset($m['tables'])): ?><?= (int) $m['tables'] ?> tablo, <?= number_format((int) ($m['rows'] ?? 0), 0, ',', '.') ?> satır<?php if (($m['method'] ?? '') === 'mysqldump'): ?> (mysqldump)<?php endif; ?><br><?php endif; ?>
          <?php if (isset($m['files'])): ?><?= number_format((int) $m['files'], 0, ',', '.') ?> dosya<br><?php endif; ?>
          <?php if (!empty($m['config_included'])): ?><span class="badge badge-warn">Yapılandırma dahil</span><br><?php endif; ?>
          <small class="muted"><?= e($b['name']) ?><?php if (!empty($m['git_commit'])): ?> · <?= e((string) $m['git_commit']) ?><?php endif; ?><?php if (!empty($m['migration'])): ?> · migration <?= e((string) $m['migration']) ?><?php endif; ?></small>
        </td>
        <td>
          <form method="post" action="<?= e(admin_path('yedekleme/indir')) ?>" class="inline-form yedek-islem">
            <?= csrf_field() ?>
            <input type="hidden" name="ad" value="<?= e($b['name']) ?>">
            <label class="sr-only" for="p-<?= e(substr(md5($b['name']), 0, 8)) ?>">Parolanız</label>
            <input type="password" id="p-<?= e(substr(md5($b['name']), 0, 8)) ?>" name="parola" required autocomplete="current-password" placeholder="Parolanız">
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('download') ?> İndir</button>
            <button class="btn btn-ghost btn-sm" type="submit" formaction="<?= e(admin_path('yedekleme/sil')) ?>" data-confirm="Bu yedek sunucudan kalıcı olarak silinsin mi?"><?= icon('trash') ?> Sil</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
