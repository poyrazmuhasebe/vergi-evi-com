<?php
/**
 * Yönetim paneli: Güncelleme notları (K2: bildirim yalnız panelde, e-posta yok). Tek yerde: okunmamış uyarı/alarm özeti,
 * onay bekleyen öneriler (gölge kanıtıyla; onay/ret mevcut uçlara), karantina kuyruğu (son 30 gün, neden + gölge kanıtı) ve süzülebilir
 * not listesi (önem, kaynak, tür, okunmamış; tek / seçilen / süzgece uyan tümü okundu). JS kapalıyken her şey form ile çalışır;
 * assets/js/admin-guncelleme-notlar.js yalnız "tümünü seç" ve seçim sayısı ekler. Not başlığı kod kalıbıdır; ayrıntıdaki kaynak metni
 * dahil her şey e() ile basılır.
 * Değişkenler: $hazir, $notlar, $sayfa, $sayfaSayisi, $toplam, $f (onem/kod/tur/okunmamis), $ozet, $bekleyenler, $karantina,
 * $acikGecmis (gecmis_id => true: açık karantina notu var), $kaynakAdi, $yollar.
 *
 * @var App\Core\View $this
 */
use App\Core\AdminListe as L;

$this->layout('layouts/admin', ['title' => 'Güncelleme notları', 'active' => 'otomatik-guncelleme/notlar']);
$hazir = !isset($hazir) || !empty($hazir);
$notlar = isset($notlar) && is_array($notlar) ? array_values($notlar) : [];
$sayfa = max(1, (int) ($sayfa ?? 1));
$sayfaSayisi = max(1, (int) ($sayfaSayisi ?? 1));
$toplam = (int) ($toplam ?? count($notlar));
$f = isset($f) && is_array($f) ? $f : [];
$f = ['onem' => (string) ($f['onem'] ?? ''), 'kod' => (string) ($f['kod'] ?? ''), 'tur' => (string) ($f['tur'] ?? ''), 'okunmamis' => (string) ($f['okunmamis'] ?? '')];
$ozet = isset($ozet) && is_array($ozet) ? $ozet : null;
$bekleyenler = isset($bekleyenler) && is_array($bekleyenler) ? array_values($bekleyenler) : [];
$karantina = isset($karantina) && is_array($karantina) ? array_values($karantina) : [];
$acikGecmis = isset($acikGecmis) && is_array($acikGecmis) ? $acikGecmis : [];
$kaynakAdi = isset($kaynakAdi) && is_array($kaynakAdi) ? $kaynakAdi : [];
$yollar = isset($yollar) && is_array($yollar) ? $yollar : [];
$yol = static fn (string $k, string $alt): string => isset($yollar[$k]) && $yollar[$k] !== '' ? rtrim((string) $yollar[$k], '/') : admin_path('otomatik-guncelleme' . $alt);
$altYol = 'otomatik-guncelleme/notlar';
$zaman = static fn (?string $t): string => $t ? (($ts = strtotime($t)) !== false ? date('d.m.Y H:i', $ts) : $t) : '';
$onemAd = ['alarm' => 'Alarm', 'uyari' => 'Uyarı', 'bilgi' => 'Bilgi'];
$onemSinif = ['alarm' => 'badge-err', 'uyari' => 'badge-warn', 'bilgi' => 'badge-info'];
$turAd = [
    'uygulandi' => 'Otomatik uygulandı', 'onay_bekliyor' => 'Onay bekliyor', 'karantina' => 'Karantina', 'golge_alarm' => 'Gölge alarmı',
    'golge_yapilamadi' => 'Gölge yapılamadı', 'hata' => 'Kaynak hatası', 'eksik' => 'Eksik veri', 'okunamadi' => 'Okunamadı',
    'ardisik_hata' => 'Art arda hata', 'duzeldi' => 'Kaynak düzeldi', 'oneri_eskidi' => 'Eskimiş öneri', 'metin_tutarsiz' => 'Metin tutarsızlığı',
    'ozet' => 'Gece özeti', 'on_deneme' => 'Ön deneme', 'kurum_rehberi' => 'Kurum rehberi kontrolü',
];
$kategoriAd = ['A' => 'kaynak okunamadı / yapı değişti', 'B' => 'biçim bozuk ya da birim/ölçek hatası', 'C' => 'süreklilik bozuk', 'D' => 'makul aralık dışı',
    'E' => 'kaynaklar çelişiyor', 'F' => 'gölge denetimi başarısız (bir araç bozuldu)', 'H' => 'yayımlanmış ama alınamadı'];
