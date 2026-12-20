<?php
/**
 * Kurum sayfası /kurum-numaralari/{slug} (KurumController::goster): tüm numaralar (tel: + Ara + kopyala), hizmet binası notu, iletişim,
 * kaynak ve son güncelleme, aynı tür/ildeki yakın kurumlar, talep bağlantıları. Kopyala ve bildirim: assets/js/kurumlar.js.
 * @var App\Core\View $this
 * @var array $k kurum (publicData; numaralar dahil)
 * @var list<array> $santral öne çıkan numaralar (KurumRehberi::oneCikan)
 * @var list<array> $yakin aynı tür ve ildeki kurumlar
 * @var string $tur tür etiketi
 * @var ?string $sonGuncelleme
 * @var string $cevap H1 altındaki tek cümlelik cevap (KurumController::cevapCumlesi; boş olabilir)
 * @var list<array> $hatlar sık aranan ilgili hatlar (KurumRehberi::ilgiliHatlar)
 * @var list<array{url:string,title:string}> $hesaplar ilgili araç ve sayfalar (KurumController::ilgiliHesaplar)
 */
use App\Core\KurumRehberi as KR;

$this->layout('layouts/main', ['seo' => $seo]);
$kid = (int) $k['id'];
$bina = KR::binaNotu($k);
$talep = static fn (string $t): string => path('/kurum-numaralari') . '?talep=' . $t . '&kurum=' . $kid . '#numara-talebi';
$n = count($k['numaralar']);
$dahiliSay = count(array_filter($k['numaralar'], static fn ($x) => trim((string) $x['telefon']) === '' && empty($x['eski'])));
$eskiSay = count(array_filter($k['numaralar'], static fn ($x) => !empty($x['eski'])));
$kaynaklar = KR::kaynakParcala((string) $k['kaynak']);
$ilkKaynak = $k['kaynak_turu'] === 'resmi' ? ($kaynaklar[0] ?? null) : null;
// Kaynak bağlantısı yalnız kamu alanına verilir; diğer adresler bağlantısız ad olarak kalır
$kaynakHtml = static fn (array $p): string => KR::resmiAdresMi($p['url'])
    ? '<a href="' . e((string) $p['url']) . '" rel="noopener">' . e($p['ad']) . '</a>' : e($p['ad']);
