<?php
/** @var App\Core\View $this */
use App\Tools\Pismanlik\Calculator as P;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$pct = static fn (float $n): string => '%' . P::pct($n);
$dmy = static fn (string $iso): string => substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4);
$guncel = end($rates);
$mod = isset(P::MODLAR[$in['mod']]) ? $in['mod'] : 'pismanlik';
$bt = isset(P::BITIS_TURLERI[$in['bitistur']]) ? $in['bitistur'] : 'tahakkuk';
$baslik = static fn (string $m): string => $m === 'faiz' ? 'Gecikme faizi' : 'Pişmanlık zammı';
$buton = static fn (string $m): string => $m === 'faiz' ? 'Gecikme faizini hesapla' : 'Pişmanlık zammını hesapla';
// Erişilebilirlik: sunucu hatasında hatalı alan(lar) işaretlenir ve hata mesajına bağlanır (P::HATA_ALAN; betik aynı tabloyu kullanır).
$hataAlan = P::hataAlan($hata);
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="pismanlik-hata"' : '';
$o = static fn (string $k): string => $sonuc ? tl($sonuc[$k]) . ' TL' : '—';
$notlar = $sonuc ? P::notlar($sonuc) : [];
?>
<div class="tool-layout pz" data-pz>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="pismanlik-hata"' : '' ?>>
    <?php if (!$uyumlu): ?><div class="alert alert-warning" role="note">Oran tablosunun son satırı (aylık %<?= e(P::pct($guncel[1])) ?>) sitenin genel gecikme zammı parametresiyle (aylık %<?= e(P::pct($ortakOran)) ?>) uyuşmuyor. Güncel oranı Resmî Gazete'den teyit edin.</div><?php endif; ?>
    <?php if ($hata): ?><div class="alert alert-error" id="pismanlik-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="pismanlik-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="pz-mod-lbl">Hesaplama türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="pz-mod-lbl" data-grp="mod"<?= $inv('mod') ?>>
        <?php foreach (P::MODLAR as $k => $ad): ?><label><input type="radio" name="mod" value="<?= e($k) ?>" <?= $in['mod'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <noscript><p class="muted"><small>JavaScript kapalıyken iki hesap türünün alanları birlikte görünür; seçtiğiniz türe ait alanları doldurmanız yeterlidir.</small></p></noscript>
    <label class="fld"><span>Vergi tutarı (asıl)</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 100.000,00" aria-required="true"<?= $inv('tutar') ?>><b>TL</b></span>
      <small>Zam ve faiz yalnız vergi aslına uygulanır; ceza ve fer'i alacakları eklemeyin.</small></label>
    <label class="fld"><span>Normal vade tarihi</span>
      <input type="date" name="vade" value="<?= e($in['vade']) ?>" aria-required="true"<?= $inv('vade') ?>>
      <small>Verginin kanuni süresinde ödenmesi gereken son gün (ör. KDV'de beyan ayının 28'i).</small></label>
    <div data-only="pismanlik">
      <div class="fld-row">
        <label class="fld"><span>Pişmanlık beyan tarihi</span>
          <input type="date" name="beyan" value="<?= e($in['beyan']) ?>" aria-required="true"<?= $inv('beyan') ?>>
          <small>Pişmanlık dilekçesi ve beyannamenin verildiği gün.</small></label>
        <label class="fld"><span>Ödeme tarihi (isteğe bağlı)</span>
          <input type="date" name="odeme" value="<?= e($in['odeme']) ?>"<?= $inv('odeme') ?>>
          <small>Boş bırakılırsa beyanı izleyen <?= (int) App\Tools\Pismanlik\Calculator::odemeSuresi() ?>. gün (son ödeme günü) kullanılır.</small></label>
      </div>
    </div>
    <div data-only="faiz">
      <fieldset>
        <legend id="pz-bt-lbl">Bitiş tarihi türü</legend>
        <div class="seg" role="radiogroup" aria-labelledby="pz-bt-lbl" aria-describedby="pz-bt-acik" data-grp="bitistur"<?= $inv('bitistur') ?>>
          <?php foreach (P::BITIS_TURLERI as $k => [$ad]): ?><label><input type="radio" name="bitistur" value="<?= e($k) ?>" <?= $in['bitistur'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
        </div>
        <ul class="pz-acik muted" id="pz-bt-acik">
          <?php foreach (P::BITIS_TURLERI as [$ad, , $acik]): ?><li><small><strong><?= e($ad) ?>:</strong> <?= e($acik) ?></small></li><?php endforeach; ?>
        </ul>
      </fieldset>
      <label class="fld"><span data-bitis-lbl><?= e(P::BITIS_TURLERI[$bt][1]) ?></span>
        <input type="date" name="bitis" value="<?= e($in['bitis']) ?>" aria-required="true"<?= $inv('bitis') ?>>
        <small>Gecikme faizi normal vadeden bu tarihe kadar, yalnız tam aylar için hesaplanır.</small></label>
    </div>
    <details class="adv">
      <summary>Uygulanan oran tablosu</summary>
      <div class="table-wrap mt-3">
        <table class="tbl">
          <caption class="sr-only">Gecikme zammı oranları (pişmanlık zammı ve gecikme faizinde de kullanılır)</caption>
          <thead><tr><th scope="col">Başlangıç</th><th scope="col" class="r">Aylık oran</th></tr></thead>
          <tbody>
            <?php foreach (array_reverse($rates) as $r): ?><tr><td><?= e($dmy($r[0])) ?></td><td class="r"><?= e($pct($r[1])) ?></td></tr><?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <small class="muted">6183 sayılı Kanun md. 51 oranları; Cumhurbaşkanı kararıyla değiştiğinde güncellenir.</small>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit" data-btn><?= e($buton($mod)) ?></button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o-baslik><?= e($baslik($sonuc['mod'] ?? $mod)) ?></span><b data-o="zam"><?= $o('zam') ?></b></div>
    <table class="tbl" id="pz-ozet">
      <caption class="sr-only">Hesap özeti</caption>
      <tbody>
        <tr><td>Vergi (asıl)</td><td class="r" data-o="tutar"><?= $o('tutar') ?></td></tr>
        <tr><td>Normal vade</td><td class="r" data-o="vade"><?= $sonuc ? e($sonuc['vade']) : '—' ?></td></tr>
        <tr data-o-sonrow<?= ($sonuc['mod'] ?? $mod) === 'faiz' ? ' hidden' : '' ?>><td>Son ödeme günü</td><td class="r" data-o="sonGun"><?= $sonuc && $sonuc['mod'] === 'pismanlik' ? e($sonuc['sonGun']) : '—' ?></td></tr>
        <tr><td data-o-bitislbl><?= ($sonuc['mod'] ?? $mod) === 'faiz' ? 'Bitiş tarihi' : 'Hesaplanan ödeme günü' ?></td><td class="r" data-o="bitis"><?= $sonuc ? e($sonuc['bitis']) : '—' ?></td></tr>
        <tr><td>Süre</td><td class="r" data-o="sure"><?= $sonuc ? e(P::sureMetni($sonuc)) : '—' ?></td></tr>
        <tr><td>Toplam oran</td><td class="r" data-o="toplamOran"><?= $sonuc ? e($pct($sonuc['toplamOran'])) : '—' ?></td></tr>
        <tr class="total"><td>Ödenecek toplam (vergi + <span data-o-kisa><?= ($sonuc['mod'] ?? $mod) === 'faiz' ? 'faiz' : 'zam' ?></span>)</td><td class="r" data-o="odenecek"><?= $o('odenecek') ?></td></tr>
      </tbody>
    </table>
    <div data-o-notlar>
      <?php foreach ($notlar as [$tur, $metin]): ?><div class="alert alert-<?= e($tur) ?>"><?= e($metin) ?></div><?php endforeach; ?>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#pz-dokum">Dökümü kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Her aylık dönem vade gününe bağlıdır ve o dönemin ilk gününde yürürlükteki aylık oranla hesaplanır (ay içinde oran değişirse dönemin tamamına eski oran). Pişmanlık zammında ay kesri tam ay sayılır; gecikme faizinde ay kesri dikkate alınmaz. Tutar = vergi × toplam oran / 100, kuruşa yuvarlanır. Güncel oran: <?= e($dmy($guncel[0])) ?> tarihinden itibaren aylık <?= e($pct($guncel[1])) ?>.</p>
  </section>
</div>

<section class="plan-wrap" <?= $sonuc && $sonuc['rows'] ? '' : 'hidden' ?> data-plan-wrap>
  <h2>Aylık dönemlere göre döküm</h2>
  <div class="table-wrap" tabindex="0" aria-label="Dönem dökümü, yatay kaydırılabilir">
    <table class="tbl" id="pz-dokum">
      <thead><tr><th scope="col" class="r">Dönem</th><th scope="col">Başlangıç</th><th scope="col">Bitiş</th><th scope="col" class="r">Aylık oran</th><th scope="col" class="r">Tutar (TL)</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($sonuc['rows'] ?? [] as $r): ?>
          <tr><td class="r"><?= (int) $r['no'] ?></td><td><?= e($r['baslangic']) ?></td><td><?= e($r['bitis']) ?></td><td class="r"><?= e($pct($r['oran'])) ?></td><td class="r"><?= tl($r['zam']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-plan-foot>
        <?php if ($sonuc && $sonuc['rows']): ?><tr class="total"><td colspan="3">Toplam</td><td class="r"><?= e($pct($sonuc['toplamOran'])) ?></td><td class="r"><?= tl($sonuc['zam']) ?></td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<script type="application/json" id="pz-veri"><?= json_encode(['rates' => $rates, 'tatil' => $tatiller, 'bayram' => $bayramYillari, 'hataAlan' => P::HATA_ALAN, 'bitis' => P::BITIS_TURLERI, 'odemeSuresi' => P::odemeSuresi()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('pismanlik') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/pismanlik.js')) ?>" defer></script>
<?php $this->end(); ?>
