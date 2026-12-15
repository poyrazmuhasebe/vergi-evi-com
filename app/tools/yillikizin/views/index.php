<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Yillikizin\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$G = static fn (float|int $n): string => Num::format((float) $n, 2);
$T = static fn (float $n): string => tl($n) . ' TL';
$damgaBinde = str_replace('.', ',', Tax::get('damga_ucret_binde'));
$yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
$hak = $islem === 'hak' ? $s : null;
$pl = $islem === 'plan' ? $s : null;
$uc = $islem === 'ucret' ? $s : null;
$butonlar = ['hak' => 'İzin hakkını hesapla', 'plan' => 'İzin bitişini hesapla', 'ucret' => 'İzin ücretini hesapla'];
$basliklar = ['hak' => 'Toplam hak edilen izin', 'plan' => 'İşe dönüş tarihi', 'ucret' => 'Net izin ücreti'];
$baslik = $hak && $hak['kalan'] !== null ? 'Kalan izin' : $basliklar[$islem];
$ana = match (true) {
    $hak !== null => $G($hak['kalan'] ?? $hak['toplam']) . ' gün',
    $pl !== null => $pl['donus'],
    $uc !== null => $T($uc['net']),
    default => '—',
};
$msgs = [];
if ($hak) {
    if ($hak['tamYil'] === 0) {
        $msgs[] = 'Henüz yıllık izin hakkı doğmadı; ilk izin hakkı 1. hizmet yılının dolduğu ' . $hak['buYil']['son'] . ' tarihinde doğar.';
    }
    if (!$hak['yasKurali']) {
        $msgs[] = 'Doğum tarihi girilmediği için 18 yaş ve altı ile 50 yaş ve üstü işçiler için en az 20 gün kuralı uygulanmadı.';
    }
    if ($hak['kalan'] !== null && $hak['kalan'] < 0) {
        $msgs[] = 'Kullanılan izin, hak edilen toplamı ' . $G(-$hak['kalan']) . ' gün aşıyor (hak doğmadan kullanılan izin).';
    }
}
if ($pl && $pl['eksikYillar']) {
    $msgs[] = implode(', ', $pl['eksikYillar']) . ' yılı için dinî bayram tarihleri tanımlı değil; bu yıllarda yalnızca sabit tarihli tatiller dikkate alındı.';
}
if ($uc && $uc['sgkTavanUygulandi']) {
    $msgs[] = App\Tools\Kidem\Calculator::sgkSinirMesaji($uc);
}
$hataAlan = $hataAlan ?? [];
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="yillikizin-hata"' : '';
$sonraki = static fn (?array $h): string => $h === null ? '—' : ($h['sonraki'] === null
    ? 'Yok (süre artık değişmiyor)'
    : $h['sonraki']['gun'] . ' gün: ' . $h['sonraki']['n'] . '. hizmet yılı (' . $h['sonraki']['bas'] . ' – ' . $h['sonraki']['son'] . ')');
