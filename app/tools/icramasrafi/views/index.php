<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Icramasrafi\Calculator as C;
use App\Tools\Vekalet\Calculator as V;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="icramasrafi-hata"' : '';
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$v = static fn (string $k): string => $s === null ? '—' : tl($s[$k]) . ' TL';
$mts = $in['takip_turu'] === 'mts';
$notlar = [];
if ($s) {
    if ($mts && $in['asama'] === 'haciz_oncesi') {
        $notlar[] = 'MTS\'de haciz aşamasına geçmeden sonuçlanan takipte ayrıca başvurma ve tahsil harcı alınmaz.';
    }
    if ($s['vekalet'] > 0 && $tarife) {
        $notlar[] = 'Vekâlet ücreti AAÜT (RG ' . $tarife['rg'] . ') md. 11\'e göre, takip tutarı kesinleşen miktar sayılarak hesaplandı' . ($in['odeme'] === '1' ? '; ödeme süresinde ödendiği için dörtte üçü alındı.' : '.');
    }
    $notlar[] = 'Takipten sonra işleyen faiz tahsil harcının matrahına girmez (HK md. 20). Cezaevi harcı borçluya yükletilemez; alacaklının tahsilatından kesilir.';
}
?>
<div class="tool-layout" data-icramasrafi>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="icramasrafi-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="icramasrafi-hata-js" data-err hidden role="alert"></div>
    <fieldset><legend>Takip türü</legend>
      <div class="seg" role="radiogroup">
        <?php foreach (C::TURLER as $k => $ad): ?><label><input type="radio" name="takip_turu" value="<?= e($k) ?>" <?= $in['takip_turu'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld"><span>Takip tutarı</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 100.000,00"<?= $inv('tutar') ?>><b>TL</b></span>
      <small>Asıl alacak ile takip öncesi işlemiş faiz ve diğer fer'ilerin toplamı.</small></label>
    <div class="fld-row">
      <label class="fld"><span>Borçlu sayısı</span>
        <input type="text" name="borclu" inputmode="numeric" autocomplete="off" value="<?= e($in['borclu']) ?>" placeholder="1"<?= $inv('borclu') ?>></label>
      <label class="fld"><span>Vekâletname sayısı</span>
        <input type="text" name="vekaletname" inputmode="numeric" autocomplete="off" value="<?= e($in['vekaletname']) ?>" placeholder="1"<?= $inv('vekaletname') ?>>
        <small>Avukatsız takipte 0.</small></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Tebligat ücreti (borçlu başına)</span>
        <span class="input-suffix"><input type="text" name="tebligat" inputmode="decimal" autocomplete="off" value="<?= e($in['tebligat']) ?>" placeholder="<?= e(tl($p['tebligat'])) ?>"<?= $inv('tebligat') ?>><b>TL</b></span>
        <small>Fiziki tebligat varsayılanı; e-tebligatta yaklaşık <?= e(tl($p['etebligat'])) ?> TL. PTT tarifesine göre değişir.</small></label>
      <label class="fld"><span>Gider avansı</span>
        <span class="input-suffix"><input type="text" name="avans" inputmode="decimal" autocomplete="off" value="<?= e($in['avans']) ?>" placeholder="0"<?= $inv('avans') ?>><b>TL</b></span>
        <small>İcra dairesinin istediği tutar; ulusal tarife yoktur.</small></label>
    </div>
    <label class="fld"><span>Tahsil aşaması</span>
      <select name="asama"<?= $inv('asama') ?>>
        <?php foreach (C::ASAMALAR as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['asama'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select></label>
    <label class="fld"><span>Tahsil edilen tutar</span>
      <span class="input-suffix"><input type="text" name="tahsil" inputmode="decimal" autocomplete="off" value="<?= e($in['tahsil']) ?>" placeholder="Boşsa takip tutarı"<?= $inv('tahsil') ?>><b>TL</b></span>
      <small>Takipten sonra işleyen faiz hariç.</small></label>
    <label class="check"><input type="checkbox" name="odeme" value="1"<?= $in['odeme'] === '1' ? ' checked' : '' ?>> Borçlu ödeme süresi içinde ödedi (vekâlet ücreti dörtte üç)</label>
    <button class="btn btn-primary btn-block" type="submit">İcra masrafını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Takip açılışında yatırılacak</span><b data-o="ana"><?= e($v('acilis_toplam')) ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="icramasrafi-sonuc">
        <caption class="sr-only">İcra masrafı dökümü</caption>
        <tbody>
          <tr><th scope="rowgroup" colspan="2">Takip açılışı</th></tr>
          <tr data-g="basvurma"<?= $mts ? ' hidden' : '' ?>><td>Başvurma harcı</td><td class="r" data-o="basvurma"><?= e($v('basvurma')) ?></td></tr>
          <tr data-g="mts"<?= $mts ? '' : ' hidden' ?>><td>MTS harcı (alacağın %<?= e(ekli(Num::format($p['mts_yuzde']), 'si')) ?>)</td><td class="r" data-o="mts_harci"><?= e($v('mts_harci')) ?></td></tr>
          <tr><td>Peşin harç (ilamsız takipte binde <?= e(Num::format($p['pesin_binde'])) ?>)</td><td class="r" data-o="pesin"><?= e($v('pesin')) ?></td></tr>
          <tr><td>Vekâletname suret harcı</td><td class="r" data-o="vekalet_suret"><?= e($v('vekalet_suret')) ?></td></tr>
          <tr><td>Baro vekâlet pulu</td><td class="r" data-o="vekalet_pulu_toplam"><?= e($v('vekalet_pulu_toplam')) ?></td></tr>
          <tr><td>Tebligat (ödeme emri)</td><td class="r" data-o="tebligat_toplam"><?= e($v('tebligat_toplam')) ?></td></tr>
          <tr><td>Gider avansı</td><td class="r" data-o="avans_tutari"><?= e($v('avans_tutari')) ?></td></tr>
          <tr class="total"><td>Açılış toplamı</td><td class="r" data-o="acilis_toplam"><?= e($v('acilis_toplam')) ?></td></tr>
          <tr><th scope="rowgroup" colspan="2">Tahsil aşaması</th></tr>
          <tr><td>Tahsil harcı</td><td class="r" data-o="tahsil_harci"><?= e($v('tahsil_harci')) ?></td></tr>
          <tr><td>Mahsup edilen peşin harç</td><td class="r" data-o="mahsup"><?= e($v('mahsup')) ?></td></tr>
          <tr><td>Ödenecek tahsil harcı</td><td class="r" data-o="odenecek_tahsil"><?= e($v('odenecek_tahsil')) ?></td></tr>
          <tr><td>İcra vekâlet ücreti (AAÜT)</td><td class="r" data-o="vekalet"><?= e($v('vekalet')) ?></td></tr>
          <tr class="total"><td>Borçluya yüklenen giderler</td><td class="r" data-o="borcluya_yuklenen"><?= e($v('borcluya_yuklenen')) ?></td></tr>
          <tr><td>Cezaevi harcı (%<?= e(Num::format($p['cezaevi_yuzde'])) ?>, alacaklıdan)</td><td class="r" data-o="cezaevi"><?= e($v('cezaevi')) ?></td></tr>
          <tr><td>Alacaklıya kalan (tahsilat − cezaevi harcı)</td><td class="r" data-o="alacakliya_kalan"><?= e($v('alacakliya_kalan')) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#icramasrafi-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o="not"><?= e(implode(' ', $notlar)) ?></p>
    <p class="result-note">Sonuç bilgilendirme amaçlıdır; kesin tutarı icra dairesi ve UYAP belirler. Haciz, satış, yediemin giderleri ve harç muafiyetleri hesaplanmaz. Vekâlet ücretinin ayrıntısı için <a href="<?= e(path('/araclar/vekalet-ucreti-hesaplama')) ?>">vekalet ücreti hesaplama</a>, alacak faizi için <a href="<?= e(path('/araclar/yasal-faiz-hesaplama')) ?>">yasal faiz hesaplama</a>.</p>
  </section>
</div>

<section class="plan-wrap">
  <h2><?= e((string) \App\Core\BaslikYili::aracYili($tool['slug'])) ?> icra harçları</h2>
  <div class="table-wrap" tabindex="0" aria-label="İcra harçları tablosu">
    <table class="tbl">
      <thead><tr><th scope="col">Kalem</th><th scope="col" class="r">Tutar / oran</th></tr></thead>
      <tbody>
        <tr><td>İcraya başvurma harcı</td><td class="r"><?= e(tl($p['basvurma'])) ?>&nbsp;TL</td></tr>
        <tr><td>Peşin harç (ilamsız takip)</td><td class="r">binde <?= e(Num::format($p['pesin_binde'])) ?></td></tr>
        <tr><td>Tahsil harcı: hacizden önce ödeme</td><td class="r">%<?= e(Num::format($p['tahsil_haciz_oncesi'])) ?></td></tr>
        <tr><td>Tahsil harcı: haciz sonrası, satıştan önce</td><td class="r">%<?= e(Num::format($p['tahsil_haciz_sonrasi'])) ?></td></tr>
        <tr><td>Tahsil harcı: satış yoluyla</td><td class="r">%<?= e(Num::format($p['tahsil_satis'])) ?></td></tr>
        <tr><td>Tahsil harcı: maaş ve ücret haczi</td><td class="r">%<?= e(Num::format($p['tahsil_maas'])) ?></td></tr>
        <tr><td>MTS harcı (7155 s. Kanun)</td><td class="r">%<?= e(Num::format($p['mts_yuzde'])) ?>, en az <?= e(tl($p['basvurma'])) ?>&nbsp;TL</td></tr>
        <tr><td>Cezaevi harcı (alacaklıdan)</td><td class="r">%<?= e(Num::format($p['cezaevi_yuzde'])) ?></td></tr>
        <tr><td>Vekâletname suret harcı</td><td class="r"><?= e(tl($p['vekalet_suret'])) ?>&nbsp;TL</td></tr>
        <tr><td>Baro vekâlet pulu</td><td class="r"><?= e(tl($p['vekalet_pulu'])) ?>&nbsp;TL</td></tr>
      </tbody>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams([C::ANAHTAR, 'davaharci_tarife', V::ANAHTAR, V::ANAHTAR_KAT]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="icramasrafi-js"><?= json_encode(['P' => $p, 'BUGUN' => $bugun, 'TURLER' => array_keys(C::TURLER), 'ASAMALAR' => array_keys(C::ASAMALAR),
    'V' => ['T' => $tarifeler, 'K' => $kat, 'TURLER' => array_keys(V::TURLER), 'KIRA' => array_keys(V::KIRA_TURLERI), 'BIRINCI' => array_keys(V::BIRINCI_BOLUM)]],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('icramasrafi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/vekalet-motor.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/icramasrafi.js')) ?>" defer></script>
<?php $this->end(); ?>
