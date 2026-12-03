<?php
/** @var App\Core\View $this */
use App\Core\Formul\Tanim;

$this->layout('layouts/admin', ['title' => 'Formül: ' . $tool['name'], 'active' => 'formuller']);
$g = static fn (mixed $v): string => Tanim::goster($v);
$sonucMetni = static function (?array $r) use ($g): string {
    if ($r === null) {
        return '—';
    }
    if (isset($r['dogrulama'])) {
        return 'Doğrulama: ' . $r['dogrulama'];
    }
    if (isset($r['hata'])) {
        return 'Formül hatası: ' . $r['hata'];
    }
    $p = [];
    foreach ($r['ciktilar'] ?? [] as $k => $v) {
        $p[] = $k . ' = ' . $g($v);
    }
    return implode(' · ', $p);
};
$girdiMetni = static fn (array $gi): string => implode(', ', array_map(static fn ($k, $v) => $k . ' = ' . $g($v), array_keys($gi), $gi));
// JSON_PRESERVE_ZERO_FRACTION: 2.0 → "2.0" (panelden kaydedince sayı türü değişmesin; gidiş-dönüş birebir — dev/tests/formul-panel.php)
$jsonAlan = static fn (mixed $v, string $bos): string => $v === null || $v === [] ? $bos : (string) json_encode($v, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
$hatalar = $hatalar ?? [];
$testler = $testler ?? null;
$karsilastirma = $karsilastirma ?? [];
$onayGerekli = $onayGerekli ?? null;
$ornekSonuc = $ornekSonuc ?? null;
$islevKopyalari = $islevKopyalari ?? [];
$yayinRed = $yayinRed ?? false;
$turAd = ['sayi' => 'Sayı', 'secim' => 'Seçim', 'metin' => 'Metin', 'tarih' => 'Tarih (YYYY-AA-GG)', 'liste' => 'Liste (satırlar)'];
// Liste girdisinin sütunları "ad:tur, ad:tur" metni olarak düzenlenir (FormulController::formdan ve admin-formul.js geri çözer)
$sutunMetni = static fn (array $r): string => implode(', ', array_map(static fn (array $c): string => ($c['ad'] ?? '') . ':' . ($c['tur'] ?? 'sayi'),
    array_filter((array) ($r['sutunlar'] ?? []), 'is_array')));
$kaynakAd = ['form' => 'Form (kullanıcı)', 'kod' => 'Kodda hesaplanır', 'parametre' => 'Parametre (Yıllık / dönem)'];

$girdiSatir = static function (array $r = []) use ($turAd, $kaynakAd, $sutunMetni): string {
    $k = $r['kaynak'] ?? 'form';
    ob_start(); ?>
    <tr class="formul-girdi-<?= e($k) ?>">
      <td><input type="text" name="girdi[ad][]" value="<?= e($r['ad'] ?? '') ?>" aria-label="Girdi adı" class="code" maxlength="40">
        <?php if ($k !== 'form'): ?><span class="badge <?= $k === 'kod' ? 'badge-warn' : 'badge-info' ?> formul-rozet"><?= e($kaynakAd[$k] ?? $k) ?></span><?php endif; ?></td>
      <td><select name="girdi[tur][]" aria-label="Girdi türü"><?php foreach ($turAd as $tk => $tad): ?><option value="<?= e($tk) ?>"<?= ($r['tur'] ?? 'sayi') === $tk ? ' selected' : '' ?>><?= e($tad) ?></option><?php endforeach; ?></select></td>
      <td><input type="text" name="girdi[etiket][]" value="<?= e($r['etiket'] ?? '') ?>" aria-label="Etiket" maxlength="100"></td>
      <td><input type="text" name="girdi[secenekler][]" value="<?= e(implode(', ', $r['secenekler'] ?? [])) ?>" aria-label="Seçenekler (virgülle)" class="code" placeholder="yalnız seçim türünde">
        <input type="text" name="girdi[sutunlar][]" value="<?= e($sutunMetni($r)) ?>" aria-label="Liste sütunları (ad:tür, virgülle)" class="code" placeholder="yalnız listede: tutar:sayi, oran:sayi"></td>
      <td><select name="girdi[kaynak][]" aria-label="Kaynak"><?php foreach ($kaynakAd as $kk => $kad): ?><option value="<?= e($kk) ?>"<?= $k === $kk ? ' selected' : '' ?>><?= e($kad) ?></option><?php endforeach; ?></select>
        <input type="text" name="girdi[aciklama][]" value="<?= e($r['aciklama'] ?? '') ?>" aria-label="Kaynak açıklaması" maxlength="300" placeholder="Nereden gelir? (ör. kodda: giriş–çıkış takvim ayı)"></td>
      <td class="actions"><button type="button" class="btn btn-ghost btn-sm" data-satir-sil aria-label="Satırı sil"><?= icon('trash') ?></button></td>
    </tr>
    <?php return (string) ob_get_clean();
};
$dogSatir = static function (array $r = []): string {
    ob_start(); ?>
    <tr>
      <td><textarea name="dogrulama[kosul][]" rows="1" class="code" data-formul aria-label="Koşul (doğru olmalı)"><?= e($r['kosul'] ?? '') ?></textarea><small class="formul-durum" data-formul-durum></small></td>
      <td><input type="text" name="dogrulama[mesaj][]" value="<?= e($r['mesaj'] ?? '') ?>" aria-label="Koşul sağlanmazsa gösterilecek mesaj" maxlength="300"></td>
      <td><input type="text" name="dogrulama[alan][]" value="<?= e($r['alan'] ?? '') ?>" aria-label="Hatalı form alanı" class="code" maxlength="60" placeholder="ör. tutar ya da giris,cikis"></td>
      <td><input type="text" name="dogrulama[sonra][]" value="<?= e($r['sonra'] ?? '') ?>" aria-label="Sonra (adım adı)" class="code" maxlength="40" placeholder="boş: adımlardan önce"></td>
      <td class="actions"><button type="button" class="btn btn-ghost btn-sm" data-satir-sil aria-label="Satırı sil"><?= icon('trash') ?></button></td>
    </tr>
    <?php return (string) ob_get_clean();
};
// Anahtar: adım / işlev / alt adım satırlarını birbirine bağlayan sayfa içi kimlik (alt adımın "sahip"i). Yeni satırlarda admin-formul.js üretir.
$anahtarNo = 0;
$anahtar = static function () use (&$anahtarNo): string {
    return 'a' . (++$anahtarNo);
};
$metin = static fn (mixed $v): string => is_scalar($v) ? (string) $v : '';
// Plan bloğu: satır sayısı, dur koşulu ve satır adımları (her biri ad / formül / açıklama). $sahip: bu planın adımının anahtarı.
$planBlok = static function (string $grup, array $r, string $sahip) use (&$altSatir, $metin): string {
    $pl = is_array($r['plan'] ?? null) ? $r['plan'] : [];
    $acik = isset($r['plan']);
    ob_start(); ?>
    <details class="formul-plan"<?= $acik ? ' open' : '' ?>><summary>Plan (satır satır tekrar)<?= $acik ? ' · ' . count(is_array($pl['adimlar'] ?? null) ? $pl['adimlar'] : []) . ' satır adımı' : '' ?></summary>
      <div class="formul-plan-ic">
        <label class="fld"><span>Satır sayısı <small class="muted">— kaç satır üretilir (ör. <code>vade</code>); doluysa bu adım plandır ve formül alanı boş kalır</small></span>
          <textarea name="<?= e($grup) ?>[plan_satir][]" rows="1" class="code" data-formul data-bos-izin aria-label="Plan satır sayısı"><?= e($metin($pl['satir'] ?? '')) ?></textarea><small class="formul-durum" data-formul-durum></small></label>
        <label class="fld"><span>Dur koşulu <small class="muted">— isteğe bağlı; her satırdan sonra denetlenir, doğruysa plan biter (ör. <code>kalan &lt;= 0</code>)</small></span>
          <textarea name="<?= e($grup) ?>[plan_dur][]" rows="1" class="code" data-formul data-bos-izin aria-label="Plan dur koşulu"><?= e($metin($pl['dur'] ?? '')) ?></textarea><small class="formul-durum" data-formul-durum></small></label>
        <div class="formul-altblok">
          <p class="muted formul-yardim">Satır adımları her satırda sırayla hesaplanır; <code>satır()</code> satır numarası, <code>önceki(ad; ilk)</code> önceki satırdaki değerdir. Planın sütunları bu adların değerleridir.</p>
          <div class="table-wrap"><table class="tbl formul-satirlar formul-alt">
            <thead><tr><th scope="col">Satır adımı / açıklama</th><th scope="col">Formül</th><th scope="col"><span class="sr-only">Sil</span></th></tr></thead>
            <tbody data-altadimlar data-sahip="<?= e($sahip) ?>"><?php foreach (is_array($pl['adimlar'] ?? null) ? $pl['adimlar'] : [] as $x): ?><?= $altSatir(is_array($x) ? $x : [], $sahip, false) ?><?php endforeach; ?></tbody>
          </table></div>
          <button type="button" class="btn btn-ghost btn-sm" data-alt-ekle="altadim"><?= icon('plus') ?> Satır adımı ekle</button>
        </div>
      </div>
    </details>
    <?php return (string) ob_get_clean();
};
// Alt adım (plan satır adımı ya da işlev adımı). $planIzin: işlev adımı plan olabilir (iç içe plan yok: plan satır adımı olamaz).
$altSatir = static function (array $r, string $sahip, bool $planIzin) use (&$planBlok, $anahtar, $metin): string {
    $k = $anahtar();
    ob_start(); ?>
    <tr>
      <td><input type="hidden" name="altadim[sahip][]" value="<?= e($sahip) ?>" data-sahip><input type="hidden" name="altadim[anahtar][]" value="<?= e($k) ?>" data-anahtar>
        <input type="text" name="altadim[ad][]" value="<?= e($metin($r['ad'] ?? '')) ?>" aria-label="Adım adı" class="code" maxlength="40">
        <input type="text" name="altadim[aciklama][]" value="<?= e($metin($r['aciklama'] ?? '')) ?>" aria-label="Açıklama" maxlength="200" placeholder="Açıklama"></td>
      <td><textarea name="altadim[formul][]" rows="1" class="code" data-formul data-bos-izin aria-label="Formül"><?= e($metin($r['formul'] ?? '')) ?></textarea><small class="formul-durum" data-formul-durum></small>
        <?php if ($planIzin): ?><?= $planBlok('altadim', $r, $k) ?><?php else: ?><input type="hidden" name="altadim[plan_satir][]" value=""><input type="hidden" name="altadim[plan_dur][]" value=""><?php endif; ?></td>
      <td class="actions"><button type="button" class="btn btn-ghost btn-sm" data-satir-sil aria-label="Satırı sil"><?= icon('trash') ?></button></td>
    </tr>
    <?php return (string) ob_get_clean();
};
$adimSatir = static function (array $r = []) use ($planBlok, $anahtar, $metin): string {
    $k = $r === [] ? '' : $anahtar();
    ob_start(); ?>
    <tr>
      <td><input type="hidden" name="adim[anahtar][]" value="<?= e($k) ?>" data-anahtar>
        <input type="text" name="adim[ad][]" value="<?= e($metin($r['ad'] ?? '')) ?>" aria-label="Ara sonuç adı" class="code" maxlength="40"></td>
      <td><textarea name="adim[formul][]" rows="1" class="code" data-formul data-bos-izin aria-label="Formül"><?= e($metin($r['formul'] ?? '')) ?></textarea><small class="formul-durum" data-formul-durum></small>
        <?= $planBlok('adim', $r, $k) ?></td>
      <td><input type="text" name="adim[aciklama][]" value="<?= e($metin($r['aciklama'] ?? '')) ?>" aria-label="Açıklama" maxlength="200"></td>
      <td class="actions"><button type="button" class="btn btn-ghost btn-sm" data-satir-sil aria-label="Satırı sil"><?= icon('trash') ?></button></td>
    </tr>
    <?php return (string) ob_get_clean();
};
// İşlev (alt hesap): ad, parametreler (virgülle), adımlar (alt adım satırları; plan olabilir), sonuç, açıklama
$islevSatir = static function (array $r = []) use ($altSatir, $anahtar, $metin, $islevKopyalari): string {
    $k = $r === [] ? '' : $anahtar();
    $par = is_array($r['parametreler'] ?? null) ? implode(', ', array_map($metin, $r['parametreler'])) : $metin($r['parametreler'] ?? '');
    $ad = $metin($r['ad'] ?? '');
    $kopya = $ad !== '' ? ($islevKopyalari[$ad] ?? []) : [];
    ob_start(); ?>
    <div class="formul-islev">
      <input type="hidden" name="islev[anahtar][]" value="<?= e($k) ?>" data-anahtar>
      <div class="formul-islev-bas">
        <label class="fld"><span>İşlev adı <small class="muted">— formülde <code>ad(…)</code> ile çağrılır</small></span><input type="text" name="islev[ad][]" value="<?= e($ad) ?>" class="code" maxlength="40"></label>
        <label class="fld"><span>Parametreler <small class="muted">— virgülle, en çok 10 (ör. <code>brut, ay</code>)</small></span><input type="text" name="islev[parametreler][]" value="<?= e($par) ?>" class="code"></label>
        <button type="button" class="btn btn-ghost btn-sm" data-islev-sil aria-label="İşlevi sil"><?= icon('trash') ?> İşlevi sil</button>
      </div>
      <?php if ($kopya): ?>
      <p class="alert alert-warning formul-kopya" role="note"><strong>Bu işlev başka formüllerde de var:</strong>
        <?= e(implode(', ', array_map(static fn (array $x): string => $x['modul'] . ' (' . ($x['ayni'] ? 'aynı' : 'farklı') . ')', $kopya))) ?>.
        Ortak tanım yoktur: burada yapılan değişiklik yalnız bu formülü etkiler; yöntem değişikliğini diğer formüllere de ayrı ayrı uygulayın.</p>
      <?php endif; ?>
      <div class="formul-altblok">
        <div class="table-wrap"><table class="tbl formul-satirlar formul-alt">
          <thead><tr><th scope="col">İşlev adımı / açıklama</th><th scope="col">Formül (ya da plan)</th><th scope="col"><span class="sr-only">Sil</span></th></tr></thead>
          <tbody data-altadimlar data-sahip="<?= e($k) ?>"><?php foreach (is_array($r['adimlar'] ?? null) ? $r['adimlar'] : [] as $x): ?><?= $altSatir(is_array($x) ? $x : [], $k, true) ?><?php endforeach; ?></tbody>
        </table></div>
        <button type="button" class="btn btn-ghost btn-sm" data-alt-ekle="altadim-plan"><?= icon('plus') ?> İşlev adımı ekle</button>
      </div>
      <label class="fld"><span>Sonuç <small class="muted">— isteğe bağlı; boşsa çağrı adımların kaydını döner (<code>b.net</code> gibi alan erişimi)</small></span>
        <textarea name="islev[sonuc][]" rows="1" class="code" data-formul data-bos-izin aria-label="İşlev sonucu"><?= e($metin($r['sonuc'] ?? '')) ?></textarea><small class="formul-durum" data-formul-durum></small></label>
      <label class="fld"><span>Açıklama</span><input type="text" name="islev[aciklama][]" value="<?= e($metin($r['aciklama'] ?? '')) ?>" maxlength="300"></label>
    </div>
    <?php return (string) ob_get_clean();
};
$ciktiSatir = static function (array $r = []): string {
    ob_start(); ?>
    <tr>
      <td><input type="text" name="cikti[ad][]" value="<?= e($r['ad'] ?? '') ?>" aria-label="Çıktı adı" class="code" maxlength="40"></td>
      <td><textarea name="cikti[formul][]" rows="1" class="code" data-formul data-bos-izin aria-label="Formül (boşsa aynı adlı adım)"><?= e($r['formul'] ?? '') ?></textarea><small class="formul-durum" data-formul-durum></small></td>
      <td><input type="text" name="cikti[etiket][]" value="<?= e($r['etiket'] ?? '') ?>" aria-label="Etiket" maxlength="100"></td>
      <td class="actions"><button type="button" class="btn btn-ghost btn-sm" data-satir-sil aria-label="Satırı sil"><?= icon('trash') ?></button></td>
    </tr>
    <?php return (string) ob_get_clean();
};
?>
<div class="page-head">
  <h1><?= e($tool['name']) ?> <small class="muted">· hesaplama formülü</small></h1>
  <div class="actions">
    <a class="btn btn-ghost btn-sm" href="<?= e(admin_path('formuller')) ?>">Tüm formüller</a>
    <a class="btn btn-ghost btn-sm" href="<?= e(path('/araclar/' . $tool['slug'])) ?>" target="_blank" rel="noopener"><?= icon('external') ?> Aracı aç</a>
    <?php if ($kodda): ?>
    <form method="post" action="<?= e(admin_path('formuller/' . $modul . '/ice-aktar')) ?>" data-confirm="Koddaki ilk tanım yeni bir taslak sürüm olarak kaydedilsin mi? (Yayındaki sürüm değişmez.)"><?= csrf_field() ?>
      <button class="btn btn-ghost btn-sm" type="submit"><?= icon('download') ?> Koddan içe aktar</button></form>
    <?php endif; ?>
    <?php if ($yayinda !== null): ?>
    <form method="post" action="<?= e(admin_path('formuller/' . $modul . '/kapat')) ?>" data-confirm="Formül yayından kaldırılsın mı? Araç koddaki hesabı kullanmaya döner."><?= csrf_field() ?>
      <button class="btn btn-ghost btn-sm" type="submit"><?= icon('ban') ?> Yayından kaldır</button></form>
    <?php endif; ?>
  </div>
</div>
<p>
  <?php if ($yayinda !== null): ?><span class="badge badge-ok">Yayında: sürüm <?= (int) $yayinda ?></span> Araç (sunucu ve tarayıcı) bu sürümle hesaplıyor.
  <?php else: ?><span class="badge badge-warn">Yayında formül yok</span> Araç koddaki hesabını kullanıyor.<?php endif; ?>
  <?php if (!empty($acilan)): ?> Düzenleyicide açık: <strong>sürüm <?= (int) $acilan ?></strong>.<?php endif; ?>
</p>

<?php if ($hatalar): ?>
<div class="alert alert-error" role="alert"><strong>Tanım kaydedilemez / denenemez:</strong>
  <ul class="formul-hatalar"><?php foreach ($hatalar as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php if ($onayGerekli): ?>
<div class="alert alert-warning" role="alert"><strong>Onay gerekiyor.</strong>
  <?php if ($onayGerekli['basarisiz']): ?><?= (int) $onayGerekli['basarisiz'] ?> test vakası geçmiyor (bu sürüm kaydedilse de yayına alınamaz).<?php endif; ?>
  <?php if ($onayGerekli['degisen']): ?><?= (int) $onayGerekli['degisen'] ?> test girdisinde sonuç yayındaki sürümden farklı.<?php endif; ?>
  Aşağıdaki sonuçları inceleyin; yine de kaydetmek için "Sonuçların değiştiğini gördüm" kutusunu işaretleyip yeniden kaydedin.</div>
<?php endif; ?>

<?php if ($testler !== null): $gecen = count(array_filter($testler, static fn ($r) => $r['gecti']));
  $tabanKalan = array_values(array_filter($testler, static fn ($r) => !$r['gecti'] && str_starts_with((string) $r['ad'], 'Taban (kod):'))); ?>
<section class="card" id="sonuclar">
  <h2>Test sonuçları <span class="badge <?= $gecen === count($testler) ? 'badge-ok' : 'badge-err' ?>"><?= $gecen ?>/<?= count($testler) ?> geçti</span></h2>
  <?php if ($yayinRed): ?>
  <div class="alert alert-error" role="alert"><strong>Bu sürüm yayına alınamadı.</strong> Yayına alma anında tüm testler yeniden çalıştırılır; aşağıda
    "Kaldı" olan her test yayını engeller. Ayrıntı sütunu hangi çıktının beklenen ve gelen değerini gösterir.</div>
  <?php endif; ?>
  <?php if ($tabanKalan): ?>
  <div class="alert alert-warning" role="note"><strong><?= count($tabanKalan) ?> taban (kod) testi geçmiyor.</strong>
    Taban testleri aracın koddaki <code>formul.json</code> dosyasından gelir ve panelden değiştirilemez: hesap yönteminin korunmasını sağlar.
    Yasal oran, tutar ve süreler (ör. tazminat oranları, götürü gider oranı, amortisman sınırı) <strong>Yıllık Parametreler / Parametre dönemleri</strong>
    ekranında tutulur; bir oran değiştiyse formülü değil parametreyi değiştirin — taban testleri kendi oranlarını sabitlediği için etkilenmez.
    Hesap yöntemi gerçekten değiştiyse koddaki <code>formul.json</code> (ve testleri) güncellenmelidir.</div>
  <?php endif; ?>
  <?php if (!$testler): ?><p class="muted">Bu tanımda test vakası yok. Yayına almadan önce en az birkaç örnek ekleyin.</p><?php else: ?>
  <div class="table-wrap formul-kap"><table class="tbl formul-test">
    <thead><tr><th scope="col">Test</th><th scope="col">Durum</th><th scope="col">Ayrıntı</th></tr></thead>
    <tbody><?php foreach ($testler as $r): ?>
      <tr><td><?= e($r['ad']) ?><?= str_starts_with((string) $r['ad'], 'Taban (kod):') ? ' <span class="badge badge-info">kod — panelden değişmez</span>' : '' ?></td><td><span class="badge <?= $r['gecti'] ? 'badge-ok' : 'badge-err' ?>"><?= $r['gecti'] ? 'Geçti' : 'Kaldı' ?></span></td>
        <td class="formul-hucre"><?= e($r['mesaj'] !== '' ? $r['mesaj'] : $sonucMetni(['ciktilar' => $r['ciktilar'] ?? []])) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
  <?php if ($karsilastirma && $karsilastirma[0]['eski'] !== null): $deg = count(array_filter($karsilastirma, static fn ($r) => $r['farkli'])); ?>
  <h3>Yayındaki sürümle karşılaştırma (sürüm <?= (int) $karsilastirma[0]['eskiSurum'] ?>) <span class="badge <?= $deg ? 'badge-warn' : 'badge-ok' ?>"><?= $deg ? $deg . ' girdide sonuç değişti' : 'Sonuçlar aynı' ?></span></h3>
  <div class="table-wrap formul-kap"><table class="tbl formul-test">
    <thead><tr><th scope="col">Test girdisi</th><th scope="col">Yayındaki</th><th scope="col">Bu taslak</th></tr></thead>
    <tbody><?php foreach ($karsilastirma as $r): ?>
      <tr class="<?= $r['farkli'] ? 'formul-degisti' : '' ?>"><td><?= e($r['ad']) ?><br><small class="muted"><?= e($girdiMetni($r['girdi'])) ?></small></td>
        <td class="formul-hucre"><?= e($sonucMetni($r['eski'])) ?></td><td class="formul-hucre"><?= $r['farkli'] ? '<strong>' . e($sonucMetni($r['yeni'])) . '</strong>' : e($sonucMetni($r['yeni'])) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
  <?php if ($ornekSonuc): ?>
  <h3>Elle girilen örnek</h3>
  <?php if (isset($ornekSonuc['hata']) && !isset($ornekSonuc['yeni'])): ?><p class="alert alert-error"><?= e($ornekSonuc['hata']) ?></p><?php else: ?>
  <dl class="formul-ornek">
    <dt>Girdi</dt><dd><?= e($girdiMetni($ornekSonuc['girdi'])) ?></dd>
    <dt>Bu taslak</dt><dd><?= e($sonucMetni($ornekSonuc['yeni'])) ?></dd>
    <?php if ($ornekSonuc['eski'] !== null): ?><dt>Yayındaki</dt><dd><?= e($sonucMetni($ornekSonuc['eski'])) ?><?= $ornekSonuc['farkli'] ? ' <span class="badge badge-warn">farklı</span>' : '' ?></dd><?php endif; ?>
  </dl>
  <?php endif; ?>
  <?php endif; ?>
</section>
<?php endif; ?>

<form method="post" action="<?= e(admin_path('formuller/' . $modul)) ?>" class="formul-form" data-formul-form novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="kip" value="alan">
  <section class="card">
    <h2>Tanım</h2>
    <label class="fld"><span>Açıklama (yöntem, yasal dayanak)</span><textarea name="aciklama" rows="4" maxlength="1000"><?= e($kaynak['aciklama'] ?? '') ?></textarea></label>

    <h3>Girdiler <small class="muted">— hesaba verilen değerler; formüllerde adıyla kullanılır. Kaynak: <strong>Form</strong> kullanıcının girdiği,
      <strong>Kodda hesaplanır</strong> aracın kodunun hesaplayıp verdiği (ör. hizmet süresi — formülden değiştirilemez),
      <strong>Parametre</strong> Yıllık Parametreler / Parametre dönemlerinden gelen değer (değeri orada değiştirin)</small></h3>
    <div class="table-wrap formul-kap"><table class="tbl formul-satirlar">
      <thead><tr><th scope="col">Ad</th><th scope="col">Tür</th><th scope="col">Etiket</th><th scope="col">Seçenekler</th><th scope="col">Kaynak</th><th scope="col"><span class="sr-only">Sil</span></th></tr></thead>
      <tbody data-satirlar="girdi"><?php foreach ($kaynak['girdiler'] ?? [] as $r): ?><?= $girdiSatir(is_array($r) ? $r : []) ?><?php endforeach; ?></tbody>
    </table></div>
    <template data-sablon="girdi"><?= $girdiSatir() ?></template>
    <button type="button" class="btn btn-ghost btn-sm" data-satir-ekle="girdi"><?= icon('plus') ?> Girdi ekle</button>

    <h3>Doğrulamalar <small class="muted">— sırayla denetlenir; koşul <em>yanlış</em> ise mesaj kullanıcıya gösterilir</small></h3>
    <div class="table-wrap formul-kap"><table class="tbl formul-satirlar">
      <thead><tr><th scope="col">Koşul (doğru olmalı)</th><th scope="col">Hata mesajı</th><th scope="col">Alan</th><th scope="col">Sonra (adım)</th><th scope="col"><span class="sr-only">Sil</span></th></tr></thead>
      <tbody data-satirlar="dogrulama"><?php foreach ($kaynak['dogrulamalar'] ?? [] as $r): ?><?= $dogSatir(is_array($r) ? $r : []) ?><?php endforeach; ?></tbody>
    </table></div>
    <template data-sablon="dogrulama"><?= $dogSatir() ?></template>
    <button type="button" class="btn btn-ghost btn-sm" data-satir-ekle="dogrulama"><?= icon('plus') ?> Doğrulama ekle</button>

    <h3>Adımlar <small class="muted">— adlandırılmış ara sonuçlar; her adım kendinden öncekileri kullanabilir</small></h3>
    <div class="table-wrap formul-kap"><table class="tbl formul-satirlar">
      <thead><tr><th scope="col">Ad</th><th scope="col">Formül</th><th scope="col">Açıklama</th><th scope="col"><span class="sr-only">Sil</span></th></tr></thead>
      <tbody data-satirlar="adim"><?php foreach ($kaynak['adimlar'] ?? [] as $r): ?><?= $adimSatir(is_array($r) ? $r : []) ?><?php endforeach; ?></tbody>
    </table></div>
    <template data-sablon="adim"><?= $adimSatir() ?></template>
    <template data-sablon="altadim"><?= $altSatir([], '', false) ?></template>
    <template data-sablon="altadim-plan"><?= $altSatir([], '', true) ?></template>
    <button type="button" class="btn btn-ghost btn-sm" data-satir-ekle="adim"><?= icon('plus') ?> Adım ekle</button>

    <h3>Çıktılar <small class="muted">— araç sayfasında gösterilen sonuçlar (adlar aracın beklediği adlarla aynı olmalı)</small></h3>
    <div class="table-wrap formul-kap"><table class="tbl formul-satirlar">
      <thead><tr><th scope="col">Ad</th><th scope="col">Formül</th><th scope="col">Etiket</th><th scope="col"><span class="sr-only">Sil</span></th></tr></thead>
      <tbody data-satirlar="cikti"><?php foreach ($kaynak['ciktilar'] ?? [] as $r): ?><?= $ciktiSatir(is_array($r) ? $r : []) ?><?php endforeach; ?></tbody>
    </table></div>
    <template data-sablon="cikti"><?= $ciktiSatir() ?></template>
    <button type="button" class="btn btn-ghost btn-sm" data-satir-ekle="cikti"><?= icon('plus') ?> Çıktı ekle</button>

    <h3>İşlevler <small class="muted">— alt hesaplar (ör. bordro); adımlarda ve diğer işlevlerde <code>ad(…)</code> ile çağrılır. Yalnız
      kendinden önce tanımlı işlevleri çağırabilir; kapsamı girdiler, parametreleri ve kendi adımlarıdır</small></h3>
    <div data-satirlar="islev"><?php foreach (is_array($kaynak['islevler'] ?? null) ? $kaynak['islevler'] : [] as $r): ?><?= $islevSatir(is_array($r) ? $r : []) ?><?php endforeach; ?></div>
    <template data-sablon="islev"><?= $islevSatir() ?></template>
    <button type="button" class="btn btn-ghost btn-sm" data-satir-ekle="islev"><?= icon('plus') ?> İşlev ekle</button>

    <div class="formul-iki">
      <label class="fld"><span>Tablolar (JSON) — formülde <code>tablo.ad</code></span>
        <textarea name="tablolar" rows="6" class="code" data-json-alan><?= e($jsonAlan($kaynak['tablolar'] ?? null, '{}')) ?></textarea>
        <small>Ör. <code>{"oranlar": [[190000, 15], [null, 40]]}</code>. Yıllık değişen tablolar için Parametre dönemlerini (<code>param.ad</code>) tercih edin.</small></label>
      <label class="fld"><span>Test vakaları (JSON)</span>
        <textarea name="testler" rows="6" class="code" data-json-alan><?= e($jsonAlan($kaynak['testler'] ?? null, '[]')) ?></textarea>
        <small><code>[{"ad": "…", "girdi": {…}, "beklenen": {…}}]</code> ya da <code>"hata": "mesaj"</code>; isteğe bağlı <code>"param"</code>, <code>"tolerans"</code>.</small></label>
    </div>
    <div class="formul-canli" data-derle-durum aria-live="polite"></div>
  </section>

  <section class="card">
    <h2>Dene ve kaydet</h2>
    <label class="fld"><span>Elle örnek (JSON, isteğe bağlı)</span>
      <textarea name="ornek" rows="2" class="code" placeholder='{"tutar": 25000, "oran": 20}'><?= e($ornek ?? '') ?></textarea></label>
    <label class="fld"><span>Sürüm notu (ne değişti, kaynak)</span><input type="text" name="not" maxlength="255" value="<?= e($not ?? '') ?>"></label>
    <?php if ($onayGerekli): ?>
    <label class="check formul-onay"><input type="checkbox" name="onay" value="1"> Sonuçların değiştiğini / başarısız testleri gördüm; yine de taslak olarak kaydet.</label>
    <?php endif; ?>
    <div class="actions formul-dugmeler">
      <button class="btn btn-ghost" type="submit" name="islem" value="dene">Dene (testleri çalıştır, karşılaştır)</button>
      <button class="btn btn-primary" type="submit" name="islem" value="kaydet">Yeni sürüm olarak kaydet</button>
    </div>
    <p class="muted">Kaydetmek yayındaki hesabı değiştirmez. Yayına almak için aşağıdaki sürüm geçmişini kullanın; tüm testler geçmelidir.</p>
  </section>
  <input type="hidden" name="form_tamam" value="1"><?php /* formun SON alanı: sunucuya ulaşmadıysa form kesilmiştir (max_input_vars) */ ?>
</form>

<details class="card">
  <summary><strong>JSON olarak düzenle</strong> (ileri düzey)</summary>
  <form method="post" action="<?= e(admin_path('formuller/' . $modul)) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="kip" value="json">
    <textarea name="tanim_json" rows="18" class="code formul-json" data-json-tanim aria-label="Tanım JSON"><?= e($jsonMetin) ?></textarea>
    <div class="formul-canli" data-json-durum aria-live="polite"></div>
    <label class="fld"><span>Sürüm notu</span><input type="text" name="not" maxlength="255"></label>
    <?php if ($onayGerekli): ?><label class="check"><input type="checkbox" name="onay" value="1"> Sonuç farklarını gördüm; yine de kaydet.</label><?php endif; ?>
    <div class="actions formul-dugmeler">
      <button class="btn btn-ghost" type="submit" name="islem" value="dene">Dene</button>
      <button class="btn btn-primary" type="submit" name="islem" value="kaydet">Yeni sürüm olarak kaydet</button>
    </div>
  </form>
</details>

<details class="card">
  <summary><strong>Formül dili — kısa başvuru</strong></summary>
  <div class="formul-basvuru">
    <p><strong>Sayılar:</strong> <code>1250</code>, <code>0,5</code> ya da <code>0.5</code> (binlik ayırıcı yok), <code>1e11</code>. <strong>Metin:</strong> <code>"brut"</code>. <strong>Mantıksal:</strong> <code>doğru</code>, <code>yanlış</code>.</p>
    <p><strong>İşleçler:</strong> <code>+ - * / ^</code> (× ÷ − de olur; üs tam sayı), <code>( )</code>, karşılaştırma <code>= &lt;&gt; &lt; &gt; &lt;= &gt;=</code>, <code>ve</code>, <code>veya</code>, <code>değil</code>.
      Bağımsız değişkenler <strong>noktalı virgülle</strong> ayrılır: <code>min(a; b)</code>.</p>
    <p><strong>İşlevler:</strong> <code>eğer(koşul; a; b)</code>, <code>min</code>, <code>max</code>, <code>yuvarla(x; n)</code> (yarım yukarı), <code>aşağı(x; n)</code>, <code>yukarı(x; n)</code>,
      <code>mutlak</code>, <code>işaret</code>, <code>kök</code>, <code>dilim(tutar; tablo)</code> (artan oranlı vergi), <code>dilim_marjinal(tutar; tablo)</code>,
      <code>tablo_bul(değer; tablo; sütun)</code>, <code>tablo_tarih(tarih; tablo; sütun)</code>, <code>gün_farkı(t1; t2)</code>, <code>yılı</code>, <code>ayı</code>, <code>günü</code>,
      <code>kuruş(x)</code>, <code>yuvarla_tam(x; n)</code>.</p>
    <p><strong>Tarih:</strong> <code>ay_ekle(t; n)</code> (ay sonu kırpılır: 31.01 + 1 → 28/29.02), <code>ay_farkı(t1; t2)</code> (tam takvim ayı), <code>gün_ekle(t; n)</code>,
      <code>tarih(yıl; ay; gün)</code> (taşar: 13. ay → ertesi Ocak), <code>ay_sonu(t)</code>, <code>haftanın_günü(t)</code> (1 Pzt … 7 Paz). <strong>Üs:</strong> <code>üs(x; y)</code> (gerçel üs).
      <strong>Tablo:</strong> <code>tablo_bul_alt(d; tablo; sütun)</code> (d ≥ ilk sütun olan ilk satır), <code>tablo_tam(d; tablo; sütun; yoksa)</code>, <code>boş()</code>, <code>boş_mu(x)</code>.</p>
    <p><strong>Plan (sınırlı tekrar):</strong> adımın "Plan" bölümünde satır sayısı (ör. <code>vade</code>), isteğe bağlı dur koşulu (ör. <code>kalan &lt;= 0</code>) ve satır adımları; satırda
      <code>satır()</code>, <code>önceki(ad; ilk)</code>. Plan ve liste girdisi üzerinde <code>hücre(p; satır; "sütun")</code>, <code>satır_sayısı(p)</code>, <code>topla(p; "sütun")</code>,
      <code>son(p; "sütun"; boşsa)</code>, <code>bugünkü_değer(oran; p; "sütun")</code>, <code>sırala(p; "sütun"; azalan)</code>, <code>grupla(p; "anahtar"; "toplanan"; "son:sütun")</code>,
      <code>en_büyük_satır</code>, <code>en_küçük_satır</code>, <code>ilk_satır</code>. En çok 10 000 satır.</p>
    <p><strong>Çözüm:</strong> <code>ikili_ara(alt; üst; işlev; …)</code> (koşulu sağlayan en küçük tam sayı), <code>kök_bul(alt; üst; n; işlev; …)</code> (n adım ikiye bölme).
      Doğrulamanın <strong>Sonra</strong> alanı: o adım hesaplandıktan sonra denetlenir. Ayrıntı: <code>docs/panel/formul-dil-ekleri.md</code>.</p>
    <p><strong>Adlar:</strong> girdiler, önceki adımlar, <code>param.anahtar</code> (Yıllık Parametreler / Parametre dönemleri; seçili dönemin değeri), <code>tablo.ad</code>.</p>
    <p>Ayrıntı: <code>docs/panel/formul-sistemi.md</code>.</p>
  </div>
</details>

<section class="card" id="surumler">
  <h2>Sürüm geçmişi</h2>
  <?php if (!$surumler): ?><p class="muted">Henüz kaydedilmiş sürüm yok.</p><?php else: ?>
  <div class="table-wrap formul-kap"><table class="tbl">
    <thead><tr><th scope="col">Sürüm</th><th scope="col">Tarih</th><th scope="col">Değiştiren</th><th scope="col">Not</th><th scope="col">Testler</th><th scope="col"><span class="sr-only">İşlem</span></th></tr></thead>
    <tbody><?php foreach ($surumler as $s): $no = (int) $s['surum_no']; $yay = (int) $s['yayinda'] === 1; ?>
      <tr>
        <td><strong><?= $no ?></strong><?= $yay ? ' <span class="badge badge-ok">Yayında</span>' : '' ?></td>
        <td class="nowrap"><?= e((string) $s['olusturma']) ?></td>
        <td><?= e((string) $s['degistiren']) ?></td>
        <td><?= e((string) $s['notu']) ?></td>
        <td><span class="badge <?= (int) $s['testler_gecti'] === 1 ? 'badge-ok' : 'badge-err' ?>"><?= e((string) $s['test_ozeti']) ?></span></td>
        <td class="actions">
          <a class="btn btn-ghost btn-sm" href="<?= e(admin_path('formuller/' . $modul) . '?surum=' . $no) ?>">Aç</a>
          <a class="btn btn-ghost btn-sm" href="<?= e(admin_path('formuller/' . $modul . '/surum/' . $no)) ?>">Fark</a>
          <?php if (!$yay): ?>
          <form method="post" action="<?= e(admin_path('formuller/' . $modul . '/yayinla')) ?>" class="formul-satir-form" data-confirm="Sürüm <?= $no ?> yayına alınsın mı? Testler yeniden çalıştırılır; araç hemen bu formülle hesaplamaya başlar."><?= csrf_field() ?>
            <input type="hidden" name="surum" value="<?= $no ?>">
            <button class="btn <?= $yayinda !== null && $no < $yayinda ? 'btn-ghost' : 'btn-primary' ?> btn-sm" type="submit"><?= $yayinda !== null && $no < $yayinda ? 'Geri al (bu sürüme dön)' : 'Yayına al' ?></button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>

<script type="application/json" id="formul-param"><?= json_encode($param, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/formul.js')) ?>" defer></script>
<script src="<?= e(asset('js/admin-formul.js')) ?>" defer></script>
