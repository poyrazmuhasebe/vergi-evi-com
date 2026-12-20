<?php
/**
 * İl sayfası /kurum-numaralari/il/{il} (KurumController::il): ilin kurumları türe göre gruplu (KurumController::IL_GRUPLARI), kart başına
 * ad (kurum sayfasına bağlantı), hizmet binası ilçesi, adres, öne çıkan santral (KurumRehberi::oneCikan) ve numara sayısı. Dizindeki kart
 * düzeni (kr-grup, kr-kart) kullanılır; "Tüm numaralar" kurum sayfasına gider (kartta açılmaz). Kopyala: assets/js/kurumlar.js.
 * @var App\Core\View $this
 * @var string $h1 sayfa başlığı (KurumController::ilBaslik; panelden değişen SEO başlığından bağımsız)
 * @var string $il il adı
 * @var array<string, list<array>> $gruplar tür => kurumlar
 * @var int $sayKurum
 * @var int $sayNo
 * @var ?string $sonGuncelleme
 * @var array<string, string> $digerIller slug => ad (kurumu olan diğer iller)
 */
use App\Controllers\KurumController as KC;
use App\Core\KurumRehberi as KR;

$this->layout('layouts/main', ['seo' => $seo]);
$sayi = static fn (int $n): string => number_format($n, 0, ',', '.');
$telA = static fn (string $t): string => '<span class="kr-tel-grup"><a class="kr-tel" href="tel:' . e(KR::telHref($t)) . '" data-kr-tel>' . e($t) . '</a>' . KR::araDugme($t) . '</span>';
?>
<div class="container kr-sayfa kr-il-sayfa">
  <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
  <header class="kr-bas">
    <h1><?= e($h1) ?></h1>
    <p class="lead"><?= e($il) ?> ilindeki <?= $sayi($sayKurum) ?> resmî kurumun adresi ve santral numarası, türe göre gruplu. Servis ve dahili numaralar (toplam <?= $sayi($sayNo) ?> numara) her kurumun kendi sayfasındadır.</p>
    <?php if (count($gruplar) > 1): ?>
    <nav class="kr-il-icindekiler" aria-label="Kurum türleri">
      <ul>
        <?php foreach ($gruplar as $tur => $ks): ?><li><a href="#kr-tur-<?= e($tur) ?>"><?= e(KC::IL_GRUPLARI[$tur] ?? (KR::TURLER[$tur] ?? $tur)) ?></a> <span class="kr-grup-say"><?= count($ks) ?></span></li><?php endforeach; ?>
      </ul>
    </nav>
    <?php endif; ?>
  </header>

  <?php foreach ($gruplar as $tur => $ks): ?>
  <section class="kr-grup" aria-labelledby="kr-tur-<?= e($tur) ?>">
    <h2 class="kr-grup-bas" id="kr-tur-<?= e($tur) ?>"><?= e(KC::IL_GRUPLARI[$tur] ?? (KR::TURLER[$tur] ?? $tur)) ?> <span class="kr-grup-say"><?= count($ks) ?> kurum</span></h2>
    <div class="kr-dizin">
    <?php foreach ($ks as $k): $kid = (int) $k['id']; $one = KR::oneCikan($k, 1); $n = count($k['numaralar']); ?>
      <article class="kurum kr-kart" id="kurum-<?= $kid ?>" aria-labelledby="kr-ad-<?= $kid ?>">
        <h3 class="kr-ad" id="kr-ad-<?= $kid ?>"><a href="<?= e(path(KR::sayfaYolu($k))) ?>"><?= e($k['ad']) ?></a></h3>
        <p class="kr-meta"><?php if ($k['ilce'] !== ''): ?><span><?= KR::binaFarkli($k) ? 'Bina: ' : '' ?><?= e($k['ilce']) ?></span><?php endif; ?><?php if ($k['kod'] !== ''): ?> <span class="kr-kod">Kod <?= e($k['kod']) ?></span><?php endif; ?><?php if ($k['aciklama'] !== ''): ?> <span class="kr-not"><?= e($k['aciklama']) ?></span><?php endif; ?></p>
        <?php if ($k['adres'] !== ''): ?><p class="kr-il-adres"><?= e($k['adres']) ?></p><?php endif; ?>
        <?php if ($one): ?>
        <ul class="kr-hizli">
          <li><span class="kr-etiket"><?= e($one[0]['birim'] !== '' ? $one[0]['birim'] : 'Telefon') ?></span> <?= $telA($one[0]['telefon']) ?></li>
        </ul>
        <?php else: ?><p class="kr-yalniz-dahili">Yalnız dahili numaralar</p><?php endif; ?>
        <a class="kr-tumu" href="<?= e(path(KR::sayfaYolu($k))) ?>">Tüm numaralar (<?= $n ?>)<span class="sr-only">: <?= e($k['ad']) ?></span></a>
      </article>
    <?php endforeach; ?>
    </div>
  </section>
  <?php endforeach; ?>

  <p class="kr-etiketler">Numaralar resmî kurum listelerinden<?php if ($sonGuncelleme): ?> (en son <time datetime="<?= e(date('Y-m-d', (int) strtotime($sonGuncelleme))) ?>"><?= e(tr_date($sonGuncelleme)) ?></time> güncellendi)<?php endif; ?> ve
    doğrulanmamış derlemeden gelir; kaynak etiketi her kurumun sayfasında numara başına yazılıdır. Kurumlar numaralarını değiştirebilir; önemli işlemlerden önce resmî siteden doğrulayın.</p>
  <p class="kr-il-diger"><a href="<?= e(path('/kurum-numaralari')) ?>">Tüm kurum numaraları rehberi</a> (arama, ilçe ve servis süzgeci)<?php if ($digerIller): ?> · Diğer iller: <?php $i = 0; foreach ($digerIller as $s => $ad): ?><?= $i++ ? ', ' : '' ?><a href="<?= e(path('/kurum-numaralari/il/' . $s)) ?>"><?= e($ad) ?></a><?php endforeach; ?><?php endif; ?></p>
  <p class="sr-only" aria-live="polite" data-kr-duyuru></p>
</div>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/kurumlar.js')) ?>" defer></script>
<?php $this->end(); ?>
