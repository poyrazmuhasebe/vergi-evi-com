<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Ymmtasdik\Calculator as Y;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="ymm-hata"' : '';
$chk = static fn (bool $b): string => $b ? ' checked' : '';
$kip = $in['kip'];
$goster = static fn (string $kipler): string => in_array($kip, explode(' ', $kipler), true) ? '' : ' hidden';
$r = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$v = Y::veri();
$gruplu = [];
foreach ($v['kalemler'] as $k => [$l, $g, $b]) {
    $gruplu[$g][$k] = [$l, $b];
}
$p = Y::params();
$maktuTutar = [];
foreach ($p['ymm_maktu_kalemler'] as [$k, $t]) {
    $maktuTutar[$k] = (float) $t;
}
$iller = Y::iller();
$satir = static fn (string $etiket, string $o, ?float $deger, string $on = ''): string => '<tr><td>' . e($etiket) . '</td><td class="r" data-o="' . e($o) . '">'
    . ($deger === null ? '—' : e($on . tl($deger)) . ' TL') . '</td></tr>';
$json = static fn ($x): string => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
?>
<div class="tool-layout" data-ymmtasdik>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="ymm-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="ymm-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="ymm-kip-lbl">Hesap</legend>
      <div class="seg" role="radiogroup" aria-labelledby="ymm-kip-lbl">
        <?php foreach (Y::KIPLER as $k => $ad): ?><label><input type="radio" name="kip" value="<?= e($k) ?>"<?= $chk($kip === $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld" data-kip="tam kdv"<?= $goster('tam kdv') ?>><span data-o="matrahEtiket"><?= $kip === 'kdv' ? 'İade ve mahsup tutarı' : 'Önceki yılın net satışları' ?></span>
      <span class="input-suffix"><input type="text" name="matrah" inputmode="decimal" autocomplete="off" value="<?= e($in['matrah']) ?>" placeholder="Örn. 100.000.000"<?= $inv('matrah') ?>><b>TL</b></span>
      <small data-kip="tam"<?= $goster('tam') ?>>Gelir tablosundaki "C- Net Satışlar" (finans kurumlarında ve yıllara yaygın inşaatta Ek-3 Not 3'teki tanım).</small>
    </label>
    <div data-kip="tam"<?= $goster('tam') ?>>
      <fieldset>
        <legend id="ymm-muk-lbl">Mükellefiyet</legend>
        <div class="seg" role="radiogroup" aria-labelledby="ymm-muk-lbl">
          <?php foreach (Y::MUKELLEF as $k => $ad): ?><label><input type="radio" name="mukellef" value="<?= e($k) ?>"<?= $chk($in['mukellef'] === $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
        </div>
      </fieldset>
      <label class="fld"><span>Faaliyet ay sayısı (yıl içinde işe başlayanlar)</span>
        <input type="text" name="ay" inputmode="numeric" autocomplete="off" value="<?= e($in['ay']) ?>"<?= $inv('ay') ?>>
        <small>Tüm yıl için 12. Ay kesirleri tam sayılır (Not 11).</small>
      </label>
      <label class="check"><input type="checkbox" name="insaat" value="1"<?= $chk($in['insaat']) ?>> <span>İnşaat veya sanayi işletmesi (asgari tutar %<?= e(Num::format($p['ymm_insaat_sanayi_artis_orani'])) ?> artırılır)</span></label>
    </div>
    <div data-kip="kdv"<?= $goster('kdv') ?>>
      <label class="check"><input type="checkbox" name="sozlesmesiz" value="1"<?= $chk($in['sozlesmesiz']) ?>> <span>Yıllık denetleme ve tasdik sözleşmesi yok (+%<?= e(Num::format($p['ymm_kdv_sozlesmesiz_artis_orani'])) ?>)</span></label>
      <label class="check"><input type="checkbox" name="raporsuz" value="1"<?= $chk($in['raporsuz']) ?>> <span>Rapor tanzimi gerektirmeyen iade talebi (ücretin %<?= e(ekli(Num::format($p['ymm_kdv_raporsuz_orani']), 'si')) ?>)</span></label>
    </div>
    <div data-kip="maktu"<?= $goster('maktu') ?>>
      <label class="fld"><span>Hizmet kalemi (Ek-3)</span>
        <select name="kalem"<?= $inv('kalem') ?>>
          <?php foreach ($gruplu as $g => $rows): ?><optgroup label="<?= e($g) ?>">
            <?php foreach ($rows as $k => [$l, $b]): ?><option value="<?= e($k) ?>"<?= $in['kalem'] === $k ? ' selected' : '' ?>><?= e($l . ' — ' . tl($maktuTutar[$k] ?? 0) . ' ' . $b) ?></option><?php endforeach; ?>
          </optgroup><?php endforeach; ?>
        </select>
      </label>
      <label class="fld"><span>Miktar (adet, ay, saat ya da dilim)</span>
        <input type="text" name="adet" inputmode="decimal" autocomplete="off" value="<?= e($in['adet']) ?>"<?= $inv('adet') ?>>
      </label>
    </div>
    <details class="adv"<?= ($in['il_indirim'] !== '' && $in['il_indirim'] !== '0') || $in['nispi_indirim'] !== 'yok' || $in['hasilat'] || $in['gayrifaal'] ? ' open' : '' ?>>
      <summary>İndirimler (Ek-3 Not 12)</summary>
      <label class="fld mt-3"><span>İşletmenin bulunduğu il</span>
        <select name="il"<?= $inv('il') ?>>
          <option value="">Seçilmedi (il grubu indirimi yok)</option>
          <?php foreach ($iller as $il => $g): ?><option value="<?= e($il) ?>"<?= $in['il'] === $il ? ' selected' : '' ?>><?= e($il) ?> (<?= $g ?>. grup)</option><?php endforeach; ?>
        </select>
      </label>
      <label class="fld"><span>İl grubu indirimi (Not 12-B)</span>
        <span class="input-suffix"><input type="text" name="il_indirim" inputmode="decimal" autocomplete="off" value="<?= e($in['il_indirim']) ?>" placeholder="0"<?= $inv('il_indirim') ?>><b>%</b></span>
        <small>En çok: 1. grup %<?= e(Num::format((float) ($p['ymm_il_indirim_azami'][0][1] ?? 10))) ?> (Ankara, İstanbul, İzmir hariç), 2. grup %<?= e(Num::format((float) ($p['ymm_il_indirim_azami'][1][1] ?? 15))) ?>, 3. grup %<?= e(Num::format((float) ($p['ymm_il_indirim_azami'][2][1] ?? 20))) ?>, 4. grup %<?= e(Num::format((float) ($p['ymm_il_indirim_azami'][3][1] ?? 25))) ?>. Asgari ücrete de uygulanır.</small>
      </label>
      <label class="fld" data-kip="tam kdv"<?= $goster('tam kdv') ?>><span>Nispi ücret indirimi (yalnız nispi ücrete)</span>
        <select name="nispi_indirim"<?= $inv('nispi_indirim') ?>>
          <?php foreach (Y::NISPI as $k => $l): ?><option value="<?= e($k) ?>"<?= $in['nispi_indirim'] === $k ? ' selected' : '' ?>><?= e($l) ?><?php foreach ($p['ymm_nispi_indirim_oranlari'] as [$nk, $no]) { if ($nk === $k) { echo ' — %' . e(Num::format((float) $no)); } } ?></option><?php endforeach; ?>
        </select>
      </label>
      <div data-kip="tam kdv"<?= $goster('tam kdv') ?>>
        <label class="check"><input type="checkbox" name="hasilat" value="1"<?= $chk($in['hasilat']) ?>> <span>Not 12-A kapsamında (döviz alım-satımı, akaryakıt bayisi, ecza deposu, motorlu araç ticareti vb.): hasılatın %<?= e(ekli(Num::format($p['ymm_hasilat_esasi_orani']), 'si')) ?> alınır</span></label>
        <label class="check"><input type="checkbox" name="gayrifaal" value="1"<?= $chk($in['gayrifaal']) ?>> <span>Gayrifaal kurum (hasılat %<?= e(Num::format($p['ymm_hasilat_esasi_orani'])) ?>; taban asgarinin %<?= e(ekli(Num::format($p['ymm_gayrifaal_asgari_orani']), 'si')) ?>)</span></label>
      </div>
    </details>
    <label class="check mt-3"><input type="checkbox" name="stopaj" value="1"<?= $chk($in['stopaj']) ?>> <span>Müşteri stopaj (tevkifat) yapıyor</span></label>
    <button class="btn btn-primary btn-block mt-4" type="submit">Tasdik ücretini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Asgari ücret (KDV dahil)</span><b data-o="ucret"><?= $r ? e($tlx($r['ucret'])) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="ymm-sonuc">
        <caption class="sr-only">YMM tasdik ücreti hesap dökümü</caption>
        <tbody>
          <?= $satir('Ücrete esas tutar', 'esas_matrah', $r['esas_matrah'] ?? null) ?>
          <?= $satir('Nispi ücret (dilimlerden)', 'nispi_ham', $r['nispi_ham'] ?? null) ?>
          <?= $satir('Gelir vergisi tasdiki indirimi', 'gv_indirimi', $r['gv_indirimi'] ?? null, '−') ?>
          <?= $satir('Asgari ücret', 'asgari', $r['asgari'] ?? null) ?>
          <?= $satir('Maktu tutar (birim × miktar)', 'maktu_tutar', $r['maktu_tutar'] ?? null) ?>
          <?= $satir('İl grubu indirimi (nispi / maktu)', 'il_indirimi', $r ? ($kip === 'maktu' ? $r['maktu_il_indirimi'] : $r['il_indirim_nispi']) : null, '−') ?>
          <?= $satir('Nispi ücret indirimi (a/b/c)', 'nispi_indirim_tutari', $r['nispi_indirim_tutari'] ?? null, '−') ?>
          <?= $satir('Taban (Not 12)', 'asgari_taban', $r['asgari_taban'] ?? null) ?>
          <?= $satir('Tarife ücreti', 'tarife_ucreti', $r['tarife_ucreti'] ?? null) ?>
          <?= $satir('Sözleşmesizlik artışı', 'sozlesmesiz_artis', $r['sozlesmesiz_artis'] ?? null, '+') ?>
          <?= $satir('Rapor tanzimi gerektirmeyen iade indirimi', 'raporsuz_indirimi', $r['raporsuz_indirimi'] ?? null, '−') ?>
          <?= $satir('Kıst indirimi (Not 11)', 'kist_indirimi', $r['kist_indirimi'] ?? null, '−') ?>
          <tr class="total"><td>Asgari ücret (KDV dahil)</td><td class="r" data-o="ucret2"><?= $r ? e($tlx($r['ucret'])) : '—' ?></td></tr>
          <?= $satir('KDV hariç ücret', 'kdv_haric', $r['kdv_haric'] ?? null) ?>
          <?= $satir('KDV', 'kdv', $r['kdv'] ?? null) ?>
          <?= $satir('Gelir vergisi stopajı', 'stopaj', $r['stopaj'] ?? null) ?>
          <?= $satir('Meslek mensubuna ödenecek', 'tahsil', $r['tahsil'] ?? null) ?>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#ymm-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Bilgilendirme amaçlıdır. 2026 YMM asgari ücret tarifesi (RG 17.12.2025/33110, Ek-3); tutarlar KDV dahildir. <?= e(Y::parametreNotu()) ?>.</p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap<?= $dokum ? '' : ' hidden' ?>>
  <h2>Dilim dökümü</h2>
  <div class="table-wrap" tabindex="0" aria-label="Dilim dökümü, yatay kaydırılabilir">
    <table class="tbl" id="ymm-dokum">
      <thead><tr><th scope="col">Dilim</th><th scope="col" class="r">Oran</th><th scope="col" class="r">Dilime düşen tutar</th><th scope="col" class="r">Ücret</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($dokum as $d): ?><tr><td><?= e($d['ust'] === null ? tl($d['alt'], 0) . ' TL üzeri' : tl($d['alt'], 0) . ' – ' . tl($d['ust'], 0) . ' TL') ?></td><td class="r">%<?= e(Num::format($d['oran'], 4)) ?></td><td class="r"><?= e(tl($d['tutar'])) ?></td><td class="r"><?= e(tl($d['ucret'])) ?></td></tr><?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= $json(App\Core\Tax::clientParams(Y::parametreAnahtarlari())) ?></script>
<script type="application/json" id="ymmtasdik-data"><?= $json(['iller' => $iller, 'buyukUc' => Y::BUYUK_UC, 'kalemler' => $v['kalemler'], 'varsayilan' => Y::tabloVarsayilan(),
    'skaler' => Y::SKALER, 'kdv' => Y::kdvOrani(), 'stopaj' => Y::stopajOrani(), 'nispi' => array_keys(Y::NISPI)]) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('ymmtasdik') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/ymmtasdik.js')) ?>" defer></script>
<?php $this->end(); ?>
