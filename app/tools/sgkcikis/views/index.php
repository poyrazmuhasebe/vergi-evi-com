<?php
/** @var App\Core\View $this */
use App\Core\TextMatch;
use App\Tools\Sgkcikis\Kodlar;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$goster = array_flip(array_column($sonuc, 'kod'));
$sayi = count($sonuc);
$rozet = static fn (string $v): string => match ($v) { Kodlar::EVET => 'badge badge-live', Kodlar::DEGISIR => 'badge badge-beta', default => 'badge' };
// Sunucu sıralaması (JS kapalıyken): eşleşenler puan sırasıyla önde, diğerleri gizli ve liste sırasıyla arkada.
$sirali = array_merge($sonuc, array_values(array_filter($liste, static fn (array $r): bool => !isset($goster[$r['kod']]))));
// Vurgu: eşleşen sözcükler <mark> (TextMatch::highlight önce kaçışlar); kod, bir-iki haneli terim kod numarasına eşitse.
$derli = trim($q) !== '' && Kodlar::dayanakSorgusu($q) === null ? TextMatch::compile($q, Kodlar::esAnlam(), Kodlar::secenekler($q)) : null;
$rakamlar = $derli ? array_values(array_filter(TextMatch::terms($derli), static fn (string $t): bool => ctype_digit($t) && strlen($t) <= 2)) : [];
$vurgu = static fn (string $s): string => $derli ? TextMatch::highlight($s, $derli) : e($s);
$kodVurgu = static fn (string $kod): string => array_filter($rakamlar, static fn (string $t): bool => (int) $t === (int) $kod) ? '<mark>' . e($kod) . '</mark>' : e($kod);
$oneriUrl = static fn (string $s): string => path('/araclar/' . $tool['slug']) . '?q=' . rawurlencode($s) . ($hak !== 'tumu' ? '&hak=' . rawurlencode($hak) . '&etki=' . rawurlencode($etki) : '');
$hakUrl = ['kidem' => '/araclar/kidem-tazminati-hesaplama', 'ihbar' => '/araclar/ihbar-tazminati-hesaplama', 'issizlik' => '/araclar/issizlik-maasi-hesaplama'];
?>
<div class="tool-layout sc-tool" data-sgkcikis>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate role="search" aria-label="SGK işten çıkış kodlarında ara">
    <?php foreach ($hata as $h): ?><p class="alert alert-error" role="alert" data-ssr-err><?= e($h) ?></p><?php endforeach; ?>
    <label class="fld"><span>Kod, ayrılış nedeni ya da kanun maddesi</span>
      <input type="search" name="q" value="<?= e($q) ?>" maxlength="<?= Kodlar::AZAMI_SORGU ?>" autocomplete="off" placeholder="Örn. 4, istifa, devamsızlık, 25/II-a" aria-describedby="sc-ipucu">
      <small id="sc-ipucu">Türkçe karakter ve büyük harf şart değil. Tek başına yazılan sayı kod numarası olarak aranır (4 = 04); yakın anlamlılar da aranır (emekli, kovulma, mobbing).</small></label>
    <label class="fld"><span>Hak türü</span>
      <select name="hak">
        <?php foreach (Kodlar::HAK_SECENEK as $k => $l): ?><option value="<?= e($k) ?>"<?= $hak === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
      </select></label>
    <fieldset class="sc-etki"<?= $hak === 'tumu' ? ' data-pasif' : '' ?>>
      <legend>Seçilen hakka etkisi</legend>
      <div class="seg">
        <?php foreach (Kodlar::ETKI_SECENEK as $k => $l): ?><label><input type="radio" name="etki" value="<?= e($k) ?>" <?= $etki === $k ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?>
      </div>
      <small class="sc-etki-not">Hak türü "Tüm kodlar" iken bu seçim uygulanmaz.</small>
    </fieldset>
    <button class="btn btn-primary btn-block" type="submit">Kodları listele</button>
    <p class="result-note mt-4">Etkiler kodun karşılık geldiği fesih nedenine kanunun bağladığı genel sonuçtur; somut olayda süre, prim ve fesih koşulları ayrıca aranır.</p>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Bulunan kod</span><b data-o="sayi"><?= $sayi ?></b></div>
    <div class="alert alert-info sc-bos" data-o="bos"<?= $sayi ? ' hidden' : '' ?>>
      <p>Aramanıza uyan kod yok. Daha kısa bir sözcük deneyin ya da hak türünü "Tüm kodlar" yapın.</p>
      <p class="sc-oneri" data-o="oneri"<?= $oneri ? '' : ' hidden' ?>>Bunu mu demek istediniz? <?php if ($oneri): ?><a href="<?= e($oneriUrl($oneri)) ?>"><?= e($oneri) ?></a><?php endif; ?></p>
    </div>
    <ul class="sc-list" id="sc-liste">
      <?php foreach ($sirali as $r): ?>
        <li class="<?= $r['kaldirildi'] ? 'sc-kaldirildi' : '' ?>" data-kod="<?= e($r['kod']) ?>" data-no="<?= $r['no'] ?>" data-hay="<?= e($r['hay']) ?>" data-dk="<?= e($r['dk']) ?>"<?php foreach (Kodlar::HAKLAR as $hk => $_): ?> data-<?= $hk ?>="<?= e((string) ($r[$hk] ?? '')) ?>"<?php endforeach; ?><?= isset($goster[$r['kod']]) ? '' : ' hidden' ?>>
          <div class="sc-head"><span class="sc-kod" data-v><?= $kodVurgu($r['kod']) ?></span><p class="sc-baslik" data-v><?= $vurgu($r['baslik']) ?></p></div>
          <p class="sc-aciklama" data-v><?= $vurgu($r['aciklama']) ?></p>
          <?php if ($r['kaldirildi']): ?>
            <div class="sc-haklar"><span class="badge badge-err">Kaldırıldı</span></div>
          <?php else: ?>
            <div class="sc-haklar">
              <?php foreach (Kodlar::HAKLAR as $hk => $hl): ?><span class="<?= $rozet((string) $r[$hk]) ?>"><?= e($hl) ?>: <?= e(Kodlar::ETKI_ETIKET[$r[$hk]]) ?></span><?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if ($r['not'] !== ''): ?><p class="sc-not"><?= e($r['not']) ?></p><?php endif; ?>
          <p class="sc-dayanak">Dayanak: <?= e($r['dayanak']) ?></p>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">"Var": kanun bu fesih nedenine hakkı bağlar (kıdemde en az 1 yıl, işsizlik ödeneğinde son 3 yılda 600 gün prim ve son 120 gün kesintisiz çalışma gibi şartlarla). "Duruma bağlı": sonuç olayın ayrıntısına göre değişir. Tutarı hesaplamak için <a href="<?= e(path($hakUrl['kidem'])) ?>">kıdem tazminatı</a>, <a href="<?= e(path($hakUrl['ihbar'])) ?>">ihbar tazminatı</a> ve <a href="<?= e(path($hakUrl['issizlik'])) ?>">işsizlik maaşı</a> araçlarını kullanabilirsiniz.</p>
  </section>
</div>
<script type="application/json" id="sc-veri"><?= json_encode(Kodlar::istemciVerisi($liste), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/textmatch.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/sgkcikis.js')) ?>" defer></script>
<?php $this->end(); ?>
