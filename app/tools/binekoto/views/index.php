<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Binekoto\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$hy = (int) $in['yil'];
$s = $table[$hy] ?? null;
$yillar = Calculator::yillar($table);
$M = static fn (float $n): string => tl(Num::round2($n)) . ' TL';
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="binekoto-hata"' : '';
$money = static function (string $name, string $label, string $ph = '0,00', string $hint = '') use ($in, $inv): string {
    return '<label class="fld"><span>' . e($label) . '</span><span class="input-suffix"><input type="text" name="' . e($name) . '" inputmode="decimal" autocomplete="off" value="'
        . e($in[$name]) . '" placeholder="' . e($ph) . '"' . $inv($name) . '><b>TL</b></span>' . ($hint !== '' ? '<small>' . e($hint) . '</small>' : '') . '</label>';
};
$paramNot = static fn (int $y, ?array $p, float $o): string => $p === null
    ? $y . ' yılı sınırları sınır tablosunda yok; bu hesap döneminde kira bölümü hesaplanmaz. Cari giderlerde gider yazılabilecek oran %' . Num::format($o)
        . '. Amortisman ve ÖTV-KDV sınırında aracın edinildiği yılın tutarı uygulanır.'
    : $y . ' sınırları: aylık kira ' . tl($p['kira'], 0) . ' TL (KDV hariç), ÖTV ve KDV gider sınırı ' . tl($p['otvkdv'], 0)
    . ' TL, amortisman sınırı ' . tl($p['amort'], 0) . ' TL (vergiler maliyete eklenmiş ya da ikinci el ' . tl($p['amortVergili'], 0) . ' TL). Cari giderlerde gider yazılabilecek oran %'
    . Num::format($o) . '. Amortisman ve ÖTV-KDV sınırında aracın edinildiği yılın tutarı uygulanır.';
