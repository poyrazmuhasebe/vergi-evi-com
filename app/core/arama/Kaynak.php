<?php
declare(strict_types=1);

namespace App\Core\Arama;

/**
 * Site araması kaynak sağlayıcısı (docs/planlar/site-arama.md "Sözleşme"). Her sağlayıcı app/core/arama/kaynaklar/<Sinif>.php
 * dosyasında, ad alanı App\Core\Arama\Kaynaklar, dosya adı = sınıf adı; Dizin dizindeki tüm sağlayıcıları otomatik keşfeder
 * (kayıt gerekmez). Parametresiz kurucu.
 *
 * Kurallar: yalnız yayında/aktif içerik; kişisel/gizli veri ASLA (panel, e-Arşiv, kurum talepleri, hata bildirimleri, OG geçmişi,
 * taslak parametre). Alanlar düz metin olmalı (Metin::duz ile HTML temizlenir); tablo değerleri/tutarlar dizinlenmez, yalnız
 * kimlik niteliğindeki sayılar 'kodlar'a yazılır.
 */
interface Kaynak
{
    /** Benzersiz kaynak kodu: 'arac', 'kategori', 'sayfa', 'takvim', 'tablo_hesap_plani', 'vergi_dairesi', 'kurum', 'sss' … ([a-z0-9_]) */
    public function kod(): string;

    /** 'araclar' | 'sayfalar' | 'takvim' | 'kayitlar' | 'sorular' */
    public function grup(): string;

    /** Tazelik imzası; değişince bu kaynağın dizin parçası yeniden üretilir. Ucuz olmalı (MAX(updated_at)+COUNT, dosya mtime…). */
    public function imza(): string;

    /**
     * @return iterable<array{id: string, baslik: string, url: string, alanlar?: array<int, string>, kodlar?: list<string>,
     *                        ozet?: string, ust?: string, agirlik?: float, tarih?: string}>
     * url: kök göreli yol (çapa/sorgu dahil, ör. /oranlar/tek-duzen-hesap-plani#hp-600); path() Dizin/denetleyici tarafından uygulanır.
     * alanlar: Search::F_* sırası [0 ad, 1 anahtar, 2 slug, 3 kategori, 4 aciklama, 5 giris, 6 icerik]; eksik indis boş.
     * kodlar: kimlik kodları ('600', '034254', 'vuk 232'); Metin::kod() ile normalize edilir. tarih: Y-m-d (yalnız takvim; isteğe bağlı).
     */
    public function belgeler(): iterable;
}
