<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
$aralik = static fn (array $d): string => $d['ust'] === null ? tl($d['alt'], 0) . ' TL üzeri' : tl($d['alt'], 0) . ' – ' . tl($d['ust'], 0) . ' TL';
// JS'teki kalan() ile aynı metin: matrah dilim sınırına tam eşitse "0,00 TL" yerine açıklayıcı not.
$kalan = static fn (?float $sinir, ?float $oran): string => $sinir === null ? 'En üst dilim'
    : ($sinir <= 0 ? 'Dilim sınırında (bir sonraki lira %' . tl((float) $oran, 0) . ' ile vergilenir)' : tl($sinir) . ' TL');
$baslik = ['ucret' =>'Ücret gelirleri tarifesi', 'diger' => 'Ücret dışı gelirler tarifesi'];
?>
<div class="gvd-wrap">
<div class="tool-layout" data-gvd>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="gvdilimleri-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="gvdilimleri-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend>Tarife</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="tarife" value="ucret" <?= $in['tarife'] === 'ucret' ? 'checked' : '' ?>><span>Ücret</span></label>
        <label><input type="radio" name="tarife" value="diger" <?= $in['tarife'] === 'diger' ? 'checked' : '' ?>><span>Ücret dışı</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Yıllık vergi matrahı</span>
      <span class="input-suffix"><input type="text" name="matrah" inputmode="decimal" autocomplete="off" value="<?= e($in['matrah']) ?>" placeholder="Örn. 450.000,00"<?= $hata ? ' aria-invalid="true" aria-describedby="gvdilimleri-hata"' : '' ?>><b>TL</b></span>
      <small>Matrahın hangi dilime düştüğünü ve vergisini gösterir.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Dilimi bul</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Matrahın düştüğü dilim</span><b data-o="dilim"><?= $v ? e($v['dilim'] . '. dilim (%' . tl($v['oran'], 0) . ')') : '—' ?></b></div>
    <table class="tbl" id="gvd-sonuc">
      <caption class="sr-only">Dilim hesabı</caption>
      <tbody>
        <tr><td>Dilim aralığı</td><td class="r" data-o="aralik"><?= $v ? e($aralik($v)) : '—' ?></td></tr>
        <tr><td>Dilim başına kadar birikmiş vergi</td><td class="r" data-o="birikimli"><?= $v ? tl($v['birikimli']) . ' TL' : '—' ?></td></tr>
        <tr><td>Dilim başını aşan kısım × oran</td><td class="r" data-o="asanVergi"><?= $v ? e(tl($v['asan']) . ' × %' . tl($v['oran'], 0) . ' = ' . tl($v['asanVergi']) . ' TL') : '—' ?></td></tr>
        <tr><td>Efektif oran</td><td class="r" data-o="efektif"><?= $v ? '%' . tl($v['efektif']) : '—' ?></td></tr>
        <tr><td>Bir üst dilime kalan</td><td class="r" data-o="kalan"><?= $v ? e($kalan($v['sonrakiSinir'], $v['sonrakiOran'])) : '—' ?></td></tr>
        <tr class="total"><td>Toplam gelir vergisi</td><td class="r" data-o="vergi"><?= $v ? tl($v['vergi']) . ' TL' : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#gvd-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($yil) ?> parametreleri, GVK md. 103. Ayrıntılı döküm için gelir vergisi hesaplama aracını kullanabilirsiniz.</p>
  </section>
</div>

<div class="gvd-tables">
  <?php foreach ($tablolar as $tip => $rows): ?>
  <section>
    <h2><?= e($yil . ' ' . mb_strtolower($baslik[$tip])) ?></h2>
    <div class="table-wrap" tabindex="0" aria-label="<?= e($baslik[$tip]) ?>, yatay kaydırılabilir">
      <table class="tbl" id="gvd-<?= e($tip) ?>" data-gvd-table="<?= e($tip) ?>">
        <thead><tr><th scope="col">Gelir dilimi</th><th scope="col" class="r">Oran</th><th scope="col" class="r">Dilim başı birikimli vergi</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr data-no="<?= (int) $r['no'] ?>"<?= $v && $v['tarife'] === $tip && $v['dilim'] === $r['no'] ? ' class="gvd-hit" aria-current="true"' : '' ?>>
              <td><?= e($r['metin']) ?><br><small class="muted"><?= e($aralik($r)) ?></small></td>
              <td class="r">%<?= tl($r['oran'], 0) ?></td>
              <td class="r"><?= tl($r['birikimli']) ?>&nbsp;TL</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="result-actions"><button class="btn btn-ghost btn-sm" type="button" data-copy-table="#gvd-<?= e($tip) ?>">Tabloyu kopyala</button></div>
  </section>
  <?php endforeach; ?>
</div>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('gvdilimleri') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/gvdilimleri.js')) ?>" defer></script>
<?php $this->end(); ?>
