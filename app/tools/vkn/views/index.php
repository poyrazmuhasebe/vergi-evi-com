<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$ok = $sonuc['gecerli'] ?? false;
$adimlar = $sonuc['adimlar'] ?? [];
?>
<div class="tool-layout vkn-tool" data-vkn data-no-share data-max="<?= (int) $max ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <fieldset>
      <legend>Kontrol türü</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="mod" value="tek" <?= $mod === 'tek' ? 'checked' : '' ?>><span>Tek numara</span></label>
        <label><input type="radio" name="mod" value="toplu" <?= $mod === 'toplu' ? 'checked' : '' ?>><span>Toplu kontrol</span></label>
      </div>
    </fieldset>
    <div data-pane="tek">
      <label class="fld"><span>Vergi kimlik numarası (VKN)</span>
        <input type="text" name="vkn" class="vkn-mono" inputmode="numeric" autocomplete="off" maxlength="20" value="<?= e($vknRaw) ?>" placeholder="Örn. 9876543217" aria-describedby="vkn-help"<?= $sonuc && !$ok ? ' aria-invalid="true"' : '' ?>>
        <small id="vkn-help">10 hane. Boşluk ve tire yok sayılır.</small>
      </label>
    </div>
    <div data-pane="toplu">
      <label class="fld"><span>VKN listesi</span>
        <textarea name="liste" class="code" rows="8" autocomplete="off" spellcheck="false" placeholder="Her satıra bir VKN yazın" aria-describedby="liste-help"><?= e($listeRaw) ?></textarea>
        <small id="liste-help">Her satıra bir numara (virgül veya noktalı virgülle de ayırabilirsiniz). En fazla <?= (int) $max ?> satır.</small>
      </label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Kontrol et</button>
    <p class="result-note mt-3">Bu araç yalnızca biçimsel doğrulama yapar: numaranın uzunluğunu ve kontrol basamağını denetler. Numaranın GİB'de kayıtlı, faal bir mükellefe ait olduğunu göstermez.</p>
  </form>

  <section class="tool-result">
    <div data-res="tek" <?= $mod === 'tek' ? '' : 'hidden' ?>>
      <div class="result-main" aria-live="polite"><span>Sonuç</span>
        <b class="vkn-durum <?= $sonuc ? ($ok ? 'vkn-ok' : 'vkn-err') : '' ?>" data-out="durum"><?php if ($sonuc): ?><?= icon($ok ? 'check' : 'alert') ?><?= $ok ? 'Geçerli VKN' : 'Geçersiz' ?><?php else: ?>—<?php endif; ?></b>
      </div>
      <p data-out="mesaj"><?= $sonuc ? e($sonuc['mesaj']) : 'Numarayı yazdığınızda sonuç burada görünür.' ?></p>
      <div class="table-wrap" data-steps-wrap <?= $adimlar ? '' : 'hidden' ?>>
        <table class="tbl" id="vkn-adim">
          <caption class="sr-only">Kontrol basamağı hesap adımları</caption>
          <thead><tr><th scope="col">Sıra</th><th scope="col" class="r">Rakam</th><th scope="col" class="r">x</th><th scope="col" class="r">2<sup>n</sup></th><th scope="col" class="r">p</th></tr></thead>
          <tbody data-steps>
            <?php foreach ($adimlar as $a): ?>
              <tr><td><?= (int) $a['sira'] ?></td><td class="r"><?= (int) $a['rakam'] ?></td><td class="r"><?= (int) $a['x'] ?></td><td class="r"><?= 2 ** (int) $a['us'] ?></td><td class="r"><?= (int) $a['p'] ?></td></tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot data-steps-foot>
            <?php if ($adimlar): $t = array_sum(array_column($adimlar, 'p')); ?>
              <tr class="total"><td colspan="4">Σp = <?= $t ?> · kontrol basamağı (10 − <?= $t % 10 ?>) mod 10</td><td class="r"><?= (int) $sonuc['beklenen'] ?></td></tr>
            <?php endif; ?>
          </tfoot>
        </table>
      </div>
    </div>
    <div data-res="toplu" <?= $mod === 'toplu' ? '' : 'hidden' ?>>
      <div class="result-main"><span>Toplu kontrol</span>
        <b data-out="ozet"><?= $toplu ? (int) $toplu['gecerli'] . ' geçerli / ' . (int) $toplu['gecersiz'] . ' geçersiz' : '—' ?></b>
      </div>
      <div class="alert alert-warning" data-out="kirp" <?= ($toplu['kirpildi'] ?? false) ? '' : 'hidden' ?>>Listede <?= (int) $max ?> satırdan fazlası var; yalnızca ilk <?= (int) $max ?> satır kontrol edildi.</div>
      <div class="table-wrap" tabindex="0" aria-label="Toplu kontrol sonucu">
        <table class="tbl" id="vkn-toplu">
          <caption class="sr-only">Toplu VKN kontrol sonucu</caption>
          <thead><tr><th scope="col">#</th><th scope="col">VKN</th><th scope="col">Sonuç</th><th scope="col">Açıklama</th></tr></thead>
          <tbody data-bulk>
            <?php foreach ($toplu['satirlar'] ?? [] as $i => $r): ?>
              <tr><td><?= $i + 1 ?></td><td class="vkn-mono"><?= e($r['vkn'] !== '' ? $r['vkn'] : $r['girdi']) ?></td><td class="<?= $r['gecerli'] ? 'vkn-ok' : 'vkn-err' ?>"><?= $r['gecerli'] ? 'Geçerli' : 'Geçersiz' ?></td><td><?= e($r['mesaj']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#vkn-toplu" data-res="toplu" <?= $mod === 'toplu' ? '' : 'hidden' ?>>Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv data-res="toplu" <?= $mod === 'toplu' ? '' : 'hidden' ?>><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Algoritma: her hane için x = (rakam + 10 − sıra) mod 10, p = x × 2<sup>10−sıra</sup> mod 9 (0 çıkarsa 9; x = 0 ise p = 0); son hane = (10 − Σp mod 10) mod 10. Mükellef sorgusu için GİB İnteraktif Vergi Dairesi kullanılır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/vkn.js')) ?>" defer></script>
<?php $this->end(); ?>
