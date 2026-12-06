<?php
/** @var App\Core\View $this */
use App\Tools\Mtv\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$para = static fn (?array $v, string $k): string => $v ? tl($v[$k]) . ' TL' : '—';
$metin = static fn (?array $v, string $k): string => $v && $v[$k] !== null ? (string) $v[$k] : '—';
$goster = static fn (string $turler): string => ' data-show="' . e($turler) . '"';
// Erişilebilirlik: sunucu hatasında hatalı alan(lar) (Calculator mesajına göre) işaretlenir ve hata mesajına bağlanır.
// Aynı tablo betikte de kullanılır; ilk eşleşen önek geçerlidir. Tescil yılı > vergi yılı hatasında iki alan da işaretlenir.
$hataAlanlari = ['İlk tescil tarihi seçilen vergi yılından' => ['tescil', 'donem'], 'Taşıt türünü' => ['tur'], 'Model yıl' => ['model'], 'İlk tescil' => ['tescil'],
    'Motor silindir' => ['cc'], 'Elektrik motoru' => ['kw'], 'Taşıt değeri' => ['deger'], 'Kasko' => ['kasko'], 'Oturma yeri' => ['koltuk'], 'Azami toplam' => ['kg']];
$hataAlan = [];
foreach ($hata ? $hataAlanlari : [] as $bas => $alan) {
    if (str_starts_with($hata, $bas)) {
        $hataAlan = $alan;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="mtv-hata"' : '';
// Ortak dönem seçimi (donem_field) HTML olarak gelir; vergi yılı hatasında seçim kutusu da işaretlenir.
$donemAlan = static fn (string $html): string => $inv('donem') === '' ? $html : str_replace('<select id="donem" name="donem"', '<select id="donem" name="donem"' . $inv('donem'), $html);
?>
<div class="tool-layout mtv-tool" data-mtv>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="mtv-hata"' : '' ?>>
    <?= $donemAlan(donem_field('Vergi yılı')) ?>
    <?php if ($hata): ?><div class="alert alert-error" id="mtv-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="mtv-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Taşıt türü</span>
      <select name="tur"<?= $inv('tur') ?>>
        <?php foreach (Calculator::TURLER as $k => $ad): ?>
          <option value="<?= e($k) ?>" <?= $in['tur'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <fieldset>
      <legend>Motor</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="motor" value="icten" <?= $in['motor'] === 'icten' ? 'checked' : '' ?>><span>Benzinli, dizel, LPG, hibrit</span></label>
        <label><input type="radio" name="motor" value="elektrik" <?= $in['motor'] === 'elektrik' ? 'checked' : '' ?>><span>Sadece elektrikli</span></label>
      </div>
    </fieldset>
    <label class="fld"<?= $goster('otomobil motosiklet panelvan') ?> data-motor="icten"><span>Motor silindir hacmi</span>
      <span class="input-suffix"><input type="text" name="cc" inputmode="numeric" autocomplete="off" value="<?= e($in['cc']) ?>" placeholder="Örn. 1.598"<?= $inv('cc') ?>><b>cm³</b></span>
      <small>Ruhsattaki silindir hacmi. Hibrit taşıtlarda da silindir hacmi esas alınır.</small>
    </label>
    <label class="fld"<?= $goster('otomobil motosiklet panelvan') ?> data-motor="elektrik"><span>Elektrik motoru gücü</span>
      <span class="input-suffix"><input type="text" name="kw" inputmode="decimal" autocomplete="off" value="<?= e($in['kw']) ?>" placeholder="Örn. 150"<?= $inv('kw') ?>><b>kW</b></span>
      <small>Ruhsatta veya teknik belgede yazan azami güç.</small>
    </label>
    <label class="fld"<?= $goster('otobus') ?>><span>Oturma yeri sayısı</span>
      <input type="text" name="koltuk" inputmode="numeric" autocomplete="off" value="<?= e($in['koltuk']) ?>" placeholder="Örn. 30"<?= $inv('koltuk') ?>>
    </label>
    <label class="fld"<?= $goster('kamyonet') ?>><span>Azami toplam ağırlık</span>
      <span class="input-suffix"><input type="text" name="kg" inputmode="numeric" autocomplete="off" value="<?= e($in['kg']) ?>" placeholder="Örn. 3.500"<?= $inv('kg') ?>><b>kg</b></span>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Model yılı</span>
        <input type="text" name="model" inputmode="numeric" maxlength="4" autocomplete="off" value="<?= e($in['model']) ?>" placeholder="Örn. 2022" aria-required="true"<?= $inv('model') ?>>
      </label>
      <label class="fld"><span>İlk tescil tarihi</span>
        <input type="date" name="tescil" value="<?= e($in['tescil']) ?>" min="1900-01-01" max="<?= e(($yil + 1) . '-12-31') ?>" aria-required="true"<?= $inv('tescil') ?>>
      </label>
    </div>
    <label class="fld"<?= $goster('otomobil') ?> data-deger><span>Taşıt değeri (KDV hariç)</span>
      <span class="input-suffix"><input type="text" name="deger" inputmode="decimal" autocomplete="off" value="<?= e($in['deger']) ?>" placeholder="Örn. 850.000"<?= $inv('deger') ?>><b>TL</b></span>
      <small>1.1.2018 ve sonrası ilk tescilli otomobillerde zorunlu: ilk iktisaptaki KDV matrahı (ÖTV dahil, KDV hariç).</small>
    </label>
    <details class="adv"<?= $goster('otomobil') ?>>
      <summary>2018 öncesi tescilli otomobil: kasko değeri kontrolü</summary>
      <label class="fld"><span>Kasko değeri (isteğe bağlı)</span>
        <span class="input-suffix"><input type="text" name="kasko" inputmode="decimal" autocomplete="off" value="<?= e($in['kasko']) ?>" placeholder="Örn. 400.000"<?= $inv('kasko') ?>><b>TL</b></span>
        <small>Sigorta Birliği'nin Ocak ayında ilan ettiği değer. (I/A) tarifesinde vergi bu değerin %<?= e(ekli(App\Core\Num::format(App\Tools\Mtv\Calculator::kaskoPayi() * 100), 'sini')) ?> aşarsa bir önceki satır uygulanır.</small>
      </label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">MTV'yi hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Yıllık motorlu taşıtlar vergisi</span><b data-o="yillik"><?= $para($v, 'yillik') ?></b></div>
    <div class="alert alert-info" data-o-kapsam <?= $v && $v['kapsamDisi'] ? '' : 'hidden' ?>><?= e($v['kapsamDisi'] ?? '') ?></div>
    <table class="tbl" id="mtv-sonuc">
      <caption class="sr-only">MTV hesaplama sonucu</caption>
      <tbody>
        <tr><td>Tarife</td><td class="r" data-o="tarife"><?= e($metin($v, 'tarife')) ?></td></tr>
        <tr><td>Motor grubu ve dilim</td><td class="r" data-o="grup"><?= e($metin($v, 'grup')) ?></td></tr>
        <tr><td>Tarife satırı</td><td class="r" data-o="satir"><?= e($metin($v, 'satir')) ?></td></tr>
        <tr><td>Taşıtın yaşı</td><td class="r" data-o="yas"><?= $v ? e($v['yas'] . ' (' . $v['yasGrubu'] . ' sütunu)') : '—' ?></td></tr>
        <tr><td>Tarife tutarı</td><td class="r" data-o="tarifeTutari"><?= $para($v, 'tarifeTutari') ?></td></tr>
        <tr data-o-oran <?= $v && $v['oran'] < 100 ? '' : 'hidden' ?>><td>Elektrikli taşıt oranı</td><td class="r" data-o="oran"><?= $v ? '%' . e(tl($v['oran'], floor($v['oran']) == $v['oran'] ? 0 : 2)) : '—' ?></td></tr>
        <tr><td>Yıllık MTV</td><td class="r" data-o="yillik2"><?= $para($v, 'yillik') ?></td></tr>
        <tr><td>1. taksit (Ocak) · son gün <span data-o="vadeOcak"><?= e($v['vadeOcak'] ?? '31.01.' . $yil) ?></span></td><td class="r" data-o="ocak"><?= $para($v, 'ocak') ?></td></tr>
        <tr><td>2. taksit (Temmuz) · son gün <span data-o="vadeTemmuz"><?= e($v['vadeTemmuz'] ?? '31.07.' . $yil) ?></span></td><td class="r" data-o="temmuz"><?= $para($v, 'temmuz') ?></td></tr>
        <tr class="total"><td><span data-o="yilEt"><?= e((string) $yil) ?></span> yılında ödenecek toplam</td><td class="r" data-o="buYil"><?= $para($v, 'buYil') ?></td></tr>
      </tbody>
    </table>
    <ul class="mtv-notlar" data-o-notlar <?= $v && $v['notlar'] ? '' : 'hidden' ?>>
      <?php foreach ($v['notlar'] ?? [] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#mtv-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><span data-o="yilNot"><?= e((string) $yil) ?></span> tarifeleri: 197 s.K. (I), (I/A) ve (II) sayılı tarifeler; elektrikli taşıtlarda %<span data-o="eOran"><?= e(tl($p['eOran'], 0)) ?></span>. Değer dilimi ilk tescil yılının sınırlarıyla belirlenir. Son ödeme günü hafta sonuna denk gelirse izleyen ilk iş günüdür. Tutarlar kuruşa yuvarlanır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(Calculator::KEYS), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="mtv-js"><?= json_encode(['TURLER' => Calculator::TURLER, 'ALANLAR' => $hataAlanlari, 'KASKO_PAYI' => Calculator::kaskoPayi()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('mtv') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/mtv.js')) ?>" defer></script>
<?php $this->end(); ?>
