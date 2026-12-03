# Güvenlik politikası

## Desteklenen sürümler

Yalnız **en son sürüm** (ana dalın son hâli) güvenlik düzeltmesi alır. Eski bir sürümü çalıştırıyorsanız önce güncelleyin
([docs/KURULUM.md → Güncelleme](docs/KURULUM.md#güncelleme)).

## Açık bildirme (özel)

Güvenlik açıklarını **herkese açık issue, tartışma ya da PR olarak bildirmeyin.** GitHub'ın özel bildirim özelliğini kullanın:

1. Deponun **Security** sekmesine gidin.
2. **Report a vulnerability** (Güvenlik açığı bildir) düğmesine basın.
3. Formu doldurun. Bildirim yalnız depo yöneticilerince görülür.

Doğrudan bağlantı: <https://github.com/poyrazmuhasebe/vergi-evi-com/security/advisories/new>

Bildirimde şunlar işimizi hızlandırır:

- Etkilenen bileşen ve dosya/adres (ör. `app/core/Csrf.php`, `/araclar/{slug}`, yönetim paneli ekranı)
- Yeniden üretme adımları ya da kavram kanıtı (yalnız kendi kurulumunuzda denenmiş)
- Etki değerlendirmesi (ne ele geçirilebilir, hangi yetkiyle)
- Biliyorsanız önerilen düzeltme

**Bildirime gerçek kişisel veri, parola, GİB kullanıcı kodu/şifresi ya da başkasına ait sitelerden alınmış veri koymayın.**

## Süreç ve süreler

| Adım | Hedef süre |
|---|---|
| Alındı bildirimi | 5 iş günü |
| İlk değerlendirme (geçerli mi, önem derecesi) | 10 iş günü |
| Düzeltme ve yeni sürüm | önem derecesine göre; kritik açıklarda en kısa sürede |
| Kamuya açıklama | düzeltme yayımlandıktan sonra, bildirenle birlikte (koordineli açıklama) |

Bildiren kişi isterse güvenlik bülteninde ve sürüm notlarında teşekkürle anılır.

## Kapsam

Kapsamda: bu depodaki kod (çekirdek, araçlar, yönetim paneli, kurulum sihirbazı, e-Arşiv yardımcısı, CLI betikleri).

Kapsam dışı:

- Bu kodu çalıştıran **üçüncü kişilerin sitelerindeki** yapılandırma hataları (kendi kurulumunuz dışındaki sitelere test yapmayın).
- Hizmet engelleme (DoS) ve hacimsel saldırı denemeleri; sosyal mühendislik; fiziksel erişim.
- Yalnız eski/desteklenmeyen tarayıcıları etkileyen ya da kullanıcı etkileşimi olmadan sömürülemeyen kuramsal bulgular
  (yine de bildirebilirsiniz; önceliği düşük olur).
- GİB, SGK, TCMB, TÜİK gibi **dış hizmetlerin** kendi açıkları — onları ilgili kuruma bildirin.

## Güvenli test ilkeleri

- Yalnız **kendi kurduğunuz** bir örnekte test edin ([docs/KURULUM.md](docs/KURULUM.md)).
- Canlı bir siteye otomatik tarayıcıyla yük bindirmeyin, başkasının verisine erişmeye çalışmayın.
- Açığı düzeltme yayımlanana kadar gizli tutun.

İyi niyetle ve bu ilkelere uyarak yapılan araştırmalara karşı hukuki yola başvurulmaz.
