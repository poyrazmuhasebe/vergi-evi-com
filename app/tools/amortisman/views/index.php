<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$aylar = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
$yuzde = static fn (float $n): string => '%' . rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
$L = App\Tools\Amortisman\Liste::class;
$azami = $tur ? max(App\Tools\Amortisman\Calculator::AZAMI_OMUR, (int) $tur['yil']) : App\Tools\Amortisman\Calculator::AZAMI_OMUR;
// Erişilebilirlik: hata mesajı → hatalı alan(lar). Aynı tablo betikte de kullanılır (JS ve sunucu aynı alanı işaretler).
$hataMap = [
    App\Tools\Amortisman\Calculator::TUR_HATA => ['tur'],
    'Maliyet bedeli' => ['maliyet'],
    'Faydalı ömür' => ['omur'],
    'Amortisman yöntemini' => ['yontem'],
    'Aktifleştirme yılı' => ['yil'],
    'Edinim ayı' => ['ay'],
];
$hataAlan = [];
foreach ($hata ? $hataMap : [] as $k => $v) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $v;
        break;
    }
}
// $d: alanın kendi aria-describedby değeri (hata kimliğiyle birleştirilir).
$inv = static fn (string $n, string $d = ''): string => in_array($n, $hataAlan, true)
    ? ' aria-invalid="true" aria-describedby="' . trim('amortisman-hata ' . $d) . '"'
    : ($d !== '' ? ' aria-describedby="' . $d . '"' : '');
?>
<div class="tool-layout amortisman arac-amortisman" data-amortisman>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="amortisman-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="amortisman-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="amortisman-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Maliyet bedeli</span>
      <span class="input-suffix"><input type="text" name="maliyet" inputmode="decimal" autocomplete="off" value="<?= e($in['maliyet']) ?>" placeholder="Örn. 500.000,00"<?= $inv('maliyet') ?>><b>TL</b></span>
      <small>Alış bedeli ile maliyete eklenen giderler (KDV hariç, indirilecek KDV maliyete girmez).</small>
    </label>
    <div class="fld amortisman-tur" data-tur-fld>
      <label for="amr-tur" id="amr-tur-lbl"><span>Amortisman türü (isteğe bağlı)</span></label>
      <div class="amortisman-tur-satir" data-tur-satir>
        <?php /* JS kapalıyken: aranabilir metin alanı + datalist (değer liste sıra no'su; "6.1 Otomobiller…" gibi etiketin başındaki no da kabul edilir, Calculator::formdan).
           JS açıkken alan ve datalist kaldırılıp yerine erişilebilir combobox kurulur (assets/js/tools/amortisman.js). */ ?>
        <input type="text" name="tur" id="amr-tur" list="amr-tur-liste" value="<?= e($in['tur']) ?>" autocomplete="off" spellcheck="false" placeholder="Sıra no ya da ad: 6.1, otomobil, bilgisayar…"<?= $inv('tur', 'amr-tur-yardim') ?> data-tur-select>
        <datalist id="amr-tur-liste" data-tur-liste>
          <?php foreach ($L::gruplar() as $g): foreach ($g['secenekler'] as $o): ?><option value="<?= e($o['no']) ?>"><?= e($o['etiket']) ?></option><?php endforeach; endforeach; ?>
        </datalist>
      </div>
      <small id="amr-tur-yardim">Faydalı ömrü bilmiyorsanız kıymetin türünü seçin: süre VUK 333 Sıra No.lu Tebliğ listesinden alınır ve yazdığınız süre yok sayılır.</small>
      <p class="amortisman-secili" data-tur-secili<?= $tur ? '' : ' hidden' ?>><?php if ($tur): ?><?= e($L::seciliBilgi($tur)) ?><?php endif; ?></p>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Faydalı ömür <em class="amortisman-kaynak" id="amr-omur-not" data-omur-not<?= $tur ? '' : ' hidden' ?>>Seçilen türden</em></span>
        <span class="input-suffix"><input type="number" name="omur" min="1" max="<?= $azami ?>" step="1" value="<?= e($in['omur']) ?>"<?= $tur ? ' readonly aria-readonly="true" class="amortisman-kilit"' : '' ?><?= $inv('omur', $tur ? 'amr-omur-not' : '') ?>><b>yıl</b></span>
        <small>Amortisman listesindeki süre (ör. taşıtlar 5, demirbaş 4–10 yıl). Tür seçerseniz kendiliğinden dolar.</small></label>
      <label class="fld"><span>Aktifleştirme yılı</span>
        <input type="number" name="yil" min="1900" max="2200" step="1" value="<?= e($in['yil']) ?>"<?= $inv('yil') ?>></label>
    </div>
    <fieldset>
      <legend id="amr-yontem-lbl">Yöntem</legend>
      <div class="seg" role="radiogroup" aria-labelledby="amr-yontem-lbl"<?= $inv('yontem') ?>>
        <label><input type="radio" name="yontem" value="normal" <?= $in['yontem'] === 'normal' ? 'checked' : '' ?>><span>Normal</span></label>
        <label><input type="radio" name="yontem" value="azalan" <?= $in['yontem'] === 'azalan' ? 'checked' : '' ?>><span>Azalan bakiyeler</span></label>
      </div>
    </fieldset>
    <details class="adv"<?= $in['kist'] ? ' open' : '' ?>>
      <summary>Kıst amortisman (binek otomobil)</summary>
      <label class="check mt-3"><input type="checkbox" name="kist" value="1" <?= $in['kist'] ? 'checked' : '' ?>> İlk yılda kıst amortisman uygula</label>
      <label class="fld"><span>Edinim (aktife giriş) ayı</span>
        <select name="ay"<?= $inv('ay') ?>>
          <?php foreach ($aylar as $i => $a): ?><option value="<?= $i + 1 ?>" <?= $in['ay'] === (string) ($i + 1) ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?>
        </select>
        <small>Edinim ayı dahil yıl sonuna kalan aylar için amortisman ayrılır; ilk yıl ayrılmayan kısım faydalı ömrün son yılında gider yazılır.</small></label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Amortismanı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>İlk yıl amortismanı</span><b data-o="ilkYil"><?= $tablo ? tl($tablo['ilkYil']) . ' TL' : '—' ?></b></div>
    <table class="tbl" id="amr-ozet">
      <caption class="sr-only">Amortisman özeti</caption>
      <tbody>
        <tr><td>Uygulanan oran</td><td class="r" data-o="oran"><?= $tablo ? e($yuzde($tablo['oran'])) : '—' ?></td></tr>
        <tr><td>Amortisman süresi</td><td class="r" data-o="sure"><?= $tablo ? count($tablo['rows']) . ' yıl' : '—' ?></td></tr>
        <tr class="total"><td>Toplam amortisman</td><td class="r" data-o="toplam"><?= $tablo ? tl($tablo['toplam']) . ' TL' : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#amr-tablo">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o="turNot"<?= $tur ? '' : ' hidden' ?>><?= $tur ? e($L::sonucNotu($tur)) : '' ?></p>
    <p class="result-note">Normal oran = 1 / faydalı ömür. Azalan bakiyelerde oran normalin 2 katı, en fazla %50; son yılda kalan değerin tamamı ayrılır (VUK md. 315, mükerrer 315, md. 320).</p>
  </section>
