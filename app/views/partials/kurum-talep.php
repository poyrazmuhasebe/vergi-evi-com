<?php
/**
 * Kurum numaraları sayfasının altındaki "Numara ekleme talebi" bölümü (#numara-talebi). KurumController::talepDurumu verisi.
 * Form yalnız ?talep=… ile (ya da POST hatasında) basılır: CSRF belirteci oturum açar, düz rehber sayfası çerezsiz kalır.
 * JS kapalıyken tüm alanlar görünür ve form çalışır; assets/js/kurum-talep.js türe göre alanları gizler, hedef numara listesini doldurur
 * ve istemci doğrulaması yapar (sunucu kuralları App\Core\KurumTalep::dogrula).
 * @var App\Core\View $this
 * @var array $talep
 */
use App\Core\KurumRehberi as KR;
use App\Core\KurumTalep as KT;

$talep = $talep ?? ['acik' => false, 'tamam' => null];
$link = static fn (string $tur, string $ek = ''): string => path('/kurum-numaralari') . '?talep=' . rawurlencode($tur) . $ek . '#numara-talebi';
?>
<section class="kurum-talep" id="numara-talebi" aria-labelledby="kt-baslik">
  <h2 id="kt-baslik">Numara ekleme talebi</h2>
<?php if (($talep['tamam'] ?? null) !== null): ?>
  <div class="alert alert-text alert-success" role="status" tabindex="-1" data-kt-tamam><?= e($talep['tamam']) ?></div>
  <p class="kt-eylem"><a rel="nofollow" href="<?= e($link('yeni_numara')) ?>">Yeni bir talep gönder</a></p>
<?php elseif (empty($talep['acik'])): ?>
  <p class="kt-giris">Listede olmayan bir numara, eksik bir dahili ya da hatalı bir kayıt mı gördünüz? Bildirin; talepler doğrudan yayımlanmaz, yönetici incelemesinden sonra
    <span class="badge badge-info"><?= e(KT::KAYNAK_ETIKET) ?></span> etiketiyle eklenir.</p>
  <nav class="kt-secim" aria-label="Talep türü">
    <?php foreach (KT::TURLER as $k => $l): ?><a class="btn btn-ghost" rel="nofollow" href="<?= e($link($k)) ?>"><?= e($l) ?></a><?php endforeach; ?>
  </nav>
<?php else:
    $o = $talep['old'];
    $h = $talep['hata'];
    $inv = static function (string $n, string $ipucu = '') use ($h): string {
        $ids = trim((isset($h[$n]) ? 'kt-e-' . $n : '') . ' ' . $ipucu);
        return (isset($h[$n]) ? ' aria-invalid="true"' : '') . ($ids !== '' ? ' aria-describedby="' . e($ids) . '"' : '');
    };
    $hataYaz = static fn (string $n): string => isset($h[$n]) ? '<small class="fld-err" id="kt-e-' . e($n) . '">' . e($h[$n]) . '</small>' : '';
    $hedef = $talep['hedef'];
