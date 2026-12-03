<?php
/** @var App\Core\View $this */
use App\Tools\Engelli\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$hataAlan = [];
foreach ($hata ? Calculator::HATA_ALAN : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $k === 'Brüt ücreti yalnızca'
            ? array_values(array_filter($a, static function (string $n) use ($in): bool {
                if (($n === 'brut') !== ($in['mod'] === 'tek')) {
                    return false; // seçili giriş biçimine ait olmayan alan
                }
                $x = App\Core\Num::parse($in[$n]);
                return $x === null ? $n === 'brut' : is_nan($x);
            }))
            : $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="engelli-hata"' : '';
$t = static fn (?array $r, string $k): string => $r ? tl($r[$k]) . ' TL' : '—';
$tt = $p['tutarlar'];
?>
<div class="tool-layout arac-engelli" data-engelli>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="engelli-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="engelli-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="engelli-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="engelli-derece-lbl">Engellilik derecesi</legend>
      <div class="seg" role="radiogroup" aria-labelledby="engelli-derece-lbl"<?= $inv('derece') ?>>
        <?php foreach (['1' => '%80 ve üzeri', '2' => '%60–79', '3' => '%40–59'] as $d => $oran): ?>
          <label><input type="radio" name="derece" value="<?= $d ?>" <?= $in['derece'] === (string) $d ? 'checked' : '' ?>><span><?= $d ?>. derece</span></label>
        <?php endforeach; ?>
      </div>
      <small>1. derece %80 ve üzeri (aylık <?= e(tl($tt['1'])) ?> TL), 2. derece %60–79 (<?= e(tl($tt['2'])) ?> TL), 3. derece %40–59 (<?= e(tl($tt['3'])) ?> TL) çalışma gücü kaybı.</small>
    </fieldset>
    <fieldset>
      <legend id="engelli-mod-lbl">Brüt ücret girişi</legend>
      <div class="seg" role="radiogroup" aria-labelledby="engelli-mod-lbl">
        <label><input type="radio" name="mod" value="tek" <?= $in['mod'] === 'tek' ? 'checked' : '' ?>><span>Her ay aynı</span></label>
        <label><input type="radio" name="mod" value="aylik" <?= $in['mod'] === 'aylik' ? 'checked' : '' ?>><span>12 ay ayrı</span></label>
      </div>
    </fieldset>
    <label class="fld" data-mod-tek><span>Aylık brüt ücret</span>
      <span class="input-suffix"><input type="text" name="brut" inputmode="decimal" autocomplete="off" value="<?= e($in['brut']) ?>" placeholder="Örn. 50.000,00"<?= $inv('brut') ?>><b>TL</b></span>
      <small>Ocak–Aralık her ay aynı brüt ücret varsayılır.</small></label>
    <div data-mod-aylik>
      <p class="muted engelli-not">Her ayın brüt ücreti (çalışılmayan ay boş ya da 0):</p>
      <div class="engelli-aylar">
        <?php foreach (Calculator::AYLAR as $i => $ad): $n = 'b' . ($i + 1); ?>
          <label class="fld"><span><?= e($ad) ?></span>
            <span class="input-suffix"><input type="text" name="<?= $n ?>" inputmode="decimal" autocomplete="off" value="<?= e($in[$n]) ?>"<?= $inv($n) ?>><b>TL</b></span></label>
        <?php endforeach; ?>
      </div>
    </div>
    <label class="fld"><span>İndirimin başladığı ay</span>
      <select name="baslangic"<?= $inv('baslangic') ?>>
        <?php foreach (Calculator::AYLAR as $i => $ad): ?>
          <option value="<?= $i + 1 ?>" <?= $in['baslangic'] === (string) ($i + 1) ? 'selected' : '' ?>><?= e($ad) ?></option>
        <?php endforeach; ?>
      </select>
      <small>Raporun işverene ulaştığı ay. Önceki aylarda indirim uygulanmaz.</small></label>
    <button class="btn btn-primary btn-block mt-4" type="submit">Vergi avantajını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Yıllık gelir vergisi avantajı</span><b data-o="avantaj"><?= $v ? tl($v['toplam']['avantaj']) . ' TL' : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="engelli-ozet">
        <caption class="sr-only">Yıllık özet</caption>
        <tbody>
          <tr><td>Aylık indirim tutarı</td><td class="r" data-o="tutar"><?= $v ? tl($v['tutar']) . ' TL' : '—' ?></td></tr>
          <tr><td>Yıllık GV matrahı (indirimsiz)</td><td class="r" data-o="gvMatrah"><?= $t($v['toplam'] ?? null, 'gvMatrah') ?></td></tr>
          <tr><td>Kullanılan toplam indirim</td><td class="r" data-o="indirim"><?= $t($v['toplam'] ?? null, 'indirim') ?></td></tr>
          <tr><td>Ödenecek GV (indirimsiz)</td><td class="r" data-o="gvA"><?= $t($v['toplam'] ?? null, 'gvA') ?></td></tr>
          <tr><td>Ödenecek GV (indirimli)</td><td class="r" data-o="gvB"><?= $t($v['toplam'] ?? null, 'gvB') ?></td></tr>
          <tr class="total"><td>Aylık ortalama avantaj (indirimli aylar)</td><td class="r" data-o="ortalama"><?= $v ? tl($v['ortalama']) . ' TL' : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#engelli-tablo">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($p['yil']) ?> parametreleri: engellilik indirimi <?= e(tl($tt['1'])) ?> / <?= e(tl($tt['2'])) ?> / <?= e(tl($tt['3'])) ?> TL (GVK 31), SGK işçi %<?= e(App\Core\Num::format($p['sgkIsci'], 2)) ?>, işsizlik %<?= e(App\Core\Num::format($p['issizlikIsci'], 2)) ?>, brüt asgari ücret <?= e(tl($p['asgari'])) ?> TL (asgari ücret GV istisnası uygulanır). Serbest meslek erbabı indirimi yıllık beyannamede aylık tutarın 12 katı olarak kullanır.</p>
  </section>
</div>

<section class="plan-wrap" <?= $v ? '' : 'hidden' ?> data-plan-wrap>
  <h2>Aylık avantaj tablosu</h2>
  <div class="table-wrap" tabindex="0" aria-label="Aylık avantaj tablosu, yatay kaydırılabilir">
    <table class="tbl" id="engelli-tablo">
      <thead><tr><th scope="col">Ay</th><th scope="col" class="r">Brüt ücret</th><th scope="col" class="r">GV matrahı</th><th scope="col" class="r">İndirim</th><th scope="col" class="r">İndirimli matrah</th><th scope="col" class="r">GV (indirimsiz)</th><th scope="col" class="r">GV (indirimli)</th><th scope="col" class="r">Avantaj</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($v['rows'] ?? [] as $r): ?>
          <tr><td><?= e(Calculator::AYLAR[$r['ay'] - 1]) ?></td><td class="r"><?= tl($r['brut']) ?></td><td class="r"><?= tl($r['gvMatrah']) ?></td><td class="r"><?= tl($r['indirim']) ?></td><td class="r"><?= tl($r['indirimliMatrah']) ?></td><td class="r"><?= tl($r['gvA']) ?></td><td class="r"><?= tl($r['gvB']) ?></td><td class="r"><?= tl($r['avantaj']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-plan-foot>
        <?php if ($v): $s = $v['toplam']; ?><tr class="total"><td>Toplam</td><td class="r"><?= tl($s['brut']) ?></td><td class="r"><?= tl($s['gvMatrah']) ?></td><td class="r"><?= tl($s['indirim']) ?></td><td class="r"><?= tl($s['indirimliMatrah']) ?></td><td class="r"><?= tl($s['gvA']) ?></td><td class="r"><?= tl($s['gvB']) ?></td><td class="r"><?= tl($s['avantaj']) ?></td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
  <p class="muted">GV sütunları asgari ücret istisnası düşüldükten sonra ödenecek vergidir. Tutarlar TL'dir.</p>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="engelli-data"><?= json_encode(['HM' => Calculator::HATA_ALAN, 'AYLAR' => Calculator::AYLAR, 'VARSAYILAN' => Calculator::VARSAYILAN_TUTARLAR, 'AZAMI' => Calculator::AZAMI], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['engelli_indirim_tutarlari']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('engelli') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/engelli.js')) ?>" defer></script>
<?php $this->end(); ?>
