<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Issizlik\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$hak = $s && $s['hak'];
$T = static fn (float $n): string => tl($n) . ' TL';
$damgaBinde = Num::format(Tax::float('damga_ucret_binde'));
$asgariSimdi = Calculator::asgariAt($p['asgari'], Tax::date()->format('Y-m'));
// Erişilebilirlik: sunucu hatasında hatalı alan(lar) işaretlenir ve hata mesajına bağlanır.
$hataAlan = $hataAlan ?? null;
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="issizlik-hata"' : '';
$money = static fn (string $name, string $label, string $ph, string $help = ''): string =>
    '<label class="fld"><span>' . e($label) . '</span><span class="input-suffix"><input type="text" name="' . e($name) . '" inputmode="decimal" autocomplete="off" value="' . e($in[$name]) . '" placeholder="' . e($ph) . '"' . $inv($name) . '><b>TL</b></span>'
    . ($help !== '' ? '<small>' . e($help) . '</small>' : '') . '</label>';
?>
<div class="tool-layout" data-issizlik>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="issizlik-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="issizlik-hata" role="alert" data-err-ssr><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="issizlik-hata-js" data-err hidden role="alert"></div>

    <fieldset class="iss-grup">
      <legend id="issizlik-giris-lbl">Son 4 ayın brüt kazancı</legend>
      <div class="seg" role="radiogroup" aria-labelledby="issizlik-giris-lbl"<?= $inv('giris') ?>>
        <label><input type="radio" name="giris" value="ay" <?= $in['giris'] === 'ay' ? 'checked' : '' ?>><span>Ay ay gir</span></label>
        <label><input type="radio" name="giris" value="toplam" <?= $in['giris'] === 'toplam' ? 'checked' : '' ?>><span>Toplamı gir</span></label>
      </div>
    </fieldset>
    <div data-mod="ay">
      <div class="fld-row">
        <?= $money('ay1', 'Fesihten önceki 1. ay (en yakın)', 'Örn. 55.000,00') ?>
        <?= $money('ay2', '2. ay', 'Örn. 55.000,00') ?>
      </div>
      <div class="fld-row">
        <?= $money('ay3', '3. ay', 'Örn. 55.000,00') ?>
        <?= $money('ay4', '4. ay', 'Örn. 55.000,00') ?>
      </div>
      <small class="muted">SGK hizmet dökümündeki prime esas brüt kazançlar. "Ay ay gir" seçiliyken kullanılır.</small>
    </div>
    <div class="mt-3" data-mod="toplam">
      <?= $money('toplam', 'Son 4 ayın toplam brüt kazancı', 'Örn. 220.000,00', '"Toplamı gir" seçiliyken kullanılır. Aylık ortalama, toplamın 4\'e bölünmesiyle bulunur.') ?>
    </div>

    <label class="fld mt-3"><span>Son 3 yıldaki işsizlik sigortası prim günü</span>
      <input type="text" name="prim" inputmode="numeric" autocomplete="off" value="<?= e($in['prim']) ?>" placeholder="Örn. 750" aria-required="true"<?= $inv('prim') ?>>
      <small>En az 600 gün gerekir; en fazla 1.080 gün girilebilir.</small>
    </label>

    <fieldset>
      <legend id="issizlik-kesintisiz-lbl">Fesihten önceki son <?= (int) $p['kesintisizGun'] ?> gün kesintisiz çalıştınız mı?</legend>
      <div class="seg" role="radiogroup" aria-labelledby="issizlik-kesintisiz-lbl"<?= $inv('kesintisiz') ?>>
        <label><input type="radio" name="kesintisiz" value="evet" <?= $in['kesintisiz'] === 'evet' ? 'checked' : '' ?>><span>Evet</span></label>
        <label><input type="radio" name="kesintisiz" value="hayir" <?= $in['kesintisiz'] === 'hayir' ? 'checked' : '' ?>><span>Hayır</span></label>
      </div>
    </fieldset>

    <fieldset>
      <legend id="issizlik-neden-lbl">İş sözleşmesinin sona erme nedeni</legend>
      <div class="issizlik-neden" role="radiogroup" aria-labelledby="issizlik-neden-lbl"<?= $inv('neden') ?>>
        <?php foreach (Calculator::NEDENLER as $kod => [$etiket]): ?>
          <label class="check"><input type="radio" name="neden" value="<?= e($kod) ?>" <?= $in['neden'] === $kod ? 'checked' : '' ?>> <?= e($etiket) ?></label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <div class="fld-row">
      <label class="fld"><span>Fesih (işten çıkış) tarihi</span><input type="date" name="fesih" value="<?= e($in['fesih']) ?>" aria-required="true"<?= $inv('fesih') ?>></label>
      <label class="fld"><span>İŞKUR başvuru tarihi (isteğe bağlı)</span><input type="date" name="basvuru" value="<?= e($in['basvuru']) ?>"<?= $inv('basvuru') ?>>
        <small>Boş bırakılırsa süresinde başvurulduğu varsayılır.</small></label>
    </div>
    <button class="btn btn-primary btn-block mt-4" type="submit">İşsizlik maaşını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Aylık net işsizlik maaşı</span><b data-o="aylikNet"><?= $hak ? $T($s['aylikNet']) : ($s ? 'Hak yok' : '—') ?></b></div>
    <div class="alert <?= $hak ? 'alert-info' : 'alert-warning' ?>" data-o-durum <?= $s ? '' : 'hidden' ?>>
      <?php if ($s): ?>
        <?php if ($hak): ?>
          <?= e('İşsizlik ödeneğine hak kazanılıyor: ' . Calculator::sureMetni($s['kalanGun']) . ' ödenek ödenir.') ?>
        <?php else: ?>
          <strong>İşsizlik ödeneğine hak kazanılmıyor.</strong>
          <ul class="issizlik-nedenler"><?php foreach ($s['nedenler'] as $nd): ?><li><?= e($nd) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <table class="tbl" id="issizlik-sonuc">
      <caption class="sr-only">İşsizlik ödeneği hesap sonucu</caption>
      <tbody>
        <tr><td>Hak durumu</td><td class="r" data-o="hak"><?= $s ? ($hak ? 'Var' : 'Yok') : '—' ?></td></tr>
        <tr><td>Prim gününe göre ödenek süresi</td><td class="r" data-o="sure"><?= $s ? e(Calculator::sureMetni($s['sureGun'])) : '—' ?></td></tr>
        <tr><td>Son başvuru günü</td><td class="r" data-o="sonBasvuru"><?= $s ? e($s['sonBasvuru']) : '—' ?></td></tr>
        <tr><td>Geç başvuru kesintisi</td><td class="r" data-o="gecikme"><?= $s ? ($s['gecikme'] > 0 ? '−' . (int) $s['gecikme'] . ' gün' : 'Yok') : '—' ?></td></tr>
        <tr><td>Ödenecek süre</td><td class="r" data-o="kalan"><?= $s ? e(Calculator::sureMetni($s['kalanGun'])) : '—' ?></td></tr>
        <tr><td>Aylık ortalama brüt kazanç</td><td class="r" data-o="ortalama"><?= $s ? $T($s['aylikOrtalama']) : '—' ?></td></tr>
        <tr><td>Üst sınır (brüt asgari ücretin %<?= e(ekli(Num::format((float) $p['tavanOrani']), 'si')) ?>)</td><td class="r" data-o="tavan"><?= $s ? $T($s['tavan']) : '—' ?></td></tr>
        <tr><td>Günlük brüt ödenek</td><td class="r" data-o="gunluk"><?= $hak ? $T($s['gunlukBrut']) : '—' ?></td></tr>
        <tr><td>Aylık brüt ödenek<span data-o-tavan<?= $hak && $s['tavanUygulandi'] ? '' : ' hidden' ?>> (üst sınır uygulandı)</span></td><td class="r" data-o="aylikBrut"><?= $hak ? $T($s['aylikBrut']) : '—' ?></td></tr>
        <tr><td>Damga vergisi (binde <?= e($damgaBinde) ?>)</td><td class="r" data-o="aylikDamga"><?= $hak ? '−' . $T($s['aylikDamga']) : '—' ?></td></tr>
        <tr class="total"><td>Aylık net ödenek</td><td class="r" data-o="aylikNet2"><?= $hak ? $T($s['aylikNet']) : '—' ?></td></tr>
        <tr><td>Toplam brüt ödenek</td><td class="r" data-o="toplamBrut"><?= $hak ? $T($s['toplamBrut']) : '—' ?></td></tr>
        <tr><td>Toplam damga vergisi</td><td class="r" data-o="toplamDamga"><?= $hak ? '−' . $T($s['toplamDamga']) : '—' ?></td></tr>
        <tr class="total"><td>Toplam net ödenek</td><td class="r" data-o="toplamNet"><?= $hak ? $T($s['toplamNet']) : '—' ?></td></tr>
        <tr><td>İlk ödeme (tahmini)</td><td class="r" data-o="ilk"><?= $hak ? e($s['ilkOdeme'] . ($s['basvuruVarsayildi'] ? ' (fesih günü başvuru varsayıldı)' : '')) : '—' ?></td></tr>
      </tbody>
    </table>

    <div class="mt-4" data-o-plan <?= $hak ? '' : 'hidden' ?>>
      <h3 class="iss-alt-baslik">Tahmini ödeme takvimi</h3>
      <div class="table-wrap plan-wrap">
        <table class="tbl" id="issizlik-plan">
          <caption class="sr-only">Tahmini işsizlik ödeneği ödeme takvimi</caption>
          <thead><tr><th>Ödeme günü</th><th class="r">Gün</th><th class="r">Brüt</th><th class="r">Damga</th><th class="r">Net</th></tr></thead>
          <tbody data-o-satirlar>
            <?php foreach ($hak ? $s['odemeler'] : [] as $o): ?>
              <tr><td><?= e($o['tarih']) ?></td><td class="r"><?= (int) $o['gun'] ?></td><td class="r"><?= $T($o['brut']) ?></td><td class="r"><?= $T($o['damga']) ?></td><td class="r"><?= $T($o['net']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="result-note">Ödemeler her ayın 5'inde yapılır. İlk ödemenin başvurunun izleyen ayının 5'inde yapılacağı varsayılmıştır; İŞKUR başvuruyu izleyen ayın sonuna kadar sonuçlandırdığı için takvim bir ay kayabilir.</p>
    </div>

    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#issizlik-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e((string) \App\Core\BaslikYili::aracYili($tool['slug'])) ?> parametreleri: ödenek oranı %<?= e(Num::format((float) $p['oran'])) ?>, üst sınır brüt asgari ücretin %<?= e(ekli(Num::format((float) $p['tavanOrani']), 'si')) ?> (bugünkü asgari ücretle <?= e(tl($asgariSimdi * (float) $p['tavanOrani'] / 100)) ?>&nbsp;TL), damga vergisi binde <?= e($damgaBinde) ?>, başvuru süresi <?= (int) $p['basvuruGun'] ?> gün. Üst sınır her ödemenin tarihindeki asgari ücretle hesaplanır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(Tax::clientParams(['issizlikodenek_oran', 'issizlikodenek_tavan_orani', 'issizlikodenek_sure_tablosu', 'issizlikodenek_kesintisiz_gun', 'issizlikodenek_basvuru_gun']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="issizlik-asgari"><?= json_encode($p['asgari'], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script type="application/json" id="issizlik-nedenler"><?= json_encode(array_map(static fn (array $x): bool => $x[1], Calculator::NEDENLER), JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('issizlik') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/issizlik.js')) ?>" defer></script>
<?php $this->end(); ?>
