<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Toplukdv\Calculator as C;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="toplukdv-hata"' : '';
$fr = static fn (float $r): string => '%' . Num::format($r);
$s = $sonuc;
$oranSec = (string) $in['oran'];
?>
<div class="tool-layout tkdv" data-toplukdv data-no-share>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="toplukdv-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="toplukdv-hata-js" data-err hidden role="alert"></div>

    <fieldset><legend>Listedeki tutarlar</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="yon" value="haric" <?= $in['yon'] === 'haric' ? 'checked' : '' ?>><span>KDV hariç</span></label>
        <label><input type="radio" name="yon" value="dahil" <?= $in['yon'] === 'dahil' ? 'checked' : '' ?>><span>KDV dahil</span></label>
      </div>
    </fieldset>

    <label class="fld"><span>Satırlar (ürün adı ve tutar; isteğe bağlı KDV oranı)</span>
      <textarea name="satirlar" rows="10" class="code" spellcheck="false" placeholder="Kalem 1&#9;1.250,00&#10;Kalem 2&#9;480,50&#9;%10&#10;Kalem 3;99,90;1" aria-required="true"<?= $inv('satirlar') ?>><?= e($in['satirlar']) ?></textarea>
      <small>Excel'de ürün adı ve tutar sütunlarını (varsa oran sütununu da) seçip kopyalayın, buraya yapıştırın. Sekme ve noktalı virgül ayraç olarak tanınır. En fazla <?= C::AZAMI_SATIR ?> satır.</small>
    </label>

    <div class="fld-row">
      <label class="fld"><span>Varsayılan KDV oranı</span>
        <select name="oran"<?= $inv('oran') ?>>
          <?php foreach (array_merge([0], App\Core\Tax::kdvOranlari()) as $o): ?><option value="<?= $o ?>" <?= Num::parse($oranSec) !== null && (float) Num::parse($oranSec) === (float) $o ? 'selected' : '' ?>>%<?= $o ?></option><?php endforeach; ?>
        </select>
        <small>Satırda oran yoksa bu oran kullanılır.</small>
      </label>
      <label class="fld"><span>Oran sütunu</span>
        <select name="sutun">
          <option value="otomatik" <?= $in['sutun'] === 'otomatik' ? 'selected' : '' ?>>Otomatik tanı</option>
          <option value="oran" <?= $in['sutun'] === 'oran' ? 'selected' : '' ?>>Son sütun her satırda oran</option>
        </select>
        <small>Otomatik: son sütun % işaretliyse ya da üçüncü sütunda 1, 10, 20 gibi bir oran varsa oran sayılır.</small>
      </label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">KDV'yi hesapla</button>
  </form>

  <section class="tool-result" aria-live="polite">
    <div class="result-main"><span data-o="baslik"><?= $in['yon'] === 'dahil' ? 'KDV hariç toplam' : 'KDV dahil toplam' ?></span><b data-o="ana"><?= $s ? tl($in['yon'] === 'dahil' ? $s['toplam']['matrah'] : $s['toplam']['toplam']) . ' TL' : '—' ?></b></div>
    <div data-o="ozet">
    <?php if ($s): ?>
      <table class="tbl" id="toplukdv-ozet">
        <caption class="sr-only">Oranlara göre toplamlar</caption>
        <thead><tr><th scope="col">Oran</th><th scope="col" class="r">Satır</th><th scope="col" class="r">KDV hariç</th><th scope="col" class="r">KDV</th><th scope="col" class="r">KDV dahil</th></tr></thead>
        <tbody>
        <?php foreach ($s['gruplar'] as $g): ?>
          <tr><td><?= e($fr($g['oran'])) ?></td><td class="r"><?= (int) $g['adet'] ?></td><td class="r"><?= tl($g['matrah']) ?></td><td class="r"><?= tl($g['kdv']) ?></td><td class="r"><?= tl($g['toplam']) ?></td></tr>
        <?php endforeach; ?>
          <tr class="total"><td>Toplam</td><td class="r"><?= (int) $s['gecerli'] ?></td><td class="r"><?= tl($s['toplam']['matrah']) ?></td><td class="r"><?= tl($s['toplam']['kdv']) ?></td><td class="r"><?= tl($s['toplam']['toplam']) ?></td></tr>
        </tbody>
      </table>
      <?php if ($s['hatali']): ?><div class="alert alert-warning"><?= (int) $s['hatali'] ?> satır okunamadı; ayrıntı tabloda. Bu satırlar toplamlara katılmadı.</div><?php endif; ?>
      <?php if ($s['kisaltildi']): ?><div class="alert alert-warning">Liste kısaltıldı: metin <?= number_format(C::AZAMI_KARAKTER, 0, ',', '.') ?> karakteri aştığı için sınırdan sonraki satırlar (yarım kalan satır dahil) hesaplanmadı.</div><?php endif; ?>
      <?php if ($s['kesildi']): ?><div class="alert alert-warning">Yalnızca ilk <?= C::AZAMI_SATIR ?> satır hesaplandı.</div><?php endif; ?>
      <?php if ($s['baslik']): ?><p class="result-note">İlk satır başlık olarak atlandı.</p><?php endif; ?>
    <?php else: ?>
      <p class="muted">Listeyi yapıştırın; her satırın KDV hariç, KDV ve KDV dahil tutarı ile oranlara göre toplamlar hesaplanır.</p>
    <?php endif; ?>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#toplukdv-ozet">Özeti kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Liste uzun olabileceği için bu araçta paylaşım bağlantısı yoktur; sonucu saklamak için CSV olarak indirin.</p>
    <p class="result-note">Her satırda KDV kuruşa yuvarlanır; KDV dahil listede KDV hariç tutar yuvarlanır ve KDV, KDV dahil tutardan farkla bulunur (toplam değişmez).</p>
  </section>
