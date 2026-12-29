<?php
/** @var App\Core\View $this */
use App\Tools\Harc\Calculator as C;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
// Yılı sayfanınkinden farklı ayrı ilan edilen bedel (ör. 2027 harçları girildi, defter bedeli henüz ilan edilmedi)
$yilNotu = static function (string ...$k) use ($ayri): string {
    $n = [];
    foreach ($k as $a) {
        if (isset($ayri[$a])) {
            $n[] = mb_strtolower(mb_substr(C::AYRI_ILAN[$a], 0, 1)) . mb_substr(C::AYRI_ILAN[$a], 1) . ' ' . $ayri[$a] . ' tutarı';
        }
    }
    return $n ? ' <small class="muted">(' . e(implode(', ', $n)) . ')</small>' : '';
};
$inv = $hata ? ' aria-invalid="true" aria-describedby="harc-hesap-hata"' : '';
?>
<div class="tool-layout hrc" data-harc>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="harc-hesap-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="harc-hesap-hata-js" data-err hidden role="alert"></div>
    <fieldset><legend>Belge</legend>
      <div class="seg" role="radiogroup">
        <?php foreach (C::BELGELER as $k => $ad): ?><label><input type="radio" name="belge" value="<?= e($k) ?>" <?= $in['belge'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <div data-grup="pasaport">
      <label class="fld"><span>Pasaport süresi</span>
        <select name="sure"><?php foreach (C::SURELER as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['sure'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?></select></label>
      <label class="check"><input type="checkbox" name="muaf" value="1" <?= $in['muaf'] === '1' ? 'checked' : '' ?>> <span>Harçtan muafım (ör. öğrenim gören ve 25 yaşını doldurmamış)</span></label>
    </div>
    <div data-grup="surucu">
      <label class="fld"><span>Sürücü belgesi işlemi</span>
        <select name="islem"><?php foreach (C::SURUCU_ISLEM as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['islem'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?></select></label>
      <label class="fld" data-sinif><span>Sınıf</span>
        <select name="sinif"><?php foreach (C::SINIFLAR as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['sinif'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?></select>
        <small>Birden fazla sınıf ekleniyorsa her sınıf için ayrı harç ödenir.</small></label>
    </div>
    <div data-grup="kimlik">
      <label class="fld"><span>Kimlik kartı başvuru nedeni</span>
        <select name="neden"><?php foreach (C::KIMLIK_NEDEN as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['neden'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?></select></label>
    </div>
    <div data-grup="imei">
      <p class="muted">Yurt dışından getirilen her cihaz için ayrı harç ödenir; cihaz sayısını aşağıya yazın. Harç ödenmeden kaydı yapılmayan cihaz BTK tarafından hatlarla kullanıma kapatılır.</p>
    </div>
    <div data-grup="yurtdisi">
      <label class="check"><input type="checkbox" name="cmuaf" value="1" <?= $in['cmuaf'] === '1' ? 'checked' : '' ?>> <span>Harçtan muafım (ör. yurt dışında oturma izni var, 7 yaşından küçük)</span></label>
      <small class="muted">Aile hesabında yalnız harç ödeyecek kişileri sayın; 7 yaşını doldurmamış çocuklar ve oturma izni olanlar muaftır (5597 s.K. md. 1).</small>
    </div>
    <label class="fld"><span>Kişi / belge sayısı</span>
      <input type="text" name="adet" inputmode="numeric" autocomplete="off" value="<?= e($in['adet']) ?>" placeholder="1"<?= $inv ?>></label>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Ödenecek toplam</span><b data-o="toplam"><?= $tlx($s['toplam'] ?? null) ?></b></div>
    <p class="muted" data-o="aciklama"><?= e($s['aciklama'] ?? '') ?></p>
    <table class="tbl" id="harc-sonuc">
      <caption class="sr-only">Harç ve bedeller</caption>
      <tbody>
        <tr><td>Harç (492 s. Harçlar Kanunu)</td><td class="r" data-o="harc"><?= $tlx($s['harc'] ?? null) ?></td></tr>
        <tr><td>Değerli kâğıt bedeli (defter / kart; harç değildir)</td><td class="r" data-o="degerli"><?= $tlx($s['degerli'] ?? null) ?></td></tr>
        <tr><td>Vakıf hizmet bedeli</td><td class="r" data-o="vakif"><?= $tlx($s['vakif'] ?? null) ?></td></tr>
        <tr class="total"><td>Toplam</td><td class="r" data-o="toplam2"><?= $tlx($s['toplam'] ?? null) ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#harc-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o="dayanak"><?= e(in_array($in['belge'], ['imei', 'yurtdisi'], true) ? ($in['belge'] === 'imei' ? 'Dayanak: 492 s. Harçlar Kanunu (8) s. tarife VIII/1.' : 'Dayanak: 5597 s. Kanun md. 1 (harç tarifesi değil, ayrı kanun).') : '') ?></p>
    <p class="result-note"><?= $hrcYil ?> tutarları (01.01.<?= $hrcYil ?> tarihinden itibaren). Ödeme vergi dairesi veznesi, anlaşmalı bankalar, PTT veya Dijital Vergi Dairesi üzerinden yapılır; dekont başvuruda ibraz edilir.</p>
    <?php if ($ayri): ?><p class="result-note" data-ayri-yil><?= e(implode('; ', array_map(static fn (string $k, int $y): string => C::AYRI_ILAN[$k] . ' ' . $y . ' tutarıdır', array_keys($ayri), $ayri))) ?>.</p><?php endif; ?>
  </section>
</div>

<section class="plan-wrap">
  <h2><?= $hrcYil ?> harç ve bedel tablosu</h2>
  <div class="table-wrap" tabindex="0" aria-label="<?= $hrcYil ?> harç ve bedel tablosu">
    <table class="tbl">
      <thead><tr><th scope="col">Belge</th><th scope="col" class="r">Harç</th><th scope="col" class="r">Değerli kâğıt</th><th scope="col" class="r">Vakıf hizmet</th><th scope="col" class="r">Toplam</th></tr></thead>
      <tbody>
      <?php foreach (C::SURELER as $k => $ad): ?>
        <tr><td>Pasaport, <?= e($ad) . $yilNotu('defter') ?></td><td class="r"><?= tl($p['pasaport'][$k]) ?></td><td class="r"><?= tl($p['defter']) ?></td><td class="r">—</td><td class="r"><?= tl($p['pasaport'][$k] + $p['defter']) ?></td></tr>
      <?php endforeach; ?>
      <?php foreach (C::SINIFLAR as $k => $ad): ?>
        <tr><td>Sürücü belgesi, <?= e($ad) . $yilNotu('kart', 'vakif') ?></td><td class="r"><?= tl($p['surucu'][$k]) ?></td><td class="r"><?= tl($p['kart']) ?></td><td class="r"><?= tl($p['vakif']) ?></td><td class="r"><?= tl($p['surucu'][$k] + $p['kart'] + $p['vakif']) ?></td></tr>
      <?php endforeach; ?>
        <tr><td>Sürücü belgesi yenileme (yeni tip)<?= $yilNotu('kart', 'vakif') ?></td><td class="r">—</td><td class="r"><?= tl($p['kart']) ?></td><td class="r"><?= tl($p['vakif']) ?></td><td class="r"><?= tl($p['kart'] + $p['vakif']) ?></td></tr>
      <?php foreach (C::KIMLIK_NEDEN as $k => $ad): ?>
        <tr><td>Kimlik kartı: <?= e($ad) . $yilNotu('kimlik') ?></td><td class="r">—</td><td class="r"><?= tl($p['kimlik'][$k]) ?></td><td class="r">—</td><td class="r"><?= tl($p['kimlik'][$k]) ?></td></tr>
      <?php endforeach; ?>
        <tr><td>Cep telefonu IMEI kayıt harcı (cihaz başına)</td><td class="r"><?= tl($p['imei']) ?></td><td class="r">—</td><td class="r">—</td><td class="r"><?= tl($p['imei']) ?></td></tr>
        <tr><td>Yurt dışı çıkış harcı (kişi başına)<?= $yilNotu('yurtdisi') ?></td><td class="r"><?= tl($p['yurtdisi']) ?></td><td class="r">—</td><td class="r">—</td><td class="r"><?= tl($p['yurtdisi']) ?></td></tr>
      </tbody>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(array_values(C::ANAHTAR)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="harc-js"><?= json_encode(['P' => $p, 'SURELER' => C::SURELER, 'KIMLIK' => C::KIMLIK_NEDEN, 'SINIF' => C::SINIF_ACIKLAMA], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('harc') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/harc.js')) ?>" defer></script>
<?php $this->end(); ?>
