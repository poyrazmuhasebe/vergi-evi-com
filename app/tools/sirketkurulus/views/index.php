<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Sirketkurulus\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="sirketkurulus-hata"' : '';
$r = $sonuc;
$p = $params;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$o = static fn (string $k): string => $tlx($r[$k] ?? null);
$para = static fn (string $ad, string $etiket, string $ph = '0') => '<label class="fld"><span>' . e($etiket) . '</span><span class="input-suffix"><input type="text" name="' . e($ad)
    . '" inputmode="decimal" autocomplete="off" value="' . e($in[$ad]) . '" placeholder="' . e($ph) . '"' . $inv($ad) . '><b>TL</b></span></label>';
$sayi = static fn (string $ad, string $etiket, string $ph, string $ipucu = '') => '<label class="fld"><span>' . e($etiket) . '</span><input type="text" name="' . e($ad)
    . '" inputmode="numeric" autocomplete="off" value="' . e($in[$ad]) . '" placeholder="' . e($ph) . '"' . $inv($ad) . '>' . ($ipucu !== '' ? '<small class="muted">' . e($ipucu) . '</small>' : '') . '</label>';
$donem = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
?>
<div class="tool-layout" data-sirketkurulus>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="sirketkurulus-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="sirketkurulus-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <label class="fld"><span>İşletme / şirket türü</span>
        <select name="tur"<?= $inv('tur') ?>>
          <?php foreach (Calculator::TURLER as $k => $ad): ?><option value="<?= e($k) ?>"<?= $in['tur'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select></label>
      <label class="fld"><span>İşlem</span>
        <select name="islem"<?= $inv('islem') ?>>
          <?php foreach (Calculator::ISLEMLER as $k => $ad): ?><option value="<?= e($k) ?>"<?= $in['islem'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select></label>
    </div>
    <div data-sermaye-alan<?= Calculator::sermayeGerekli($in['tur'], $in['islem']) ? '' : ' hidden' ?>>
      <?= $para('sermaye', 'Sermaye (kuruluşta esas sermaye, artırımda artırılan tutar)', 'Örn. 50.000') ?>
    </div>
    <div class="fld-row">
      <?= $sayi('kelime', 'TTSG ilan kelime sayısı', 'Örn. 1.500', 'İlan metninin kelime sayısı; sicil müdürlüğünün ön incelemesinde belli olur.') ?>
      <?= $sayi('temsilci', 'Temsilci sayısı', '1', 'Şube müdürü, yetkili ya da tasfiye memuru; kişi başına harç alınır.') ?>
    </div>
    <label class="check" data-kadin-koop<?= $in['tur'] === 'kooperatif' ? '' : ' hidden' ?>><input type="checkbox" name="kadin_koop" value="1"<?= $in['kadin_koop'] === '1' ? ' checked' : '' ?>> Kadın ya da engelli girişimi kooperatifi (TTSG ilanı ücretsiz)</label>
    <fieldset>
      <legend id="sk-oda-lbl">Oda</legend>
      <div class="seg" role="radiogroup" aria-labelledby="sk-oda-lbl">
        <label><input type="radio" name="oda" value="ito"<?= $in['oda'] === 'ito' ? ' checked' : '' ?>><span>İstanbul Ticaret Odası</span></label>
        <label><input type="radio" name="oda" value="diger"<?= $in['oda'] === 'diger' ? ' checked' : '' ?>><span>Diğer oda</span></label>
      </div>
      <small class="muted">İstanbul seçiliyken oda hizmet ücretleri İTO <?= e($donem) ?> tarifesinden gelir; diğer odalarda kendi tarifesindeki tutarı girin.</small>
    </fieldset>
    <div data-ito<?= $in['oda'] === 'ito' ? '' : ' hidden' ?>>
      <?= $sayi('imza', 'Sicil müdürlüğünde imza beyanı verecek kişi sayısı', '0', 'İmzası kamu veri tabanında bulunmayanlar için (isteğe bağlı).') ?>
    </div>
    <div data-diger<?= $in['oda'] === 'diger' ? '' : ' hidden' ?>>
      <?= $para('oda_ucret', 'Oda hizmet ücretleri toplamı (kuruluş tasdik, defter tasdik, ilan gideri vb.)') ?>
    </div>
    <?= $para('oda_kayit', 'Oda kayıt ücreti (isteğe bağlı)') ?>
    <button class="btn btn-primary btn-block" type="submit">Masrafı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Tahmini toplam masraf</span><b data-o="genel_toplam"><?= $r ? e($tlx($r['genel_toplam'])) : '—' ?></b></div>
    <h3 class="kayit-h">Tüm Türkiye'de aynı kalemler</h3>
    <div class="table-wrap">
      <table class="tbl" id="sirketkurulus-resmi">
        <caption class="sr-only">Ticaret sicili harçları, TTSG ilanı ve Rekabet Kurumu payı</caption>
        <tbody>
          <tr><td>Tescil harcı (kuruluş, şube, merkez nakli)</td><td class="r" data-o="harc_tescil"><?= $o('harc_tescil') ?></td></tr>
          <tr><td>Temsilci harcı (<span data-o="temsilci_uygulanan"><?= $r ? e(Num::format($r['temsilci_uygulanan'])) : '—' ?></span> kişi)</td><td class="r" data-o="harc_temsilci"><?= $o('harc_temsilci') ?></td></tr>
          <tr><td>Değişiklik harcı</td><td class="r" data-o="harc_degisiklik"><?= $o('harc_degisiklik') ?></td></tr>
          <tr><td>Kayıt silme (terkin) harcı</td><td class="r" data-o="harc_terkin"><?= $o('harc_terkin') ?></td></tr>
          <tr><td>Sicil tasdiknamesi harcı</td><td class="r" data-o="tasdikname"><?= $o('tasdikname') ?></td></tr>
          <tr><td>TTSG ilan ücreti</td><td class="r" data-o="ttsg_ilan"><?= $o('ttsg_ilan') ?></td></tr>
          <tr><td>Rekabet Kurumu payı (on binde <?= e(Num::format($p['rekabet_payi_onbinde'])) ?>)</td><td class="r" data-o="rekabet_payi"><?= $o('rekabet_payi') ?></td></tr>
          <tr><td>Damga vergisi (DVK (2) s. tablo IV-16: anonim ve limited şirketin kuruluş, sermaye artırımı, pay devri kâğıtları istisna)</td><td class="r" data-o="damga"><?= $r ? ($r['damga_istisna'] > 0 ? '0,00 TL (istisna)' : 'Hesaba dahil değil') : '—' ?></td></tr>
          <tr class="total"><td>Ara toplam</td><td class="r" data-o="resmi_toplam"><?= $o('resmi_toplam') ?></td></tr>
        </tbody>
      </table>
    </div>
    <h3 class="kayit-h">Oda ücretleri</h3>
    <div class="table-wrap">
      <table class="tbl" id="sirketkurulus-oda">
        <caption class="sr-only">Oda hizmet ve kayıt ücretleri</caption>
        <tbody>
          <tr data-ito-satir<?= $in['oda'] === 'ito' ? '' : ' hidden' ?>><td>Kuruluş tasdik</td><td class="r" data-o="oda_kurulus_tasdik"><?= $o('oda_kurulus_tasdik') ?></td></tr>
          <tr data-ito-satir<?= $in['oda'] === 'ito' ? '' : ' hidden' ?>><td>Kuruluş defter tasdiki</td><td class="r" data-o="oda_defter_tasdik"><?= $o('oda_defter_tasdik') ?></td></tr>
          <tr data-ito-satir<?= $in['oda'] === 'ito' ? '' : ' hidden' ?>><td>Sermaye artırımı / pay devri hizmet ücreti</td><td class="r" data-o="oda_islem_ucreti"><?= $o('oda_islem_ucreti') ?></td></tr>
          <tr data-ito-satir<?= $in['oda'] === 'ito' ? '' : ' hidden' ?>><td>İlan giderleri</td><td class="r" data-o="oda_ilan_gideri"><?= $o('oda_ilan_gideri') ?></td></tr>
          <tr data-ito-satir<?= $in['oda'] === 'ito' ? '' : ' hidden' ?>><td>Huzurda imza beyannamesi</td><td class="r" data-o="oda_imza"><?= $o('oda_imza') ?></td></tr>
          <tr><td>Oda hizmet ücretleri toplamı</td><td class="r" data-o="oda_hizmet"><?= $o('oda_hizmet') ?></td></tr>
          <tr><td>Oda kayıt ücreti (girilen)</td><td class="r" data-o="oda_kayit_ucreti"><?= $o('oda_kayit_ucreti') ?></td></tr>
          <tr class="total"><td>Tahmini toplam</td><td class="r" data-o="genel_toplam2"><?= $o('genel_toplam') ?></td></tr>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Oda kayıt ücretinin kanuni aralığı (5174 md. 24/2): <span data-o="oda_kayit_alt"><?= e(tl($r['oda_kayit_alt'] ?? round($p['asgari_ucret_brut'] * $p['oda_kayit_alt_orani'] / 100, 2))) ?></span> TL – <span data-o="oda_kayit_ust"><?= e(tl($r['oda_kayit_ust'] ?? round($p['asgari_ucret_brut'] * $p['oda_kayit_ust_orani'] / 100, 2))) ?></span> TL; tutarı oda, derecenize göre belirler.</p>
    <p class="result-note">Bilgilendirme amaçlıdır; kesin tutarı sicil müdürlüğü belirler. <?= e($donem) ?> parametreleri: harç ve belge harcı Harçlar Kanunu (1) sayılı tarife C (HKGT Seri No 98); TTSG kelime ücretleri (şirket kuruluşu <?= e(Num::format($p['ttsg_kelime_sirket_kurulus'])) ?> TL, diğer <?= e(Num::format($p['ttsg_kelime_sirket'])) ?> TL) ve oda ücretleri İstanbul Ticaret Odası <?= e($donem) ?> tablosuna göre. Noter, mali müşavir ve mali mühür ücretleri dahil değildir.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(Calculator::parametreler()), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('sirketkurulus') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/sirketkurulus.js')) ?>" defer></script>
<?php $this->end(); ?>
