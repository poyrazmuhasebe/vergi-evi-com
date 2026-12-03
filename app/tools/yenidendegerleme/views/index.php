<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Yenidendegerleme\Calculator as C;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$t = $v['toplam'] ?? null;
// İşaretli tutar: negatif "−" (U+2212), kuruşa yuvarlanmış sıfır işaretsiz. JS'deki S() ile aynı.
$S = static function (?float $n): string {
    if ($n === null) {
        return '—';
    }
    $r = round($n, 2);
    return ($r < 0 ? '−' : '') . tl(abs($r)) . ' TL';
};
$out = static fn (string $k): string => $t ? $S((float) $t[$k]) : '—';
$pct = static fn (?float $n): string => $n === null ? 'oran yok' : '%' . Num::format($n);
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="yd-hata"' : '';
$yil = (int) $in['yil'];
$tab = $oranlar[$yil] ?? ['g1' => null, 'g2' => null, 'g3' => null, 'yil' => null, 'yilDurum' => null];
$dlbl = static fn (array $tb, string $d): string => $pct($tb[$d]) . ($d === 'yil' && ($tb['yilDurum'] ?? null) === 'bekleniyor' ? ', tebliğ bekleniyor' : '');
$paramNot = static fn (int $y, array $tb): string => $y . ' yeniden değerleme oranları: 1. geçici dönem ' . $pct($tb['g1']) . ', 2. geçici dönem ' . $pct($tb['g2'])
    . ', 3. geçici dönem ' . $pct($tb['g3']) . ', yıl sonu ' . $pct($tb['yil']) . (($tb['yilDurum'] ?? null) === 'bekleniyor' ? ' (hesaplanan; tebliğ bekleniyor)' : '') . '.';
