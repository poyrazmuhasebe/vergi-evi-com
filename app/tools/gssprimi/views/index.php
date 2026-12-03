<?php
/** @var App\Core\View $this */
use App\Core\Formul\Arac;
use App\Core\Num;
use App\Tools\Gssprimi\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="gssprimi-hata"' : '';
$T = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$aylar = array_keys($tablo);
$ilkAy = $aylar[0] ?? null;
$sonAy = $aylar !== [] ? $aylar[count($aylar) - 1] : null;
$ayAd = static fn (string $a): string => Calculator::AYLAR[(int) substr($a, 5, 2) - 1] . ' ' . substr($a, 0, 4);
$yillar = $ilkAy ? range((int) substr($ilkAy, 0, 4), (int) substr($sonAy, 0, 4)) : [];
$bicim = static function (mixed $v, string $k) use ($ayAd): string {
    return match ($k) {
        'ay' => $ayAd((string) $v),
        'asgari' => tl((float) $v) . ' TL',
        'oran' => '%' . Num::format((float) $v, 2),
        'prim' => tl((float) $v) . ' TL',
        'devlet' => $v == 1 ? 'Devlet öder (60/1-c-1)' : 'Kişi öder',
        default => (string) $v,
    };
};
$gt = $in['gelir_testi'] === '1';
?>
<div class="tool-layout" data-gssprimi>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="gssprimi-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="gssprimi-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <label class="fld"><span>Başlangıç ayı</span>
        <select name="bas_ay"<?= $inv('bas_ay') ?>>
          <?php foreach (Calculator::AYLAR as $i => $ad): ?><option value="<?= $i + 1 ?>"<?= $in['bas_ay'] === (string) ($i + 1) ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select></label>
      <label class="fld"><span>Yıl</span>
        <select name="bas_yil"<?= $inv('bas_yil') ?>>
          <?php foreach ($yillar as $y): ?><option value="<?= $y ?>"<?= $in['bas_yil'] === (string) $y ? ' selected' : '' ?>><?= $y ?></option><?php endforeach; ?>
        </select></label>
      <label class="fld"><span>Ay sayısı</span>
        <span class="input-suffix"><input type="text" name="ay_sayisi" inputmode="numeric" autocomplete="off" value="<?= e($in['ay_sayisi']) ?>" placeholder="1"<?= $inv('ay_sayisi') ?>><b>ay</b></span></label>
    </div>
    <small class="muted">Hesaplanabilen dönem: <?= $ilkAy ? e($ayAd($ilkAy) . ' – ' . $ayAd($sonAy)) : '—' ?>. Yayımlanmamış yılların asgari ücreti hesaba katılmaz.</small>
    <label class="check"><input type="checkbox" name="gelir_testi" value="1"<?= $gt ? ' checked' : '' ?>> Gelir testi ön değerlendirmesi yap</label>
    <div class="fld-row" data-gelir>
      <label class="fld"><span>Hanedeki kişi sayısı</span>
        <span class="input-suffix"><input type="text" name="hane_kisi" inputmode="numeric" autocomplete="off" value="<?= e($in['hane_kisi']) ?>" placeholder="Örn. 3"<?= $inv('hane_kisi') ?>><b>kişi</b></span></label>
      <label class="fld"><span>Hanenin aylık toplam geliri</span>
        <span class="input-suffix"><input type="text" name="hane_gelir" inputmode="decimal" autocomplete="off" value="<?= e($in['hane_gelir']) ?>" placeholder="Örn. 30.000,00"<?= $inv('hane_gelir') ?>><b>TL</b></span></label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="anaEtiket"><?= $s && $s['aySayisi'] > 1 ? 'Dönem toplamı' : 'Aylık GSS primi' ?></span><b data-o="ana"><?= $s ? e($T($s['aySayisi'] > 1 ? $s['toplam'] : $s['ilkPrim'])) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="gssprimi-sonuc">
        <caption class="sr-only">GSS primi sonucu</caption>
        <tbody>
          <tr><td>Dönem</td><td class="r" data-o="donem"><?= $s ? e($ayAd($s['rows'][0]['ay']) . ($s['aySayisi'] > 1 ? ' – ' . $ayAd($s['rows'][count($s['rows']) - 1]['ay']) : '')) : '—' ?></td></tr>
          <tr><td>İlk ayın primi</td><td class="r" data-o="ilkPrim"><?= e($T($s['ilkPrim'] ?? null)) ?></td></tr>
          <tr><td>Son ayın primi</td><td class="r" data-o="sonPrim"><?= e($T($s['sonPrim'] ?? null)) ?></td></tr>
          <tr data-gt<?= $s && $s['gelirTesti'] ? '' : ' hidden' ?>><td>Kişi başı aylık gelir</td><td class="r" data-o="kisiBasi"><?= $s && $s['gelirTesti'] ? e($T($s['kisiBasi'])) : '—' ?></td></tr>
          <tr data-gt<?= $s && $s['gelirTesti'] ? '' : ' hidden' ?>><td>Gelir testi eşiği (asgari ücret ÷ 3)</td><td class="r" data-o="ilkEsik"><?= $s && $s['gelirTesti'] ? e($T($s['ilkEsik'])) : '—' ?></td></tr>
          <tr class="total"><td>Dönem toplamı (<span data-o="aySayisi"><?= $s ? (int) $s['aySayisi'] : 1 ?></span> ay)</td><td class="r" data-o="toplam"><?= e($T($s['toplam'] ?? null)) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#gssprimi-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="alert alert-info" data-devlet<?= $s && $s['devletAy'] > 0 ? '' : ' hidden' ?>>Kişi başı gelir asgari ücretin üçte birinin altında: bu ön değerlendirmeye göre prim devletçe ödenir (5510 md. 60/1-c-1). Bunun için SGK'ya gelir testi başvurusu gerekir; SGK taşınır, taşınmaz ve harcamaları da değerlendirir.</div>
    <p class="result-note">Prime esas kazanç o ayın brüt asgari ücretidir (5510 md. 80). Oran 01.12.2025'ten itibaren %6, öncesinde %3'tür (10602 s. CK). Yalnız başka hiçbir kapsamda sağlık güvencesi olmayanlar (60/1-g) içindir; gecikme cezası ve zammı dahil değildir. Bilgilendirme amaçlıdır.</p>
  </section>
</div>

<section class="plan-wrap" data-dokum-wrap<?= $s && $s['aySayisi'] > 1 ? '' : ' hidden' ?>>
  <h2>Aylık döküm</h2>
  <div class="table-wrap" tabindex="0" aria-label="Aylık GSS primi dökümü, yatay kaydırılabilir" data-dokum>
    <?= $s ? Arac::planTablosu(Calculator::plan($s['rows']), ['ay' => 'Ay', 'asgari' => 'Brüt asgari ücret', 'oran' => 'Oran', 'prim' => 'Prim', 'devlet' => 'Ödeyen'], $bicim) : '' ?>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="gssprimi-js"><?= json_encode(['TABLO' => (object) $tablo, 'AYLAR' => Calculator::AYLAR], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= Arac::istemciBlogu('gssprimi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/gssprimi.js')) ?>" defer></script>
<?php $this->end(); ?>