</div>

<section class="plan-wrap" <?= $tablo ? '' : 'hidden' ?> data-plan-wrap>
  <h2>Amortisman tablosu</h2>
  <div class="table-wrap" tabindex="0" aria-label="Amortisman tablosu, yatay kaydırılabilir">
    <table class="tbl" id="amr-tablo">
      <thead><tr><th scope="col">Yıl</th><th scope="col" class="r">Dönem başı değer</th><th scope="col" class="r">Ayrılan amortisman</th><th scope="col" class="r">Birikmiş amortisman</th><th scope="col" class="r">Net değer</th><th scope="col">Açıklama</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($tablo['rows'] ?? [] as $r): ?>
          <tr><td><?= (int) $r['yil'] ?></td><td class="r"><?= tl($r['bas']) ?></td><td class="r"><?= tl($r['amortisman']) ?></td><td class="r"><?= tl($r['birikmis']) ?></td><td class="r"><?= tl($r['net']) ?></td><td><?= e($r['not']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="amr-liste"><?= json_encode(['r' => $L::istemciVerisi(), 'n' => $L::NOTLAR], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="amortisman-js"><?= json_encode(['TUR_HATA' => App\Tools\Amortisman\Calculator::TUR_HATA, 'HM' => $hataMap, 'MAKS_SONUC' => (int) App\Tools\Amortisman\Liste::AZAMI_SONUC, 'AZALAN_AZAMI' => App\Tools\Amortisman\Calculator::azalanAzamiOran()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('amortisman') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/amortisman.js')) ?>" defer></script>
<?php $this->end(); ?>
