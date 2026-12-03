<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');

$va = $a['sonuc'];
$vb = $b['sonuc'];
// İşaretli tutar: indirim satırları "−" (U+2212) ile; kuruşa yuvarlanmış sıfır işaretsiz. JS'deki S() ile aynı.
$sgn = static function (float $n, bool $deduct = false): string {
    $r = round($n, 2) * ($deduct ? -1 : 1);
    return ($r < 0 ? '−' : '') . tl(abs($r)) . ' TL';
};
$oa = static fn (string $k, bool $d = false): string => $va ? $sgn((float) $va[$k], $d) : '—';
$ob = static fn (string $k, bool $d = false): string => $vb ? $sgn((float) $vb[$k], $d) : '—';
$hataA = (array) $a['hataAlan'];
$hataB = (array) $b['hataAlan'];
$inv = static function (string $n) use ($hataA, $hataB): string {
    if (in_array($n, $hataA, true)) {
        return ' aria-invalid="true" aria-describedby="kardagitimi-hata-a"';
    }
    return in_array($n, $hataB, true) ? ' aria-invalid="true" aria-describedby="kardagitimi-hata-b"' : '';
};
$turAd = ['gercek' => 'Gerçek kişi (tam mükellef)', 'dar' => 'Dar mükellef (kişi veya kurum)', 'kurum' => 'Tam mükellef kurum'];
$kdO = \App\Tools\Kardagitimi\Calculator::oranlar(); $kdF = static fn (float $x): string => \App\Core\Num::format($x);
$guncelOran = (float) $pA['donemler'][count($pA['donemler']) - 1][1];
$paramNotA = 'Parametreler: tahmini kurumlar vergisi %' . \App\Core\Num::format($pA['kvOran']) . '; kâr payı stopajı gerçek kişi ve dar mükellef ortakta %'
    . \App\Core\Num::format($guncelOran) . ' (22.12.2024 ve sonrası; 22.12.2021–21.12.2024 arası %' . \App\Core\Num::format(\App\Tools\Kardagitimi\Calculator::ESKI_ORAN) . '), tam mükellef kurum ortakta %0; '
    . '1. tertip yedek akçe kârın %' . $kdF($kdO['birinci']) . '\'i (ödenmiş sermayenin %' . $kdF($kdO['sinir']) . '\'sine kadar), 2. tertip yedek akçe sermayenin %'
    . $kdF($kdO['ilk']) . '\'ini aşan kâr payının %' . $kdF($kdO['ikinci']) . '\'u. Dağıtım tarihi boşsa bugün ('
    . \App\Tools\Kardagitimi\Calculator::tarihTr($pA['bugun']) . ') esas alınır.';
$paramNotB = static fn (array $p): string => $p['yil'] . ' gelirleri: kâr payı istisnası %' . \App\Core\Num::format($p['istisna']) . ' (GVK 22/3), beyan sınırı ' . tl($p['sinir'])
    . ' TL (ücret dışı tarife 2. dilim), stopaj %' . \App\Core\Num::format($p['stopajOran']) . '. Vergi ücret dışı gelirler tarifesiyle hesaplanır.';
