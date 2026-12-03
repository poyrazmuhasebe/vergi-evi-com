<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/**
 * Otomatik güncelleme kaynağı (adaptör). Yeni kaynak = app/core/guncelleme/kaynaklar/<Sinif>.php içinde bu arayüzü uygulayan
 * TEK sınıf (namespace App\Core\Guncelleme\Kaynaklar); KaynakKaydi klasörü tarayıp kendiliğinden bulur, başka kayıt gerekmez.
 *
 * Kurallar (docs: BRIEF "OG", tasarım kararı 1):
 *  - Yalnız RESMÎ kaynaktan YAPILANDIRILMIŞ veri okunur (JSON/XML/CSV); HTML ayrıştırması belirsizse otomatikUygunMu() false döner.
 *  - Ağ erişimi YALNIZ verilen Istemci ile (izin listesi, https, boyut/süre sınırı). Kaynak tek istekte bitmeli (≤ 8 sn).
 *  - Uydurma/tahmin değer ASLA üretilmez: okunamayan değer için Sonuc::hata döner. Eski/yeni karşılaştırması, süreklilik ve
 *    yazma Dogrulayici/Uygulayici'nın işidir; kaynak yalnız resmî veriyi Sonuc::deger / Sonuc::tabloSatiri ile bildirir.
 */
interface Kaynak
{
    /** Benzersiz kod (a-z0-9_; ör. 'tuik_tufe'). guncelleme_kaynak.kod ile eşleşir. */
    public function kod(): string;

    public function ad(): string;

    public function aciklama(): string;

    /** Endeks | Faiz | Döviz | Bordro | Vergi | … (panel süzgeci). */
    public function kategori(): string;

    /** günlük | aylık | 6 aylık | yıllık */
    public function siklik(): string;

    /** Resmî kaynağın insan tarafından okunabilir sayfası (bilgi bağlantısı). */
    public function kaynakUrl(): string;

    /** @return string[] Güncellenebilecek parametre anahtarları (settings.skey). Kaynak bunların DIŞINA yazamaz. */
    public function parametreler(): array;

    /** @return string[] Etkilenen araçların slug'ları. */
    public function araclar(): array;

    /** Yapılandırılmış resmî veri mi? false → değişiklikler her zaman "onay bekliyor" önerisi olur. */
    public function otomatikUygunMu(): bool;

    public function sorgula(Istemci $http): Sonuc;
}