$durumAd = ['acik' => 'Okunmadı', 'okundu' => 'Okundu', 'kapatildi' => 'Kapandı'];
$metinler = static fn ($v): array => array_values(array_filter(array_map(static fn ($x) => is_scalar($x) ? (string) $x : '', is_array($v) ? $v : []), static fn ($x) => $x !== ''));
$gizliSuzgec = '';
foreach ($f + ['sayfa' => $sayfa > 1 ? (string) $sayfa : ''] as $__k => $__v) {
    if ($__v !== '') {
        $gizliSuzgec .= '<input type="hidden" name="' . e($__k) . '" value="' . e($__v) . '">';
    }
}
$acikSayi = count(array_filter($notlar, static fn ($n) => ($n['durum'] ?? '') === 'acik'));
?>
<div class="page-head"><h1>Güncelleme notları</h1>
  <a class="btn btn-ghost btn-sm" href="<?= e(admin_path('otomatik-guncelleme')) ?>">← Otomatik güncelleme</a></div>
<p class="muted">Otomatik güncellemenin insanın görmesi gereken her sonucu burada not olarak durur: otomatik uygulanan değerler, onaya düşen öneriler,
  karantinaya alınan (uygulanmayan) değerler, okunamayan kaynaklar, art arda hata alarmları ve her gecenin özeti. Bildirim yalnız bu paneldedir
  (e-posta gönderilmez); menüdeki sayı okunmamış <strong>uyarı ve alarm</strong> sayısıdır. Okunan bilgi notları 180 gün sonra silinir; uyarı ve alarmlar silinmez.</p>
<?php if (!$hazir): ?><div class="alert alert-error" role="alert"><strong>Veritabanı güncellemesi gerekli.</strong> Güncelleme notları tablosu henüz kurulmamış;
  bekleyen veritabanı güncellemesini (migration) uygulayın.</div><?php endif; ?>

<?php if ($ozet !== null): ?>
<div class="stats og-not-ozet">
  <a class="stat <?= (int) $ozet['alarm'] > 0 ? 'stat-warn' : '' ?>" href="<?= e(L::url($altYol, ['onem' => 'alarm', 'okunmamis' => '1'])) ?>#notlar"><b><?= (int) $ozet['alarm'] ?></b><span>Okunmamış alarm</span></a>
  <a class="stat <?= (int) $ozet['uyari'] > 0 ? 'stat-warn' : '' ?>" href="<?= e(L::url($altYol, ['onem' => 'uyari', 'okunmamis' => '1'])) ?>#notlar"><b><?= (int) $ozet['uyari'] ?></b><span>Okunmamış uyarı</span></a>
  <a class="stat <?= (int) $ozet['bekleyen'] > 0 ? 'stat-warn' : '' ?>" href="#oneriler"><b><?= (int) $ozet['bekleyen'] ?></b><span>Onay bekleyen öneri</span></a>
  <a class="stat <?= (int) $ozet['karantina'] > 0 ? 'stat-warn' : '' ?>" href="#karantina"><b><?= (int) $ozet['karantina'] ?></b><span>Karantina (son 7 gün)</span></a>
</div>
<?php if (is_array($ozet['ozet'] ?? null)): ?><p class="og-gece-ozet"><strong>Son gece özeti:</strong> <?= e((string) $ozet['ozet']['baslik']) ?></p><?php endif; ?>
<?php endif; ?>

