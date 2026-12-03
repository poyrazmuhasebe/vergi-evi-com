<?php
/** @var App\Core\View $this */
use App\Core\AdminListe as L;

$this->layout('layouts/admin', ['title' => 'Menü', 'active' => 'menu']);
$byLoc = ['header' => [], 'footer' => []];
foreach ($items as $i) { $byLoc[$i['location']][] = $i; }
$parents = array_filter($all, static fn ($i) => (int) $i['parent_id'] === 0);
$form = static function (array $i = []) use ($parents): string {
    ob_start(); ?>
  <form method="post" action="<?= e(admin_path('menu/kaydet')) ?>" class="menu-form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($i['id'] ?? 0) ?>">
    <input type="text" name="label" placeholder="Etiket" required maxlength="120" value="<?= e($i['label'] ?? '') ?>" aria-label="Etiket">
    <input type="text" name="url" placeholder="/adres veya https://" maxlength="300" value="<?= e($i['url'] ?? '') ?>" aria-label="Bağlantı">
    <select name="item_type" aria-label="Tür">
      <?php foreach (App\Core\Menu::TYPES as $tv => $tl): ?><option value="<?= e($tv) ?>" <?= ($i['item_type'] ?? 'link') === $tv ? 'selected' : '' ?>><?= e($tl) ?></option><?php endforeach; ?>
    </select>
    <select name="location" aria-label="Konum">
      <option value="header" <?= ($i['location'] ?? 'header') === 'header' ? 'selected' : '' ?>>Üst menü</option>
      <option value="footer" <?= ($i['location'] ?? '') === 'footer' ? 'selected' : '' ?>>Alt menü</option>
    </select>
    <select name="parent_id" aria-label="Üst öğe"><option value="0">Üst öğe yok</option>
      <?php foreach ($parents as $p): if ((int) $p['id'] === (int) ($i['id'] ?? -1)) continue; ?><option value="<?= (int) $p['id'] ?>" <?= (int) ($i['parent_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['label']) ?></option><?php endforeach; ?>
    </select>
    <input type="number" name="sort_order" value="<?= (int) ($i['sort_order'] ?? 0) ?>" class="w-num" aria-label="Sıra">
    <label class="check"><input type="checkbox" name="is_active" value="1" <?= (int) ($i['is_active'] ?? 1) ? 'checked' : '' ?>> Aktif</label>
    <label class="check"><input type="checkbox" name="new_tab" value="1" <?= (int) ($i['new_tab'] ?? 0) ? 'checked' : '' ?>> Yeni sekme</label>
    <button class="btn btn-primary btn-sm" type="submit"><?= empty($i['id']) ? 'Ekle' : 'Kaydet' ?></button>
  </form>
<?php return (string) ob_get_clean(); };
?>
<div class="page-head"><h1>Menü yönetimi</h1></div>
<div class="muted">
  <p>Menü türleri:</p>
  <ul>
    <li><strong>Bağlantı</strong> — sabit adres. Üst menüde bir bağlantının altına "Üst öğe" seçerek alt öğe eklerseniz açılır menü olur (ör. Kaynaklar → Rehberler, Kurum Numaraları); JS kapalıyken başlık kendi adresine gider.</li>
    <li><strong>Araçlar mega menüsü</strong> — aktif kategori ve araçlardan otomatik oluşur (kategori başına 6 araç + "Tümü"); alt menüde kategori listesi olarak görünür. Yeni araç eklediğinizde menüye kendiliğinden girer.</li>
    <li><strong>Bölüm sayfaları</strong> — bağlantı bir bölüm adresi olmalıdır (<code>/oranlar</code> veya <code>/rehber</code>); o bölümdeki aktif sayfalar sıra numarasına göre otomatik listelenir, en altta "Tümü" bağlantısı bulunur. Bölümde <a href="<?= e(admin_path('sayfa-kategorileri')) ?>">sayfa kategorisi</a> varsa sayfalar kategori sütunlarına ayrılır.</li>
    <li><strong>Vurgulu düğme</strong> — üst menünün sağında, arama ve tema düğmelerinin yanında düğme olarak gösterilir (ör. e-Arşiv Fatura). Mobil menüde en altta yer alır.</li>
  </ul>
  <p>Üst menü 1024 px ve üzerinde tek satırdır; 5–6 kök öğeyi geçmemesi önerilir.</p>
</div>
<form method="get" class="liste-suzgec" role="search" aria-label="Menü öğelerini süz" data-liste>
  <label class="fld fld-q"><span>Ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Etiket ya da bağlantı" autocomplete="off" maxlength="80"></label>
  <label class="fld"><span>Konum</span><select name="konum"><option value="">Tümü</option>
    <option value="header"<?= $f['konum'] === 'header' ? ' selected' : '' ?>>Üst menü</option>
    <option value="footer"<?= $f['konum'] === 'footer' ? ' selected' : '' ?>>Alt menü</option></select></label>
  <label class="fld"><span>Tür</span><select name="tur"><option value="">Tümü</option>
    <?php foreach (App\Core\Menu::TYPES as $tv => $tl): ?><option value="<?= e($tv) ?>"<?= $f['tur'] === $tv ? ' selected' : '' ?>><?= e($tl) ?></option><?php endforeach; ?></select></label>
  <label class="fld"><span>Durum</span><select name="durum"><option value="">Tümü</option>
    <option value="aktif"<?= $f['durum'] === 'aktif' ? ' selected' : '' ?>>Aktif</option>
    <option value="pasif"<?= $f['durum'] === 'pasif' ? ' selected' : '' ?>>Pasif</option></select></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>
<div data-liste-sonuc>
<?= L::ozet('menu', $f, count($items), count($all), 1, 1, 'menü öğesi') ?>
<?php if (!$items): ?><?= L::bos('menu', $f) ?><?php endif; ?>
<?php foreach (['header' => 'Üst menü', 'footer' => 'Alt menü'] as $loc => $label): if (!$byLoc[$loc] && L::etkin($f)) { continue; } ?>
<section class="card">
  <h2><?= $label ?></h2>
  <?php foreach ($byLoc[$loc] as $i): ?>
    <div class="menu-item <?= (int) $i['parent_id'] ? 'is-child' : '' ?>">
      <?= $form($i) ?>
      <form method="post" action="<?= e(admin_path('menu/' . $i['id'] . '/sil')) ?>"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit" data-confirm="Bu menü öğesi (ve alt öğeleri) silinsin mi?">Sil</button></form>
    </div>
  <?php endforeach; ?>
</section>
<?php endforeach; ?>
</div>
<section class="card"><h2>Yeni menü öğesi</h2><?= $form() ?></section>
<?= L::betikler() ?>
