<?php
/** @var App\Core\View $this */
use App\Core\Asistan\Panel;

$this->layout('layouts/admin', ['title' => 'Yardım penceresi', 'active' => 'asistan']);
$sayi = static fn (int $n): string => number_format($n, 0, ',', '.');
$t = $ozet['toplam'];
?>
<div class="page-head"><h1>Yardım penceresi</h1></div>
<?= $this->insert('admin/asistan/_sekmeler', ['sekme' => '']) ?>
<p class="muted">Sitenin sağ altındaki "<?= e(setting('asistan_baslik', 'Site Adı Yardım')) ?>" penceresi hazır yanıtlarla çalışır: ziyaretçi seçeneklere
tıklar (düğümler) ya da sorusunu yazar (niyetler eşleştirilir, bulunamazsa site araması önerilir). Sayaçlar anonimdir: IP, çerez ya da metin saklanmaz;
anlaşılamayan sorular rakamları silinmiş biçimde tutulur.</p>
<?php if (!$aktif): ?><div class="alert alert-warning" role="status">Pencere kapalı (Site Ayarları → İletişim → "Site Adı Yardım" sohbet penceresi). Sitede yerine WhatsApp düğmesi görünür.</div><?php endif; ?>

<h2>Son 30 gün</h2>
<div class="stats">
  <?php foreach (Panel::OLAY_ADLARI as $k => $l): ?>
    <div class="stat"><b><?= e($sayi((int) ($t[$k] ?? 0))) ?></b><span><?= e($l) ?></span></div>
  <?php endforeach; ?>
  <a class="stat" href="<?= e(admin_path('asistan/dugumler')) ?>"><b><?= e($sayi($sayilar['dugum'])) ?></b><span>Düğüm</span></a>
  <a class="stat" href="<?= e(admin_path('asistan/niyetler')) ?>"><b><?= e($sayi($sayilar['niyet'])) ?></b><span>Niyet</span></a>
  <a class="stat<?= $sayilar['bulunamayan'] > 0 ? ' stat-warn' : '' ?>" href="<?= e(admin_path('asistan/bulunamayan')) ?>"><b><?= e($sayi($sayilar['bulunamayan'])) ?></b><span>Bekleyen anlaşılamayan soru</span></a>
</div>
<p class="muted">"Açıldı" bir düğüme seçenekle gidilmesidir (pencerenin açılışı "baslangic" düğümüne sayılır). "Anlaşılamadı": ne niyet ne de site araması sonuç verdi.</p>
<div class="fld-row">
  <?php foreach (['whatsapp' => 'En çok WhatsApp’a geçilen düğümler', 'cozuldu' => 'En çok "Sorunum çözüldü" denen düğümler'] as $k => $baslik): ?>
  <div>
    <h3><?= e($baslik) ?></h3>
    <?php if (!$ozet[$k]): ?><p class="muted">Kayıt yok.</p><?php else: ?>
    <div class="table-wrap"><table class="tbl"><thead><tr><th>Düğüm</th><th class="num">Sayı</th></tr></thead><tbody>
      <?php foreach ($ozet[$k] as $r): ?><tr><td><?= $r['dugum'] !== '' ? e($r['dugum']) : '<span class="muted">(arama ya da anlaşılamadı yanıtı)</span>' ?></td><td class="num"><?= e($sayi($r['sayi'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<h2 id="dene">Bu soruyu dene</h2>
<p class="muted">Ziyaretçinin yazacağı soruyu deneyin: hangi düğüme gittiği, eşleşen niyet ve ifade, puan görünür. Deneme sayaçlara yazılmaz.</p>
<form method="get" action="<?= e(admin_path('asistan')) ?>#dene" class="card">
  <div class="fld-row">
    <label class="fld"><span>Soru</span><input type="text" name="q" maxlength="120" required value="<?= e($dene['q'] ?? '') ?>" placeholder="Ör. kıdem tazminatı tavanı ne kadar"></label>
    <label class="fld"><span>Bağlam düğümü (isteğe bağlı: ziyaretçinin o an bulunduğu düğüm)</span><select name="d"><option value="">—</option>
      <?php foreach ($dugumAnahtarlari as $a): ?><option value="<?= e($a) ?>"<?= ($dene['d'] ?? '') === $a ? ' selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?>
    </select></label>
  </div>
  <button class="btn btn-primary" type="submit">Dene</button>
</form>
<?php if ($dene): $y = $dene['yanit']; $n = $dene['niyet']; ?>
<div class="card" data-dene-sonuc>
  <dl>
    <dt>Kaynak</dt><dd><?= e(['niyet' => 'Niyet eşleşti', 'arama' => 'Site araması', 'yok' => 'Anlaşılamadı'][$y['kaynak']] ?? $y['kaynak']) ?></dd>
    <?php if ($y['dugum'] !== ''): ?><dt>Düğüm</dt><dd><?= e($y['dugum']) ?></dd><?php endif; ?>
    <?php if ($n): ?><dt>Niyet</dt><dd><?= e($n['niyet']) ?> — ifade "<?= e($n['ifade']) ?>", kalite <?= e(number_format($n['kalite'], 2, ',', '')) ?>, puan <?= e(number_format($n['puan'], 3, ',', '')) ?></dd><?php endif; ?>
    <?php if (isset($y['sayi'])): ?><dt>Yakalanan tutar</dt><dd><?= e(number_format((float) $y['sayi'], 2, ',', '.')) ?></dd><?php endif; ?>
    <dt>Yanıt</dt><dd><?= e($y['mesaj']) ?></dd>
    <dt>Seçenekler</dt><dd><?php if (!$y['secenekler']): ?>—<?php else: ?><ul><?php foreach ($y['secenekler'] as $s): ?><li><?= e($s['etiket']) ?> <span class="muted">(<?= e(Panel::TUR_ADLARI[$s['tur']] ?? $s['tur']) ?><?= $s['hedef'] !== '' ? ': ' . e($s['hedef']) : '' ?>)</span></li><?php endforeach; ?></ul><?php endif; ?></dd>
  </dl>
</div>
<?php endif; ?>
