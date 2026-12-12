<?php
/**
 * Brütten nete ve netten brüte araçlarının birbirine yönlendiren bilgi kutusu (formun altında).
 * Kullanıcı çoğu zaman elindeki tutarın türünü (brüt mü net mi) araca girdikten sonra fark eder; ters yöndeki araç
 * ilk bakışta görünür. Gömmede basılmaz: gömülü araç yalnız hesap ve sonuçtan oluşur.
 * @var string $yon 'nete' (brütten nete aracında, netten brüteye yönlendirir) | 'brute' (netten brüte aracında)
 */
if (App\Core\Embed::active()) {
    return;
}
$kutu = $yon === 'brute'
    ? ['soru' => 'Bildiğiniz tutar brüt mü?', 'metin' => 'Brüt ücretin ay ay net karşılığını ve kesintilerini', 'slug' => 'maas-hesaplama', 'ad' => 'Brütten Nete Maaş Hesaplama']
    : ['soru' => 'Bildiğiniz tutar net mi?', 'metin' => 'Net ücretin brüt karşılığını ve işveren maliyetini', 'slug' => 'netten-brute-maas-hesaplama', 'ad' => 'Netten Brüte Maaş Hesaplama'];
?>
<p class="alert alert-info ters-yon no-print mt-4 mb-0"><strong><?= e($kutu['soru']) ?></strong> <?= e($kutu['metin']) ?> <a href="<?= e(path('/araclar/' . $kutu['slug'])) ?>"><?= e($kutu['ad']) ?></a> aracı gösterir.</p>
