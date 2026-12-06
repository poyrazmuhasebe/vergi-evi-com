<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Özet', 'active' => '']); ?>
<div class="page-head">
  <h1>Özet</h1>
  <?php if (App\Core\Yetki::menuGorebilir($admin, 'onbellek-temizle')): ?><form method="post" action="<?= e(admin_path('onbellek-temizle')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('refresh') ?> Önbelleği temizle</button></form><?php endif; ?>
</div>
<?php if ($health): ?>
<section class="card" id="kurulum-kontrolleri">
  <h2>Kurulum kontrolleri</h2>
  <ul class="health-list">
  <?php foreach ($health as $h): ?>
    <li class="alert <?= $h['level'] === 'error' ? 'alert-error' : 'alert-warning' ?>"><?= icon('alert') ?> <span><?= e($h['message']) ?></span></li>
  <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
<div class="stats">
  <?php if (App\Core\Yetki::menuGorebilir($admin, 'araclar')): ?><a class="stat" href="<?= e(admin_path('araclar')) ?>"><b><?= (int) $stats['tools_active'] ?> / <?= (int) $stats['tools_total'] ?></b><span>Yayındaki araç</span></a><?php endif; ?>
  <?php if (App\Core\Yetki::menuGorebilir($admin, 'kategoriler')): ?><a class="stat" href="<?= e(admin_path('kategoriler')) ?>"><b><?= (int) $stats['categories'] ?></b><span>Aktif kategori</span></a><?php endif; ?>
  <?php if (App\Core\Yetki::menuGorebilir($admin, 'sayfalar')): ?><a class="stat" href="<?= e(admin_path('sayfalar')) ?>"><b><?= (int) $stats['pages'] ?></b><span>Sayfa</span></a><?php endif; ?>
  <?php if (App\Core\Yetki::menuGorebilir($admin, 'gorseller')): ?><a class="stat" href="<?= e(admin_path('gorseller')) ?>"><b><?= (int) $stats['media_custom'] ?> / <?= (int) $stats['media_total'] ?></b><span>Özelleştirilmiş görsel</span></a><?php endif; ?>
  <?php if (App\Core\Yetki::menuGorebilir($admin, 'seo')): ?><a class="stat <?= $stats['seo_missing'] ? 'stat-warn' : '' ?>" href="<?= e(admin_path('seo')) ?>"><b><?= (int) $stats['seo_missing'] ?></b><span>Özel SEO başlığı olmayan aktif araç</span></a><?php endif; ?>
  <?php if (App\Core\Yetki::menuGorebilir($admin, 'hata-bildirimleri')): ?><a class="stat <?= $stats['hata_yeni'] ? 'stat-warn' : '' ?>" href="<?= e(admin_path('hata-bildirimleri?durum=yeni')) ?>"><b><?= (int) $stats['hata_yeni'] ?></b><span>Yeni hata bildirimi</span></a><?php endif; ?>
  <?php if (App\Core\Yetki::menuGorebilir($admin, 'kurum-talepleri')): ?><a class="stat <?= $stats['talep_bekleyen'] ? 'stat-warn' : '' ?>" href="<?= e(admin_path('kurum-talepleri')) ?>"><b><?= (int) $stats['talep_bekleyen'] ?></b><span>Bekleyen numara talebi</span></a><?php endif; ?>
  <?php if ($isAdmin): ?><a class="stat <?= $errors7 ? 'stat-warn' : '' ?>" href="<?= e(admin_path('gunluk')) ?>"><b><?= (int) $errors7 ?></b><span>Son 7 günde hata kaydı</span></a><?php endif; ?>
</div>

