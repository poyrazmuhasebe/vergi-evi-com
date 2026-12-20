<?php
/**
 * /kurum-numaralari — "telefon rehberi" düzeni (Tasarım B, 2026-12): büyük arama + tür (bölümlü seçim) ve il/ilçe/servis
 * süzgeçleri, veriden türetilen kısa hat şeridi, dizin/ayrıntı sonuç bölümü (partials/kurum-sonuc), talep bölümü (partials/kurum-talep).
 * JS (assets/js/kurumlar.js): anlık süzgeç (?parca=1), kartta "Tüm numaralar", kopyala düğmeleri + aria-live bildirimi.
 * @var App\Core\View $this
 */
use App\Core\KurumRehberi as KR;

$this->layout('layouts/main', ['seo' => $seo]);
$turSay = $turSay ?? [];
$iller = $iller ?? [];
$kisaHatlar = $kisaHatlar ?? [];
$sayi = static fn (int $n): string => number_format($n, 0, ',', '.');
?>
<div class="container kr-sayfa">
  <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
  <header class="kr-bas">
    <?php $bant = \App\Core\PageImages::banner('genel', 'kurum-numaralari', 'list'); ?>
    <div<?= $bant !== '' ? ' class="has-bant liste-bant"' : '' ?>><?= $bant ?><div>
    <h1>Resmî Kurum Numaraları</h1>
    <?php
    // Kapsam cümlesi veriden: il sayfası olan il sayısı (GİB il rehberiyle 81 il), toplam kurum ve numara. Yalnız İstanbul ve Ankara
    // varken (il rehberi öncesi kurulum) eski cümle; "yalnız İstanbul" iddiası veriyle çelişmez.
    $yalnizIstanbulAnkara = array_diff(array_keys($iller), ['istanbul', 'ankara', 'türkiye geneli']) === [];
    $ilSay = count($ilSayfalari ?? []);
    ?>
    <?php if ($yalnizIstanbulAnkara && isset($iller['istanbul'])): ?>
    <p class="lead">İstanbul'daki vergi daireleri, SGK il müdürlükleri ve sosyal güvenlik merkezleri ile Ankara'daki bakanlık, başkanlık ve genel müdürlük santralleri; VİMER 189 ve ALO 170 gibi ülke geneli hatlar dahil <?= $sayi($toplamKurum) ?> kurum, <?= $sayi($toplamNo) ?> numara. Diğer illerin numaraları henüz eklenmedi.</p>
    <?php else: ?>
    <p class="lead">Türkiye'nin <?= $sayi($ilSay) ?> ilindeki vergi daireleri ve defterdarlık birimleri, İstanbul'daki SGK merkezleri ve diğer resmî kurumların santral, servis ve dahili numaraları; ülke geneli hatlar dahil <?= $sayi($toplamKurum) ?> kurum, <?= $sayi($toplamNo) ?> numara.</p>
    <?php endif; ?>
    </div></div>
    <?php
    // İl bağlantıları kapalı kutuda: açık listede 81 bağlantı telefonda arama kutusunu ilk ekranın çok altına iter. Bağlantılar
    // HTML'de durur (il sayfalarına iç bağlantı); kutu tek dokunuşla açılır.
    ?>
    <?php if (!empty($ilSayfalari)): ?>
    <details class="kr-il-kap">
      <summary><?= $sayi($ilSay) ?> ilin kurum listeleri</summary>
      <nav class="kr-il-baglanti" aria-label="İllere göre kurum listeleri">
        <ul>
          <?php foreach ($ilSayfalari as $s => $x): ?><li><a href="<?= e(path('/kurum-numaralari/il/' . $s)) ?>"><?= e($x['ad']) ?> kurumları</a> <span class="kr-grup-say"><?= $sayi($x['say']) ?></span></li><?php endforeach; ?>
        </ul>
      </nav>
      <?php if (!empty($ilSayfasinda)): ?><p class="kr-il-not">Aşağıdaki listede İstanbul kurumları ve ülke geneli hatlar var; diğer illerin <?= $sayi((int) $ilSayfasinda) ?> vergi dairesi ve defterdarlık birimi il sayfalarında, aramada hepsi çıkar.</p><?php endif; ?>
    </details>
    <?php endif; ?>
    <p class="kr-bas-eylem"><a href="#numara-talebi">Numara öner ya da hata bildir</a></p>
  </header>

  <form class="kr-ara" method="get" action="<?= e(path('/kurum-numaralari')) ?>" role="search" aria-label="Kurum numaralarında ara" data-kurum-filtre>
    <label class="kr-ara-etiket" for="kq">Kurum, ilçe, servis ya da numara</label>
    <div class="kr-ara-kutu">
      <?= icon('search', 'ico kr-ara-ico') ?>
      <input type="search" id="kq" name="q" value="<?= e($f['q']) ?>" placeholder="ör. Kadıköy sicil, ssk Bakırköy, vimer, 0212 453" autocomplete="off" spellcheck="false"
        enterkeyhint="search" maxlength="80" aria-controls="kr-sonuc" aria-describedby="kr-sayi">
      <button class="btn btn-primary" type="submit">Ara</button>
    </div>
    <fieldset class="kr-tur">
      <legend class="sr-only">Kurum türü</legend>
      <div class="seg">
        <label><input type="radio" name="tur" value=""<?= $f['tur'] === '' ? ' checked' : '' ?>><span>Tümü <small><?= $sayi($toplamKurum) ?></small></span></label>
        <?php foreach (KR::TURLER as $k => $l): if (empty($turSay[$k])) { continue; } ?><label><input type="radio" name="tur" value="<?= e($k) ?>"<?= $f['tur'] === $k ? ' checked' : '' ?>><span><?= e($l) ?> <small><?= (int) $turSay[$k] ?></small></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <?php $ekSay = (int) (($f['il'] ?? '') !== '') + (int) ($f['ilce'] !== '') + (int) ($f['servis'] !== '') + (int) $f['resmi']; ?>
    <details class="kr-ek-kap"<?= $ekSay ? ' open' : '' ?>>
    <summary>Daha fazla süzgeç: il, ilçe, servis<?php if ($ekSay): ?> <span class="badge"><?= $ekSay ?> seçili</span><?php endif; ?></summary>
    <div class="kr-ek">
      <?php if (count($iller) > 1): ?>
      <div class="fld">
        <label for="kil">İl</label>
        <select id="kil" name="il">
          <option value="">Tümü</option>
          <?php foreach ($iller as $k => $l): ?><option value="<?= e($l) ?>"<?= ($f['il'] ?? '') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="fld">
        <label for="kilce">İlçe</label>
        <select id="kilce" name="ilce">
          <option value="">Tümü</option>
          <?php foreach ($ilceler as $k => $l): ?><option value="<?= e($l) ?>"<?= $f['ilce'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="fld">
        <label for="kservis">Servis</label>
        <select id="kservis" name="servis">
          <option value="">Tümü</option>
          <?php foreach (KR::SERVISLER as $k => [$l]): ?><option value="<?= e($k) ?>"<?= $f['servis'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </div>
      <label class="check kr-resmi"><input type="checkbox" name="resmi" value="1"<?= $f['resmi'] ? ' checked' : '' ?>> Yalnız resmî kaynaklı</label>
      <a class="btn btn-ghost btn-sm kr-temizle" href="<?= e(path('/kurum-numaralari')) ?>" data-kurum-temizle>Tüm süzgeçleri temizle</a>
    </div>
    </details>
  </form>

  <?php if ($kisaHatlar): ?>
  <section class="kr-kisa" aria-labelledby="kr-kisa-bas">
    <h2 id="kr-kisa-bas" class="kr-kisa-bas">Sık aranan kısa hatlar</h2>
    <ul class="kr-kisa-liste">
      <?php foreach ($kisaHatlar as $h): ?>
      <li>
        <a class="kr-tel kr-kisa-no" href="tel:<?= e(KR::telHref($h['telefon'])) ?>" data-kr-tel><?= e($h['telefon']) ?></a><?= KR::araDugme($h['telefon']) ?>
        <a class="kr-kisa-ad" href="<?= e(path($h['yol'])) ?>"><?= e($h['kurum']) ?></a>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <div class="kr-durum">
    <p class="kr-sayi" id="kr-sayi" aria-live="polite" data-kurum-sayi><?= e(App\Controllers\KurumController::sayiMetni($f, $sayKurum, $sayNo, $sayfa, $toplamSayfa)) ?></p>

  </div>
  <?= $this->insert('partials/kurum-sonuc', ['f' => $f, 'gorunen' => $gorunen, 'sayfa' => $sayfa, 'toplamSayfa' => $toplamSayfa, 'sayKurum' => $sayKurum, 'sayNo' => $sayNo, 'vurgu' => $vurgu ?? [], 'oneri' => $oneri ?? null]) ?>
  <p class="kr-etiketler">Kaynak etiketleri: etiketsiz numara resmî kurum listesinden alınmıştır;
      <span class="badge badge-warn">Doğrulanmamış</span> kullanıcı derlemesidir;
      <span class="badge badge-info">Ziyaretçi bildirimi, yönetici onaylı</span> ziyaretçi talebiyle eklenip incelenmiştir.
      Kurumlar numaralarını değiştirebilir; önemli işlemlerden önce resmî siteden doğrulayın.</p>
  <p class="sr-only" aria-live="polite" data-kr-duyuru></p>
  <?= $this->insert('partials/kurum-talep', ['talep' => $talep ?? ['acik' => false, 'tamam' => null]]) ?>
</div>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/kurumlar.js')) ?>" defer></script>
<script src="<?= e(asset('js/derin-baglanti.js')) ?>" defer></script>
<?php if (!empty($talep['acik']) || ($talep['tamam'] ?? null) !== null): ?><script src="<?= e(asset('js/kurum-talep.js')) ?>" defer></script><?php endif; ?>
<?php $this->end(); ?>
