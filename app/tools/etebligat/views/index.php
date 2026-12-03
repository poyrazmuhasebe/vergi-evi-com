<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Etebligat\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$r = $sonuc;
$inv = $hata ? ' aria-invalid="true" aria-describedby="etebligat-hata"' : '';
?>
<div class="tool-layout" data-etebligat>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="etebligat-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="etebligat-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>e-Tebligatın iletildiği tarih</span>
      <input type="date" name="iletim" value="<?= e($in['iletim']) ?>" min="2010-01-01" max="2098-12-31" aria-required="true"<?= $inv ?>>
      <small>e-Tebligat kutusunda görünen gönderim (iletim) tarihi; açtığınız tarih değil.</small>
    </label>
    <label class="fld"><span>Belge türü</span>
      <select name="belge">
        <?php foreach (Calculator::BELGELER as $k => $ad): ?><option value="<?= e($k) ?>"<?= $in['belge'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="check"><input type="checkbox" name="cumartesi" value="1"<?= $in['cumartesi'] === '1' ? ' checked' : '' ?>> <span>Cumartesi tatil sayılsın (son gün Cumartesiyse Pazartesiye kayar)</span></label>
    <label class="check"><input type="checkbox" name="mali_yok" value="1"<?= $in['mali_yok'] === '1' ? ' checked' : '' ?>> <span>ÖTV, BSMV, ÖİV, şans oyunları, gümrük ya da belediye vergisi (mali tatil uygulanmaz)</span></label>
    <button class="btn btn-primary btn-block" type="submit">Süreleri hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Tebliğ sayılan tarih</span><b data-o="teblig"><?= $r ? e(Calculator::tarihMetni($r['teblig_tarihi'])) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl">
        <caption class="sr-only">Süre sonları</caption>
        <thead><tr><th>Süre</th><th>Uzunluk</th><th>Son gün</th></tr></thead>
        <tbody data-satirlar>
          <?php foreach ($satirlar as $s): ?>
          <tr><td><?= e($s['ad']) ?><?php if ($s['dayanak'] !== ''): ?><br><small class="muted"><?= e($s['dayanak']) ?></small><?php endif; ?></td><td><?= e($s['gun']) ?></td><td><b><?= e($s['son']) ?></b><?php if ($s['aciklama'] !== ''): ?><br><small class="muted"><?= e($s['aciklama']) ?></small><?php endif; ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$satirlar): ?><tr><td colspan="3">—</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="alert alert-warning"><strong>Bilgilendirme amaçlıdır.</strong> Hak kaybına uğramamak için süreyi son güne bırakmayın; tebligatta yazan tarih ve açıklama esastır.</p>
    <p class="result-note">Tebliğ: iletimi izleyen <?= e(Num::format($params['gun'])) ?>. gün (VUK md. 107/A). Adli ara verme: <?= e(sprintf('%02d.%02d', (int) $params['ara'][1], (int) $params['ara'][0])) ?>–<?= e(sprintf('%02d.%02d', (int) $params['ara'][3], (int) $params['ara'][2])) ?>, dava süreleri bitimden itibaren <?= e(Num::format($params['ara'][4])) ?> gün uzar. Mali tatil: <?= e(sprintf('%02d.%02d', (int) $params['mali'][1], (int) $params['mali'][0])) ?>–<?= e(sprintf('%02d.%02d', (int) $params['mali'][3], (int) $params['mali'][2])) ?> (5604 s. K.).</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(Calculator::PARAMETRELER), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="etebligat-js"><?= json_encode(['bayramlar' => (object) $bayramlar, 'params' => $params, 'adlar' => Calculator::SURE_ADLARI], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('etebligat') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/etebligat.js')) ?>" defer></script>
<?php $this->end(); ?>
