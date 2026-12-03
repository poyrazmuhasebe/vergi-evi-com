<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$pct = static fn (float $v): string => str_replace('.', ',', rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'));
$cols = [
    'brut' => 'Brüt ücret', 'sgk' => 'SGK işçi', 'issizlik' => 'İşsizlik işçi', 'gvMatrah' => 'GV matrahı', 'kumulatif' => 'Kümülatif matrah',
    'hesGv' => 'Hesaplanan GV', 'gvIstisna' => 'Asgari ücret GV istisnası', 'gv' => 'Gelir vergisi', 'damga' => 'Damga vergisi',
    'net' => 'Net ücret', 'sgkIsveren' => 'İşveren SGK', 'issizlikIsveren' => 'İşveren işsizlik', 'maliyet' => 'İşveren maliyeti',
];
$r1 = $sonuc['rows'][0] ?? null;
$zk = $in['zk'] === '1';
$oz = $sonuc['ozet'] ?? null; // maaş zammı karşılaştırması (Zam::hesapla)
$zkAy = (int) $in['zk_ay'];
$ozv = static fn (string $k, string $ek = ' TL'): string => $oz ? tl($oz[$k]) . $ek : '—';
$zkEk = ['oran' => '%', 'tutar' => 'TL', 'brut' => 'TL'];
$t = $sonuc['toplam'] ?? null;
$v = static fn (?array $a, string $k): string => $a ? tl($a[$k]) . ' TL' : '—';
// Erişilebilirlik: sunucu hatasında hatalı alan işaretlenir ve hata mesajına bağlanır.
$hataAlan = $hataAlan ?? null;
// $hataAlan tek alan adı ya da iki alanı birden ilgilendiren hatalarda alan adı dizisidir.
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="maas-hata"' : '';
?>
<div class="tool-layout" data-maas>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="maas-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="maas-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="maas-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Aylık brüt ücret</span>
      <span class="input-suffix"><input type="text" name="brut" inputmode="decimal" autocomplete="off" value="<?= e($in['brut']) ?>" placeholder="Örn. 45.000,00" required<?= $inv('brut') ?>><b>TL</b></span>
      <small>Binlik ayırıcı nokta, ondalık virgül: 45.000,00</small>
    </label>
    <fieldset>
      <legend>İşveren SGK teşviki (5510 md. 81/ı)</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="tesvik" value="1" <?= $in['tesvik'] === '1' ? 'checked' : '' ?>><span>Teşvikli</span></label>
        <label><input type="radio" name="tesvik" value="0" <?= $in['tesvik'] === '0' ? 'checked' : '' ?>><span>Teşviksiz</span></label>
      </div>
    </fieldset>
    <details class="adv"<?= $in['zam_ay'] >= 2 ? ' open' : '' ?>>
      <summary>Yıl içi zam ve teşvik puanı</summary>
      <div class="fld-row mt-3">
        <label class="fld"><span>Zam ayı</span>
          <select name="zam_ay">
            <option value="0">Zam yok</option>
            <?php foreach (App\Tools\Maas\Bordro::AYLAR as $i => $ad): if ($i === 0) { continue; } ?>
              <option value="<?= $i + 1 ?>" <?= $in['zam_ay'] === $i + 1 ? 'selected' : '' ?>><?= e($ad) ?></option>
            <?php endforeach; ?>
          </select></label>
        <label class="fld"><span>Zamlı brüt ücret</span>
          <span class="input-suffix"><input type="text" name="zam_brut" inputmode="decimal" autocomplete="off" value="<?= e($in['zam_brut']) ?>" placeholder="Örn. 50.000,00"<?= $inv('zam_brut') ?>><b>TL</b></span></label>
      </div>
      <label class="fld"><span>Teşvik puanı</span>
        <span class="input-suffix"><input type="text" name="puan" inputmode="decimal" autocomplete="off" value="<?= e($in['puan']) ?>"<?= $inv('puan') ?>><b>puan</b></span>
        <small>İşveren SGK payından (%<?= e($pct($p['sgkIsveren'])) ?>) düşülür. 2026'da imalat sektöründe 5, imalat dışı sektörlerde 2 puan (SGK 2026/1 Genelgesi). Teşviksiz seçildiğinde dikkate alınmaz.</small></label>
    </details>
    <details class="adv"<?= $zk ? ' open' : '' ?> data-zk-blok>
      <summary>Maaş zammı: zamsız ve zamlı net karşılaştırması</summary>
      <label class="check mt-3"><input type="checkbox" name="zk" value="1" <?= $zk ? 'checked' : '' ?>><span>Zammı karşılaştır (brüt zam → yeni net ve net fark)</span></label>
      <fieldset>
        <legend id="maas-zk-tip-lbl">Zam nasıl girilecek?</legend>
        <div class="seg" role="radiogroup" aria-labelledby="maas-zk-tip-lbl"<?= $inv('zk_tip') ?>>
          <?php foreach (App\Tools\Maas\Zam::TIPLER as $k => $ad): ?>
            <label><input type="radio" name="zk_tip" value="<?= e($k) ?>" <?= $in['zk_tip'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <div class="fld-row">
        <label class="fld"><span>Zam (oran, tutar ya da zamlı brüt)</span>
          <span class="input-suffix"><input type="text" name="zk_deger" inputmode="decimal" autocomplete="off" value="<?= e($in['zk_deger']) ?>" placeholder="Örn. 10"<?= $inv('zk_deger') ?>><b data-zk-ek><?= e($zkEk[$in['zk_tip']] ?? '%') ?></b></span>
          <small>Oran seçiliyse yüzde (10 = %10), tutar seçiliyse brüte eklenecek TL, zamlı brüt seçiliyse yeni aylık brüt.</small></label>
        <label class="fld"><span>Zammın geçerli olduğu ay</span>
          <select name="zk_ay"<?= $inv('zk_ay') ?>>
            <?php foreach (App\Tools\Maas\Bordro::AYLAR as $i => $ad): ?>
              <option value="<?= $i + 1 ?>" <?= $zkAy === $i + 1 ? 'selected' : '' ?>><?= e($ad) ?></option>
            <?php endforeach; ?>
          </select></label>
      </div>
      <small class="muted">Karşılaştırma seçiliyken "Yıl içi zam" alanları kullanılmaz. Aynı yıl zamsız ve zamlı iki bordro hesaplanır.</small>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Net maaşı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Ocak ayı net ücret</span><b data-o="net"><?= $v($r1, 'net') ?></b></div>
    <div data-zk-sonuc<?= $oz ? '' : ' hidden' ?>>
      <div class="result-main mt-4"><span data-zk-baslik><?= e(App\Tools\Maas\Bordro::AYLAR[max(1, min(12, $zkAy)) - 1]) ?> ayındaki net artış</span><b data-z="netFark"><?= $ozv('netFark') ?></b></div>
      <div class="table-wrap">
        <table class="tbl" id="maas-zam">
          <caption class="sr-only">Maaş zammı karşılaştırması</caption>
          <tbody>
            <tr><td>Zamsız brüt</td><td class="r" data-z="brut"><?= $oz ? tl((float) App\Core\Num::parse($in['brut'])) . ' TL' : '—' ?></td></tr>
            <tr><td>Zamlı brüt</td><td class="r" data-z="yeniBrut"><?= $ozv('yeniBrut') ?></td></tr>
            <tr><td>Brüt zam oranı</td><td class="r" data-z="brutZamOrani"><?= $oz ? '%' . tl($oz['brutZamOrani']) : '—' ?></td></tr>
            <tr><td>Zam ayında zamsız net</td><td class="r" data-z="eskiNet"><?= $ozv('eskiNet') ?></td></tr>
            <tr><td>Zam ayında zamlı net</td><td class="r" data-z="yeniNet"><?= $ozv('yeniNet') ?></td></tr>
            <tr class="total"><td>Net fark (zam ayı)</td><td class="r" data-z="netFark2"><?= $ozv('netFark') ?></td></tr>
            <tr><td>Net zam oranı</td><td class="r" data-z="netZamOrani"><?= $oz ? '%' . tl($oz['netZamOrani']) : '—' ?></td></tr>
            <tr><td>Zammın vergi ve primlere giden kısmı</td><td class="r" data-z="kesintiFark"><?= $ozv('kesintiFark') ?></td></tr>
            <tr><td>İşveren maliyeti farkı (zam ayı)</td><td class="r" data-z="maliyetFark"><?= $ozv('maliyetFark') ?></td></tr>
            <tr><td>Yıllık toplam net fark</td><td class="r" data-z="yillikNetFark"><?= $ozv('yillikNetFark') ?></td></tr>
            <tr><td>Yıllık işveren maliyeti farkı</td><td class="r" data-z="yillikMaliyetFark"><?= $ozv('yillikMaliyetFark') ?></td></tr>
          </tbody>
        </table>
      </div>
      <p class="result-note">Net fark aydan aya değişir: gelir vergisi yıl başından biriken matraha uygulandığından üst dilime geçilen aylarda zamlı netin artışı küçülür. Aylık fark aşağıdaki karşılaştırma tablosundadır. Teşvik puanı yalnız işveren maliyetini etkiler.</p>
    </div>
    <table class="tbl" id="maas-ozet">
      <caption class="sr-only">Ocak ayı bordro özeti</caption>
      <tbody>
        <tr><td>Brüt ücret</td><td class="r" data-o="brut"><?= $v($r1, 'brut') ?></td></tr>
        <tr><td>SGK işçi payı (%<?= e($pct($p['sgkIsci'])) ?>)</td><td class="r" data-o="sgk"><?= $v($r1, 'sgk') ?></td></tr>
        <tr><td>İşsizlik sigortası işçi payı (%<?= e($pct($p['issizlikIsci'])) ?>)</td><td class="r" data-o="issizlik"><?= $v($r1, 'issizlik') ?></td></tr>
        <tr><td>Gelir vergisi (istisna sonrası)</td><td class="r" data-o="gv"><?= $v($r1, 'gv') ?></td></tr>
        <tr><td>Damga vergisi (istisna sonrası)</td><td class="r" data-o="damga"><?= $v($r1, 'damga') ?></td></tr>
        <tr class="total"><td>Net ücret</td><td class="r" data-o="net2"><?= $v($r1, 'net') ?></td></tr>
        <tr><td>İşveren maliyeti (aylık)</td><td class="r" data-o="maliyet"><?= $v($r1, 'maliyet') ?></td></tr>
        <tr><td>Yıllık toplam net</td><td class="r" data-t="net"><?= $v($t, 'net') ?></td></tr>
        <tr><td>Yıllık ortalama net</td><td class="r" data-t="ort"><?= $t ? tl($t['net'] / 12) . ' TL' : '—' ?></td></tr>
        <tr><td>Yıllık işveren maliyeti</td><td class="r" data-t="maliyet"><?= $v($t, 'maliyet') ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-warning mt-4" data-taban <?= $sonuc && App\Tools\Maas\Bordro::tabanAlti($sonuc['rows'], $p) ? '' : 'hidden' ?>><?= e(App\Tools\Maas\Bordro::tabanUyari($p)) ?></div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#maas-bordro">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($p['yil']) ?> parametreleri: brüt asgari ücret <?= tl($p['asgari']) ?>&nbsp;TL, SGK tavanı <?= tl($p['tavan']) ?>&nbsp;TL,
      SGK işçi %<?= e($pct($p['sgkIsci'])) ?>, işsizlik işçi %<?= e($pct($p['issizlikIsci'])) ?>, işveren SGK %<?= e($pct($p['sgkIsveren'])) ?>
      (teşvikle <?= e($pct($p['tesvikPuani'])) ?> puan indirim), işveren işsizlik %<?= e($pct($p['issizlikIsveren'])) ?>, damga binde <?= e($pct($p['damgaBinde'])) ?>.
      Gelir vergisi kümülatif matraha göre aydan aya artabilir; tam bir yıl aynı işverende çalışıldığı varsayılır.</p>
  </section>
</div>

<section class="plan-wrap" data-zk-wrap<?= $oz ? '' : ' hidden' ?>>
  <h2>Zamsız ve zamlı net karşılaştırması</h2>
  <div class="table-wrap" tabindex="0" aria-label="Zamsız ve zamlı net karşılaştırması, yatay kaydırılabilir">
    <table class="tbl" id="maas-zam-aylar">
      <thead><tr><th scope="col">Ay</th><th scope="col" class="r">Zamsız net</th><th scope="col" class="r">Zamlı net</th><th scope="col" class="r">Net fark</th></tr></thead>
      <tbody data-zk-plan>
        <?php foreach ($sonuc['karsilastirma'] ?? [] as $r): ?>
          <tr><td><?= e(App\Tools\Maas\Bordro::AYLAR[$r['ay'] - 1]) ?></td><td class="r"><?= tl($r['eskiNet']) ?></td><td class="r"><?= tl($r['yeniNet']) ?></td><td class="r"><?= tl($r['netFark']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?= $this->insert('tool:maas/tablo', ['id' => 'maas-bordro', 'cols' => $cols, 'rows' => $sonuc['rows'] ?? [], 'toplam' => $t, 'baslik' => '12 aylık bordro tablosu']) ?>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="maas-cols"><?= json_encode(array_map(null, array_keys($cols), array_values($cols)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= $this->insert('tool:maas/bordro-js') ?>
<?= App\Core\Formul\Arac::istemciBlogu('maas') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/maas.js')) ?>" defer></script>
<?php $this->end(); ?>
