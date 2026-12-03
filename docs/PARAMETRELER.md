# Parametreler ve yıllık güncelleme

Vergi dilimleri, asgari ücret, SGK prime esas kazanç sınırları, kıdem tazminatı tavanı, gecikme zammı, yeniden değerleme oranı,
harç ve ceza tutarları gibi değerler **her yıl (bazıları yılda iki kez)** değişir. Bu belge, bu değerlerin nerede tutulduğunu ve
nasıl güncellendiğini anlatır.

> Kural: yalnız **resmî dayanağı olan** değer işlenir (Resmî Gazete tarih/sayı, tebliğ, genelge, kurum duyurusu). Haber ya da blog
> tek başına yeterli değildir; henüz yayımlanmamış değer tahminle girilmez, "bekleniyor" olarak bırakılır.

## Değerler nerede?

| Katman | Yer | Ne zaman kullanılır |
|---|---|---|
| **Dönemli değer** | `param_values` — *Yönetim → Parametre dönemleri* | Yürürlük tarihli değer (ör. 2027-01-01, 2027-07-01). Yayındaysa önceliklidir |
| **Temel değer** | `settings` (grup `parametreler`) — *Site Ayarları → Yıllık Parametreler* | Temel yıl (`parametre_yili`) için; dönemli değer yoksa |
| Kod varsayılanı | `App\Core\Tax::DEFAULTS`, `dev/seed-data.php`, `app/tools/*/meta.php` → `settings` | Yalnız **yeni kurulumların** başlangıç değeri; çalışan sitedeki değeri değiştirmez |
| Dönem kaydı başlangıç verisi | `database/content/param-donemleri.php` | Yeni kurulumlara girecek dönem kayıtları |

`Tax::get('anahtar')` seçili dönemde yürürlükteki **yayındaki** dönemli değeri, yoksa temel değeri, yoksa kod varsayılanını döndürür.
`Tax::getAt('anahtar', $tarih)` olay tarihine göre okur (ör. kıdem tavanı işten çıkış tarihindeki değer). **Taslak** dönem değeri
hiçbir hesapta kullanılmaz.

Ortak parametreler (`app/core/Tax.php`): gelir vergisi tarifeleri (`gv_tarife_ucret`, `gv_tarife_diger`), `asgari_ucret_brut`,
SGK/işsizlik oranları, SGK tavan katsayısı, damga vergisi (binde), kıdem tazminatı tavanları, gecikme zammı, SMM ve kira stopajı,
`kdv_genel`, `kdv_oranlari`, kredi vergileri (KKDF/BSMV). Araca özgü parametreler o aracın `meta.php` → `settings` dizisindedir.

## Yıllık güncelleme süreci

### 1. Doğrula

Güncellenecek her kalem için resmî kaynağı bulun ve not edin (bağlantı, belge, madde, yürürlük tarihi). Kesinleşmemiş değerleri
listeye "bekleniyor" diye yazın.

### 2. Etki analizi

```bash
grep -rn "asgari_ucret_brut" app/ dev/        # anahtarı kullanan araçlar ve testler
```

Araç içeriklerinde (`meta.php` → `content`, `faq`) yazılı sabit örnek tutarlar varsa onları da listeleyin; örnek hesaplar yeni değerle
yeniden yazılmalıdır.

### 3. Uygula (panel)

1. *Yönetim → Parametre dönemleri* → yürürlük tarihli **yeni dönem** açın (ör. `2027-01-01`; yıl içi değişiklik için `2027-07-01`).
2. Yalnız **değişen** değerleri girin; "Kaynak" alanına Resmî Gazete tarih/sayı ya da belge numarasını yazın.
3. **Taslak** olarak kaydedin. Taslak sitede kullanılmaz; oran sayfalarında yeni yıl sütunu "Bekleniyor" görünür.
4. Değer resmî olarak yayımlandığı gün **Yayına al**. Araçlarda "Parametre dönemi" seçimi kendiliğinden belirir.

Temel değerler (*Site Ayarları → Yıllık Parametreler*) değiştirilmez; geçmiş yıl hesapları onlardan yapılır. Yıl sonunda temel yıl
(`parametre_yili`) isteğe bağlı olarak ileri alınabilir; **yıl devri koruması** eski yıl içinde başlayan son dönemli değerleri yeni yılın
1 Ocak dönemine taşır, geçmiş tarihli hesaplar değişmez. Temel yılı ilerlettiğinizde Site Ayarları değerlerini de yeni yılınkilerle
güncelleyin.

