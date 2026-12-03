<?php
/** @var App\Core\View $this */
$t = $tool ?? [];
$isNew = empty($t['id']);
$this->layout('layouts/admin', ['title' => $isNew ? 'Yeni araç' : ($t['name'] ?? 'Araç'), 'active' => 'araclar']);
$faq = [];
if (isset($t['faq_q'])) {
    foreach ((array) $t['faq_q'] as $i => $q) { $faq[] = ['q' => $q, 'a' => $t['faq_a'][$i] ?? '']; }
} elseif (!empty($t['faq_json'])) {
    $faq = json_decode((string) $t['faq_json'], true) ?: [];
}
$faq[] = ['q' => '', 'a' => ''];
$v = static fn (string $k, string $d = '') => (string) ($t[$k] ?? $d);
?>
<div class="page-head">
  <h1><?= $isNew ? 'Yeni araç' : e($t['name']) ?></h1>
  <div class="row-gap">
    <?php if (!$isNew): ?><a class="btn btn-ghost" href="<?= e(path('/araclar/' . $t['slug'])) ?>" target="_blank" rel="noopener"><?= icon('external') ?> Görüntüle</a><?php endif; ?>
    <a class="btn btn-ghost" href="<?= e(admin_path('araclar')) ?>">Listeye dön</a>
  </div>
</div>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="grid-form">
  <?= csrf_field() ?>
  <div class="card col-main">
    <label class="fld"><span>Araç adı (H1)</span><input type="text" name="name" required maxlength="160" value="<?= e($v('name')) ?>"></label>
    <div class="fld-row">
      <label class="fld"><span>Slug (URL)</span><input type="text" name="slug" maxlength="120" value="<?= e($v('slug')) ?>" placeholder="kdv-hesaplama"><small>Boş bırakılırsa addan üretilir. Adres: /araclar/slug</small></label>
      <label class="fld"><span>Menü etiketi</span><input type="text" name="menu_label" maxlength="80" value="<?= e($v('menu_label')) ?>"><small>Boşsa araç adı kullanılır.</small></label>
    </div>
    <label class="fld"><span>Kısa açıklama</span><textarea name="short_desc" rows="2" maxlength="300" data-count><?= e($v('short_desc')) ?></textarea><small>Kartlarda ve varsayılan meta açıklamada kullanılır (150-160 karakter ideal).</small></label>
    <label class="fld"><span>Arama anahtar kelimeleri (virgülle)</span><textarea name="keywords" rows="2" maxlength="500" data-count placeholder="sgk taksit, bağkur taksit, prim borcu tecil"><?= e($v('keywords')) ?></textarea><small>Site içi aramada addan sonra en yüksek ağırlıkla aranır. Kullanıcıların yazabileceği kısaltma ve halk dilindeki ifadeleri ekleyin (en fazla 500 karakter).</small></label>
    <label class="fld"><span>Giriş metni</span><textarea name="intro" rows="3"><?= e($v('intro')) ?></textarea><small>Aracın hemen üstünde görünen 1-2 cümle.</small></label>
    <label class="fld"><span>Rehber içerik (HTML)</span><textarea name="content" rows="16" class="code"><?= e($v('content')) ?></textarea><small>İzin verilen etiketler: h2, h3, p, ul, ol, li, table, a, strong, em, blockquote. Betik ve stil öznitelikleri temizlenir. İçerikte ve SSS'de güncel değer yer tutucuları kullanılabilir (ör. <code>{{kira:oran}}</code>, <code>{{reeskont:oran}}</code>, <code>{{tablo:kredikarti}}</code>; liste: Sayfalar düzenleme ekranı).</small></label>

    <fieldset class="faq-edit">
      <legend>Sıkça sorulan sorular</legend>
      <div data-repeat>
      <?php foreach ($faq as $f): ?>
        <div class="faq-row">
          <input type="text" name="faq_q[]" placeholder="Soru" value="<?= e($f['q']) ?>">
          <textarea name="faq_a[]" rows="2" placeholder="Cevap"><?= e($f['a']) ?></textarea>
        </div>
      <?php endforeach; ?>
      </div>
      <button type="button" class="btn btn-ghost btn-sm" data-repeat-add><?= icon('plus') ?> Soru ekle</button>
    </fieldset>
  </div>

  <aside class="card col-side">
    <label class="check"><input type="checkbox" name="is_active" value="1" <?= (int) $v('is_active', '0') ? 'checked' : '' ?>> Yayında</label>
    <label class="check"><input type="checkbox" name="is_featured" value="1" <?= (int) $v('is_featured', '0') ? 'checked' : '' ?>> Ana sayfada öne çıkar</label>
    <label class="fld"><span>Kategori</span>
      <select name="category_id"><option value="">—</option>
        <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $v('category_id') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
      </select></label>
    <label class="fld"><span>Modül</span>
      <select name="module"><option value="">— (henüz kodu yok)</option>
        <?php foreach ($modules as $m): ?><option value="<?= e($m) ?>" <?= $v('module') === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
      </select></label>
    <label class="fld"><span>Durum etiketi</span>
      <select name="status">
        <?php foreach (['live' => 'Hazır', 'beta' => 'Beta', 'planned' => 'Planlandı'] as $k => $l): ?><option value="<?= $k ?>" <?= $v('status', 'planned') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
      </select></label>
    <label class="fld"><span>Sıra</span><input type="number" name="sort_order" value="<?= e($v('sort_order', '0')) ?>"></label>
    <label class="fld"><span>İkon adı</span><input type="text" name="icon" value="<?= e($v('icon', 'calc')) ?>"><small>assets/img/icons.svg içindeki sembol.</small></label>
    <label class="fld"><span>Üst görsel</span>
      <select name="hero_media_key"><option value="">—</option>
        <?php foreach ($media as $m): ?><option value="<?= e($m['mkey']) ?>" <?= $v('hero_media_key') === $m['mkey'] ? 'selected' : '' ?>><?= e($m['title']) ?></option><?php endforeach; ?>
      </select></label>
    <label class="fld"><span>İçeriği kontrol eden</span><input type="text" name="reviewed_by" maxlength="160" value="<?= e($v('reviewed_by')) ?>" placeholder="Ör. SMMM Ad Soyad"><small>Sayfada "kontrol eden" bilgisi olarak görünür.</small></label>
    <button class="btn btn-primary btn-block" type="submit">Kaydet</button>
  </aside>
</form>
