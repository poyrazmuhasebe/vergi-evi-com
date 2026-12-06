<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/**
 * Kaynak sorgusunun sonucu. durum ∈ {guncel, guncelleme_var, hata, eksik, okunamadi} (karantina yalnız Yonetici'nin hat kararıdır,
 * kaynak döndürmez); degisiklikler: Sonuc::deger / Sonuc::tabloSatiri
 * ile üretilen değişiklik dizileri. Kaynağın bildirdiği 'eski' bilgi amaçlıdır: Dogrulayici gerçek eski değeri
 * veritabanından okuyup üzerine yazar, değişmeyen satırları atar ve 'guvenli'yi daraltır (asla genişletmez).
 */
final class Sonuc
{
    public const GUNCEL = 'guncel';
    public const GUNCELLEME_VAR = 'guncelleme_var';
    public const HATA = 'hata';
    /** Kaynak yeni dönemin yayımlandığını gösteriyor ama değer alınamadı (OG v2 kategori H). Asla "güncel" sayılmaz. */
    public const EKSIK = 'eksik';
    /** Ağ/HTTP hatası ya da kaynak sayfa yapısı değişmiş (kategori A); hatanın beklenen alt türü. */
    public const OKUNAMADI = 'okunamadi';
    /** Değer okundu ama bir güvenlik denetimini (biçim, mutlak aralık, gölge duman) geçmedi; uygulanmadı (Yonetici kararı). */
    public const KARANTINA = 'karantina';
    /** Kaynağın döndürebileceği durumlar. */
    public const KAYNAK_DURUMLARI = [self::GUNCEL, self::GUNCELLEME_VAR, self::HATA, self::EKSIK, self::OKUNAMADI];
    /** Değer yazılmayan, "başarısız" sayılan durumlar (panelde kırmızı/turuncu; ardışık hata sayacı). */
    public const BASARISIZ = [self::HATA, self::EKSIK, self::OKUNAMADI, self::KARANTINA];

    /**
     * @param array<int, array<string, mixed>> $degisiklikler
     * @param array<int, array<string, mixed>> $bildirimler izleme bildirimleri (Sonuc::bildirim); parametre DEĞİŞTİRMEZ, Yonetici
     *        bunları geçmişe durum 'izleme', onay_durumu 'incelenecek' kaydı olarak yazar (aynı bildirim bir kez).
     */
    public function __construct(
        public readonly string $durum,
        public readonly string $mesaj = '',
        public readonly array $degisiklikler = [],
        public readonly array $bildirimler = [],
    ) {
        if (!in_array($durum, self::KAYNAK_DURUMLARI, true)) {
            throw new \InvalidArgumentException('Geçersiz sonuç durumu: ' . $durum);
        }
    }

    public static function guncel(string $mesaj = 'Veriler güncel.'): self
    {
        return new self(self::GUNCEL, $mesaj);
    }

    /**
     * Değişiklik izleme sonucu: yalnız bildirim (incelenmesi gereken düzenleme), değer yok.
     * @param array<int, array<string, mixed>> $bildirimler
     */
    public static function izleme(array $bildirimler, string $mesaj = ''): self
    {
        return new self(self::GUNCEL, $mesaj !== '' ? $mesaj : 'Yeni ilgili düzenleme yok.', [], array_values($bildirimler));
    }

    /**
     * İzleme bildirimi: resmî yayımdaki bir düzenleme ilgili parametreleri/araçları etkileyebilir; yönetici inceleyip elle günceller.
     * @param string[] $parametreler
     * @param string[] $araclar araç slug'ları
     */
    public static function bildirim(string $baslik, string $url, string $tarih, string $konu, array $parametreler, array $araclar, string $yayin = 'Resmî Gazete'): array
    {
        return ['baslik' => mb_substr($baslik, 0, 600), 'url' => $url, 'tarih' => $tarih, 'konu' => $konu, 'yayin' => $yayin,
            'parametreler' => array_values(array_unique($parametreler)), 'araclar' => array_values(array_unique($araclar))];
    }

    public static function hata(string $mesaj): self
    {
        return new self(self::HATA, $mesaj);
    }

    /** Yeni dönem yayımlanmış (ör. TÜİK bülten takvimi) ama değer okunamadı: sessizce "güncel" DEMEZ (Y1). */
    public static function eksik(string $mesaj): self
    {
        return new self(self::EKSIK, $mesaj);
    }

