<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$o = static fn (string $k): string => $sonuc ? tl($sonuc[$k]) . ' TL' : '—';
// Erişilebilirlik: sunucu hatasında hatalı alan (tool.php → $hataAlan) işaretlenir ve hata mesajına bağlanır.
$hataAlan ??= null;
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="emeklimaasi-hata"' : '';
$b4 = $in['statu'] === '4b';
$gun4b = number_format($p['gun4b'], 0, ',', '.');
?>
<div class="tool-layout arac-emeklimaasi" data-emeklimaasi data-ust="<?= e((string) $p['ust']) ?>" data-gun4b="<?= e((string) $p['gun4b']) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="emeklimaasi-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="emeklimaasi-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="emeklimaasi-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="emeklimaasi-statu-lbl">Sigortalılık statüsü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="emeklimaasi-statu-lbl"<?= $inv('statu') ?>>
        <label><input type="radio" name="statu" value="4a" <?= $in['statu'] === '4a' ? 'checked' : '' ?>><span>4/a (SSK)</span></label>
        <label><input type="radio" name="statu" value="4b" <?= $b4 ? 'checked' : '' ?>><span>4/b (Bağ-Kur)</span></label>
      </div>
      <small>4/b: esnaf, şirket ortağı, serbest meslek gibi kendi adına çalışanlar. Yalnız 2008 sonrası hizmet hesaplanır.</small>
    </fieldset>
    <label class="fld"><span>Toplam prim günü</span>
      <input type="number" name="gun" min="1" max="20000" step="1" inputmode="numeric" value="<?= e($in['gun']) ?>" placeholder="Örn. 7200" aria-required="true"<?= $inv('gun') ?>>
      <small>Emeklilik tarihindeki toplam prim ödeme gün sayısı.</small></label>
    <label class="fld"><span>Ortalama aylık brüt kazanç (güncellenmiş)</span>
      <span class="input-suffix"><input type="text" name="kazanc" inputmode="decimal" autocomplete="off" value="<?= e($in['kazanc']) ?>" placeholder="Örn. 45.000,00" aria-required="true"<?= $inv('kazanc') ?>><b>TL</b></span>
      <small>Çalışma süresince prime esas kazançlarınızın bugünkü değere güncellenmiş aylık ortalaması. 4/b'de prime esas kazanç, beyan ettiğiniz (çoğunlukla alt sınırdan) kazançtır.</small></label>
    <details class="adv">
      <summary>Bağlama oranı ve en düşük aylık</summary>
      <div class="fld-row mt-3">
        <label class="fld"><span>Her 360 gün için oran</span>
          <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" aria-required="true"<?= $inv('oran') ?>><b>%</b></span></label>
        <label class="fld"><span>En düşük emekli aylığı</span>
          <span class="input-suffix"><input type="text" name="taban" inputmode="decimal" autocomplete="off" value="<?= e($in['taban']) ?>" aria-required="true"<?= $inv('taban') ?>><b>TL</b></span>
          <small>Varsayılan: <?= e(tl($p['taban'])) ?>&nbsp;TL (<?= e($p['taban_donem']) ?>, 5510 ek md. 19). Uygulamamak için 0 girin.</small></label>
      </div>
      <small class="muted">Bağlama oranı üst sınırı %<?= e(str_replace('.', ',', (string) $p['ust'])) ?>. Varsayılan oran ve tutarlar mevzuat değiştiğinde güncellenir.</small>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Emekli maaşını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Tahmini aylık (en düşük aylık dahil)</span><b data-o="odenecek"><?= $o('odenecek') ?></b></div>
    <table class="tbl" id="emeklimaasi-sonuc">
      <caption class="sr-only">Emekli aylığı hesabı</caption>
      <tbody>
        <tr><td>Prim günü (yıl karşılığı)</td><td class="r" data-o="yil"><?= $sonuc ? e(tl($sonuc['yil'])) . ' yıl' : '—' ?></td></tr>
        <tr><td>Aylık bağlama oranı</td><td class="r" data-o="abo"><?= $sonuc ? '%' . e(tl($sonuc['abo'])) : '—' ?></td></tr>
        <tr><td>Formülle hesaplanan aylık</td><td class="r" data-o="aylik"><?= $o('aylik') ?></td></tr>
        <tr><td>En düşük aylığa tamamlama</td><td class="r" data-o="tamamlama"><?= $o('tamamlama') ?></td></tr>
        <tr class="total"><td>Tahmini ödenecek aylık</td><td class="r" data-o="odenecek2"><?= $o('odenecek') ?></td></tr>
        <tr data-gunsart-satir<?= $b4 ? '' : ' hidden' ?>><td>4/b prim günü şartı</td><td class="r" data-o="gunSarti"><?= $sonuc && $sonuc['gunSarti'] > 0 ? e(number_format($sonuc['gunSarti'], 0, ',', '.')) . ' gün' . ($sonuc['gunSartUyari'] > 0 ? ' (karşılanmıyor)' : ' (karşılanıyor)') : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-warning mt-4" data-gun-uyari<?= $sonuc && $sonuc['gunSartUyari'] > 0 ? '' : ' hidden' ?>>4/b'de yaşlılık aylığı için genel şart <?= e($gun4b) ?> prim günüdür (5510 md. 28); girdiğiniz gün bu şartın altında. İlk sigortalılık tarihiniz 2008 öncesiyse geçiş hükümlerine göre gereken gün farklı olabilir. Tutar, şart sağlandığında bağlanacak aylığın tahminidir.</div>
    <div class="alert alert-info mt-4" data-4b-not<?= $b4 ? '' : ' hidden' ?>><strong>4/b (Bağ-Kur) için:</strong> 2008 sonrası hizmette aylık 4/a ile aynı formülle hesaplanır. <strong>2008 öncesi Bağ-Kur hizmetiniz varsa bu sonuç eksiktir:</strong> aylık, 2008 öncesi süre için eski (1479 sayılı Kanun) kurallarıyla ve 2008 sonrası süre için bu formülle ayrı ayrı hesaplanıp gün oranında birleştirilir (5510 geçici md. 2); 2008 öncesi kısım kişisel basamak geçmişinize (31.12.1999'daki gelir basamağı, 2000–2008 arası basamaklar ve bekleme süreleri) ve SGK'nın tarihsel tablolarına dayandığı için araç bu kısmı hesaplamaz: e-Devlet'ten 4/b hizmet dökümünüzü alıp SGK'dan bu dökümle aylık ön hesabı isteyin. Aylık bağlanması için talep tarihinde genel sağlık sigortası dahil prim borcu bulunmamalıdır.</div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#emeklimaasi-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="alert alert-warning">Bu sonuç yalnızca ilk kez 2008 sonrası sigortalı olanların hizmeti için basitleştirilmiş bir tahmindir. 2008 öncesi hizmetler ayrı formüllerle hesaplanır; 2008 öncesi sigortalılığı olup o tarihte 3600 günü dolmamış olanlarda 2008 sonrası günlerin 3600'e tamamlanan kısmına her 360 gün için %3 uygulanır (5510 geçici md. 2). Kazançların güncellenmesi ve aylık artışları sonucu değiştirir. Kesin tutarı SGK tahsis işlemi belirler.</div>
    <p class="result-note">Formül: aylık = ortalama kazanç × min(%<?= e(str_replace('.', ',', (string) $p['ust'])) ?>, gün / 360 × oran). Hesaplanan aylık en düşük aylığın altındaysa fark tamamlanır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('emeklimaasi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/emeklimaasi.js')) ?>" defer></script>
<?php $this->end(); ?>
