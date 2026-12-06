<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Asgarikv\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
// İşaretli tutar: indirim satırları "−" (U+2212); kuruşa yuvarlanmış sıfır işaretsiz. JS'deki S() ile aynı.
$sgn = static function (float $n, bool $deduct = false): string {
    $r = Num::round2($n) * ($deduct ? -1 : 1);
    return ($r < 0 ? '−' : '') . tl(abs($r)) . ' TL';
};
$out = static fn (string $k, bool $ded = false): string => $v ? $sgn((float) $v[$k], $ded) : '—';
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="asgarikv-hata"' : '';
$fmt = static fn (float $n): string => Num::format($n);
$paramNot = static fn (array $p): string => $p['yil'] . ' hesap dönemi: asgari kurumlar vergisi %' . $fmt($p['asgari']) . ', genel oran %' . $fmt($p['genel'])
    . ', %' . $fmt($p['finans']) . ' oranlı kurumlar, ihracat ' . $fmt($p['ihracat']) . ' puan ve üretim ' . $fmt($p['uretim']) . ' puan indirim (kurumlar vergisi aracının parametreleri).' . ($p['uretimNot'] ?? '');
$kapsam = $in['kapsam'];
$vergiAd = $kapsam === 'gecici' ? 'geçici vergi' : 'kurumlar vergisi';
$acik = static fn (array $names): bool => (bool) array_filter($names, static fn (string $k): bool => ($in[$k] ?? '') !== '' || in_array($k, (array) $hataAlan, true));
?>
<div class="tool-layout arac-asgarikv" data-asgarikv>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <div class="fld-row">
      <label class="fld"><span>Hesap dönemi</span>
        <select name="yil">
          <?php foreach ($yillar as $y): ?><option value="<?= (int) $y ?>"<?= $y === $in['yil'] ? ' selected' : '' ?>><?= (int) $y ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="fld" data-only-gecici<?= $kapsam === 'gecici' ? '' : ' hidden' ?>><span>Geçici vergi dönemi</span>
        <select name="gecici_donem">
          <?php foreach (Calculator::DONEMLER as $no => $ad): ?><option value="<?= $no ?>"<?= $no === $in['gecici_donem'] ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <?php if ($hata): ?><div class="alert alert-error" id="asgarikv-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="asgarikv-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="akv-kapsam-lbl">Kontrol</legend>
      <div class="seg" role="radiogroup" aria-labelledby="akv-kapsam-lbl">
        <label><input type="radio" name="kapsam" value="yillik"<?= $kapsam === 'yillik' ? ' checked' : '' ?>><span>Yıllık beyan</span></label>
        <label><input type="radio" name="kapsam" value="gecici"<?= $kapsam === 'gecici' ? ' checked' : '' ?>><span>Geçici vergi dönemi</span></label>
      </div>
      <small>Geçici vergide tutarları dönem başından itibaren kümülatif girin (KVK md. 32/C-4).</small>
    </fieldset>
    <fieldset>
      <legend id="akv-sonuc-lbl">Ticari bilanço sonucu</legend>
      <div class="seg" role="radiogroup" aria-labelledby="akv-sonuc-lbl">
        <label><input type="radio" name="sonuc_turu" value="kar"<?= $in['sonuc_turu'] === 'kar' ? ' checked' : '' ?>><span>Kâr</span></label>
        <label><input type="radio" name="sonuc_turu" value="zarar"<?= $in['sonuc_turu'] === 'zarar' ? ' checked' : '' ?>><span>Zarar</span></label>
      </div>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Ticari bilanço kârı / zararı</span>
        <span class="input-suffix"><input type="text" name="ticari" inputmode="decimal" autocomplete="off" value="<?= e($in['ticari']) ?>" placeholder="Örn. 20.000.000,00"<?= $inv('ticari') ?>><b>TL</b></span></label>
      <label class="fld"><span>Kanunen kabul edilmeyen giderler</span>
        <span class="input-suffix"><input type="text" name="kkeg" inputmode="decimal" autocomplete="off" value="<?= e($in['kkeg']) ?>" placeholder="0,00"<?= $inv('kkeg') ?>><b>TL</b></span></label>
    </div>
    <label class="fld"><span>Asgari matrahtan da düşülen istisna ve indirimler</span>
      <span class="input-suffix"><input type="text" name="istisna_asgari" inputmode="decimal" autocomplete="off" value="<?= e($in['istisna_asgari']) ?>" placeholder="0,00"<?= $inv('istisna_asgari') ?>><b>TL</b></span>
      <small>KVK 32/C-2'de sayılanlar: yurt içi iştirak kazancı, emisyon primi, teknoloji geliştirme bölgesi ve serbest bölge kazançları, Türk Uluslararası Gemi Siciline kayıtlı gemi kazançları, Ar-Ge ve tasarım indirimi, girişim sermayesi fonu ve korumalı işyeri indirimleri vb.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Geçmiş yıl zararları</span>
        <span class="input-suffix"><input type="text" name="gecmis_zarar" inputmode="decimal" autocomplete="off" value="<?= e($in['gecmis_zarar']) ?>" placeholder="0,00"<?= $inv('gecmis_zarar') ?>><b>TL</b></span>
        <small>Beş yıllık süresi dolmamış zararlar toplamı.</small></label>
      <label class="fld"><span>Asgari matrahtan düşülemeyen istisna ve indirimler</span>
        <span class="input-suffix"><input type="text" name="istisna_diger" inputmode="decimal" autocomplete="off" value="<?= e($in['istisna_diger']) ?>" placeholder="0,00"<?= $inv('istisna_diger') ?>><b>TL</b></span>
        <small>Bağış ve sponsorluk, yatırım indirimi, nakdi sermaye artışı indirimi, yurt dışı şube ve inşaat kazançları vb.</small></label>
    </div>
    <label class="fld"><span>Kurum türü</span>
      <select name="kurum">
        <option value="genel"<?= $in['kurum'] === 'genel' ? ' selected' : '' ?>>Genel (%<?= e($fmt($p['genel'])) ?>)</option>
        <option value="finans"<?= $in['kurum'] === 'finans' ? ' selected' : '' ?>>Finansal kurum (%<?= e($fmt($p['finans'])) ?>)</option>
        <option value="yid"<?= $in['kurum'] === 'yid' ? ' selected' : '' ?>>YİD / KÖİ, tasarruf finansmanı (%<?= e($fmt($p['finans'])) ?>)</option>
      </select>
    </label>
    <details class="adv"<?= $acik(['ihracat', 'uretim']) ? ' open' : '' ?>>
      <summary>İndirimli oranlar (alınmayan vergi)</summary>
      <div class="fld-row mt-3">
        <label class="fld"><span>Matrahtaki ihracat kazancı (<span data-o-ip><?= e($fmt($p['ihracat'])) ?></span> puan)</span>
          <span class="input-suffix"><input type="text" name="ihracat" inputmode="decimal" autocomplete="off" value="<?= e($in['ihracat']) ?>" placeholder="0,00"<?= $inv('ihracat') ?>><b>TL</b></span></label>
        <label class="fld"><span>Matrahtaki üretim kazancı (<span data-o-up><?= e($fmt($p['uretim'])) ?></span> puan)</span>
          <span class="input-suffix"><input type="text" name="uretim" inputmode="decimal" autocomplete="off" value="<?= e($in['uretim']) ?>" placeholder="0,00"<?= $inv('uretim') ?>><b>TL</b></span></label>
      </div>
      <small class="muted">Pay = matrah × (kazanç ÷ ticari bilanço kârı). 2027'den itibaren üretim kazancına 12,5 puan indirim uygulanır, ihraç edilen ürünlerin kazancı üretim alanına yazılır; %30 oranlı kurumlarda üretim kazancı hesaplanmaz. İndirimli oran nedeniyle alınmayan vergi asgari kurumlar vergisinden de düşülür (KVK 32/C-3). Halka arz indirimi (2 puan, md. 32/6) için <a href="<?= e(path('/araclar/kurumlar-vergisi-hesaplama')) ?>">kurumlar vergisi aracını</a> kullanın.</small>
    </details>
    <input type="hidden" name="zarar_asgari" value="0">
    <label class="check mt-3"><input type="checkbox" name="zarar_asgari" value="1"<?= $in['zarar_asgari'] !== '0' ? ' checked' : '' ?>> Mahsup edilen geçmiş yıl zararını asgari matrahtan düş</label>
    <small class="muted arac-not">Danıştay 3. Daire 25.11.2025 tarihli, E.2024/5700 K.2025/4831 sayılı kararla tebliğin zararın düşülmemesine ilişkin kısımlarını iptal etti; GİB 2025 beyanname programı da zararı düşmektedir. İşareti kaldırırsanız tebliğ görüşü uygulanır.</small>
    <button class="btn btn-primary btn-block mt-4" type="submit">Asgari vergiyi kontrol et</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Asgari vergi nedeniyle eklenen fark</span><b data-o="fark"><?= $out('fark') ?></b></div>
    <p class="result-note" data-o="ozet"><?= $v ? e(Calculator::ozet($v, $kapsam)) : 'Tutarları girin; hesaplanan vergi ile asgari vergi karşılaştırılır.' ?></p>
    <table class="tbl" id="akv-sonuc">
      <caption class="sr-only">Asgari kurumlar vergisi karşılaştırması</caption>
      <tbody>
        <tr><td>Kurum kazancı (ticari sonuç + KKEG)</td><td class="r" data-o="kurumKazanci"><?= $out('kurumKazanci') ?></td></tr>
        <tr><td>Asgari matrahtan da düşülen istisnalar</td><td class="r" data-o="istisnaAsgari"><?= $out('istisnaAsgari', true) ?></td></tr>
        <tr><td>Mahsup edilen geçmiş yıl zararı</td><td class="r" data-o="gecmisZarar"><?= $out('gecmisZarar', true) ?></td></tr>
        <tr><td>Asgari matrahtan düşülemeyen istisnalar</td><td class="r" data-o="istisnaDiger"><?= $out('istisnaDiger', true) ?></td></tr>
        <tr class="total"><td>Matrah</td><td class="r" data-o="matrah"><?= $out('matrah') ?></td></tr>
        <tr><td>Hesaplanan <span data-o-vergi><?= e($vergiAd) ?></span> (alınmayan vergi düşülmüş)</td><td class="r" data-o="hesaplanan"><?= $out('hesaplanan') ?></td></tr>
        <tr><td>Asgari matrah</td><td class="r" data-o="asgariMatrah"><?= $out('asgariMatrah') ?></td></tr>
        <tr><td>Asgari vergi (%<?= e($fmt($p['asgari'])) ?>)</td><td class="r" data-o="asgariBrut"><?= $out('asgariBrut') ?></td></tr>
        <tr><td>İndirimli oran nedeniyle alınmayan vergi</td><td class="r" data-o="vazgecilen"><?= $out('vazgecilen', true) ?></td></tr>
        <tr class="total"><td>Asgari kurumlar vergisi</td><td class="r" data-o="asgariNet"><?= $out('asgariNet') ?></td></tr>
        <tr class="total"><td>Tahakkuk eden (büyük olan)</td><td class="r" data-o="tahakkuk"><?= $out('tahakkuk') ?></td></tr>
        <tr><td>Asgari vergiyi tetikleyen eşik matrah</td><td class="r" data-o="esik"><?= $out('esik') ?></td></tr>
        <tr><td>Matrahın eşiğe göre farkı (tampon)</td><td class="r" data-o="tampon"><?= $out('tampon') ?></td></tr>
        <tr><td>Efektif oran (tahakkuk ÷ kurum kazancı)</td><td class="r" data-o="efektif"><?= $v ? e('%' . tl($v['efektif'])) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#akv-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o-param><?= e($paramNot($p)) ?></p>
    <p class="result-note">Tampon, asgari matrahtan düşülemeyen ek indirimlerle matrahın ne kadar daha azalabileceğini gösterir (negatifse asgari vergi devrededir). Geçici vergi, stopaj mahsubu ve ödenecek tutar için <a href="<?= e(path('/araclar/kurumlar-vergisi-hesaplama')) ?>">kurumlar vergisi</a> ve <a href="<?= e(path('/araclar/gecici-vergi-hesaplama')) ?>">geçici vergi</a> araçlarını kullanın.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="asgarikv-js"><?= json_encode($paramlar, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('asgarikv') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/asgarikv.js')) ?>" defer></script>
<?php $this->end(); ?>
