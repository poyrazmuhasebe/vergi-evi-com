<?php
/** @var App\Core\View $this */
use App\Controllers\Admin\SettingsController as SC;
use App\Core\AdminListe as L;

$this->layout('layouts/admin', ['title' => 'Site Ayarları', 'active' => 'ayarlar']);
$suzgec = L::etkin($f);
$geri = http_build_query(array_filter($f, static fn ($v) => $v !== ''), '', '&', PHP_QUERY_RFC3986);
/** Varsayılan değerin gösterimi: kısa değer satır içi; uzun / çok satırlı / HTML değer kısaltılır + "tamamını gör". */
$varsayilan = static function (array $r): string {
    $d = $r['default_value'] ?? null;
    if ($d === null) {
        return '<em>tanımlı değil</em>';
    }
    $d = (string) $d;
    if ($r['stype'] === 'bool') {
        return '<strong>' . ($d === '1' ? 'Açık' : 'Kapalı') . '</strong>';
    }
    if ($d === '') {
        return '<em>(boş)</em>';
    }
    if ($r['stype'] === 'color') {
        return '<span class="ayar-renk" data-renk="' . e($d) . '" aria-hidden="true"></span><code>' . e($d) . '</code>';
    }
    if (mb_strlen($d) <= 60 && !str_contains($d, "\n") && !str_contains($d, '<')) {
        return '<code>' . e($d) . '</code>';
    }
    $kisa = mb_substr(preg_replace('/\s+/u', ' ', strip_tags($d)) ?? '', 0, 60);
    return '<code>' . e($kisa) . '…</code> <details class="ayar-tam"><summary>tamamını gör</summary><pre>' . e($d) . '</pre></details>';
};
?>
<div class="page-head"><h1>Site ayarları</h1></div>
<p class="muted">Her ayarın altında <strong>varsayılan değeri</strong> yazar. "Uygula" yalnız o ayarı kaydeder; "Varsayılana dön" ayarı ilk kurulumdaki değerine
döndürür (onay ister). Değiştirilmiş ayarlar <span class="badge badge-warn">Değiştirildi</span> ile işaretlidir. Altta "Tümünü kaydet" bütün değişiklikleri birlikte kaydeder.</p>
<form method="get" class="liste-suzgec" role="search" aria-label="Ayarları süz" data-liste="yerel"<?= $suzgec ? ' data-liste-sunucu' : '' ?>>
  <label class="fld fld-q"><span>Ayar ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Ayar adı, anahtar ya da grup" autocomplete="off" maxlength="80"></label>
  <label class="fld"><span>Grup</span><select name="grup"><option value="">Tümü</option>
    <?php foreach ($tumGruplar as $g): ?><option value="<?= e($g) ?>"<?= $f['grup'] === $g ? ' selected' : '' ?>><?= e($labels[$g] ?? ucfirst($g)) ?></option><?php endforeach; ?></select></label>
  <label class="check liste-suzgec-onay"><input type="checkbox" name="degisen" value="1"<?= $f['degisen'] === '1' ? ' checked' : '' ?>> Yalnız değiştirilmişleri göster (<?= (int) $degisenSayisi ?>)</label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>
<div data-liste-sonuc>
<?= L::ozet('ayarlar', $f, $bulunan, $hepsi, 1, 1, 'ayar') ?>
<?php if (!$groups): ?><?= L::bos('ayarlar', $f) ?><?php else: ?>
<?php if (!$suzgec): ?>
<div class="tabs" role="tablist" data-ayar-sekmeler>
  <?php foreach ($groups as $g => $_): ?><a href="#<?= e($g) ?>" role="tab" data-tab="<?= e($g) ?>"><?= e($labels[$g] ?? ucfirst($g)) ?></a><?php endforeach; ?>
