<?php
/** @var App\Core\View $this */
use App\Tools\Emeklizam\Calculator;
use App\Tools\Memurzam\Calculator as Memur;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$pct = static fn (float $n): string => '%' . number_format($n, 2, ',', '.');
$secili = in_array($in['donem'], $donemler, true) ? $in['donem'] : ($donemler[0] ?? '');
$onceki = $secili !== '' ? Memur::oncekiDonem($secili) : '';
$memur = $in['statu'] === 'memur';
// Erişilebilirlik: hata mesajı → hatalı alan(lar); aynı tablo betikte de kullanılır (JS ve sunucu aynı alanları işaretler).
$hataMap = [
    'Emeklilik statüsünü' => ['statu'],
    'Zam dönemi' => ['donem_zam'],
    'Mevcut aylığı' => ['aylik'],
    'Mevcut maaşı' => ['aylik'],
    'Aylığı yalnızca' => ['aylik'],
    '6 aylık TÜFE' => ['tufe'],
    '6 aylık enflasyon' => ['tufe'],
    'TÜFE oranını' => ['tufe'],
];
$hataAlan = [];
foreach ($hata ? $hataMap : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="emeklizam-hata"' : '';
?>
<div class="tool-layout arac-emeklizam" data-emeklizam data-en-dusuk="<?= e((string) $enDusuk) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="emeklizam-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="emeklizam-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="emeklizam-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="emeklizam-statu-lbl">Emeklilik statüsü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="emeklizam-statu-lbl"<?= $inv('statu') ?>>
        <?php foreach (Calculator::STATULER as $k => $ad): ?><label><input type="radio" name="statu" value="<?= e($k) ?>" <?= $in['statu'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld"><span>Zam dönemi</span>
      <select name="donem_zam"<?= $inv('donem_zam') ?>>
        <?php foreach ($donemler as $d): ?><option value="<?= e($d) ?>" <?= $d === $secili ? 'selected' : '' ?>><?= e(Memur::donemAdi($d)) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="fld"><span>Mevcut aylık</span>
      <span class="input-suffix"><input type="text" name="aylik" inputmode="decimal" autocomplete="off" value="<?= e($in['aylik']) ?>" placeholder="Örn. 20.000,00"<?= $inv('aylik') ?>><b>TL</b></span>
      <small>SSK ve Bağ-Kur'da en düşük aylık tamamlaması (ilave tutar) hariç, bağlanmış aylığınızı girin.</small>
    </label>
    <label class="fld"><span>6 aylık TÜFE (<span data-yari><?= e($onceki !== '' ? Memur::donemAdi($onceki) . ' – ' . ($onceki[5] === '0' ? 'Haziran ' : 'Aralık ') . substr($onceki, 0, 4) : '') ?></span>)</span>
      <span class="input-suffix"><input type="text" name="tufe" inputmode="decimal" autocomplete="off" value="<?= e($in['tufe']) ?>" placeholder="Örn. 12,50"<?= $inv('tufe') ?>><b>%</b></span>
      <small>TÜİK'in açıkladığı 6 aylık TÜFE değişimi. Henüz açıklanmadıysa alan boş gelir; değeri siz girersiniz.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Zam tutarını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Zamlı aylık</span><b data-o="odenecek"><?= $v ? e(tl($v['odenecek'])) . ' TL' : '—' ?></b></div>
    <table class="tbl" id="emeklizam-sonuc">
      <caption class="sr-only">Emekli zammı hesaplama sonucu</caption>
      <tbody>
        <tr data-memur-satir <?= $memur ? '' : 'hidden' ?>><td>Enflasyon farkı</td><td class="r" data-o="fark"><?= $v ? e($pct($v['fark'])) : '—' ?></td></tr>
        <tr data-memur-satir <?= $memur ? '' : 'hidden' ?>><td>Toplu sözleşme artışı</td><td class="r" data-o="tsz"><?= $v ? e($pct($v['tsz'])) : '—' ?></td></tr>
        <tr><td>Artış oranı</td><td class="r" data-o="oran"><?= $v ? e($pct($v['oran'])) : '—' ?></td></tr>
        <tr><td>Artış tutarı</td><td class="r" data-o="artisTutari"><?= $v ? e(tl($v['artisTutari'])) . ' TL' : '—' ?></td></tr>
        <tr><td>Artış sonrası bağlanmış aylık</td><td class="r" data-o="yeniAylik"><?= $v ? e(tl($v['yeniAylik'])) . ' TL' : '—' ?></td></tr>
        <tr data-ilave-satir <?= $v && $v['enDusukUygulanir'] ? '' : 'hidden' ?>><td>En düşük aylık tamamlaması</td><td class="r" data-o="ilave"><?= $v ? e(tl($v['ilave'])) . ' TL' : '—' ?></td></tr>
        <tr class="total"><td>Ödenecek aylık</td><td class="r" data-o="odenecek2"><?= $v ? e(tl($v['odenecek'])) . ' TL' : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-info mt-4" data-o-endusuk <?= $v && $v['enDusukUygulanir'] ? '' : 'hidden' ?>>
      Artış sonrası aylık, en düşük aylık tutarının (<?= e(tl($enDusuk)) ?>&nbsp;TL, <?= e($enDusukDonem) ?> itibarıyla) altında kaldığı için ödeme bu tutara tamamlanır. En düşük aylık her dönem kanunla yeniden belirlenir; yeni dönem için tutar değişebilir.
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#emeklizam-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">SSK ve Bağ-Kur aylıkları 6 aylık TÜFE kadar artırılır (5510 md. 55). Memur emeklisi aylığı memur katsayı artışını izler: toplu sözleşme artışı ve enflasyon farkı (yaklaşık). En düşük aylık parametresi: <?= e(tl($enDusuk)) ?>&nbsp;TL (<?= e($enDusukDonem) ?>).</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="emeklizam-veri"><?= json_encode(['tsz' => $tsz, 'tufe' => $tufeParam], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="emeklizam-js"><?= json_encode(['HM' => $hataMap], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('emeklizam') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/emeklizam.js')) ?>" defer></script>
<?php $this->end(); ?>