$hidden = static fn (string $m): string => $islem === $m ? '' : ' hidden';
?>
<div class="tool-layout" data-yillikizin>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="yillikizin-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="yillikizin-hata" role="alert" data-err-ssr><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="yillikizin-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="yi-islem-lbl">Hesap türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="yi-islem-lbl"<?= $inv('islem') ?>>
        <?php foreach (Calculator::ISLEMLER as $k => $ad): ?>
          <label><input type="radio" name="islem" value="<?= e($k) ?>"<?= $islem === $k ? ' checked' : '' ?>><span><?= e($ad) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <div class="yi-mode" data-mode="hak">
      <div class="fld-row">
        <label class="fld"><span>İşe giriş tarihi</span><input type="date" name="giris" value="<?= e($in['giris']) ?>" aria-required="true"<?= $inv('giris') ?>></label>
        <label class="fld"><span>Hesap tarihi</span><input type="date" name="hesap" value="<?= e($in['hesap']) ?>" aria-required="true"<?= $inv('hesap') ?>></label>
      </div>
      <label class="fld"><span>Doğum tarihi</span><input type="date" name="dogum" value="<?= e($in['dogum']) ?>"<?= $inv('dogum') ?>>
        <small>İsteğe bağlı. 18 yaş ve altı ile 50 yaş ve üstü için en az 20 gün kuralında kullanılır.</small></label>
      <label class="check"><input type="checkbox" name="yeralti" value="1"<?= $in['yeralti'] ? ' checked' : '' ?>> Yer altı işlerinde çalışıyor (her yıla 4 gün eklenir)</label>
      <label class="fld mt-3"><span>Bugüne kadar kullanılan izin</span>
        <span class="input-suffix"><input type="text" name="kullanilan" inputmode="decimal" autocomplete="off" value="<?= e($in['kullanilan']) ?>" placeholder="Örn. 40"<?= $inv('kullanilan') ?>><b>gün</b></span>
        <small>İsteğe bağlı. Girilirse kalan izin bulunur.</small></label>
    </div>

    <div class="yi-mode" data-mode="plan">
      <div class="fld-row">
        <label class="fld"><span>İzin başlangıç tarihi</span><input type="date" name="bas" value="<?= e($in['bas']) ?>" aria-required="true"<?= $inv('bas') ?>></label>
        <label class="fld"><span>İzin süresi</span>
          <span class="input-suffix"><input type="text" name="gun" inputmode="numeric" autocomplete="off" value="<?= e($in['gun']) ?>" placeholder="Örn. 14" aria-required="true"<?= $inv('gun') ?>><b>gün</b></span></label>
      </div>
      <fieldset>
        <legend id="yi-calisma-lbl">Haftalık çalışma</legend>
        <div class="seg" role="radiogroup" aria-labelledby="yi-calisma-lbl"<?= $inv('calisma') ?>>
          <label><input type="radio" name="calisma" value="6"<?= $in['calisma'] === '6' ? ' checked' : '' ?>><span>6 gün (Pazartesi–Cumartesi)</span></label>
          <label><input type="radio" name="calisma" value="5"<?= $in['calisma'] === '5' ? ' checked' : '' ?>><span>5 gün (Pazartesi–Cuma)</span></label>
        </div>
      </fieldset>
      <label class="check"><input type="checkbox" name="cumartesi" value="1"<?= $in['cumartesi'] ? ' checked' : '' ?>> Cumartesi izin gününden sayılsın (5 günlük çalışmada)</label>
      <small class="muted">Pazar ve tam gün resmî tatiller izinden sayılmaz; arifeler ve 28 Ekim izin günü sayılır. Bayram tarihleri tanımlı yıllar: <?= e($bayramlar ? implode(', ', array_keys($bayramlar)) : '—') ?>.</small>
    </div>

    <div class="yi-mode" data-mode="ucret">
      <label class="fld"><span>Aylık brüt ücret</span>
        <span class="input-suffix"><input type="text" name="brut" inputmode="decimal" autocomplete="off" value="<?= e($in['brut']) ?>" placeholder="Örn. 45.000,00" aria-required="true"<?= $inv('brut') ?>><b>TL</b></span>
        <small>Sözleşmenin sona erdiği tarihteki aylık brüt (çıplak) ücret.</small></label>
      <label class="fld"><span>Kullanılmayan izin</span>
        <span class="input-suffix"><input type="text" name="izinGun" inputmode="decimal" autocomplete="off" value="<?= e($in['izinGun']) ?>" placeholder="Örn. 12" aria-required="true"<?= $inv('izinGun') ?>><b>gün</b></span></label>
      <div class="fld-row">
        <label class="fld"><span>Kümülatif GV matrahı</span>
          <span class="input-suffix"><input type="text" name="kum" inputmode="decimal" autocomplete="off" value="<?= e($in['kum']) ?>" placeholder="Örn. 344.250,00"<?= $inv('kum') ?>><b>TL</b></span>
          <small>Çıkış ayının normal ücreti dahil yıl içi toplam. Boş: 0.</small></label>
        <label class="fld"><span>Çıkış ayının diğer SGK matrahı</span>
          <span class="input-suffix"><input type="text" name="sgkAy" inputmode="decimal" autocomplete="off" value="<?= e($in['sgkAy']) ?>" placeholder="Örn. 45.000,00"<?= $inv('sgkAy') ?>><b>TL</b></span>
          <small>İzin ücreti dışındaki prime esas kazanç. Boş: 0.</small></label>
      </div>
      <label class="fld"><span>Çıkış ayının prim günü</span>
        <span class="input-suffix"><input type="text" name="sgkGun" inputmode="numeric" autocomplete="off" value="<?= e($in['sgkGun']) ?>" placeholder="Boş: 30"<?= $inv('sgkGun') ?>><b>gün</b></span>
        <small>0–30. SGK kesintisi prim günü × günlük üst sınır (<?= tl(Tax::sgkCeiling() / 30) ?>&nbsp;TL) tutarına kadar (5510 md. 82); ayın ortasında ayrılışta çalışılan gün sayısını girin. Boş: 30.</small></label>
    </div>
    <button class="btn btn-primary btn-block mt-4" type="submit" data-btn><?= e($butonlar[$islem]) ?></button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="baslik"><?= e($baslik) ?></span><b data-o="ana"><?= e($ana) ?></b></div>
    <div class="alert alert-info" data-o-msg<?= $msgs ? '' : ' hidden' ?>><?php foreach ($msgs as $m): ?><p class="mb-0"><?= e($m) ?></p><?php endforeach; ?></div>

    <div data-res="hak"<?= $hidden('hak') ?>>
      <table class="tbl" id="yi-hak">
        <caption class="sr-only">Hak edilen yıllık izin</caption>
        <tbody>
          <tr><td>Hizmet süresi</td><td class="r" data-o="sure"><?= $hak ? e($hak['sure']['yil'] . ' yıl ' . $hak['sure']['ay'] . ' ay ' . $hak['sure']['gun'] . ' gün') : '—' ?></td></tr>
          <tr><td>Kıdeme göre yıllık izin süresi</td><td class="r" data-o="buYil"><?= $hak ? e($hak['buYil']['gun'] . ' gün (' . $hak['buYil']['n'] . '. hizmet yılı)') : '—' ?></td></tr>
          <tr><td>Bu hizmet yılının dolduğu tarih</td><td class="r" data-o="buYilSon"><?= $hak ? e($hak['buYil']['son']) : '—' ?></td></tr>
          <tr><td>Sonraki değişiklik</td><td class="r" data-o="sonraki"><?= e($sonraki($hak)) ?></td></tr>
          <tr><td>Tamamlanan hizmet yılı</td><td class="r" data-o="tamYil"><?= $hak ? (int) $hak['tamYil'] : '—' ?></td></tr>
          <tr class="total"><td>Toplam hak edilen izin</td><td class="r" data-o="toplam"><?= $hak ? e($G($hak['toplam'])) . ' gün' : '—' ?></td></tr>
          <tr><td>Kullanılan izin</td><td class="r" data-o="kullanilan"><?= $hak && $hak['kullanilan'] !== null ? e($G($hak['kullanilan'])) . ' gün' : '—' ?></td></tr>
          <tr class="total"><td>Kalan izin</td><td class="r" data-o="kalan"><?= $hak && $hak['kalan'] !== null ? e($G($hak['kalan'])) . ' gün' : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <div data-res="plan"<?= $hidden('plan') ?>>
      <table class="tbl" id="yi-plan">
        <caption class="sr-only">İzin planı</caption>
        <tbody>
          <tr><td>İzin başlangıcı</td><td class="r" data-o="fiiliBas"><?= $pl ? e($pl['fiiliBas']) : '—' ?></td></tr>
          <tr><td>Son izin günü</td><td class="r" data-o="bitis"><?= $pl ? e($pl['bitis']) : '—' ?></td></tr>
          <tr class="total"><td>İşe dönüş</td><td class="r" data-o="donus"><?= $pl ? e($pl['donus'] . ' ' . $pl['donusGun']) : '—' ?></td></tr>
          <tr><td>Takvim süresi</td><td class="r" data-o="takvim"><?= $pl ? (int) $pl['takvim'] . ' gün' : '—' ?></td></tr>
          <tr><td>İzinden sayılmayan Pazar</td><td class="r" data-o="pazar"><?= $pl ? (int) $pl['pazar'] : '—' ?></td></tr>
          <tr><td>İzinden sayılmayan Cumartesi</td><td class="r" data-o="cumartesi"><?= $pl ? (int) $pl['cumartesi'] : '—' ?></td></tr>
          <tr><td>İzinden sayılmayan resmî tatil</td><td class="r" data-o="tatil"><?= $pl ? (int) $pl['tatil'] : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <div data-res="ucret"<?= $hidden('ucret') ?>>
      <table class="tbl" id="yi-ucret">
        <caption class="sr-only">Kullanılmayan izin ücreti</caption>
        <tbody>
          <tr><td>Günlük brüt ücret (aylık / 30)</td><td class="r" data-o="gunluk"><?= $uc ? $T($uc['gunluk']) : '—' ?></td></tr>
          <tr><td>Brüt izin ücreti</td><td class="r" data-o="ucBrut"><?= $uc ? $T($uc['brut']) : '—' ?></td></tr>
          <tr><td>SGK işçi + işsizlik payı</td><td class="r" data-o="ucSgk"><?= $uc ? '−' . $T($uc['sgk']) : '—' ?></td></tr>
          <tr><td>Gelir vergisi matrahı</td><td class="r" data-o="ucMatrah"><?= $uc ? $T($uc['matrah']) : '—' ?></td></tr>
          <tr><td>Gelir vergisi</td><td class="r" data-o="ucGv"><?= $uc ? '−' . $T($uc['gv']) : '—' ?></td></tr>
          <tr><td>Damga vergisi (binde <?= e($damgaBinde) ?>)</td><td class="r" data-o="ucDamga"><?= $uc ? '−' . $T($uc['damga']) : '—' ?></td></tr>
          <tr class="total"><td>Net izin ücreti</td><td class="r" data-o="ucNet"><?= $uc ? $T($uc['net']) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#yi-<?= e($islem) ?>">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">İzin süreleri iş günüdür ve kanundaki en az sürelerdir; sözleşmeyle artırılabilir. İzin ücreti: brüt / 30 × gün; SGK işçi ve işsizlik payı çıkış ayının prim günü × günlük üst sınırına kadar, gelir vergisi kümülatif matrahla ücret tarifesinden, damga vergisi binde <?= e($damgaBinde) ?>. Oran ve tutarlar <?= e($yil) ?> yılında yürürlükte olanlardır.</p>
  </section>
