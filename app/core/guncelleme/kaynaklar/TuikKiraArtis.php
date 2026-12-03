<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\Sonuc;

/**
 * REFERANS ADAPTÖR — Kira artış oranı (TÜFE on iki aylık ortalamalara göre değişim, TBK md. 344) → kira_artis_tablosu.
 *
 * Kaynak: TÜİK Veri Portalı haber bülteni JSON'u (veriportali.tuik.gov.tr; portalın kendi istemcisinin kullandığı uçlar):
 *   1) GET /api/tr/press            → bülten listesi; başlığı tam "Tüketici Fiyat Endeksi" olan kaydın id'si (en son bülten)
 *   2) GET /api/tr/press/{id}       → data.period ("Ekim 2026"), data.date (yayım), data.content (bülten metni + tablo)
 * Değer İKİ yerden okunur ve karşılaştırılır: "TÜFE değişim oranları" tablosunun "On iki aylık ortalamalara göre değişim oranı"
 * satırının dönem sütunu (sütun başlığı data.period ile aynı olmalı) ve özet cümlesindeki "on iki aylık ortalamalara göre %X".
 * İkisi de okunup aynıysa değişiklik güvenlidir (otomatik uygulanabilir); yalnız biri okunabildiyse öneri olur; hiçbiri → hata.
 * Tablo satırı: "TÜFE veri ayı YYYY-AA" => [oran, "bülten tarihi YYYY-AA-GG"] (kira_artis_tablosu biçimi).
 *
 * Yeni adaptör yazarken bu dosyayı örnek alın: tek dosya, Kaynak arayüzü, ağ yalnız $http ile, uydurma değer yok.
 */
final class TuikKiraArtis implements Kaynak
{
    public const LISTE_URL = 'https://veriportali.tuik.gov.tr/api/tr/press';
    public const BULTEN_URL = 'https://veriportali.tuik.gov.tr/api/tr/press/';
    public const BULTEN_BASLIGI = 'Tüketici Fiyat Endeksi';
    public const PARAM = 'kira_artis_tablosu';
    private const BASLIK = ['X-Requested-With' => 'XMLHttpRequest'];
    private const AYLAR = ['ocak' => 1, 'şubat' => 2, 'mart' => 3, 'nisan' => 4, 'mayıs' => 5, 'haziran' => 6, 'temmuz' => 7,
        'ağustos' => 8, 'eylül' => 9, 'ekim' => 10, 'kasım' => 11, 'aralık' => 12];

    public function kod(): string
    {
        return 'tuik_kira_artis';
    }

    public function ad(): string
    {
        return 'Kira artış oranı (TÜFE 12 aylık ortalama)';
    }

    public function aciklama(): string
    {
        return 'TÜİK Tüketici Fiyat Endeksi bülteninden on iki aylık ortalamalara göre değişim oranını okur ve kira artış tablosuna yeni ayı ekler. Bülten her ayın 3\'ünde yayımlanır. Yalnız SON bülten okunur: sorgu bir aydan uzun yapılmazsa (cron durursa) aradaki ay doldurulmaz, yeni ay "ay atlanmış" önerisi olur; eksik ayı TÜİK\'ten bakıp Site Ayarları\'ndaki tabloya elle ekleyin, sonra öneriyi onaylayın.';
    }

    public function kategori(): string
    {
        return 'Endeks';
    }

    public function siklik(): string
    {
        return 'aylık';
    }

    public function kaynakUrl(): string
    {
        return 'https://veriportali.tuik.gov.tr/';
    }

    public function parametreler(): array
    {
        return [self::PARAM];
    }

    public function araclar(): array
    {
        return ['kira-artis-orani-hesaplama'];
    }

    public function otomatikUygunMu(): bool
    {
        return true;
    }

    public function sorgula(Istemci $http): Sonuc
    {
        $liste = Istemci::json($http->get(self::LISTE_URL, self::BASLIK));
        $id = null;
        foreach ((array) ($liste['data'] ?? []) as $b) {
            if (is_array($b) && trim((string) ($b['title'] ?? '')) === self::BULTEN_BASLIGI && preg_match('/^\d{1,9}$/', (string) ($b['id'] ?? ''))) {
                $id = (string) $b['id'];
                break;
            }
        }
        if ($id === null) {
            return Sonuc::hata('TÜİK bülten listesinde "' . self::BULTEN_BASLIGI . '" bulunamadı.');
        }
        $b = Istemci::json($http->get(self::BULTEN_URL . $id, self::BASLIK))['data'] ?? null;
        if (!is_array($b)) {
            throw new IstemciHatasi('TÜİK bülten yanıtı beklenen biçimde değil.');
        }
        return self::coz($b);
    }

