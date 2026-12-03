<?php
/** @var App\Core\View $this */
$p = $page ?? [];
$isNew = empty($p['id']);
$this->layout('layouts/admin', ['title' => $isNew ? 'Yeni sayfa' : $p['title'], 'active' => 'sayfalar']);
$v = static fn (string $k, string $d = '') => (string) ($p[$k] ?? $d);
?>
<div class="page-head"><h1><?= $isNew ? 'Yeni sayfa' : e($p['title']) ?></h1>
  <div class="row-gap"><?php if (!$isNew): ?><a class="btn btn-ghost" href="<?= e(path(App\Controllers\PageController::pathOf($p))) ?>" target="_blank" rel="noopener">Görüntüle</a><?php endif; ?><a class="btn btn-ghost" href="<?= e(admin_path('sayfalar')) ?>">Listeye dön</a></div></div>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <div class="fld-row">
    <label class="fld"><span>Başlık</span><input type="text" name="title" required maxlength="200" value="<?= e($v('title')) ?>"></label>
    <label class="fld"><span>Slug</span><input type="text" name="slug" maxlength="120" value="<?= e($v('slug')) ?>"></label>
  </div>
  <label class="fld"><span>Bölüm</span><select name="section">
    <option value="" <?= $v('section') === '' ? 'selected' : '' ?>>Kök sayfa (/slug)</option>
    <?php foreach (App\Controllers\PageController::SECTIONS as $sk => [$sl]): ?><option value="<?= e($sk) ?>" <?= $v('section') === $sk ? 'selected' : '' ?>><?= e($sl) ?> (/<?= e($sk) ?>/slug)</option><?php endforeach; ?>
  </select></label>
  <?php $catSel = (string) ($p['category_id'] ?? ''); ?>
  <div class="fld-row">
    <label class="fld"><span>Kategori (bölüm sayfaları)</span><select name="category_id">
      <option value=""<?= $catSel === '' ? ' selected' : '' ?>>Kategorisiz (menüde "Diğer")</option>
      <?php foreach (App\Controllers\PageController::SECTIONS as $sk => [$sl]): $sc = array_filter($categories ?? [], static fn ($c) => $c['section'] === $sk); if (!$sc) continue; ?>
      <optgroup label="<?= e($sl) ?> (/<?= e($sk) ?>)"><?php foreach ($sc as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $catSel === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></optgroup>
      <?php endforeach; ?>
    </select><small class="muted">Yalnız seçili bölümün kategorisi kaydedilir. Kategoriler: <a href="<?= e(admin_path('sayfa-kategorileri')) ?>">Sayfa kategorileri</a>.</small></label>
    <div class="fld"><label class="check"><input type="checkbox" name="show_in_menu" value="1" <?= (int) $v('show_in_menu', '1') ? 'checked' : '' ?>> Bölüm menüsünde göster</label>
    <small class="muted">Kapalıysa sayfa üst menüdeki bölüm listesinde görünmez (dizinde ve site haritasında kalır; ör. Parametre merkezi menü altındaki "Tüm oranlar ve parametreler" bağlantısıyla verilir).</small></div>
  </div>
  <?php $kv = $v('card_value'); $kc = App\Core\CardValue::resolve($kv); ?>
  <div class="fld-row">
    <div class="fld"><label for="card_value">Kart değeri (bölüm dizini kartı)</label>
      <input type="text" id="card_value" name="card_value" maxlength="<?= App\Core\CardValue::MAX ?>" value="<?= e($kv) ?>" aria-describedby="card_value_h card_value_p" data-kart-onizleme="<?= e(admin_path('sayfalar/kart-onizleme')) ?>">
      <small class="muted" id="card_value_h">/oranlar'daki kartta görünen canlı değer. Biçim: <code>değer</code>, <code>değer | açıklama</code> ya da <code>etiket | değer | açıklama</code> (etiket yalnız öne çıkan büyük kartta). Sayıyı elle yazmayın, yer tutucu kullanın: ör. <code>Kira artış oranı | %{{kira:oran}} | {{kira:veri-ay}} verisi</code>. Ek yer tutucular: <code>{{asgari:brut|net|maliyet}}</code>, <code>{{sgk:taban|tavan}}</code>, <code>{{kidem:tavan}}</code>, <code>{{ydo:oran|yil}}</code>, <code>{{gv:en-dusuk|en-yuksek}}</code>, <code>{{memur:aylik|taban|yan-odeme|baslangic}}</code>, <code>{{defter:alis|satis|hasilat|yil}}</code>, <code>{{yiufe:yillik}}</code> (her biri tek anahtarla, ör. <code>{{asgari:net}}</code>). Boşsa ya da bir yer tutucu çözülemezse kartta sayfa özeti görünür.</small>
      <p class="kv-preview" id="card_value_p" aria-live="polite"><span class="muted">Önizleme (bugün):</span> <output data-kart-cikti><?php if ($kc): ?><?php if ($kc['label'] !== ''): ?><b><?= e($kc['label']) ?></b> · <?php endif; ?><strong><?= e($kc['value']) ?></strong><?php if ($kc['note'] !== ''): ?> — <?= e($kc['note']) ?><?php endif; ?><?php elseif ($kv === ''): ?>Boş: kartta sayfa özeti görünür.<?php else: ?>Çözülemedi (bilinmeyen ya da boş yer tutucu): kartta sayfa özeti görünür.<?php endif; ?></output></p>
    </div>
    <div class="fld"><label class="check"><input type="checkbox" name="is_featured" value="1" <?= (int) $v('is_featured', '0') ? 'checked' : '' ?>> Öne çıkan</label>
    <small class="muted">Oranlar: dizinin üstündeki büyük canlı değer kartlarına girer (kart değeri çözülüyorsa; sıra = Sıra alanı; 4–6 kart önerilir). Rehber: listenin üstündeki büyük kart (birden çoksa sıradaki ilki).</small></div>
  </div>
  <p class="muted"><small>Oran tabloları: içerikte <code>{{tablo:asgari-ucret}}</code> gibi yazın (<?= e(implode(', ', App\Core\RateWidgets::NAMES)) ?>). Tablo değerleri Parametre dönemleri'nden gelir; yayımlanmamış yıl "Bekleniyor" görünür. Yİ-ÜFE son veri metni: <code>{{yiufe:son-ay}}</code>, <code>{{yiufe:son-deger}}</code>, <code>{{yiufe:sonraki-ay}}</code>, <code>{{yiufe:sonraki-tarih}}</code> (tablodaki son aydan otomatik).
  Güncel değer metni (otomatik güncellemeyle kendiliğinden değişir; sonrasına ek yazmayın, ör. "oran: %{{kira:oran}}"): <code>{{kira:oran}}</code>, <code>{{kira:veri-ay}}</code>, <code>{{kira:ilan}}</code>, <code>{{kira:uygulama-ay}}</code>, <code>{{kira:sonraki-veri-ay}}</code>, <code>{{kira:sonraki-uygulama-ay}}</code>, <code>{{kira:sonraki-tarih}}</code>; <code>{{tufe:son-ay}}</code>, <code>{{tufe:aylik}}</code>, <code>{{tufe:yillik}}</code>; <code>{{reeskont:oran}}</code>, <code>{{reeskont:avans}}</code>, <code>{{reeskont:baslangic}}</code>; <code>{{kredikarti:baslangic}}</code>, <code>{{kredikarti:akdi-1}}</code>…<code>{{kredikarti:gecikme-3}}</code>, <code>{{kredikarti:sinir-1}}</code>, <code>{{kredikarti:sinir-2}}</code>; <code>{{gecikme:oran}}</code>, <code>{{gecikme:baslangic}}</code>; <code>{{deger:parametre_anahtari}}</code> (yalnız Yıllık Parametreler anahtarları). Araç içeriği, SSS ve kategori metninde de çalışır; bilinmeyen yer tutucu boş basılır ve hata günlüğüne yazılır.
  Yasal yer tutucular: <code>{{veri_sorumlusu}}</code>, <code>{{eposta_baglanti}}</code>, <code>{{adres}}</code>.</small></p>
  <label class="fld"><span>İçerik (HTML)</span><textarea name="content" rows="20" class="code"><?= e($v('content')) ?></textarea></label>
  <div class="fld-row">
    <label class="fld"><span>Sıra</span><input type="number" name="sort_order" value="<?= e($v('sort_order', '0')) ?>"></label>
    <div class="fld"><label class="check"><input type="checkbox" name="is_active" value="1" <?= (int) $v('is_active', '1') ? 'checked' : '' ?>> Yayında</label>
    <label class="check"><input type="checkbox" name="show_in_footer" value="1" <?= (int) $v('show_in_footer', '1') ? 'checked' : '' ?>> Alt bilgide göster</label></div>
  </div>
  <div class="row-gap">
    <button class="btn btn-primary" type="submit">Kaydet</button>
    <?php if (!$isNew): ?><button class="btn btn-danger" type="submit" name="_action" value="delete" data-confirm="Sayfa kalıcı olarak silinsin mi?">Sil</button><?php endif; ?>
  </div>
</form>
