<?php
/** @var App\Core\View $this */
use App\Tools\Besdevlet\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$AY = Calculator::AYLAR;
$T = static fn (float $n): string => tl($n) . ' TL';
$pct = static fn (float $n): string => '%' . str_replace('.', ',', (string) (float) round($n, 2));
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="besdevlet-hata"' : '';
$paramNot = static function (array $p) use ($pct, $T): string {
    $oranlar = array_values(array_unique(array_map(static fn ($o) => (string) $o, $p['oran'])));
    $asg = array_values(array_unique(array_map(static fn ($a) => (string) $a, $p['asgari'])));
    return $p['yil'] . ' parametreleri: devlet katkısı oranı ' . implode(' / ', array_map(static fn ($o) => $pct((float) $o), $oranlar))
        . ', aylık brüt asgari ücret ' . implode(' / ', array_map(static fn ($a) => $T((float) $a), $asg))
        . ', yıllık devlet katkısı üst sınırı ' . $T($p['sinir']) . '.';
};
$sinirMesaj = static fn (?array $s): string => $s ? Calculator::sinirMesaj($s) : '';
?>
<div class="tool-layout arac-besdevlet" data-besdevlet>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="besdevlet-hata" role="alert" data-err-ssr><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="besdevlet-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Yıl</span>
      <select name="yil"<?= count($yillar) < 2 ? ' aria-describedby="besdevlet-yil-help"' : '' ?>>
        <?php foreach ($yillar as $y): ?><option value="<?= $y ?>"<?= $y === $in['yil'] ? ' selected' : '' ?>><?= $y ?></option><?php endforeach; ?>
      </select>
      <?php if (count($yillar) < 2): ?><small id="besdevlet-yil-help">Oran ve asgari ücret değerleri tanımlı olan yıllar listelenir.</small><?php endif; ?>
    </label>
    <label class="fld"><span>Aylık katkı payı</span>
      <span class="input-suffix"><input type="text" name="katki" inputmode="decimal" autocomplete="off" value="<?= e($in['katki']) ?>" placeholder="Örn. 5.000,00" required<?= $inv('katki') ?>><b>TL</b></span>
      <small>Sözleşmenize sizin ödediğiniz aylık tutar. İşverenin ödediği katkı payını eklemeyin.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>İlk ödeme ayı</span>
        <select name="ay"<?= $inv('ay') ?>>
          <?php foreach ($AY as $i => $ad): ?><option value="<?= $i + 1 ?>"<?= (string) ($i + 1) === $in['ay'] ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select>
        <small>Yıl içinde katkı payı ödemeye başladığınız ay.</small>
      </label>
      <label class="fld"><span>Ödeme yapılan ay sayısı</span>
        <input type="number" name="sure" min="1" max="12" step="1" inputmode="numeric" value="<?= e($in['sure']) ?>" placeholder="Boş: yıl sonuna kadar"<?= $inv('sure') ?>>
        <small>Boş bırakılırsa ilk ödeme ayından Aralık'a kadar her ay ödendiği varsayılır.</small>
      </label>
    </div>
    <label class="fld"><span>Önceki yıldan devreden katkı payı (isteğe bağlı)</span>
      <span class="input-suffix"><input type="text" name="devir" inputmode="decimal" autocomplete="off" value="<?= e($in['devir']) ?>" placeholder="Yoksa boş bırakın"<?= $inv('devir') ?>><b>TL</b></span>
      <small>Geçmiş yıllarda sınırı aştığı için devlet katkısı almamış, sözleşmenizde devreden katkı payı. 1 Ocak'ta ödenmiş sayılır ve yıllık sınırı önce o kullanır.</small>
    </label>
    <button class="btn btn-primary btn-block mt-4" type="submit">Devlet katkısını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Yıllık devlet katkısı</span><b data-o="devlet"><?= $s ? $T($s['devlet']) : '—' ?></b></div>
    <div class="alert alert-info" data-o-sinir <?= $s ? '' : 'hidden' ?>><?= e($sinirMesaj($s)) ?></div>
    <div class="table-wrap">
      <table class="tbl" id="besdevlet-sonuc">
        <caption class="sr-only">BES devlet katkısı hesap sonucu</caption>
        <tbody>
          <tr><td>Ödenen toplam katkı payı</td><td class="r" data-o="toplamKatki"><?= $s ? $T($s['toplamKatki']) : '—' ?></td></tr>
          <tr><td>Önceki yıldan devreden katkı payı (1 Ocak)</td><td class="r" data-o="devir"><?= $s ? $T($s['devir']) : '—' ?></td></tr>
          <tr><td>Ödeme dönemi</td><td class="r" data-o="donem"><?= $s ? e($AY[$s['ay'] - 1] . '–' . $AY[$s['ay'] + $s['sure'] - 2] . ' ' . $s['yil'] . ' (' . $s['sure'] . ' ay)') : '—' ?></td></tr>
          <tr><td>Sınır uygulanmadan hesaplanan devlet katkısı</td><td class="r" data-o="hesaplanan"><?= $s ? $T($s['hesaplanan']) : '—' ?></td></tr>
          <tr><td>Yıllık devlet katkısı üst sınırı</td><td class="r" data-o="sinir"><?= $T($p['sinir']) ?></td></tr>
          <tr><td>Sınır nedeniyle bu yıl yatmayan</td><td class="r" data-o="kesilen"><?= $s ? Calculator::kesilenMetin($s['kesilen']) : '—' ?></td></tr>
          <tr class="total"><td>Yatırılacak devlet katkısı</td><td class="r" data-o="devlet2"><?= $s ? $T($s['devlet']) : '—' ?></td></tr>
          <tr><td>Sınıra ulaşan yıllık katkı payı</td><td class="r" data-o="sinirKatki"><?= $p['sinirKatki'] !== null ? $T($p['sinirKatki']) : '—' ?></td></tr>
          <tr><td>Bu süreyle sınıra ulaşan aylık katkı payı</td><td class="r" data-o="sinirAylik"><?= $s && $s['sinirAylik'] !== null ? $T($s['sinirAylik']) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <h3 class="ara-h">Aylık döküm</h3>
    <div class="table-wrap">
      <table class="tbl" id="besdevlet-aylar">
        <caption class="sr-only">Ay ay katkı payı ve devlet katkısı</caption>
        <thead><tr><th scope="col">Ay</th><th scope="col" class="r">Katkı payı</th><th scope="col" class="r">Oran</th><th scope="col" class="r">Devlet katkısı</th><th scope="col" class="r">Kümülatif</th></tr></thead>
        <tbody data-o-aylar>
          <?php if ($s && $s['devir'] > 0): ?>
          <tr><td>Devreden (1 Ocak)</td><td class="r"><?= $T($s['devir']) ?></td><td class="r"><?= e($pct($p['oran'][0])) ?></td><td class="r"><?= $T($s['devirYatan']) ?></td><td class="r"><?= $T($s['devirYatan']) ?></td></tr>
          <?php endif; ?>
          <?php if ($s): foreach ($s['rows'] as $r): ?>
          <tr><td><?= e($AY[$r['ay'] - 1]) ?></td><td class="r"><?= $T($r['katki']) ?></td><td class="r"><?= e($pct($r['oran'])) ?></td><td class="r"><?= $T($r['yatan']) ?></td><td class="r"><?= $T($r['kumulatif']) ?></td></tr>
          <?php endforeach; else: ?>
          <tr><td colspan="5">Katkı payını girdiğinizde ay ay döküm burada görünür.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#besdevlet-aylar">Dökümü kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o-param><?= e($paramNot($p)) ?></p>

    <h3 class="ara-h">Devlet katkısında hak ediş (bilgi)</h3>
    <div class="table-wrap">
      <table class="tbl bes-hakedis">
        <caption class="sr-only">Sistemden ayrılma süresine göre hak edilen devlet katkısı oranı</caption>
        <thead><tr><th scope="col">Sistemden ayrılma anındaki durum</th><th scope="col" class="r">Hak edilen pay</th></tr></thead>
        <tbody>
          <tr><td>3 yıldan az</td><td>%0</td></tr>
          <tr><td>3 yıl – 6 yıldan az</td><td>%15</td></tr>
          <tr><td>6 yıl – 10 yıldan az</td><td>%35</td></tr>
          <tr><td>10 yıl ve üzeri, 56 yaş doldurulmadan</td><td>%60</td></tr>
          <tr><td>Emekliliğe hak kazanma (10 yıl ve 56 yaş), vefat veya maluliyet</td><td>%100</td></tr>
        </tbody>
      </table>
    </div>
    <p class="result-note">Hak ediş oranları bilgi amaçlıdır, hesaba katılmaz; devlet katkısının getirisi aynı oranda hak edilir. İşveren katkısı (işverenin ödediği katkı payı) devlet katkısına esas alınmaz ve bu araçta hesaplanmaz.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="besdevlet-js"><?= json_encode(['P' => $paramlar, 'HM' => Calculator::HATA_ALAN, 'AYLAR' => $AY, 'AZAMI' => Calculator::AZAMI, 'H' => [
    'bos' => Calculator::H_BOS, 'bicim' => Calculator::H_BICIM, 'azami' => Calculator::H_AZAMI, 'ay' => Calculator::H_AY, 'sure' => Calculator::H_SURE, 'devir' => Calculator::H_DEVIR,
]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('besdevlet') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/besdevlet.js')) ?>" defer></script>
<?php $this->end(); ?>