</div>

<section class="plan-wrap" data-o="detay"<?= $s ? '' : ' hidden' ?>>
  <h2>Satır satır sonuç</h2>
  <div class="result-actions mt-0 g4-ust-eylem">
    <button class="btn btn-ghost btn-sm" type="button" data-tkdv-kopyala>Tabloyu kopyala (Excel'e yapıştırılabilir)</button>
    <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
  </div>
  <div class="table-wrap" tabindex="0" aria-label="Satır satır sonuç tablosu, yatay kaydırılabilir">
    <table class="tbl" id="toplukdv-tablo">
      <thead><tr><th scope="col">#</th><th scope="col">Ürün</th><th scope="col" class="r">Oran</th><th scope="col" class="r">KDV hariç</th><th scope="col" class="r">KDV</th><th scope="col" class="r">KDV dahil</th></tr></thead>
      <tbody data-o="satirlar">
      <?php foreach ($s['rows'] ?? [] as $r): ?>
        <?php if (isset($r['hata'])): ?>
          <tr><td><?= (int) $r['no'] ?></td><td colspan="5" class="err-text"><?= e($r['hata']) ?> <small class="muted">(<?= e($r['ham']) ?>)</small></td></tr>
        <?php else: ?>
          <tr><td><?= (int) $r['no'] ?></td><td><?= e($r['ad']) ?></td><td class="r"><?= e($fr($r['oran'])) ?></td><td class="r"><?= tl($r['matrah']) ?></td><td class="r"><?= tl($r['kdv']) ?></td><td class="r"><?= tl($r['toplam']) ?></td></tr>
        <?php endif; ?>
      <?php endforeach; ?>
      </tbody>
      <tfoot data-o="tfoot">
        <?php if ($s): ?><tr class="total"><td></td><td>Toplam</td><td></td><td class="r"><?= tl($s['toplam']['matrah']) ?></td><td class="r"><?= tl($s['toplam']['kdv']) ?></td><td class="r"><?= tl($s['toplam']['toplam']) ?></td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="toplukdv-js"><?= json_encode(['AZAMI' => C::AZAMI_SATIR, 'AZAMI_KARAKTER' => C::AZAMI_KARAKTER, 'TANINAN' => C::taninan()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('toplukdv') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/toplukdv.js')) ?>" defer></script>
<?php $this->end(); ?>
