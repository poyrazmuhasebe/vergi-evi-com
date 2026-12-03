# Araç geliştirme rehberi (hesaplama araçları ve formül sistemi)

Yeni bir hesaplama aracını sitenin yapısını bozmadan eklemenin kuralları. Örnek araçlar: `app/tools/kdv/` (basit, formüllü),
`app/tools/sgktecil/` (tablo + parametre + test), `app/tools/maas/` (bordro motoru).

> Her oran, tutar ve kural **resmî kaynağa** dayanmalıdır — bkz. [CONTRIBUTING.md → Resmî kaynak zorunluluğu](../CONTRIBUTING.md#resmî-kaynak-zorunluluğu).

## 1. Dosya sınırları

Bir araç **yalnız kendi dosyalarına** yazar:

```
app/tools/<modul>/tool.php          manifest (render; gerekirse ek rotalar)
app/tools/<modul>/meta.php          kayıt bilgisi (slug, durum, ad, kategori, içerik, SSS, parametreler)
app/tools/<modul>/Calculator.php    hesap sınıfı (namespace App\Tools\<Modul>), saf fonksiyonlar
app/tools/<modul>/formul.json       formül tanımı + test vakaları (formül sistemindeki araçlar)
app/tools/<modul>/views/index.php   görünüm
assets/js/tools/<modul>.js          istemci betiği
dev/tests/<modul>.php               testler
```

Çekirdeğe (`app/core/`, `app/controllers/`, ortak görünümler, `main.css`, `site.js`, `calc-kit.js`, `dev/seed-data.php`, `database/`)
dokunmak gerekiyorsa bunu ayrı bir PR'da, gerekçesiyle önerin.

## 2. Modül adı ve URL

- Klasör adı küçük harf, yalnız a–z ve rakam: `kdvtevkifat`, `maas`, `kidem`. Namespace: `App\Tools\Kdvtevkifat`.
- Slug, URL'deki addır: `/araclar/{slug}` (ör. `kdv-tevkifat-hesaplama`).

## 3. meta.php

```php
<?php
declare(strict_types=1);
return [
    'slug' => 'ornek-hesaplama',
    'name' => 'Örnek Hesaplama',           // yeni araçta zorunlu (Kod ile eşitle pasif olarak ekler)
    'category' => 'vergi-hesaplamalari',   // kategori slug'ı (yeni araçta zorunlu)
    'status' => 'live',                    // emin olunmayan parametre varsa 'beta' (otomatik noindex + uyarı)
    'is_active' => 1,
    'intro' => 'Bir iki cümlelik giriş.',
    'content' => <<<'HTML'
<h2>… nasıl hesaplanır?</h2> … <h2>Formül</h2> … <h2>Örnek hesaplama</h2> … <h2>Dikkat edilmesi gerekenler</h2> … <h2>Yasal dayanak</h2> …
HTML,
    'faq' => [['q' => '…?', 'a' => '…']],  // 3–6 gerçek soru
    'settings' => [                         // yalnız BU araca özgü parametreler (Yıllık Parametreler grubuna eklenir)
        ['ornek_alt_sinir', '12000', 'Örnek alt sınır (TL)', 40],
    ],
    'keywords' => ['örnek', 'hesap'],       // site içi arama sözcükleri (isteğe bağlı)
];
```

- **İçerik:** 400–900 sözcük, sade Türkçe, mevzuat dayanağı (madde numarasıyla), **gerçek sayısal örnek**, son kontrol tarihi.
  İzinli etiketler: `<h2> <h3> <p> <ul> <ol> <li> <table> <code> <strong> <a>` (satır içi stil ve betik süzülür).
- Rakip sitelerin metni kopyalanmaz; "kapsamlı rehber", "hızlı ve kolay" gibi kalıplar, emoji, ünlem kullanılmaz.
- Parametre anahtarları araca özgü önekli olmalı (`ornek_…`); ortak parametreleri (`kdv_genel`, `asgari_ucret_brut`, GV tarifeleri …)
  yeniden tanımlamayın.
- Şema değişikliği gerekiyorsa `database/schema.sql` + yeni `database/migrations/NNNN_ad.php`
  (`['description' => …, 'up' => fn (Database $db) => …]`).

## 4. Ortak altyapı (kullanın, kopyalamayın)

- **`App\Core\Num`:** `parse()` ("1.250,50" → 1250.5; boş → null; geçersiz → NAN), `valid()`, `round2()`, `tl()`.
- **`App\Core\Tax`:** `get()`, `float()`, `getAt($k, $tarih)`, `tariff('ucret'|'diger')`, `incomeTax()`, `incomeTaxCumulative()`,
  `stampOnWage()`, `sgkCeiling()`, `severanceCeiling($tarih)`, `tariffBreakdown()`, `kreditVergileri()`, `kdvOranlari()`, `clientParams([…])`.
  **Tüm parametreler** (araca özgüler dahil) `Tax::get()` ile okunur — dönemli değerler ancak böyle çalışır.
- **`App\Core\Tcmb`** (reeskont/avans tarihçesi), **`App\Core\Yiufe`** (Yİ-ÜFE endeksleri).
- **`assets/js/calc-kit.js` → `window.Calc`:** `num`, `round2`, `tl`, `params`, `f(key)`, `incomeTax`, `tariffBreakdown`, `date`, `fd`,
  `days`, `fmt`, `pct`, `kredi`, `kdvOranlari`, `severanceCeiling`, `markErrors(form, alanlar, mesaj)`, `clearErrors(form)`.
- **Bordro motoru:** `window.Bordro` (PHP karşılığı `App\Tools\Maas\Bordro`).
- Görünümde `donem_field()` (birden fazla dönem varsa dönem seçimi), `icon('printer')` vb.

## 5. Görünüm kalıbı ve CSP

```php
<?php $this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related')); $this->start('tool'); ?>
<div class="tool-layout" data-ornek>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <label class="fld"><span>Tutar</span><span class="input-suffix"><input name="tutar" inputmode="decimal"><b>TL</b></span></label>
    <button class="btn btn-primary">Hesapla</button>
  </form>
  <section class="tool-result" aria-live="polite"> <div class="result-main"><span>Sonuç</span><b>…</b></div> </section>
</div>
<?php $this->end(); $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['ornek_alt_sinir']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('ornek') ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/ornek.js')) ?>" defer></script>
<?php $this->end(); ?>
```

- **Satır içi betik yasak.** Site `Content-Security-Policy: script-src 'self'` gönderir: `<script>…kod…</script>`, `onclick=`
  ve `javascript:` bağlantıları çalışmaz. PHP verisi `<script type="application/json">` bloğunda (`JSON_HEX_TAG | JSON_HEX_AMP`)
  ya da `data-*` niteliğinde taşınır; betik `JSON.parse(document.getElementById('…').textContent)` ile okur.
- **JS kapalıyken çalışmalı:** form **POST** ile gönderilir (girdiler adres satırına ve erişim günlüğüne düşmesin); `tool.php`
  girdileri `$req->query()` ile okur, sunucuda hesaplar ve sonucu basar. Girdi varsa `$data['seo']->robots = 'noindex,follow'`.
  JS açıkken aynı hesap anında yapılır. `history.replaceState` ile adrese girdi yazmayın.
- PHP ve JS hesabı **birebir aynı** olmalı; yuvarlama yalnız gösterimde ya da mevzuatın istediği adımda.
- Kişisel veri (TCKN, IBAN …) sunucuya gönderilmeyecekse alanlara `name` verilmez; hesap yalnız tarayıcıda yapılır.
- Form `action` değeri tam olarak `path('/araclar/' . $tool['slug'])` olmalı (gömme sayfası bunu `/gom/{slug}`'a çevirir).
- Hazır sınıflar: `tool-layout`, `tool-form`, `tool-result`, `result-main`, `result-actions`, `fld`, `fld-row`, `input-suffix`, `seg`,
  `check`, `btn btn-primary|btn-ghost|btn-sm`, `tbl`, `tbl-giris`, `table-wrap`, `alert alert-info|warning|error`.
  Sonuç kartındaki her tablo `.table-wrap` içinde olmalı. Radyo grupları `<fieldset><legend>`. Dokunma hedefi ≥ 44 px.
- Yazdır: `.result-actions` içine `<button class="btn btn-ghost btn-sm" type="button" data-print>` — ortak baskı düzeni gerisini yapar.

## 6. Formül sistemi

Formül sistemindeki bir araçta hesabın kendisi `formul.json`'daki tanımdır; `Calculator` ve araç betiği yalnız köprüdür.

### Tanımın yapısı

```json
{
  "bicim": 1,
  "aciklama": "KDV (3065 s. KDVK md. 20, 28) …",
  "girdiler": [
    {"ad": "tutar", "tur": "sayi", "etiket": "Tutar (TL)"},
    {"ad": "oran", "tur": "sayi", "etiket": "KDV oranı (%)"},
    {"ad": "tip", "tur": "secim", "etiket": "Tutar KDV", "secenekler": ["haric", "dahil"]}
  ],
  "adimlar": [
    {"ad": "matrah", "formul": "eğer(tip = \"dahil\"; tutar / (1 + oran / 100); tutar)", "aciklama": "KDV hariç tutar"},
    {"ad": "kdv", "formul": "matrah * oran / 100"}
  ],
  "ciktilar": [
    {"ad": "matrah", "etiket": "Matrah"},
    {"ad": "kdv", "etiket": "KDV"},
    {"ad": "toplam", "formul": "matrah + kdv", "etiket": "Genel toplam"}
  ],
  "testler": [
    {"ad": "KDV dahil 12.000, %20", "girdi": {"tutar": 12000, "oran": 20, "tip": "dahil"},
     "beklenen": {"matrah": 10000, "kdv": 2000, "toplam": 12000}}
  ]
}
```

Ayrıca: `dogrulamalar` (kullanıcı girdisi kuralları ve Türkçe hata mesajları), `tablolar` (tanım içi tablolar), `islevler`
(tanım içi yardımcı işlevler), girdilerde `kaynak` (`form` / `kod` / `parametre`).

### Dil özeti

| Konu | Kural |
|---|---|
| Sayılar | `1250`, `0,5` ya da `0.5`; binlik ayırıcı yok. Bağımsız değişkenler **noktalı virgülle** ayrılır: `min(a; b)` |
| İşleçler | `^` (tam sayı üs), tekli `-`, `* /`, `+ -`, karşılaştırma (`= <> < > <= >=`, zincirlenemez), `değil`, `ve`, `veya` (kısa devre) |
| Mantıksal | `doğru` / `yanlış`; koşullar mantıksal olmalı (sayı otomatik dönüşmez) |
| Koşul | `eğer(koşul; a; b)` — seçilmeyen dal değerlendirilmez |
| Yuvarlama | Para için `kuruş(x)` (koddaki `Num::round2` ile birebir); `yuvarla_tam(x; n)` (PHP `round` ile birebir); `aşağı`, `yukarı` |
| Vergi | `dilim(tutar; tablo)` artan oranlı tarife (`Tax::incomeTax` ile aynı sıra), `dilim_marjinal` |
| Tablo | `tablo_bul(değer; tablo; sütun)`, `tablo_tarih(tarih; tablo; sütun)`, `tablo_tam(…)`, `tablo_bul_alt(…)` |
| Tarih | `gün_farkı`, `ay_ekle` (gün kırpılır), `ay_farkı`, `gün_ekle`, `ay_sonu`, `haftanın_günü`, `tarih(y; a; g)`, `yılı/ayı/günü` |
| Parametre | `param.asgari_ucret_brut` — seçili dönemin değeri (yalnız vergi/hesap parametreleri; site ayarları okunamaz) |
| Plan | Sınırlı tekrarlı adım (taksit planı, bordro ayları); `satır()`, `önceki(ad; ilk)`, `topla`, `son`, `hücre`, `grupla`, `sırala` |
| Arama | `ikili_ara`, `kök_bul` (statik adım sınırlı) |

Her adım yalnız kendinden önceki adları görür; özyineleme yoktur. Sınırlar: 2000 karakter/ifade, 500 belirteç, 30 düzey,
20 000 işlem/çalıştırma, tablo 500×10, tanım 100 KB, |sayı| ≤ 1e18; her sonuç sonlu olmalı.

### Köprü

- **Sunucu:** `Calculator::hesapla()` önce `App\Core\Formul\Arac::sayilar('<modul>', $girdiler, $ciktiAdlari)` çağırır. Yayında sürüm
  yoksa ya da formül hata verirse `null` döner ve koddaki yedek hesap çalışır. Girdi kuralı sağlanmazsa `DogrulamaHatasi` fırlar.
- **Tarayıcı:** görünüm `Arac::istemciBlogu('<modul>')` ile tanımı ve kullandığı parametreleri JSON blokta basar; betik
  `Formul.arac('<modul>').hesapla(girdi, Calc.params)` ile hesaplar.
- **Kurulum:** `dev/setup.php` her `formul.json`'u sürüm 1/yayında olarak başlangıç verisine yazar. Mevcut kurulumlar için yeni bir
  migration tanımı ekler ve **yalnız tüm test vakaları geçerse** yayına alır.
- **Panel:** *Yönetim → Formüller* — düzenle, dene (testler + yayındakiyle fark), taslak, yayına al, geri al. Panelde yapılan değişiklik
  koddaki `formul.json`'u değiştirmez; kalıcı olması için PR ile `formul.json`'a da işlenmelidir.

## 7. Test

`dev/tests/<modul>.php` — `dev/test-araclar.php` tarafından yüklenir. Yardımcılar: `$eq('ad', $gelen, $beklenen)` (tür sıkı),
`$near('ad', $gelen, $beklenen, 0.005)` (sayısal, kuruş toleransı), `$err(fn)`, `$d('2026-01-31')`. Her dosya kendi kapsamında çalışır.

En az: içerikteki örnek hesabın birebir doğrulanması, iki kenar durum, bir hata durumu. Formüllü araçlarda ayrıca
`dev/tests/formul-<modul>.php` kalıbı (rastgele girdilerde formül = yedek kod ve PHP = JS eşitliği; `node` varsa).

```bash
php -c dev/php-dev-linux.ini -l app/tools/<modul>/*.php
php -c dev/php-dev-linux.ini dev/test-araclar.php
php -c dev/php-dev-linux.ini dev/setup.php --sync      # meta.php'yi yerel veritabanına uygular
```

## 8. Parametre doğruluğu ve beta

Değer uydurulmaz. Resmî kaynaktan doğrulanamayan bir oran ya da kural varsa araç `status => 'beta'` yapılır (otomatik `noindex`,
site haritası dışı, sayfada uyarı), içerikte kaynak ve son kontrol tarihi belirtilir, PR açıklamasında **[DOĞRULA]** olarak listelenir.