$ssrHata = static fn (array $r, string $id): string => $r['hata'] ? '<div class="alert alert-error" id="' . $id . '" role="alert">' . e($r['hata']) . '</div>' : '';
?>
<div class="tool-layout kd" data-kd>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <h2 class="kd-bolum">A. Şirket: dağıtılabilir kâr ve stopaj</h2>
    <?= $ssrHata($a, 'kardagitimi-hata-a') ?>
    <div class="alert alert-error" id="kardagitimi-hata-a-js" data-err-a hidden role="alert"></div>
    <label class="fld"><span>Ticari bilanço kârı (vergi öncesi)</span>
      <span class="input-suffix"><input type="text" name="ticari" inputmode="decimal" autocomplete="off" value="<?= e($in['ticari']) ?>" placeholder="Örn. 1.000.000,00"<?= $inv('ticari') ?>><b>TL</b></span>
    </label>
    <fieldset>
      <legend id="kd-kv-lbl">Kurumlar vergisi</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kd-kv-lbl">
        <label><input type="radio" name="kv_yontem" value="tahmini" <?= $in['kv_yontem'] === 'tahmini' ? 'checked' : '' ?>><span>Tahmini (%<?= e(\App\Core\Num::format($pA['kvOran'])) ?>)</span></label>
        <label><input type="radio" name="kv_yontem" value="girilen" <?= $in['kv_yontem'] === 'girilen' ? 'checked' : '' ?>><span>Tutarı gireceğim</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Hesaplanan kurumlar vergisi</span>
      <span class="input-suffix"><input type="text" name="kv" inputmode="decimal" autocomplete="off" value="<?= e($in['kv']) ?>" placeholder="Örn. 250.000,00"<?= $inv('kv') ?>><b>TL</b></span>
      <small>Yalnız "Tutarı gireceğim" seçiliyken kullanılır. Kesin tutar için <a href="<?= e(path('/araclar/kurumlar-vergisi-hesaplama')) ?>">Kurumlar Vergisi Hesaplama</a> aracını kullanabilirsiniz.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Geçmiş yıl zararları</span>
        <span class="input-suffix"><input type="text" name="gecmis_zarar" inputmode="decimal" autocomplete="off" value="<?= e($in['gecmis_zarar']) ?>" placeholder="0,00"<?= $inv('gecmis_zarar') ?>><b>TL</b></span>
        <small>Ticari bilançoda kapatılmamış zararlar.</small></label>
      <label class="fld"><span>Ödenmiş sermaye</span>
        <span class="input-suffix"><input type="text" name="sermaye" inputmode="decimal" autocomplete="off" value="<?= e($in['sermaye']) ?>" placeholder="Örn. 1.000.000,00"<?= $inv('sermaye') ?>><b>TL</b></span></label>
    </div>
    <label class="fld"><span>Mevcut 1. tertip yedek akçe</span>
      <span class="input-suffix"><input type="text" name="yedek" inputmode="decimal" autocomplete="off" value="<?= e($in['yedek']) ?>" placeholder="0,00"<?= $inv('yedek') ?>><b>TL</b></span>
      <small>Önceki yıllarda ayrılmış genel kanuni yedek akçe (1. tertip); sermayenin %<?= e($kdF($kdO['sinir'])) ?>'sine ulaştıysa yeni ayırma yapılmaz.</small>
    </label>
    <fieldset>
      <legend id="kd-dagitim-lbl">Dağıtılacak kâr payı</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kd-dagitim-lbl">
        <label><input type="radio" name="dagitim" value="tamami" <?= $in['dagitim'] === 'tamami' ? 'checked' : '' ?>><span>Dağıtılabilir kârın tamamı</span></label>
        <label><input type="radio" name="dagitim" value="tutar" <?= $in['dagitim'] === 'tutar' ? 'checked' : '' ?>><span>Tutarı gireceğim</span></label>
      </div>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Brüt kâr payı tutarı</span>
        <span class="input-suffix"><input type="text" name="dagitim_tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['dagitim_tutar']) ?>" placeholder="Örn. 500.000,00"<?= $inv('dagitim_tutar') ?>><b>TL</b></span>
        <small>Yalnız "Tutarı gireceğim" seçiliyken; stopaj öncesi.</small></label>
      <label class="fld"><span>Dağıtım (ödeme) tarihi</span>
        <input type="date" name="tarih" min="<?= e(\App\Tools\Kardagitimi\Calculator::ILK_TARIH) ?>" value="<?= e($in['tarih']) ?>"<?= $inv('tarih') ?>>
        <small>Stopaj oranı bu tarihe göre belirlenir; boşsa bugün.</small></label>
    </div>
    <p class="muted small kd-not">Ortaklar: pay oranı ve türü (en çok <?= \App\Tools\Kardagitimi\Calculator::ORTAK_SAYISI ?> satır; boş satırlar dikkate alınmaz, paylar toplamı %100 olmalı).</p>
    <?php for ($i = 1; $i <= \App\Tools\Kardagitimi\Calculator::ORTAK_SAYISI; $i++): ?>
    <div class="fld-row">
      <label class="fld"><span>Ortak <?= $i ?> payı</span>
        <span class="input-suffix"><input type="text" name="pay<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['pay' . $i]) ?>" placeholder="<?= $i <= 2 ? 'Örn. 50' : '' ?>"<?= $inv('pay' . $i) ?>><b>%</b></span></label>
      <label class="fld"><span>Ortak <?= $i ?> türü</span>
        <select name="tur<?= $i ?>">
          <?php foreach ($turAd as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['tur' . $i] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select></label>
    </div>
    <?php endfor; ?>
    <button class="btn btn-primary btn-block mt-2" type="submit">Dağıtılabilir kârı ve stopajı hesapla</button>

    <hr class="kd-ayrac">
    <h2 class="kd-bolum">B. Gerçek kişi ortak: yıllık beyan</h2>
    <?= $ssrHata($b, 'kardagitimi-hata-b') ?>
    <div class="alert alert-error" id="kardagitimi-hata-b-js" data-err-b hidden role="alert"></div>
    <label class="fld"><span>Kâr payının elde edildiği yıl</span>
      <select name="yil">
        <?php foreach ($yillar as $y): ?><option value="<?= (int) $y ?>" <?= $y === $in['yil'] ? 'selected' : '' ?>><?= (int) $y ?> gelirleri (beyan Mart <?= (int) $y + 1 ?>)</option><?php endforeach; ?>
      </select>
    </label>
    <label class="fld"><span>Yıl içinde elde edilen brüt kâr payı</span>
      <span class="input-suffix"><input type="text" name="b_brut" inputmode="decimal" autocomplete="off" value="<?= e($in['b_brut']) ?>" placeholder="Örn. 1.000.000,00"<?= $inv('b_brut') ?>><b>TL</b></span>
      <small>Tam mükellef kurumlardan nakden veya hesaben alınan kâr paylarının stopaj öncesi toplamı.</small>
    </label>
    <label class="fld"><span>Kesilen stopaj</span>
      <span class="input-suffix"><input type="text" name="b_stopaj" inputmode="decimal" autocomplete="off" value="<?= e($in['b_stopaj']) ?>" placeholder="Boşsa brütün %<?= e(\App\Core\Num::format($pB['stopajOran'])) ?>'i"<?= $inv('b_stopaj') ?>><b>TL</b></span>
      <small>Farklı oranla kesilmişse (ör. 22.12.2024 öncesi kâr dağıtımı) kesilen tutarı yazın.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Stopajı kesilmiş diğer kira/menkul sermaye iradı (brüt)</span>
        <span class="input-suffix"><input type="text" name="b_irat" inputmode="decimal" autocomplete="off" value="<?= e($in['b_irat']) ?>" placeholder="0,00"<?= $inv('b_irat') ?>><b>TL</b></span></label>
      <label class="fld"><span>Bu iratlardan kesilen stopaj</span>
        <span class="input-suffix"><input type="text" name="b_irat_stopaj" inputmode="decimal" autocomplete="off" value="<?= e($in['b_irat_stopaj']) ?>" placeholder="0,00"<?= $inv('b_irat_stopaj') ?>><b>TL</b></span></label>
    </div>
    <small class="muted kd-ipucu">İsteğe bağlı: tevkif yoluyla vergilendirilmiş diğer menkul ve gayrimenkul sermaye iratları (ör. stopajlı işyeri kirası) beyan sınırı hesabına brüt tutarıyla katılır. Mevduat faizi, repo ve fon gelirleri gibi beyan edilmeyen gelirleri yazmayın.</small>
    <fieldset>
      <legend id="kd-irat-gider-lbl">Beyanda iradın gideri</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kd-irat-gider-lbl">
        <label><input type="radio" name="b_irat_gider" value="goturu" <?= $in['b_irat_gider'] === 'goturu' ? 'checked' : '' ?>><span>Götürü gider (%<?= e(\App\Core\Num::format(\App\Tools\Kardagitimi\Calculator::GOTURU)) ?>)</span></label>
        <label><input type="radio" name="b_irat_gider" value="safi" <?= $in['b_irat_gider'] === 'safi' ? 'checked' : '' ?>><span>Safi tutarı gireceğim</span></label>
        <label><input type="radio" name="b_irat_gider" value="yok" <?= $in['b_irat_gider'] === 'yok' ? 'checked' : '' ?>><span>Gider yok</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Beyana girecek safi tutar</span>
      <span class="input-suffix"><input type="text" name="b_irat_safi" inputmode="decimal" autocomplete="off" value="<?= e($in['b_irat_safi']) ?>" placeholder="0,00"<?= $inv('b_irat_safi') ?>><b>TL</b></span>
      <small>Yalnız "Safi tutarı gireceğim" seçiliyken: gerçek gider yönteminde kira gelirinden giderler düşüldükten sonra kalan tutar. Götürü giderde brüt kiranın %<?= e(\App\Core\Num::format(100 - \App\Tools\Kardagitimi\Calculator::GOTURU)) ?>'i matraha girer; menkul sermaye iradı için "Gider yok"u seçin. Sınır kontrolü her durumda brüt tutarla yapılır.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Beyana tabi diğer gelirler (ücret hariç, safi)</span>
        <span class="input-suffix"><input type="text" name="b_diger" inputmode="decimal" autocomplete="off" value="<?= e($in['b_diger']) ?>" placeholder="0,00"<?= $inv('b_diger') ?>><b>TL</b></span></label>
      <label class="fld"><span>Bu gelirlerden kesilen vergi</span>
        <span class="input-suffix"><input type="text" name="b_diger_kesinti" inputmode="decimal" autocomplete="off" value="<?= e($in['b_diger_kesinti']) ?>" placeholder="0,00"<?= $inv('b_diger_kesinti') ?>><b>TL</b></span></label>
    </div>
    <small class="muted">İsteğe bağlı: serbest meslek, ticari kazanç vb. Bu gelirler beyan sınırının hesabına katılır (GVK md. 86/1-c: vergiye tâbi gelir toplamı); sınır aşılırsa kâr payıyla birlikte matraha eklenir ve vergi toplam matrah üzerinden hesaplanır. Ücret ayrı tarifeye tabi olduğu için buraya yazılmaz.</small>
    <button class="btn btn-primary btn-block mt-4" type="submit">Kâr payı gelir vergisini hesapla</button>
  </form>

  <section class="tool-result">
    <h2 class="kd-bolum">A. Şirket tarafı</h2>
    <div class="result-main" aria-live="polite"><span>Dağıtılacak brüt kâr payı</span><b data-a="brut"><?= $oa('brut') ?></b></div>
    <table class="tbl" id="kd-sirket">
      <caption class="sr-only">Dağıtılabilir kâr hesabı</caption>
      <tbody>
        <tr><td>Kurumlar vergisi</td><td class="r" data-a="kv"><?= $oa('kv', true) ?></td></tr>
        <tr><td>Vergi sonrası net kâr</td><td class="r" data-a="net"><?= $oa('net') ?></td></tr>
        <tr><td>Geçmiş yıl zararları</td><td class="r" data-a="gecmisZarar"><?= $oa('gecmisZarar', true) ?></td></tr>
        <tr><td>1. tertip yedek akçe (%<?= e($kdF($kdO['birinci'])) ?>)</td><td class="r" data-a="birinci"><?= $oa('birinci', true) ?></td></tr>
        <tr class="total"><td>Dağıtılabilir kâr</td><td class="r" data-a="dagitilabilir"><?= $oa('dagitilabilir') ?></td></tr>
        <tr><td>Brüt kâr payı</td><td class="r" data-a="brut2"><?= $oa('brut') ?></td></tr>
        <tr><td>2. tertip yedek akçe (%<?= e($kdF($kdO['ikinci'])) ?>)</td><td class="r" data-a="ikinci"><?= $oa('ikinci') ?></td></tr>
        <tr><td>Şirkette kalan kâr</td><td class="r" data-a="kalan"><?= $oa('kalan') ?></td></tr>
        <tr><td>Toplam stopaj</td><td class="r" data-a="stopaj"><?= $oa('stopaj') ?></td></tr>
        <tr class="total"><td>Ortaklara net ödenecek</td><td class="r" data-a="netKarPayi"><?= $oa('netKarPayi') ?></td></tr>
      </tbody>
    </table>
    <div class="table-wrap mt-3">
      <table class="tbl" id="kd-ortaklar">
        <caption class="sr-only">Ortaklara dağıtım tablosu</caption>
        <thead><tr><th>Ortak</th><th>Tür</th><th class="r">Pay</th><th class="r">Brüt</th><th class="r">Stopaj</th><th class="r">Net</th></tr></thead>
        <tbody data-a-satirlar>
          <?php if (!$va): ?><tr><td colspan="6">—</td></tr><?php else: foreach ($va['satirlar'] as $s): ?>
          <tr><td><?= $s['no'] ? 'Ortak ' . (int) $s['no'] : 'Tüm ortaklar' ?></td><td><?= e($turAd[$s['tur']]) ?></td><td class="r">%<?= e(\App\Core\Num::format($s['pay'])) ?></td>
            <td class="r"><?= e($sgn($s['brut'])) ?></td><td class="r"><?= e($sgn($s['stopaj'])) ?> (%<?= e(\App\Core\Num::format($s['oran'])) ?>)</td><td class="r"><?= e($sgn($s['net'])) ?></td></tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-a-notlar <?= $va && $va['notlar'] ? '' : 'hidden' ?>>
      <?php foreach ($va['notlar'] ?? [] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>

    <h2 class="kd-bolum">B. Gerçek kişi ortağın beyanı</h2>
    <div class="result-main" aria-live="polite"><span data-b-etiket><?= $vb && $vb['alacak'] > 0 ? 'İade veya mahsup alacağı' : 'Ödenecek gelir vergisi' ?></span><b data-b="ana"><?= $vb ? e($sgn($vb['alacak'] > 0 ? $vb['alacak'] : $vb['odenecek'])) : '—' ?></b></div>
    <div class="alert alert-info" data-b-mesaj <?= $vb ? '' : 'hidden' ?>><?= $vb ? e($vb['mesaj']) : '' ?></div>
    <table class="tbl" id="kd-ortak">
      <caption class="sr-only">Gerçek kişi ortağın kâr payı beyanı</caption>
      <tbody>
        <tr><td>Brüt kâr payı</td><td class="r" data-b="brut"><?= $ob('brut') ?></td></tr>
        <tr><td>Kesilen stopaj</td><td class="r" data-b="stopaj"><?= $ob('stopaj', true) ?></td></tr>
        <tr><td>Net kâr payı (eline geçen)</td><td class="r" data-b="netKarPayi"><?= $ob('netKarPayi') ?></td></tr>
        <tr><td>İstisna (GVK 22/3, %<?= e($kdF($kdO['istisna'])) ?>)</td><td class="r" data-b="istisna"><?= $ob('istisna', true) ?></td></tr>
        <tr><td>İstisna sonrası kalan kâr payı</td><td class="r" data-b="tabi"><?= $ob('tabi') ?></td></tr>
        <tr><td>Beyana dahil kâr payı</td><td class="r" data-b="beyanKarPayi"><?= $ob('beyanKarPayi') ?></td></tr>
        <tr><td>Beyan sınırı kontrolü (kâr payı yarısı + brüt iratlar + diğer gelirler)</td><td class="r" data-b="kontrol"><?= $ob('kontrol') ?></td></tr>
        <tr><td>Beyana dahil stopajlı diğer iratlar (safi)</td><td class="r" data-b="beyanIrat"><?= $ob('beyanIrat') ?></td></tr>
        <tr><td>Beyana dahil diğer gelirler (ücret hariç)</td><td class="r" data-b="beyanDiger"><?= $ob('beyanDiger') ?></td></tr>
        <tr><td>Vergi matrahı</td><td class="r" data-b="matrah"><?= $ob('matrah') ?></td></tr>
        <tr><td>Hesaplanan gelir vergisi</td><td class="r" data-b="hesaplanan"><?= $ob('hesaplanan') ?></td></tr>
        <tr><td>Mahsup edilecek vergiler</td><td class="r" data-b="mahsup"><?= $ob('mahsup', true) ?></td></tr>
        <tr class="total"><td>Ödenecek gelir vergisi</td><td class="r" data-b="odenecek"><?= $ob('odenecek') ?></td></tr>
        <tr><td>İade veya mahsup alacağı</td><td class="r" data-b="alacak"><?= $ob('alacak') ?></td></tr>
      </tbody>
    </table>
    <ul class="result-note" data-b-notlar <?= $vb && $vb['notlar'] ? '' : 'hidden' ?>>
      <?php foreach ($vb['notlar'] ?? [] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kd-ortaklar">Dağıtım tablosunu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kd-ortak">Beyan sonucunu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($paramNotA) ?></p>
    <p class="result-note" data-b-param><?= e($paramNotB($pB)) ?></p>
    <p class="result-note">Yedek akçe hesabında esas sözleşmedeki ek yedek akçe ve kâr payı hükümleri, yönetim kurulu ve çalışanlara dağıtılan paylar dikkate alınmaz. Sonucu genel kurul kararından ve beyannameden önce mali müşavirinizle kontrol edin.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="kd-params"><?= json_encode(['a' => $pA, 'b' => $paramlar, 'c' => \App\Tools\Kardagitimi\Calculator::sabitler()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kardagitimi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kardagitimi.js')) ?>" defer></script>
<?php $this->end(); ?>
