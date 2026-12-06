<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
use App\Core\Num;
use App\Tools\Huzurhakki\Calculator;
use App\Tools\Maas\Bordro;

$r = $sonuc;
$v = static fn (string $k): string => $r ? e(Num::tl((float) $r[$k])) . ' TL' : '—';
$inv = static fn (string $n): string => $alan === $n ? ' aria-invalid="true" aria-describedby="huzurhakki-hata"' : '';
$sgkVar = $in['sgk'] === 'var';
$puanlar = Calculator::tesvikPuanlari();
?>
<div class="tool-layout" data-huzurhakki>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$alan ? ' aria-describedby="huzurhakki-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="huzurhakki-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="huzurhakki-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend>Girdiğiniz tutar</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="yon" value="brut" <?= $in['yon'] === 'brut' ? 'checked' : '' ?>><span>Brüt (brütten nete)</span></label>
        <label><input type="radio" name="yon" value="net" <?= $in['yon'] === 'net' ? 'checked' : '' ?>><span>Net (netten brüte)</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Huzur hakkı tutarı</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 50.000,00" aria-required="true"<?= $inv('tutar') ?>><b>TL</b></span>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Ödeme ayı</span>
        <select name="ay"<?= $inv('ay') ?>><?php foreach (Bordro::AYLAR as $i => $ad): ?><option value="<?= $i + 1 ?>" <?= $in['ay'] === $i + 1 ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?></select>
      </label>
      <label class="fld"><span>Önceki kümülatif GV matrahı</span>
        <span class="input-suffix"><input type="text" name="kum" inputmode="decimal" autocomplete="off" value="<?= e($in['kum']) ?>" placeholder="0"<?= $inv('kum') ?>><b>TL</b></span>
      </label>
    </div>
    <small class="muted hh-ipucu hh-ipucu-yukari">Bu yıl aynı şirketten daha önce aldığınız huzur hakkı ve ücretlerin gelir vergisi matrahları toplamı. İlk ödemede boş bırakın.</small>
    <label class="check"><input type="checkbox" name="istisna" value="1" <?= $in['istisna'] ? 'checked' : '' ?>> Asgari ücret gelir ve damga vergisi istisnası uygulansın</label>
    <small class="muted hh-ipucu">Aynı ay başka bir işverenden daha yüksek ücret alıyorsanız ya da aynı şirket bu ay ücretinizde istisnayı zaten uyguladıysa işareti kaldırın; istisna yalnız en yüksek ücrete bir kez uygulanır.</small>
    <fieldset>
      <legend>SGK primi</legend>
      <label class="check"><input type="radio" name="sgk" value="yok" <?= !$sgkVar ? 'checked' : '' ?>> Kesilmez (yalnız huzur hakkı alan, şirkette hizmet akdiyle çalışmayan üye)</label>
      <label class="check"><input type="radio" name="sgk" value="var" <?= $sgkVar ? 'checked' : '' ?>> Kesilir — kullanıcı tercihi (şirkette 4/a kapsamında hizmet akdiyle çalışan üye)</label>
      <small class="muted hh-ipucu">"Kesilmez" 5510 md. 4 ve SGK 2013/11 Genelgesi'ne dayanır. 4/a kapsamında çalışan üyenin huzur hakkı için SGK'nın yayımlanmış görüşü yoktur; "Kesilir"i yalnız işvereniniz prim kesiyorsa seçin ve sonucu teyit edin.</small>
    </fieldset>
    <div class="hh-grp" data-sgk-detay<?= $sgkVar ? '' : ' hidden' ?>>
      <label class="fld"><span>Aynı ay prime esas diğer kazanç (ücret)</span>
        <span class="input-suffix"><input type="text" name="diger" inputmode="decimal" autocomplete="off" value="<?= e($in['diger']) ?>" placeholder="0"<?= $inv('diger') ?>><b>TL</b></span>
        <small>SGK tavanından (<?= e(Num::tl($bp['tavan'])) ?>&nbsp;TL) düşülür; huzur hakkı yalnız kalan kısım kadar prime tabi olur.</small>
      </label>
      <fieldset>
        <legend>İşveren SGK payında Hazine teşviki (5510 md. 81/1-ı)</legend>
        <?php foreach (Calculator::TESVIK as $k => $ad): ?><label class="check"><input type="radio" name="tesvik" value="<?= e($k) ?>" <?= $in['tesvik'] === $k ? 'checked' : '' ?>> <?= e($ad) ?><?= isset($puanlar[$k]) ? ' — ' . e(Num::format($puanlar[$k])) . ' puan' : '' ?></label>
        <?php endforeach; ?>
        <small>Puanlar <?= e($bp['yil']) ?> yılında yürürlükte olanlardır; teşvik şartlarını (ör. prim borcu bulunmaması) işveren sağlamalıdır.</small>
      </fieldset>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o-ana-baslik><?= $in['yon'] === 'net' ? 'Brüt huzur hakkı' : 'Net huzur hakkı' ?></span><b data-o="ana"><?= $r ? $v($in['yon'] === 'net' ? 'brut' : 'net') : '—' ?></b></div>
    <table class="tbl" id="hh-sonuc">
      <caption class="sr-only">Huzur hakkı kesintileri</caption>
      <tbody>
        <tr><td>Brüt huzur hakkı</td><td class="r" data-o="brut"><?= $v('brut') ?></td></tr>
        <tr><td>SGK işçi payı (%<?= e(Num::tl($bp['sgkIsci'], 0)) ?>)</td><td class="r" data-o="sgk"><?= $v('sgk') ?></td></tr>
        <tr><td>İşsizlik sigortası işçi payı (%<?= e(Num::tl($bp['issizlikIsci'], 0)) ?>)</td><td class="r" data-o="issizlik"><?= $v('issizlik') ?></td></tr>
        <tr><td>Gelir vergisi matrahı</td><td class="r" data-o="gvMatrah"><?= $v('gvMatrah') ?></td></tr>
        <tr><td>Hesaplanan gelir vergisi</td><td class="r" data-o="hesGv"><?= $v('hesGv') ?></td></tr>
        <tr><td>Asgari ücret GV istisnası</td><td class="r" data-o="gvIstisna"><?= $v('gvIstisna') ?></td></tr>
        <tr><td>Gelir vergisi kesintisi</td><td class="r" data-o="gv"><?= $v('gv') ?></td></tr>
        <tr><td>Hesaplanan damga vergisi (binde <?= e(str_replace('.', ',', (string) $bp['damgaBinde'])) ?>)</td><td class="r" data-o="hesDv"><?= $v('hesDv') ?></td></tr>
        <tr><td>Asgari ücret DV istisnası</td><td class="r" data-o="dvIstisna"><?= $v('dvIstisna') ?></td></tr>
        <tr><td>Damga vergisi kesintisi</td><td class="r" data-o="damga"><?= $v('damga') ?></td></tr>
        <tr class="total"><td>Net ödenecek</td><td class="r" data-o="net"><?= $v('net') ?></td></tr>
      </tbody>
    </table>
    <table class="tbl mt-4" id="hh-isveren"<?= $sgkVar ? '' : ' hidden' ?> data-o-isveren>
      <caption class="sr-only">Şirket maliyeti</caption>
      <tbody>
        <tr><td>SGK işveren payı</td><td class="r" data-o="sgkIsveren"><?= $v('sgkIsveren') ?></td></tr>
        <tr><td>İşsizlik sigortası işveren payı</td><td class="r" data-o="issizlikIsveren"><?= $v('issizlikIsveren') ?></td></tr>
        <tr class="total"><td>Şirket toplam maliyeti</td><td class="r" data-o="maliyet"><?= $v('maliyet') ?></td></tr>
      </tbody>
    </table>
    <p class="result-note" data-o-kum><?= $r ? 'Bu ödemeden sonra kümülatif GV matrahı: ' . e(Num::tl((float) $r['kumulatif'])) . ' TL (sonraki ödemede "önceki kümülatif GV matrahı" alanına yazın).' : '' ?></p>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#hh-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($bp['yil']) ?> parametreleri: ücret tarifesi (GVK md. 103), brüt asgari ücret <?= e(Num::tl($bp['asgari'])) ?>&nbsp;TL, damga binde <?= e(str_replace('.', ',', (string) $bp['damgaBinde'])) ?>, SGK tavanı <?= e(Num::tl($bp['tavan'])) ?>&nbsp;TL. Hesap, <a href="<?= e(path('/araclar/maas-hesaplama')) ?>">Maaş Hesaplama</a> aracıyla aynı bordro motorunu kullanır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['sgk_tesvik_imalat', 'sgk_tesvik_diger']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= $this->insert('tool:maas/bordro-js') ?>
<?= App\Core\Formul\Arac::istemciBlogu('huzurhakki') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/huzurhakki.js')) ?>" defer></script>
<?php $this->end(); ?>