    /** Kaynak okunamadı / sayfa yapısı değişti (beklenen tablo, başlık ya da sütun yok). */
    public static function okunamadi(string $mesaj): self
    {
        return new self(self::OKUNAMADI, $mesaj);
    }

    /**
     * Kaynağın okuduğu değerler. Değişiklik olup olmadığına Dogrulayici karar verir; boş liste → guncel.
     * @param array<int, array<string, mixed>> $degisiklikler
     */
    public static function veriler(array $degisiklikler, string $mesaj = ''): self
    {
        return $degisiklikler === [] ? self::guncel($mesaj !== '' ? $mesaj : 'Veriler güncel.') : new self(self::GUNCELLEME_VAR, $mesaj, array_values($degisiklikler));
    }

    /**
     * Dönemli tek değer (param_values: skey + valid_from). $aralik [min, max] verilirse dışındaki değer onaya düşer.
     * @param array{0: float, 1: float}|null $aralik
     */
    public static function deger(string $param, string $yeni, string $validFrom, string $aciklama = '', bool $guvenli = true, ?array $aralik = null, ?string $eski = null): array
    {
        return ['param' => $param, 'tur' => 'deger', 'anahtar' => null, 'eski' => $eski, 'yeni' => $yeni, 'deger' => $yeni,
            'valid_from' => $validFrom, 'aciklama' => $aciklama, 'guvenli' => $guvenli, 'aralik' => $aralik, 'neden' => '', 'uygulandi' => false];
    }

    /**
     * JSON tablo parametresinin bir satırı. Nesne tablolarda $anahtar satır anahtarıdır ("2026-11" => değer);
     * liste tablolarda (tarihçe: [["YYYY-AA-GG", …], …]) $anahtar satırın ilk öğesi, $deger satırın tamamıdır.
     * Kaynak yalnız yeni satırları değil okuduğu tüm satırları verebilir: değişmeyenleri Dogrulayici atar.
     * $aralik sayısal değere (dizi ise ilk sayısal olmayan-anahtar öğeye) uygulanır.
     * @param array{0: float, 1: float}|null $aralik
     */
    public static function tabloSatiri(string $param, string $anahtar, mixed $deger, string $aciklama = '', bool $guvenli = true, ?array $aralik = null): array
    {
        return ['param' => $param, 'tur' => 'tablo_satir', 'anahtar' => $anahtar, 'eski' => null,
            'yeni' => self::metin($deger), 'deger' => $deger, 'valid_from' => null, 'aciklama' => $aciklama, 'guvenli' => $guvenli,
            'aralik' => $aralik, 'neden' => '', 'uygulandi' => false];
    }

    /**
     * Beyanname takvimi kaydı değişikliği (yalnız TakvimKaynagi; OG v2 T3): takvim.id = $id kaydının son günü $yeniTarih olur,
     * açıklaması $yeniAciklama, kaynak (dayanak) metni $yeniKaynak (null → değişmez). 'eski' Dogrulayici'da kayıttan okunur.
     * Takvim değişikliği her zaman onaya düşer (TakvimKaynagi::otomatikUygunMu false); $guvenli yalnız bilgi amaçlı daraltılır.
     */
    public static function takvimKaydi(int $id, string $yeniTarih, string $yeniAciklama, ?string $yeniKaynak, string $aciklama, bool $guvenli = false): array
    {
        $deger = ['tarih' => $yeniTarih, 'aciklama' => $yeniAciklama] + ($yeniKaynak !== null ? ['kaynak' => $yeniKaynak] : []);
        return ['param' => 'takvim', 'tur' => 'takvim', 'anahtar' => (string) $id, 'eski' => null, 'yeni' => $yeniTarih, 'deger' => $deger,
            'valid_from' => null, 'aciklama' => $aciklama, 'guvenli' => $guvenli, 'aralik' => null, 'neden' => '', 'uygulandi' => false];
    }

    /** Değeri görüntülenecek metne çevirir (sayı → olduğu gibi, dizi → JSON). */
    public static function metin(mixed $v): string
    {
        if ($v === null) {
            return '';
        }
        if (is_string($v)) {
            return $v;
        }
        if (is_int($v) || is_float($v)) {
            return self::sayi($v);
        }
        return (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Kayan noktayı gereksiz basamaksız yazar (140.77 → "140.77", 5.0 → "5"). */
    public static function sayi(int|float $v): string
    {
        if (is_int($v)) {
            return (string) $v;
        }
        $s = rtrim(rtrim(sprintf('%.10F', $v), '0'), '.');
        return $s === '-0' ? '0' : $s;
    }
}
