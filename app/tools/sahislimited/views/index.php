<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Sahislimited\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="sahislimited-hata"' : '';
$r = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$pct = static fn (?float $n): string => $n === null ? '—' : '%' . tl($n);
$p = $params;
$v = static fn (string $k) => $r[$k] ?? null;
?>
<div class="tool-layout" data-sahislimited>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="sahislimited-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="sahislimited-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Yıllık vergi öncesi kâr</span>
      <span class="input-suffix"><input type="text" name="kar" inputmode="decimal" autocomplete="off" value="<?= e($in['kar']) ?>" placeholder="Örn. 1.000.000" aria-required="true"<?= $inv('kar') ?>><b>TL</b></span>
      <small>Giderler düşüldükten sonraki ticari kâr (KDV hariç).</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Ortak sayısı (limited)</span>
        <input type="text" name="ortak" inputmode="numeric" autocomplete="off" value="<?= e($in['ortak']) ?>"<?= $inv('ortak') ?>>
        <small>Paylar eşit varsayılır.</small>
      </label>
      <label class="fld"><span>Dağıtılan kâr oranı</span>
        <span class="input-suffix"><input type="text" name="dagitim" inputmode="decimal" autocomplete="off" value="<?= e($in['dagitim']) ?>"<?= $inv('dagitim') ?>><b>%</b></span>
        <small>Vergi sonrası kârın ortaklara dağıtılan kısmı.</small>
      </label>
    </div>
    <label class="fld"><span>Kişi başı aylık Bağ-Kur primi</span>
      <span class="input-suffix"><input type="text" name="bagkur" inputmode="decimal" autocomplete="off" value="<?= e($in['bagkur']) ?>"<?= $inv('bagkur') ?>><b>TL</b></span>
      <small>Asgari kazanç üzerinden indirimli prim ön doludur; farklı kazanç için <a href="<?= e(path('/araclar/bag-kur-primi-hesaplama')) ?>">Bağ-Kur primi hesaplama</a>. Boş bırakılırsa 0.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Karşılaştır</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Limited − şahıs vergi farkı</span><b data-o="fark"><?= $r ? e($tlx($r['fark'])) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="sahislimited-ozet">
        <caption class="sr-only">Vergi yükü karşılaştırması</caption>
        <thead><tr><th>Kalem</th><th class="r">Şahıs</th><th class="r">Limited</th></tr></thead>
        <tbody>
          <tr><td>Gelir / kurumlar vergisi</td><td class="r" data-o="sahis_gv"><?= $tlx($v('sahis_gv')) ?></td><td class="r" data-o="kv"><?= $tlx($v('kv')) ?></td></tr>
          <tr><td>Ortakların kâr payı vergisi</td><td class="r">—</td><td class="r" data-o="ortaklar_vergi"><?= $tlx($v('ortaklar_vergi')) ?></td></tr>
          <tr class="total"><td>Toplam vergi yükü</td><td class="r" data-o="sahis_gv2"><?= $tlx($v('sahis_gv')) ?></td><td class="r" data-o="limited_toplam"><?= $tlx($v('limited_toplam')) ?></td></tr>
          <tr><td>Efektif vergi oranı</td><td class="r" data-o="sahis_efektif"><?= $pct($v('sahis_efektif')) ?></td><td class="r" data-o="limited_efektif"><?= $pct($v('limited_efektif')) ?></td></tr>
          <tr><td>Yıllık Bağ-Kur primi</td><td class="r" data-o="bagkur_yillik"><?= $tlx($v('bagkur_yillik')) ?></td><td class="r" data-o="limited_bagkur"><?= $tlx($v('limited_bagkur')) ?></td></tr>
          <tr class="total"><td>Vergi + Bağ-Kur</td><td class="r" data-o="sahis_toplam_bk"><?= $tlx($v('sahis_toplam_bk')) ?></td><td class="r" data-o="limited_toplam_bk"><?= $tlx($v('limited_toplam_bk')) ?></td></tr>
          <tr><td>Sahibe / ortaklara geçen net</td><td class="r" data-o="sahis_net"><?= $tlx($v('sahis_net')) ?></td><td class="r" data-o="ortaklara_net"><?= $tlx($v('ortaklara_net')) ?></td></tr>
          <tr><td>Şirkette kalan kâr</td><td class="r">—</td><td class="r" data-o="sirkette_kalan"><?= $tlx($v('sirkette_kalan')) ?></td></tr>
        </tbody>
      </table>
    </div>
    <h3 class="kayit-h">Limited şirket: kâr payı ve ortak beyanı</h3>
    <div class="table-wrap">
      <table class="tbl" id="sahislimited-ortak">
        <caption class="sr-only">Kâr payı stopajı ve ortak beyanı</caption>
        <tbody>
          <tr><td>Vergi sonrası kâr</td><td class="r" data-o="dagitilabilir"><?= $tlx($v('dagitilabilir')) ?></td></tr>
          <tr><td>Dağıtılan kâr payı (brüt)</td><td class="r" data-o="dagitilan"><?= $tlx($v('dagitilan')) ?></td></tr>
          <tr><td>Toplam kâr payı stopajı</td><td class="r" data-o="toplam_stopaj"><?= $tlx($v('toplam_stopaj')) ?></td></tr>
          <tr><td>Ortak başına brüt kâr payı</td><td class="r" data-o="ortak_brut"><?= $tlx($v('ortak_brut')) ?></td></tr>
          <tr><td>Ortak başına istisna sonrası (beyana konu)</td><td class="r" data-o="ortak_istisna_sonrasi"><?= $tlx($v('ortak_istisna_sonrasi')) ?></td></tr>
          <tr><td>Beyan sınırı</td><td class="r" data-o="beyan_siniri"><?= $tlx($v('beyan_siniri')) ?></td></tr>
          <tr><td>Ortak başına beyanname gelir vergisi</td><td class="r" data-o="ortak_beyan_gv"><?= $tlx($v('ortak_beyan_gv')) ?></td></tr>
          <tr><td>Ortak başına ödenecek (+) / iade (−) fark</td><td class="r" data-o="ortak_fark"><?= $tlx($v('ortak_fark')) ?></td></tr>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Bilgilendirme amaçlıdır; sade bir modeldir. İndirim ve istisnalar, geçmiş yıl zararları, ortağa ödenen ücret, geçici vergi zamanlaması ve ortakların başka gelirleri hesaba katılmaz; şirketleşme kararı için bir uzmana danışın. <?= e((string) Tax::period()) ?> parametreleri: gelir vergisi tarifesi (ücret dışı), kurumlar vergisi %<?= e(Num::format($p['kurumlarvergisi_genel_oran'])) ?>, kâr payı stopajı %<?= e(Num::format($p['kardagitimi_stopaj_orani'])) ?>, kâr payı istisnası %<?= e(Num::format($p['kar_payi_istisna_orani'])) ?>.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(Tax::clientParams(Calculator::PARAMETRELER), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('sahislimited') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/sahislimited.js')) ?>" defer></script>
<?php $this->end(); ?>
