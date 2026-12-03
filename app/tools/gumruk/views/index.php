<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Gumruk\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="gumruk-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$r = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$kip = $in['kip'];
$gizle = static fn (array $kipler): string => in_array($kip, $kipler, true) ? '' : ' hidden';
$tek = $kip === 'posta' && $in['kitap'] === '1' ? 'ilac' : $kip; // kitap ve basılı yayın: tek vergi satırları
$satir = static fn (array $kipler): string => in_array($tek, $kipler, true) ? '' : ' hidden';
$kdvSec = Calculator::kdvSecenekleri();
$p = $params;
?>
<div class="tool-layout" data-gumruk>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="gumruk-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="gumruk-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="gm-kip-lbl">Gönderi türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="gm-kip-lbl">
        <label><input type="radio" name="kip" value="normal"<?= $chk('kip', 'normal') ?>><span>Ticari ithalat</span></label>
        <label><input type="radio" name="kip" value="posta"<?= $chk('kip', 'posta') ?>><span>Posta / hızlı kargo</span></label>
        <label><input type="radio" name="kip" value="ilac"<?= $chk('kip', 'ilac') ?>><span>Reçeteli ilaç</span></label>
      </div>
      <small class="muted">Posta ve ilaç kiplerinde tutarları avro, kuru avro kuru olarak girin (sınır <?= e(Num::format($p['gumruk_posta_limit_eur'])) ?> €).</small>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Eşya bedeli (fatura, döviz)</span>
        <input type="text" name="bedel" inputmode="decimal" autocomplete="off" value="<?= e($in['bedel']) ?>" placeholder="Örn. 10.000,00" aria-required="true"<?= $inv('bedel') ?>>
      </label>
      <label class="fld"><span>Döviz kuru</span>
        <span class="input-suffix"><input type="text" name="kur" inputmode="decimal" autocomplete="off" value="<?= e($in['kur']) ?>" placeholder="Örn. 42,1500" aria-required="true"<?= $inv('kur') ?>><b>TL</b></span>
        <small>Tescil tarihindeki TCMB döviz satış kuru; araç kur çekmez.</small>
      </label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Navlun (döviz)</span>
        <input type="text" name="navlun" inputmode="decimal" autocomplete="off" value="<?= e($in['navlun']) ?>" placeholder="CIF ise boş"<?= $inv('navlun') ?>>
        <small data-only="posta ilac"<?= $gizle(['posta', 'ilac']) ?>>Gönderide ayrı gösterilmemişse boş bırakın: <?= e(Num::format($p['gumruk_posta_emsal_navlun_eur'])) ?> € emsal navlun eklenir.</small>
      </label>
      <label class="fld"><span>Sigorta (döviz)</span>
        <input type="text" name="sigorta" inputmode="decimal" autocomplete="off" value="<?= e($in['sigorta']) ?>" placeholder="CIF ise boş"<?= $inv('sigorta') ?>>
      </label>
    </div>
    <label class="fld"><span>Kıymete eklenecek diğer (döviz)</span>
      <input type="text" name="ilave" inputmode="decimal" autocomplete="off" value="<?= e($in['ilave']) ?>" placeholder="Komisyon, ambalaj, royalti"<?= $inv('ilave') ?>>
      <small>Giriş yerine kadar olan giderler kıymete girer; FOB/EXW teslimde navlun ve sigortayı ayrıca yazın, CIF teslimde boş bırakın.</small>
    </label>
    <div data-only="normal posta"<?= $gizle(['normal', 'posta']) ?>>
      <div class="fld-row">
        <label class="fld"><span>Gümrük vergisi (GV) oranı</span>
          <span class="input-suffix"><input type="text" name="gv" inputmode="decimal" autocomplete="off" value="<?= e($in['gv']) ?>" placeholder="GTİP'ten"<?= $inv('gv') ?>><b>%</b></span>
        </label>
        <label class="fld"><span>İlave gümrük vergisi (İGV) oranı</span>
          <span class="input-suffix"><input type="text" name="igv" inputmode="decimal" autocomplete="off" value="<?= e($in['igv']) ?>" placeholder="Menşeye göre"<?= $inv('igv') ?>><b>%</b></span>
        </label>
      </div>
      <div class="fld-row">
        <label class="fld"><span>ÖTV oranı (varsa)</span>
          <span class="input-suffix"><input type="text" name="otv" inputmode="decimal" autocomplete="off" value="<?= e($in['otv']) ?>" placeholder="0"<?= $inv('otv') ?>><b>%</b></span>
        </label>
        <label class="fld"><span>KDV oranı</span>
          <select name="kdv"<?= $inv('kdv') ?>>
            <?php foreach ($kdvSec as $o): ?><option value="<?= e((string) $o) ?>"<?= Num::parse($in['kdv']) === (float) $o ? ' selected' : '' ?>><?= $o == 0 ? 'İstisna (%0)' : '%' . e(Num::format((float) $o)) ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="fld-row">
        <label class="fld" data-only="normal"<?= $gizle(['normal']) ?>><span>Ödeme şekli</span>
          <select name="odeme">
            <?php foreach (Calculator::ODEMELER as $k => $ad): ?><option value="<?= e($k) ?>"<?= $in['odeme'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
          </select>
          <small>KKDF (%<?= e(Num::format($p['gumruk_kkdf_vadeli_ithalat'])) ?>) mal mukabili, kabul kredili ve vadeli akreditifte alınır.</small>
        </label>
        <label class="fld"><span>Damga vergisi</span>
          <select name="damga">
            <option value="beyanname"<?= $in['damga'] === 'beyanname' ? ' selected' : '' ?>>Beyanname (<?= e(tl($p['gumruk_damga_beyanname'])) ?> TL)</option>
            <option value="liste"<?= $in['damga'] === 'liste' ? ' selected' : '' ?>>Posta liste beyanı (<?= e(tl($p['gumruk_damga_posta_liste'])) ?> TL)</option>
            <option value="yok"<?= $in['damga'] === 'yok' ? ' selected' : '' ?>>Hesaba katma</option>
          </select>
        </label>
      </div>
      <label class="check" data-only="normal"<?= $gizle(['normal']) ?>><input type="checkbox" name="kkdf_istisna" value="1"<?= $in['kkdf_istisna'] === '1' ? ' checked' : '' ?>> <span>Eşya KKDF'den istisna</span></label>
      <label class="fld"><span>Diğer giderler ve paylar (TL)</span>
        <input type="text" name="diger" inputmode="decimal" autocomplete="off" value="<?= e($in['diger']) ?>" placeholder="0"<?= $inv('diger') ?>>
        <small>Tescile kadar yapılan, KDV'ye tabi olmayan giderler; ek mali yükümlülük, damping gibi paylar. Gümrük müşavirliği ücreti ve ardiye girmez.</small>
      </label>
    </div>
    <label class="check" data-only="posta"<?= $gizle(['posta']) ?>><input type="checkbox" name="kitap" value="1"<?= $in['kitap'] === '1' ? ' checked' : '' ?>> <span>Kişisel kullanım için kitap / basılı yayın (tek vergi %<?= e(Num::format($p['gumruk_posta_kitap_oran'])) ?>)</span></label>
    <div data-only="ilac"<?= $gizle(['ilac']) ?>>
      <fieldset>
        <legend id="gm-mense-lbl">Gönderildiği yer</legend>
        <div class="seg" role="radiogroup" aria-labelledby="gm-mense-lbl">
          <label><input type="radio" name="mense" value="ab"<?= $chk('mense', 'ab') ?>><span>AB'den doğrudan (%<?= e(Num::format($p['gumruk_posta_ilac_ab_oran'])) ?>)</span></label>
          <label><input type="radio" name="mense" value="diger"<?= $chk('mense', 'diger') ?>><span>Diğer ülkeler (%<?= e(Num::format($p['gumruk_posta_ilac_diger_oran'])) ?>)</span></label>
        </div>
      </fieldset>
      <label class="check"><input type="checkbox" name="otv4" value="1"<?= $in['otv4'] === '1' ? ' checked' : '' ?>> <span>Eşya ÖTV (IV) listesinde (+<?= e(Num::format($p['gumruk_posta_otv4_ilave'])) ?> puan)</span></label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Gümrük vergisini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Toplam vergi</span><b data-o="toplam_vergi"><?= $tlx($r['toplam_vergi'] ?? null) ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="gumruk-sonuc">
        <caption class="sr-only">Gümrük vergisi dökümü</caption>
        <tbody>
          <tr><td>Gümrük kıymeti (<span data-o="kiymet_doviz_m"><?= $r ? e(tl($r['kiymet_doviz'])) : '—' ?></span> döviz)</td><td class="r" data-o="kiymet"><?= $tlx($r['kiymet'] ?? null) ?></td></tr>
          <tr data-satir="normal posta"<?= $satir(['normal', 'posta']) ?>><td>Gümrük vergisi</td><td class="r" data-o="gv"><?= $tlx($r['gv'] ?? null) ?></td></tr>
          <tr data-satir="normal posta"<?= $satir(['normal', 'posta']) ?>><td>İlave gümrük vergisi</td><td class="r" data-o="igv"><?= $tlx($r['igv'] ?? null) ?></td></tr>
          <tr data-satir="normal"<?= $satir(['normal']) ?>><td>KKDF (<span data-o="kkdf_orani_m">%<?= e(Num::format($r['kkdf_orani'] ?? 0)) ?></span>)</td><td class="r" data-o="kkdf"><?= $tlx($r['kkdf'] ?? null) ?></td></tr>
          <tr data-satir="normal posta"<?= $satir(['normal', 'posta']) ?>><td>Damga vergisi</td><td class="r" data-o="damga_vergisi"><?= $tlx($r['damga_vergisi'] ?? null) ?></td></tr>
          <tr data-satir="normal posta"<?= $satir(['normal', 'posta']) ?>><td>Diğer giderler ve paylar</td><td class="r" data-o="diger"><?= $tlx($r['diger'] ?? null) ?></td></tr>
          <tr data-satir="normal posta"<?= $satir(['normal', 'posta']) ?>><td>ÖTV matrahı</td><td class="r" data-o="otv_matrahi"><?= $tlx($r['otv_matrahi'] ?? null) ?></td></tr>
          <tr data-satir="normal posta"<?= $satir(['normal', 'posta']) ?>><td>ÖTV</td><td class="r" data-o="otv"><?= $tlx($r['otv'] ?? null) ?></td></tr>
          <tr data-satir="normal posta"<?= $satir(['normal', 'posta']) ?>><td>KDV matrahı</td><td class="r" data-o="kdv_matrahi"><?= $tlx($r['kdv_matrahi'] ?? null) ?></td></tr>
          <tr data-satir="normal posta"<?= $satir(['normal', 'posta']) ?>><td>İthalat KDV'si</td><td class="r" data-o="kdv"><?= $tlx($r['kdv'] ?? null) ?></td></tr>
          <tr data-satir="ilac"<?= $satir(['ilac']) ?>><td>Tek ve maktu vergi (<span data-o="ilac_orani_m">%<?= e(Num::format($r['ilac_orani'] ?? 0)) ?></span>)</td><td class="r" data-o="tek_vergi"><?= $tlx($r['tek_vergi'] ?? null) ?></td></tr>
          <tr class="total"><td>Toplam vergi</td><td class="r" data-o="toplam_vergi2"><?= $tlx($r['toplam_vergi'] ?? null) ?></td></tr>
          <tr><td>Gümrüklenmiş maliyet (KDV hariç)</td><td class="r" data-o="maliyet_kdv_haric"><?= $tlx($r['maliyet_kdv_haric'] ?? null) ?></td></tr>
          <tr><td>Gümrüklenmiş maliyet (KDV dahil)</td><td class="r" data-o="maliyet_kdv_dahil"><?= $tlx($r['maliyet_kdv_dahil'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="alert alert-warning"><strong>Bilgilendirme amaçlıdır.</strong> GTİP, GV, İGV ve ÖTV oranlarını Ticaret Bakanlığının tarife sorgulamasından teyit edin; ödenecek tutar gümrük beyannamesindeki tahakkuktur.</p>
    <p class="result-note"><?= e((string) App\Core\Tax::period()) ?> parametreleri: KKDF %<?= e(Num::format($p['gumruk_kkdf_vadeli_ithalat'])) ?>, beyanname damga vergisi <?= e(tl($p['gumruk_damga_beyanname'])) ?> TL, posta sınırı <?= e(Num::format($p['gumruk_posta_limit_eur'])) ?> €.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(Calculator::PARAMETRELER), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('gumruk') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/gumruk.js')) ?>" defer></script>
<?php $this->end(); ?>
