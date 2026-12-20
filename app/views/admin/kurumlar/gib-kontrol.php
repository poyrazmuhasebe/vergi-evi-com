<?php
/** @var App\Core\View $this */
/** Yönetim → Kurum Numaraları → GİB kontrolü: aylık GİB rehberi kontrolünün koşuları ve seçili koşunun farkları ($kosular, $secili). */
use App\Core\KurumKontrol\Kontrol;

$this->layout('layouts/admin', ['title' => 'GİB rehberi kontrolü', 'active' => 'kurum-numaralari']);
$durumAd = ['suruyor' => 'Sürüyor', 'tamam' => 'Tamamlandı', 'kuru' => 'Kuru deneme', 'durdu' => 'Tarama durdu', 'esik_asildi' => 'Eşik aşıldı',
    'uygulama_hatasi' => 'Uygulama geri alındı', 'yarida' => 'Yarıda kaldı'];
$durumSinif = ['tamam' => 'badge-ok', 'kuru' => 'badge-info', 'durdu' => 'badge-warn', 'esik_asildi' => 'badge-err', 'uygulama_hatasi' => 'badge-err', 'yarida' => 'badge-warn'];
$sinifAd = ['otomatik' => 'Uygulanan / uygulanabilir', 'bekliyor' => 'Onay bekleyen (elle işlenir)', 'bildirim' => 'Bilgi (bir kez bildirilir)', 'zaten' => 'Sitede zaten güncel'];
?>
<div class="page-head"><h1>GİB rehberi kontrolü</h1>
  <div class="row-gap"><a class="btn btn-ghost" href="<?= e(admin_path('kurum-numaralari')) ?>">Kurum numaraları</a></div>
</div>
<p class="muted">GİB "Adres ve Telefon Bilgileri" rehberi ayda bir taranır ve önceki taramayla karşılaştırılır. Yalnız güvenli değişiklikler
(mevcut kurumun mevcut birimindeki numara ya da dahili değişikliği, mevcut kuruma yeni numara) otomatik uygulanır; o da tarama eksiksiz bittiyse,
değişen satırlar %3'ün altındaysa, hiçbir ilde birim sayısı %20'den fazla düşmediyse ve satır panelden değiştirilmemişse. Silme, yeni kurum,
ad, adres ve tür değişiklikleri yalnız burada listelenir; kurumun düzenleme ekranından elle işleyin. Bir koşunun uyguladıkları komut satırından
geri alınabilir: <code>php app/cli/kurum-rehberi-kontrol.php --geri-al=ID</code>.</p>

<?php if (!$kosular): ?>
  <p>Henüz koşu yok.</p>
<?php else: ?>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th scope="col">Koşu</th><th scope="col">Başlangıç</th><th scope="col">Kapsam</th><th scope="col">Durum</th><th scope="col">İstek</th>
    <th scope="col">Uygulanan</th><th scope="col">Onay bekleyen</th><th scope="col">Not</th></tr></thead>
  <tbody>
  <?php foreach ($kosular as $k): $kid = (int) $k['id']; ?>
    <tr<?= $secili && (int) $secili['id'] === $kid ? ' aria-current="true"' : '' ?>>
      <td><a href="<?= e(admin_path('kurum-numaralari/gib-kontrol') . '?kosu=' . $kid) ?>">#<?= $kid ?></a></td>
      <td class="nowrap"><?= e(date('d.m.Y H:i', strtotime((string) $k['baslangic']) ?: 0)) ?></td>
      <td><?= $k['kapsam'] === 'il' ? 'Tek il' : '81 il' ?><?= (int) $k['kuru'] ? ' (kuru)' : '' ?></td>
      <td><span class="badge <?= $durumSinif[$k['durum']] ?? '' ?>"><?= e($durumAd[$k['durum']] ?? (string) $k['durum']) ?></span>
        <?php if ($k['geri_alindi'] !== null): ?><br><small class="muted">geri alındı</small><?php endif; ?></td>
      <td><?= (int) $k['istek'] ?></td>
      <td><?= (int) $k['uygulanan'] ?></td>
      <td><?= (int) $k['bekleyen'] ?></td>
      <td><?= e(mb_strimwidth((string) $k['mesaj'], 0, 160, '…')) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>

<?php if ($secili): $a = $secili['ayrinti']; $farklar = is_array($a['farklar'] ?? null) ? $a['farklar'] : []; $esik = is_array($a['esik'] ?? null) ? $a['esik'] : null; ?>
<section class="card" aria-labelledby="kosu-baslik">
  <h2 id="kosu-baslik">Koşu #<?= (int) $secili['id'] ?></h2>
  <?php if ((string) $secili['mesaj'] !== ''): ?><p><?= e((string) $secili['mesaj']) ?></p><?php endif; ?>
  <?php if ($esik): ?>
    <p class="muted">Değişen satır oranı %<?= e(number_format((float) ($esik['oran'] ?? 0) * 100, 1, ',', '.')) ?>
      (<?= (int) ($esik['etkilenen'] ?? 0) ?> / <?= (int) ($esik['toplam'] ?? 0) ?>)<?= !empty($esik['nedenler']) ? ' — eşik: ' . e(implode('; ', (array) $esik['nedenler'])) : '' ?>.</p>
  <?php endif; ?>
  <?php if ((int) ($a['fark_sayisi'] ?? 0) > count($farklar)): ?><p class="muted">İlk <?= count($farklar) ?> fark gösteriliyor (toplam <?= (int) $a['fark_sayisi'] ?>).</p><?php endif; ?>
  <?php if (!$farklar): ?>
    <p>Fark yok.</p>
  <?php else: foreach ($sinifAd as $sinif => $baslik): $liste = array_values(array_filter($farklar, static fn ($f) => ($f['sinif'] ?? '') === $sinif)); if (!$liste) { continue; } ?>
    <h3><?= e($baslik) ?> (<?= count($liste) ?>)</h3>
    <ul class="og-golge-liste">
      <?php foreach ($liste as $f): ?><li><?= e(Kontrol::farkMetni($f)) ?></li><?php endforeach; ?>
    </ul>
  <?php endforeach; endif; ?>
</section>
<?php endif; ?>
