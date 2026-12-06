<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
// İşaretli tutar: negatif değer ve indirim satırları "−" (U+2212) ile; kuruşa yuvarlanmış sıfır işaretsiz ("−0,00" görünmez). JS'deki S() ile aynı.
$sgn = static function (float $n, bool $deduct = false): string {
    $r = round($n, 2) * ($deduct ? -1 : 1);
    return ($r < 0 ? '−' : '') . tl(abs($r)) . ' TL';
};
$out = static fn (string $k, string $pre = ''): string => $v ? $sgn((float) $v[$k], $pre !== '') : '—';
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="kirageliri-hata"' : '';
$paramNot = static fn (array $p): string => $p['yil'] . ' gelirleri: konut istisnası ' . tl($p['konutIstisna']) . ' TL, istisna gelir sınırı ' . tl($p['gelirSiniri'])
    . ' TL (ücret tarifesi 3. dilim), stopajlı işyeri beyan sınırı ' . tl($p['stopajliSinir']) . ' TL (ücret dışı tarife 2. dilim), stopajsız beyan sınırı '
    . tl($p['stopajsizSinir']) . ' TL, stopaj %' . App\Core\Num::format($p['stopajOran']) . ', götürü gider %' . App\Core\Num::format($p['goturu'])
    . '. Taksit son günleri: ' . $p['taksit1'] . ' ve ' . $p['taksit2'] . ' (hafta sonu kaydırılır, resmî tatiller dikkate alınmaz).';
