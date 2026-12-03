<?php
/** @var App\Core\View $this */
use App\Core\Yiufe;
use App\Tools\Enflasyonkatsayi\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="ek-hata"' : '';
$aylar = array_reverse(array_keys($tablo));
$son = Yiufe::son($tablo);
$k5 = static fn (float $k): string => number_format($k, 5, ',', '.');
?>
<div class="tool-layout arac-enflasyonkatsayi" data-enflasyonkatsayi>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="ek-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="ek-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="ek-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Bilanço (mali tablo) ayı</span>
      <select name="bilanco"<?= $inv('bilanco') ?>>
        <?php foreach ($aylar as $ym): ?><option value="<?= e($ym) ?>" <?= $in['bilanco'] === $ym ? 'selected' : '' ?>><?= e(Yiufe::label($ym) . ' – ' . tl($tablo[$ym])) ?></option><?php endforeach; ?>
      </select>
      <small>Yıl sonu için Aralık, geçici vergi dönemi için dönem sonu ayı. Son veri: <?= e(Yiufe::label($son['ay'])) ?>.</small></label>
    <?php for ($i = 1; $i <= Calculator::SATIR_MAX; $i++): ?>
      <fieldset class="ek-satir" data-satir="<?= $i ?>">
        <legend>Kalem <?= $i ?></legend>
        <div class="fld-row">
          <label class="fld"><span>Kalem adı</span>
            <input type="text" name="ad<?= $i ?>" value="<?= e($in['ad' . $i]) ?>" maxlength="80" autocomplete="off" placeholder="Örn. Makine"></label>
          <label class="fld"><span>Düzeltmeye esas tutar</span>
            <span class="input-suffix"><input type="text" name="tutar<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar' . $i]) ?>" placeholder="Örn. 1.000.000,00"<?= $inv('tutar' . $i) ?>><b>TL</b></span></label>
        </div>
        <div class="fld-row">
          <label class="fld"><span>İşlem (kayıt) ayı</span>
            <?php $ayIso = Calculator::ay($in['ay' . $i]); /* "06.2023" gibi biçimler ISO'ya çevrilir; çevrilemeyen değer metin alanında görünür kalır */ ?>
            <input type="<?= $ayIso !== null || $in['ay' . $i] === '' ? 'month' : 'text' ?>" name="ay<?= $i ?>" value="<?= e($ayIso ?? $in['ay' . $i]) ?>" min="<?= e(Calculator::EN_ESKI) ?>" max="<?= e($in['bilanco']) ?>" placeholder="YYYY-AA"<?= $inv('ay' . $i) ?>></label>
          <label class="fld"><span>Endeks (boşsa tablodan)</span>
            <input type="text" name="endeks<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['endeks' . $i]) ?>" placeholder="Tablodan"<?= $inv('endeks' . $i) ?>></label>
        </div>
      </fieldset>
    <?php endfor; ?>
    <button class="btn btn-ghost btn-sm" type="button" data-satir-ekle hidden>+ Kalem ekle</button>
    <button class="btn btn-primary btn-block mt-4" type="submit">Katsayıyı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Toplam düzeltme farkı (698)</span><b data-o="ana"><?= $v ? e(tl($v['toplamFark'])) . ' TL' : '—' ?></b></div>
    <p class="result-note" data-o="bilanco"><?= $v ? e('Bilanço ayı ' . Yiufe::label($v['bilanco']) . ', Yİ-ÜFE ' . tl($v['bilancoEndeks'])) : 'Kalemlerin tutarını ve işlem ayını girin.' ?></p>
    <div class="table-wrap">
      <table class="tbl" id="ek-sonuc">
        <caption class="sr-only">Enflasyon düzeltmesi katsayıları ve düzeltilmiş tutarlar</caption>
        <thead><tr><th scope="col">Kalem</th><th scope="col">İşlem ayı / endeks</th><th scope="col" class="r">Katsayı</th><th scope="col" class="r">Tutar</th><th scope="col" class="r">Düzeltilmiş</th><th scope="col" class="r">Fark</th></tr></thead>
        <tbody data-o="satirlar">
          <?php foreach ($v['satirlar'] ?? [] as $s): ?>
            <tr><td><?= e($s['ad']) ?></td><td><?= e(Yiufe::label($s['ay']) . ' / ' . tl($s['endeks'])) ?><?= $s['elle'] ? ' (elle)' : '' ?></td><td class="r"><?= e($k5($s['katsayi'])) ?></td><td class="r"><?= e(tl($s['tutar'])) ?></td><td class="r"><?= e(tl($s['duzeltilmis'])) ?></td><td class="r"><?= e(tl($s['fark'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr class="total"><td colspan="3">Toplam</td><td class="r" data-o="toplamTutar"><?= $v ? e(tl($v['toplamTutar'])) : '—' ?></td><td class="r" data-o="toplamDuzeltilmis"><?= $v ? e(tl($v['toplamDuzeltilmis'])) : '—' ?></td><td class="r" data-o="toplamFark"><?= $v ? e(tl($v['toplamFark'])) : '—' ?></td></tr></tfoot>
      </table>
    </div>
    <div class="alert alert-warning mt-4">7571 sayılı Kanun'la eklenen VUK geçici 37. madde uyarınca 2025, 2026 ve 2027 hesap dönemlerinde (geçici vergi dönemleri dahil) mali tablolar enflasyon düzeltmesine tabi tutulmaz (mükerrer 298/A-9 kapsamındaki mükellefler hariç). Bu dönemler için sonuç yalnız bilgi amaçlıdır.</div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#ek-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Katsayı = bilanço ayı Yİ-ÜFE ÷ işlem ayı Yİ-ÜFE; virgülden sonra 5 hane (555 Sıra No.lu VUK GT md. 17). Düzeltilmiş tutar kuruşa yuvarlanır; fark 698 Enflasyon Düzeltme Hesabı'na kaydedilir. Endeksler: <a href="<?= e(path('/oranlar/yi-ufe-endeksi')) ?>">Yİ-ÜFE tablosu</a>.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="enflasyonkatsayi-js"><?= json_encode(['tablo' => $tablo, 'aylar' => Yiufe::AYLAR, 'satirIlk' => Calculator::SATIR_ILK, 'hataAlan' => $hataAlan], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/enflasyonkatsayi.js')) ?>" defer></script>
<?php $this->end(); ?>
