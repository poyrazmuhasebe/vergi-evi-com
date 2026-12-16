<?php
/** @var App\Core\View $this */
use App\Core\Duyurular;

$this->layout('layouts/admin', ['title' => 'Haberler (resmî kaynaklar)', 'active' => 'resmi-duyurular']);
$zaman = static fn (?string $v): string => $v ? date('d.m.Y H:i', strtotime($v)) : '—';
$q = static function (array $ek) use ($kaynak, $sayfa): string {
    $p = array_filter(array_merge(['kaynak' => $kaynak, 'sayfa' => $sayfa > 1 ? (string) $sayfa : ''], $ek), static fn ($v) => $v !== '' && $v !== null);
    return admin_path('resmi-duyurular') . ($p ? '?' . http_build_query($p, '', '&', PHP_QUERY_RFC3986) : '');
};
$hataUyari = (bool) array_filter($durumlar, static fn ($d) => $d['aktif'] && $d['ardisik_hata'] >= Duyurular::UYARI_ESIGI);
$bayatUyari = (bool) array_filter($durumlar, static fn ($d) => $d['bayat']);
?>
<div class="page-head"><h1>Haberler (resmî kaynaklar)</h1>
  <div class="row-gap">
    <form method="post" action="<?= e(admin_path('resmi-duyurular/cek')) ?>"><?= csrf_field() ?>
      <button class="btn btn-primary" type="submit"><?= icon('refresh') ?> Şimdi çek</button></form>
  </div>
</div>
<p class="muted">Sitedeki "Haberler" sayfası resmî kurumların duyuru listelerinden her gece 02:00'de toplanır. "Şimdi çek" iki çekim arasında
en az <?= App\Controllers\Admin\ResmiDuyurularController::CEK_BEKLEME_DK ?> dakika bekler. Yalnız başlık, tarih, kurum ve
resmî sayfanın bağlantısı saklanır; metin kopyalanmaz. Kaynak listesi koddadır (yalnız https ve .gov.tr adresler), buradan eklenemez.
İki yıldan eski kayıtlar kendiliğinden silinir. Gizlenen kayıt sitede görünmez, bir sonraki çekimde de geri gelmez.</p>

<?php if ($dosyaSorunlari): ?>
<div class="alert alert-error" role="alert">Gece çekimi bu dosyalara yazamıyor: <?= e(implode(', ', $dosyaSorunlari)) ?>. Büyük olasılıkla betik root ile
elle çalıştırıldı ve dosyalar root'a ait kaldı. Dosyaları silin ya da sahibini web sunucusu kullanıcısı yapın; cron bir sonraki gece doğru sahiple yeniden oluşturur.</div>
<?php endif; ?>
<?php if ($bayatUyari): ?>
<div class="alert alert-error" role="alert">Son <?= Duyurular::BAYAT_SAAT ?> saatte başarılı çekim olmayan kaynak var. Gece cron'unun eklendiğini, çalıştığını ve
<code>storage/logs/duyurular.log</code> dosyasını denetleyin.</div>
<?php endif; ?>
<?php if ($hataUyari): ?>
<div class="alert alert-error" role="alert">En az bir kaynak <?= Duyurular::UYARI_ESIGI ?> ya da daha fazla çekimdir üst üste hata veriyor; kurum sitesi
değişmiş ya da erişim engellenmiş olabilir. Bu kaynaktan yeni kayıt gelmiyor.</div>
<?php endif; ?>