?>
  <p class="kt-giris">Talepler doğrudan yayımlanmaz; yönetici incelemesinden sonra rehbere <span class="badge badge-info"><?= e(KT::KAYNAK_ETIKET) ?></span> etiketiyle eklenir.
    Ad-soyad istenmez. Lütfen kişisel cep telefonu numarası paylaşmayın.</p>
  <form class="card kt-form" method="post" action="<?= e(path('/kurum-numaralari/talep')) ?>#numara-talebi" novalidate data-kurum-talep
    data-numara-url="<?= e(path('/kurum-numaralari/numaralar')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="_t" value="<?= e($talep['token']) ?>">
    <div class="alert alert-error" id="kt-hata" role="alert" tabindex="-1" data-kt-hata<?= $talep['genel'] === null ? ' hidden' : '' ?>><?= e((string) $talep['genel']) ?></div>

    <fieldset>
      <legend id="kt-tur-lbl">Talep türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kt-tur-lbl">
        <?php foreach (KT::TURLER as $k => $l): ?>
          <label><input type="radio" name="tur" value="<?= e($k) ?>"<?= $o['tur'] === $k ? ' checked' : '' ?>><span><?= e($l) ?></span></label>
        <?php endforeach; ?>
      </div>
      <small class="kt-ipucu" data-kt-ipucu>Yeni numara: rehberde olmayan bir numara. Dahili ekle: var olan numaraya dahili. Düzeltme öner: yanlış ya da eskimiş bir kayıt.
        Kurum, birim ya da numara listede yoksa listelerdeki "listede yok" seçeneğini seçin.</small>
    </fieldset>
    <div class="kt-bilgi<?= ($talep['bilgi'] ?? '') !== '' ? ' alert alert-info' : '' ?>" data-kt-bilgi-kutu>
      <p role="status" data-kt-bilgi><?= e($talep['bilgi'] ?? '') ?></p>
      <button type="button" class="btn btn-primary btn-sm" data-kt-devam hidden>Yeni numara olarak devam et</button>
    </div>

    <label class="fld"><span>Kurum</span>
      <select name="kurum_id" id="kt-kurum"<?= $inv('kurum_id', 'kt-kurum-ipucu') ?> data-kt-kurum>
        <option value="">Kurum seçin…</option>
        <option value="0" data-kt-yeni<?= $o['kurum_id'] === '0' ? ' selected' : '' ?>>Kurum listede yok — yeni kurum bildir</option>
        <?php foreach (KR::TURLER as $tk => $tl): if (empty($talep['kurumlar'][$tk])) { continue; } ?>
          <optgroup label="<?= e($tl) ?>">
            <?php foreach ($talep['kurumlar'][$tk] as $k): ?><option value="<?= (int) $k['id'] ?>"<?= $o['kurum_id'] === (string) $k['id'] ? ' selected' : '' ?>><?= e($k['ad']) ?></option><?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
        <optgroup label="Aradığınız kurum yukarıda yoksa">
          <option value="0" data-kt-yeni-son>Kurum listede yok — yeni kurum bildir</option>
        </optgroup>
      </select>
      <small id="kt-kurum-ipucu">Kurum listede yoksa listenin başındaki ya da sonundaki "Kurum listede yok" seçeneğini seçip kurumun adını yazın.</small>
      <?= $hataYaz('kurum_id') ?>
    </label>
    <p class="kt-yok" data-kt-yok="kurum" hidden><button type="button" class="btn btn-ghost btn-sm" data-kt-yok-sec="kurum">Kurum listede yok</button></p>

    <div class="kt-yeni-kurum" data-kt-alan="yeni-kurum">
      <p class="muted kt-nojs" data-kt-nojs>Yalnız kurum listede yoksa doldurun:</p>
      <div class="fld-row">
        <label class="fld"><span>Kurum adı</span><input type="text" name="kurum_adi" maxlength="200" autocomplete="off" value="<?= e($o['kurum_adi']) ?>"<?= $inv('kurum_adi') ?>><?= $hataYaz('kurum_adi') ?></label>
        <label class="fld"><span>İl</span><input type="text" name="il" maxlength="60" autocomplete="off" value="<?= e($o['il'] !== '' ? $o['il'] : 'İstanbul') ?>"<?= $inv('il') ?>><?= $hataYaz('il') ?></label>
        <label class="fld"><span>İlçe <span class="muted">(isteğe bağlı)</span></span><input type="text" name="ilce" maxlength="60" autocomplete="off" value="<?= e($o['ilce']) ?>"<?= $inv('ilce') ?>><?= $hataYaz('ilce') ?></label>
      </div>
    </div>

    <div class="kt-hedef" data-kt-alan="hedef">
      <label class="fld"><span>Hangi numara? <span class="muted">(dahili ekle / düzeltme)</span></span>
        <select name="numara_id" id="kt-numara"<?= $inv('numara_id', 'kt-numara-ipucu') ?> data-kt-numara>
          <option value=""><?= $talep['secenek'] ? 'Numara seçin…' : 'Önce kurumu seçin' ?></option>
          <option value="0" data-kt-numara-yok<?= $o['numara_id'] === '0' ? ' selected' : '' ?>><?= e(KT::NUMARA_YOK_ETIKET) ?></option>
          <?php foreach ($talep['secenek'] as $n): ?><option value="<?= (int) $n['id'] ?>"<?= $o['numara_id'] === (string) $n['id'] ? ' selected' : '' ?>><?= e($n['ad']) ?></option><?php endforeach; ?>
          <?php if ($talep['secenek']): ?><option value="0" data-kt-numara-yok-son><?= e(KT::NUMARA_YOK_ETIKET) ?></option><?php endif; ?>
        </select>
        <small id="kt-numara-ipucu"><?= $hedef ? 'Seçili: ' . e($hedef['kurum_ad']) . ' — ' . e(App\Controllers\KurumController::numaraEtiketi($hedef)) : 'Birim ya da numara listede yoksa "' . e(KT::NUMARA_YOK_ETIKET) . '" seçeneğini seçin; talep yeni numara olarak gönderilir.' ?></small>
        <?= $hataYaz('numara_id') ?>
      </label>
      <p class="kt-yok" data-kt-yok="numara" hidden><button type="button" class="btn btn-ghost btn-sm" data-kt-yok-sec="numara">Birim / numara listede yok</button></p>
    </div>

    <label class="fld"><span>Birim / bölüm <span class="muted" data-kt-zorunlu="birim">(yeni numarada zorunlu)</span></span>
      <input type="text" name="birim" maxlength="160" autocomplete="off" placeholder="ör. Santral, Sicil servisi, İcra takip" value="<?= e($o['birim']) ?>"<?= $inv('birim') ?>>
      <?= $hataYaz('birim') ?>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Telefon</span>
        <input type="text" name="telefon" maxlength="40" inputmode="tel" autocomplete="off" placeholder="0212 453 82 00 · 444 0 189 · ALO 170" value="<?= e($o['telefon']) ?>"<?= $inv('telefon') ?>>
        <?= $hataYaz('telefon') ?>
      </label>
      <label class="fld"><span>Dahili</span>
        <input type="text" name="dahili" maxlength="80" inputmode="numeric" autocomplete="off" placeholder="ör. 8539 ya da 8539, 8540" value="<?= e($o['dahili']) ?>"<?= $inv('dahili') ?>>
        <?= $hataYaz('dahili') ?>
      </label>
    </div>
    <label class="fld"><span>Açıklama <span class="muted">(zorunlu)</span></span>
      <textarea name="aciklama" rows="3" maxlength="<?= KT::ACIKLAMA_MAX ?>" aria-describedby="kt-aciklama-ipucu<?= isset($h['aciklama']) ? ' kt-e-aciklama' : '' ?>"<?= isset($h['aciklama']) ? ' aria-invalid="true"' : '' ?>><?= e($o['aciklama']) ?></textarea>
      <small id="kt-aciklama-ipucu">Nerenin numarası ve ne için aranır? (<?= KT::ACIKLAMA_MIN ?>–<?= KT::ACIKLAMA_MAX ?> karakter) Düzeltmede neyin yanlış olduğunu yazın. <span data-kt-sayac></span></small>
      <?= $hataYaz('aciklama') ?>
    </label>
    <label class="fld"><span>Kaynak <span class="muted">(isteğe bağlı)</span></span>
      <input type="text" name="kaynak" maxlength="300" autocomplete="off" placeholder="ör. kurumun internet sitesi, resmî yazı, aradığımda öğrendim" value="<?= e($o['kaynak']) ?>"<?= $inv('kaynak') ?>>
      <?= $hataYaz('kaynak') ?>
    </label>
    <label class="fld"><span>E-posta <span class="muted">(isteğe bağlı)</span></span>
      <input type="email" name="eposta" maxlength="190" autocomplete="email" value="<?= e($o['eposta']) ?>"<?= $inv('eposta', 'kt-eposta-ipucu') ?>>
      <small id="kt-eposta-ipucu">Yalnız talebiniz hakkında size dönüş yapmak için kullanılır, yayımlanmaz ve en geç 1 yıl sonra silinir (<a href="<?= e(path('/kvkk-aydinlatma-metni')) ?>">KVKK Aydınlatma Metni</a>).</small>
      <?= $hataYaz('eposta') ?>
    </label>
    <div class="hb-tuzak" aria-hidden="true"><label for="kt-web">Web adresi</label><input type="text" id="kt-web" name="web_adresi" tabindex="-1" autocomplete="off"></div>
    <div class="kt-gonder">
      <button class="btn btn-primary" type="submit">Talebi gönder</button>
      <a class="btn btn-ghost" href="<?= e(path('/kurum-numaralari')) ?>#numara-talebi">Vazgeç</a>
    </div>
  </form>
<?php endif; ?>
</section>
