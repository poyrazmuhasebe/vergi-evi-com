<?php
/** @var App\Core\View $this */
use App\Tools\Ucretbeyan\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$yil = \App\Core\BaslikYili::aracYili($tool['slug']);
$v = $sonuc;
// Erişilebilirlik: sunucu hatasında hatalı alan (mesaja göre) işaretlenir ve hata mesajına bağlanır (JS'teki alanBul ile aynı kural).
$hataAlan = null;
if ($hata && preg_match('/^(\d+)\. işveren: (matrah|vergi)/u', $hata, $hm)) {
    $hataAlan = $hm[2] . ':' . ((int) $hm[1] - 1);
} elseif ($hata && str_starts_with($hata, 'Birinci işveren')) {
    $hataAlan = 'birinci';
} elseif ($hata && str_starts_with($hata, 'En az bir')) {
    $hataAlan = 'matrah:0';
}
$inv = static fn (string $n): string => $n === $hataAlan ? ' aria-invalid="true" aria-describedby="ucretbeyan-hata"' : '';
$farkEtiket = static fn (float $f): string => $f >= 0 ? 'Ödenecek gelir vergisi (tahmini)' : 'İade edilecek gelir vergisi (tahmini)';
?>
<div class="tool-layout ub" data-ucretbeyan data-azami="<?= Calculator::AZAMI ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="ucretbeyan-hata"' : '' ?>>
    <?= donem_field('Gelir yılı') ?>
    <?php if ($hata): ?><div class="alert alert-error" id="ucretbeyan-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="ucretbeyan-hata-js" data-err hidden role="alert"></div>

    <div class="table-wrap">
      <table class="tbl tbl-giris ub-giris">
        <thead><tr><th scope="col">İşveren</th><th scope="col">Yıllık GV matrahı (TL)</th><th scope="col">Hesaplanan GV, istisna öncesi (TL)</th><th scope="col"><span class="sr-only">Sil</span></th></tr></thead>
        <tbody data-rows>
        <?php foreach ($satirlar as $i => $s): ?>
          <tr data-row>
            <td data-label="İşveren"><span data-no><?= $i + 1 ?></span>. işveren</td>
            <td data-label="Yıllık GV matrahı"><input type="text" name="matrah[]" inputmode="decimal" autocomplete="off" value="<?= e($s['matrah']) ?>" placeholder="850.000,00" aria-label="<?= $i + 1 ?>. işveren yıllık gelir vergisi matrahı"<?= $inv('matrah:' . $i) ?>></td>
            <td data-label="Hesaplanan GV (istisna öncesi)"><input type="text" name="vergi[]" inputmode="decimal" autocomplete="off" value="<?= e($s['vergi']) ?>" placeholder="150.000,00" aria-label="<?= $i + 1 ?>. işveren istisna öncesi hesaplanan gelir vergisi"<?= $inv('vergi:' . $i) ?>></td>
            <td><button class="btn btn-ghost btn-sm" type="button" data-del hidden aria-label="<?= $i + 1 ?>. işvereni sil"><?= icon('trash') ?></button></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <button class="btn btn-ghost btn-sm mt-2" type="button" data-add hidden><?= icon('plus') ?> İşveren ekle</button>
    <small class="muted g4-ipucu">Matrah: brüt ücretten SGK ve işsizlik sigortası işçi payı (ve varsa engellilik indirimi) düşüldükten sonraki yıllık tutar. Vergi: bordrodaki yıllık hesaplanan gelir vergisi, asgari ücret istisnası düşülmeden (beyannamede bu tutar mahsup edilir). Bilinmiyorsa boş bırakılabilir; mahsup 0 alınır.</small>

    <label class="fld mt-4"><span>Birinci işveren</span>
      <select name="birinci" data-birinci<?= $inv('birinci') ?>>
        <option value="">En yüksek matrahlı işveren (önerilen)</option>
        <?php foreach ($satirlar as $i => $s): ?><option value="<?= $i + 1 ?>" <?= $birinci === (string) ($i + 1) ? 'selected' : '' ?>><?= $i + 1 ?>. işveren</option><?php endforeach; ?>
      </select>
      <small>Hangi işverenin birinci sayılacağını ücretli serbestçe seçer. En yüksek ücretli işveren seçildiğinde diğerlerinin toplamı en düşük olur.</small></label>
    <button class="btn btn-primary btn-block mt-4" type="submit">Beyan gerekip gerekmediğini kontrol et</button>
  </form>

  <section class="tool-result" aria-live="polite">
    <div class="result-main"><span>Yıllık beyanname gerekiyor mu?</span><b data-o="karar" class="<?= $v ? ($v['beyan'] ? 'ub-evet' : 'ub-hayir') : '' ?>"><?= $v ? ($v['beyan'] ? 'Evet, beyan gerekir' : 'Hayır, beyan gerekmez') : '—' ?></b></div>
    <ul class="ub-gerekce" data-o="gerekce"><?php foreach ($v['gerekce'] ?? [] as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul>
    <div class="alert alert-info" data-o="oneri"<?= $v && $v['enYuksekleBeyan'] === false ? '' : ' hidden' ?>>En yüksek matrahlı işvereni (<?= $v ? (int) $v['enYuksek'] : '' ?>. işveren) birinci seçerseniz sınırlar aşılmıyor ve beyan gerekmiyor.</div>
    <div class="table-wrap">
      <table class="tbl" id="ub-sonuc">
        <caption class="sr-only">Beyan kontrolü ve tahmini vergi</caption>
        <tbody>
          <tr><td>Toplam ücret matrahı</td><td class="r" data-o="toplam"><?= $v ? tl($v['toplam']) . ' TL' : '—' ?></td></tr>
          <tr><td>Birinci işveren dışındaki toplam</td><td class="r" data-o="diger"><?= $v ? ($v['tek'] ? 'Tek işveren' : tl($v['diger']) . ' TL') : '—' ?></td></tr>
          <tr><td>Toplam matrah üzerinden tarife vergisi</td><td class="r" data-o="vergi"><?= $v ? tl($v['vergi']) . ' TL' : '—' ?></td></tr>
          <tr><td>Mahsup edilecek vergi (yıl içinde hesaplanan)</td><td class="r" data-o="mahsup"><?= $v ? tl($v['mahsup']) . ' TL' : '—' ?></td></tr>
          <tr class="total"><td data-o="farkEtiket"><?= e($v ? $farkEtiket($v['fark']) : 'Ödenecek / iade edilecek vergi (tahmini)') ?></td><td class="r" data-o="fark"><?= $v ? tl(abs($v['fark'])) . ' TL' : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <p class="result-note" data-o="not"><?= $v && !$v['beyan'] ? 'Beyan gerekmediği için yıl içinde kesilen vergiler nihai vergidir; tablodaki fark yalnız bilgi amaçlıdır.' : 'Tahmindir: beyannamede eğitim, sağlık, bağış ve hayat sigortası gibi indirimler matrahı azaltabilir; damga vergisi dahil değildir.' ?></p>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#ub-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?php if ($sinir): ?><?= e((string) $yil) ?> ücret tarifesi (GVK md. 103): 2. gelir dilimi <?= tl($sinir['s2'], 0) ?> TL, 4. gelir dilimi <?= tl($sinir['s4'], 0) ?> TL.<?php endif; ?> Dayanak: GVK md. 86/1-b.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('ucretbeyan') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/ucretbeyan.js')) ?>" defer></script>
<?php $this->end(); ?>
