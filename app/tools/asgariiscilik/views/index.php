<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Asgariiscilik\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="asgariiscilik-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$T = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$isler = Calculator::isTurleri();
$ozel = $in['tur'] === 'ozel';
$primOrani = Tax::float('sgk_isci_orani') + Tax::float('issizlik_isci_orani') + Tax::float('sgk_isveren_orani') + Tax::float('issizlik_isveren_orani');
$isSecenek = static function (string $secili, bool $bos) use ($isler): string {
    $h = $bos ? '<option value="">İş türü seçin</option>' : '';
    foreach ($isler as $i => [$ad, $o]) {
        $h .= '<option value="' . $i . '"' . ($secili === (string) $i ? ' selected' : '') . '>' . e($ad) . ' (%' . e(Num::format($o, 2)) . ')</option>';
    }
    return $h;
};
?>
<div class="tool-layout" data-asgariiscilik>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="asgariiscilik-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="asgariiscilik-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="ai-tur-lbl">İşin türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="ai-tur-lbl">
        <label><input type="radio" name="tur" value="ozel"<?= $chk('tur', 'ozel') ?>><span>Özel bina inşaatı</span></label>
        <label><input type="radio" name="tur" value="ihale"<?= $chk('tur', 'ihale') ?>><span>İhale (hakediş)</span></label>
      </div>
    </fieldset>
    <fieldset>
      <legend id="ai-durum-lbl">İşçilik bildirimi</legend>
      <div class="seg" role="radiogroup" aria-labelledby="ai-durum-lbl">
        <label><input type="radio" name="durum" value="normal"<?= $chk('durum', 'normal') ?>><span>Bildirim var (%25 eksiltme)</span></label>
        <label><input type="radio" name="durum" value="bildirimsiz"<?= $chk('durum', 'bildirimsiz') ?>><span>Tescilsiz / hiç bildirilmemiş</span></label>
      </div>
    </fieldset>

    <div data-only="ozel"<?= $ozel ? '' : ' hidden' ?>>
      <div class="fld-row">
        <label class="fld"><span>İnşaata başlama tarihi</span><input type="date" name="bas" value="<?= e($in['bas']) ?>"<?= $inv('bas') ?>></label>
        <label class="fld"><span>İş bitim tarihi</span><input type="date" name="bit" value="<?= e($in['bit']) ?>"<?= $inv('bit') ?>></label>
      </div>
      <div class="table-wrap">
        <table class="tbl tbl-giris">
          <caption class="sr-only">Ruhsat satırları</caption>
          <thead><tr><th scope="col">Ruhsat</th><th scope="col">Yapı alanı (m²)</th><th scope="col">Yapı sınıfı</th><th scope="col">İş türü</th><th scope="col">Oran (elle, %)</th><th scope="col">Birim maliyet (elle)</th></tr></thead>
          <tbody>
          <?php for ($i = 1; $i <= Calculator::SATIR; $i++): ?>
            <tr>
              <td data-label="Ruhsat"><?= $i ?></td>
              <td data-label="Yapı alanı (m²)"><input type="text" name="alan<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['alan' . $i]) ?>" placeholder="<?= $i === 1 ? 'Örn. 1.000' : 'Boş: yok' ?>" aria-label="<?= $i ?>. ruhsat yapı alanı (m²)"<?= $inv('alan' . $i) ?>></td>
              <td data-label="Yapı sınıfı"><select name="sinif<?= $i ?>" aria-label="<?= $i ?>. ruhsat yapı sınıfı"<?= $inv('sinif' . $i) ?>>
                <?php foreach (Calculator::SINIFLAR as $sn): ?><option value="<?= e($sn) ?>"<?= ($in['sinif' . $i] !== '' ? $in['sinif' . $i] : 'III-B') === $sn ? ' selected' : '' ?>><?= e($sn) ?></option><?php endforeach; ?>
              </select></td>
              <td data-label="İş türü"><select name="is<?= $i ?>" aria-label="<?= $i ?>. ruhsat iş türü"<?= $inv('is' . $i) ?>><?= $isSecenek($in['is' . $i] !== '' ? $in['is' . $i] : '0', false) ?></select></td>
              <td data-label="Oran (elle, %)"><input type="text" name="oran<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['oran' . $i]) ?>" placeholder="Listeden" aria-label="<?= $i ?>. ruhsat oranı (elle, %)"<?= $inv('oran' . $i) ?>></td>
              <td data-label="Birim maliyet (elle)"><input type="text" name="bm<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['bm' . $i]) ?>" placeholder="Tablodan" aria-label="<?= $i ?>. ruhsat birim maliyeti (elle, TL/m²)"<?= $inv('bm' . $i) ?>></td>
            </tr>
          <?php endfor; ?>
          </tbody>
        </table>
      </div>
      <small class="muted">Birden çok ruhsat aynı işyeri dosyasındaysa her biri ayrı satıra girilir. Birim maliyet boşsa ÇŞB tablosundan alınır (kayıtlı son yıl <?= Calculator::sonYil() ?>).</small>
    </div>

    <div data-only="ihale"<?= $ozel ? ' hidden' : '' ?>>
      <label class="fld"><span>Hakediş tutarı (KDV hariç)</span>
        <span class="input-suffix"><input type="text" name="hakedis" inputmode="decimal" autocomplete="off" value="<?= e($in['hakedis']) ?>" placeholder="Örn. 10.000.000,00"<?= $inv('hakedis') ?>><b>TL</b></span>
      </label>
      <div class="fld-row">
        <label class="fld"><span>İş türü</span><select name="iis"<?= $inv('iis') ?>><?= $isSecenek($in['iis'] !== '' ? $in['iis'] : '0', false) ?></select></label>
        <label class="fld"><span>Oran (elle)</span>
          <span class="input-suffix"><input type="text" name="ioran" inputmode="decimal" autocomplete="off" value="<?= e($in['ioran']) ?>" placeholder="Listeden"<?= $inv('ioran') ?>><b>%</b></span>
          <small>Sözleşmedeki iş kolunun oranı listede yoksa girin.</small>
        </label>
      </div>
    </div>

    <label class="fld"><span>SGK'ya bildirilen prime esas kazanç toplamı</span>
      <span class="input-suffix"><input type="text" name="bildirilen" inputmode="decimal" autocomplete="off" value="<?= e($in['bildirilen']) ?>" placeholder="Örn. 250.000,00"<?= $inv('bildirilen') ?>><b>TL</b></span>
      <small>Bu iş için bildirilen toplam işçilik (prime esas kazanç). Boş: 0.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Eksik (fark) işçilik</span><b data-o="fark"><?= $T($s['fark'] ?? null) ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="asgariiscilik-sonuc">
        <caption class="sr-only">Asgari işçilik sonucu</caption>
        <tbody>
          <tr data-only="ozel"<?= $ozel ? '' : ' hidden' ?>><td>Toplam inşaat maliyeti</td><td class="r" data-o="maliyet"><?= $T($s['maliyet'] ?? null) ?></td></tr>
          <tr data-only="ihale"<?= $ozel ? ' hidden' : '' ?>><td>Uygulanan oran</td><td class="r" data-o="ihaleOran" data-f="pct"><?= $s ? '%' . e(Num::format($s['ihaleOran'], 4)) : '—' ?></td></tr>
          <tr class="total"><td>Bildirilmesi gereken asgari işçilik</td><td class="r" data-o="gereken"><?= $T($s['gereken'] ?? null) ?></td></tr>
          <tr><td>Eksik (fark) işçilik</td><td class="r" data-o="fark"><?= $T($s['fark'] ?? null) ?></td></tr>
          <tr><td>Fazla bildirilen</td><td class="r" data-o="fazla"><?= $T($s['fazla'] ?? null) ?></td></tr>
          <tr><td>Fark prim oranı</td><td class="r" data-o="primOrani" data-f="pct"><?= '%' . e(Num::format($s['primOrani'] ?? $primOrani, 2)) ?></td></tr>
          <tr class="total"><td>Fark işçilik primi (gecikme cezası ve zammı hariç)</td><td class="r" data-o="farkPrim"><?= $T($s['farkPrim'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#asgariiscilik-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="table-wrap" data-only="ozel"<?= $ozel ? '' : ' hidden' ?>>
      <table class="tbl">
        <caption>Ruhsat dökümü</caption>
        <thead><tr><th scope="col">Sınıf</th><th scope="col" class="r">Alan (m²)</th><th scope="col" class="r">Birim maliyet</th><th scope="col" class="r">Maliyet</th><th scope="col" class="r">Oran</th><th scope="col" class="r">Gereken işçilik</th></tr></thead>
        <tbody data-ruhsat>
        <?php foreach ($s['ruhsatlar'] ?? [] as $r): ?>
          <tr><td><?= e($r['sinif']) ?></td><td class="r"><?= e(Num::format($r['alan'], 2)) ?></td><td class="r"><?= tl($r['bm']) ?></td><td class="r"><?= tl($r['maliyet']) ?></td><td class="r">%<?= e(Num::format($r['uygulananOran'], 4)) ?></td><td class="r"><?= tl($r['gereken']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="result-note">Oranlar: iş türü oranı × <?= e(Num::format(100 - Tax::float('asgariiscilik_eksiltme'), 2)) ?>/100 (ünite araştırmasında %<?= e(Num::format(Tax::float('asgariiscilik_eksiltme'), 2)) ?> eksiltme; tescilsiz işte eksiltme yok). Fark prim oranı <?= e((string) \App\Core\BaslikYili::degerYili(\App\Core\BaslikYili::BORDRO)) ?> parametreleriyle SGK işçi + işsizlik işçi + SGK işveren + işsizlik işveren payıdır; teşvik indirimi uygulanmaz. Sonuç tahmindir; kesin tutarı SGK ünitesi belirler.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="asgariiscilik-js"><?= json_encode(['isler' => $isler, 'siniflar' => Calculator::SINIFLAR, 'satir' => Calculator::SATIR], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('asgariiscilik') ?>
<script src="<?= e(asset('js/tools/asgariiscilik.js')) ?>" defer></script>
<?php $this->end(); ?>