<h2>Kaynaklar</h2>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>Kaynak</th><th>Durum</th><th>Son deneme</th><th>Son başarılı çekim</th><th>Ardışık hata</th><th>Son hata</th><th>Kayıt</th></tr></thead>
  <tbody>
  <?php foreach ($durumlar as $kod => $d): ?>
    <tr<?= $d['uyari'] ? ' class="satir-hata"' : '' ?>>
      <td><strong><?= e($d['ad']) ?></strong><br><code><?= e(parse_url(Duyurular::KAYNAKLAR[$kod]['liste'], PHP_URL_HOST) ?: '') ?></code></td>
      <td><?php if (!$d['aktif']): ?><span class="badge">Kapalı</span>
        <?php elseif ($d['uyari']): ?><span class="badge badge-err"><?= $d['bayat'] && $d['ardisik_hata'] < Duyurular::UYARI_ESIGI ? 'Çekim durmuş' : 'Uyarı' ?></span>
        <?php elseif ($d['ardisik_hata'] > 0): ?><span class="badge badge-warn">Son çekim hatalı</span>
        <?php elseif ($d['son_basari']): ?><span class="badge badge-ok">Çalışıyor</span>
        <?php else: ?><span class="badge">Henüz çekilmedi</span><?php endif; ?></td>
      <td class="nowrap"><?= e($zaman($d['son_deneme'])) ?></td>
      <td class="nowrap"><?= e($zaman($d['son_basari'])) ?></td>
      <td><?= $d['uyari'] ? '<strong class="text-err">' . (int) $d['ardisik_hata'] . '</strong>' : (int) $d['ardisik_hata'] ?></td>
      <td><?= e($d['son_hata'] !== '' ? $d['son_hata'] : ($d['aktif'] ? '' : 'Bu sunucudan erişilemediği için çekilmiyor.')) ?></td>
      <td><?= (int) $d['kayit_sayisi'] ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>

<h2>Kayıtlar</h2>
<nav class="row-gap" aria-label="Kaynağa göre süz">
  <a class="btn btn-sm <?= $kaynak === '' ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e($q(['kaynak' => '', 'sayfa' => ''])) ?>"<?= $kaynak === '' ? ' aria-current="page"' : '' ?>>Tümü</a>
  <?php foreach (Duyurular::KAYNAKLAR as $kod => $k): ?>
    <a class="btn btn-sm <?= $kaynak === $kod ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e($q(['kaynak' => $kod, 'sayfa' => ''])) ?>"<?= $kaynak === $kod ? ' aria-current="page"' : '' ?>><?= e($k['ad']) ?></a>
  <?php endforeach; ?>
</nav>
<p class="liste-ozet"><?= (int) $toplam ?> kayıt<?= $toplamSayfa > 1 ? ' · Sayfa ' . (int) $sayfa . ' / ' . (int) $toplamSayfa : '' ?></p>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>Tarih</th><th>Kaynak</th><th>Başlık</th><th>Durum</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="nowrap"><?= $r['yayim_tarihi'] !== null ? e(date('d.m.Y', strtotime((string) $r['yayim_tarihi'])))
        : ((int) $r['ilk_cekim'] ? '<span class="muted">Tarih belirtilmemiş</span>'
            : e(date('d.m.Y', strtotime((string) $r['bulundu']))) . ' <span class="muted">(bulunduğu gün)</span>') ?></td>
      <td><?= e(Duyurular::KAYNAKLAR[$r['kaynak']]['ad'] ?? $r['kaynak']) ?></td>
      <td><a href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($r['baslik']) ?></a></td>
      <td><?= (int) $r['gizli'] ? '<span class="badge badge-warn">Gizli</span>' : '<span class="badge badge-ok">Sitede</span>' ?></td>
      <td class="actions"><form method="post" action="<?= e(admin_path('resmi-duyurular/' . (int) $r['id'] . '/gizle')) ?>"><?= csrf_field() ?>
        <input type="hidden" name="kaynak" value="<?= e($kaynak) ?>"><input type="hidden" name="sayfa" value="<?= (int) $sayfa ?>">
        <button class="btn btn-ghost btn-sm" type="submit"><?= (int) $r['gizli'] ? 'Göster' : 'Gizle' ?><span class="sr-only">: <?= e($r['baslik']) ?></span></button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="muted">Kayıt yok. Kaynaklar henüz çekilmediyse "Şimdi çek" düğmesini kullanın.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php if ($toplamSayfa > 1): ?>
<nav class="pager row-gap" aria-label="Kayıt sayfaları">
  <?php for ($p = 1; $p <= $toplamSayfa; $p++): ?>
    <?php if ($p === $sayfa): ?><span class="btn btn-sm btn-primary" aria-current="page"><?= $p ?></span><?php else: ?><a class="btn btn-sm btn-ghost" href="<?= e($q(['sayfa' => $p > 1 ? (string) $p : ''])) ?>"><?= $p ?></a><?php endif; ?>
  <?php endfor; ?>
</nav>
<?php endif; ?>
