<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$en = $sonuc && $sonuc['enErken'] !== null ? $sonuc['secenekler'][$sonuc['enErken']] : null;
$n0 = static fn (int $n): string => number_format($n, 0, ',', '.');
// Erişilebilirlik: sunucu hatasında hatalı alan (Calculator mesajına göre) işaretlenir ve hata mesajına bağlanır.
$okTarih = static fn (string $s): bool => (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
// İki alanı ilgilendiren hatalarda iki alan da işaretlenir (betikteki alan() ile aynı kurallar).
$hataAlan = match (true) {
    !$hata => null,
    str_starts_with($hata, 'Sigortalılık statüsünü') => 'statu',
    $hata === 'Cinsiyet seçin.' => 'cins',
    $hata === 'Doğum tarihini kontrol edin.' => 'dogum',
    str_starts_with($hata, 'Doğum tarihi ve ilk') => array_keys(array_filter(['dogum' => !$okTarih($in['dogum']), 'giris' => !$okTarih($in['giris'])])),
    str_starts_with($hata, 'İlk sigortalılık tarihi doğum') => ['dogum', 'giris'],
    str_starts_with($hata, 'İlk sigortalılık tarihi') => 'giris',
    str_starts_with($hata, 'Prim gün sayısını ve') => array_keys(array_filter(['prim' => !preg_match('/^\d{1,5}$/', $in['prim']), 'yillik' => !preg_match('/^\d{1,3}$/', $in['yillik'])])),
    str_starts_with($hata, 'Prim gün sayısı') => 'prim',
    str_starts_with($hata, 'Yılda çalışılacak') => 'yillik',
    str_starts_with($hata, 'Hesap tarihini') => 'tarih',
    default => null,
};
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="emeklilik-hata"' : '';
?>
<div class="tool-layout arac-emeklilik" data-emeklilik>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="emeklilik-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="emeklilik-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="emeklilik-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="emk-statu-lbl">Sigortalılık statüsü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="emk-statu-lbl"<?= $inv('statu') ?>>
        <?php foreach (['4a' => '4/a (SSK)', '4b' => '4/b (Bağ-Kur)', '4c' => '4/c (Emekli Sandığı)'] as $k => $l): ?>
          <label><input type="radio" name="statu" value="<?= $k ?>" <?= $in['statu'] === $k ? 'checked' : '' ?>><span><?= e($l) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <fieldset>
      <legend id="emk-cins-lbl">Cinsiyet</legend>
      <div class="seg" role="radiogroup" aria-labelledby="emk-cins-lbl"<?= $inv('cins') ?>>
        <label><input type="radio" name="cins" value="k" <?= $in['cins'] === 'k' ? 'checked' : '' ?>><span>Kadın</span></label>
        <label><input type="radio" name="cins" value="e" <?= $in['cins'] === 'e' ? 'checked' : '' ?>><span>Erkek</span></label>
      </div>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Doğum tarihi</span><input type="date" name="dogum" value="<?= e($in['dogum']) ?>" min="1920-01-01" aria-required="true"<?= $inv('dogum') ?>></label>
      <label class="fld"><span>İlk sigortalılık (işe giriş) tarihi</span><input type="date" name="giris" value="<?= e($in['giris']) ?>" min="1940-01-01" aria-required="true"<?= $inv('giris') ?>>
        <small>Hizmet dökümündeki ilk giriş tarihi.</small></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Bugüne kadarki prim günü</span>
        <input type="number" name="prim" min="0" max="20000" step="1" inputmode="numeric" value="<?= e($in['prim']) ?>" placeholder="Örn. 3600" aria-required="true"<?= $inv('prim') ?>>
        <small>Borçlanma ile eklenen günler dahil.</small></label>
      <label class="fld"><span>Yılda çalışılacak gün</span>
        <input type="number" name="yillik" min="1" max="360" step="1" inputmode="numeric" value="<?= e($in['yillik']) ?>"<?= $inv('yillik') ?>>
        <small>Kesintisiz çalışma: 360 gün.</small></label>
    </div>
    <details class="adv">
      <summary>Hesap tarihi</summary>
      <label class="fld mt-3"><span>Bu tarih itibarıyla hesapla</span><input type="date" name="tarih" value="<?= e($in['tarih']) ?>"<?= $inv('tarih') ?>>
        <small>Boş bırakılırsa bugünün tarihi kullanılır.</small></label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Emeklilik tarihini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>En erken tahmini emeklilik tarihi</span><b data-o="tarih"><?= $en ? e($en['tarihTr']) : '—' ?></b></div>
    <p class="muted emk-ozet" data-o="ozet"><?php if ($en): ?><?= e($en['ad']) ?> · <?= (int) $en['yasinda'] ?> yaşında<?= $en['saglandi'] ? ' · şartlar bu tarih itibarıyla sağlanıyor' : '' ?><?php elseif ($sonuc): ?>Dönem: <?= e($sonuc['donemAd']) ?><?php endif; ?></p>
    <div class="alert alert-warning" data-o="hesaplanamadi" <?= $sonuc && $sonuc['hesaplanamadi'] ? '' : 'hidden' ?>><?= e($sonuc['hesaplanamadi'] ?? '') ?></div>
    <div class="table-wrap" tabindex="0" aria-label="Emeklilik seçenekleri">
      <table class="tbl emk-tbl" id="emeklilik-sonuc">
        <caption class="sr-only">Emeklilik seçenekleri</caption>
        <thead><tr><th scope="col">Seçenek</th><th scope="col" class="r">Yaş</th><th scope="col" class="r">Sigortalılık</th><th scope="col" class="r">Prim günü</th><th scope="col" class="r">Tarih</th></tr></thead>
        <tbody data-rows>
          <?php foreach ($sonuc['secenekler'] ?? [] as $s): ?>
            <tr>
              <td><?= e($s['ad']) ?></td>
              <td class="r"><?= $s['yas'] === null ? 'Aranmaz' : (int) $s['yas'] ?><?php if ($s['yasTarih']): ?><small><?= e($s['yasTarih']) ?></small><?php endif; ?></td>
              <td class="r"><?= $s['sigortaYil'] === null ? 'Aranmaz' : (int) $s['sigortaYil'] . ' yıl' ?><?php if ($s['sigortaTarih']): ?><small><?= e($s['sigortaTarih']) ?></small><?php endif; ?></td>
              <td class="r"><?= e($n0($s['gun'])) ?><small><?= $s['eksik'] > 0 ? 'Eksik ' . e($n0($s['eksik'])) . ' · ' . e($s['gunTarih']) : 'Tamam' ?></small></td>
              <td class="r"><strong><?= e($s['tarihTr']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-o="notlar">
      <?php foreach ($sonuc['notlar'] ?? [] as $nt): ?><li><?= e($nt) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#emeklilik-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="alert alert-info">Sonuç tahminidir. Emeklilik tarihinizi SGK hizmet dökümünüzle (e-Devlet → SGK Tescil ve Hizmet Dökümü) doğrulayın; farklı statülerde geçen hizmetler, borçlanmalar ve yurt dışı süreleri sonucu değiştirebilir.</div>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="emeklilik-js"><?= json_encode(['BILGI' => ['4b' => App\Tools\Emeklilik\Calculator::once1999Bilgi('4b'), '4c' => App\Tools\Emeklilik\Calculator::once1999Bilgi('4c'), 'd2' => App\Tools\Emeklilik\Calculator::BILGI_1999_2008]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/tools/emeklilik.js')) ?>" defer></script>
<?php $this->end(); ?>