</div>
<?php endif; ?>
<form method="post" action="<?= e(admin_path('ayarlar')) ?>" class="card ayar-form<?= $suzgec ? ' is-suzgecli' : '' ?>" data-tabs-form data-ayar-form>
  <?= csrf_field() ?>
  <?php /* Enter tuşu formun ilk gönder düğmesini kullanır: satırdaki "Uygula" değil, toplu kayıt çalışsın. */ ?>
  <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true">Tümünü kaydet</button>
  <input type="hidden" name="_tab" value="genel" data-tab-input>
  <?php if ($geri !== ''): ?><input type="hidden" name="_geri" value="<?= e($geri) ?>"><?php endif; ?>
  <?php foreach ($groups as $g => $rows): ?>
  <fieldset class="tab-panel" id="<?= e($g) ?>" data-panel="<?= e($g) ?>" data-liste-grup>
    <legend class="ayar-grup-baslik"><?= e($labels[$g] ?? $g) ?></legend>
    <?php foreach ($rows as $r): $name = 's[' . $r['skey'] . ']'; $val = (string) $r['svalue']; $degisti = $r['_degisti']; $id = 'ayar-' . $r['skey'];
        $varsVar = array_key_exists('default_value', $r) && $r['default_value'] !== null; ?>
    <div class="ayar-satir<?= $degisti ? ' is-degisti' : '' ?>" id="<?= e($id) ?>-satir" data-ayar="<?= e($r['skey']) ?>"
      data-ara="<?= e(L::metin((string) $r['label'], (string) $r['skey'], (string) ($labels[$g] ?? $g))) ?>" data-f-grup="<?= e($g) ?>" data-f-degisen="<?= $degisti ? '1' : '0' ?>">
      <?php if ($r['stype'] === 'bool'): ?>
        <input type="hidden" name="<?= e($name) ?>" value="0">
        <label class="check"><input type="checkbox" id="<?= e($id) ?>" name="<?= e($name) ?>" value="1" <?= $val === '1' ? 'checked' : '' ?>> <span data-vurgu><?= L::vurgu((string) $r['label'], $f['q']) ?></span></label>
      <?php elseif ($r['stype'] === 'textarea' || $r['stype'] === 'code' || ($r['stype'] === 'text' && (strlen($val) > 120 || in_array(substr(ltrim($val), 0, 1), ['[', '{'], true)))):
          $kod = $r['stype'] !== 'textarea'; /* uzun ya da JSON parametre: çok satırlı kod alanı */ ?>
        <label class="fld"><span data-vurgu><?= L::vurgu((string) $r['label'], $f['q']) ?></span><textarea id="<?= e($id) ?>" name="<?= e($name) ?>" rows="<?= $kod ? 6 : 3 ?>" class="<?= $kod ? 'code' : '' ?>"><?= e($val) ?></textarea></label>
      <?php elseif ($r['stype'] === 'color'): ?>
        <label class="fld fld-color"><span data-vurgu><?= L::vurgu((string) $r['label'], $f['q']) ?></span>
          <span class="color-pair"><input type="color" value="<?= e($val ?: '#000000') ?>" data-color-sync aria-label="<?= e($r['label']) ?> renk seçici"><input type="text" id="<?= e($id) ?>" name="<?= e($name) ?>" value="<?= e($val) ?>" pattern="#[0-9a-fA-F]{6}" maxlength="7"></span></label>
      <?php elseif (str_starts_with($r['stype'], 'select:')): ?>
        <label class="fld"><span data-vurgu><?= L::vurgu((string) $r['label'], $f['q']) ?></span><select id="<?= e($id) ?>" name="<?= e($name) ?>">
          <?php foreach (explode(',', substr($r['stype'], 7)) as $opt): ?><option value="<?= e($opt) ?>" <?= $val === $opt ? 'selected' : '' ?>><?= e($opt) ?></option><?php endforeach; ?>
        </select></label>
      <?php else: ?>
        <label class="fld"><span data-vurgu><?= L::vurgu((string) $r['label'], $f['q']) ?></span><input type="<?= in_array($r['stype'], ['email', 'url'], true) ? e($r['stype']) : 'text' ?>" id="<?= e($id) ?>" name="<?= e($name) ?>" value="<?= e($val) ?>"></label>
      <?php endif; ?>
      <div class="ayar-alt">
        <span class="ayar-varsayilan"><span class="muted">Varsayılan:</span> <?= $varsayilan($r) ?></span>
        <span class="badge badge-warn" data-ayar-rozet<?= $degisti ? '' : ' hidden' ?>>Değiştirildi</span>
        <span class="ayar-dugmeler">
          <button type="submit" class="btn btn-ghost btn-sm" formaction="<?= e(admin_path('ayarlar/uygula')) ?>" name="_uygula" value="<?= e($r['skey']) ?>" data-ayar-uygula aria-label="Uygula: <?= e($r['label']) ?>">Uygula</button>
          <button type="submit" class="btn btn-ghost btn-sm" formaction="<?= e(admin_path('ayarlar/varsayilan')) ?>" name="_varsayilan" value="<?= e($r['skey']) ?>" data-ayar-varsayilan
            aria-label="Varsayılana dön: <?= e($r['label']) ?>"<?= $varsVar && $degisti ? '' : ' disabled' ?><?= $varsVar ? '' : ' title="Bu ayar için tanımlı varsayılan yok"' ?>>Varsayılana dön</button>
        </span>
        <span class="ayar-durum" role="status" aria-live="polite" data-ayar-durum></span>
      </div>
    </div>
    <?php endforeach; ?>
  </fieldset>
  <?php endforeach; ?>
  <div class="ayar-kaydet"><button class="btn btn-primary" type="submit">Tümünü kaydet</button></div>
</form>
<?php endif; ?>
</div>
<?= L::betikler() ?>
<script src="<?= e(asset('js/admin-ayar.js')) ?>" defer></script>
