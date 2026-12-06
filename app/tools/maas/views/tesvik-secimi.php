<?php
/**
 * Hazine teşviki seçimi — açık üç seçenek (İmalat / İmalat dışı / Teşviksiz), bordro araçlarının ortak parçası
 * (asgariucret, maas, nettenbrute, isverenmaliyeti). Seçim kuralı ve metinler: App\Tools\Maas\Tesvik; JS: window.Bordro.tesvik*.
 * Kullanım: <?= $this->insert('tool:maas/tesvik-secimi', ['p' => $p, 'secili' => $in['isyeri'], 'onek' => 'maas', 'inv' => $inv('isyeri')]) ?>
 * @var array $p Bordro::params() (puanImalat, puanDiger, sgkIsveren)
 * @var string $secili imalat | diger | yok
 * @var string $onek id öneki (legend id'si: {onek}-isyeri-lbl; araç betiği hata işaretini bu gruba koyar)
 * @var string $inv hatalı alan nitelikleri (aria-invalid …) ya da ''
 */
use App\Tools\Maas\Tesvik;

$inv = $inv ?? '';
?>
<fieldset class="tesvik-secimi">
  <legend id="<?= e($onek) ?>-isyeri-lbl">İşyeri türü (Hazine teşviki, 5510 md. 81/1-ı)</legend>
  <div class="seg" role="radiogroup" aria-labelledby="<?= e($onek) ?>-isyeri-lbl"<?= $inv ?>>
    <?php foreach (Tesvik::SECENEKLER as $k): ?>
      <label><input type="radio" name="isyeri" value="<?= e($k) ?>" <?= $secili === $k ? 'checked' : '' ?>><span><?= e(Tesvik::etiket($k, $p)) ?></span></label>
    <?php endforeach; ?>
  </div>
  <small class="muted">Teşvik işveren SGK payından (%<?= e(Tesvik::puanMetni((float) $p['sgkIsveren'])) ?>) düşülür; net ücreti değiştirmez. İmalattaki yüksek puan 5510 geçici md. 108'e dayanır. Şartları (borçsuzluk, süresinde bildirim) sağlamayan ya da kamu işyerleri için "Teşviksiz"i seçin.</small>
</fieldset>