### 4. Otomatik güncelleme (isteğe bağlı)

*Yönetim → Otomatik güncelleme*, bazı değerleri resmî kaynaklardan kendisi sorgular (TÜİK kira artış oranı ve TÜFE bültenleri,
TCMB reeskont/avans ve kredi kartı oranları, EVDS endeksleri; Resmî Gazete'den gecikme zammı, tecil faizi, yeniden değerleme önerileri).
Yalnız doğrulamadan geçen değişiklikler otomatik uygulanır; diğerleri onayınızı bekler ve her uygulama geri alınabilir.
Önce panelden elle bir sorgu yapıp sonuçları inceleyin, sonra genel ayarı açın. EVDS için ücretsiz bir API anahtarı gerekir
(evds3.tcmb.gov.tr), panelden girilir ve şifreli saklanır.

### 5. Test ve içerik

- Etkilenen araçların `dev/tests/<modul>.php` beklenen değerlerini yeni parametreyle **bağımsız** hesaplanmış sonuçlarla güncelleyin.
- İçerik örneklerini ve SSS'leri güncelleyin; "son kontrol tarihi"ni ilerletin.
- `php -c dev/php-dev-linux.ini dev/test-araclar.php` ve `dev/test-earsiv.php` geçmeli.
- Ana sayfa bilgi kutuları (*Site Ayarları → Genel → fact_**) yeni değerleri gösteriyor mu kontrol edin.

### 6. Kodu da güncelleyin (katkı)

Çalışan bir sitede panel yeterlidir; ancak **yeni kurulumların** da güncel değerle başlaması için değişikliği PR olarak gönderin:

- Kalıcı dönem kaydı: `database/content/param-donemleri.php` (`[anahtar, yürürlük, değer, 'yayinda', 'kaynak notu']`) + mevcut kurulumlar
  için aynı dosyadan yalnız eksik kayıtları ekleyen yeni bir migration.
- Temel değer değişiyorsa `dev/seed-data.php` / ilgili `meta.php` ve `Tax::DEFAULTS`.
- Formüllü araçta oran formüle gömülü değil `param.x` ile okunur; formül değişiyorsa `formul.json` + test vakaları.
- `php dev/setup.php` ile `database/seed.sql` ve `database/database.sql` yeniden üretilir.

PR açıklamasında her değer için kaynak bağlantısı ve madde numarası **zorunludur**.

## Takvim dışı ama yıllık işler

- **Beyanname ve ödeme takvimi:** takvim yalnız `database/content/beyanname-takvimi-*.php` dosyalarındaki ve panelde eklenen
  yılları içerir. Her yıl **en geç Kasım'da** izleyen yılın dosyası hazırlanmalıdır: yeni yılın dinî bayram tarihlerini (Diyanet)
  `App\Core\Takvim::BAYRAMLAR`'a ekleyin, tarihleri kanuni sürelerden `App\Core\Takvim` ile hesaplayın (son gün tatile denk gelirse
  izleyen ilk iş günü, VUK md. 18), sonucu resmî vergi takvimiyle (gib.gov.tr) satır satır karşılaştırın ve mevcut kurulumlar için
  bir migration ekleyin. Var olan dosyanın başındaki kaynak listesi örnek alınabilir.
- **Memur katsayıları** (Ocak/Temmuz; Hazine ve Maliye Bakanlığı genelgesi): `memur_katsayi_tarihcesi`, `emekliikramiye_katsayilar`,
  kıdem tavanı.
- **Yİ-ÜFE** (her ayın 3'ü, TÜİK): `yiufe_tablosu` parametresine yeni ay (otomatik güncelleme EVDS anahtarıyla bunu yapabilir).

## Sık hatalar

- Değeri temel değere (Site Ayarları) yazıp geçmiş yıl hesaplarını bozmak → dönemli değer kullanın.
- Taslak dönemi yayına almayı unutmak → oran sayfasında "Bekleniyor" görünür.
- Araç içeriğindeki örnek hesabı güncellememek → sayfa ile araç farklı sonuç gösterir; testler de bunu yakalamalı.
- Yürürlük tarihini yayım tarihiyle karıştırmak → resmî metindeki **yürürlük** tarihini kullanın.