<section class="card og-oneriler" id="oneriler" aria-labelledby="og-not-oneri-baslik">
  <h2 id="og-not-oneri-baslik">Onay bekleyen öneriler <?php if ($bekleyenler): ?><span class="badge badge-warn"><?= count($bekleyenler) ?></span><?php endif; ?></h2>
  <?php if (!$bekleyenler): ?>
    <p class="muted">Onay bekleyen öneri yok.</p>
  <?php else: ?>
    <p class="muted">Otomatik uygulanmayan değişiklikler. Resmî kaynakla karşılaştırıp onaylayın ya da reddedin; sonuçlanan önerinin notu kendiliğinden kapanır.</p>
    <?php foreach ($bekleyenler as $o): ?>
    <?= $this->insert('admin/otomatik-guncelleme/_oneri-kart', ['o' => $o, 'oneriTaban' => $yol('oneri', '/oneri'), 'kaynakAdi' => $kaynakAdi, 'don' => 'notlar']) ?>
    <?php endforeach; ?>
  <?php endif; ?>
</section>

<section class="card og-karantina" id="karantina" aria-labelledby="og-karantina-baslik">
  <h2 id="og-karantina-baslik">Karantina kuyruğu <small class="muted">(son 30 gün)</small> <?php if ($karantina): ?><span class="badge badge-err"><?= count($karantina) ?></span><?php endif; ?></h2>
  <?php if (!$karantina): ?>
    <p class="muted">Son 30 günde karantinaya alınan değer yok.</p>
  <?php else: ?>
    <p class="muted">Bu değerler bir güvenlik denetimini geçmediği için <strong>uygulanmadı ve onaya da sunulmadı</strong>; sitede eski değer kullanılmaya devam ediyor.
      Nedeni inceleyin, resmî kaynakla karşılaştırın; değer doğruysa <a href="<?= e(admin_path('parametreler')) ?>">Parametre dönemleri</a> ekranından elle girin
      ya da kaynak düzeldikten sonra yeniden sorgulayın.</p>
    <ul class="og-kuyruk">
    <?php foreach ($karantina as $q): $qid = (int) ($q['id'] ?? 0); $kq = is_array($q['karantina'] ?? null) ? $q['karantina'] : [];
        $kat = (string) ($kq['kategori'] ?? ''); $nedenler = $metinler($kq['nedenler'] ?? []); $acik = isset($acikGecmis[$qid]); ?>
      <li class="og-kuyruk-oge" aria-labelledby="og-kq-<?= $qid ?>">
        <p class="og-kuyruk-bas"><strong id="og-kq-<?= $qid ?>"><?= e((string) ($q['kaynak_ad'] ?? ($kaynakAdi[$q['kod'] ?? ''] ?? ($q['kod'] ?? '')))) ?></strong>
          <small class="muted nowrap"><?= e($zaman((string) ($q['zaman'] ?? ''))) ?> · <?= ($q['tetik'] ?? '') === 'cron' ? 'Cron' : 'Panel' ?></small>
          <span class="badge badge-err">Kategori <?= e($kat !== '' ? $kat : '?') ?><?= isset($kategoriAd[$kat]) ? ': ' . e($kategoriAd[$kat]) : '' ?></span>
          <?php if (!empty($kq['alarm'])): ?><span class="badge badge-err og-alarm">ALARM: elle denetleyin</span><?php endif; ?>
          <?= $acik ? '<span class="badge badge-warn">Okunmadı</span>' : '<span class="badge">Okundu</span>' ?></p>
        <?php if (!empty($q['mesaj'])): ?><p class="og-mesaj"><?= e((string) $q['mesaj']) ?></p><?php endif; ?>
        <?php if ($nedenler): ?><ul class="og-golge-liste"><?php foreach ($nedenler as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <?= $this->insert('admin/otomatik-guncelleme/_golge-ozeti', ['golge' => is_array($q['golge'] ?? null) ? $q['golge'] : null, 'baslik' => 'Gölge denetimi']) ?>
        <div class="og-kuyruk-islem">
          <a class="btn btn-ghost btn-sm" href="<?= e(L::url('otomatik-guncelleme/gecmis', ['kod' => (string) ($q['kod'] ?? '')])) ?>">Kaynağın geçmişi</a>
          <?php if ($acik): ?><form method="post" action="<?= e($yol('okundu', '/notlar/okundu')) ?>"><?= csrf_field() ?><input type="hidden" name="gecmis" value="<?= $qid ?>"><?= $gizliSuzgec ?>
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('check') ?> İncelendi, okundu işaretle</button></form><?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<section class="card og-notlar" id="notlar" aria-labelledby="og-notlar-baslik">
  <h2 id="og-notlar-baslik">Notlar</h2>
  <form method="get" action="<?= e(admin_path($altYol)) ?>#notlar" class="liste-suzgec" role="search" aria-label="Notları süz">
    <label class="fld"><span>Önem</span><select name="onem"><option value="">Tümü</option>
      <?php foreach ($onemAd as $v => $t): ?><option value="<?= e($v) ?>"<?= $f['onem'] === $v ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span>Kaynak</span><select name="kod"><option value="">Tümü</option>
      <?php foreach ($kaynakAdi as $v => $t): ?><option value="<?= e((string) $v) ?>"<?= $f['kod'] === (string) $v ? ' selected' : '' ?>><?= e((string) $t) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span>Tür</span><select name="tur"><option value="">Tümü</option>
      <?php foreach ($turAd as $v => $t): ?><option value="<?= e($v) ?>"<?= $f['tur'] === $v ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
    <label class="check og-okunmamis"><input type="checkbox" name="okunmamis" value="1"<?= $f['okunmamis'] === '1' ? ' checked' : '' ?>> <span>Yalnız okunmamış</span></label>
    <div class="fld liste-suzgec-dugme"><span aria-hidden="true">&nbsp;</span><span class="og-dugme-cift">
      <button class="btn btn-ghost" type="submit">Filtrele</button>
      <a class="btn btn-ghost" href="<?= e(admin_path($altYol)) ?>#notlar">Temizle</a></span></div>
  </form>
  <?= L::ozet($altYol, $f, $toplam, $toplam, $sayfa, $sayfaSayisi, 'not') ?>
  <?php if (!$notlar): ?>
    <?= L::bos($altYol, $f) ?>
  <?php else: ?>
  <form method="post" action="<?= e($yol('okundu', '/notlar/okundu')) ?>" class="og-not-form" data-og-not-form>
    <?= csrf_field() ?><?= $gizliSuzgec ?>
    <div class="table-wrap"><table class="tbl og-not-tbl">
      <thead><tr>
        <th scope="col" class="og-sec"><span class="og-js" hidden><input type="checkbox" data-og-not-tumu aria-label="Bu sayfadaki okunmamış notların tümünü seç"></span><span class="sr-only">Seç</span></th>
        <th scope="col">Zaman</th><th scope="col">Önem</th><th scope="col">Kaynak</th><th scope="col">Not</th><th scope="col">Durum</th>
      </tr></thead>
      <tbody>
      <?php foreach ($notlar as $n): $nid = (int) ($n['id'] ?? 0); $on = (string) ($n['onem'] ?? 'bilgi'); $tur = (string) ($n['tur'] ?? ''); $nd = (string) ($n['durum'] ?? 'acik');
          $a = is_array($n['ayrinti'] ?? null) ? $n['ayrinti'] : []; $kodN = $n['kod'] ?? null; $kar = is_array($a['karantina'] ?? null) ? $a['karantina'] : null; ?>
        <tr class="og-not og-not-<?= e($on) ?><?= $nd === 'acik' ? ' og-not-acik' : '' ?>">
          <td class="og-sec" data-etiket="Seç"><?php if ($nd === 'acik'): ?><input type="checkbox" name="id[]" value="<?= $nid ?>" data-og-not-sec aria-label="Seç: <?= e(mb_strimwidth((string) ($n['baslik'] ?? ''), 0, 80, '…')) ?>"><?php endif; ?></td>
          <td data-etiket="Zaman" class="nowrap"><?= e($zaman((string) ($n['zaman'] ?? ''))) ?></td>
          <td data-etiket="Önem"><span class="badge <?= $onemSinif[$on] ?? '' ?>"><?= e($onemAd[$on] ?? $on) ?></span><br><small class="muted"><?= e($turAd[$tur] ?? $tur) ?></small></td>
          <td data-etiket="Kaynak"><?= $kodN !== null ? e((string) ($kaynakAdi[$kodN] ?? $kodN)) : '<span class="muted">—</span>' ?></td>
          <td data-etiket="Not"><?= e((string) ($n['baslik'] ?? '')) ?>
            <?php $mesaj = (string) ($a['mesaj'] ?? ''); $nedenler = $kar !== null ? $metinler($kar['nedenler'] ?? []) : []; $satirlar = $metinler($a['satirlar'] ?? []);
            $golge = is_array($a['golge'] ?? null) ? $a['golge'] : null; $sayilar = $tur === 'ozet' && is_array($a['kaynaklar'] ?? null) ? $a['kaynaklar'] : [];
            if ($mesaj !== '' || $nedenler || $satirlar || ($golge !== null && isset($golge['durum'])) || $sayilar): ?>
            <details class="og-not-ayrinti"><summary>Ayrıntı</summary>
              <?php if ($mesaj !== ''): ?><p class="og-mesaj"><?= e($mesaj) ?></p><?php endif; ?>
              <?php if ($kar !== null && ($kar['kategori'] ?? '') !== ''): ?><p>Kategori <?= e((string) $kar['kategori']) ?><?= isset($kategoriAd[(string) $kar['kategori']]) ? ': ' . e($kategoriAd[(string) $kar['kategori']]) : '' ?></p><?php endif; ?>
              <?php if ($nedenler): ?><ul class="og-golge-liste"><?php foreach ($nedenler as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
              <?php if ($satirlar): ?><ul class="og-golge-liste"><?php foreach (array_slice($satirlar, 0, 20) as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
              <?php if ($golge !== null && isset($golge['durum'])): ?><?= $this->insert('admin/otomatik-guncelleme/_golge-ozeti', ['golge' => $golge, 'baslik' => 'Gölge denetimi']) ?><?php endif; ?>
              <?php if ($sayilar): ?><ul class="og-golge-liste"><?php foreach ($sayilar as $x): if (!is_array($x)) { continue; } ?><li><code><?= e((string) ($x['kod'] ?? '')) ?></code>: <?= e((string) ($x['durum'] ?? '')) ?><?= !empty($x['uygulandi']) ? ' (uygulandı)' : (!empty($x['onay_bekliyor']) ? ' (onayda)' : '') ?></li><?php endforeach; ?></ul><?php endif; ?>
            </details>
            <?php endif; ?>
            <?php if (!empty($n['gecmis_id']) && $kodN !== null): ?><br><a class="og-not-bag" href="<?= e(L::url('otomatik-guncelleme/gecmis', ['kod' => (string) $kodN])) ?>">Geçmiş kaydı #<?= (int) $n['gecmis_id'] ?></a><?php endif; ?></td>
          <td data-etiket="Durum" class="og-not-durum"><?php if ($nd === 'acik'): ?><span class="badge badge-warn">Okunmadı</span>
              <button class="btn btn-ghost btn-sm" type="submit" name="tek" value="<?= $nid ?>"><?= icon('check') ?> Okundu<span class="sr-only">: <?= e(mb_strimwidth((string) ($n['baslik'] ?? ''), 0, 80, '…')) ?></span></button>
            <?php else: ?><span class="badge"><?= e($durumAd[$nd] ?? $nd) ?></span><?php if (!empty($n['okunma'])): ?><br><small class="muted nowrap"><?= e($zaman((string) $n['okunma'])) ?></small><?php endif; ?><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php if ($acikSayi > 0 || $f['okunmamis'] === '1'): ?>
    <p class="og-not-toplu">
      <button class="btn btn-ghost btn-sm" type="submit" data-og-not-secili><?= icon('check') ?> Seçilenleri okundu işaretle</button>
      <button class="btn btn-ghost btn-sm" type="submit" name="tumu" value="1" data-confirm="Süzgece uyan tüm okunmamış notlar (yalnız bu sayfadakiler değil) okundu işaretlensin mi?"><?= icon('check') ?> Süzgece uyan tümünü okundu işaretle</button>
      <span class="muted" role="status" aria-live="polite" data-og-not-sayi></span></p>
    <?php endif; ?>
  </form>
  <?= L::sayfaNav($altYol, $f, $sayfa, $sayfaSayisi, 'Not sayfaları') ?>
  <?php endif; ?>
</section>
<script src="<?= e(asset('js/admin-guncelleme-notlar.js')) ?>" defer></script>