$stopajPh = static fn (array $p): string => 'Boşsa brüt kiranın %' . ekli(App\Core\Num::format($p['stopajOran']), 'si');
?>
<div class="tool-layout" data-kira>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="kirageliri-hata"' : '' ?>>
    <label class="fld"><span>Gelir yılı</span>
      <select name="yil">
        <?php foreach ($yillar as $y): ?><option value="<?= (int) $y ?>" <?= $y === $in['yil'] ? 'selected' : '' ?>><?= (int) $y ?> gelirleri (beyan Mart <?= (int) $y + 1 ?>)</option><?php endforeach; ?>
      </select>
    </label>
    <?php if ($hata): ?><div class="alert alert-error" id="kirageliri-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kirageliri-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Yıllık konut kira geliri (tahsil edilen)</span>
      <span class="input-suffix"><input type="text" name="konut" inputmode="decimal" autocomplete="off" value="<?= e($in['konut']) ?>" placeholder="Örn. 240.000,00"<?= $inv('konut') ?>><b>TL</b></span>
      <small>Yıl içinde fiilen tahsil edilen konut kiraları toplamı; hisseli konutta yalnız kendi payınız.</small>
    </label>
    <label class="fld"><span>Yıllık işyeri kira geliri, stopajlı (brüt)</span>
      <span class="input-suffix"><input type="text" name="isyeri" inputmode="decimal" autocomplete="off" value="<?= e($in['isyeri']) ?>" placeholder="Örn. 300.000,00"<?= $inv('isyeri') ?>><b>TL</b></span>
      <small>Kiracının stopaj kestiği işyeri kiraları; stopaj düşülmeden önceki brüt tutar.</small>
    </label>
    <label class="fld"><span>Yıllık işyeri kira geliri, stopaj kesilmeyen</span>
      <span class="input-suffix"><input type="text" name="isyeri_stopajsiz" inputmode="decimal" autocomplete="off" value="<?= e($in['isyeri_stopajsiz']) ?>" placeholder="0,00"<?= $inv('isyeri_stopajsiz') ?>><b>TL</b></span>
      <small>Kiracı basit usul mükellef ya da vergi sorumlusu olmayan bir kişiyse stopaj kesilmez.</small>
    </label>
    <label class="fld"><span>Kesilen stopaj (yıllık)</span>
      <span class="input-suffix"><input type="text" name="stopaj" inputmode="decimal" autocomplete="off" value="<?= e($in['stopaj']) ?>" placeholder="<?= e($stopajPh($p)) ?>"<?= $inv('stopaj') ?>><b>TL</b></span>
      <small>Boş bırakılırsa brüt kira × %<?= e(App\Core\Num::format($p['stopajOran'])) ?> hesaplanır; farklıysa kesilen tutarı yazın.</small>
    </label>
    <fieldset>
      <legend id="kira-gider-lbl">Gider yöntemi</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kira-gider-lbl">
        <label><input type="radio" name="gider" value="goturu" <?= $in['gider'] === 'goturu' ? 'checked' : '' ?>><span>Götürü gider (%15)</span></label>
        <label><input type="radio" name="gider" value="gercek" <?= $in['gider'] === 'gercek' ? 'checked' : '' ?>><span>Gerçek gider</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Gerçek gider toplamı</span>
      <span class="input-suffix"><input type="text" name="gercek_gider" inputmode="decimal" autocomplete="off" value="<?= e($in['gercek_gider']) ?>" placeholder="Örn. 70.000,00"<?= $inv('gercek_gider') ?>><b>TL</b></span>
      <small>Yalnız gerçek gider yönteminde kullanılır: beyana dahil taşınmazların belgeli giderleri (2025'ten itibaren konut kredi faizi hariç).</small>
    </label>
    <label class="check"><input type="checkbox" name="ticari" value="1" <?= $in['ticari'] === '1' ? 'checked' : '' ?>> Ticari, zirai veya mesleki kazancımı beyan etmek zorundayım</label>
    <label class="fld mt-3"><span>Kira dışındaki gelirlerin gayrisafi toplamı</span>
      <span class="input-suffix"><input type="text" name="diger_gayrisafi" inputmode="decimal" autocomplete="off" value="<?= e($in['diger_gayrisafi']) ?>" placeholder="Örn. 900.000,00"<?= $inv('diger_gayrisafi') ?>><b>TL</b></span>
      <small>Ücret, emekli aylığı ve ikramiyesi, faiz, kâr payı gibi gelirlerin brüt toplamı; beyan edilmeyenler ve stopaj kesilmeyen menkul sermaye iradı dahil. Konut istisnası sınırı için kullanılır.</small>
    </label>
    <details class="adv"<?= $in['msi_stopajsiz'] !== '' || $in['diger_beyan'] !== '' || $in['diger_kesinti'] !== '' || array_intersect(['msi_stopajsiz', 'diger_beyan', 'diger_kesinti'], (array) $hataAlan) ? ' open' : '' ?>>
      <summary>Beyannameye girebilecek diğer gelirler</summary>
      <label class="fld mt-3"><span>Stopaj kesilmeyen menkul sermaye iradı</span>
        <span class="input-suffix"><input type="text" name="msi_stopajsiz" inputmode="decimal" autocomplete="off" value="<?= e($in['msi_stopajsiz']) ?>" placeholder="0,00"<?= $inv('msi_stopajsiz') ?>><b>TL</b></span>
        <small>Tevkifata ve istisnaya konu olmayan menkul sermaye iratlarının brüt tutarı (ör. yurt dışından elde edilen faiz veya kâr payı). Stopaj kesilmeyen işyeri kirasıyla toplanarak stopajsız gelirler beyan sınırıyla karşılaştırılır (GVK 86/1-d); toplam sınırı aşarsa ikisi de beyana girer.</small>
      </label>
      <div class="fld-row">
        <label class="fld"><span>Beyan edilecek diğer gelir (safi)</span>
          <span class="input-suffix"><input type="text" name="diger_beyan" inputmode="decimal" autocomplete="off" value="<?= e($in['diger_beyan']) ?>" placeholder="0,00"<?= $inv('diger_beyan') ?>><b>TL</b></span></label>
        <label class="fld"><span>Bu gelirlerden kesilen vergi</span>
          <span class="input-suffix"><input type="text" name="diger_kesinti" inputmode="decimal" autocomplete="off" value="<?= e($in['diger_kesinti']) ?>" placeholder="0,00"<?= $inv('diger_kesinti') ?>><b>TL</b></span></label>
      </div>
      <small class="muted">Beyan edilecek diğer gelir: serbest meslek kazancı, beyana tabi ücret veya faiz gibi, beyan zorunluluğu kesin olan gelirlerin safi tutarı; kira geliriyle aynı matrahta toplanır. Stopaj kesilmeyen menkul sermaye iradını bu alana değil, üstteki alana yazın: beyana girip girmediğine araç 86/1-d toplamına göre karar verir. Aynı geliri iki alana birden yazmayın. Bağış, eğitim ve sağlık gibi indirimler hesaba katılmaz.</small>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Kira geliri vergisini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Ödenecek gelir vergisi</span><b data-o="odenecek"><?= $out('odenecek') ?></b></div>
    <div class="alert alert-info" data-o-beyan <?= $v ? '' : 'hidden' ?>><?= $v ? e($v['mesaj']) : '' ?></div>
    <table class="tbl" id="kira-sonuc">
      <caption class="sr-only">Kira geliri vergisi hesaplama sonucu</caption>
      <tbody>
        <tr><td>Konut kira geliri (beyana dahil)</td><td class="r" data-o="konutDahil"><?= $out('konutDahil') ?></td></tr>
        <tr><td>İşyeri kira geliri (beyana dahil)</td><td class="r" data-o="isyeriDahil"><?= $out('isyeriDahil') ?></td></tr>
        <tr><td>Konut kira istisnası</td><td class="r" data-o="istisna"><?= $out('istisna', '−') ?></td></tr>
        <tr><td>Vergiye tabi hasılat</td><td class="r" data-o="vergiyeTabi"><?= $out('vergiyeTabi') ?></td></tr>
        <tr><td data-o-gider-ad><?= $in['gider'] === 'gercek' ? 'Gerçek gider (indirilebilir kısım)' : 'Götürü gider (%15)' ?></td><td class="r" data-o="gider"><?= $out('gider', '−') ?></td></tr>
        <tr><td>Safi irat</td><td class="r" data-o="safi"><?= $out('safi') ?></td></tr>
        <tr><td>Stopajsız menkul sermaye iradı (beyana dahil)</td><td class="r" data-o="msiDahil"><?= $out('msiDahil') ?></td></tr>
        <tr><td>Beyan edilen diğer gelir</td><td class="r" data-o="digerBeyan"><?= $out('digerBeyan') ?></td></tr>
        <tr><td>Vergi matrahı</td><td class="r" data-o="matrah"><?= $out('matrah') ?></td></tr>
        <tr><td>Hesaplanan gelir vergisi</td><td class="r" data-o="hesaplanan"><?= $out('hesaplanan') ?></td></tr>
        <tr><td>Mahsup edilecek kesintiler</td><td class="r" data-o="mahsup"><?= $out('mahsup', '−') ?></td></tr>
        <tr class="total"><td>Ödenecek gelir vergisi</td><td class="r" data-o="odenecek2"><?= $out('odenecek') ?></td></tr>
        <tr><td>İade veya mahsup edilecek</td><td class="r" data-o="iade"><?= $out('iade') ?></td></tr>
        <tr><td>1. taksit (<span data-o-t1><?= e($p['taksit1']) ?></span>)</td><td class="r" data-o="taksit1"><?= $out('taksit1') ?></td></tr>
        <tr><td>2. taksit (<span data-o-t2><?= e($p['taksit2']) ?></span>)</td><td class="r" data-o="taksit2"><?= $out('taksit2') ?></td></tr>
      </tbody>
    </table>
    <ul class="result-note" data-o-notlar <?= $v && $v['notlar'] ? '' : 'hidden' ?>>
      <?php foreach ($v['notlar'] ?? [] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kira-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o-param><?= e($paramNot($p)) ?></p>
    <p class="result-note">Damga vergisi, bağış, eğitim, sağlık ve sigorta primi indirimleri hesaba katılmaz. Beyanname öncesi sonucu mali müşavirinizle kontrol edin.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="kira-params"><?= json_encode($paramlar, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kirageliri') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kirageliri.js')) ?>" defer></script>
<?php $this->end(); ?>
