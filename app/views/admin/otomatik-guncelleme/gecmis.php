<?php
/**
 * Otomatik güncelleme: tüm geçmiş (sayfalı). Değişkenler (GORUNUM-VERILERI.md): $kayitlar, $sayfa, $sayfaSayisi, $toplam, $f (kod/durum/onay),
 * $kaynaklar, $yollar. Süzgeç GET ile (JS kapalıyken de çalışır).
 *
 * @var App\Core\View $this
 */
use App\Core\AdminListe as L;

$this->layout('layouts/admin', ['title' => 'Otomatik güncelleme geçmişi', 'active' => 'otomatik-guncelleme']);
$kayitlar = isset($kayitlar) && is_array($kayitlar) ? array_values($kayitlar) : [];
$sayfa = max(1, (int) ($sayfa ?? 1));
$sayfaSayisi = max(1, (int) ($sayfaSayisi ?? 1));
$toplam = (int) ($toplam ?? count($kayitlar));
$f = isset($f) && is_array($f) ? $f : [];
$f = ['kod' => (string) ($f['kod'] ?? ''), 'durum' => (string) ($f['durum'] ?? ''), 'onay' => (string) ($f['onay'] ?? '')];
$yollar = isset($yollar) && is_array($yollar) ? $yollar : [];
$kaynakAdi = [];
foreach ((array) ($kaynaklar ?? []) as $k) {
    if (is_array($k) && isset($k['kod'])) {
        $kaynakAdi[(string) $k['kod']] = (string) ($k['ad'] ?? $k['kod']);
    }
}
asort($kaynakAdi);
$durumlar = ['guncel' => 'Güncel', 'guncelleme_var' => 'Güncelleme var', 'hata' => 'Hata', 'karantina' => 'Karantina', 'eksik' => 'Eksik',
    'okunamadi' => 'Okunamadı', 'izleme' => 'Düzenleme bildirimi'];
$onaylar = ['yok' => 'Onay gerekmedi', 'bekliyor' => 'Onay bekliyor', 'onaylandi' => 'Onaylandı', 'reddedildi' => 'Reddedildi', 'geri_alindi' => 'Geri alındı',
    'incelenecek' => 'İncelenecek', 'incelendi' => 'İncelendi'];
$altYol = 'otomatik-guncelleme/gecmis';
?>
<div class="page-head"><h1>Otomatik güncelleme geçmişi</h1>
  <a class="btn btn-ghost btn-sm" href="<?= e(admin_path('otomatik-guncelleme')) ?>">← Otomatik güncelleme</a></div>

<form method="get" action="<?= e(admin_path($altYol)) ?>" class="liste-suzgec" role="search" aria-label="Geçmişi süz">
  <label class="fld"><span>Kaynak</span><select name="kod"><option value="">Tümü</option>
    <?php foreach ($kaynakAdi as $v => $t): ?><option value="<?= e((string) $v) ?>"<?= $f['kod'] === (string) $v ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
  <label class="fld"><span>Sonuç</span><select name="durum"><option value="">Tümü</option>
    <?php foreach ($durumlar as $v => $t): ?><option value="<?= e($v) ?>"<?= $f['durum'] === $v ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
  <label class="fld"><span>Onay</span><select name="onay"><option value="">Tümü</option>
    <?php foreach ($onaylar as $v => $t): ?><option value="<?= e($v) ?>"<?= $f['onay'] === $v ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
  <div class="fld liste-suzgec-dugme"><span aria-hidden="true">&nbsp;</span><span class="og-dugme-cift">
    <button class="btn btn-ghost" type="submit">Filtrele</button>
    <a class="btn btn-ghost" href="<?= e(admin_path($altYol)) ?>">Temizle</a></span></div>
</form>

<section class="card og-gecmis" aria-label="Geçmiş kayıtları">
  <?= L::ozet($altYol, $f, $toplam, $toplam, $sayfa, $sayfaSayisi, 'kayıt') ?>
  <?php if (!$kayitlar): ?>
    <?= L::bos($altYol, $f) ?>
  <?php else: ?>
    <?= $this->insert('admin/otomatik-guncelleme/_gecmis-tablo', ['rows' => $kayitlar, 'kaynakAdi' => $kaynakAdi,
        'geriAlTaban' => isset($yollar['gecmis_geri_al']) ? (string) $yollar['gecmis_geri_al'] : admin_path('otomatik-guncelleme/gecmis')]) ?>
    <?= L::sayfaNav($altYol, $f, $sayfa, $sayfaSayisi, 'Geçmiş sayfaları') ?>
  <?php endif; ?>
</section>