<?php if (!empty($og) && is_array($og)): ?>
<section class="card og-panel-ozet" aria-labelledby="og-panel-ozet-baslik">
  <div class="page-head"><h2 id="og-panel-ozet-baslik">Otomatik güncelleme</h2>
    <a class="btn btn-ghost btn-sm" href="<?= e(admin_path('otomatik-guncelleme/notlar')) ?>">Güncelleme notları</a></div>
  <?php if (empty($og['aktif'])): ?><p class="muted">Otomatik güncelleme kapalı; değerler yalnız panelden elle sorgulanır.</p><?php endif; ?>
  <div class="stats">
    <a class="stat <?= (int) $og['alarm'] > 0 ? 'stat-warn' : '' ?>" href="<?= e(admin_path('otomatik-guncelleme/notlar?onem=alarm&okunmamis=1')) ?>#notlar"><b><?= (int) $og['alarm'] ?></b><span>Okunmamış alarm</span></a>
    <a class="stat <?= (int) $og['uyari'] > 0 ? 'stat-warn' : '' ?>" href="<?= e(admin_path('otomatik-guncelleme/notlar?onem=uyari&okunmamis=1')) ?>#notlar"><b><?= (int) $og['uyari'] ?></b><span>Okunmamış uyarı</span></a>
    <a class="stat <?= (int) $og['bekleyen'] > 0 ? 'stat-warn' : '' ?>" href="<?= e(admin_path('otomatik-guncelleme/notlar')) ?>#oneriler"><b><?= (int) $og['bekleyen'] ?></b><span>Onay bekleyen öneri</span></a>
    <a class="stat <?= (int) $og['karantina'] > 0 ? 'stat-warn' : '' ?>" href="<?= e(admin_path('otomatik-guncelleme/notlar')) ?>#karantina"><b><?= (int) $og['karantina'] ?></b><span>Karantina (son 7 gün)</span></a>
  </div>
  <?php if (is_array($og['ozet'] ?? null)): ?><p class="og-gece-ozet"><strong>Son gece özeti:</strong> <?= e((string) $og['ozet']['baslik']) ?></p>
  <?php elseif (!empty($og['aktif'])): ?><p class="muted">Henüz gece özeti yok (ilk cron koşusundan sonra görünür).</p><?php endif; ?>
</section>
<?php endif; ?>

<section class="card">
  <h2>Son işlemler</h2>
  <?php if (!$logs): ?>
    <p class="muted">Henüz kayıt yok.</p>
  <?php else: ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Tarih</th><th>Yönetici</th><th>İşlem</th><th>Ayrıntı</th></tr></thead>
    <tbody>
    <?php $actionLabels = [
        'arac_durum' => 'Araç yayın durumu', 'arac_ekle' => 'Araç eklendi', 'arac_guncelle' => 'Araç güncellendi', 'ayar_kaydet' => 'Ayarlar kaydedildi',
        'cikis' => 'Çıkış', 'giris' => 'Giriş', 'gorsel_varsayilan' => 'Görsel varsayılana döndü', 'gorsel_yukle' => 'Görsel yüklendi',
        'kategori_kaydet' => 'Kategori kaydedildi', 'kurum_talep_onayla' => 'Numara talebi onaylandı', 'kurum_talep_reddet' => 'Numara talebi reddedildi',
        'kurum_talep_duzenle' => 'Numara talebi düzenlendi', 'kurum_talep_not' => 'Numara talebi notu', 'kurum_talep_temizle' => 'Eski numara talepleri silindi', 'kategori_sil' => 'Kategori silindi', 'kod_esitle' => 'Kod ile eşitlendi', 'kurulum' => 'İlk kurulum',
        'menu_kaydet' => 'Menü kaydedildi', 'menu_sil' => 'Menü öğesi silindi', 'onbellek_temizle' => 'Önbellek temizlendi', 'parola' => 'Parola değişti',
        'robots_kaydet' => 'robots.txt kaydedildi', 'sayfa_kaydet' => 'Sayfa kaydedildi', 'sayfa_sil' => 'Sayfa silindi', 'seo_kaydet' => 'SEO kaydedildi',
        'veritabani_guncelle' => 'Veritabanı güncellendi', 'yonetici_kaydet' => 'Yönetici kaydedildi',
    ]; ?>
    <?php // İşlem kaydı izni olmayan rol yalnız kendi işlemlerini görür (diğer yöneticilerin etkinliği yetki dışıdır).
    if (!App\Core\Yetki::izinVar($admin, 'islem_kaydi')) { $logs = array_values(array_filter($logs, static fn ($l) => (int) $l['admin_id'] === (int) $admin['id'])); } ?>
    <?php foreach ($logs as $l): ?>
      <tr><td class="nowrap"><?= e(date('d.m.Y H:i', strtotime($l['created_at']))) ?></td><td><?= e($l['username'] ?? '-') ?></td><td><?= e($actionLabels[$l['action']] ?? $l['action']) ?></td><td><?= e($l['detail']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
