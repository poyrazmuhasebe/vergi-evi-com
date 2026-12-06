<?php
/** @var App\Core\View $this */
use App\Controllers\Admin\AramaKayitlariController as C;
use App\Core\AdminListe as L;
use App\Core\Arama\Gunluk;

$this->layout('layouts/admin', ['title' => 'Arama kayıtları', 'active' => 'arama-kayitlari']);
$p = C::param($f);
$link = static fn (array $ek): string => L::url('arama-kayitlari', array_merge($p, ['sayfa' => ''], $ek));
$ara = static fn (string $q): string => path('/arama') . '?q=' . rawurlencode($q);
$tr = static fn (string $d): string => date('d.m.Y', (int) strtotime($d));
$sayi = static fn (int|float $n, int $o = 0): string => number_format((float) $n, $o, ',', '.');
// Silme formlarının taşıdığı kapsam (arama kutusu hariç: silme süzgeçle — aralık, yüzey, sonuçsuz — sınırlıdır)
$kapsam = static function () use ($f): string {
    $h = '';
    foreach (['aralik', 'bas', 'bit', 'yuzey', 'sonucsuz', 'q', 'sira'] as $k) {
        if ((string) $f[$k] !== '') {
            $h .= '<input type="hidden" name="' . $k . '" value="' . e((string) $f[$k]) . '">';
        }
    }
    return $h . '<input type="hidden" name="boyut" value="' . (int) $f['boyut'] . '">';
};
// Boş durum ipucu (denetim C10): aralık (varsayılan 30 gün dışı), tarih, yüzey, sonuçsuz ya da arama etkinse "süzgeci temizleyin" gösterilir
$bosSuzgec = ['q' => $f['q'], 'sonucsuz' => $f['sonucsuz'], 'yuzey' => $f['yuzey'], 'bas' => $f['bas'], 'bit' => $f['bit'],
    'aralik' => in_array((string) $f['aralik'], ['', '30'], true) ? '' : (string) $f['aralik']];
?>
<div class="page-head"><h1>Arama kayıtları</h1>
  <div class="actions">
    <a class="btn btn-ghost" href="#rapor-pdf"><?= icon('download') ?> PDF rapor</a>
    <a class="btn btn-ghost" href="<?= e(L::url('arama-kayitlari/disa-aktar', ['sayfa' => ''] + $p)) ?>" download><?= icon('download') ?> CSV indir</a>
  </div>
</div>
<p class="muted">Site aramasında yazılan sorgular, anonim olarak: yalnız küçük harfe çevrilmiş sorgu, sonuç sayısı, gün ve yüzey tutulur.
IP adresi, çerez ve oturum bilgisi kaydedilmez; T.C. kimlik, vergi kimlik, IBAN, e-posta ve telefon biçimindeki sorgular hiç yazılmaz.
Öneri kutusundan (yazarken) yalnız sonuçsuz sorgular kaydedilir. Kayıtlar <?= (int) Gunluk::SAKLAMA_GUN ?> gün sonra bakım betiğiyle silinir.
Sayaçlar şişirmeye karşı süzülür: aynı ziyaretçinin aynı sorgusu günde bir kez sayılır, ziyaretçi başına saatte en çok <?= (int) Gunluk::ISTEMCI_SAAT ?> kayıt,
günde en çok <?= (int) Gunluk::GUNLUK_SATIR ?> farklı sorgu tutulur.</p>
<?php if ($hata): ?><div class="alert alert-warning" role="alert"><?= e($hata) ?></div><?php endif; ?>

<nav class="row-gap" aria-label="Tarih aralığı">
  <?php foreach (Gunluk::ARALIKLAR as $k => $l): if ($k === 'ozel') { continue; } ?>
    <a class="btn btn-sm <?= $f['aralik'] === (string) $k ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e($link(['aralik' => (string) $k === '30' ? '' : (string) $k, 'bas' => '', 'bit' => ''])) ?>"<?= $f['aralik'] === (string) $k ? ' aria-current="true"' : '' ?>><?= e($l) ?></a>
  <?php endforeach; ?>
</nav>

