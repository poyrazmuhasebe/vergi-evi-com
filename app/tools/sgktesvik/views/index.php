<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$o = static fn (string $k): string => $sonuc ? tl($sonuc[$k]) : '—';
$pct = static fn (float $v): string => '%' . str_replace('.', ',', (string) $v);
$n = static fn (float $v): string => str_replace('.', ',', (string) $v);
$bitisTr = date('d.m.Y', strtotime($p['destek_bitis']) ?: time());
$destekNotu = 'Asgari ücret desteği ' . $bitisTr . ' tarihinde sona erdi; süre uzatılırsa araç güncellenir.';
// Erişilebilirlik: sunucu hatasında hatalı alan (Calculator mesajına göre) işaretlenir ve hata mesajına bağlanır.
$nan = static fn (string $s): bool => ($x = App\Core\Num::parse($s)) !== null && is_nan($x);
$hataAlan = match (true) {
    !$hata => null,
    // İki alanı ilgilendiren hatalarda geçersiz olan(lar)ın hepsi işaretlenir (betikle aynı).
    str_starts_with($hata, 'Çalışan sayısını ve') => array_keys(array_filter(['kisi' => !preg_match('/^\d{1,6}$/', trim($in['kisi'])), 'gun' => !preg_match('/^\d{1,2}$/', trim($in['gun']))])),
    str_starts_with($hata, 'Sektörü seçin') => 'sektor',
    str_starts_with($hata, 'Çalışan sayısı') => 'kisi',
    str_starts_with($hata, 'Prim gün') => 'gun',
    str_starts_with($hata, 'Kişi başı') => 'brut',
    str_starts_with($hata, 'Teşvik puanı') => 'puan',
    str_starts_with($hata, 'Asgari ücret desteği') => 'dtutar',
    str_starts_with($hata, 'Tutar ve oranları') => array_keys(array_filter(['brut' => $nan($in['brut']), 'puan' => $nan($in['puan']), 'dtutar' => $in['destek'] && $nan($in['dtutar'])])),
    default => null,
};
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="sgktesvik-hata"' : '';
?>
<div class="tool-layout" data-sgktesvik data-asgari="<?= e((string) $p['asgari']) ?>" data-katsayi="<?= e((string) $p['katsayi']) ?>" data-isveren="<?= e((string) $p['isveren']) ?>" data-issizlik="<?= e((string) $p['issizlik']) ?>"
  data-puan-imalat="<?= e((string) $p['puanImalat']) ?>" data-puan-diger="<?= e((string) $p['puanDiger']) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="sgktesvik-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="sgktesvik-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="sgktesvik-hata-js" data-err hidden role="alert"></div>
    <?= donem_field() ?>
    <div class="fld-row">
      <label class="fld"><span>Çalışan sayısı</span>
        <input type="number" name="kisi" min="1" max="100000" step="1" inputmode="numeric" value="<?= e($in['kisi']) ?>" aria-required="true"<?= $inv('kisi') ?>></label>
      <label class="fld"><span>Prim günü (kişi başı)</span>
        <input type="number" name="gun" min="1" max="30" step="1" inputmode="numeric" value="<?= e($in['gun']) ?>" aria-required="true"<?= $inv('gun') ?>></label>
    </div>
    <label class="fld"><span>Kişi başı aylık brüt ücret (PEK)</span>
      <span class="input-suffix"><input type="text" name="brut" inputmode="decimal" autocomplete="off" value="<?= e($in['brut']) ?>" placeholder="<?= e(tl($p['asgari'])) ?>" aria-required="true"<?= $inv('brut') ?>><b>TL</b></span>
      <small>Prime esas kazanç; taban <?= e(tl($p['asgari'])) ?>&nbsp;TL, tavan <?= e(tl($p['asgari'] * $p['katsayi'])) ?>&nbsp;TL (30 gün için).</small></label>
    <fieldset>
      <legend id="sgktesvik-sektor-lbl">İşyerinin sektörü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="sgktesvik-sektor-lbl"<?= $inv('sektor') ?>>
        <label><input type="radio" name="sektor" value="diger" <?= $in['sektor'] === 'diger' ? 'checked' : '' ?>><span>İmalat dışı (<?= e($n($p['puanDiger'])) ?> puan)</span></label>
        <label><input type="radio" name="sektor" value="imalat" <?= $in['sektor'] === 'imalat' ? 'checked' : '' ?>><span>İmalat, NACE C (<?= e($n($p['puanImalat'])) ?> puan)</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Hazine prim indirimi (puan)</span>
      <span class="input-suffix"><input type="text" name="puan" inputmode="decimal" autocomplete="off" value="<?= e($in['puan']) ?>" placeholder="Boş: sektöre göre"<?= $inv('puan') ?>><b>puan</b></span>
      <small>Boş bırakılırsa 2026 için imalatta <?= e($n($p['puanImalat'])) ?>, diğer sektörlerde <?= e($n($p['puanDiger'])) ?> puan uygulanır (5510 md. 81/1-ı, SGK 2026/1 Genelgesi).</small></label>
    <label class="check"><input type="checkbox" name="destek" value="1" <?= $in['destek'] ? 'checked' : '' ?>> Asgari ücret desteğinden yararlanıyorum</label>
    <label class="fld"><span>Asgari ücret desteği (30 gün için, kişi başı)</span>
      <span class="input-suffix"><input type="text" name="dtutar" inputmode="decimal" autocomplete="off" value="<?= e($in['dtutar']) ?>"<?= $inv('dtutar') ?>><b>TL</b></span>
      <small>Varsayılan <?= e(tl($p['destek'])) ?>&nbsp;TL (<?= e($p['destek_donem']) ?>, günlük 42,33 TL × 30). Desteklenen gün sayısı, 2025'in aynı ayında günlük PEK'i 1.300 TL (TİS'li işyerinde 2.600 TL) ve altında bildirilenlerin gün sayısıyla sınırlıdır; bu sınır hesaba katılmaz. Destek <?= e($bitisTr) ?> tarihine kadar geçerlidir.</small></label>
    <button class="btn btn-primary btn-block" type="submit">Teşviki hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Aylık toplam teşvik tutarı</span><b data-o="toplamTesvik"><?= $sonuc ? $o('toplamTesvik') . ' TL' : '—' ?></b></div>
    <div class="alert alert-info" data-destek-not<?= $in['destek'] && $p['destek_bitti'] ? '' : ' hidden' ?>><?= e($destekNotu) ?></div>
    <div class="table-wrap" tabindex="0" aria-label="Teşvik hesabı">
      <table class="tbl" id="sgktesvik-sonuc">
        <caption class="sr-only">Teşvik hesabı</caption>
        <thead><tr><th scope="col">Kalem</th><th scope="col" class="r">Kişi başı</th><th scope="col" class="r">Toplam</th></tr></thead>
        <tbody>
          <tr><td>Prime esas kazanç</td><td class="r" data-o="pek"><?= $o('pek') ?></td><td class="r">—</td></tr>
          <tr><td>İşveren SGK (<?= e($pct($p['isveren'])) ?>) + işsizlik (<?= e($pct($p['issizlik'])) ?>)</td><td class="r" data-o="maliyet"><?= $o('maliyet') ?></td><td class="r" data-o="toplamMaliyet"><?= $o('toplamMaliyet') ?></td></tr>
          <tr><td>Hazine prim indirimi (<span data-o="puan"><?= $sonuc ? e($n($sonuc['puan'])) : '—' ?></span> puan)</td><td class="r" data-o="hazine"><?= $o('hazine') ?></td><td class="r" data-o="toplamHazine"><?= $o('toplamHazine') ?></td></tr>
          <tr><td>Asgari ücret desteği</td><td class="r" data-o="destek"><?= $o('destek') ?></td><td class="r" data-o="toplamDestek"><?= $o('toplamDestek') ?></td></tr>
          <tr class="total"><td>Teşvik sonrası işveren primi</td><td class="r" data-o="sonra"><?= $o('sonra') ?></td><td class="r" data-o="toplamSonra"><?= $o('toplamSonra') ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#sgktesvik-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($p['yil']) ?> parametreleri: işveren SGK <?= e($pct($p['isveren'])) ?>, işveren işsizlik <?= e($pct($p['issizlik'])) ?>, asgari ücret <?= e(tl($p['asgari'])) ?>&nbsp;TL, tavan katsayısı <?= e($n($p['katsayi'])) ?>. Teşviklerden yararlanma şartlarını (borç olmaması, bildirgelerin süresinde verilmesi vb.) SGK kayıtlarınızla kontrol edin.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['sgktesvik_asgari_destek', 'sgktesvik_destek_bitis']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('sgktesvik') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/sgktesvik.js')) ?>" defer></script>
<?php $this->end(); ?>
