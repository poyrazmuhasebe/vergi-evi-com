<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$kurallar = [
    'uzunluk' => '11 haneden oluşuyor',
    'ilkHane' => 'İlk hane 0 değil',
    'hane10' => '10. hane kuralı',
    'hane11' => '11. hane kuralı',
];
?>
<div class="tool-layout tckn-tool" data-tckn data-no-share>
  <form class="tool-form" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" method="post" autocomplete="off" novalidate>
    <noscript><div class="alert alert-info" role="note">Bu araç kişisel veri koruması nedeniyle yalnızca tarayıcınızda çalışır ve numaranızı sunucuya göndermez. Sonucu görmek için JavaScript'i açın. Kuralları aşağıdaki açıklamayla elle de uygulayabilirsiniz.</div></noscript>
    <label class="fld"><span>TC kimlik numarası</span>
      <?php /* Bilerek name niteliği yok: form gönderilse bile numara sunucuya ve adres satırına gitmez. */ ?>
      <input type="text" id="tckn-girdi" class="tckn-mono" inputmode="numeric" autocomplete="off" maxlength="15" spellcheck="false" placeholder="11 hane" aria-describedby="tckn-help">
      <small id="tckn-help">Numara yalnızca bu tarayıcıda kontrol edilir; sunucuya gönderilmez, kaydedilmez.</small>
    </label>
    <div class="fld-row">
      <button class="btn btn-primary" type="submit">Kontrol et</button>
      <button class="btn btn-ghost" type="button" data-clear>Temizle</button>
    </div>
    <p class="result-note mt-3">Bu kontrol numaranın algoritmaya uygun olup olmadığını gösterir; numaranın gerçek bir kişiye ait olduğunu veya kimin olduğunu göstermez.</p>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Sonuç</span><b class="tckn-durum" data-out="durum">—</b></div>
    <p data-out="mesaj">Numarayı yazdığınızda sonuç burada görünür.</p>
    <div class="table-wrap">
      <table class="tbl tckn-kural" id="tckn-kural">
        <caption class="sr-only">TCKN kural kontrolü</caption>
        <thead><tr><th scope="col">Kural</th><th scope="col">Hesap</th><th scope="col" class="r">Durum</th></tr></thead>
        <tbody>
          <?php foreach ($kurallar as $k => $ad): ?>
            <tr data-kural="<?= e($k) ?>"><td><?= e($ad) ?></td><td data-hesap>—</td><td class="r" data-durum>—</td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="result-note">10. hane = ((1, 3, 5, 7, 9. haneler toplamı × 7) − (2, 4, 6, 8. haneler toplamı)) mod 10 · 11. hane = (ilk 10 hane toplamı) mod 10.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/tools/tckn.js')) ?>" defer></script>
<?php $this->end(); ?>
