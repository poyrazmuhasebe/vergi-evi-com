<?php
/**
 * Kurum numaraları sonuç bölümü — "telefon rehberi". Hem tam sayfada (pages/kurumlar) hem de JS'in istediği ?parca=1 yanıtında
 * aynı şablon kullanılır (KurumController::sayfa). İki görünüm (KurumController::detayMi):
 *  - Dizin: türe göre gruplu (h2; tür süzgeci formdaki bölümlü seçimde), kurum başına kart (h3): öne çıkan numaralar + "Tüm numaralar (N)" → ?kurum=ID (JS kartta açar).
 *  - Ayrıntı: kurum kartı (h2) tüm/eşleşen numaralarıyla (liste), arama vurgusu, sayfalama.
 * Telefonlar tel: bağlantısıdır (.kr-tel[data-kr-tel]); hemen ardında sunucuda basılan "Ara" (KR::araDugme, .kr-cagri) gelir;
 * kopyala düğmeleri JS ile Ara'dan sonra eklenir (JS'siz çalışmayan düğme basılmaz).
 * Sınıf öneki .kr-* (ortak CSS'te çakışmasın); .kurum[id] çapa kuralları (scroll-margin, :target/.capa-hedef) main.css'te ortak.
 * @var App\Core\View $this
 * @var array $f filtreler (KurumController::filters)
 * @var array $gorunen bu sayfadaki kurumlar (süzülmüş numaralarıyla)
 * @var int $sayfa
 * @var int $toplamSayfa
 * @var int $sayKurum süzme sonucu toplam kurum
 * @var int $sayNo süzme sonucu toplam numara
 * @var list<string> $vurgu vurgulanacak terimler (KurumRehberi::vurguTerimleri; boşsa vurgu yok)
 * @var ?string $oneri "Bunu mu demek istediniz?" önerisi (KurumController::oneri)
 * @var array<int, list<array>> $santral ayrıntı kartı başlığındaki santral (KurumController::santraller; yoksa kartın kendi numaraları)
 */
use App\Controllers\KurumController as KC;
use App\Core\KurumRehberi as KR;

