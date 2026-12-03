<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
use App\Core\Num;
use App\Tools\Esnafmuaf\Calculator as Em;

$badge = ['muaf' => 'badge badge-info', 'basit' => 'badge badge-info', 'gecis' => 'badge badge-warn', 'gercek' => 'badge badge-warn'];
$inv = static fn (string $n): string => $alan === $n ? ' aria-invalid="true" aria-describedby="esnafmuaf-hata"' : '';
$cb = static fn (string $k, string $metin) => '<label class="check"><input type="checkbox" name="' . e($k) . '" value="1"' . ($raw[$k] ? ' checked' : '') . '> ' . e($metin) . '</label>';
$para = static fn (string $k, string $etiket, string $ipucu = '') => '<label class="fld"><span>' . e($etiket) . '</span><span class="input-suffix"><input type="text" name="' . e($k) . '" inputmode="decimal" autocomplete="off" value="' . e($raw[$k]) . '"' . $inv($k) . '><b>TL</b></span>' . ($ipucu !== '' ? '<small>' . e($ipucu) . '</small>' : '') . '</label>';
$asgariYillik = $p['asgari'] * 12;
?>
<div class="tool-layout arac-esnafmuaf" data-esnafmuaf>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$alan ? ' aria-describedby="esnafmuaf-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="esnafmuaf-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="esnafmuaf-hata-js" data-err hidden role="alert"></div>

    <fieldset<?= $alan === 'faaliyet' ? ' aria-invalid="true" aria-describedby="esnafmuaf-hata"' : '' ?>>
      <legend>1. Faaliyetinizi en iyi anlatan seçenek</legend>
      <?php foreach (Em::FAALIYETLER as $k => $ad): ?>
        <label class="check"><input type="radio" name="faaliyet" value="<?= e($k) ?>" <?= $raw['faaliyet'] === $k ? 'checked' : '' ?>> <?= e($ad) ?></label>
      <?php endforeach; ?>
    </fieldset>

    <fieldset>
      <legend>2. Genel durum</legend>
      <?= $cb('gercek', 'Başka bir ticari, zirai veya mesleki faaliyetim nedeniyle zaten gerçek usulde gelir vergisi mükellefiyim') ?>
      <?= $cb('bagli', 'Bu işi bir firmaya (gelir veya kurumlar vergisi mükellefine) bağlı olarak, onun için yapıyorum') ?>
    </fieldset>

    <div class="em-grp" data-show="ev evnet">
      <h3>Evde üretim</h3>
      <?= $cb('isci', 'Dışarıdan işçi çalıştırıyorum') ?>
      <div data-show="ev">
        <?= $cb('motor', 'Ev tipi aletler (dikiş, nakış, mutfak robotu, ütü vb.) dışında motorlu makine kullanıyorum') ?>
        <?= $cb('pazar', 'Ürünlerimi pazar takibi yoluyla (semt pazarlarında düzenli tezgâh açarak) satıyorum') ?>
        <?= $para('inet', 'Bu yılki internet satış tutarı (varsa)', 'Sınır: ' . $yil . ' brüt asgari ücretin yıllık tutarı ' . Num::tl($asgariYillik) . ' TL. İnternetten satış yapmıyorsanız boş bırakın.') ?>
      </div>
      <div data-show="evnet">
        <?= $cb('makine', 'Sanayi tipi veya seri üretim yapabilen makine kullanıyorum') ?>
        <?= $cb('ayri', 'Üretimi oturduğum evden ayrı bir işyerinde yapıyorum') ?>
        <?= $para('hasilat', 'Bu yılki internet satış hasılatı', 'Sınır ' . Num::tl($p['internet']) . ' TL (GVK md. 9/10).') ?>
      </div>
    </div>

    <div class="em-grp" data-show="gezici">
      <h3>Gezici çalışma</h3>
      <?= $cb('motorlu', 'Satış veya iş için motorlu taşıt kullanıyorum') ?>
      <?= $cb('istisnamal', 'Giyim, zati veya süs eşyası, değerli ev eşyası satıyorum ya da pazar takibiyle gıda, bakkaliye veya temizlik maddesi satıyorum') ?>
    </div>

    <div class="em-grp" data-show="hurda">
      <h3>Hurda toplama</h3>
      <?= $cb('atik', 'Ticari işletmelerin atıklarını düzenli olarak satın alıyorum') ?>
    </div>

    <div class="em-grp" data-show="el isyeri basit">
      <h3>İşyeri</h3>
      <fieldset<?= $alan === 'bsb' ? ' aria-invalid="true" aria-describedby="esnafmuaf-hata"' : '' ?>>
        <legend>İşyeriniz büyükşehir belediyesi olan bir ilde mi?</legend>
        <label class="check"><input type="radio" name="bsb" value="evet" <?= $raw['bsb'] === 'evet' ? 'checked' : '' ?>> Evet (30 büyükşehir ilinden birinde)</label>
        <label class="check"><input type="radio" name="bsb" value="hayir" <?= $raw['bsb'] === 'hayir' ? 'checked' : '' ?>> Hayır</label>
      </fieldset>
      <?= $para('kira', 'Yıllık kira bedeli', 'İşyeri sizinse emsal kira bedelini yazın. Sınır: büyükşehirde ' . Num::tl($p['kira_bsb']) . ' TL, diğer yerlerde ' . Num::tl($p['kira_diger']) . ' TL (GVK md. 47/2).') ?>
      <?= $cb('bilfiil_degil', 'İşimin başında bilfiil bulunmuyorum (işi başkası yürütüyor)') ?>
    </div>

    <div class="em-grp" data-show="isyeri basit">
      <h3>Basit usul bilgileri</h3>
      <label class="fld"><span>Faaliyet grubu</span>
        <select name="grup"<?= $inv('grup') ?>>
          <option value="">Seçin</option>
          <?php foreach (Em::GRUPLAR as $k => $ad): ?><option value="<?= e($k) ?>" <?= $raw['grup'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select>
      </label>
      <fieldset data-show-bsb<?= $alan === 'nufus' ? ' aria-invalid="true" aria-describedby="esnafmuaf-hata"' : '' ?>>
        <legend>İşyerinizin bulunduğu ilçenin nüfusu (büyükşehir illeri için)</legend>
        <label class="check"><input type="radio" name="nufus" value="buyuk" <?= $raw['nufus'] === 'buyuk' ? 'checked' : '' ?>> 30.000'in üzerinde</label>
        <label class="check"><input type="radio" name="nufus" value="kucuk" <?= $raw['nufus'] === 'kucuk' ? 'checked' : '' ?>> 30.000 veya altında</label>
        <small class="muted">Önceki yılın son günü itibarıyla TÜİK'in yayımladığı son nüfus verisi esas alınır.</small>
        <?= $cb('mahalle', 'İşyerim mahalleye dönüşen ve nüfusu 2.000\'i geçmeyen eski bir köy veya beldede') ?>
      </fieldset>
      <?= $cb('pazarci', 'Satışlarımı yalnız işyeri açmadan gezici olarak veya pazar takibiyle yapıyorum') ?>
      <?= $cb('md51', 'Faaliyetim kuyumculuk/sarraflık, ikrazat, ilan-reklam, gayrimenkul veya gemi alım-satımı, komisyonculuk, sigorta prodüktörlüğü, şehirlerarası taşımacılık, kamuya inşaat taahhüdü, maden veya taş ocağı işletmeciliği ya da kollektif/komandite ortaklık') ?>
      <div class="fld-row">
        <?= $para('alim', 'Bu yılki mal alımları') ?>
        <?= $para('satis', 'Bu yılki satışlar') ?>
      </div>
      <?= $para('hizmet', 'Bu yılki hizmet hasılatı', 'Yoksa 0 yazın. Hadler: alım ' . Num::tl($p['alim']) . ' TL, satış ' . Num::tl($p['satis']) . ' TL, hizmet ' . Num::tl($p['hizmet']) . ' TL, ikisi birlikte ' . Num::tl($p['birlikte']) . ' TL.') ?>
    </div>

    <button class="btn btn-primary btn-block" type="submit">Kontrol et</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Sonuç</span><b data-o-baslik><?= $sonuc ? e($sonuc['baslik']) : '—' ?></b></div>
    <div data-o-detay>
      <?php if (!$sonuc): ?>
        <p class="muted">Faaliyetinizi seçip soruları yanıtlayın.</p>
      <?php else: ?>
        <p class="em-day"><span class="<?= e($badge[$sonuc['kod']]) ?>">Dayanak</span> <?= e($sonuc['dayanak']) ?></p>
        <h3 class="em-alt">Gerekçe</h3>
        <ul class="em-list"><?php foreach ($sonuc['gerekceler'] as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul>
        <h3 class="em-alt">Yükümlülükler</h3>
        <ul class="em-list"><?php foreach ($sonuc['yukumlulukler'] as $y): ?><li><?= e($y) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($yil) ?> hadleri: GVK md. 47 kira <?= e(Num::tl($p['kira_bsb'])) ?> / <?= e(Num::tl($p['kira_diger'])) ?>&nbsp;TL, md. 48 alım <?= e(Num::tl($p['alim'])) ?>&nbsp;TL, satış <?= e(Num::tl($p['satis'])) ?>&nbsp;TL, hizmet <?= e(Num::tl($p['hizmet'])) ?>&nbsp;TL, birlikte <?= e(Num::tl($p['birlikte'])) ?>&nbsp;TL; md. 9/10 <?= e(Num::tl($p['internet'])) ?>&nbsp;TL; md. 9/6 internet sınırı <?= e(Num::tl($asgariYillik)) ?>&nbsp;TL. Kontrol bilgilendirme amaçlıdır; kesin değerlendirme için mali müşavirinize danışın. Son kontrol: 01.12.2026.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="esnafmuaf-js"><?= json_encode(['P' => $p, 'YIL' => $yil, 'F' => Em::FAALIYETLER, 'G' => Em::GRUPLAR, 'S' => Em::SONUCLAR, 'AD' => Em::ALAN_ADLARI, 'BSB' => Em::HATA_BSB, 'OZEL' => Em::OZEL_HAD_NOTU, 'BADGE' => $badge], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/esnafmuaf.js')) ?>" defer></script>
<?php $this->end(); ?>
