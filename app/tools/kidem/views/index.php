<?php
/** @var App\Core\View $this */
use App\Core\Tax;
use App\Tools\Kidem\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$damgaBinde = str_replace('.', ',', Tax::get('damga_ucret_binde'));
$yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
$T = static fn (float $n): string => tl($n) . ' TL';
$msgs = [];
if ($s) {
    if (!$s['nedenHak']) {
        $msgs[] = 'Seçilen çıkış nedeninde kıdem tazminatı hakkı doğmaz.';
    } elseif (!$s['yilSarti']) {
        $msgs[] = 'Kıdem tazminatı için aynı işverende en az 1 yıl çalışma gerekir; hizmet süresi 1 yılın altında.';
    }
    if ($s['hak'] && $s['tavanUygulandi']) {
        $msgs[] = 'Giydirilmiş ücret kıdem tavanını aşıyor; hesapta tavan (' . tl($s['tavan']) . ' TL) kullanıldı.';
    }
    $cikisYil = (int) substr($in['cikis'], 0, 4);
    $ilkTavan = Calculator::ilkTavanKaydi();
    if ($in['tavan'] === '' && $in['cikis'] < $ilkTavan) {
        $msgs[] = 'Çıkış tarihi kayıtlı ilk kıdem tavanından (' . date('d.m.Y', strtotime($ilkTavan)) . ') önce; o tarihte geçerli kıdem tavanını gelişmiş ayarlardan girin.';
    }
    if ($in['tavan'] === '' && $cikisYil > (int) $yil) {
        $msgs[] = 'Çıkış tarihi ' . $yil . ' yılından sonra; hesapta ' . $yil . ' tavanı kullanıldı. O tarihte geçerli kıdem tavanını gelişmiş ayarlardan girin.';
    }
    if ($s['ek'] && !$s['ihbarHak']) {
        $msgs[] = 'Seçilen çıkış nedeninde işçiye ihbar tazminatı ödenmez; yalnızca izin ücreti hesaplandı.';
    }
    if ($s['ek'] && $s['izin']['sgkTavanUygulandi']) {
        $msgs[] = Calculator::sgkSinirMesaji($s['izin']);
    }
}
$ih = $s['ihbar'] ?? null;
$iz = $s['izin'] ?? null;
// Erişilebilirlik: sunucu hatasında hatalı alan işaretlenir ve hata mesajına bağlanır.
$hataAlan = $hataAlan ?? null;
// $hataAlan tek alan adı ya da iki alanı birden ilgilendiren hatalarda alan adı dizisidir.
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="kidem-hata"' : '';
?>
<div class="tool-layout" data-kidem>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="kidem-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="kidem-hata" role="alert" data-err-ssr><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kidem-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <label class="fld"><span>İşe giriş tarihi</span><input type="date" name="giris" value="<?= e($in['giris']) ?>" required<?= $inv('giris') ?>></label>
      <label class="fld"><span>İşten çıkış tarihi</span><input type="date" name="cikis" value="<?= e($in['cikis']) ?>" required<?= $inv('cikis') ?>></label>
    </div>
    <label class="fld"><span>Son aylık brüt ücret</span>
      <span class="input-suffix"><input type="text" name="brut" inputmode="decimal" autocomplete="off" value="<?= e($in['brut']) ?>" placeholder="Örn. 45.000,00" required<?= $inv('brut') ?>><b>TL</b></span>
      <?php /* Netten brüte her ay farklı brüt verir (kümülatif vergi) ve yalnız yürürlükteki yılın parametreleriyle hesaplar;
         bu yüzden yol, çıkış ayının satırına ve o yıla bağlanır. Gömmede site içi bağlantı basılmaz. */ ?>
      <small>Çıkış tarihindeki aylık brüt (çıplak) ücret; son bordroda yazar.<?php if (!App\Core\Embed::active()): ?> Bordro yoksa ve çıkış <?= e($yil) ?> içindeyse yan haklar hariç neti <a href="<?= e(path('/araclar/netten-brute-maas-hesaplama')) ?>">Netten Brüte Maaş Hesaplama</a> aracına girin, tablodan çıkış ayının "Gereken brüt" değerini alın.<?php endif; ?></small>
    </label>
    <label class="fld"><span>Düzenli ek ödemeler (aylık)</span>
      <span class="input-suffix"><input type="text" name="ekler" inputmode="decimal" autocomplete="off" value="<?= e($in['ekler']) ?>" placeholder="Örn. 3.000,00"<?= $inv('ekler') ?>><b>TL</b></span>
      <small>Yemek, yol, düzenli prim, ikramiyenin aylık karşılığı gibi süreklilik gösteren brüt ödemeler.</small>
    </label>
    <label class="fld"><span>Çıkış nedeni</span>
      <select name="neden"<?= $inv('neden') ?>>
        <?php foreach (Calculator::NEDENLER as $k => $n): ?><option value="<?= e($k) ?>"<?= $in['neden'] === $k ? ' selected' : '' ?>><?= e($n[0]) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="check"><input type="checkbox" name="ek" value="1"<?= $in['ek'] ? ' checked' : '' ?>> İhbar tazminatını ve kullanılmamış izin ücretini de hesapla</label>
    <div class="fld-row mt-3" data-ek-fields>
      <label class="fld"><span>Kullanılmamış izin</span>
        <span class="input-suffix"><input type="text" name="izin" inputmode="decimal" autocomplete="off" value="<?= e($in['izin']) ?>" placeholder="Örn. 12"<?= $inv('izin') ?>><b>gün</b></span></label>
      <label class="fld"><span>Kümülatif GV matrahı</span>
        <span class="input-suffix"><input type="text" name="kum" inputmode="decimal" autocomplete="off" value="<?= e($in['kum']) ?>" placeholder="Örn. 344.250,00"<?= $inv('kum') ?>><b>TL</b></span>
        <small>Çıkış ayının normal ücreti dahil yıl içi toplam.</small></label>
    </div>
    <div class="fld-row" data-ek-fields>
      <label class="fld"><span>Çıkış ayının diğer SGK matrahı</span>
        <span class="input-suffix"><input type="text" name="sgkAy" inputmode="decimal" autocomplete="off" value="<?= e($in['sgkAy']) ?>" placeholder="Örn. 45.000,00"<?= $inv('sgkAy') ?>><b>TL</b></span>
        <small>Çıkış ayında izin ücreti dışında SGK'ya bildirilen prime esas kazanç (ör. son ayın kıst ücreti). Boş: 0.</small></label>
      <label class="fld"><span>Çıkış ayının prim günü</span>
        <span class="input-suffix"><input type="text" name="sgkGun" inputmode="numeric" autocomplete="off" value="<?= e($in['sgkGun']) ?>" placeholder="Boş: çıkış tarihinden"<?= $inv('sgkGun') ?>><b>gün</b></span>
        <small>0–30. İzin ücretinin SGK kesintisi prim günü × günlük üst sınır (<?= tl(Tax::sgkCeiling() / 30) ?>&nbsp;TL) tutarına kadar hesaplanır (5510 md. 82). Boş: çıkış tarihindeki ayın günü (ay sonunda 30).</small></label>
    </div>
    <details class="adv"<?= $in['tavan'] !== '' ? ' open' : '' ?>>
      <summary>Kıdem tavanını elle gir</summary>
      <label class="fld mt-3"><span>Kıdem tazminatı tavanı</span>
        <span class="input-suffix"><input type="text" name="tavan" inputmode="decimal" autocomplete="off" value="<?= e($in['tavan']) ?>" placeholder="Boş: çıkış tarihine göre otomatik"<?= $inv('tavan') ?>><b>TL</b></span>
        <small><?= e($yil) ?> tavanları: <?= tl(Tax::float('kidem_tavani_1')) ?>&nbsp;TL ve <?= e(date('d.m.Y', strtotime(Tax::get('kidem_tavani_2_baslangic')) ?: time())) ?> tarihinden itibaren <?= tl(Tax::float('kidem_tavani_2')) ?>&nbsp;TL. Daha eski çıkışlarda o dönemin tavanını girin.</small>
      </label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Kıdem tazminatını hesapla</button>
    <?php if (!App\Core\Embed::active()): ?>
    <div class="mt-2">
      <?php /* Formdaki değerler GET ile işten çıkış aracına taşınır (JS gerekmez; aynı alan adları). */ ?>
      <button class="btn btn-ghost btn-sm" type="submit" formaction="<?= e(path('/araclar/isten-cikis-hesaplama')) ?>" formmethod="get" formnovalidate data-tum-haklar>Tüm hakları birlikte hesapla</button>
      <small class="muted arac-not">Kıdem ve ihbar tazminatı, kullanılmamış izin ücreti ve son ay maaşı tek tabloda (İşten Çıkış Hesaplama).</small>
    </div>
    <?php endif; ?>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="baslik"><?= $s && $s['ek'] ? 'Toplam net ödeme' : 'Net kıdem tazminatı' ?></span><b data-o="anaNet"><?= $s ? $T($s['ek'] ? $s['toplamNet'] : $s['kidemNet']) : '—' ?></b></div>
    <div class="alert alert-info" data-o-msg <?= $msgs ? '' : 'hidden' ?>><?php foreach ($msgs as $m): ?><p class="mb-0"><?= e($m) ?></p><?php endforeach; ?></div>
    <table class="tbl" id="kidem-sonuc">
      <caption class="sr-only">Kıdem tazminatı hesap sonucu</caption>
      <tbody>
        <tr><td>Hizmet süresi</td><td class="r" data-o="sure"><?= $s ? e($s['sure']['yil'] . ' yıl ' . $s['sure']['ay'] . ' ay ' . $s['sure']['gun'] . ' gün') : '—' ?></td></tr>
        <tr><td>Giydirilmiş aylık brüt ücret</td><td class="r" data-o="giydirilmis"><?= $s ? $T($s['giydirilmis']) : '—' ?></td></tr>
        <tr><td>Kıdem tavanı (çıkış tarihine göre)</td><td class="r" data-o="tavan"><?= $s ? $T($s['tavan']) : '—' ?></td></tr>
        <tr><td>Hesaba esas ücret</td><td class="r" data-o="esas"><?= $s ? $T($s['esas']) : '—' ?></td></tr>
        <tr><td>Brüt kıdem tazminatı</td><td class="r" data-o="kidemBrut"><?= $s ? $T($s['kidemBrut']) : '—' ?></td></tr>
        <tr><td>Gelir vergisi</td><td class="r">İstisna</td></tr>
        <tr><td>Damga vergisi (binde <?= e($damgaBinde) ?>)</td><td class="r" data-o="kidemDamga"><?= $s ? '−' . $T($s['kidemDamga']) : '—' ?></td></tr>
        <tr class="total"><td>Net kıdem tazminatı</td><td class="r" data-o="kidemNet"><?= $s ? $T($s['kidemNet']) : '—' ?></td></tr>
      </tbody>
    </table>
    <div data-ek-wrap <?= $ih ? '' : 'hidden' ?>>
      <table class="tbl mt-4" id="kidem-ek">
        <caption class="sr-only">İhbar tazminatı ve izin ücreti</caption>
        <tbody>
          <tr><td>İhbar süresi</td><td class="r" data-o="ihbarHafta"><?= $ih ? (int) $ih['hafta'] . ' hafta' : '—' ?></td></tr>
          <tr><td>Brüt ihbar tazminatı</td><td class="r" data-o="ihbarBrut"><?= $ih ? $T($ih['brut']) : '—' ?></td></tr>
          <tr><td>Gelir vergisi (ihbar)</td><td class="r" data-o="ihbarGv"><?= $ih ? '−' . $T($ih['gv']) : '—' ?></td></tr>
          <tr><td>Damga vergisi (ihbar)</td><td class="r" data-o="ihbarDamga"><?= $ih ? '−' . $T($ih['damga']) : '—' ?></td></tr>
          <tr class="total"><td>Net ihbar tazminatı</td><td class="r" data-o="ihbarNet"><?= $ih ? $T($ih['net']) : '—' ?></td></tr>
          <tr><td>Brüt izin ücreti</td><td class="r" data-o="izinBrut"><?= $iz ? $T($iz['brut']) : '—' ?></td></tr>
          <tr><td>SGK işçi + işsizlik payı</td><td class="r" data-o="izinSgk"><?= $iz ? '−' . $T($iz['sgk']) : '—' ?></td></tr>
          <tr><td>Gelir vergisi (izin)</td><td class="r" data-o="izinGv"><?= $iz ? '−' . $T($iz['gv']) : '—' ?></td></tr>
          <tr><td>Damga vergisi (izin)</td><td class="r" data-o="izinDamga"><?= $iz ? '−' . $T($iz['damga']) : '—' ?></td></tr>
          <tr class="total"><td>Net izin ücreti</td><td class="r" data-o="izinNet"><?= $iz ? $T($iz['net']) : '—' ?></td></tr>
          <tr><td>Toplam brüt</td><td class="r" data-o="toplamBrut"><?= $s ? $T($s['toplamBrut']) : '—' ?></td></tr>
          <tr class="total"><td>Toplam net ödeme</td><td class="r" data-o="toplamNet"><?= $s ? $T($s['toplamNet']) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kidem-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Formül: min(giydirilmiş ücret, tavan) × (yıl + ay / 12 + gün / 365). Kıdem tazminatı gelir vergisinden istisnadır; damga vergisi binde <?= e($damgaBinde) ?>. İhbar ve izin ücreti kümülatif matraha göre ücret tarifesinden vergilendirilir. Oran ve tutarlar <?= e($yil) ?> yılında yürürlükte olanlardır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="kidem-nedenler"><?= json_encode(Calculator::NEDENLER, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kidem') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kidem.js')) ?>" defer></script>
<?php $this->end(); ?>