$f += ['q' => '', 'tur' => '', 'il' => '', 'ilce' => '', 'servis' => '', 'resmi' => false, 'kurum' => 0, 'aktif' => false];
$detay = $f['detay'] ?? KC::detayMi($f);
$santral = isset($santral) && is_array($santral) ? $santral : [];
$vurgu = isset($vurgu) && is_array($vurgu) ? $vurgu : [];
$oneri = isset($oneri) && is_string($oneri) && $oneri !== '' ? $oneri : null;
$v = static fn (string $s): string => KR::vurgula($s, $vurgu);
$sayiMetni = KC::sayiMetni($f, $sayKurum, $sayNo, $sayfa, $toplamSayfa);
$taban = path('/kurum-numaralari');
$sayfaUrl = static function (int $p, ?string $q = null) use ($f, $taban): string {
    $q = array_filter(['q' => $q ?? $f['q'], 'tur' => $f['tur'], 'il' => $f['il'], 'ilce' => $f['ilce'], 'servis' => $f['servis'], 'resmi' => $f['resmi'] ? '1' : '',
        'kurum' => $f['kurum'] > 0 ? (string) $f['kurum'] : '', 'sayfa' => $p > 1 ? (string) $p : ''], static fn ($v) => $v !== '');
    return $taban . ($q ? '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986) : '');
};
$telA = static fn (string $t, bool $isaretli = false): string => '<a class="kr-tel" href="tel:' . e(KR::telHref($t)) . '" data-kr-tel>'
    . ($isaretli ? '<mark>' . e($t) . '</mark>' : e($t)) . '</a>' . KR::araDugme($t);
$yer = static fn (array $k): string => trim($k['ilce'] . ($k['ilce'] !== '' && $k['il'] !== '' && KR::norm($k['ilce']) !== KR::norm($k['il']) ? ' · ' . $k['il'] : ($k['ilce'] === '' ? $k['il'] : '')));
?>
<div class="kurum-sonuc kr-sonuc<?= $detay ? ' kr-sonuc-detay' : '' ?>" id="kr-sonuc" data-kurum-sonuc data-sayi="<?= e($sayiMetni) ?>">
  <?php if (!$gorunen && $oneri !== null): ?><p class="kr-oneri">Bunu mu demek istediniz? <a href="<?= e($sayfaUrl(1, $oneri)) ?>" data-kurum-oneri="<?= e($oneri) ?>"><?= e($oneri) ?></a></p><?php endif; ?>
  <p class="kr-bos" data-kurum-bos<?= $gorunen ? ' hidden' : '' ?>>Aramanıza uyan numara bulunamadı. Daha kısa bir sözcük deneyin, yazımı kontrol edin ya da <a href="<?= e($taban) ?>" data-kurum-temizle>süzgeçleri temizleyin</a>. Listede olmayan bir numarayı <a href="#numara-talebi">bize bildirebilirsiniz</a>.</p>
<?php if (!$detay): // ------------------------------------------------ DİZİN
    $gruplar = [];
    foreach ($gorunen as $k) {
        $gruplar[$k['tur']][] = $k;
    }
    ?>
  <?php foreach ($gruplar as $tur => $ks): ?>
  <section class="kr-grup" aria-labelledby="kr-tur-<?= e($tur) ?>">
    <h2 class="kr-grup-bas" id="kr-tur-<?= e($tur) ?>"><?= e(KR::TURLER[$tur] ?? $tur) ?> <span class="kr-grup-say"><?= count($ks) ?> kurum</span></h2>
    <div class="kr-dizin">
    <?php foreach ($ks as $k): $kid = (int) $k['id']; $one = KR::oneCikan($k); $n = count($k['numaralar']); ?>
      <article class="kurum kr-kart" id="kurum-<?= $kid ?>" aria-labelledby="kr-ad-<?= $kid ?>">
        <h3 class="kr-ad" id="kr-ad-<?= $kid ?>"><a href="<?= e(path(KR::sayfaYolu($k))) ?>"><?= e($k['ad']) ?></a></h3>
        <p class="kr-meta"><?= KR::binaFarkli($k) ? 'Bina: ' : '' ?><?= e($yer($k)) ?><?php if ($k['kod'] !== ''): ?> <span class="kr-kod">Kod <?= e($k['kod']) ?></span><?php endif; ?><?php if ($k['aciklama'] !== ''): ?> <span class="kr-not"><?= e($k['aciklama']) ?></span><?php endif; ?></p>
        <?php if ($one): ?>
        <ul class="kr-hizli">
          <?php foreach ($one as $o): ?><li><span class="kr-etiket"><?= e($o['birim'] !== '' ? $o['birim'] : 'Telefon') ?></span> <?= $telA($o['telefon']) ?></li><?php endforeach; ?>
        </ul>
        <?php else: ?><p class="kr-yalniz-dahili">Yalnız dahili numaralar</p><?php endif; ?>
        <a class="kr-tumu" href="<?= e(path(KR::sayfaYolu($k))) ?>" data-kr-ac="<?= $kid ?>">Tüm numaralar (<?= $n ?>)</a>
      </article>
    <?php endforeach; ?>
    </div>
  </section>
  <?php endforeach; ?>
<?php else: // ------------------------------------------------ AYRINTI ?>
  <div class="kr-liste">
  <?php foreach ($gorunen as $k): $kid = (int) $k['id']; ?>
    <article class="kurum kr-kart kr-kart-detay" id="kurum-<?= $kid ?>" aria-labelledby="kr-ad-<?= $kid ?>">
      <header class="kr-kart-bas">
        <h2 class="kr-ad" id="kr-ad-<?= $kid ?>"><a href="<?= e(path(KR::sayfaYolu($k))) ?>"><?= $v($k['ad']) ?></a></h2>
        <p class="kr-meta">
          <span class="badge"><?= e(KR::TURLER[$k['tur']] ?? $k['tur']) ?></span>
          <?php if ($yer($k) !== ''): ?><span><?= $v($yer($k)) ?></span><?php endif; ?>
          <?php if ($k['kod'] !== ''): ?><span class="kr-kod">Kod <?= $v($k['kod']) ?></span><?php endif; ?>
          <?php if ($k['aciklama'] !== ''): ?><span class="kr-not"><?= $v($k['aciklama']) ?></span><?php endif; ?>
        </p>
        <?php // Süzülmüş listede santral yoksa (ör. "kadıköy sicil" yalnız dahili döndürür) başlıkta gösterilir; varsa yinelenmez
        $gorunenTel = array_merge(...array_map(static fn ($n) => KR::telParcala((string) $n['telefon']), $k['numaralar'] ?: [['telefon' => '']]));
        foreach (array_filter($santral[$kid] ?? [], static fn ($o) => !in_array($o['telefon'], $gorunenTel, true)) as $o): ?><p class="kr-santral-bas"><span class="kr-etiket"><?= e($o['birim'] !== '' ? $o['birim'] : 'Telefon') ?></span> <span class="kr-tel-grup"><?= $telA($o['telefon']) ?></span></p><?php endforeach; ?>
      </header>
      <?= $this->insert('partials/kurum-numaralar', ['k' => $k, 'vurgu' => $vurgu]) ?>
      <?php if ($k['adres'] !== '' || $k['eposta'] !== '' || $k['web'] !== ''): ?>
      <p class="kr-iletisim" data-kr-iletisim>
        <?php if ($k['adres'] !== ''): ?><span class="kr-adres"><?= e($k['adres']) ?></span><?php endif; ?>
        <?php if ($k['eposta'] !== ''): ?><a href="mailto:<?= e($k['eposta']) ?>"><?= e($k['eposta']) ?></a><?php endif; ?>
        <?php if ($k['web'] !== '' && preg_match('#^https?://#i', $k['web'])): ?><a href="<?= e($k['web']) ?>" rel="noopener">Web sitesi<span class="sr-only"> (<?= e($k['ad']) ?>)</span></a><?php endif; ?>
      </p>
      <?php endif; ?>
      <?php if ($k['kaynak'] !== ''): ?><p class="kr-kaynak" data-kr-kaynak>Kaynak: <?= e($k['kaynak']) ?><?php if ($k['kaynak_turu'] === 'resmi'): ?> <span class="badge badge-ok">Resmî</span><?php endif; ?></p><?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
  <?php if ($toplamSayfa > 1): ?>
  <nav class="pager" aria-label="Kurum listesi sayfaları">
    <?php if ($sayfa > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e($sayfaUrl($sayfa - 1)) ?>" rel="prev">‹ Önceki</a><?php endif; ?>
    <?php for ($p = 1; $p <= $toplamSayfa; $p++): ?>
      <?php if ($p === $sayfa): ?><span class="btn btn-sm pager-cur" aria-current="page"><?= $p ?></span><?php else: ?><a class="btn btn-ghost btn-sm" href="<?= e($sayfaUrl($p)) ?>" aria-label="Sayfa <?= $p ?>"><?= $p ?></a><?php endif; ?>
    <?php endfor; ?>
    <?php if ($sayfa < $toplamSayfa): ?><a class="btn btn-ghost btn-sm" href="<?= e($sayfaUrl($sayfa + 1)) ?>" rel="next">Sonraki ›</a><?php endif; ?>
  </nav>
  <?php endif; ?>
<?php endif; ?>
</div>
