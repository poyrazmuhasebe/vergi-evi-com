<?php
/** @var App\Core\View $this */
use App\Tools\Yemekyol\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$hataAlan = [];
foreach ($hata ? Calculator::HATA_ALAN : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $k === 'Tutarları'
            ? array_values(array_filter($a, static fn (string $n): bool => is_nan((float) (App\Core\Num::parse($in[$n]) ?? 0))))
            : $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="yemekyol-hata"' : '';
$h = static fn (?array $r, string $k): string => ($hata || $sonuc === null) ? '—' : tl($r[$k] ?? 0);
$f = static fn (float $n): string => App\Core\Num::format($n, 2);
$satirlar = ['aylik' => 'Aylık ödeme', 'gvIst' => 'Gelir vergisi istisnası', 'gvTabi' => 'Ücrete eklenen (GV ve damga)', 'sgkIst' => 'SGK prim istisnası', 'sgkTabi' => 'SGK primine tabi'];
$gvYemekKart = $p['yemek'] * (1 + $p['kdv'] / 100);
?>
<div class="tool-layout" data-yemekyol>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="yemekyol-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="yemekyol-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="yemekyol-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Ay içinde fiilen çalışılan gün</span>
      <input type="number" name="gun" min="1" max="31" step="1" inputmode="numeric" value="<?= e($in['gun']) ?>"<?= $inv('gun') ?>>
      <small>Yıllık izin, rapor ve hafta tatili günleri sayılmaz.</small></label>
    <fieldset>
      <legend id="yy-yemek-lbl">Yemek nasıl sağlanıyor?</legend>
      <div class="seg" role="radiogroup" aria-labelledby="yy-yemek-lbl"<?= $inv('yemekTur') ?>>
        <?php foreach (Calculator::YEMEK_TURLER as $k => $ad): ?>
          <label><input type="radio" name="yemekTur" value="<?= e($k) ?>" <?= $in['yemekTur'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld" data-yemek-tutar><span>Günlük yemek bedeli</span>
      <span class="input-suffix"><input type="text" name="yemek" inputmode="decimal" autocomplete="off" value="<?= e($in['yemek']) ?>" placeholder="Örn. 400,00"<?= $inv('yemek') ?>><b>TL</b></span>
      <small>Kartta günlük yüklenen tutar; nakitte ödenen tutar. Başka amaçla da harcanabilen kartlar için "Nakit" seçin.</small></label>
    <fieldset data-kart-kdv<?= $in['yemekTur'] === 'kart' ? '' : ' hidden' ?>>
      <legend id="yy-kdv-lbl">Kart yüklemesini nasıl girdiniz?</legend>
      <div class="seg" role="radiogroup" aria-labelledby="yy-kdv-lbl">
        <label><input type="radio" name="kartKdv" value="dahil" <?= $in['kartKdv'] === 'dahil' ? 'checked' : '' ?>><span>KDV dahil</span></label>
        <label><input type="radio" name="kartKdv" value="haric" <?= $in['kartKdv'] === 'haric' ? 'checked' : '' ?>><span>KDV hariç</span></label>
      </div>
      <small class="muted g4-ipucu">Gelir vergisi sınırı <?= e($f($p['yemek'])) ?>&nbsp;TL KDV hariçtir. KDV dahil girdiğiniz tutar <?= e($f($gvYemekKart)) ?>&nbsp;TL (KDV %<?= e($f($p['kdv'])) ?> dahil), KDV hariç girdiğiniz tutar <?= e($f($p['yemek'])) ?>&nbsp;TL ile karşılaştırılır.</small>
    </fieldset>
    <fieldset>
      <legend id="yy-yol-lbl">İşe gidiş-geliş (yol) nasıl sağlanıyor?</legend>
      <div class="seg" role="radiogroup" aria-labelledby="yy-yol-lbl"<?= $inv('yolTur') ?>>
        <?php foreach (Calculator::YOL_TURLER as $k => $ad): ?>
          <label><input type="radio" name="yolTur" value="<?= e($k) ?>" <?= $in['yolTur'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld" data-yol-tutar><span>Günlük yol bedeli</span>
      <span class="input-suffix"><input type="text" name="yol" inputmode="decimal" autocomplete="off" value="<?= e($in['yol']) ?>" placeholder="Örn. 200,00"<?= $inv('yol') ?>><b>TL</b></span>
      <small>Karta yüklenen veya nakit ödenen günlük tutar.</small></label>
    <div class="yy-sgk-kutu" data-yol-sgk<?= $in['yolTur'] === 'kart' ? '' : ' hidden' ?>>
      <label class="check"><input type="checkbox" name="yolSgk" value="1" aria-describedby="yy-yolsgk-not" <?= $in['yolSgk'] === '1' ? 'checked' : '' ?>> <span>Toplu taşıma kartını/biletini SGK'da prim dışı say</span></label>
      <small class="muted g4-ipucu" id="yy-yolsgk-not">Kapalıyken (varsayılan) kart/bilet tutarı tutucu yaklaşımla prime tabi sayılır. Nakit yol parası kesin olarak prime tabidir (5510 md. 80/1-c; SGK 2020/20 Genelgesi); kart ve biletin ayni yardım sayılıp prim dışı tutulabileceği görüşü ise tartışmalıdır.</small>
    </div>
    <details class="adv"<?= $in['sgkDonem'] === 'eski' ? ' open' : '' ?>>
      <summary>SGK yemek istisnası dönemi</summary>
      <fieldset class="mt-3 mb-0">
        <legend id="yy-sgk-lbl">Ücretin ait olduğu dönem</legend>
        <div class="seg" role="radiogroup" aria-labelledby="yy-sgk-lbl">
          <label><input type="radio" name="sgkDonem" value="yeni" <?= $in['sgkDonem'] === 'yeni' ? 'checked' : '' ?>><span>17.04.2026'dan itibaren</span></label>
          <label><input type="radio" name="sgkDonem" value="eski" <?= $in['sgkDonem'] === 'eski' ? 'checked' : '' ?>><span>01.01–16.04.2026</span></label>
        </div>
        <small class="muted g4-ipucu">SGK günlük yemek istisnası 7577 sayılı Kanunla 17.04.2026'dan itibaren <?= e($f($p['sgkYemek'])) ?>&nbsp;TL; öncesinde nakit ve başka amaçla da kullanılabilen kartta <?= e($f($p['sgkYemekEski'])) ?>&nbsp;TL, yalnız yemekte kullanılabilen kart ve kuponda tamamı prim dışıydı (SGK 2024/17 Genelgesi). Nisan 2026 gibi karma ayda günleri iki döneme ayırıp iki kez hesaplayın.</small>
      </fieldset>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">İstisnayı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Ücrete eklenecek tutar (GV matrahı)</span><b data-o="ana"><?= ($hata || $sonuc === null) ? '—' : tl($v['toplam']['gvTabi'] ?? 0) . ' TL' ?></b></div>
    <div class="table-wrap" tabindex="0" aria-label="Yemek ve yol istisnası tablosu, yatay kaydırılabilir">
      <table class="tbl" id="yemekyol-sonuc">
        <caption class="sr-only">Yemek ve yol istisnası aylık hesap sonucu</caption>
        <thead><tr><th scope="col"></th><th scope="col" class="r">Yemek</th><th scope="col" class="r">Yol</th><th scope="col" class="r">Toplam</th></tr></thead>
        <tbody>
          <?php foreach ($satirlar as $k => $ad): ?>
            <tr<?= $k === 'gvTabi' || $k === 'sgkTabi' ? ' class="total"' : '' ?>><td><?= e($ad) ?></td>
              <td class="r" data-o="yemek-<?= e($k) ?>"><?= $h($v['yemek'] ?? null, $k) ?></td>
              <td class="r" data-o="yol-<?= e($k) ?>"><?= $h($v['yol'] ?? null, $k) ?></td>
              <td class="r" data-o="toplam-<?= e($k) ?>"><?= $h($v['toplam'] ?? null, $k) ?></td></tr>
          <?php endforeach; ?>
          <tr><td>Damga vergisi (aşan kısım, binde <?= e($f($p['damga'])) ?>)</td><td></td><td></td><td class="r" data-o="damga"><?= ($hata || $sonuc === null) ? '—' : tl($v['damga'] ?? 0) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#yemekyol-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($yil) ?> günlük tutarları: yemek <?= e($f($p['yemek'])) ?>&nbsp;TL KDV hariç (kart/kupon yüklemesinde KDV dahil <?= e($f($gvYemekKart)) ?>&nbsp;TL), SGK yemek <?= e($f($p['sgkYemek'])) ?>&nbsp;TL, toplu taşıma <?= e($f($p['yol'])) ?>&nbsp;TL. İşyerinde verilen yemek ve işverenin servis hizmeti tutar sınırı olmadan istisnadır; nakit yol parasına istisna uygulanmaz ve prime tabidir. Toplu taşıma kartı SGK'da <span data-o="yolSgkNot"><?= $in['yolSgk'] === '1' ? 'prim dışı' : 'prime tabi' ?></span> sayıldı. Ücrete eklenen kısım bordroda kümülatif matrahla vergilenir.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['yemekyol_yemek_gunluk', 'yemekyol_yemek_kdv', 'yemekyol_sgk_yemek', 'yemekyol_sgk_yemek_eski', 'yemekyol_yol_gunluk']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="yemekyol-data"><?= json_encode(['HM' => Calculator::HATA_ALAN, 'V' => Calculator::VARSAYILAN], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('yemekyol') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/yemekyol.js')) ?>" defer></script>
<?php $this->end(); ?>