<form method="get" class="liste-suzgec" role="search" aria-label="Arama kayıtlarını süz" data-liste>
  <label class="fld fld-q"><span>Sorgularda ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Ör. kdv, kıdem" autocomplete="off" maxlength="<?= (int) L::MAX_Q ?>"></label>
  <label class="fld"><span>Tarih aralığı</span><select name="aralik">
    <?php foreach (Gunluk::ARALIKLAR as $k => $l): ?><option value="<?= e((string) $k) ?>"<?= $f['aralik'] === (string) $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
  </select></label>
  <label class="fld"><span>Başlangıç (özel)</span><input type="date" name="bas" value="<?= e($f['bas']) ?>"></label>
  <label class="fld"><span>Bitiş (özel)</span><input type="date" name="bit" value="<?= e($f['bit']) ?>"></label>
  <label class="fld"><span>Yüzey</span><select name="yuzey">
    <?php foreach (C::YUZEYLER as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['yuzey'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
  </select></label>
  <label class="fld"><span>Sıralama</span><select name="sira">
    <?php foreach (Gunluk::SIRALAR as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['sira'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
  </select></label>
  <label class="fld"><span>Sayfa başına</span><select name="boyut">
    <?php foreach (Gunluk::BOYUTLAR as $b): ?><option value="<?= (int) $b ?>"<?= $f['boyut'] === $b ? ' selected' : '' ?>><?= (int) $b ?></option><?php endforeach; ?>
  </select></label>
  <label class="check liste-suzgec-onay"><input type="checkbox" name="sonucsuz" value="1"<?= $f['sonucsuz'] === '1' ? ' checked' : '' ?>> Yalnız sonuçsuzlar</label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>

<div data-liste-sonuc>
<section class="ak-kartlar" aria-label="Seçili aralığın özeti">
  <div class="card ak-kart"><span class="muted">Toplam arama</span><strong><?= e($sayi($kart['toplam'])) ?></strong></div>
  <div class="card ak-kart"><span class="muted">Tekil sorgu</span><strong><?= e($sayi($kart['tekil'])) ?></strong></div>
  <div class="card ak-kart"><span class="muted">Sonuçsuz oranı</span><strong>%<?= e($sayi($kart['sonucsuz_oran'], 1)) ?></strong>
    <small class="muted"><?= e($sayi($kart['sonucsuz_adet'])) ?> sonuçsuz arama</small></div>
</section>
<div class="ak-grid">
  <?php foreach (['populer' => 'En çok aranan 10', 'sonucsuz' => 'En çok sonuçsuz kalan 10'] as $anah => $baslik): ?>
  <section class="card">
    <h2 class="h3"><?= e($baslik) ?></h2>
    <?php if (!$kart[$anah]): ?><?= L::bos('arama-kayitlari', $bosSuzgec) ?><?php else: ?>
    <ol class="ak-ilk10">
      <?php foreach ($kart[$anah] as $r): ?>
        <li><a href="<?= e($ara((string) $r['sorgu'])) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $r['sorgu']) ?></a> <span class="muted">· <?= (int) $r['adet'] ?></span></li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
  </section>
  <?php endforeach; ?>
</div>

<?= L::ozet('arama-kayitlari', ['q' => $f['q'], 'sonucsuz' => $f['sonucsuz'], 'yuzey' => $f['yuzey']], $toplam, $kart['tekil'], $sayfa, $sayfaSayisi, 'sorgu') ?>
<?= L::kesikNotu($kesik, Gunluk::ARAMA_SINIRI) ?>
<form method="post" action="<?= e(admin_path('arama-kayitlari/sil')) ?>" class="ak-liste">
  <?= csrf_field() ?>
  <?= $kapsam() ?>
  <input type="hidden" name="tur" value="secili">
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th scope="col"><span class="sr-only">Seç</span></th><th scope="col">Sorgu</th><th scope="col" class="num">Arama</th>
      <th scope="col" class="num" title="Kaç farklı günde arandı">Gün</th><th scope="col" class="num">Sonuç</th><th scope="col">Son</th><th scope="col"><span class="sr-only">İşlem</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): $s = (string) $r['sorgu']; ?>
      <tr>
        <td><input type="checkbox" name="sorgular[]" value="<?= e($s) ?>" id="ak-s<?= (int) $i ?>" aria-label="Seç: <?= e($s) ?>"></td>
        <td><a href="<?= e($ara($s)) ?>" target="_blank" rel="noopener noreferrer"><?= L::vurgu($s, $f['q']) ?></a></td>
        <td class="num"><?= (int) $r['adet'] ?></td><td class="num"><?= (int) $r['gun_sayisi'] ?></td>
        <td class="num"><?= (int) $r['en_az'] === (int) $r['en_cok'] ? (int) $r['en_cok'] : (int) $r['en_az'] . '–' . (int) $r['en_cok'] ?></td>
        <td class="nowrap"><?= e($tr((string) $r['son_gun'])) ?></td>
        <td class="actions"><button class="btn btn-ghost btn-sm" type="submit" name="tek" value="<?= e($s) ?>" aria-label="Sil: <?= e($s) ?>"><?= icon('trash') ?> Sil</button></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><?= L::bos('arama-kayitlari', $bosSuzgec, 7) ?><?php endif; ?>
    </tbody>
  </table></div>
  <?php if ($rows): ?><p class="row-gap"><button class="btn btn-danger btn-sm" type="submit">Seçili sorguları sil</button>
    <small class="muted">Seçili sorguların bu süzgeçteki (aralık, yüzey<?= $f['sonucsuz'] === '1' ? ', yalnız sonuçsuz' : '' ?>) tüm kayıtları silinir; önce onay istenir.</small></p><?php endif; ?>
</form>
<?= L::sayfaNav('arama-kayitlari', array_merge($p, ['sayfa' => '']), $sayfa, $sayfaSayisi, 'Sorgu sayfaları') ?>

<?php if ($tamYonetici): ?>
<section class="card ak-sifirla" aria-labelledby="ak-sifirla-b">
  <h2 id="ak-sifirla-b" class="h3">Kayıtları sıfırla</h2>
  <p class="muted">Geri alınamaz; önce silinecek kayıt sayısı gösterilip onay istenir. İşlem kaydına yazılır. Şişirme koruma sayaçları silinmez.</p>
  <div class="row-gap">
    <form method="post" action="<?= e(admin_path('arama-kayitlari/sil')) ?>"><?= csrf_field() ?><?= $kapsam() ?>
      <button class="btn btn-danger" type="submit" name="tur" value="aralik">Seçili aralığı sil</button></form>
    <form method="post" action="<?= e(admin_path('arama-kayitlari/sil')) ?>"><?= csrf_field() ?><?= $kapsam() ?>
      <button class="btn btn-danger" type="submit" name="tur" value="tumu">Tümünü sil</button></form>
  </div>
</section>
<?php endif; ?>
</div>
<?php /* PDF rapor formu [data-liste-sonuc] DIŞINDA: süzgeç değişince yalnız o bölüm fetch ile yenilenir, form ve betiği yerinde kalır */ ?>
<?= $this->insert('admin/ziyaretciler/_rapor_pdf', ['tur' => 'arama']) ?>
<?= L::betikler() ?>