    /** Bülten verisini (data nesnesi) değişikliğe çevirir — ağsız test edilebilir. */
    public static function coz(array $b): Sonuc
    {
        $donem = trim((string) ($b['period'] ?? ''));
        $ay = self::donemAy($donem);
        $tarih = preg_match('/^(\d{4}-\d{2}-\d{2})/', (string) ($b['date'] ?? ''), $m) ? $m[1] : null;
        if ($ay === null || $tarih === null || trim((string) ($b['title'] ?? '')) !== self::BULTEN_BASLIGI) {
            return Sonuc::hata('TÜİK bülteninin dönemi/tarihi okunamadı.');
        }
        $icerik = (string) ($b['content'] ?? '');
        $tablo = self::tablodan($icerik, $donem);
        $cumle = self::cumleden($icerik);
        if ($tablo === null && $cumle === null) {
            return Sonuc::hata('Bültende on iki aylık ortalama değişim oranı bulunamadı (' . $donem . ').');
        }
        $oran = $tablo ?? $cumle;
        $guvenli = $tablo !== null && $cumle !== null && abs($tablo - $cumle) < 0.0001;
        $not = $guvenli ? '' : ($tablo !== null && $cumle !== null ? 'Tablo (' . Sonuc::sayi($tablo) . ') ile metin (' . Sonuc::sayi($cumle) . ') farklı.' : 'Değer yalnız bir yerden okunabildi.');
        $d = Sonuc::tabloSatiri(self::PARAM, $ay, [$oran, $tarih], 'TÜİK TÜFE bülteni, ' . $donem . ' (yayım ' . $tarih . ')', $guvenli, [-50.0, 300.0]);
        if ($not !== '') {
            $d['neden'] = $not;
        }
        return Sonuc::veriler([$d], 'Son bülten: ' . $donem . '.');
    }

    /** "Ekim 2026" → "2026-10" */
    public static function donemAy(string $donem): ?string
    {
        if (!preg_match('/^(\S+)\s+(\d{4})$/u', trim($donem), $m)) {
            return null;
        }
        $a = self::AYLAR[mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $m[1]), 'UTF-8')] ?? null;
        return $a === null ? null : sprintf('%04d-%02d', (int) $m[2], $a);
    }

    /** Tablodan: başlıktaki ilk dönem sütunu $donem olmalı; satır etiketi tam eşleşmeli. */
    private static function tablodan(string $html, string $donem): ?float
    {
        if (!preg_match('#<table[^>]*>(.*?)</table>#su', $html, $t)) {
            return null;
        }
        preg_match_all('#<th[^>]*>(.*?)</th>#su', $t[1], $th);
        $basliklar = array_values(array_filter(array_map(static fn ($s) => trim(html_entity_decode(strip_tags($s))), $th[1]), static fn ($s) => $s !== ''));
        if (($basliklar[0] ?? '') !== $donem) {
            return null;
        }
        if (!preg_match_all('#<tr[^>]*>(.*?)</tr>#su', $t[1], $tr)) {
            return null;
        }
        foreach ($tr[1] as $satir) {
            preg_match_all('#<td[^>]*>(.*?)</td>#su', $satir, $td);
            $h = array_map(static fn ($s) => trim(html_entity_decode(strip_tags($s))), $td[1]);
            if (count($h) >= 2 && mb_strtolower($h[0], 'UTF-8') === 'on iki aylık ortalamalara göre değişim oranı') {
                return self::sayi($h[1]);
            }
        }
        return null;
    }

    private static function cumleden(string $html): ?float
    {
        $metin = preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html))) ?? '';
        return preg_match('/on iki aylık ortalamalara göre %\s?(-?\d{1,3},\d{1,2}) (artış|azalış)/u', $metin, $m)
            ? (($m[2] === 'azalış' ? -1 : 1) * abs((float) self::sayi($m[1]))) : null;
    }

    private static function sayi(string $s): ?float
    {
        $s = trim($s);
        return preg_match('/^-?\d{1,3},\d{1,4}$/', $s) ? (float) str_replace(',', '.', $s) : null;
    }
}
