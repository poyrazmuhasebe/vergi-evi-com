<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Core\Tax;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="dogumizni-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$D = static fn (?string $t): string => $t === null ? '—' : substr($t, 8, 2) . '.' . substr($t, 5, 2) . '.' . substr($t, 0, 4);
$G = static fn (?float $n): string => $n === null ? '—' : Num::format($n, 0) . ' gün';
$T = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$odenek = $s !== null && $in['pek'] !== '';
?>
<div class="tool-layout" data-dogumizni>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="dogumizni-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="dogumizni-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <label class="fld"><span>Tahmini doğum tarihi</span><input type="date" name="tahmini" value="<?= e($in['tahmini']) ?>" required<?= $inv('tahmini') ?>></label>
      <label class="fld"><span>Gerçekleşen doğum tarihi</span><input type="date" name="gercek" value="<?= e($in['gercek']) ?>"<?= $inv('gercek') ?>><small>Doğum olduysa girin; boşsa tahmini tarih esas alınır.</small></label>
    </div>
    <fieldset>
      <legend id="di-cogul-lbl">Gebelik</legend>
      <div class="seg" role="radiogroup" aria-labelledby="di-cogul-lbl">
        <label><input type="radio" name="cogul" value="0"<?= $chk('cogul', '0') ?>><span>Tekil</span></label>
        <label><input type="radio" name="cogul" value="1"<?= $chk('cogul', '1') ?>><span>Çoğul (ikiz vb.)</span></label>
      </div>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Kaçıncı doğum</span>
        <select name="sira"<?= $inv('sira') ?>>
          <option value="1"<?= $in['sira'] === '1' ? ' selected' : '' ?>>Birinci</option>
          <option value="2"<?= $in['sira'] === '2' ? ' selected' : '' ?>>İkinci</option>
          <option value="3"<?= $in['sira'] === '3' ? ' selected' : '' ?>>Üçüncü ve sonrası</option>
        </select>
      </label>
    </div>
    <label class="check"><input type="checkbox" name="engelli" value="1"<?= $in['engelli'] === '1' ? ' checked' : '' ?>> Çocuk engelli doğdu (yarım çalışma 360 gün)</label>
    <details class="adv"<?= $in['baslama'] !== '' ? ' open' : '' ?>>
      <summary>Doktor onayıyla izne geç çıkma</summary>
      <label class="fld"><span>İzne başlama tarihi</span><input type="date" name="baslama" value="<?= e($in['baslama']) ?>"<?= $inv('baslama') ?>>
        <small>Boşsa doğumdan 8 hafta (çoğulda 10 hafta) önce. En geç doğumdan 2 hafta önce; çalışılan günler doğum sonrasına eklenir.</small></label>
    </details>
    <details class="adv"<?= $in['pek'] !== '' ? ' open' : '' ?>>
      <summary>Analık ödeneği (SGK doğum parası)</summary>
      <div class="fld-row">
        <label class="fld"><span>Son 12 ayın prime esas kazancı</span>
          <span class="input-suffix"><input type="text" name="pek" inputmode="decimal" autocomplete="off" value="<?= e($in['pek']) ?>" placeholder="Örn. 396.360,00"<?= $inv('pek') ?>><b>TL</b></span></label>
        <label class="fld"><span>Son 12 aydaki prim günü</span>
          <span class="input-suffix"><input type="text" name="prim" inputmode="numeric" autocomplete="off" value="<?= e($in['prim']) ?>" placeholder="Örn. 360"<?= $inv('prim') ?>><b>gün</b></span></label>
      </div>
    </details>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>İşe dönüş tarihi</span><b data-o="iseDonus" data-f="tarih"><?= $D($s['iseDonus'] ?? null) ?></b></div>
    <div class="alert alert-warning" data-eski<?= $s && $s['eskiKural'] ? '' : ' hidden' ?>>Doğum 01.05.2026'dan önce: o tarihte doğum sonrası izin 8 haftaydı. 7578 sayılı Kanunun geçiş hükmüne göre 01.04.2026 itibarıyla doğumdan itibaren 24 haftayı doldurmamış olanlar 10 iş günü içinde talep ederek 8 hafta ek izin kullanabilir; tarihleri bu açıdan kontrol edin.</div>
    <div class="table-wrap">
      <table class="tbl" id="dogumizni-sonuc">
        <caption class="sr-only">Doğum izni planı</caption>
        <tbody>
          <tr><td>İzne başlama</td><td class="r" data-o="izinBaslangic" data-f="tarih"><?= $D($s['izinBaslangic'] ?? null) ?></td></tr>
          <tr><td>Doğum</td><td class="r" data-o="dogum" data-f="tarih"><?= $D($s['dogum'] ?? null) ?></td></tr>
          <tr><td>Doğumdan önce kullanılan</td><td class="r" data-o="kullanilanOncesi" data-f="gun"><?= $G($s['kullanilanOncesi'] ?? null) ?></td></tr>
          <tr><td>Doğum sonrasına aktarılan</td><td class="r" data-o="aktarilan" data-f="gun"><?= $G($s['aktarilan'] ?? null) ?></td></tr>
          <tr><td>Doğum sonrası izin</td><td class="r" data-o="sonrasiGun" data-f="gun"><?= $G($s['sonrasiGun'] ?? null) ?></td></tr>
          <tr><td>Analık izninin son günü</td><td class="r" data-o="izinBitis" data-f="tarih"><?= $D($s['izinBitis'] ?? null) ?></td></tr>
          <tr class="total"><td>Toplam analık izni</td><td class="r" data-o="toplamGun" data-f="gun"><?= $G($s['toplamGun'] ?? null) ?></td></tr>
          <tr><td>İşe dönüş</td><td class="r" data-o="iseDonus" data-f="tarih"><?= $D($s['iseDonus'] ?? null) ?></td></tr>
          <tr><td>Yarım çalışma (<span data-o="yarimGun" data-f="gun"><?= $G($s['yarimGun'] ?? null) ?></span>) son günü</td><td class="r" data-o="yarimBitis" data-f="tarih"><?= $D($s['yarimBitis'] ?? null) ?></td></tr>
          <tr><td>İsteğe bağlı ücretsiz izin en geç</td><td class="r" data-o="ucretsizBitis" data-f="tarih"><?= $D($s['ucretsizBitis'] ?? null) ?></td></tr>
          <tr><td>Babalık izni (eşe)</td><td class="r" data-o="babalikGun" data-f="gun"><?= $G($s['babalikGun'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="table-wrap" data-odenek<?= $odenek ? '' : ' hidden' ?>>
      <table class="tbl" id="dogumizni-odenek">
        <caption>Analık ödeneği</caption>
        <tbody>
          <tr><td>Günlük kazanç</td><td class="r" data-o="gunlukKazanc"><?= $T($odenek ? $s['gunlukKazanc'] : null) ?></td></tr>
          <tr><td>Günlük ödenek (2/3)</td><td class="r" data-o="gunlukOdenek"><?= $T($odenek ? $s['gunlukOdenek'] : null) ?></td></tr>
          <tr><td>Ödenek günü</td><td class="r" data-o="odenekGun" data-f="gun"><?= $G($odenek ? $s['odenekGun'] : null) ?></td></tr>
          <tr class="total"><td>Toplam analık ödeneği</td><td class="r" data-o="analikOdenegi"><?= $T($odenek ? $s['analikOdenegi'] : null) ?></td></tr>
        </tbody>
      </table>
      <p class="result-note" data-hak<?= $odenek && !$s['odenekHakki'] ? '' : ' hidden' ?>>Analık ödeneği için doğumdan önceki 1 yılda en az <?= e(Tax::get('raporparasi_prim_sarti', '90')) ?> gün kısa vadeli sigorta primi bildirilmiş olmalıdır.</p>
    </div>
    <div class="table-wrap">
      <table class="tbl" id="dogumizni-yarim">
        <caption>Yarım çalışma ödeneği (İŞKUR, koşulları sağlanırsa)</caption>
        <tbody>
          <tr><td>Ödenek günü</td><td class="r" data-o="yarimOdenekGun" data-f="gun"><?= $G($s['yarimOdenekGun'] ?? null) ?></td></tr>
          <tr><td>Brüt ödenek</td><td class="r" data-o="yarimOdenekBrut"><?= $T($s['yarimOdenekBrut'] ?? null) ?></td></tr>
          <tr><td>Damga vergisi</td><td class="r" data-o="yarimOdenekDamga"><?= $T($s['yarimOdenekDamga'] ?? null) ?></td></tr>
          <tr class="total"><td>Net ödenek</td><td class="r" data-o="yarimOdenekNet"><?= $T($s['yarimOdenekNet'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#dogumizni-sonuc">Planı kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Süreler 7578 sayılı Kanunla (RG 01.05.2026) değişen 4857 md. 74'e göredir: doğum öncesi 8, sonrası 16 hafta. Ödenekler <?= e((string) \App\Core\BaslikYili::aracYili($tool['slug'])) ?> asgari ücretiyle hesaplanır; ödeme ayındaki tutara göre değişir. Hekim raporuyla uzatma ve doğumdan önce kullanılan raporlu günler ayrıca değerlendirilir.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('dogumizni') ?>
<script src="<?= e(asset('js/tools/dogumizni.js')) ?>" defer></script>
<?php $this->end(); ?>
