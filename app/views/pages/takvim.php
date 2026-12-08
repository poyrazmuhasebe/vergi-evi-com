<?php
/** @var App\Core\View $this */
use App\Controllers\TakvimController as TC;
use App\Core\Takvim as T;

$this->layout('layouts/main', ['seo' => $seo]);
$sirId = $siradaki ? (int) $siradaki['id'] : 0;
?>
<div class="container">
  <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
  <header class="section-head">
    <h1><?= e($yil) ?> Beyanname ve Ödeme Takvimi</h1>
    <p class="lead">KDV, muhtasar ve prim hizmet, damga vergisi, geçici vergi, yıllık gelir ve kurumlar vergisi, SGK primleri ve e-Defter berat yüklemelerinin son günleri;
    ÖTV, BSMV, KKDF, özel iletişim, dijital hizmet, konaklama, turizm payı ve şans oyunları gibi sektörel yükümlülükler için “Kimi ilgilendiriyor” süzgecini kullanın.
    Hafta sonuna ya da resmî tatile denk gelen son günler izleyen ilk iş gününe kaydırılmıştır (VUK md. 18).</p>
  </header>

  <?php /* m10: ana uyarı her zaman görünür (summary); ayrıntılar katlanır — telefonda sayfa kısalır. */ ?>
  <details class="alert alert-warning takvim-uyari">
    <summary><strong><?= e(TC::UYARI) ?></strong> <span class="takvim-uyari-ac">Ayrıntılar</span></summary>
    <p>Arife günleri ve 28 Ekim yarım gün tatildir; süre bu günlerde uzamaz. Form Ba ve Form Bs bildirimleri Eylül 2024 döneminden itibaren
    kaldırılmıştır (565 Sıra No.lu VUK Genel Tebliği), bu yüzden takvimde yer almaz.</p>
    <p>Mali tatilde (5604 sayılı Kanun, 1–20 Temmuz) son günü bu döneme rastlayan beyan ve ödeme süreleri tatilin son gününü izleyen günden
    itibaren 7 gün uzar; KDV, muhtasar, damga vergisi ve SGK bildirimleri gibi kapsam dışı tutulan yükümlülükler için GİB'in o yılki mali tatil duyurusu esastır.</p>
  </details>

  <form class="takvim-filtre" method="get" action="<?= e(path('/beyanname-takvimi')) ?>" aria-label="Takvimi süz">
    <div class="fld">
      <label for="tay">Ay</label>
      <select id="tay" name="ay">
        <option value="">Tüm aylar</option>
        <?php foreach (T::AYLAR as $n => $ad): ?><option value="<?= $n ?>"<?= $f['ay'] === $n ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="fld">
      <label for="tkitle">Kimi ilgilendiriyor</label>
      <select id="tkitle" name="kitle">
        <option value="">Tümü</option>
        <?php foreach (T::KITLELER as $k => [$ad]): ?><option value="<?= e($k) ?>"<?= $f['kitle'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="fld">
      <label for="ttur">Tür</label>
      <select id="ttur" name="tur">
        <option value="">Tüm türler</option>
        <?php foreach (T::TURLER as $k => $ad): ?><option value="<?= e($k) ?>"<?= $f['tur'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="takvim-act">
      <button class="btn btn-primary" type="submit">Süz</button>
      <?php if ($f['aktif']): ?><a class="btn btn-ghost" href="<?= e(path('/beyanname-takvimi')) ?>">Temizle</a><?php endif; ?>
    </div>
  </form>

  <p class="takvim-sayi">
    <?= $f['aktif'] ? e($say . ' kayıt bulundu (toplam ' . $toplam . ').') : e($toplam . ' kayıt.') ?><?php if ($gecmisSay > 0): ?> <span class="muted"><?= e(($say - $gecmisSay) . ' kayıt bu ay ve sonrasında; geçmiş aylar sayfanın sonunda.') ?></span><?php endif; ?>
    <a class="btn btn-ghost btn-sm" href="<?= e($icsUrl) ?>" download><?= icon('calendar') ?> <?= $f['aktif'] ? 'Bu listeyi' : 'Tümünü' ?> takvime ekle (.ics)</a>
  </p>

  <details class="takvim-abone embed-code">
    <summary>Takviminize abone olun: yeni ve değişen son günler kendiliğinden gelsin</summary>
    <div>
      <p>.ics dosyasını indirmek bugünkü listenin kopyasını ekler. Abonelikte ise takvim uygulamanız bu adresi düzenli aralıklarla yeniden okur; süre uzatımları ve yeni eklenen son günler ayrıca bir şey yapmadan görünür.<?= $f['kitle'] !== '' || $f['tur'] !== '' ? ' Adres seçtiğiniz kitle ve tür süzgecini içerir.' : '' ?></p>
      <label class="fld"><span>Abonelik adresi</span>
        <input type="text" readonly spellcheck="false" value="<?= e($aboneUrl) ?>" data-embed-code>
      </label>
      <p>
        <button class="btn btn-ghost btn-sm" type="button" data-copy-embed data-copy-ok="Adres kopyalandı">Adresi kopyala</button>
        <a class="btn btn-ghost btn-sm" href="<?= e((string) preg_replace('#^https?://#i', 'webcal://', $aboneUrl)) ?>" rel="nofollow"><?= icon('calendar') ?> Takvim uygulamasında aç</a>
      </p>
      <ul>
        <li><strong>Google Takvim:</strong> bilgisayardan takvimi açın, sol menüde "Diğer takvimler" yanındaki + işaretinden "URL ile"yi seçip adresi yapıştırın. Telefondaki Google Takvim uygulaması aboneliği bu hesaptan alır.</li>
        <li><strong>Outlook:</strong> Takvim görünümünde "Takvim ekle" → "Web'den abone ol" adımlarıyla adresi yapıştırın ve bir ad verin.</li>
        <li><strong>iPhone ve Mac:</strong> "Takvim uygulamasında aç" bağlantısına dokunup aboneliği onaylayın. Elle eklemek için iPhone'da Ayarlar → Takvim → Hesaplar → Hesap Ekle → Diğer → "Abone Olunan Takvim Ekle".</li>
      </ul>
      <p class="muted">Google aboneliği kendi takvimine göre seyrek yeniler (birkaç saatte bir ile bir gün arası); son gün yaklaşırken bu sayfadan da kontrol edin.</p>
    </div>
  </details>

  <?php if ($siradaki): $sd = new DateTimeImmutable((string) $siradaki['tarih']); ?>
    <p class="takvim-sira-ozet">Sıradaki son gün: <a href="#t-<?= $sirId ?>"><strong><?= e(T::tarihKisa($sd)) ?> <?= e(T::gunAdi($sd)) ?></strong> — <?= e($siradaki['baslik']) ?></a></p>
  <?php endif; ?>

  <?php if ($f['tur'] === 'babs'): ?>
    <p class="muted">Form Ba ve Form Bs bildirimleri 565 Sıra No.lu VUK Genel Tebliği ile Eylül 2024 döneminden itibaren kaldırılmıştır; verilecek bildirim yoktur.</p>
  <?php elseif (!$gruplar && !$gecmis): ?>
    <p class="muted">Seçtiğiniz ay ve türde kayıt yok. Süzgeçleri değiştirin ya da temizleyin.</p>
  <?php elseif (!$gruplar): ?>
    <p class="muted">Bu süzgeçte bu ay ve sonrasına ait kayıt yok; süresi geçmiş kayıtlar aşağıdaki "Geçmiş aylar" bölümündedir.</p>
  <?php endif; ?>

  <?php $ayBolumu = static function (string $ym, array $liste, string $hb = 'h2') use ($sirId, $bugun, $araclar): void {
    [$gy, $gm] = array_map('intval', explode('-', $ym)); ?>
  <section class="takvim-ay" aria-labelledby="ay-<?= e($ym) ?>">
    <<?= $hb ?> id="ay-<?= e($ym) ?>"><?= e(T::donem($gy, $gm)) ?></<?= $hb ?>>
    <ol class="takvim-liste">
    <?php foreach ($liste as $r): $d = new DateTimeImmutable((string) $r['tarih']); $id = (int) $r['id']; $sira = $id === $sirId; $gecti = (string) $r['tarih'] < $bugun; ?>
      <li class="takvim-kayit<?= $sira ? ' is-siradaki' : '' ?><?= $gecti ? ' is-gecti' : '' ?>" id="t-<?= $id ?>">
        <p class="takvim-tarih"><time datetime="<?= e($d->format('Y-m-d')) ?>"><span class="tg"><?= (int) $d->format('j') ?></span> <?= e(T::AYLAR[(int) $d->format('n')]) ?></time>
          <span class="tgun"><?= e(T::gunAdi($d)) ?></span><?php if ($sira): ?> <span class="badge badge-info">Sıradaki</span><?php elseif ($gecti): ?> <span class="badge">Süresi geçti</span><?php endif; ?></p>
        <div class="takvim-icerik">
          <h3><?= e($r['baslik']) ?> <span class="badge"><?= e(T::TURLER[$r['tur']] ?? 'Diğer') ?></span><?php if (T::teyitGerekli($r)): ?> <span class="badge badge-warn" title="GİB takvimi ya da duyurusuyla teyit edilmelidir">Teyit edilmeli</span><?php endif; ?></h3>
          <?php if ((string) $r['aciklama'] !== ''): ?><p><?= e($r['aciklama']) ?></p><?php endif; ?>
          <?php if ((string) $r['kaynak'] !== ''): ?><p class="takvim-kaynak">Dayanak: <?= e($r['kaynak']) ?></p><?php endif; ?>
          <p class="takvim-bag">
            <?php if ($r['arac_slug'] !== '' && isset($araclar[$r['arac_slug']])): ?><a href="<?= e(path('/araclar/' . $r['arac_slug'])) ?>"><?= e($araclar[$r['arac_slug']]) ?></a><?php endif; ?>
            <?php if (!$gecti): ?><a href="<?= e(path('/beyanname-takvimi/' . $id . '.ics')) ?>" download rel="nofollow">Takvime ekle<span class="sr-only">: <?= e($r['baslik']) ?></span></a><?php endif; ?>
          </p>
        </div>
      </li>
    <?php endforeach; ?>
    </ol>
  </section>
  <?php }; ?>

  <?php foreach ($gruplar as $ym => $liste) { $ayBolumu((string) $ym, $liste); } ?>

  <?php if ($gecmis): ?>
  <details class="takvim-gecmis" id="gecmis-aylar">
    <summary><h2>Geçmiş aylar</h2> <span class="muted">(<?= e((string) $gecmisSay) ?> kayıt, süresi dolmuş)</span></summary>
    <?php foreach ($gecmis as $ym => $liste) { $ayBolumu((string) $ym, $liste, 'h3'); } ?>
  </details>
  <?php endif; ?>
</div>
<script src="<?= e(asset('js/derin-baglanti.js')) ?>" defer></script>
