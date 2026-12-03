<?php
/**
 * Proforma Fatura görünümü. Firma/kişi bilgileri, belge no, tarih, kalem adları ve notlar name niteliği olmayan alanlardır (sunucuya
 * gönderilmez; data-no-share ile paylaşım bağlantısı ve yazdırma girdi özeti de oluşmaz). Belge önizlemesi assets/js/tools/proforma.js
 * ile tarayıcıda çizilir; "Yazdır / PDF" yalnız bu belgeyi basar (aşağıdaki .pf- önekli küçük print kuralları — gerekçe: ortak yazdırma
 * düzeni hesap sonucu + girdi özeti basar, proforma ise başlı başına bir belge olarak basılmalıdır).
 * @var App\Core\View $this
 */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
use App\Tools\Proforma\Calculator as Pf;

$t = $sonuc['toplam'] ?? null;
$pbKisa = Pf::PARA_BIRIMLERI[$pb][0];
$para = static fn (float $n): string => tl($n) . ' ' . $pbKisa;
$inv = static fn (int $satir): string => $hataSatir === $satir ? ' aria-invalid="true" aria-describedby="proforma-hata"' : '';
?>
<div class="tool-layout pf-tool" data-proforma data-no-share data-bugun="<?= e($bugun) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && $hataSatir === null ? ' aria-describedby="proforma-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="proforma-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="proforma-hata-js" data-err hidden role="alert"></div>
    <noscript><div class="alert alert-info">Belge önizlemesi ve yazdırma için JavaScript gerekir. JavaScript kapalıyken yalnız kalem tutarları, KDV dökümü ve genel toplam sunucuda hesaplanır; firma, kişi ve kalem adı alanları bu durumda da gönderilmez.</div></noscript>
    <p class="muted small mt-0">Firma ve kişi bilgileri yalnız tarayıcınızda kullanılır; sunucuya gönderilmez ve kaydedilmez.</p>

    <fieldset>
      <legend>Satıcı (belgeyi düzenleyen)</legend>
      <label class="fld"><span>Unvan veya ad soyad</span><input type="text" data-p="satUnvan" autocomplete="organization" maxlength="200"></label>
      <label class="fld"><span>Adres</span><textarea data-p="satAdres" rows="2" maxlength="400"></textarea></label>
      <div class="fld-row">
        <label class="fld"><span>Vergi dairesi</span><input type="text" data-p="satVd" maxlength="100"></label>
        <label class="fld"><span>VKN / TCKN</span><input type="text" data-p="satVkn" inputmode="numeric" maxlength="11" autocomplete="off"></label>
      </div>
      <div class="fld-row">
        <label class="fld"><span>Telefon</span><input type="tel" data-p="satTel" maxlength="40"></label>
        <label class="fld"><span>E-posta</span><input type="email" data-p="satEposta" maxlength="120"></label>
      </div>
    </fieldset>

    <fieldset>
      <legend>Alıcı</legend>
      <label class="fld"><span>Unvan veya ad soyad</span><input type="text" data-p="aliUnvan" maxlength="200" autocomplete="off"></label>
      <label class="fld"><span>Adres</span><textarea data-p="aliAdres" rows="2" maxlength="400"></textarea></label>
      <div class="fld-row">
        <label class="fld"><span>Vergi dairesi</span><input type="text" data-p="aliVd" maxlength="100" autocomplete="off"></label>
        <label class="fld"><span>VKN / TCKN</span><input type="text" data-p="aliVkn" inputmode="numeric" maxlength="11" autocomplete="off"></label>
      </div>
    </fieldset>

    <fieldset>
      <legend>Belge</legend>
      <div class="fld-row">
        <label class="fld"><span>Belge numarası</span><input type="text" data-p="no" maxlength="40" placeholder="Örn. PRF-2026-001" autocomplete="off"></label>
        <label class="fld"><span>Düzenleme tarihi</span><input type="date" data-p="tarih" value="<?= e($bugun) ?>"></label>
      </div>
      <div class="fld-row">
        <label class="fld"><span>Geçerlilik süresi (gün)</span><input type="text" data-p="gecerlilik" inputmode="numeric" value="15" maxlength="3"><small>Teklifin geçerli olduğu son gün belgeye yazılır.</small></label>
        <label class="fld"><span>Para birimi</span>
          <select name="pb">
            <?php foreach (Pf::PARA_BIRIMLERI as $kod => [$kisa, $ad]): ?><option value="<?= e($kod) ?>" <?= $pb === $kod ? 'selected' : '' ?>><?= e($kisa . ' — ' . $ad) ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
    </fieldset>

    <fieldset>
      <legend>Kalemler</legend>
      <div data-rows>
        <?php foreach ($ham as $x => $r): $no = $x + 1; ?>
          <div class="pf-row" data-row role="group" aria-label="<?= $no ?>. kalem">
            <div class="pf-row-head"><span data-row-no><?= $no ?>. kalem</span><button class="btn btn-ghost btn-sm" type="button" data-sil hidden aria-label="<?= $no ?>. kalemi sil"><?= icon('trash') ?> Sil</button></div>
            <label class="fld"><span>Mal veya hizmet</span><input type="text" data-k="ad" maxlength="200" autocomplete="off"></label>
            <div class="pf-grid">
              <label class="fld"><span>Miktar</span><input type="text" name="m[]" inputmode="decimal" autocomplete="off" value="<?= e($r['m']) ?>"<?= $inv($no) ?>></label>
              <label class="fld"><span>Birim</span><select data-k="birim"><?php foreach (Pf::BIRIMLER as $b): ?><option><?= e($b) ?></option><?php endforeach; ?></select></label>
              <label class="fld"><span>Birim fiyat (KDV hariç)</span><input type="text" name="f[]" inputmode="decimal" autocomplete="off" value="<?= e($r['f']) ?>"<?= $inv($no) ?>></label>
              <label class="fld"><span>İskonto %</span><input type="text" name="i[]" inputmode="decimal" autocomplete="off" value="<?= e($r['i']) ?>" placeholder="0"<?= $inv($no) ?>></label>
              <label class="fld"><span>KDV oranı</span><select name="k[]"><?php foreach ($oranlar as $o): ?><option value="<?= (int) $o ?>" <?= (string) $o === $r['k'] ? 'selected' : '' ?>>%<?= (int) $o ?></option><?php endforeach; ?></select></label>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" data-ekle hidden><?= icon('plus') ?> Kalem ekle</button>
      <small class="muted ipucu">En fazla <?= Pf::AZAMI_SATIR ?> kalem. Boş bırakılan satırlar belgeye alınmaz.</small>
    </fieldset>

    <label class="fld"><span>Ödeme ve teslim koşulları</span><textarea data-p="kosul" rows="2" maxlength="600" placeholder="Örn. %50 peşin, kalanı teslimde; teslim 10 iş günü"></textarea></label>
    <label class="fld"><span>Notlar</span><textarea data-p="not" rows="2" maxlength="600"></textarea></label>
    <button class="btn btn-primary btn-block" type="submit">Toplamları hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Genel toplam (KDV dahil)</span><b data-o="genel"><?= $t ? e($para($t['genelToplam'])) : '—' ?></b></div>
    <table class="tbl" id="pf-ozet">
      <caption class="sr-only">Proforma toplamları</caption>
      <tbody data-o-ozet>
        <tr><td>Ara toplam</td><td class="r" data-o="ara"><?= $t ? e($para($t['araToplam'])) : '—' ?></td></tr>
        <tr><td>İskonto</td><td class="r" data-o="iskonto"><?= $t ? e($para($t['iskonto'])) : '—' ?></td></tr>
        <tr><td>KDV matrahı</td><td class="r" data-o="matrah"><?= $t ? e($para($t['matrah'])) : '—' ?></td></tr>
        <?php foreach ($t['kdvDokum'] ?? [] as $o => $dk): ?>
          <tr data-dokum><td>KDV %<?= (int) $o ?> (matrah <?= e($para($dk['matrah'])) ?>)</td><td class="r"><?= e($para($dk['kdv'])) ?></td></tr>
        <?php endforeach; ?>
        <tr class="total"><td>Genel toplam</td><td class="r" data-o="genel2"><?= $t ? e($para($t['genelToplam'])) : '—' ?></td></tr>
      </tbody>
    </table>
    <p class="pf-yazi" data-o="yazi"><?= $sonuc ? e($sonuc['yazi']) : '' ?></p>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print hidden><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Proforma fatura bir teklif belgesidir; Vergi Usul Kanunu'na göre fatura yerine geçmez, KDV indirimi ve gider kaydı için kullanılamaz. Satış gerçekleşince fatura veya e-Arşiv/e-Fatura düzenlenir.</p>
  </section>
</div>

<section class="pf-doc-wrap" data-pf-wrap hidden>
  <h2>Belge önizlemesi</h2>
  <article class="pf-doc" data-pf-doc aria-label="Proforma fatura önizlemesi"></article>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="proforma-js"><?= json_encode(['PB' => Pf::PARA_BIRIMLERI, 'AZAMI' => Pf::AZAMI_SATIR, 'AZAMI_TUTAR' => Pf::AZAMI_TUTAR, 'ORANLAR' => $oranlar, 'KDV' => (int) $varsayilanKdv], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('proforma') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/proforma.js')) ?>" defer></script>
<?php $this->end(); ?>
