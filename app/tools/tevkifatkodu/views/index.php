<?php
/** @var App\Core\View $this */
use App\Core\TextMatch;
use App\Tools\Tevkifatkodu\Rehber;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$goster = array_flip(array_column($sonuc, 'kod'));
$hesapUrl = path('/araclar/kdv-tevkifat-hesaplama');
$sayi = count($sonuc);
// Sunucu sıralaması (JS kapalıyken): eşleşenler puan sırasıyla önde, diğerleri gizli ve liste sırasıyla arkada.
$sirali = array_merge($sonuc, array_values(array_filter($liste, static fn (array $r): bool => !isset($goster[$r['kod']]))));
// Vurgu: eşleşen sözcükler <mark> (TextMatch::highlight önce kaçışlar); kod, rakamlı terim kod öneki ise işaretlenir.
$derli = trim($q) !== '' && !Rehber::bolumSorgusu($q) ? TextMatch::compile($q, Rehber::esAnlam(), Rehber::secenekler()) : null;
$rakamlar = $derli ? array_values(array_filter(TextMatch::terms($derli), 'ctype_digit')) : [];
$vurgu = static fn (string $s): string => $derli ? TextMatch::highlight($s, $derli) : e($s);
$kodVurgu = static function (string $kod) use ($rakamlar): string {
    foreach ($rakamlar as $t) {
        if (str_starts_with($kod, $t)) {
            return '<mark>' . e($kod) . '</mark>';
        }
    }
    return e($kod);
};
$turQ = $tur !== 'tumu' ? '&tur=' . rawurlencode($tur) : '';
?>
<div class="tool-layout" data-tevkifatkodu>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate role="search">
    <?php if ($hata): ?><div class="alert alert-error" id="tk-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <label class="fld"><span>İş, hizmet ya da mal türü veya kod</span>
      <input type="search" name="q" value="<?= e($q) ?>" maxlength="<?= Rehber::AZAMI_SORGU ?>" autocomplete="off" placeholder="Örn. temizlik, nakliye, inşaat, 612" aria-describedby="tk-ipucu">
      <small id="tk-ipucu">Birden çok sözcük yazarsanız hepsine uyan kodlar en uygundan başlayarak listelenir. Türkçe karakter şart değil (insaat = inşaat); yakın anlamlılar da aranır (kargo, catering, taşeron). Sayı kod başı olarak aranır (60 → 601–609).</small></label>
    <fieldset>
      <legend id="tk-tur-lbl">Tevkifat türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="tk-tur-lbl"<?= $hata ? ' aria-invalid="true" aria-describedby="tk-hata"' : '' ?>>
        <?php foreach (Rehber::TURLER as $k => $l): ?><label><input type="radio" name="tur" value="<?= e($k) ?>" <?= $tur === $k ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <button class="btn btn-primary btn-block" type="submit">Kodu bul</button>
    <p class="result-note mt-4">Kısmi tevkifatta KDV dahil tutar <?= e(tl($altSinir)) ?>&nbsp;TL'yi aşmıyorsa tevkifat uygulanmaz (KDV GUT I/C-2.1.3.4.1). Kodlar ve oranlar <a href="<?= e($hesapUrl) ?>">KDV tevkifatı hesaplama</a> aracıyla aynı listeden gelir.</p>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Bulunan kod</span><b data-o="sayi"><?= $sayi ?></b></div>
    <div class="alert alert-info tk-bos" data-o="bos"<?= $sayi ? ' hidden' : '' ?>>
      <p>Aramanıza uyan kod yok. Daha genel bir sözcük deneyin; tevkifat kapsamında sayılmayan işlemlerde KDV tevkifatı yapılmaz.</p>
      <p class="tk-oneri" data-o="oneri"<?= $oneri ? '' : ' hidden' ?>>Bunu mu demek istediniz? <?php if ($oneri): ?><a href="<?= e(path('/araclar/' . $tool['slug']) . '?q=' . rawurlencode($oneri) . $turQ) ?>"><?= e($oneri) ?></a><?php endif; ?></p>
    </div>
    <ul class="tk-list" id="tk-liste">
      <?php foreach ($sirali as $r): ?>
        <li data-kod="<?= e($r['kod']) ?>" data-hay="<?= e($r['hay']) ?>" data-tam="<?= $r['tam'] ? '1' : '0' ?>"<?= isset($goster[$r['kod']]) ? '' : ' hidden' ?>>
          <div class="tk-head"><span class="tk-kod" data-v><?= $kodVurgu($r['kod']) ?></span><span class="badge tk-oran"><?= e($r['oran'] . '/10') ?></span><span><?= $r['tam'] ? 'Tam tevkifat' : 'Kısmi tevkifat' ?></span></div>
          <p class="tk-ad" data-v><?= $vurgu($r['aciklama']) ?></p>
          <?php if ($r['kisa'] !== ''): ?><p class="tk-kisa" data-v><?= $vurgu($r['kisa']) ?></p><?php endif; ?>
          <?php if ($r['uyari'] !== ''): ?><p class="alert alert-warning tk-uyari" role="note"><strong>Kullanım kısıtı:</strong> <?= e($r['uyari']) ?></p><?php endif; ?>
          <div class="tk-alt">
            <span><?= $r['bolum'] !== '' ? 'KDV GUT ' . e($r['bolum']) : '' ?><?= $r['karsilik'] ? ' · kısmi karşılığı ' . e($r['karsilik']) : '' ?></span>
            <a href="<?= e($hesapUrl . '?kod=' . rawurlencode($r['kod'])) ?>" rel="nofollow">Bu kodla hesapla</a>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Oran, hesaplanan KDV'nin alıcı tarafından tevkif edilecek kısmıdır: 4/10, KDV'nin onda dördü demektir. Kod listesi GİB e-Fatura (UBL-TR) tevkifat kodlarıdır; bölüm numaraları KDV Genel Uygulama Tebliği'ne aittir.</p>
  </section>
</div>
<script type="application/json" id="tk-veri"><?= json_encode(Rehber::istemciVerisi($liste), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/textmatch.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/tevkifatkodu.js')) ?>" defer></script>
<?php $this->end(); ?>