$k = $v['kira'] ?? null;
$a = $v['amort'] ?? null;
$c = $v['cari'] ?? null;
$muaf = (bool) ($v['muaf'] ?? false);
$kiraAcik = static function (?array $k): string {
    if (!$k) {
        return '—';
    }
    if ($k['tur'] === 'gunluk') {
        return tl($k['aylikSinir']) . ' TL ÷ ' . $k['ayGun'] . ' gün = ' . tl($k['sinirGunluk']) . ' TL/gün; ' . $k['adet'] . ' gün için ' . tl($k['sinir']) . ' TL';
    }
    return tl($k['aylikSinir']) . ' TL × ' . $k['adet'] . ' ay = ' . tl($k['sinir']) . ' TL';
};
$ozetSatir = ['kira' => 'Kira', 'vergi' => 'ÖTV ve KDV (edinim yılında)', 'amort' => 'Amortisman', 'cari' => 'Cari giderler'];
?>
<div class="tool-layout bo arac-binekoto" data-binekoto>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="binekoto-hata"' : '' ?>>
    <label class="fld"><span>Hesap dönemi</span>
      <select name="yil"<?= $inv('yil') ?>>
        <?php foreach ($yillar as $y): ?><option value="<?= (int) $y ?>" <?= $y === $hy ? 'selected' : '' ?>><?= (int) $y ?></option><?php endforeach; ?>
      </select>
      <small>Kira sınırı bu yılın tutarıdır (yalnız <?= (int) min(array_keys($table)) ?>–<?= (int) max(array_keys($table)) ?>); özet bu yılın gider ve KKEG tutarlarını gösterir. Sonraki yıllar, önceden edinilen aracın amortismanı içindir.</small>
    </label>
    <?php if ($eksikYil !== null): ?><div class="alert alert-info" role="note" data-eksik-yil><?= (int) $eksikYil ?> yılının binek oto sınırları henüz eklenmedi. Listedeki son yıl <?= (int) max(array_keys($table)) ?>; o yılı seçerseniz hesap <?= (int) max(array_keys($table)) ?> sınırlarıyla yapılır. <?= (int) $eksikYil ?> tutarları yayımlanıp eklenince listeye gelir.</div><?php endif; ?>
    <?php if ($hata): ?><div class="alert alert-error" id="binekoto-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="binekoto-hata-js" data-err hidden role="alert"></div>
    <label class="check"><input type="checkbox" name="muaf" value="1" <?= $in['muaf'] === '1' ? 'checked' : '' ?>> Faaliyetim binek otomobil kiralama veya işletme; araç bu amaçla kullanılıyor (kısıtlama yok)</label>
    <label class="check"><input type="checkbox" name="kiraya" value="1" <?= $in['kiraya'] === '1' ? 'checked' : '' ?>> Araç kiralama işinde kiraya veriliyor (rent a car); motorlu taşıtlar vergisi yalnız bu durumda gider yazılır</label>

    <fieldset class="bo-sec">
      <legend>1. Kiralanan araç</legend>
      <fieldset>
        <legend id="bo-tur-lbl">Kiralama şekli</legend>
        <div class="seg" role="radiogroup" aria-labelledby="bo-tur-lbl">
          <label><input type="radio" name="kira_tur" value="aylik" <?= $in['kira_tur'] === 'aylik' ? 'checked' : '' ?>><span>Aylık</span></label>
          <label><input type="radio" name="kira_tur" value="gunluk" <?= $in['kira_tur'] === 'gunluk' ? 'checked' : '' ?>><span>Günlük</span></label>
        </div>
      </fieldset>
      <?= $money('kira', 'Kira bedeli (KDV hariç)', 'Örn. 42.000,00', 'Aylık kiralamada aylık, günlük kiralamada günlük bedel; araç başına.') ?>
      <div class="fld-row">
        <label class="fld" data-k="aylik"><span>Kira ödenen ay sayısı</span>
          <input type="text" name="ay_sayisi" inputmode="numeric" autocomplete="off" value="<?= e($in['ay_sayisi']) ?>" placeholder="12"<?= $inv('ay_sayisi') ?>>
          <small>Yalnızca aylık kiralamada (1–12).</small></label>
        <label class="fld" data-k="gunluk"><span>Kiralama gün sayısı</span>
          <input type="text" name="gun" inputmode="numeric" autocomplete="off" value="<?= e($in['gun']) ?>" placeholder="Örn. 20"<?= $inv('gun') ?>>
          <small>Yalnızca günlük kiralamada.</small></label>
        <label class="fld" data-k="gunluk"><span>Kiralamanın yapıldığı ay</span>
          <select name="kira_ay"<?= $inv('kira_ay') ?>>
            <?php foreach (Calculator::AYLAR as $i => $ad): ?><option value="<?= $i + 1 ?>" <?= (string) ($i + 1) === $in['kira_ay'] ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
          </select>
          <small>Günlük sınır bu ayın gün sayısıyla bulunur.</small></label>
      </div>
      <label class="fld"><span>KDV oranı</span>
        <span class="input-suffix"><input type="text" name="kdv_orani" inputmode="decimal" autocomplete="off" value="<?= e($in['kdv_orani']) ?>" placeholder="20"<?= $inv('kdv_orani') ?>><b>%</b></span></label>
      <label class="check"><input type="checkbox" name="kdv_istisna" value="1" <?= $in['kdv_istisna'] === '1' ? 'checked' : '' ?>> KDV'yi indiremiyorum (banka, sigorta şirketi gibi KDV'den istisna işletme)</label>
    </fieldset>

    <fieldset class="bo-sec">
      <legend>2. Satın alınan araç: ÖTV, KDV ve amortisman</legend>
      <label class="fld"><span>Edinim tarihi</span>
        <input type="date" name="edinim" value="<?= e($in['edinim']) ?>"<?= $inv('edinim') ?>>
        <small>Sınır, aracın edinildiği yılın tutarıdır; ilk yıl kıst amortisman edinim ayına göre ayrılır.</small></label>
      <?= $money('maliyet', 'Maliyet bedeli (ÖTV ve KDV hariç)', 'Örn. 1.000.000,00') ?>
      <div class="fld-row">
        <?= $money('otv', 'Ödenen ÖTV') ?>
        <?= $money('kdv', 'Ödenen KDV') ?>
      </div>
      <fieldset>
        <legend id="bo-vergi-lbl">ÖTV ve KDV</legend>
        <div class="seg" role="radiogroup" aria-labelledby="bo-vergi-lbl">
          <label><input type="radio" name="vergi" value="maliyet" <?= $in['vergi'] === 'maliyet' ? 'checked' : '' ?>><span>Maliyete eklenir</span></label>
          <label><input type="radio" name="vergi" value="gider" <?= $in['vergi'] === 'gider' ? 'checked' : '' ?>><span>Gider yazılır</span></label>
        </div>
      </fieldset>
      <label class="check"><input type="checkbox" name="ikinci_el" value="1" <?= $in['ikinci_el'] === '1' ? 'checked' : '' ?>> Araç ikinci el alındı</label>
      <div class="fld-row mt-3">
        <label class="fld"><span>Faydalı ömür (yıl)</span>
          <input type="text" name="omur" inputmode="numeric" autocomplete="off" value="<?= e($in['omur']) ?>" placeholder="5"<?= $inv('omur') ?>>
          <small>Otomobiller 5 yıl (%20).</small></label>
        <fieldset>
          <legend id="bo-yontem-lbl">Amortisman yöntemi</legend>
          <div class="seg" role="radiogroup" aria-labelledby="bo-yontem-lbl">
            <label><input type="radio" name="yontem" value="normal" <?= $in['yontem'] === 'normal' ? 'checked' : '' ?>><span>Normal</span></label>
            <label><input type="radio" name="yontem" value="azalan" <?= $in['yontem'] === 'azalan' ? 'checked' : '' ?>><span>Azalan bakiyeler</span></label>
          </div>
        </fieldset>
      </div>
    </fieldset>

    <fieldset class="bo-sec">
      <legend>3. Cari giderler (hesap dönemi toplamı, KDV hariç)</legend>
      <div class="fld-row">
        <?= $money('yakit', 'Yakıt') ?>
        <?= $money('bakim', 'Bakım ve onarım') ?>
      </div>
      <div class="fld-row">
        <?= $money('sigorta', 'Sigorta ve kasko') ?>
        <?= $money('otopark', 'Otopark') ?>
      </div>
      <div class="fld-row">
        <?= $money('otoyol', 'Köprü ve otoyol geçişleri') ?>
        <?= $money('faiz', 'Kredi faizi', '0,00', 'Edinim yılından sonraki yıllara ait, gider yazılan faiz.') ?>
      </div>
      <div class="fld-row">
        <?= $money('diger', 'Diğer cari giderler', '0,00', 'Lastik, yıkama, muayene gibi.') ?>
        <?= $money('mtv', 'Motorlu taşıtlar vergisi', '0,00', 'Kiraya verilen (rent a car) araç dışında tamamı kanunen kabul edilmeyen gider.') ?>
      </div>
    </fieldset>
    <button class="btn btn-primary btn-block" type="submit">Gider kısıtlamasını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Gider yazılabilir toplam (<span data-o-yil><?= $hy ?></span>)</span><b data-o="ozetGider"><?= $v ? $M($v['ozet']['toplam']['gider']) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="bo-ozet">
        <caption class="sr-only">Hesap dönemi özeti</caption>
        <thead><tr><th scope="col">Kalem</th><th scope="col" class="r">Gider yazılabilir</th><th scope="col" class="r">KKEG</th></tr></thead>
        <tbody>
          <?php foreach ($ozetSatir as $key => $ad): ?>
          <tr><td><?= e($ad) ?></td><td class="r" data-o="oz-<?= $key ?>-gider"><?= $v ? $M($v['ozet'][$key]['gider']) : '—' ?></td><td class="r" data-o="oz-<?= $key ?>-kkeg"><?= $v ? $M($v['ozet'][$key]['kkeg']) : '—' ?></td></tr>
          <?php endforeach; ?>
          <tr class="total"><td>Toplam</td><td class="r" data-o="oz-toplam-gider"><?= $v ? $M($v['ozet']['toplam']['gider']) : '—' ?></td><td class="r" data-o="oz-toplam-kkeg"><?= $v ? $M($v['ozet']['toplam']['kkeg']) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>

    <div data-sec="kira"<?= $k ? '' : ' hidden' ?>>
      <h3 class="bo-h">Kiralama</h3>
      <table class="tbl">
        <caption class="sr-only">Kira gideri kısıtlaması</caption>
        <tbody>
          <tr><td>Toplam kira (<span data-o="kiraBirim"><?= $k && $in['kdv_istisna'] === '1' ? 'KDV dahil' : 'KDV hariç' ?></span>)</td><td class="r" data-o="kiraToplam"><?= $k ? $M($k['toplam']) : '—' ?></td></tr>
          <tr><td>Sınır hesabı</td><td class="r" data-o="kiraSinirAcik"><?= $k ? e($muaf ? 'Uygulanmaz' : $kiraAcik($k)) : '—' ?></td></tr>
          <tr class="total"><td>Gider yazılabilir kira</td><td class="r" data-o="kiraGider"><?= $k ? $M($k['gider']) : '—' ?></td></tr>
          <tr><td>Sınırı aşan kira</td><td class="r" data-o="kiraAsan"><?= $k ? $M($k['asan']) : '—' ?></td></tr>
          <tr><td>İndirilebilir KDV</td><td class="r" data-o="kiraIndKdv"><?= $k ? $M($k['indKdv']) : '—' ?></td></tr>
          <tr><td>İndirilemeyen KDV (aşan kısmın)</td><td class="r" data-o="kiraKdvKkeg"><?= $k ? $M($k['kdvKkeg']) : '—' ?></td></tr>
          <tr class="total"><td>Kanunen kabul edilmeyen gider</td><td class="r" data-o="kiraKkeg"><?= $k ? $M($k['kkeg']) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>

    <div data-sec="amort"<?= $a ? '' : ' hidden' ?>>
      <h3 class="bo-h">ÖTV, KDV ve amortisman</h3>
      <table class="tbl">
        <caption class="sr-only">Amortisman gider kısıtlaması</caption>
        <tbody>
          <tr><td>Amortismana tabi tutar</td><td class="r" data-o="amEsas"><?= $a ? $M($a['esas']) : '—' ?></td></tr>
          <tr><td>Uygulanan sınır (edinim yılı <span data-o="amYil"><?= $a ? (int) $a['edinimYili'] : '' ?></span>)</td><td class="r" data-o="amSinir"><?= $a ? ($muaf ? 'Uygulanmaz' : $M($a['sinirTutar'])) : '—' ?></td></tr>
          <tr class="total"><td>Gider yazılabilir amortismana esas tutar</td><td class="r" data-o="amSinirEsas"><?= $a ? $M($a['sinirEsas']) : '—' ?></td></tr>
          <tr><td>Amortisman oranı</td><td class="r" data-o="amOran"><?= $a ? e('%' . Num::format($a['oran'])) : '—' ?></td></tr>
          <tr><td>ÖTV ve KDV toplamı</td><td class="r" data-o="amVergi"><?= $a ? $M($a['vergiTop']) : '—' ?></td></tr>
          <tr><td>ÖTV ve KDV: gider yazılabilir</td><td class="r" data-o="amVergiGider"><?= $a ? ($a['maliyeteEkle'] ? 'Maliyete eklendi' : $M($a['vergiGider'])) : '—' ?></td></tr>
          <tr><td>ÖTV ve KDV: kanunen kabul edilmeyen</td><td class="r" data-o="amVergiKkeg"><?= $a ? ($a['maliyeteEkle'] ? 'Maliyete eklendi' : $M($a['vergiKkeg'])) : '—' ?></td></tr>
        </tbody>
      </table>
      <div class="table-wrap">
        <table class="tbl" id="bo-plan">
          <caption class="sr-only">Yıllara göre amortisman</caption>
          <thead><tr><th scope="col">Yıl</th><th scope="col" class="r">Ayrılan amortisman</th><th scope="col" class="r">Gider yazılabilir</th><th scope="col" class="r">KKEG</th></tr></thead>
          <tbody data-o-plan>
            <?php foreach ($a['rows'] ?? [] as $r): ?>
            <tr><td><?= (int) $r['yil'] ?></td><td class="r"><?= $M($r['amortisman']) ?></td><td class="r"><?= $M($r['gider']) ?></td><td class="r"><?= $M($r['kkeg']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot><tr class="total"><td>Toplam</td><td class="r" data-o="amTopA"><?= $a ? $M($a['toplamAmortisman']) : '—' ?></td><td class="r" data-o="amTopG"><?= $a ? $M($a['toplamGider']) : '—' ?></td><td class="r" data-o="amTopK"><?= $a ? $M($a['toplamKkeg']) : '—' ?></td></tr></tfoot>
        </table>
      </div>
    </div>

    <div data-sec="cari"<?= $c ? '' : ' hidden' ?>>
      <h3 class="bo-h">Cari giderler</h3>
      <table class="tbl">
        <caption class="sr-only">Cari gider kısıtlaması</caption>
        <thead><tr><th scope="col">Gider</th><th scope="col" class="r">Tutar</th><th scope="col" class="r">Gider yazılabilir</th><th scope="col" class="r">KKEG</th></tr></thead>
        <tbody>
          <?php foreach (Calculator::CARI as $key => $ad): $x = $c['satirlar'][$key] ?? null; ?>
          <tr><td><?= e($ad) ?></td><td class="r" data-o="c-<?= $key ?>-tutar"><?= $x ? $M($x['tutar']) : '—' ?></td><td class="r" data-o="c-<?= $key ?>-gider"><?= $x ? $M($x['gider']) : '—' ?></td><td class="r" data-o="c-<?= $key ?>-kkeg"><?= $x ? $M($x['kkeg']) : '—' ?></td></tr>
          <?php endforeach; ?>
          <tr class="total"><td>Toplam</td><td class="r" data-o="c-tutar"><?= $c ? $M($c['tutar']) : '—' ?></td><td class="r" data-o="c-gider"><?= $c ? $M($c['gider']) : '—' ?></td><td class="r" data-o="c-kkeg"><?= $c ? $M($c['kkeg']) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>

    <ul class="result-note" data-o-notlar <?= $v && $v['notlar'] ? '' : 'hidden' ?>>
      <?php foreach ($v['notlar'] ?? [] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#bo-ozet">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o-param><?= e($paramNot($hy, $s, $oran)) ?></p>
    <p class="result-note">Serbest meslek kazancında KKEG kavramı yoktur; sınırı aşan tutar gider yazılmaz. Finansal kiralama ile edinilen araçlarda aylık kira sınırı uygulanmaz. Beyan öncesi kayıtlarınızla karşılaştırın.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="bo-params"><?= json_encode(['sinirlar' => $table, 'yillar' => $yillar, 'oran' => $oran, 'azalanAzami' => \App\Tools\Amortisman\Calculator::azalanAzamiOran()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('binekoto') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/binekoto.js')) ?>" defer></script>
<?php $this->end(); ?>
