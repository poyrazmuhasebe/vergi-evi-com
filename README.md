![Vergi Evi: vergi, bordro ve muhasebe hesaplama araçları](docs/ekran/kapak.png)

# Vergi Evi

Vergi Evi, Türkiye mevzuatına göre hazırlanmış ücretsiz vergi, bordro ve muhasebe hesaplama sitesidir.
**[vergievi.com](https://vergievi.com)** adresinde yayındadır. Hesap yapmak için bir şey kurmanıza gerek yok, siteyi açmanız yeterli.

Bu depo sitenin kaynak kodudur. Sürümler ve değişiklikler: [Releases](https://github.com/poyrazmuhasebe/vergi-evi-com/releases) · [CHANGELOG.md](CHANGELOG.md)

[![Vergi Evi ana sayfası](docs/ekran/vergievi-ana-sayfa.webp)](https://vergievi.com)

## Neler var?

- **132 araç:** KDV, tevkifat, gelir vergisi, maaş, kıdem tazminatı, SGK primi, gecikme zammı, amortisman, defter tasdik ücreti ve diğerleri.
- **Oranlar ve rehberler:** asgari ücret, vergi dilimleri, faiz oranları; şirket kuruluşu, e-Fatura, kira beyannamesi ve 2027 değişiklikleri.
- **Beyanname takvimi:** son günler; telefon takvimine eklenebilir.
- **e-Arşiv fatura yardımcısı:** GİB şifresi kaydedilmez, yalnız oturum süresince şifreli tutulur.
- **Yönetim paneli:** oranlar yürürlük tarihiyle tutulur; araçların çoğunun formülü panelden değiştirilebilir.

## Kurulum

PHP 8.1 veya üzeri ile MariaDB ya da MySQL gerekir. Composer, Node.js ve derleme adımı yoktur.

1. Kodu indirin:

   ```bash
   git clone https://github.com/poyrazmuhasebe/vergi-evi-com.git
   cd vergi-evi-com
   ```

2. Boş bir veritabanı ve ona yetkili bir kullanıcı oluşturun.

3. Ayar dosyasını ürettirin, sonra `app/config/config.php` içindeki `db` bölümüne veritabanı bilgilerinizi yazın.
   Bağlantı noktası (`port`) 3307 gelir; standart kurulumda 3306 yapın:

   ```bash
   php -c dev/php-dev-linux.ini dev/setup.php
   ```

4. Tabloları ve yönetici hesabını kurup siteyi başlatın:

   ```bash
   php -c dev/php-dev-linux.ini dev/setup.php --admin yonetici 'Kendi-Uzun-Parolaniz'
   php -c dev/php-dev-linux.ini -S localhost:8020 router.php
   ```

Site `http://localhost:8020`, panel `http://localhost:8020/yonetim` adresinde açılır. Windows'ta `dev/php-dev.ini` kullanın.
Sunucuya ya da cPanel'e kurulum: [docs/KURULUM.md](docs/KURULUM.md).

Kurulum, yer tutucu bir ad ve logoyla gelir. Yayına almadan önce panelden kendi adınızı, logonuzu ve iletişim bilgilerinizi girin.

## Lisans ve kullanım koşulları

| | |
|---|---|
| **Kaynak kod** | [AGPL-3.0](LICENSE) ile lisanslıdır. Koşullarına uyarak kullanabilir, değiştirebilir ve dağıtabilirsiniz. Telif ve lisans bildirimleri korunur; değiştirdiğiniz sürümü bir sitede yayınlarsanız kaynak kodunu aynı lisansla kullanıcılarınıza sunmanız gerekir. |
| **Vergi Evi adı ve logosu** | Lisansa dahil değildir. **Yazılı izin olmadan kullanılamaz, değiştirilemez**; kendi sitenizi bu adla ya da benzeriyle tanıtamazsınız. Ayrıntı ve izin: [TRADEMARK.md](TRADEMARK.md). |

Onest yazı tipi SIL OFL 1.1 ile lisanslıdır.

> Hesaplamalar bilgi amaçlıdır; mali ya da hukuki danışmanlık yerine geçmez. Yazılım garanti verilmeden sunulur.
> Resmî işlemden önce sonucu güncel mevzuatla kontrol edin.

## Belgeler

[Kurulum](docs/KURULUM.md) · [Mimari](docs/MIMARI.md) · [Araç geliştirme](docs/ARAC_GELISTIRME.md) · [Yıllık oran güncellemesi](docs/PARAMETRELER.md) ·
[Katkı](CONTRIBUTING.md) · [Güvenlik açığı bildirimi](SECURITY.md)

© 2026 Vergi Evi