// Görünen satır sayısı: en az 5; dolu ya da hatalı son satıra kadar.
$goster = C::SATIR_MIN;
for ($i = 1; $i <= C::SATIR_MAX; $i++) {
    foreach (['ad', 'brut', 'bir', 'aor', 'giris'] as $k) {
        if ($in[$k . $i] !== '' || in_array($k . $i, (array) $hataAlan, true)) {
            $goster = max($goster, $i);
        }
    }
    if (in_array('tur' . $i, (array) $hataAlan, true) || ($in['tur' . $i] !== '' && $in['tur' . $i] !== 'amortismana')) {
        $goster = max($goster, $i);
    }
}
$hasOnceki = $v && $v['onceki'] !== 'yok';
?>
<div class="tool-layout" data-yd>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="yd-hata"' : '' ?>>
    <label class="fld"><span>Değerleme yılı (hesap dönemi)</span>
      <select name="yil"<?= $inv('yil') ?>>
        <?php foreach (array_keys($oranlar) as $y): ?><option value="<?= (int) $y ?>" <?= $y === $yil ? 'selected' : '' ?>><?= (int) $y ?></option><?php endforeach; ?>
      </select>
    </label>
    <?php if ($hata): ?><div class="alert alert-error" id="yd-hata" role="alert"<?= !empty($secimHata) ? ' data-secim-hata' : '' ?>><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="yd-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span id="yd-donem-lbl">Değerleme dönemi</span>
      <select name="ddonem" aria-labelledby="yd-donem-lbl"<?= $inv('ddonem') ?>>
        <?php foreach (C::DONEM_AD as $d => $ad): ?>
        <option value="<?= e($d) ?>" data-dl="<?= e($d) ?>" data-ad="<?= e($ad) ?>"<?= $in['ddonem'] === $d ? ' selected' : '' ?>><?= e($ad . ' — ' . $dlbl($tab, $d)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <fieldset>
      <legend id="yd-onceki-lbl">Bu yıl daha önce yeniden değerleme yapıldı mı?</legend>
      <div class="seg" role="radiogroup" aria-labelledby="yd-onceki-lbl"<?= $inv('onceki') ?>>
        <label><input type="radio" name="onceki" value="yok" <?= $in['onceki'] === 'yok' ? 'checked' : '' ?>><span>Hayır</span></label>
        <?php foreach (['g1', 'g2', 'g3'] as $d): ?>
        <label><input type="radio" name="onceki" value="<?= e($d) ?>" <?= $in['onceki'] === $d ? 'checked' : '' ?>><span><?= e(C::DONEM_KISA[$d]) ?></span></label>
        <?php endforeach; ?>
      </div>
      <small>Önceki dönemde değerleme yaptıysanız yeni oran yine yıl başı değerlerine uygulanır; o dönemde kaydedilen artış düşülür. Brüt değer ve birikmiş amortisman olarak yıl başı (önceki değerleme öncesi) tutarları girin.</small>
    </fieldset>
    <details class="adv"<?= $in['oran'] !== '' || $in['onceki_oran'] !== '' || array_intersect(['oran', 'onceki_oran'], (array) $hataAlan) ? ' open' : '' ?>>
      <summary>Oranı değiştir</summary>
      <div class="fld-row mt-3">
        <label class="fld"><span>Uygulanacak oran</span>
          <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="<?= e($tab[$in['ddonem']] === null ? '' : Num::format($tab[$in['ddonem']])) ?>"<?= $inv('oran') ?>><b>%</b></span>
          <small>Boş bırakırsanız tablodaki oran kullanılır.</small></label>
        <label class="fld"><span>Önceki dönemde uygulanan oran</span>
          <span class="input-suffix"><input type="text" name="onceki_oran" inputmode="decimal" autocomplete="off" value="<?= e($in['onceki_oran']) ?>" placeholder="<?= e($in['onceki'] !== 'yok' && $tab[$in['onceki']] !== null ? Num::format($tab[$in['onceki']]) : '') ?>"<?= $inv('onceki_oran') ?>><b>%</b></span>
          <small>Yalnız önceki değerleme seçiliyse kullanılır.</small></label>
      </div>
    </details>
    <p class="yd-etiket" id="yd-kiymet-lbl">Kıymetler (değerleme dönemi başındaki kayıtlı değerler)</p>
    <div class="table-wrap">
      <table class="tbl tbl-giris yd-kiymet" aria-labelledby="yd-kiymet-lbl">
        <thead><tr><th scope="col">Kıymet adı</th><th scope="col">Türü</th><th scope="col">Brüt değer (TL)</th><th scope="col">Birikmiş amortisman (TL)</th><th scope="col">Amortisman oranı (%)</th><th scope="col">Aktife giriş yılı</th></tr></thead>
        <tbody>
        <?php for ($i = 1; $i <= C::SATIR_MAX; $i++): ?>
          <tr data-row="<?= $i ?>"<?= $i > $goster ? ' hidden' : '' ?>>
            <td data-label="Kıymet adı"><input type="text" name="ad<?= $i ?>" maxlength="80" autocomplete="off" value="<?= e($in['ad' . $i]) ?>" aria-label="<?= $i ?>. kıymet adı" placeholder="<?= $i === 1 ? 'Örn. Makine' : '' ?>"></td>
            <td data-label="Türü"><select name="tur<?= $i ?>" aria-label="<?= $i ?>. kıymet türü"<?= $inv('tur' . $i) ?>>
              <?php foreach (C::TURLER as $tk => $ta): ?><option value="<?= e($tk) ?>" <?= ($in['tur' . $i] === $tk || ($tk === 'amortismana' && !isset(C::TURLER[$in['tur' . $i]]))) ? 'selected' : '' ?>><?= e($ta) ?></option><?php endforeach; ?>
            </select></td>
            <td data-label="Brüt değer (TL)"><input type="text" name="brut<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['brut' . $i]) ?>" aria-label="<?= $i ?>. kıymet brüt değer (TL)"<?= $i === 1 ? ' placeholder="200.000,00" aria-required="true"' : '' ?><?= $inv('brut' . $i) ?>></td>
            <td data-label="Birikmiş amortisman (TL)"><input type="text" name="bir<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['bir' . $i]) ?>" aria-label="<?= $i ?>. kıymet birikmiş amortisman (TL)"<?= $i === 1 ? ' placeholder="70.000,00"' : '' ?><?= $inv('bir' . $i) ?>></td>
            <td data-label="Amortisman oranı (%)"><input type="text" name="aor<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['aor' . $i]) ?>" aria-label="<?= $i ?>. kıymet amortisman oranı (%)"<?= $i === 1 ? ' placeholder="5"' : '' ?><?= $inv('aor' . $i) ?>></td>
            <td data-label="Aktife giriş yılı"><input type="text" name="giris<?= $i ?>" inputmode="numeric" maxlength="4" autocomplete="off" value="<?= e($in['giris' . $i]) ?>" aria-label="<?= $i ?>. kıymet aktife giriş yılı"<?= $i === 1 ? ' placeholder="2015"' : '' ?><?= $inv('giris' . $i) ?>></td>
          </tr>
        <?php endfor; ?>
        </tbody>
      </table>
    </div>
    <button class="btn btn-ghost btn-sm mt-2" type="button" data-add hidden><?= icon('plus') ?> Satır ekle</button>
    <p class="muted small mt-2">Amortisman oranı ve aktife giriş yılı isteğe bağlıdır. Oran girilirse yeni değer üzerinden amortisman hesaplanır; ikisi birlikte girilirse ayrılmamış amortisman ayrılmış sayılır (birikmiş amortisman en az brüt × oran × geçen yıl kabul edilir).</p>
    <button class="btn btn-primary btn-block mt-4" type="submit">Değer artışını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Bu dönemde 522 hesaba kaydedilecek değer artışı</span><b data-o="kaydedilecek"><?= $out('kaydedilecek') ?></b></div>
    <table class="tbl" id="yd-ozet">
      <caption class="sr-only">Yeniden değerleme sonucu (toplam)</caption>
      <tbody>
        <tr><td>Brüt değer</td><td class="r" data-o="brut"><?= $out('brut') ?></td></tr>
        <tr><td>Esas alınan birikmiş amortisman</td><td class="r" data-o="esasBirikmis"><?= $out('esasBirikmis') ?></td></tr>
        <tr><td>Net defter değeri</td><td class="r" data-o="net"><?= $out('net') ?></td></tr>
        <tr><td>Uygulanan yeniden değerleme oranı</td><td class="r" data-o="oran"><?= $v ? e($pct($v['oran'])) : '—' ?></td></tr>
        <tr class="total"><td>Yeniden değerlenmiş brüt değer</td><td class="r" data-o="yeniBrut"><?= $out('yeniBrut') ?></td></tr>
        <tr><td>Yeniden değerlenmiş birikmiş amortisman</td><td class="r" data-o="yeniBirikmis"><?= $out('yeniBirikmis') ?></td></tr>
        <tr><td>Yeniden değerlenmiş net değer</td><td class="r" data-o="yeniNet"><?= $out('yeniNet') ?></td></tr>
        <tr><td>Yıl içindeki toplam değer artışı</td><td class="r" data-o="artis"><?= $out('artis') ?></td></tr>
        <tr data-only="onceki"<?= $hasOnceki ? '' : ' hidden' ?>><td>Önceki dönemde kaydedilen artış (<span data-o="oncekiOran"><?= $hasOnceki ? e($pct($v['oncekiOran'])) : '' ?></span>)</td><td class="r" data-o="oncekiArtis"><?= $hasOnceki ? $out('oncekiArtis') : '—' ?></td></tr>
        <tr class="total"><td>Bu dönemde kaydedilecek artış</td><td class="r" data-o="kaydedilecek2"><?= $out('kaydedilecek') ?></td></tr>
        <tr data-only="amort"<?= $v && $v['amortVar'] ? '' : ' hidden' ?>><td>Yeni değer üzerinden yıllık amortisman</td><td class="r" data-o="yillikAmort"><?= $out('yillikAmort') ?></td></tr>
        <tr data-only="donem"<?= $v && $v['amortVar'] && $v['donemli'] ? '' : ' hidden' ?>><td>Bu dönem ayrılacak amortisman (<span data-o="kist"><?= $v ? (int) $v['k'] . '/4 kümülatif' : '' ?></span>)</td><td class="r" data-o="donemAmort"><?= $out('donemAmort') ?></td></tr>
      </tbody>
    </table>
    <div class="table-wrap mt-3" tabindex="0" aria-label="Kıymet bazında sonuç, yatay kaydırılabilir">
      <table class="tbl" id="yd-satirlar">
        <caption class="yd-baslik">Kıymet bazında</caption>
        <thead><tr><th scope="col">Kıymet</th><th scope="col" class="r">Yeni brüt</th><th scope="col" class="r">Yeni birikmiş amortisman</th><th scope="col" class="r">Kaydedilecek artış</th><th scope="col" class="r">Yıllık amortisman</th></tr></thead>
        <tbody data-o-rows>
        <?php foreach ($v['rows'] ?? [] as $r): ?>
          <tr><td><?= e($r['satir'] . '. ' . ($r['ad'] !== '' ? $r['ad'] : 'Kıymet')) ?></td><td class="r"><?= $S($r['yeniBrut']) ?></td><td class="r"><?= $S($r['yeniBirikmis']) ?></td><td class="r"><?= $S($r['kaydedilecek']) ?></td><td class="r"><?= $S($r['yillikAmort']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="table-wrap mt-3" tabindex="0" aria-label="Yevmiye kaydı, yatay kaydırılabilir">
      <table class="tbl" id="yd-kayit">
        <caption class="yd-baslik">Yevmiye kaydı (bu dönem)</caption>
        <thead><tr><th scope="col">Hesap</th><th scope="col" class="r">Borç</th><th scope="col" class="r">Alacak</th></tr></thead>
        <tbody>
          <tr><td>25x / 26x İlgili kıymet hesabı (ör. 253 Tesis, Makine ve Cihazlar)</td><td class="r" data-o="brutFark"><?= $out('brutFark') ?></td><td class="r"></td></tr>
          <tr><td>257 / 268 Birikmiş Amortismanlar (-)</td><td class="r"></td><td class="r" data-o="birFark"><?= $out('birFark') ?></td></tr>
          <tr><td>522 MDV Yeniden Değerleme Artışları</td><td class="r"></td><td class="r" data-o="kaydedilecek3"><?= $out('kaydedilecek') ?></td></tr>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-o-notlar <?= $v && $v['notlar'] ? '' : 'hidden' ?>>
      <?php foreach ($v['notlar'] ?? [] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#yd-ozet">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o-param><?= e($paramNot($yil, $tab)) ?></p>
    <p class="result-note">Değer artışı vergiye tabi değildir; pasifte özel fonda tutulur, sermayeye eklenebilir. Kıymet elden çıkarılırsa fon satış kazancına eklenir. Sonucu yasal kayıtlarınız ve ilan edilen oranla kontrol edin.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="yd-params"><?= json_encode(['oranlar' => $oranlar, 'turHata' => C::TUR_HATA, 'turler' => array_keys(C::TURLER), 'donemKisa' => C::DONEM_KISA, 'max' => C::SATIR_MAX], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('yenidendegerleme') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/yenidendegerleme.js')) ?>" defer></script>
<?php $this->end(); ?>