</div>

<section class="plan-wrap" data-wrap="hak"<?= $hak && $hak['yillar'] ? '' : ' hidden' ?>>
  <h2>Hizmet yıllarına göre izin hakkı</h2>
  <div class="table-wrap" tabindex="0" aria-label="Hizmet yıllarına göre izin hakkı, yatay kaydırılabilir">
    <table class="tbl" id="yi-yillar">
      <thead><tr><th scope="col">Hizmet yılı</th><th scope="col">Dönem</th><th scope="col">Yaş (yıl sonunda)</th><th scope="col" class="r">İzin</th><th scope="col">Dayanak</th></tr></thead>
      <tbody data-yillar>
        <?php foreach ($hak['yillar'] ?? [] as $r): ?>
          <tr><td><?= (int) $r['n'] ?></td><td><?= e($r['bas'] . ' – ' . $r['son']) ?></td><td><?= $r['yas'] === null ? '—' : (int) $r['yas'] ?></td><td class="r"><?= (int) $r['gun'] ?> gün</td><td><?= e($r['neden']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<section class="plan-wrap" data-wrap="plan"<?= $pl && $pl['liste'] ? '' : ' hidden' ?>>
  <h2>İzin dönemindeki resmî tatiller</h2>
  <div class="table-wrap" tabindex="0" aria-label="İzin dönemindeki resmî tatiller, yatay kaydırılabilir">
    <table class="tbl" id="yi-tatiller">
      <thead><tr><th scope="col">Tarih</th><th scope="col">Gün</th><th scope="col">Tatil</th><th scope="col">Etkisi</th></tr></thead>
      <tbody data-tatiller>
        <?php foreach ($pl['liste'] ?? [] as $r): ?>
          <tr><td><?= e($r['tarih']) ?></td><td><?= e($r['gun']) ?></td><td><?= e($r['ad']) ?></td><td><?= e($r['etki']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<script type="application/json" id="yillikizin-bayramlar"><?= json_encode($bayramlar, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="yillikizin-js"><?= json_encode(['HM' => Calculator::HATA_MAP, 'ISL' => array_keys(Calculator::ISLEMLER), 'BTN' => $butonlar, 'BAS' => $basliklar, 'AZAMI_YIL' => (int) Calculator::AZAMI_YIL, 'AZAMI_GUN' => (int) Calculator::AZAMI_PLAN_GUN], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('yillikizin') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/yillikizin.js')) ?>" defer></script>
<?php $this->end(); ?>