?>
<div class="container kr-sayfa kr-kurum-sayfa">
  <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
  <article class="kr-kurum" id="kurum-<?= $kid ?>" aria-labelledby="kr-h1">
    <header class="kr-bas">
      <h1 id="kr-h1"><?= e($k['ad']) ?> Telefon Numaraları</h1>
      <?php if ($cevap !== ''): ?><p class="kr-cevap"><?= e($cevap) ?></p><?php endif; ?>
      <p class="kr-bagimsiz">Site Adı bağımsız bir bilgi sitesidir; <?= e($k['ad']) ?> ile bağlantısı yoktur.<?php if ($ilkKaynak): ?> Bilgiler <?= $kaynakHtml($ilkKaynak) ?> <?= $ilkKaynak['url'] !== null ? 'sayfasından' : 'kaynağından' ?><?php if ($sonGuncelleme): ?> <time datetime="<?= e(date('Y-m-d', (int) strtotime($sonGuncelleme))) ?>"><?= e(tr_date($sonGuncelleme)) ?></time> tarihinde<?php endif; ?> alınmıştır.<?php elseif ($k['kaynak_turu'] !== 'resmi'): ?> Bu sayfadaki numaralar resmî kaynakla doğrulanmamış bir derlemeden gelir.<?php endif; ?></p>
      <p class="kr-meta kr-kurum-meta">
        <span class="badge"><?= e($tur) ?></span>
        <?php if ($k['ilce'] !== '' || $k['il'] !== ''): ?><span><?= KR::binaFarkli($k) ? 'Hizmet binası: ' : '' ?><?= e(trim($k['ilce'] . ($k['ilce'] !== '' && $k['il'] !== '' ? ', ' : '') . $k['il'])) ?></span><?php endif; ?>
        <?php if ($k['kod'] !== ''): ?><span class="kr-kod">Vergi dairesi kodu <?= e($k['kod']) ?></span><?php endif; ?>
        <span><?= $n ?> numara</span>
      </p>
      <?php if ($k['aciklama'] !== ''): ?><p class="kr-kurum-not"><?= e($k['aciklama']) ?></p><?php endif; ?>
      <?php if (!empty($k['ortak_santral'])): ?><p class="kr-kurum-not">Kaynakta bu birimin doğrudan hattı yok; yalnız <?= e($k['il']) ?> Defterdarlığı'nın ortak santrali yazılı. Santrali arayıp birimi isteyin.</p><?php endif; ?>
    </header>

    <?php if ($santral): ?>
    <section class="kr-one" aria-labelledby="kr-one-bas">
      <h2 id="kr-one-bas" class="kr-one-bas">Önce bu numarayı arayın</h2>
      <ul class="kr-one-liste">
        <?php foreach ($santral as $o): ?><li><span class="kr-etiket"><?= e($o['birim'] !== '' ? $o['birim'] : 'Telefon') ?></span> <a class="kr-tel kr-one-no" href="tel:<?= e(KR::telHref($o['telefon'])) ?>" data-kr-tel><?= e($o['telefon']) ?></a><?= KR::araDugme($o['telefon']) ?></li><?php endforeach; ?>
      </ul>
      <?php if ($dahiliSay): ?><p class="kr-one-ipucu">Aşağıdaki <?= $dahiliSay ?> servis yalnız dahili numarayla ulaşılır: santrali arayıp sesli yanıtta dahili numarayı tuşlayın.</p><?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($hatlar): ?>
    <section class="kr-hatlar" aria-labelledby="kr-hatlar-bas">
      <h2 id="kr-hatlar-bas">Sık aranan ilgili hatlar</h2>
      <ul class="kr-hatlar-liste">
        <?php foreach ($hatlar as $h): $ho = KR::oneCikan($h, 1); ?>
        <li>
          <a class="kr-hat-ad" href="<?= e(path(KR::sayfaYolu($h))) ?>"><?= e($h['ad']) ?></a>
          <?php if ($ho): ?><span class="kr-tel-grup"><a class="kr-tel" href="tel:<?= e(KR::telHref($ho[0]['telefon'])) ?>" data-kr-tel><?= e($ho[0]['telefon']) ?></a><?= KR::araDugme($ho[0]['telefon']) ?></span><?php elseif ($h['eposta'] !== ''): ?><span class="kr-meta">e-posta: <a href="mailto:<?= e($h['eposta']) ?>"><?= e($h['eposta']) ?></a></span><?php endif; ?>
          <?php if ($h['aciklama'] !== ''): ?><span class="kr-nnot"><?= e($h['aciklama']) ?></span><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <section class="kr-tum" aria-labelledby="kr-tum-bas">
      <h2 id="kr-tum-bas">Tüm numaralar ve dahililer</h2>
      <?= $this->insert('partials/kurum-numaralar', ['k' => $k, 'vurgu' => []]) ?>
    </section>

    <section class="kr-adres-bolum" aria-labelledby="kr-adres-bas">
      <h2 id="kr-adres-bas">Adres ve iletişim</h2>
      <?php if ($bina !== null): ?><p class="alert alert-info kr-bina"><?= e($k['ad']) ?>: <?= e($bina) ?> Gitmeden önce aşağıdaki adresi kontrol edin.</p><?php endif; ?>
      <dl class="kr-dl">
        <?php if ($k['adres'] !== ''): ?><dt>Adres</dt><dd><?= e($k['adres']) ?> <a class="kr-harita" href="<?= e(KR::haritaAdresi($k['adres'])) ?>" target="_blank" rel="noopener noreferrer">Haritada aç<span class="sr-only"> (Google Haritalar, yeni sekmede açılır)</span></a></dd><?php endif; ?>
        <?php if ($k['ilce'] !== ''): ?><dt>Hizmet binası ilçesi</dt><dd><?= e($k['ilce']) ?><?= $k['il'] !== '' ? ', ' . e($k['il']) : '' ?></dd><?php elseif ($k['il'] !== ''): ?><dt>İl</dt><dd><?= e($k['il']) ?></dd><?php endif; ?>
        <?php if ($k['eposta'] !== ''): ?><dt>E-posta</dt><dd><a href="mailto:<?= e($k['eposta']) ?>"><?= e($k['eposta']) ?></a></dd><?php endif; ?>
        <?php if ($k['web'] !== '' && preg_match('#^https?://#i', $k['web'])): ?><dt>Web sitesi</dt><dd><a href="<?= e($k['web']) ?>" rel="noopener"><?= e(preg_replace('#^https?://(www\.)?#i', '', rtrim($k['web'], '/'))) ?></a></dd><?php endif; ?>
      </dl>
      <p class="kr-kaynak">
        <?php if ($kaynaklar): ?>Kaynak: <?= implode(', ', array_map($kaynakHtml, $kaynaklar)) ?><?php if ($k['kaynak_turu'] === 'resmi'): ?> <span class="badge badge-ok">Resmî</span><?php else: ?> <span class="badge badge-warn">Doğrulanmamış derleme</span><?php endif; ?>.<?php endif; ?>
        <?php if ($sonGuncelleme): ?> Bu sayfadaki bilgiler en son <time datetime="<?= e(date('Y-m-d', (int) strtotime($sonGuncelleme))) ?>"><?= e(tr_date($sonGuncelleme)) ?></time> tarihinde güncellendi.<?php endif; ?>
        Kurumlar numaralarını değiştirebilir; önemli işlemlerden önce resmî siteden doğrulayın.
      </p>
      <p class="kr-etiketler">Etiketsiz numaralar resmî kurum listesindendir; <span class="badge badge-warn">Doğrulanmamış</span> kullanıcı derlemesi,
        <span class="badge badge-info">Ziyaretçi bildirimi, yönetici onaylı</span> ziyaretçi talebiyle eklenip incelenmiş numaradır.<?php if ($eskiSay): ?>
        <span class="badge kr-eski-rozet">Eski bina</span> etiketli <?= $eskiSay ?> numara, kurumun taşındığı eski hizmet binasından kalmıştır ve güncel resmî listede yoktur; önce yukarıdaki güncel numaraları arayın.<?php endif; ?></p>
    </section>

    <section class="kr-talep-kisa" aria-labelledby="kr-talep-bas">
      <h2 id="kr-talep-bas">Eksik ya da hatalı numara mı var?</h2>
      <p>Talepler doğrudan yayımlanmaz; yönetici incelemesinden sonra eklenir. Kişisel cep telefonu numarası paylaşmayın.</p>
      <p class="kt-secim">
        <a class="btn btn-ghost btn-sm" rel="nofollow" href="<?= e($talep('yeni_numara')) ?>">Bu kuruma numara öner</a>
        <a class="btn btn-ghost btn-sm" rel="nofollow" href="<?= e($talep('duzeltme')) ?>">Hatalı numarayı bildir</a>
      </p>
    </section>

    <?php if ($hesaplar): ?>
    <section class="kr-hesaplar" aria-labelledby="kr-hesaplar-bas">
      <h2 id="kr-hesaplar-bas">Bu kurumla ilgili hesaplar</h2>
      <ul class="kr-hesaplar-liste">
        <?php foreach ($hesaplar as $hs): ?><li><a href="<?= e(path($hs['url'])) ?>"><?= e($hs['title']) ?></a></li><?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>
  </article>

  <?php if ($yakin): ?>
  <section class="kr-yakin" aria-labelledby="kr-yakin-bas">
    <h2 id="kr-yakin-bas"><?= e($k['il'] !== '' ? $k['il'] . ' — ' : '') ?>diğer <?= e(['vergi_dairesi' => 'vergi dairesi', 'sgk' => 'SGK merkezi', 'bakanlik' => 'bakanlık ve başkanlık', 'belediye' => 'belediye', 'defterdarlik' => 'defterdarlık birimi'][$k['tur']] ?? 'kurum') ?> numaraları</h2>
    <ul class="kr-yakin-liste">
      <?php foreach ($yakin as $y): $yo = KR::oneCikan($y, 1); ?>
      <li>
        <a class="kr-yakin-ad" href="<?= e(path(KR::sayfaYolu($y))) ?>"><?= e($y['ad']) ?></a>
        <span class="kr-meta"><?php if ($y['ilce'] !== ''): ?><span><?= e($y['ilce']) ?></span><?php endif; ?><?php if ($yo): ?><span class="kr-tel-grup"><a class="kr-tel" href="tel:<?= e(KR::telHref($yo[0]['telefon'])) ?>" data-kr-tel><?= e($yo[0]['telefon']) ?></a><?= KR::araDugme($yo[0]['telefon']) ?></span><?php endif; ?></span>
      </li>
      <?php endforeach; ?>
    </ul>
    <p><a class="kr-tumu" href="<?= e(path('/kurum-numaralari')) ?>#kurum-<?= $kid ?>">Tüm kurum numaraları rehberi</a></p>
  </section>
  <?php endif; ?>
  <p class="sr-only" aria-live="polite" data-kr-duyuru></p>
</div>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/kurumlar.js')) ?>" defer></script>
<?php $this->end(); ?>
