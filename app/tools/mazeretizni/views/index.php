<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Mazeretizni\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="mazeretizni-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$gunAd = ['', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
$D = static fn (?string $t): string => $t === null ? '—' : substr($t, 8, 2) . '.' . substr($t, 5, 2) . '.' . substr($t, 0, 4) . ' ' . $gunAd[(int) (new DateTimeImmutable($t))->format('N')];
$G = static fn (?float $n): string => $n === null ? '—' : Num::format($n, 0) . ' gün';
$eski = $s && $s['statu'] === 'isci' && $s['olay'] === 'babalik' && $s['olayTarihi'] < '2026-05-01';
?>
<div class="tool-layout" data-mazeretizni>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="mazeretizni-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="mazeretizni-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="mi-statu-lbl">Statü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="mi-statu-lbl">
        <?php foreach (Calculator::STATULER as $k => $ad): ?><label><input type="radio" name="statu" value="<?= e($k) ?>"<?= $chk('statu', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld"><span>İzne neden olan olay</span>
      <select name="olay"<?= $inv('olay') ?>>
        <?php foreach (Calculator::OLAYLAR as $k => $ad): ?><option value="<?= e($k) ?>"<?= $in['olay'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select></label>
    <label class="fld"><span>İzin başlangıç tarihi</span><input type="date" name="bas" value="<?= e($in['bas']) ?>" required<?= $inv('bas') ?>>
      <small>İznin olay günü mü ertesi gün mü başlayacağı kanunda yazmaz; izne çıktığınız ilk günü girin.</small></label>
    <label class="fld" data-olaytarihi><span>Olay tarihi: doğum ya da çocuğun teslimi (babalık ve koruyucu aile izninde)</span><input type="date" name="olay_tarihi" value="<?= e($in['olay_tarihi']) ?>"<?= $inv('olay_tarihi') ?>>
      <small>İşçide 5 / 10 gün ayrımını doğum (teslim) tarihi belirler; boşsa izin başlangıcı esas alınır.</small></label>
    <label class="fld" data-kullanilan><span>Engelli çocuk izninden bu yıl kullanılan (yalnız bu olayda)</span>
      <span class="input-suffix"><input type="text" name="kullanilan" inputmode="numeric" autocomplete="off" value="<?= e($in['kullanilan']) ?>" placeholder="0"<?= $inv('kullanilan') ?>><b>gün</b></span></label>
    <fieldset>
      <legend id="mi-kip-lbl">Gün sayımı</legend>
      <div class="seg" role="radiogroup" aria-labelledby="mi-kip-lbl">
        <?php foreach (Calculator::KIPLER as $k => $ad): ?><label><input type="radio" name="kip" value="<?= e($k) ?>"<?= $chk('kip', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
      <small>Kanun "gün" der; uygulamada çoğunlukla takvim günü esas alınır. İş günü seçilirse hafta sonu ve resmî tatiller sayılmaz.</small>
    </fieldset>
    <label class="check"><input type="checkbox" name="cumartesi" value="1"<?= $in['cumartesi'] === '1' ? ' checked' : '' ?>> Cumartesi iş günü (işe dönüş ve iş günü sayımı için)</label>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>İşe dönüş tarihi</span><b data-o="donus" data-f="tarih"><?= e($D($s['donus'] ?? null)) ?></b></div>
    <div class="alert alert-info" data-eski<?= $eski ? '' : ' hidden' ?>>Doğum 01.05.2026'dan önce: işçinin babalık izni 7578 sayılı Kanundan önce 5 gündü.</div>
    <div class="table-wrap">
      <table class="tbl" id="mazeretizni-sonuc">
        <caption class="sr-only">Mazeret izni sonucu</caption>
        <tbody>
          <tr><td>Kanuni süre (yıllık hak)</td><td class="r" data-o="yillikHak" data-f="gun"><?= e($G($s['yillikHak'] ?? null)) ?></td></tr>
          <tr class="total"><td>Kullanılacak izin</td><td class="r" data-o="sure" data-f="gun"><?= e($G($s['sure'] ?? null)) ?></td></tr>
          <tr><td>İznin ilk günü</td><td class="r" data-o="baslangic" data-f="tarih"><?= e($D($s['baslangic'] ?? null)) ?></td></tr>
          <tr><td>İznin son günü</td><td class="r" data-o="bitis" data-f="tarih"><?= e($D($s['bitis'] ?? null)) ?></td></tr>
          <tr><td>İlk ve son gün arası</td><td class="r" data-o="takvimGun" data-f="gun"><?= e($G($s['takvimGun'] ?? null)) ?></td></tr>
          <tr><td>Bu sürede kalan iş günü</td><td class="r" data-o="isGunuSayisi" data-f="gun"><?= e($G($s['isGunuSayisi'] ?? null)) ?></td></tr>
          <tr><td>İşe dönüş</td><td class="r" data-o="donus" data-f="tarih"><?= e($D($s['donus'] ?? null)) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#mazeretizni-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="alert alert-info" data-ucretsiz<?= $s && $s['ucretsiz'] ? '' : ' hidden' ?>>İşçinin koruyucu aile izni <strong>ücretsizdir</strong> (4857 md. 74; 7578 s.K. md. 15): çocuğun teslim edildiği tarihten sonra isteği üzerine kullanılır.</div>
    <p class="muted" data-sunucu hidden>Bu yıl için tatil verisi tarayıcıda yok; sonucu görmek için "Hesapla"ya basın (sunucuda hesaplanır).</p>
    <div class="alert alert-warning" data-bayram<?= $s && $s['bayramEksik'] ? '' : ' hidden' ?>>Başlangıç yılı ya da ertesi yıl için dinî bayram tarihleri henüz tanımlı değil; iş günü sayımında ve işe dönüş tarihinde bayramlar dikkate alınmadı.</div>
    <div class="alert alert-info" data-amir<?= $s && $s['olay'] === 'amir_takdiri' ? '' : ' hidden' ?>>Amir izni yılda 10 gündür; zaruret hâlinde 10 gün daha verilebilir ve bu ikinci 10 gün yıllık izinden düşülür (öğretmenler hariç).</div>
    <p class="result-note">Süreler yasal asgaridir (4857 ek md. 2; 657 md. 104); iş sözleşmesi, toplu sözleşme ya da işyeri yönetmeliği daha uzun izin verebilir. Mazeret izni yıllık izinden düşülmez; işçinin koruyucu aile izni dışındakiler ücretlidir. Bilgilendirme amaçlıdır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="mazeretizni-js"><?= json_encode(Calculator::istemciVerisi($bayramlar), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('mazeretizni') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/mazeretizni.js')) ?>" defer></script>
<?php $this->end(); ?>
